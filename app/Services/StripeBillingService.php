<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Stripe\Exception\SignatureVerificationException;
use Stripe\StripeClient;
use Stripe\Webhook;
use UnexpectedValueException;

class StripeBillingService
{
    public function createCheckoutSession(string $tenantId, string $actorUserId, ?string $planCode = null): array
    {
        $tenant = DB::table('tenant')->where('id', $tenantId)->first();
        if (! $tenant || ! in_array($tenant->status, ['trial', 'active'], true)) {
            throw ValidationException::withMessages([
                'tenant' => 'Subscription checkout is only available for trial or active tenants.',
            ]);
        }

        $secret = (string) config('services.stripe.secret');
        if ($secret === '') {
            throw ValidationException::withMessages([
                'stripe' => 'Stripe test secret key is not configured.',
            ]);
        }

        $sub = DB::table('tenant_subscription')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('created_at')
            ->first();

        $plan = null;
        if ($planCode) {
            $plan = DB::table('plan')->where('code', strtolower($planCode))->where('is_active', true)->first();
        } elseif ($sub) {
            $plan = DB::table('plan')->where('id', $sub->plan_id)->first();
        }
        if (! $plan) {
            $plan = DB::table('plan')->where('is_active', true)->orderBy('code')->first();
        }
        if (! $plan) {
            throw ValidationException::withMessages(['plan' => 'No active subscription plan available.']);
        }

        if (! $sub) {
            $subId = (string) Str::uuid();
            DB::table('tenant_subscription')->insert([
                'id' => $subId,
                'tenant_id' => $tenantId,
                'plan_id' => $plan->id,
                'status' => 'trial',
                'period_start' => now()->toDateString(),
                'period_end' => now()->addDays(14)->toDateString(),
                'current_tenant_key' => $tenantId,
                'created_at' => now(),
            ]);
            $sub = DB::table('tenant_subscription')->where('id', $subId)->first();
        }

        $stripe = new StripeClient($secret);

        // US-SCH-08 Scenario 9: ربط stripe_customer_id بالعيادة في وضع الاختبار
        $customerId = $tenant->stripe_customer_id;
        if (! $customerId) {
            $customer = $stripe->customers->create([
                'name' => $tenant->name,
                'email' => $tenant->email,
                'metadata' => [
                    'tenant_id' => $tenantId,
                    'tenant_code' => $tenant->tenant_code,
                ],
            ]);
            $customerId = $customer->id;

            DB::table('tenant')->where('id', $tenantId)->update([
                'stripe_customer_id' => $customerId,
                'updated_at' => now(),
            ]);
        }

        $prices = config('services.stripe.plan_prices', []);
        $unitAmount = (int) ($prices[strtolower($plan->code)] ?? 4900);
        $currency = strtolower($tenant->currency_code ?: 'usd');

        $metadata = [
            'tenant_id' => $tenantId,
            'subscription_id' => $sub->id,
            'plan_id' => $plan->id,
            'plan_code' => $plan->code,
        ];

        $session = $stripe->checkout->sessions->create([
            'mode' => 'payment',
            'customer' => $customerId,
            'client_reference_id' => $tenantId,
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => $currency,
                    'unit_amount' => $unitAmount,
                    'product_data' => [
                        'name' => 'DENTALOS - ' . $plan->name . ' Plan',
                    ],
                ],
            ]],
            'metadata' => $metadata,
            'success_url' => config('services.stripe.success_url'),
            'cancel_url' => config('services.stripe.cancel_url'),
        ]);

        // تسجيل في audit_log بدون أي بيانات بطاقة
        $this->audit($tenantId, $actorUserId, 'tenant_subscription', $sub->id, 'stripe_checkout_redirect', [
            'stripe_session_id' => $session->id,
            'stripe_customer_id' => $customerId,
            'plan_code' => $plan->code,
            'metadata' => ['tenant_id' => $tenantId],
        ]);

        return [
            'checkout_url' => $session->url,
            'session_id' => $session->id,
            'stripe_customer_id' => $customerId,
            'metadata' => $metadata,
        ];
    }

    public function handleWebhook(string $rawPayload, ?string $signatureHeader): array
    {
        $webhookSecret = (string) config('services.stripe.webhook_secret');
        if ($webhookSecret === '' || ! $signatureHeader) {
            abort(400, 'Missing Stripe webhook signature or secret.');
        }

        try {
            $event = Webhook::constructEvent($rawPayload, $signatureHeader, $webhookSecret);
        } catch (UnexpectedValueException|SignatureVerificationException $e) {
            abort(400, 'Invalid Stripe signature.');
        }

        return DB::transaction(function () use ($event) {
            // UC113 Idempotency: منع معالجة الحدث المكرر عبر provider_event_id
            $existing = DB::table('tenant_payment_event')
                ->where('provider', 'stripe')
                ->where('provider_event_id', $event->id)
                ->lockForUpdate()
                ->first();

            if ($existing && $existing->status === 'processed') {
                return ['status' => 'already_processed', 'event_id' => $event->id];
            }

            $obj = $event->data->object;
            $customerId = $obj->customer ?? null;
            $metaTenantId = $obj->metadata->tenant_id ?? ($obj->client_reference_id ?? null);
            $metaSubId = $obj->metadata->subscription_id ?? null;

            $tenant = null;
            if ($metaTenantId) {
                $tenant = DB::table('tenant')->where('id', $metaTenantId)->first();
            }
            if (! $tenant && $customerId) {
                $tenant = DB::table('tenant')->where('stripe_customer_id', $customerId)->first();
            }

            $amountTotal = $obj->amount_total ?? ($obj->amount_paid ?? ($obj->amount_due ?? null));
            $amountDecimal = $amountTotal !== null ? round(((float) $amountTotal) / 100, 2) : null;
            $currencyCode = isset($obj->currency) ? strtoupper((string) $obj->currency) : ($tenant->currency_code ?? null);
            $now = now();

            $eventRowId = $existing ? $existing->id : (string) Str::uuid();
            if (! $existing) {
                DB::table('tenant_payment_event')->insert([
                    'id' => $eventRowId,
                    'tenant_id' => $tenant?->id,
                    'tenant_invoice_id' => null,
                    'provider' => 'stripe',
                    'provider_event_id' => $event->id,
                    'provider_customer_id' => $customerId,
                    'event_type' => $event->type,
                    'amount' => $amountDecimal,
                    'currency_code' => $currencyCode,
                    'status' => 'received',
                    'received_at' => $now,
                    'processed_at' => null,
                    'created_at' => $now,
                ]);
            }

            if ($tenant) {
                if ($customerId && ! $tenant->stripe_customer_id) {
                    DB::table('tenant')->where('id', $tenant->id)->update([
                        'stripe_customer_id' => $customerId,
                        'updated_at' => $now,
                    ]);
                }

                $sub = $metaSubId
                    ? DB::table('tenant_subscription')->where('id', $metaSubId)->where('tenant_id', $tenant->id)->lockForUpdate()->first()
                    : DB::table('tenant_subscription')->where('tenant_id', $tenant->id)->orderByDesc('created_at')->lockForUpdate()->first();

                if (in_array($event->type, ['checkout.session.completed', 'invoice.paid'], true)) {
                    if ($sub) {
                        DB::table('tenant_subscription')->where('id', $sub->id)->update([
                            'status' => 'active',
                            'period_start' => $now->toDateString(),
                            'period_end' => $now->copy()->addMonth()->toDateString(),
                            'current_tenant_key' => $tenant->id,
                        ]);
                    }
                    DB::table('tenant')->where('id', $tenant->id)->update([
                        'status' => 'active',
                        'updated_at' => $now,
                    ]);
                } elseif ($event->type === 'invoice.payment_failed') {
                    if ($sub) {
                        DB::table('tenant_subscription')->where('id', $sub->id)->update([
                            'status' => 'past_due',
                        ]);
                    }
                } elseif ($event->type === 'customer.subscription.deleted') {
                    if ($sub) {
                        DB::table('tenant_subscription')->where('id', $sub->id)->update([
                            'status' => 'cancelled',
                            'current_tenant_key' => null,
                        ]);
                    }
                }

                $this->audit($tenant->id, null, 'tenant_payment_event', $eventRowId, 'stripe_webhook', [
                    'provider_event_id' => $event->id,
                    'event_type' => $event->type,
                    'amount' => $amountDecimal,
                ]);
            }

            DB::table('tenant_payment_event')->where('id', $eventRowId)->update([
                'status' => $tenant ? 'processed' : 'ignored_unmatched_tenant',
                'processed_at' => now(),
            ]);

            return [
                'status' => $tenant ? 'processed' : 'ignored_unmatched_tenant',
                'event_id' => $event->id,
                'tenant_id' => $tenant?->id,
            ];
        });
    }

    private function audit(string $tenantId, ?string $userId, string $entityType, string $entityId, string $action, array $new): void
    {
        DB::table('audit_log')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenantId,
            'scope' => 'tenant',
            'user_id' => $userId,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'action' => $action,
            'new_values' => json_encode($new),
            'created_at' => now(),
        ]);
    }
}
