<div class="space-y-6 text-sm text-gray-800 dark:text-gray-200">
    {{-- Header Summary Banner --}}
    <div class="flex flex-wrap items-center justify-between gap-4 p-4 rounded-xl bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10">
        <div>
            <div class="flex items-center gap-2">
                <span class="text-lg font-bold text-gray-950 dark:text-white">{{ $tenant->name }}</span>
                <span class="px-2.5 py-0.5 text-xs font-mono font-semibold rounded-md bg-primary-500/10 text-primary-600 dark:text-primary-400 border border-primary-500/20">
                    {{ $tenant->tenant_code }}
                </span>
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                {{ $tenant->legal_name ?? 'No legal name set' }} • Created {{ \Carbon\Carbon::parse($tenant->created_at)->format('M d, Y') }}
            </p>
        </div>

        @php
            $statusStyles = match($tenant->status) {
                'active' => 'bg-success-500/10 text-success-600 dark:text-success-400 border-success-500/20',
                'trial' => 'bg-warning-500/10 text-warning-600 dark:text-warning-400 border-warning-500/20',
                'suspended' => 'bg-danger-500/10 text-danger-600 dark:text-danger-400 border-danger-500/20',
                default => 'bg-gray-500/10 text-gray-600 dark:text-gray-400 border-gray-500/20',
            };
        @endphp
        <span class="px-3 py-1 text-xs font-bold uppercase tracking-wider rounded-full border {{ $statusStyles }}">
            {{ $tenant->status }}
        </span>
    </div>

    {{-- Aggregate Statistics Cards (Scenario 8) --}}
    <div>
        <h4 class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-3">
            Operational Summary
        </h4>
        <div class="grid grid-cols-3 gap-3">
            <div class="p-4 rounded-xl bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10 flex flex-col items-center justify-center">
                <span class="text-2xl font-extrabold text-primary-600 dark:text-primary-400">{{ $stats['branches'] }}</span>
                <span class="text-xs text-gray-500 dark:text-gray-400 mt-1">Active Branches</span>
            </div>
            <div class="p-4 rounded-xl bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10 flex flex-col items-center justify-center">
                <span class="text-2xl font-extrabold text-primary-600 dark:text-primary-400">{{ $stats['users'] }}</span>
                <span class="text-xs text-gray-500 dark:text-gray-400 mt-1">Active Users</span>
            </div>
            <div class="p-4 rounded-xl bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10 flex flex-col items-center justify-center">
                <span class="text-2xl font-extrabold text-primary-600 dark:text-primary-400">{{ $stats['features'] }}</span>
                <span class="text-xs text-gray-500 dark:text-gray-400 mt-1">Enabled Features</span>
            </div>
        </div>
    </div>

    {{-- Clinic Profile Details Grid (Scenarios 4, 5a, 5b) --}}
    <div>
        <h4 class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-3">
            Clinic Details
        </h4>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-4 rounded-xl bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10">
            <div>
                <div class="text-xs text-gray-500 dark:text-gray-400">Email <span class="text-[10px] opacity-75">(Admin)</span></div>
                <div class="font-medium mt-0.5">{{ $tenant->email }}</div>
            </div>
            <div>
                <div class="text-xs text-gray-500 dark:text-gray-400">Phone <span class="text-[10px] opacity-75">(Admin)</span></div>
                <div class="font-medium mt-0.5">{{ $tenant->phone ?? '—' }}</div>
            </div>
            <div>
                <div class="text-xs text-gray-500 dark:text-gray-400">Timezone <span class="text-[10px] opacity-75">(Admin)</span></div>
                <div class="font-medium mt-0.5">{{ $tenant->timezone }}</div>
            </div>
            <div>
                <div class="text-xs text-gray-500 dark:text-gray-400">Country & Currency <span class="text-[10px] text-primary-400">(Owner)</span></div>
                <div class="font-medium mt-0.5">{{ $tenant->country_code }} • {{ $tenant->currency_code }}</div>
            </div>
            <div class="sm:col-span-2 pt-2 border-t border-gray-200 dark:border-white/10">
                <div class="text-xs text-gray-500 dark:text-gray-400">Legal Name <span class="text-[10px] text-primary-400">(Owner)</span></div>
                <div class="font-medium mt-0.5">{{ $tenant->legal_name ?? '—' }}</div>
            </div>
        </div>
    </div>

    {{-- Subscription Read-Only Card (Scenario 7c) --}}
    <div>
        <h4 class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-3">
            Subscription & Billing Status
        </h4>
        @if ($subscription)
            <div class="p-4 rounded-xl bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10 space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">Current Plan</div>
                        <div class="font-bold text-base text-gray-950 dark:text-white">
                            {{ $subscription->plan_name }}
                            <span class="text-xs font-normal text-gray-500">({{ $subscription->plan_code }})</span>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 text-xs font-semibold uppercase rounded-md bg-info-500/10 text-info-600 dark:text-info-400 border border-info-500/20">
                        {{ $subscription->status }}
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-3 border-t border-gray-200 dark:border-white/10">
                    <div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">Billing Period</div>
                        <div class="font-medium mt-0.5">
                            {{ \Carbon\Carbon::parse($subscription->period_start)->format('M d, Y') }} → {{ \Carbon\Carbon::parse($subscription->period_end)->format('M d, Y') }}
                        </div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">Latest Payment Event</div>
                        <div class="font-medium mt-0.5">
                            @if ($lastPayment)
                                {{ $lastPayment->event_type }} <span class="text-xs uppercase font-semibold">({{ $lastPayment->status }})</span>
                            @else
                                <span class="text-gray-400 italic">No payment events yet</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @else
            <div class="p-4 rounded-xl bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10 text-gray-400 italic">
                No subscription record found.
            </div>
        @endif
    </div>
</div>
