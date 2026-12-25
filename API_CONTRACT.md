# DENTALOS â€” Clinic & Platform API Contract (v3.1)

## 1. Base URL & Multi-Tenancy
ظٹط¹طھظ…ط¯ ط§ظ„ظ†ط¸ط§ظ… ط¹ظ„ظ‰ ط§ظ„ط¯ظˆظ…ظٹظ† ط§ظ„ظپط±ط¹ظٹ (Subdomain) ظ„طھط­ط¯ظٹط¯ ط§ظ„ط¹ظٹط§ط¯ط© (Tenant) طھظ„ظ‚ط§ط¦ظٹط§ظ‹ ظپظٹ ظƒظ„ ط·ظ„ط¨:
- **Local Development:** `http://{clinic_slug}.localhost:8000/api` (ظ…ط«ط§ظ„: `http://clinic1.localhost`)
- **Production:** `https://{clinic_slug}about:sanitized`

---

## 2. Standard Headers

| Header | Value | Required | Notes |
| :--- | :--- | :--- | :--- |
| `Accept` | `application/json` | Yes | ظ„ط¶ظ…ط§ظ† ط§ط³طھط¬ط§ط¨ط© JSON ط¯ط§ط¦ظ…ط§ظ‹ |
| `Content-Type` | `application/json` | Yes (POST / PUT / PATCH) | ظ†ظˆط¹ ط§ظ„ط¨ظٹط§ظ†ط§طھ ط§ظ„ظ…ط±ط³ظ„ط© (ط§ط³طھط®ط¯ظ… `multipart/form-data` ط¹ظ†ط¯ ط±ظپط¹ ط§ظ„ظ…ظ„ظپط§طھ) |
| `Authorization` | `Bearer {token}` | Yes (Protected Routes) | ط§ظ„طھظˆظƒظ† ط§ظ„ظ…ط³طھظ„ظ… ظ…ظ† طھط³ط¬ظٹظ„ ط§ظ„ط¯ط®ظˆظ„ |

---

## 3. Authentication Endpoints

### 3.1 Clinic Login & TOTP 2FA
- **Endpoint:** `POST /tenant/login`
- **Auth Required:** No
- **Request Body:**
  ```json
  {
    "email": "admin@clinic1.test",
    "password": "YOUR_PASSWORD"
  }
Use code with caution.
â€¢ Response (200 OK â€” ط¨ط¯ظˆظ† 2FA): {"token": "...", "session_id": "uuid", "scope": "tenant"}
â€¢ Response (202 Accepted â€” ط¹ظ†ط¯ طھظپط¹ظٹظ„ TOTP 2FA):json
{
  "message": "OTP required.",
  "otp_required": true,
  "challenge_token": "64-char-token-valid-120s",
  "expires_in": 120
}
Use code with caution.
â€¢ Verify OTP (POST /tenant/verify-otp): ظٹط±ط³ظ„ {"challenge_token": "...", "code": "123456"} (ظٹط¯ط¹ظ… ط§ظ„ط±ظ…ظˆط² ط§ظ„ط§ط­طھظٹط§ط·ظٹط© ظ„ظ…ط±ط© ظˆط§ط­ط¯ط©) â‍” 200 OK.
â€¢ Setup & Confirm TOTP (POST /tenant/otp/setup, POST /tenant/otp/confirm): ظٹطھط·ظ„ط¨ Bearer {token}.
â€¢ Forgot / Reset / Change Password:
	â€¢ POST /tenant/password/forgot ({"email": "..."} â‍” 200 OK ظ…ظˆط­ظ‘ط¯).
	â€¢ POST /tenant/password/reset ({"token": "...", "password": "...", "password_confirmation": "..."} â‍” 200 OK ظˆظٹظڈط¨ط·ظ„ ظƒظ„ ط§ظ„ط¬ظ„ط³ط§طھ ط§ظ„ط³ط§ط¨ظ‚ط©).
	â€¢ POST /tenant/change-password ({"current_password": "...", "password": "...", "password_confirmation": "..."} â‍” 200 OK ظˆظٹظڈط¨ط·ظ„ ط§ظ„ط¬ظ„ط³ط§طھ ط§ظ„ط£ط®ط±ظ‰).

3.2 Clinic Logout

â€¢ Endpoint: POST /tenant/logout
â€¢ Auth Required: Yes (Bearer {token})
â€¢ Response (200 OK): {"message": "Logged out."}

4. Dashboard Stats

â€¢ Endpoint: GET /clinic/dashboard/stats
â€¢ Auth Required: Yes (Active Clinic Member)
â€¢ Response (200 OK):json
{
  "data": {
    "date": "2026-12-11",
    "active_patients": 2,
    "active_providers": 2,
    "active_staff": 4,
    "branches_count": 2,
    "appointments": {
      "today_total": 0,
      "today_by_status": {},
      "upcoming_count": 1
    }
  }
}
Use code with caution.

5. Branches (branch.manage)

â€¢ GET /clinic/branches: ط¬ظ„ط¨ ظ‚ط§ط¦ظ…ط© ط§ظ„ظپط±ظˆط¹ ط§ظ„ظ…ط³ظ…ظˆط­ط© ظ„ظ„ظ…ط³طھط®ط¯ظ… (200 OK).
â€¢ POST /clinic/branches: ط¥ظ†ط´ط§ط، ظپط±ط¹ ط¬ط¯ظٹط¯ ط¶ظ…ظ† ط­ط¯ظˆط¯ ط§ظ„ط¨ط§ظ‚ط© (201 Created).
	â€¢ Body: {"code": "BR-03", "name": "West Clinic Branch", "phone": "0933999888", "email": "west@clinic.com", "address": "Damascus", "timezone": "Asia/Damascus"}

6. Staff & Roles (user.manage)

â€¢ GET /clinic/roles: ط¬ظ„ط¨ ظ‚ط§ط¦ظ…ط© ط§ظ„ط£ط¯ظˆط§ط± ط§ظ„ظ…طھط§ط­ط© ظ„ظ„ط¹ظٹط§ط¯ط© (Admin, Dentist, Financial Manager, Secretary) (200 OK).
â€¢ GET /clinic/staff: ط¬ظ„ط¨ ط¬ظ…ظٹط¹ ظ…ظˆط¸ظپظٹ ط§ظ„ط¹ظٹط§ط¯ط© ظ…ط¹ ط£ط¯ظˆط§ط±ظ‡ظ… ظˆظپط±ظˆط¹ظ‡ظ… (200 OK).
â€¢ POST /clinic/staff: ط¥ط¶ط§ظپط© ظ…ظˆط¸ظپ ط¬ط¯ظٹط¯ ط¶ظ…ظ† ط­ط¯ ط§ظ„ظ…ط³طھط®ط¯ظ…ظٹظ† ظپظٹ ط§ظ„ط¨ط§ظ‚ط© (201 Created).
	â€¢ Body: {"email": "dentist1@clinic1.test", "password": "YOUR_PASSWORD", "first_name": "Ahmad", "last_name": "Ali", "role_id": "uuid", "branch_ids": ["branch-uuid-1"]}
â€¢ PATCH /clinic/staff/{userId}/activate: طھظپط¹ظٹظ„ ط¹ط¶ظˆظٹط© ظ…ظˆط¸ظپ (200 OK).
â€¢ PATCH /clinic/staff/{userId}/deactivate: طھط¹ط·ظٹظ„ ط¹ط¶ظˆظٹط© ظ…ظˆط¸ظپ (200 OK, ظٹط¹ظٹط¯ 422 ط¹ظ†ط¯ ظ…ط­ط§ظˆظ„ط© طھط¹ط·ظٹظ„ ط§ظ„ط­ط³ط§ط¨ ط§ظ„ط´ط®طµظٹ).

7. Providers & Schedules (provider.manage, provider.schedule.manage)

â€¢ GET /clinic/providers: ط¬ظ„ط¨ ظ‚ط§ط¦ظ…ط© ط§ظ„ط£ط·ط¨ط§ط، ظˆط§ظ„ظ…ظ…ط§ط±ط³ظٹظ† (200 OK).
â€¢ POST /clinic/providers: ط¥ط¶ط§ظپط© ط·ط¨ظٹط¨/ظ…ظ…ط§ط±ط³ ط¶ظ…ظ† ط­ط¯ ط§ظ„ط¨ط§ظ‚ط© (201 Created).
	â€¢ Body: {"user_id": "uuid-or-null", "provider_type": "dentist", "specialty": "Orthodontics", "license_number": "LIC-901"}
â€¢ PATCH /clinic/providers/{id}/activate & /deactivate: طھظپط¹ظٹظ„/طھط¹ط·ظٹظ„ ط§ظ„ط·ط¨ظٹط¨ (200 OK).
â€¢ GET /clinic/provider-schedules?provider_id=&branch_id=: ط¹ط±ط¶ ط¬ط¯ط§ظˆظ„ ط§ظ„ط¯ظˆط§ظ… (200 OK).
â€¢ POST /clinic/provider-schedules: ط¥ط¶ط§ظپط© ط¬ط¯ظˆظ„ ط¯ظˆط§ظ… ظ…ط¹ ظپط­طµ ظ…ظ†ط¹ طھط¯ط§ط®ظ„ ط§ظ„ط£ظˆظ‚ط§طھ (201 Created | 422 ط¹ظ†ط¯ ظˆط¬ظˆط¯ طھط¯ط§ط®ظ„).
	â€¢ Body: {"branch_id": "uuid", "provider_id": "uuid", "weekday": 0, "start_time": "09:00", "end_time": "14:00", "slot_minutes": 30, "valid_from": "2026-12-11", "valid_to": null}
(ظ…ظ„ط§ط­ط¸ط©: weekday ظ…ظ† 0 = ط§ظ„ط£ط­ط¯ ط¥ظ„ظ‰ 6 = ط§ظ„ط³ط¨طھط› ظپظٹ Dart: date.weekday % 7).
â€¢ PATCH /clinic/provider-schedules/{id}/deactivate: طھط¹ط·ظٹظ„ ط¬ط¯ظˆظ„ ط¯ظˆط§ظ… (200 OK).

8. Patients, Consents & Documents (patient.*)

â€¢ GET /clinic/patients?search=&include_archived=0: ط§ظ„ط¨ط­ط« ظˆط¹ط±ط¶ ط§ظ„ظ…ط±ط¶ظ‰ (200 OK).
â€¢ GET /clinic/patients/{id}: ط¹ط±ط¶ ظ…ظ„ظپ ظ…ط±ظٹط¶ (200 OK).
â€¢ POST /clinic/patients: طھط³ط¬ظٹظ„ ظ…ط±ظٹط¶ ط¬ط¯ظٹط¯ (201 Created | 409 Conflict ط¹ظ†ط¯ ظˆط¬ظˆط¯ ط´ط¨ظ‡).
	â€¢ Body: {"first_name": "Sami", "last_name": "Khoury", "phone": "0933111222", "date_of_birth": "1995-05-10", "gender": "male", "national_id": "01010012345", "emergency_contact_name": "Rami Khoury", "emergency_contact_phone": "0944555666", "email": "sami@example.com", "address": "Damascus", "force": false}
	â€¢ Duplicate Warning (409 Conflict): ظٹط¹ظˆط¯ ط¨ظ‚ط§ط¦ظ…ط© similar_patientsط› ط¹ظ†ط¯ ط§ظ„طھط£ظƒظٹط¯ ظٹظڈط¹ط§ط¯ ط¥ط±ط³ط§ظ„ ط§ظ„ط·ظ„ط¨ ظ…ط¹ "force": true.
â€¢ PATCH /clinic/patients/{id}: طھط¹ط¯ظٹظ„ ط¨ظٹط§ظ†ط§طھ ط§ظ„ظ…ط±ظٹط¶ (200 OK).
â€¢ PATCH /clinic/patients/{id}/archive: ط£ط±ط´ظپط© ط§ظ„ظ…ط±ظٹط¶ ط¨ط¯ظˆظ† ط­ط°ظپ ط³ط¬ظ„ظ‡ (200 OK).

8.1 Patient Consents (patient.consent.manage)

â€¢ GET /clinic/patients/{patientId}/consents: ط¹ط±ط¶ ظ…ظˆط§ظپظ‚ط§طھ ط§ظ„ظ…ط±ظٹط¶ (200 OK).
â€¢ POST /clinic/patients/{patientId}/consents: طھط³ط¬ظٹظ„ ظ…ظˆط§ظپظ‚ط© (201 Created).
	â€¢ Body: {"consent_type": "treatment_general", "method": "written", "related_treatment_plan_id": null, "document_id": null}
(ظ‚ظٹظ… method: written, electronic, verbal).
â€¢ PATCH /clinic/patients/{patientId}/consents/{consentId}/revoke: ط¥ظ„ط؛ط§ط، ط§ظ„ظ…ظˆط§ظپظ‚ط© (200 OK).

8.2 Patient Documents (patient.document.upload, patient.document.view)

â€¢ GET /clinic/patients/{patientId}/documents: ط¹ط±ط¶ ظˆط«ط§ط¦ظ‚ ط§ظ„ظ…ط±ظٹط¶ (200 OK).
â€¢ POST /clinic/patients/{patientId}/documents: ط±ظپط¹ ظˆط«ظٹظ‚ط© (multipart/form-data, 201 Created | 422 ط¹ظ†ط¯ طھط¬ط§ظˆط² ط­ط¯ ط§ظ„طھط®ط²ظٹظ†).
	â€¢ Form Fields: document_type (string), file (pdf, jpg, jpeg, png, webp, doc, docx â€” max 10MB).
â€¢ GET /clinic/patients/{patientId}/documents/{documentId}/download: طھط­ظ…ظٹظ„ ط§ظ„ظ…ظ„ظپ ظ…ط¹ طھط³ط¬ظٹظ„ ط§ظ„طھط¯ظ‚ظٹظ‚ (200 File Stream).

9. Appointments (appointment.*)

â€¢ GET /clinic/appointments?branch_id=&provider_id=&patient_id=&status=&date=YYYY-MM-DD: ط¹ط±ط¶ ط§ظ„ظ…ظˆط§ط¹ظٹط¯ (200 OK).
â€¢ GET /clinic/appointments/availability?branch_id=&provider_id=&starts_at=&ends_at=: ظپط­طµ طھظˆظپط± ط§ظ„ط·ط¨ظٹط¨ (200 {data: {available: bool, reason: string|null}}).
â€¢ POST /clinic/appointments: ط­ط¬ط² ظ…ظˆط¹ط¯ ظ…ط¹ ظ‚ظپظ„ ظ„ظ…ظ†ط¹ ط§ظ„ط­ط¬ط² ط§ظ„ظ…ط²ط¯ظˆط¬ (201 Created | 422 ط¥ط°ط§ ظƒط§ظ† ط®ط§ط±ط¬ ط§ظ„ط¯ظˆط§ظ… ط£ظˆ ظ…طھط¹ط§ط±ط¶ط§ظ‹).
	â€¢ Body: {"branch_id": "uuid", "patient_id": "uuid", "provider_id": "uuid", "appointment_type": "checkup", "starts_at": "2026-12-13 10:00:00", "ends_at": "2026-12-13 10:30:00", "notes": "First checkup"}
â€¢ PATCH /clinic/appointments/{id}/reschedule: ط¥ط¹ط§ط¯ط© ط¬ط¯ظˆظ„ط© ظ…ظˆط¹ط¯ (scheduled ط£ظˆ confirmed) ظˆط¥ط¹ط§ط¯طھظ‡ ظ„ط­ط§ظ„ط© scheduled (200 OK).
	â€¢ Body: {"starts_at": "2026-12-13 11:00:00", "ends_at": "2026-12-13 11:30:00"}
â€¢ PATCH /clinic/appointments/{id}/status: طھط؛ظٹظٹط± ط­ط§ظ„ط© ط§ظ„ظ…ظˆط¹ط¯ (200 OKطŒ ظˆظٹط¯ط¹ظ… طµظ„ط§ط­ظٹط© appointment.status.override ظ„ظ„ط£ط¯ظ…ظ†).
	â€¢ Allowed Statuses: confirmed, checked_in, in_progress, completed, cancelled, no_show
	â€¢ Body: {"status": "cancelled", "cancellation_reason": "Patient requested"} (ط³ط¨ط¨ ط§ظ„ط¥ظ„ط؛ط§ط، ط¥ظ„ط²ط§ظ…ظٹ ط¹ظ†ط¯ cancelled).
â€¢ GET /clinic/appointments/{id}/history: ط³ط¬ظ„ طھط؛ظٹظٹط±ط§طھ ط­ط§ظ„ط© ط§ظ„ظ…ظˆط¹ط¯ (200 OK).


10. Patient Invoices & Payments (invoice.*, payment.record)

â€¢ GET /clinic/invoices?patient_id=&status=: ط¹ط±ط¶ ط§ظ„ظپظˆط§طھظٹط± (200 OK).
â€¢ GET /clinic/invoices/{id}: ط¹ط±ط¶ طھظپط§طµظٹظ„ ط§ظ„ظپط§طھظˆط±ط© ظˆط¨ظ†ظˆط¯ظ‡ط§ ظˆظ…ط¯ظپظˆط¹ط§طھظ‡ط§ (200 OK).
â€¢ POST /clinic/invoices: ط¥ظ†ط´ط§ط، ظپط§طھظˆط±ط© ظ…ط³ظˆط¯ط© draft ط¨ط¹ظ…ظ„ط© ط§ظ„ط¹ظٹط§ط¯ط© (201 Created).
	â€¢ Body: {"branch_id": "uuid", "patient_id": "uuid", "appointment_id": null, "insurance_note": "Optional text", "due_date": "2026-12-30"}
â€¢ GET /clinic/patients/{patientId}/unbilled-procedures: ط¹ط±ط¶ ط§ظ„ط¥ط¬ط±ط§ط،ط§طھ ط§ظ„ظ…ظ†ظپظ‘ط°ط© ط§ظ„ظ…ظƒطھظ…ظ„ط© ط؛ظٹط± ط§ظ„ظ…ظپظˆطھط±ط© (200 OK).
â€¢ POST /clinic/invoices/{id}/items: ط¥ط¶ط§ظپط© ط¨ظ†ط¯ ظ„ظپط§طھظˆط±ط© ظ…ط³ظˆط¯ط© (201 Created).
	â€¢ Body: {"performed_procedure_id": null, "procedure_id": null, "description": "Checkup", "quantity": 1, "unit_price": 100, "discount_amount": 0, "tax_amount": 0}
â€¢ DELETE /clinic/invoices/{id}/items/{itemId}: ط­ط°ظپ ط¨ظ†ط¯ ظ…ظ† ظپط§طھظˆط±ط© ظ…ط³ظˆط¯ط© (200 OK).
â€¢ PATCH /clinic/invoices/{id}/issue: ط¥طµط¯ط§ط± ط§ظ„ظپط§طھظˆط±ط© ظˆطھط­ظˆظٹظ„ظ‡ط§ ط¥ظ„ظ‰ issued (200 OK).
â€¢ POST /clinic/invoices/{id}/payments: طھط³ط¬ظٹظ„ ط¯ظپط¹ط© ظƒط§ظ…ظ„ط© ط£ظˆ ط¬ط²ط¦ظٹط© (201 Created | 422 ط¹ظ†ط¯ ط§ظ„ط¯ظپط¹ ط§ظ„ط²ط§ط¦ط¯).
	â€¢ Body: {"amount": 40, "payment_method": "cash", "reference_number": "REC-001", "paid_at": "2026-12-11 17:30:00"}


11. Inventory (inventory.*)

â€¢ GET /clinic/inventory/items: ط¹ط±ط¶ ط£طµظ†ط§ظپ ط§ظ„ظ…ط®ط²ظˆظ† ط§ظ„ظ†ط´ط·ط© ظˆط£ط±طµط¯طھظ‡ط§ (200 OK).
â€¢ POST /clinic/inventory/transactions: طھط³ط¬ظٹظ„ ط­ط±ظƒط© ظ…ط®ط²ظˆظ† (purchase, consumption, return) ظ…ط¹ ظ…ظ†ط¹ ط§ظ„ط±طµظٹط¯ ط§ظ„ط³ط§ظ„ط¨ (201 Created).
	â€¢ Body: {"branch_id": "uuid", "item_id": "uuid", "lot_id": null, "type": "purchase", "quantity": 10, "unit_cost": 5.5, "reason": "Restock"}
â€¢ POST /clinic/inventory/consumptions: طھط³ط¬ظٹظ„ ط§ط³طھظ‡ظ„ط§ظƒ ظ…ظˆط§ط¯ ظٹط¯ظˆظٹ (201 Created).
	â€¢ Body: {"branch_id": "uuid", "item_id": "uuid", "lot_id": null, "quantity": 2, "patient_id": null, "appointment_id": null, "performed_procedure_id": null, "reason": "Treatment usage"}
â€¢ POST /clinic/inventory/shipments: ط§ط³طھظ„ط§ظ… ط´ط­ظ†ط© ظ…ط®ط²ظˆظ† ظˆط¥ظ†ط´ط§ط، ط¯ظپط¹ط§طھ lots (201 Created).
	â€¢ Body: {"branch_id": "uuid", "supplier_id": null, "lines": [{"item_id": "uuid", "quantity": 20, "unit_cost": 5, "lot_number": "LOT-101", "expiry_date": "2028-01-01"}]}

12. Dental Labs & Lab Orders (lab.*)

â€¢ GET /clinic/labs: ط¹ط±ط¶ ظ‚ط§ط¦ظ…ط© ظ…ط®ط§ط¨ط± ط§ظ„ط£ط³ظ†ط§ظ† (200 OK).
â€¢ POST /clinic/labs: ط¥ط¶ط§ظپط© ظ…ط®ط¨ط± ط£ط³ظ†ط§ظ† (201 Created).
	â€¢ Body: {"name": "Damascus Dental Lab", "contact_person": "Hani", "phone": "0933444555", "email": "lab@example.com", "address": "Damascus", "avg_turnaround_days": 4}
â€¢ PUT /clinic/labs/{id}: طھط¹ط¯ظٹظ„ ط¨ظٹط§ظ†ط§طھ ظ…ط®ط¨ط± (200 OK).
â€¢ GET /clinic/lab-orders: ط¹ط±ط¶ ط·ظ„ط¨ط§طھ ط§ظ„ظ…ط®ط¨ط± (200 OK).
â€¢ POST /clinic/lab-orders: ط¥ظ†ط´ط§ط، ط·ظ„ط¨ ظ…ط®ط¨ط± ط¨ط­ط§ظ„ط© draft (201 Created).
	â€¢ Body: {"lab_id": "uuid", "patient_id": "uuid", "provider_id": null, "appointment_id": null, "delivery_appointment_id": null, "prosthetic_type": "Zirconia Crown", "tooth_numbers": ["11", "21"], "shade_code": "A2", "material": "Zirconia", "expected_delivery_date": "2026-12-18", "lab_cost": 85, "notes": "Urgent"}
â€¢ PATCH /clinic/lab-orders/{id}: طھط­ط¯ظٹط« ط­ط§ظ„ط©/طھطھط¨ط¹ ط·ظ„ط¨ ط§ظ„ظ…ط®ط¨ط± (sent, in_production, delivered, cancelled) (200 OK).
	â€¢ Body: {"status": "sent", "expected_delivery_date": "2026-12-18", "notes": "Sent via courier"}
â€¢ PATCH /clinic/lab-orders/{orderId}/issues/{issueId}/resolve: ط­ظ„ ظ…ط´ظƒظ„ط© ظ…ظپطھظˆط­ط© ظپظٹ ط·ظ„ط¨ ظ…ط®ط¨ط± (200 OK).
	â€¢ Body: {"resolution": "Adjusted shade and re-sent"}

13. Notifications (notification.manage) & Standard Error Codes

â€¢ GET /clinic/notifications?status=&notification_type=: ط¹ط±ط¶ ط¥ط´ط¹ط§ط±ط§طھ ط§ظ„ظ…ط³طھط®ط¯ظ… ظˆط¥ط´ط¹ط§ط±ط§طھ ظ…ط±ط¶ظ‰ ط§ظ„ط¹ظٹط§ط¯ط© (200 OK).
â€¢ PATCH /clinic/notifications/{id}/read: طھط­ط¯ظٹط¯ ط¥ط´ط¹ط§ط± ظƒظ…ظ‚ط±ظˆط، (200 OK).
â€¢ Standard Error Codes:
	â€¢ 401 Unauthenticated: طھظˆظƒظ† ظ…ظپظ‚ظˆط¯/ظ…ظ†طھظ‡ظٹ ط£ظˆ ظ„ط§ ظٹطھط¨ط¹ ظ„ظ„ط¹ظٹط§ط¯ط© ط§ظ„ط­ط§ظ„ظٹط©.
	â€¢ 403 Forbidden: ط§ظ„ظ…ط³طھط®ط¯ظ… ظ„ط§ ظٹظ…ظ„ظƒ ط§ظ„طµظ„ط§ط­ظٹط© ط§ظ„ظ…ط·ظ„ظˆط¨ط© ظ„ظ‡ط°ط§ ط§ظ„ط¥ط¬ط±ط§ط،.
	â€¢ 404 Not Found: ط§ظ„ط³ط¬ظ„ ط£ظˆ ط§ظ„ط¹ظٹط§ط¯ط© ط؛ظٹط± ظ…ظˆط¬ظˆط¯ط©.
	â€¢ 409 Conflict: طھط­ط°ظٹط± طھط´ط§ط¨ظ‡ ط¨ظٹط§ظ†ط§طھ ظ…ط±ظٹط¶ ط¹ظ†ط¯ ط§ظ„طھط³ط¬ظٹظ„.
	â€¢ 422 Unprocessable Entity: ط®ط·ط£ ظپظٹ ط§ظ„ظ…ط¯ط®ظ„ط§طھ ط£ظˆ طھط¬ط§ظˆط² ط­ط¯ظˆط¯ ط§ظ„ط¨ط§ظ‚ط© ط£ظˆ طھط¹ط§ط±ط¶ ط²ظ…ظ†ظٹ ط£ظˆ ظ…ط®ط²ظˆظ† ط؛ظٹط± ظƒط§ظپظچ.

14. Dentist Clinical Records (clinical.*)


14.1 Medical History, Allergies & Dental Chart

â€¢ POST /clinic/patients/{patientId}/medical-history (clinical.medical_history.manage):
	â€¢ Body: {"condition_name": "Hypertension", "details": "Controlled", "status": "chronic", "diagnosed_at": "2020-01-01"} â‍” 201 Created
â€¢ PATCH /clinic/patients/{patientId}/medical-history/{historyId}: طھط­ط¯ظٹط« ط³ط¬ظ„ ط§ظ„طھط§ط±ظٹط® ط§ظ„ط·ط¨ظٹ (200 OK).
â€¢ POST /clinic/patients/{patientId}/allergies (clinical.allergy.manage):
	â€¢ Body: {"allergen": "Penicillin", "reaction": "Rash", "severity": "severe"} â‍” 201 Created
â€¢ PATCH /clinic/patients/{patientId}/allergies/{allergyId}/resolve: ط¥ط؛ظ„ط§ظ‚ ط§ظ„ط­ط³ط§ط³ظٹط© ط¯ظˆظ† ط­ط°ظپظ‡ط§ (200 OK).
â€¢ POST /clinic/patients/{patientId}/dental-chart (clinical.chart.manage):
	â€¢ Body: {"tooth_number": "16", "surface": "occlusal", "condition_code": "caries", "diagnosis": "Deep caries", "status": "active"} â‍” 201 Created
â€¢ GET /clinic/patients/{patientId}/clinical-history (clinical.history.view): ط¹ط±ط¶ ط§ظ„ط³ط¬ظ„ ط§ظ„ط³ط±ظٹط±ظٹ ط§ظ„ط´ط§ظ…ظ„ ظ„ظ„ظ…ط±ظٹط¶ (200 OK).

14.2 Procedure Catalog & Materials

â€¢ Admin Default Fee (US-ADM-39): ظٹظ…ظƒظ† ظ„ظ„ط£ط¯ظ…ظ† طھظ…ط±ظٹط± default_fee (ط±ظ‚ظ… >= 0) ط¶ظ…ظ† POST /clinic/procedures ط£ظˆ PATCH /clinic/procedures/{id}ط› ط¨ظٹظ†ظ…ط§ ظٹظڈط±ظپط¶ ط§ظ„ط­ظ‚ظ„ ظ„ظ„ط·ط¨ظٹط¨.
â€¢ GET /clinic/procedures: ط¹ط±ط¶ ط¯ظ„ظٹظ„ ط§ظ„ط¥ط¬ط±ط§ط،ط§طھ (200 OK).
â€¢ POST /clinic/procedures (procedure.catalog.manage): ط¥ظ†ط´ط§ط، ط¥ط¬ط±ط§ط، (default_fee ظ„ظ„ظ€ Admin ظپظ‚ط·) (201 Created).
	â€¢ Body: {"code": "PROC-101", "name": "Composite Filling", "category": "Restorative", "default_duration_minutes": 45, "requires_lab": false}
â€¢ PATCH /clinic/procedures/{id}: طھط¹ط¯ظٹظ„ ط£ظˆ طھط¹ط·ظٹظ„ ط¥ط¬ط±ط§ط، (200 OK).
â€¢ POST /clinic/procedures/{procedureId}/materials (procedure.material.manage): ط±ط¨ط· ظ…ط§ط¯ط© ظ…ظ† ط§ظ„ظ…ط®ط²ظˆظ† ط¨ط§ظ„ط¥ط¬ط±ط§ط، (201 Created).
	â€¢ Body: {"inventory_item_id": "uuid", "standard_quantity": 1.5, "is_optional": false}

14.3 Treatment Plans (treatment_plan.*)

â€¢ POST /clinic/treatment-plans: ط¥ظ†ط´ط§ط، ط®ط·ط© ط¹ظ„ط§ط¬ظٹط© ط¨ط­ط§ظ„ط© draft (201 Created).
	â€¢ Body: {"patient_id": "uuid", "title": "Full Restorative Plan", "description": "...", "estimated_total": 150, "planned_start_date": "2026-12-15", "planned_end_date": "2026-12-30"}
â€¢ GET /clinic/treatment-plans/{id}: ط¹ط±ط¶ ط§ظ„ط®ط·ط© ظˆظ…ط±ط§ط­ظ„ظ‡ط§ ظˆط®ط·ظˆط§طھظ‡ط§ ظˆظ…ظˆط§ظپظ‚ط§طھظ‡ط§ (200 OK).
â€¢ POST /clinic/treatment-plans/{planId}/phases: ط¥ط¶ط§ظپط© ظ…ط±ط­ظ„ط© ظ„ظ„ط®ط·ط© (201 Created).
	â€¢ Body: {"phase_number": 1, "title": "Phase 1", "estimated_cost": 150}
â€¢ POST /clinic/treatment-plans/{planId}/steps: ط¥ط¶ط§ظپط© ط®ط·ظˆط© ط¹ظ„ط§ط¬ظٹط© ظ„ظ…ط±ط­ظ„ط© (201 Created).
	â€¢ Body: {"phase_id": "uuid", "procedure_id": "uuid", "step_number": 1, "tooth_number": "16", "estimated_cost": 150}
â€¢ PATCH /clinic/treatment-plans/{planId}/status: طھط؛ظٹظٹط± ط­ط§ظ„ط© ط§ظ„ط®ط·ط© (proposed, in_progress, completed, cancelled) (200 OK).
â€¢ POST /clinic/treatment-plans/{planId}/accept: ظ‚ط¨ظˆظ„ ط§ظ„ط®ط·ط© ط§ظ„ط¹ظ„ط§ط¬ظٹط© (ظ…ظ† proposed ط¥ظ„ظ‰ accepted) ظ…ط¹ طھط³ط¬ظٹظ„ ظ…ظˆط§ظپظ‚ط© ط§ظ„ظ…ط±ظٹط¶ طھظ„ظ‚ط§ط¦ظٹط§ظ‹ (200 OK).
	â€¢ Body: {"method": "written", "document_id": null}

14.4 Clinical Notes, Performed Procedures, X-Rays & Voice Notes

â€¢ POST /clinic/clinical-notes (clinical.note.manage): ط¥ظ†ط´ط§ط، ظ…ظ„ط§ط­ط¸ط© ط³ط±ظٹط±ظٹط© draft (201 Created).
	â€¢ Body: {"patient_id": "uuid", "appointment_id": null, "note_type": "soap", "subjective": "...", "objective": "...", "assessment": "...", "plan": "..."}
â€¢ PATCH /clinic/clinical-notes/{id}: طھط¹ط¯ظٹظ„ ظ…ظ„ط§ط­ط¸ط© draft (200 OK).
â€¢ POST /clinic/clinical-notes/{id}/sign: طھظˆظ‚ظٹط¹ ط§ظ„ظ…ظ„ط§ط­ط¸ط© (signed) (200 OK).
â€¢ POST /clinic/clinical-notes/{id}/amend: طھط¹ط¯ظٹظ„ ظ…ظ„ط§ط­ط¸ط© ظ…ظˆظ‚ظ‘ط¹ط© ظ…ط¹ ط­ظپط¸ ط§ظ„ظ†ط³ط®ط© ط§ظ„ط³ط§ط¨ظ‚ط© (amended) (200 OK).
â€¢ GET /clinic/clinical-notes/{id}/versions: ط¹ط±ط¶ ط³ط¬ظ„ ط¥طµط¯ط§ط±ط§طھ ط§ظ„ظ…ظ„ط§ط­ط¸ط© ط§ظ„ظ…ط¹ط¯ظ‘ظ„ط© (200 OK).
â€¢ POST /clinic/performed-procedures (clinical.procedure.record): طھط³ط¬ظٹظ„ ط¥ط¬ط±ط§ط، ظ…ظ†ظپظ‘ط° (201 Created).
	â€¢ Body: {"patient_id": "uuid", "procedure_id": "uuid", "appointment_id": null, "treatment_plan_step_id": null, "clinical_note_id": null, "tooth_number": "16", "surfaces": "O", "fee_charged": 120, "fee_override_reason": null, "status": "completed"}
â€¢ POST /clinic/xrays (clinical.xray.manage): ط±ظپط¹ طµظˆط±ط© ط£ط´ط¹ط© (multipart/form-data: patient_id, xray_type, file) (201 Created).
â€¢ POST /clinic/xrays/{id}/reviews: ط¥ط¶ط§ظپط© ظ…ط±ط§ط¬ط¹ط© ط·ط¨ظٹط© ظ„طµظˆط±ط© ط£ط´ط¹ط© (201 Created).
	â€¢ Body: {"review_notes": "Periapical radiolucency noted on #16"}
â€¢ POST /clinic/voice-notes (clinical.voice_note.manage): ط±ظپط¹ ظ…ظ„ط§ط­ط¸ط© طµظˆطھظٹط© (multipart/form-data: patient_id, file) (201 Created).
â€¢ POST /clinic/voice-notes/{id}/confirm: طھط£ظƒظٹط¯ ظ…ط±ط§ط¬ط¹ط© ط§ظ„ظ…ظ„ط§ط­ط¸ط© ط§ظ„طµظˆطھظٹط© (200 OK).
â€¢ POST /clinic/voice-notes/transcribe (clinical.voice_note.manage): طھظپط±ظٹط؛ ظ…ظ„ظپ طµظˆطھظٹ (multipart/form-data: file ط¨طµظٹط؛ط© mp3, wav, m4a, ogg, webm â€” max 25MB) ط¥ظ„ظ‰ ظ…ط³ظˆط¯ط© ظ†طµظٹط© ظ„ظ„ط·ط¨ظٹط¨ ط§ظ„ظ†ط´ط· ظپظ‚ط· ط¯ظˆظ† ط­ظپط¸ (200 OK: {"message": "Draft transcription. Review before saving.", "draft": "...", "status": "draft"}).

14.5 Dentist Lab Files & Issues

â€¢ GET /clinic/lab-orders/{orderId}/files (lab.file.view): ط¹ط±ط¶ ظ…ظ„ظپط§طھ ط·ظ„ط¨ ط§ظ„ظ…ط®ط¨ط± (200 OK).
â€¢ POST /clinic/lab-orders/{orderId}/files (lab.file.upload): ط±ظپط¹ ظ†طھظٹط¬ط©/ظ…ظ„ظپ ظ…ط®ط¨ط± (multipart/form-data: file_type [lab_result|invoice|other], file) (201 Created).
â€¢ POST /clinic/lab-orders/{orderId}/issues (lab.issue.report): ط§ظ„ط¥ط¨ظ„ط§ط؛ ط¹ظ† ظ…ط´ظƒظ„ط© ظپظٹ ط·ظ„ط¨ ظ…ط®ط¨ط± (201 Created).
	â€¢ Body: {"issue_type": "shade_mismatch", "description": "Shade does not match A2"}

15. Financial Manager (invoice.*, expense.*, inventory.*, feature.view, subscription.*, report.*)


15.1 Invoice Cancellation, Credit Notes, Patient Financial History & Expenses

â€¢ PATCH /clinic/invoices/{id}/cancel (invoice.cancel): ط¥ظ„ط؛ط§ط، ظپط§طھظˆط±ط© draft ط£ظˆ issued ط¨ط´ط±ط· amount_paid = 0 (200 OK).
â€¢ POST /clinic/invoices/{id}/credit-notes (invoice.credit_note.issue): ط¥طµط¯ط§ط± ط¥ط´ط¹ط§ط± ط¯ط§ط¦ظ† ط¹ظ„ظ‰ ظپط§طھظˆط±ط© ظپظٹظ‡ط§ ظ…ط¯ظپظˆط¹ط§طھ (201 Created).
	â€¢ Body: {"amount": 10, "reason": "Discount adjustment after payment"}
â€¢ GET /clinic/patients/{patientId}/financial-history (financial.history.view): ط¹ط±ط¶ ط§ظ„ظپظˆط§طھظٹط± ظ…ط¹ balance ظˆط§ظ„ظ…ط¯ظپظˆط¹ط§طھ ظˆط¥ط´ط¹ط§ط±ط§طھ ط§ظ„ط¯ط§ط¦ظ† (200 OK).
â€¢ POST /clinic/expenses (expense.manage): طھط³ط¬ظٹظ„ ظ…طµط±ظˆظپ ظ„ظ„ط¹ظٹط§ط¯ط© ظ…ط¹ ط¥ظٹطµط§ظ„ ط§ط®طھظٹط§ط±ظٹ multipart/form-data (201 Created).
	â€¢ Fields: branch_id (nullable uuid), supplier_id (nullable uuid), category, description, amount, expense_date, payment_method, receipt_file (optional: pdf, jpg, jpeg, png, webp â€” max 10MB).

15.2 Suppliers & Admin Inventory Management

â€¢ GET /clinic/suppliers / POST /clinic/suppliers / PATCH /clinic/suppliers/{id} (inventory.supplier.manage).
â€¢ POST /clinic/inventory/items / PATCH /clinic/inventory/items/{id} (inventory.item.manage).
â€¢ PATCH /clinic/inventory/lots/{id} (inventory.lot.manage): طھط­ط¯ظٹط« status (available, quarantined, expired, depleted) ظˆ expiry_date.
â€¢ POST /clinic/inventory/admin-transactions (inventory.item.manage): ط¬ظ…ظٹط¹ ط­ط±ظƒط§طھ ط§ظ„ظ…ط®ط²ظˆظ† ط¨ظ…ط§ ظپظٹظ‡ط§ adjustment, transfer, expiry (طھطھط·ظ„ط¨ direction ظˆ reason ظ„ظ„ظ€ adjustment/transfer).

15.3 Feature Bank, Platform Subscription & Stripe Checkout

â€¢ GET /clinic/features (feature.view): ط¹ط±ط¶ ظ…ظٹط²ط§طھ ط§ظ„ط¹ظٹط§ط¯ط© ظ…ط¹ derived_state ظˆ limit_value ظˆ current_usage (200 OK).
â€¢ GET /clinic/subscription (subscription.view): ط¹ط±ط¶ ط§ظ„ط§ط´طھط±ط§ظƒ ط§ظ„ط­ط§ظ„ظٹ current ظˆط³ط¬ظ„ ط§ظ„ظپطھط±ط§طھ history (200 OK).
â€¢ POST /clinic/subscription/pay (subscription.pay): ط¥ظ†ط´ط§ط، ط¬ظ„ط³ط© Stripe Checkout ظپظٹ ظˆط¶ط¹ Test ظ…ط¹ metadata.tenant_id ظˆط±ط¨ط· stripe_customer_id (200 OK).
â€¢ POST /api/webhooks/stripe (UC113): ط§ط³طھظ‚ط¨ط§ظ„ ط£ط­ط¯ط§ط« Stripe ظ…ط¹ ط§ظ„طھط­ظ‚ظ‚ ط§ظ„ط¥ظ„ط²ط§ظ…ظٹ ظ…ظ† Stripe-Signature ظˆظ…ظ†ط¹ ط§ظ„طھظƒط±ط§ط± (Idempotency) ط¹ط¨ط± provider_event_id.

15.4 Financial & Operational Reports

â€¢ POST /clinic/reports/run: طھط´ط؛ظٹظ„ طھظ‚ط±ظٹط± ظˆطھط³ط¬ظٹظ„ظ‡ ظپظٹ report_run (200 OK).
	â€¢ Body: {"report_type": "financial_summary", "date_from": "2026-12-01", "date_to": "2026-12-17", "branch_id": null, "category": null}
	â€¢ Allowed report_type: financial_summary, expense_report, inventory_report, operational_summary.
â€¢ GET /clinic/reports/history (report.clinic.generate): ط¹ط±ط¶ ط¢ط®ط± 50 ط¹ظ…ظ„ظٹط© طھط´ط؛ظٹظ„ طھظ‚ط§ط±ظٹط± (200 OK).

16. Current User Context & Extended Admin APIs

â€¢ GET /clinic/me: ظٹط¹ظٹط¯ ط¨ظٹط§ظ†ط§طھ ط§ظ„ظ…ط³طھط®ط¯ظ… ط§ظ„ط­ط§ظ„ظٹطŒ provider_idطŒ ط§ظ„ط¯ظˆط± roleطŒ ظ…طµظپظˆظپط© ط§ظ„طµظ„ط§ط­ظٹط§طھ permissionsطŒ ظˆط§ظ„ظپط±ظˆط¹ ط§ظ„ظ…ط³ظ…ظˆط­ط© branches (200 OK).
â€¢ PATCH /clinic/patients/{id}/unarchive (patient.archive): ط§ط³طھط¹ط§ط¯ط© ظ…ط±ظٹط¶ ظ…ط¤ط±ط´ظپ ط¥ظ„ظ‰ active (200 OK).
â€¢ PATCH /clinic/branches/{id} ظˆ PATCH /clinic/branches/{id}/deactivate (branch.manage): طھط¹ط¯ظٹظ„ ط£ظˆ طھط¹ط·ظٹظ„ ظپط±ط¹ (200 OK).
â€¢ GET /clinic/permissions ظˆ POST /clinic/roles (role.manage): ط¹ط±ط¶ طµظ„ط§ط­ظٹط§طھ ط§ظ„ط¹ظٹط§ط¯ط© ظˆط¥ظ†ط´ط§ط، ط¯ظˆط± ظ…ط®طµطµ (200 OK / 201 Created).
â€¢ GET /clinic/settings ظˆ PATCH /clinic/settings (tenant.settings.manage): ط¹ط±ط¶ ظˆطھط­ط¯ظٹط« ط¨ظٹط§ظ†ط§طھ ط§ظ„ط¹ظٹط§ط¯ط© ظˆط¥ط¹ط¯ط§ط¯ط§طھظ‡ط§ (200 OK).
â€¢ PATCH /clinic/features/{featureId}/toggle (feature.manage): طھظپط¹ظٹظ„ ط£ظˆ طھط¹ط·ظٹظ„ ظ…ظٹط²ط© ظ„ظ„ط¹ظٹط§ط¯ط© (200 OK).
â€¢ GET /clinic/audit-logs (audit.view): ط¹ط±ط¶ ط³ط¬ظ„ ط§ظ„طھط¯ظ‚ظٹظ‚ ط§ظ„ط®ط§طµ ط¨ط§ظ„ط¹ظٹط§ط¯ط© (200 OK).
