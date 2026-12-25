# DENTALOS أ¢â‚¬â€‌ Clinic & Platform API Contract (v3.1)

## 1. Base URL & Multi-Tenancy
ط¸ظ¹ط·آ¹ط·ع¾ط¸â€¦ط·آ¯ ط·آ§ط¸â€‍ط¸â€ ط·آ¸ط·آ§ط¸â€¦ ط·آ¹ط¸â€‍ط¸â€° ط·آ§ط¸â€‍ط·آ¯ط¸ث†ط¸â€¦ط¸ظ¹ط¸â€  ط·آ§ط¸â€‍ط¸ظ¾ط·آ±ط·آ¹ط¸ظ¹ (Subdomain) ط¸â€‍ط·ع¾ط·آ­ط·آ¯ط¸ظ¹ط·آ¯ ط·آ§ط¸â€‍ط·آ¹ط¸ظ¹ط·آ§ط·آ¯ط·آ© (Tenant) ط·ع¾ط¸â€‍ط¸â€ڑط·آ§ط·آ¦ط¸ظ¹ط·آ§ط¸â€¹ ط¸ظ¾ط¸ظ¹ ط¸ئ’ط¸â€‍ ط·آ·ط¸â€‍ط·آ¨:
- **Local Development:** `http://{clinic_slug}.localhost:8000/api` (ط¸â€¦ط·آ«ط·آ§ط¸â€‍: `http://clinic1.localhost`)
- **Production:** `https://{clinic_slug}about:sanitized`

---

## 2. Standard Headers

| Header | Value | Required | Notes |
| :--- | :--- | :--- | :--- |
| `Accept` | `application/json` | Yes | ط¸â€‍ط·آ¶ط¸â€¦ط·آ§ط¸â€  ط·آ§ط·آ³ط·ع¾ط·آ¬ط·آ§ط·آ¨ط·آ© JSON ط·آ¯ط·آ§ط·آ¦ط¸â€¦ط·آ§ط¸â€¹ |
| `Content-Type` | `application/json` | Yes (POST / PUT / PATCH) | ط¸â€ ط¸ث†ط·آ¹ ط·آ§ط¸â€‍ط·آ¨ط¸ظ¹ط·آ§ط¸â€ ط·آ§ط·ع¾ ط·آ§ط¸â€‍ط¸â€¦ط·آ±ط·آ³ط¸â€‍ط·آ© (ط·آ§ط·آ³ط·ع¾ط·آ®ط·آ¯ط¸â€¦ `multipart/form-data` ط·آ¹ط¸â€ ط·آ¯ ط·آ±ط¸ظ¾ط·آ¹ ط·آ§ط¸â€‍ط¸â€¦ط¸â€‍ط¸ظ¾ط·آ§ط·ع¾) |
| `Authorization` | `Bearer {token}` | Yes (Protected Routes) | ط·آ§ط¸â€‍ط·ع¾ط¸ث†ط¸ئ’ط¸â€  ط·آ§ط¸â€‍ط¸â€¦ط·آ³ط·ع¾ط¸â€‍ط¸â€¦ ط¸â€¦ط¸â€  ط·ع¾ط·آ³ط·آ¬ط¸ظ¹ط¸â€‍ ط·آ§ط¸â€‍ط·آ¯ط·آ®ط¸ث†ط¸â€‍ |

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
أ¢â‚¬آ¢ Response (200 OK أ¢â‚¬â€‌ ط·آ¨ط·آ¯ط¸ث†ط¸â€  2FA): {"token": "...", "session_id": "uuid", "scope": "tenant"}
أ¢â‚¬آ¢ Response (202 Accepted أ¢â‚¬â€‌ ط·آ¹ط¸â€ ط·آ¯ ط·ع¾ط¸ظ¾ط·آ¹ط¸ظ¹ط¸â€‍ TOTP 2FA):json
{
  "message": "OTP required.",
  "otp_required": true,
  "challenge_token": "64-char-token-valid-120s",
  "expires_in": 120
}
Use code with caution.
أ¢â‚¬آ¢ Verify OTP (POST /tenant/verify-otp): ط¸ظ¹ط·آ±ط·آ³ط¸â€‍ {"challenge_token": "...", "code": "123456"} (ط¸ظ¹ط·آ¯ط·آ¹ط¸â€¦ ط·آ§ط¸â€‍ط·آ±ط¸â€¦ط¸ث†ط·آ² ط·آ§ط¸â€‍ط·آ§ط·آ­ط·ع¾ط¸ظ¹ط·آ§ط·آ·ط¸ظ¹ط·آ© ط¸â€‍ط¸â€¦ط·آ±ط·آ© ط¸ث†ط·آ§ط·آ­ط·آ¯ط·آ©) أ¢â€چâ€‌ 200 OK.
أ¢â‚¬آ¢ Setup & Confirm TOTP (POST /tenant/otp/setup, POST /tenant/otp/confirm): ط¸ظ¹ط·ع¾ط·آ·ط¸â€‍ط·آ¨ Bearer {token}.
أ¢â‚¬آ¢ Forgot / Reset / Change Password:
	أ¢â‚¬آ¢ POST /tenant/password/forgot ({"email": "..."} أ¢â€چâ€‌ 200 OK ط¸â€¦ط¸ث†ط·آ­ط¸â€کط·آ¯).
	أ¢â‚¬آ¢ POST /tenant/password/reset ({"token": "...", "password": "...", "password_confirmation": "..."} أ¢â€چâ€‌ 200 OK ط¸ث†ط¸ظ¹ط¸عˆط·آ¨ط·آ·ط¸â€‍ ط¸ئ’ط¸â€‍ ط·آ§ط¸â€‍ط·آ¬ط¸â€‍ط·آ³ط·آ§ط·ع¾ ط·آ§ط¸â€‍ط·آ³ط·آ§ط·آ¨ط¸â€ڑط·آ©).
	أ¢â‚¬آ¢ POST /tenant/change-password ({"current_password": "...", "password": "...", "password_confirmation": "..."} أ¢â€چâ€‌ 200 OK ط¸ث†ط¸ظ¹ط¸عˆط·آ¨ط·آ·ط¸â€‍ ط·آ§ط¸â€‍ط·آ¬ط¸â€‍ط·آ³ط·آ§ط·ع¾ ط·آ§ط¸â€‍ط·آ£ط·آ®ط·آ±ط¸â€°).

3.2 Clinic Logout

أ¢â‚¬آ¢ Endpoint: POST /tenant/logout
أ¢â‚¬آ¢ Auth Required: Yes (Bearer {token})
أ¢â‚¬آ¢ Response (200 OK): {"message": "Logged out."}

4. Dashboard Stats

أ¢â‚¬آ¢ Endpoint: GET /clinic/dashboard/stats
أ¢â‚¬آ¢ Auth Required: Yes (Active Clinic Member)
أ¢â‚¬آ¢ Response (200 OK):json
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

أ¢â‚¬آ¢ GET /clinic/branches: ط·آ¬ط¸â€‍ط·آ¨ ط¸â€ڑط·آ§ط·آ¦ط¸â€¦ط·آ© ط·آ§ط¸â€‍ط¸ظ¾ط·آ±ط¸ث†ط·آ¹ ط·آ§ط¸â€‍ط¸â€¦ط·آ³ط¸â€¦ط¸ث†ط·آ­ط·آ© ط¸â€‍ط¸â€‍ط¸â€¦ط·آ³ط·ع¾ط·آ®ط·آ¯ط¸â€¦ (200 OK).
أ¢â‚¬آ¢ POST /clinic/branches: ط·آ¥ط¸â€ ط·آ´ط·آ§ط·طŒ ط¸ظ¾ط·آ±ط·آ¹ ط·آ¬ط·آ¯ط¸ظ¹ط·آ¯ ط·آ¶ط¸â€¦ط¸â€  ط·آ­ط·آ¯ط¸ث†ط·آ¯ ط·آ§ط¸â€‍ط·آ¨ط·آ§ط¸â€ڑط·آ© (201 Created).
	أ¢â‚¬آ¢ Body: {"code": "BR-03", "name": "West Clinic Branch", "phone": "0933999888", "email": "west@clinic.com", "address": "Damascus", "timezone": "Asia/Damascus"}

6. Staff & Roles (user.manage)

أ¢â‚¬آ¢ GET /clinic/roles: ط·آ¬ط¸â€‍ط·آ¨ ط¸â€ڑط·آ§ط·آ¦ط¸â€¦ط·آ© ط·آ§ط¸â€‍ط·آ£ط·آ¯ط¸ث†ط·آ§ط·آ± ط·آ§ط¸â€‍ط¸â€¦ط·ع¾ط·آ§ط·آ­ط·آ© ط¸â€‍ط¸â€‍ط·آ¹ط¸ظ¹ط·آ§ط·آ¯ط·آ© (Admin, Dentist, Financial Manager, Secretary) (200 OK).
أ¢â‚¬آ¢ GET /clinic/staff: ط·آ¬ط¸â€‍ط·آ¨ ط·آ¬ط¸â€¦ط¸ظ¹ط·آ¹ ط¸â€¦ط¸ث†ط·آ¸ط¸ظ¾ط¸ظ¹ ط·آ§ط¸â€‍ط·آ¹ط¸ظ¹ط·آ§ط·آ¯ط·آ© ط¸â€¦ط·آ¹ ط·آ£ط·آ¯ط¸ث†ط·آ§ط·آ±ط¸â€،ط¸â€¦ ط¸ث†ط¸ظ¾ط·آ±ط¸ث†ط·آ¹ط¸â€،ط¸â€¦ (200 OK).
أ¢â‚¬آ¢ POST /clinic/staff: ط·آ¥ط·آ¶ط·آ§ط¸ظ¾ط·آ© ط¸â€¦ط¸ث†ط·آ¸ط¸ظ¾ ط·آ¬ط·آ¯ط¸ظ¹ط·آ¯ ط·آ¶ط¸â€¦ط¸â€  ط·آ­ط·آ¯ ط·آ§ط¸â€‍ط¸â€¦ط·آ³ط·ع¾ط·آ®ط·آ¯ط¸â€¦ط¸ظ¹ط¸â€  ط¸ظ¾ط¸ظ¹ ط·آ§ط¸â€‍ط·آ¨ط·آ§ط¸â€ڑط·آ© (201 Created).
	أ¢â‚¬آ¢ Body: {"email": "dentist1@clinic1.test", "password": "YOUR_PASSWORD", "first_name": "Ahmad", "last_name": "Ali", "role_id": "uuid", "branch_ids": ["branch-uuid-1"]}
أ¢â‚¬آ¢ PATCH /clinic/staff/{userId}/activate: ط·ع¾ط¸ظ¾ط·آ¹ط¸ظ¹ط¸â€‍ ط·آ¹ط·آ¶ط¸ث†ط¸ظ¹ط·آ© ط¸â€¦ط¸ث†ط·آ¸ط¸ظ¾ (200 OK).
أ¢â‚¬آ¢ PATCH /clinic/staff/{userId}/deactivate: ط·ع¾ط·آ¹ط·آ·ط¸ظ¹ط¸â€‍ ط·آ¹ط·آ¶ط¸ث†ط¸ظ¹ط·آ© ط¸â€¦ط¸ث†ط·آ¸ط¸ظ¾ (200 OK, ط¸ظ¹ط·آ¹ط¸ظ¹ط·آ¯ 422 ط·آ¹ط¸â€ ط·آ¯ ط¸â€¦ط·آ­ط·آ§ط¸ث†ط¸â€‍ط·آ© ط·ع¾ط·آ¹ط·آ·ط¸ظ¹ط¸â€‍ ط·آ§ط¸â€‍ط·آ­ط·آ³ط·آ§ط·آ¨ ط·آ§ط¸â€‍ط·آ´ط·آ®ط·آµط¸ظ¹).

7. Providers & Schedules (provider.manage, provider.schedule.manage)

أ¢â‚¬آ¢ GET /clinic/providers: ط·آ¬ط¸â€‍ط·آ¨ ط¸â€ڑط·آ§ط·آ¦ط¸â€¦ط·آ© ط·آ§ط¸â€‍ط·آ£ط·آ·ط·آ¨ط·آ§ط·طŒ ط¸ث†ط·آ§ط¸â€‍ط¸â€¦ط¸â€¦ط·آ§ط·آ±ط·آ³ط¸ظ¹ط¸â€  (200 OK).
أ¢â‚¬آ¢ POST /clinic/providers: ط·آ¥ط·آ¶ط·آ§ط¸ظ¾ط·آ© ط·آ·ط·آ¨ط¸ظ¹ط·آ¨/ط¸â€¦ط¸â€¦ط·آ§ط·آ±ط·آ³ ط·آ¶ط¸â€¦ط¸â€  ط·آ­ط·آ¯ ط·آ§ط¸â€‍ط·آ¨ط·آ§ط¸â€ڑط·آ© (201 Created).
	أ¢â‚¬آ¢ Body: {"user_id": "uuid-or-null", "provider_type": "dentist", "specialty": "Orthodontics", "license_number": "LIC-901"}
أ¢â‚¬آ¢ PATCH /clinic/providers/{id}/activate & /deactivate: ط·ع¾ط¸ظ¾ط·آ¹ط¸ظ¹ط¸â€‍/ط·ع¾ط·آ¹ط·آ·ط¸ظ¹ط¸â€‍ ط·آ§ط¸â€‍ط·آ·ط·آ¨ط¸ظ¹ط·آ¨ (200 OK).
أ¢â‚¬آ¢ GET /clinic/provider-schedules?provider_id=&branch_id=: ط·آ¹ط·آ±ط·آ¶ ط·آ¬ط·آ¯ط·آ§ط¸ث†ط¸â€‍ ط·آ§ط¸â€‍ط·آ¯ط¸ث†ط·آ§ط¸â€¦ (200 OK).
أ¢â‚¬آ¢ POST /clinic/provider-schedules: ط·آ¥ط·آ¶ط·آ§ط¸ظ¾ط·آ© ط·آ¬ط·آ¯ط¸ث†ط¸â€‍ ط·آ¯ط¸ث†ط·آ§ط¸â€¦ ط¸â€¦ط·آ¹ ط¸ظ¾ط·آ­ط·آµ ط¸â€¦ط¸â€ ط·آ¹ ط·ع¾ط·آ¯ط·آ§ط·آ®ط¸â€‍ ط·آ§ط¸â€‍ط·آ£ط¸ث†ط¸â€ڑط·آ§ط·ع¾ (201 Created | 422 ط·آ¹ط¸â€ ط·آ¯ ط¸ث†ط·آ¬ط¸ث†ط·آ¯ ط·ع¾ط·آ¯ط·آ§ط·آ®ط¸â€‍).
	أ¢â‚¬آ¢ Body: {"branch_id": "uuid", "provider_id": "uuid", "weekday": 0, "start_time": "09:00", "end_time": "14:00", "slot_minutes": 30, "valid_from": "2026-12-11", "valid_to": null}
(ط¸â€¦ط¸â€‍ط·آ§ط·آ­ط·آ¸ط·آ©: weekday ط¸â€¦ط¸â€  0 = ط·آ§ط¸â€‍ط·آ£ط·آ­ط·آ¯ ط·آ¥ط¸â€‍ط¸â€° 6 = ط·آ§ط¸â€‍ط·آ³ط·آ¨ط·ع¾ط·â€؛ ط¸ظ¾ط¸ظ¹ Dart: date.weekday % 7).
أ¢â‚¬آ¢ PATCH /clinic/provider-schedules/{id}/deactivate: ط·ع¾ط·آ¹ط·آ·ط¸ظ¹ط¸â€‍ ط·آ¬ط·آ¯ط¸ث†ط¸â€‍ ط·آ¯ط¸ث†ط·آ§ط¸â€¦ (200 OK).

8. Patients, Consents & Documents (patient.*)

أ¢â‚¬آ¢ GET /clinic/patients?search=&include_archived=0: ط·آ§ط¸â€‍ط·آ¨ط·آ­ط·آ« ط¸ث†ط·آ¹ط·آ±ط·آ¶ ط·آ§ط¸â€‍ط¸â€¦ط·آ±ط·آ¶ط¸â€° (200 OK).
أ¢â‚¬آ¢ GET /clinic/patients/{id}: ط·آ¹ط·آ±ط·آ¶ ط¸â€¦ط¸â€‍ط¸ظ¾ ط¸â€¦ط·آ±ط¸ظ¹ط·آ¶ (200 OK).
أ¢â‚¬آ¢ POST /clinic/patients: ط·ع¾ط·آ³ط·آ¬ط¸ظ¹ط¸â€‍ ط¸â€¦ط·آ±ط¸ظ¹ط·آ¶ ط·آ¬ط·آ¯ط¸ظ¹ط·آ¯ (201 Created | 409 Conflict ط·آ¹ط¸â€ ط·آ¯ ط¸ث†ط·آ¬ط¸ث†ط·آ¯ ط·آ´ط·آ¨ط¸â€،).
	أ¢â‚¬آ¢ Body: {"first_name": "Sami", "last_name": "Khoury", "phone": "0933111222", "date_of_birth": "1995-05-10", "gender": "male", "national_id": "01010012345", "emergency_contact_name": "Rami Khoury", "emergency_contact_phone": "0944555666", "email": "sami@example.com", "address": "Damascus", "force": false}
	أ¢â‚¬آ¢ Duplicate Warning (409 Conflict): ط¸ظ¹ط·آ¹ط¸ث†ط·آ¯ ط·آ¨ط¸â€ڑط·آ§ط·آ¦ط¸â€¦ط·آ© similar_patientsط·â€؛ ط·آ¹ط¸â€ ط·آ¯ ط·آ§ط¸â€‍ط·ع¾ط·آ£ط¸ئ’ط¸ظ¹ط·آ¯ ط¸ظ¹ط¸عˆط·آ¹ط·آ§ط·آ¯ ط·آ¥ط·آ±ط·آ³ط·آ§ط¸â€‍ ط·آ§ط¸â€‍ط·آ·ط¸â€‍ط·آ¨ ط¸â€¦ط·آ¹ "force": true.
أ¢â‚¬آ¢ PATCH /clinic/patients/{id}: ط·ع¾ط·آ¹ط·آ¯ط¸ظ¹ط¸â€‍ ط·آ¨ط¸ظ¹ط·آ§ط¸â€ ط·آ§ط·ع¾ ط·آ§ط¸â€‍ط¸â€¦ط·آ±ط¸ظ¹ط·آ¶ (200 OK).
أ¢â‚¬آ¢ PATCH /clinic/patients/{id}/archive: ط·آ£ط·آ±ط·آ´ط¸ظ¾ط·آ© ط·آ§ط¸â€‍ط¸â€¦ط·آ±ط¸ظ¹ط·آ¶ ط·آ¨ط·آ¯ط¸ث†ط¸â€  ط·آ­ط·آ°ط¸ظ¾ ط·آ³ط·آ¬ط¸â€‍ط¸â€، (200 OK).

8.1 Patient Consents (patient.consent.manage)

أ¢â‚¬آ¢ GET /clinic/patients/{patientId}/consents: ط·آ¹ط·آ±ط·آ¶ ط¸â€¦ط¸ث†ط·آ§ط¸ظ¾ط¸â€ڑط·آ§ط·ع¾ ط·آ§ط¸â€‍ط¸â€¦ط·آ±ط¸ظ¹ط·آ¶ (200 OK).
أ¢â‚¬آ¢ POST /clinic/patients/{patientId}/consents: ط·ع¾ط·آ³ط·آ¬ط¸ظ¹ط¸â€‍ ط¸â€¦ط¸ث†ط·آ§ط¸ظ¾ط¸â€ڑط·آ© (201 Created).
	أ¢â‚¬آ¢ Body: {"consent_type": "treatment_general", "method": "written", "related_treatment_plan_id": null, "document_id": null}
(ط¸â€ڑط¸ظ¹ط¸â€¦ method: written, electronic, verbal).
أ¢â‚¬آ¢ PATCH /clinic/patients/{patientId}/consents/{consentId}/revoke: ط·آ¥ط¸â€‍ط·ط›ط·آ§ط·طŒ ط·آ§ط¸â€‍ط¸â€¦ط¸ث†ط·آ§ط¸ظ¾ط¸â€ڑط·آ© (200 OK).

8.2 Patient Documents (patient.document.upload, patient.document.view)

أ¢â‚¬آ¢ GET /clinic/patients/{patientId}/documents: ط·آ¹ط·آ±ط·آ¶ ط¸ث†ط·آ«ط·آ§ط·آ¦ط¸â€ڑ ط·آ§ط¸â€‍ط¸â€¦ط·آ±ط¸ظ¹ط·آ¶ (200 OK).
أ¢â‚¬آ¢ POST /clinic/patients/{patientId}/documents: ط·آ±ط¸ظ¾ط·آ¹ ط¸ث†ط·آ«ط¸ظ¹ط¸â€ڑط·آ© (multipart/form-data, 201 Created | 422 ط·آ¹ط¸â€ ط·آ¯ ط·ع¾ط·آ¬ط·آ§ط¸ث†ط·آ² ط·آ­ط·آ¯ ط·آ§ط¸â€‍ط·ع¾ط·آ®ط·آ²ط¸ظ¹ط¸â€ ).
	أ¢â‚¬آ¢ Form Fields: document_type (string), file (pdf, jpg, jpeg, png, webp, doc, docx أ¢â‚¬â€‌ max 10MB).
أ¢â‚¬آ¢ GET /clinic/patients/{patientId}/documents/{documentId}/download: ط·ع¾ط·آ­ط¸â€¦ط¸ظ¹ط¸â€‍ ط·آ§ط¸â€‍ط¸â€¦ط¸â€‍ط¸ظ¾ ط¸â€¦ط·آ¹ ط·ع¾ط·آ³ط·آ¬ط¸ظ¹ط¸â€‍ ط·آ§ط¸â€‍ط·ع¾ط·آ¯ط¸â€ڑط¸ظ¹ط¸â€ڑ (200 File Stream).

9. Appointments (appointment.*)

أ¢â‚¬آ¢ GET /clinic/appointments?branch_id=&provider_id=&patient_id=&status=&date=YYYY-MM-DD: ط·آ¹ط·آ±ط·آ¶ ط·آ§ط¸â€‍ط¸â€¦ط¸ث†ط·آ§ط·آ¹ط¸ظ¹ط·آ¯ (200 OK).
أ¢â‚¬آ¢ GET /clinic/appointments/availability?branch_id=&provider_id=&starts_at=&ends_at=: ط¸ظ¾ط·آ­ط·آµ ط·ع¾ط¸ث†ط¸ظ¾ط·آ± ط·آ§ط¸â€‍ط·آ·ط·آ¨ط¸ظ¹ط·آ¨ (200 {data: {available: bool, reason: string|null}}).
أ¢â‚¬آ¢ POST /clinic/appointments: ط·آ­ط·آ¬ط·آ² ط¸â€¦ط¸ث†ط·آ¹ط·آ¯ ط¸â€¦ط·آ¹ ط¸â€ڑط¸ظ¾ط¸â€‍ ط¸â€‍ط¸â€¦ط¸â€ ط·آ¹ ط·آ§ط¸â€‍ط·آ­ط·آ¬ط·آ² ط·آ§ط¸â€‍ط¸â€¦ط·آ²ط·آ¯ط¸ث†ط·آ¬ (201 Created | 422 ط·آ¥ط·آ°ط·آ§ ط¸ئ’ط·آ§ط¸â€  ط·آ®ط·آ§ط·آ±ط·آ¬ ط·آ§ط¸â€‍ط·آ¯ط¸ث†ط·آ§ط¸â€¦ ط·آ£ط¸ث† ط¸â€¦ط·ع¾ط·آ¹ط·آ§ط·آ±ط·آ¶ط·آ§ط¸â€¹).
	أ¢â‚¬آ¢ Body: {"branch_id": "uuid", "patient_id": "uuid", "provider_id": "uuid", "appointment_type": "checkup", "starts_at": "2026-12-13 10:00:00", "ends_at": "2026-12-13 10:30:00", "notes": "First checkup"}
أ¢â‚¬آ¢ PATCH /clinic/appointments/{id}/reschedule: ط·آ¥ط·آ¹ط·آ§ط·آ¯ط·آ© ط·آ¬ط·آ¯ط¸ث†ط¸â€‍ط·آ© ط¸â€¦ط¸ث†ط·آ¹ط·آ¯ (scheduled ط·آ£ط¸ث† confirmed) ط¸ث†ط·آ¥ط·آ¹ط·آ§ط·آ¯ط·ع¾ط¸â€، ط¸â€‍ط·آ­ط·آ§ط¸â€‍ط·آ© scheduled (200 OK).
	أ¢â‚¬آ¢ Body: {"starts_at": "2026-12-13 11:00:00", "ends_at": "2026-12-13 11:30:00"}
أ¢â‚¬آ¢ PATCH /clinic/appointments/{id}/status: ط·ع¾ط·ط›ط¸ظ¹ط¸ظ¹ط·آ± ط·آ­ط·آ§ط¸â€‍ط·آ© ط·آ§ط¸â€‍ط¸â€¦ط¸ث†ط·آ¹ط·آ¯ (200 OKط·إ’ ط¸ث†ط¸ظ¹ط·آ¯ط·آ¹ط¸â€¦ ط·آµط¸â€‍ط·آ§ط·آ­ط¸ظ¹ط·آ© appointment.status.override ط¸â€‍ط¸â€‍ط·آ£ط·آ¯ط¸â€¦ط¸â€ ).
	أ¢â‚¬آ¢ Allowed Statuses: confirmed, checked_in, in_progress, completed, cancelled, no_show
	أ¢â‚¬آ¢ Body: {"status": "cancelled", "cancellation_reason": "Patient requested"} (ط·آ³ط·آ¨ط·آ¨ ط·آ§ط¸â€‍ط·آ¥ط¸â€‍ط·ط›ط·آ§ط·طŒ ط·آ¥ط¸â€‍ط·آ²ط·آ§ط¸â€¦ط¸ظ¹ ط·آ¹ط¸â€ ط·آ¯ cancelled).
أ¢â‚¬آ¢ GET /clinic/appointments/{id}/history: ط·آ³ط·آ¬ط¸â€‍ ط·ع¾ط·ط›ط¸ظ¹ط¸ظ¹ط·آ±ط·آ§ط·ع¾ ط·آ­ط·آ§ط¸â€‍ط·آ© ط·آ§ط¸â€‍ط¸â€¦ط¸ث†ط·آ¹ط·آ¯ (200 OK).


10. Patient Invoices & Payments (invoice.*, payment.record)

أ¢â‚¬آ¢ GET /clinic/invoices?patient_id=&status=: ط·آ¹ط·آ±ط·آ¶ ط·آ§ط¸â€‍ط¸ظ¾ط¸ث†ط·آ§ط·ع¾ط¸ظ¹ط·آ± (200 OK).
أ¢â‚¬آ¢ GET /clinic/invoices/{id}: ط·آ¹ط·آ±ط·آ¶ ط·ع¾ط¸ظ¾ط·آ§ط·آµط¸ظ¹ط¸â€‍ ط·آ§ط¸â€‍ط¸ظ¾ط·آ§ط·ع¾ط¸ث†ط·آ±ط·آ© ط¸ث†ط·آ¨ط¸â€ ط¸ث†ط·آ¯ط¸â€،ط·آ§ ط¸ث†ط¸â€¦ط·آ¯ط¸ظ¾ط¸ث†ط·آ¹ط·آ§ط·ع¾ط¸â€،ط·آ§ (200 OK).
أ¢â‚¬آ¢ POST /clinic/invoices: ط·آ¥ط¸â€ ط·آ´ط·آ§ط·طŒ ط¸ظ¾ط·آ§ط·ع¾ط¸ث†ط·آ±ط·آ© ط¸â€¦ط·آ³ط¸ث†ط·آ¯ط·آ© draft ط·آ¨ط·آ¹ط¸â€¦ط¸â€‍ط·آ© ط·آ§ط¸â€‍ط·آ¹ط¸ظ¹ط·آ§ط·آ¯ط·آ© (201 Created).
	أ¢â‚¬آ¢ Body: {"branch_id": "uuid", "patient_id": "uuid", "appointment_id": null, "insurance_note": "Optional text", "due_date": "2026-12-30"}
أ¢â‚¬آ¢ GET /clinic/patients/{patientId}/unbilled-procedures: ط·آ¹ط·آ±ط·آ¶ ط·آ§ط¸â€‍ط·آ¥ط·آ¬ط·آ±ط·آ§ط·طŒط·آ§ط·ع¾ ط·آ§ط¸â€‍ط¸â€¦ط¸â€ ط¸ظ¾ط¸â€کط·آ°ط·آ© ط·آ§ط¸â€‍ط¸â€¦ط¸ئ’ط·ع¾ط¸â€¦ط¸â€‍ط·آ© ط·ط›ط¸ظ¹ط·آ± ط·آ§ط¸â€‍ط¸â€¦ط¸ظ¾ط¸ث†ط·ع¾ط·آ±ط·آ© (200 OK).
أ¢â‚¬آ¢ POST /clinic/invoices/{id}/items: ط·آ¥ط·آ¶ط·آ§ط¸ظ¾ط·آ© ط·آ¨ط¸â€ ط·آ¯ ط¸â€‍ط¸ظ¾ط·آ§ط·ع¾ط¸ث†ط·آ±ط·آ© ط¸â€¦ط·آ³ط¸ث†ط·آ¯ط·آ© (201 Created).
	أ¢â‚¬آ¢ Body: {"performed_procedure_id": null, "procedure_id": null, "description": "Checkup", "quantity": 1, "unit_price": 100, "discount_amount": 0, "tax_amount": 0}
أ¢â‚¬آ¢ DELETE /clinic/invoices/{id}/items/{itemId}: ط·آ­ط·آ°ط¸ظ¾ ط·آ¨ط¸â€ ط·آ¯ ط¸â€¦ط¸â€  ط¸ظ¾ط·آ§ط·ع¾ط¸ث†ط·آ±ط·آ© ط¸â€¦ط·آ³ط¸ث†ط·آ¯ط·آ© (200 OK).
أ¢â‚¬آ¢ PATCH /clinic/invoices/{id}/issue: ط·آ¥ط·آµط·آ¯ط·آ§ط·آ± ط·آ§ط¸â€‍ط¸ظ¾ط·آ§ط·ع¾ط¸ث†ط·آ±ط·آ© ط¸ث†ط·ع¾ط·آ­ط¸ث†ط¸ظ¹ط¸â€‍ط¸â€،ط·آ§ ط·آ¥ط¸â€‍ط¸â€° issued (200 OK).
أ¢â‚¬آ¢ POST /clinic/invoices/{id}/payments: ط·ع¾ط·آ³ط·آ¬ط¸ظ¹ط¸â€‍ ط·آ¯ط¸ظ¾ط·آ¹ط·آ© ط¸ئ’ط·آ§ط¸â€¦ط¸â€‍ط·آ© ط·آ£ط¸ث† ط·آ¬ط·آ²ط·آ¦ط¸ظ¹ط·آ© (201 Created | 422 ط·آ¹ط¸â€ ط·آ¯ ط·آ§ط¸â€‍ط·آ¯ط¸ظ¾ط·آ¹ ط·آ§ط¸â€‍ط·آ²ط·آ§ط·آ¦ط·آ¯).
	أ¢â‚¬آ¢ Body: {"amount": 40, "payment_method": "cash", "reference_number": "REC-001", "paid_at": "2026-12-11 17:30:00"}


11. Inventory (inventory.*)

أ¢â‚¬آ¢ GET /clinic/inventory/items: ط·آ¹ط·آ±ط·آ¶ ط·آ£ط·آµط¸â€ ط·آ§ط¸ظ¾ ط·آ§ط¸â€‍ط¸â€¦ط·آ®ط·آ²ط¸ث†ط¸â€  ط·آ§ط¸â€‍ط¸â€ ط·آ´ط·آ·ط·آ© ط¸ث†ط·آ£ط·آ±ط·آµط·آ¯ط·ع¾ط¸â€،ط·آ§ (200 OK).
أ¢â‚¬آ¢ POST /clinic/inventory/transactions: ط·ع¾ط·آ³ط·آ¬ط¸ظ¹ط¸â€‍ ط·آ­ط·آ±ط¸ئ’ط·آ© ط¸â€¦ط·آ®ط·آ²ط¸ث†ط¸â€  (purchase, consumption, return) ط¸â€¦ط·آ¹ ط¸â€¦ط¸â€ ط·آ¹ ط·آ§ط¸â€‍ط·آ±ط·آµط¸ظ¹ط·آ¯ ط·آ§ط¸â€‍ط·آ³ط·آ§ط¸â€‍ط·آ¨ (201 Created).
	أ¢â‚¬آ¢ Body: {"branch_id": "uuid", "item_id": "uuid", "lot_id": null, "type": "purchase", "quantity": 10, "unit_cost": 5.5, "reason": "Restock"}
أ¢â‚¬آ¢ POST /clinic/inventory/consumptions: ط·ع¾ط·آ³ط·آ¬ط¸ظ¹ط¸â€‍ ط·آ§ط·آ³ط·ع¾ط¸â€،ط¸â€‍ط·آ§ط¸ئ’ ط¸â€¦ط¸ث†ط·آ§ط·آ¯ ط¸ظ¹ط·آ¯ط¸ث†ط¸ظ¹ (201 Created).
	أ¢â‚¬آ¢ Body: {"branch_id": "uuid", "item_id": "uuid", "lot_id": null, "quantity": 2, "patient_id": null, "appointment_id": null, "performed_procedure_id": null, "reason": "Treatment usage"}
أ¢â‚¬آ¢ POST /clinic/inventory/shipments: ط·آ§ط·آ³ط·ع¾ط¸â€‍ط·آ§ط¸â€¦ ط·آ´ط·آ­ط¸â€ ط·آ© ط¸â€¦ط·آ®ط·آ²ط¸ث†ط¸â€  ط¸ث†ط·آ¥ط¸â€ ط·آ´ط·آ§ط·طŒ ط·آ¯ط¸ظ¾ط·آ¹ط·آ§ط·ع¾ lots (201 Created).
	أ¢â‚¬آ¢ Body: {"branch_id": "uuid", "supplier_id": null, "lines": [{"item_id": "uuid", "quantity": 20, "unit_cost": 5, "lot_number": "LOT-101", "expiry_date": "2028-01-01"}]}

12. Dental Labs & Lab Orders (lab.*)

أ¢â‚¬آ¢ GET /clinic/labs: ط·آ¹ط·آ±ط·آ¶ ط¸â€ڑط·آ§ط·آ¦ط¸â€¦ط·آ© ط¸â€¦ط·آ®ط·آ§ط·آ¨ط·آ± ط·آ§ط¸â€‍ط·آ£ط·آ³ط¸â€ ط·آ§ط¸â€  (200 OK).
أ¢â‚¬آ¢ POST /clinic/labs: ط·آ¥ط·آ¶ط·آ§ط¸ظ¾ط·آ© ط¸â€¦ط·آ®ط·آ¨ط·آ± ط·آ£ط·آ³ط¸â€ ط·آ§ط¸â€  (201 Created).
	أ¢â‚¬آ¢ Body: {"name": "Damascus Dental Lab", "contact_person": "Hani", "phone": "0933444555", "email": "lab@example.com", "address": "Damascus", "avg_turnaround_days": 4}
أ¢â‚¬آ¢ PUT /clinic/labs/{id}: ط·ع¾ط·آ¹ط·آ¯ط¸ظ¹ط¸â€‍ ط·آ¨ط¸ظ¹ط·آ§ط¸â€ ط·آ§ط·ع¾ ط¸â€¦ط·آ®ط·آ¨ط·آ± (200 OK).
أ¢â‚¬آ¢ GET /clinic/lab-orders: ط·آ¹ط·آ±ط·آ¶ ط·آ·ط¸â€‍ط·آ¨ط·آ§ط·ع¾ ط·آ§ط¸â€‍ط¸â€¦ط·آ®ط·آ¨ط·آ± (200 OK).
أ¢â‚¬آ¢ POST /clinic/lab-orders: ط·آ¥ط¸â€ ط·آ´ط·آ§ط·طŒ ط·آ·ط¸â€‍ط·آ¨ ط¸â€¦ط·آ®ط·آ¨ط·آ± ط·آ¨ط·آ­ط·آ§ط¸â€‍ط·آ© draft (201 Created).
	أ¢â‚¬آ¢ Body: {"lab_id": "uuid", "patient_id": "uuid", "provider_id": null, "appointment_id": null, "delivery_appointment_id": null, "prosthetic_type": "Zirconia Crown", "tooth_numbers": ["11", "21"], "shade_code": "A2", "material": "Zirconia", "expected_delivery_date": "2026-12-18", "lab_cost": 85, "notes": "Urgent"}
أ¢â‚¬آ¢ PATCH /clinic/lab-orders/{id}: ط·ع¾ط·آ­ط·آ¯ط¸ظ¹ط·آ« ط·آ­ط·آ§ط¸â€‍ط·آ©/ط·ع¾ط·ع¾ط·آ¨ط·آ¹ ط·آ·ط¸â€‍ط·آ¨ ط·آ§ط¸â€‍ط¸â€¦ط·آ®ط·آ¨ط·آ± (sent, in_production, delivered, cancelled) (200 OK).
	أ¢â‚¬آ¢ Body: {"status": "sent", "expected_delivery_date": "2026-12-18", "notes": "Sent via courier"}
أ¢â‚¬آ¢ PATCH /clinic/lab-orders/{orderId}/issues/{issueId}/resolve: ط·آ­ط¸â€‍ ط¸â€¦ط·آ´ط¸ئ’ط¸â€‍ط·آ© ط¸â€¦ط¸ظ¾ط·ع¾ط¸ث†ط·آ­ط·آ© ط¸ظ¾ط¸ظ¹ ط·آ·ط¸â€‍ط·آ¨ ط¸â€¦ط·آ®ط·آ¨ط·آ± (200 OK).
	أ¢â‚¬آ¢ Body: {"resolution": "Adjusted shade and re-sent"}

13. Notifications (notification.manage) & Standard Error Codes

أ¢â‚¬آ¢ GET /clinic/notifications?status=&notification_type=: ط·آ¹ط·آ±ط·آ¶ ط·آ¥ط·آ´ط·آ¹ط·آ§ط·آ±ط·آ§ط·ع¾ ط·آ§ط¸â€‍ط¸â€¦ط·آ³ط·ع¾ط·آ®ط·آ¯ط¸â€¦ ط¸ث†ط·آ¥ط·آ´ط·آ¹ط·آ§ط·آ±ط·آ§ط·ع¾ ط¸â€¦ط·آ±ط·آ¶ط¸â€° ط·آ§ط¸â€‍ط·آ¹ط¸ظ¹ط·آ§ط·آ¯ط·آ© (200 OK).
أ¢â‚¬آ¢ PATCH /clinic/notifications/{id}/read: ط·ع¾ط·آ­ط·آ¯ط¸ظ¹ط·آ¯ ط·آ¥ط·آ´ط·آ¹ط·آ§ط·آ± ط¸ئ’ط¸â€¦ط¸â€ڑط·آ±ط¸ث†ط·طŒ (200 OK).
أ¢â‚¬آ¢ Standard Error Codes:
	أ¢â‚¬آ¢ 401 Unauthenticated: ط·ع¾ط¸ث†ط¸ئ’ط¸â€  ط¸â€¦ط¸ظ¾ط¸â€ڑط¸ث†ط·آ¯/ط¸â€¦ط¸â€ ط·ع¾ط¸â€،ط¸ظ¹ ط·آ£ط¸ث† ط¸â€‍ط·آ§ ط¸ظ¹ط·ع¾ط·آ¨ط·آ¹ ط¸â€‍ط¸â€‍ط·آ¹ط¸ظ¹ط·آ§ط·آ¯ط·آ© ط·آ§ط¸â€‍ط·آ­ط·آ§ط¸â€‍ط¸ظ¹ط·آ©.
	أ¢â‚¬آ¢ 403 Forbidden: ط·آ§ط¸â€‍ط¸â€¦ط·آ³ط·ع¾ط·آ®ط·آ¯ط¸â€¦ ط¸â€‍ط·آ§ ط¸ظ¹ط¸â€¦ط¸â€‍ط¸ئ’ ط·آ§ط¸â€‍ط·آµط¸â€‍ط·آ§ط·آ­ط¸ظ¹ط·آ© ط·آ§ط¸â€‍ط¸â€¦ط·آ·ط¸â€‍ط¸ث†ط·آ¨ط·آ© ط¸â€‍ط¸â€،ط·آ°ط·آ§ ط·آ§ط¸â€‍ط·آ¥ط·آ¬ط·آ±ط·آ§ط·طŒ.
	أ¢â‚¬آ¢ 404 Not Found: ط·آ§ط¸â€‍ط·آ³ط·آ¬ط¸â€‍ ط·آ£ط¸ث† ط·آ§ط¸â€‍ط·آ¹ط¸ظ¹ط·آ§ط·آ¯ط·آ© ط·ط›ط¸ظ¹ط·آ± ط¸â€¦ط¸ث†ط·آ¬ط¸ث†ط·آ¯ط·آ©.
	أ¢â‚¬آ¢ 409 Conflict: ط·ع¾ط·آ­ط·آ°ط¸ظ¹ط·آ± ط·ع¾ط·آ´ط·آ§ط·آ¨ط¸â€، ط·آ¨ط¸ظ¹ط·آ§ط¸â€ ط·آ§ط·ع¾ ط¸â€¦ط·آ±ط¸ظ¹ط·آ¶ ط·آ¹ط¸â€ ط·آ¯ ط·آ§ط¸â€‍ط·ع¾ط·آ³ط·آ¬ط¸ظ¹ط¸â€‍.
	أ¢â‚¬آ¢ 422 Unprocessable Entity: ط·آ®ط·آ·ط·آ£ ط¸ظ¾ط¸ظ¹ ط·آ§ط¸â€‍ط¸â€¦ط·آ¯ط·آ®ط¸â€‍ط·آ§ط·ع¾ ط·آ£ط¸ث† ط·ع¾ط·آ¬ط·آ§ط¸ث†ط·آ² ط·آ­ط·آ¯ط¸ث†ط·آ¯ ط·آ§ط¸â€‍ط·آ¨ط·آ§ط¸â€ڑط·آ© ط·آ£ط¸ث† ط·ع¾ط·آ¹ط·آ§ط·آ±ط·آ¶ ط·آ²ط¸â€¦ط¸â€ ط¸ظ¹ ط·آ£ط¸ث† ط¸â€¦ط·آ®ط·آ²ط¸ث†ط¸â€  ط·ط›ط¸ظ¹ط·آ± ط¸ئ’ط·آ§ط¸ظ¾ط¸ع†.

14. Dentist Clinical Records (clinical.*)


14.1 Medical History, Allergies & Dental Chart

أ¢â‚¬آ¢ POST /clinic/patients/{patientId}/medical-history (clinical.medical_history.manage):
	أ¢â‚¬آ¢ Body: {"condition_name": "Hypertension", "details": "Controlled", "status": "chronic", "diagnosed_at": "2020-01-01"} أ¢â€چâ€‌ 201 Created
أ¢â‚¬آ¢ PATCH /clinic/patients/{patientId}/medical-history/{historyId}: ط·ع¾ط·آ­ط·آ¯ط¸ظ¹ط·آ« ط·آ³ط·آ¬ط¸â€‍ ط·آ§ط¸â€‍ط·ع¾ط·آ§ط·آ±ط¸ظ¹ط·آ® ط·آ§ط¸â€‍ط·آ·ط·آ¨ط¸ظ¹ (200 OK).
أ¢â‚¬آ¢ POST /clinic/patients/{patientId}/allergies (clinical.allergy.manage):
	أ¢â‚¬آ¢ Body: {"allergen": "Penicillin", "reaction": "Rash", "severity": "severe"} أ¢â€چâ€‌ 201 Created
أ¢â‚¬آ¢ PATCH /clinic/patients/{patientId}/allergies/{allergyId}/resolve: ط·آ¥ط·ط›ط¸â€‍ط·آ§ط¸â€ڑ ط·آ§ط¸â€‍ط·آ­ط·آ³ط·آ§ط·آ³ط¸ظ¹ط·آ© ط·آ¯ط¸ث†ط¸â€  ط·آ­ط·آ°ط¸ظ¾ط¸â€،ط·آ§ (200 OK).
أ¢â‚¬آ¢ POST /clinic/patients/{patientId}/dental-chart (clinical.chart.manage):
	أ¢â‚¬آ¢ Body: {"tooth_number": "16", "surface": "occlusal", "condition_code": "caries", "diagnosis": "Deep caries", "status": "active"} أ¢â€چâ€‌ 201 Created
أ¢â‚¬آ¢ GET /clinic/patients/{patientId}/clinical-history (clinical.history.view): ط·آ¹ط·آ±ط·آ¶ ط·آ§ط¸â€‍ط·آ³ط·آ¬ط¸â€‍ ط·آ§ط¸â€‍ط·آ³ط·آ±ط¸ظ¹ط·آ±ط¸ظ¹ ط·آ§ط¸â€‍ط·آ´ط·آ§ط¸â€¦ط¸â€‍ ط¸â€‍ط¸â€‍ط¸â€¦ط·آ±ط¸ظ¹ط·آ¶ (200 OK).

14.2 Procedure Catalog & Materials

أ¢â‚¬آ¢ Admin Default Fee (US-ADM-39): ط¸ظ¹ط¸â€¦ط¸ئ’ط¸â€  ط¸â€‍ط¸â€‍ط·آ£ط·آ¯ط¸â€¦ط¸â€  ط·ع¾ط¸â€¦ط·آ±ط¸ظ¹ط·آ± default_fee (ط·آ±ط¸â€ڑط¸â€¦ >= 0) ط·آ¶ط¸â€¦ط¸â€  POST /clinic/procedures ط·آ£ط¸ث† PATCH /clinic/procedures/{id}ط·â€؛ ط·آ¨ط¸ظ¹ط¸â€ ط¸â€¦ط·آ§ ط¸ظ¹ط¸عˆط·آ±ط¸ظ¾ط·آ¶ ط·آ§ط¸â€‍ط·آ­ط¸â€ڑط¸â€‍ ط¸â€‍ط¸â€‍ط·آ·ط·آ¨ط¸ظ¹ط·آ¨.
أ¢â‚¬آ¢ GET /clinic/procedures: ط·آ¹ط·آ±ط·آ¶ ط·آ¯ط¸â€‍ط¸ظ¹ط¸â€‍ ط·آ§ط¸â€‍ط·آ¥ط·آ¬ط·آ±ط·آ§ط·طŒط·آ§ط·ع¾ (200 OK).
أ¢â‚¬آ¢ POST /clinic/procedures (procedure.catalog.manage): ط·آ¥ط¸â€ ط·آ´ط·آ§ط·طŒ ط·آ¥ط·آ¬ط·آ±ط·آ§ط·طŒ (default_fee ط¸â€‍ط¸â€‍ط¸â‚¬ Admin ط¸ظ¾ط¸â€ڑط·آ·) (201 Created).
	أ¢â‚¬آ¢ Body: {"code": "PROC-101", "name": "Composite Filling", "category": "Restorative", "default_duration_minutes": 45, "requires_lab": false}
أ¢â‚¬آ¢ PATCH /clinic/procedures/{id}: ط·ع¾ط·آ¹ط·آ¯ط¸ظ¹ط¸â€‍ ط·آ£ط¸ث† ط·ع¾ط·آ¹ط·آ·ط¸ظ¹ط¸â€‍ ط·آ¥ط·آ¬ط·آ±ط·آ§ط·طŒ (200 OK).
أ¢â‚¬آ¢ POST /clinic/procedures/{procedureId}/materials (procedure.material.manage): ط·آ±ط·آ¨ط·آ· ط¸â€¦ط·آ§ط·آ¯ط·آ© ط¸â€¦ط¸â€  ط·آ§ط¸â€‍ط¸â€¦ط·آ®ط·آ²ط¸ث†ط¸â€  ط·آ¨ط·آ§ط¸â€‍ط·آ¥ط·آ¬ط·آ±ط·آ§ط·طŒ (201 Created).
	أ¢â‚¬آ¢ Body: {"inventory_item_id": "uuid", "standard_quantity": 1.5, "is_optional": false}

14.3 Treatment Plans (treatment_plan.*)

أ¢â‚¬آ¢ POST /clinic/treatment-plans: ط·آ¥ط¸â€ ط·آ´ط·آ§ط·طŒ ط·آ®ط·آ·ط·آ© ط·آ¹ط¸â€‍ط·آ§ط·آ¬ط¸ظ¹ط·آ© ط·آ¨ط·آ­ط·آ§ط¸â€‍ط·آ© draft (201 Created).
	أ¢â‚¬آ¢ Body: {"patient_id": "uuid", "title": "Full Restorative Plan", "description": "...", "estimated_total": 150, "planned_start_date": "2026-12-15", "planned_end_date": "2026-12-30"}
أ¢â‚¬آ¢ GET /clinic/treatment-plans/{id}: ط·آ¹ط·آ±ط·آ¶ ط·آ§ط¸â€‍ط·آ®ط·آ·ط·آ© ط¸ث†ط¸â€¦ط·آ±ط·آ§ط·آ­ط¸â€‍ط¸â€،ط·آ§ ط¸ث†ط·آ®ط·آ·ط¸ث†ط·آ§ط·ع¾ط¸â€،ط·آ§ ط¸ث†ط¸â€¦ط¸ث†ط·آ§ط¸ظ¾ط¸â€ڑط·آ§ط·ع¾ط¸â€،ط·آ§ (200 OK).
أ¢â‚¬آ¢ POST /clinic/treatment-plans/{planId}/phases: ط·آ¥ط·آ¶ط·آ§ط¸ظ¾ط·آ© ط¸â€¦ط·آ±ط·آ­ط¸â€‍ط·آ© ط¸â€‍ط¸â€‍ط·آ®ط·آ·ط·آ© (201 Created).
	أ¢â‚¬آ¢ Body: {"phase_number": 1, "title": "Phase 1", "estimated_cost": 150}
أ¢â‚¬آ¢ POST /clinic/treatment-plans/{planId}/steps: ط·آ¥ط·آ¶ط·آ§ط¸ظ¾ط·آ© ط·آ®ط·آ·ط¸ث†ط·آ© ط·آ¹ط¸â€‍ط·آ§ط·آ¬ط¸ظ¹ط·آ© ط¸â€‍ط¸â€¦ط·آ±ط·آ­ط¸â€‍ط·آ© (201 Created).
	أ¢â‚¬آ¢ Body: {"phase_id": "uuid", "procedure_id": "uuid", "step_number": 1, "tooth_number": "16", "estimated_cost": 150}
أ¢â‚¬آ¢ PATCH /clinic/treatment-plans/{planId}/status: ط·ع¾ط·ط›ط¸ظ¹ط¸ظ¹ط·آ± ط·آ­ط·آ§ط¸â€‍ط·آ© ط·آ§ط¸â€‍ط·آ®ط·آ·ط·آ© (proposed, in_progress, completed, cancelled) (200 OK).
أ¢â‚¬آ¢ POST /clinic/treatment-plans/{planId}/accept: ط¸â€ڑط·آ¨ط¸ث†ط¸â€‍ ط·آ§ط¸â€‍ط·آ®ط·آ·ط·آ© ط·آ§ط¸â€‍ط·آ¹ط¸â€‍ط·آ§ط·آ¬ط¸ظ¹ط·آ© (ط¸â€¦ط¸â€  proposed ط·آ¥ط¸â€‍ط¸â€° accepted) ط¸â€¦ط·آ¹ ط·ع¾ط·آ³ط·آ¬ط¸ظ¹ط¸â€‍ ط¸â€¦ط¸ث†ط·آ§ط¸ظ¾ط¸â€ڑط·آ© ط·آ§ط¸â€‍ط¸â€¦ط·آ±ط¸ظ¹ط·آ¶ ط·ع¾ط¸â€‍ط¸â€ڑط·آ§ط·آ¦ط¸ظ¹ط·آ§ط¸â€¹ (200 OK).
	أ¢â‚¬آ¢ Body: {"method": "written", "document_id": null}

14.4 Clinical Notes, Performed Procedures, X-Rays & Voice Notes

أ¢â‚¬آ¢ POST /clinic/clinical-notes (clinical.note.manage): ط·آ¥ط¸â€ ط·آ´ط·آ§ط·طŒ ط¸â€¦ط¸â€‍ط·آ§ط·آ­ط·آ¸ط·آ© ط·آ³ط·آ±ط¸ظ¹ط·آ±ط¸ظ¹ط·آ© draft (201 Created).
	أ¢â‚¬آ¢ Body: {"patient_id": "uuid", "appointment_id": null, "note_type": "soap", "subjective": "...", "objective": "...", "assessment": "...", "plan": "..."}
أ¢â‚¬آ¢ PATCH /clinic/clinical-notes/{id}: ط·ع¾ط·آ¹ط·آ¯ط¸ظ¹ط¸â€‍ ط¸â€¦ط¸â€‍ط·آ§ط·آ­ط·آ¸ط·آ© draft (200 OK).
أ¢â‚¬آ¢ POST /clinic/clinical-notes/{id}/sign: ط·ع¾ط¸ث†ط¸â€ڑط¸ظ¹ط·آ¹ ط·آ§ط¸â€‍ط¸â€¦ط¸â€‍ط·آ§ط·آ­ط·آ¸ط·آ© (signed) (200 OK).
أ¢â‚¬آ¢ POST /clinic/clinical-notes/{id}/amend: ط·ع¾ط·آ¹ط·آ¯ط¸ظ¹ط¸â€‍ ط¸â€¦ط¸â€‍ط·آ§ط·آ­ط·آ¸ط·آ© ط¸â€¦ط¸ث†ط¸â€ڑط¸â€کط·آ¹ط·آ© ط¸â€¦ط·آ¹ ط·آ­ط¸ظ¾ط·آ¸ ط·آ§ط¸â€‍ط¸â€ ط·آ³ط·آ®ط·آ© ط·آ§ط¸â€‍ط·آ³ط·آ§ط·آ¨ط¸â€ڑط·آ© (amended) (200 OK).
أ¢â‚¬آ¢ GET /clinic/clinical-notes/{id}/versions: ط·آ¹ط·آ±ط·آ¶ ط·آ³ط·آ¬ط¸â€‍ ط·آ¥ط·آµط·آ¯ط·آ§ط·آ±ط·آ§ط·ع¾ ط·آ§ط¸â€‍ط¸â€¦ط¸â€‍ط·آ§ط·آ­ط·آ¸ط·آ© ط·آ§ط¸â€‍ط¸â€¦ط·آ¹ط·آ¯ط¸â€کط¸â€‍ط·آ© (200 OK).
أ¢â‚¬آ¢ POST /clinic/performed-procedures (clinical.procedure.record): ط·ع¾ط·آ³ط·آ¬ط¸ظ¹ط¸â€‍ ط·آ¥ط·آ¬ط·آ±ط·آ§ط·طŒ ط¸â€¦ط¸â€ ط¸ظ¾ط¸â€کط·آ° (201 Created).
	أ¢â‚¬آ¢ Body: {"patient_id": "uuid", "procedure_id": "uuid", "appointment_id": null, "treatment_plan_step_id": null, "clinical_note_id": null, "tooth_number": "16", "surfaces": "O", "fee_charged": 120, "fee_override_reason": null, "status": "completed"}
أ¢â‚¬آ¢ POST /clinic/xrays (clinical.xray.manage): ط·آ±ط¸ظ¾ط·آ¹ ط·آµط¸ث†ط·آ±ط·آ© ط·آ£ط·آ´ط·آ¹ط·آ© (multipart/form-data: patient_id, xray_type, file) (201 Created).
أ¢â‚¬آ¢ POST /clinic/xrays/{id}/reviews: ط·آ¥ط·آ¶ط·آ§ط¸ظ¾ط·آ© ط¸â€¦ط·آ±ط·آ§ط·آ¬ط·آ¹ط·آ© ط·آ·ط·آ¨ط¸ظ¹ط·آ© ط¸â€‍ط·آµط¸ث†ط·آ±ط·آ© ط·آ£ط·آ´ط·آ¹ط·آ© (201 Created).
	أ¢â‚¬آ¢ Body: {"review_notes": "Periapical radiolucency noted on #16"}
أ¢â‚¬آ¢ POST /clinic/voice-notes (clinical.voice_note.manage): ط·آ±ط¸ظ¾ط·آ¹ ط¸â€¦ط¸â€‍ط·آ§ط·آ­ط·آ¸ط·آ© ط·آµط¸ث†ط·ع¾ط¸ظ¹ط·آ© (multipart/form-data: patient_id, file) (201 Created).
أ¢â‚¬آ¢ POST /clinic/voice-notes/{id}/confirm: ط·ع¾ط·آ£ط¸ئ’ط¸ظ¹ط·آ¯ ط¸â€¦ط·آ±ط·آ§ط·آ¬ط·آ¹ط·آ© ط·آ§ط¸â€‍ط¸â€¦ط¸â€‍ط·آ§ط·آ­ط·آ¸ط·آ© ط·آ§ط¸â€‍ط·آµط¸ث†ط·ع¾ط¸ظ¹ط·آ© (200 OK).
أ¢â‚¬آ¢ POST /clinic/voice-notes/transcribe (clinical.voice_note.manage): ط·ع¾ط¸ظ¾ط·آ±ط¸ظ¹ط·ط› ط¸â€¦ط¸â€‍ط¸ظ¾ ط·آµط¸ث†ط·ع¾ط¸ظ¹ (multipart/form-data: file ط·آ¨ط·آµط¸ظ¹ط·ط›ط·آ© mp3, wav, m4a, ogg, webm أ¢â‚¬â€‌ max 25MB) ط·آ¥ط¸â€‍ط¸â€° ط¸â€¦ط·آ³ط¸ث†ط·آ¯ط·آ© ط¸â€ ط·آµط¸ظ¹ط·آ© ط¸â€‍ط¸â€‍ط·آ·ط·آ¨ط¸ظ¹ط·آ¨ ط·آ§ط¸â€‍ط¸â€ ط·آ´ط·آ· ط¸ظ¾ط¸â€ڑط·آ· ط·آ¯ط¸ث†ط¸â€  ط·آ­ط¸ظ¾ط·آ¸ (200 OK: {"message": "Draft transcription. Review before saving.", "draft": "...", "status": "draft"}).

14.5 Dentist Lab Files & Issues

أ¢â‚¬آ¢ GET /clinic/lab-orders/{orderId}/files (lab.file.view): ط·آ¹ط·آ±ط·آ¶ ط¸â€¦ط¸â€‍ط¸ظ¾ط·آ§ط·ع¾ ط·آ·ط¸â€‍ط·آ¨ ط·آ§ط¸â€‍ط¸â€¦ط·آ®ط·آ¨ط·آ± (200 OK).
أ¢â‚¬آ¢ POST /clinic/lab-orders/{orderId}/files (lab.file.upload): ط·آ±ط¸ظ¾ط·آ¹ ط¸â€ ط·ع¾ط¸ظ¹ط·آ¬ط·آ©/ط¸â€¦ط¸â€‍ط¸ظ¾ ط¸â€¦ط·آ®ط·آ¨ط·آ± (multipart/form-data: file_type [lab_result|invoice|other], file) (201 Created).
أ¢â‚¬آ¢ POST /clinic/lab-orders/{orderId}/issues (lab.issue.report): ط·آ§ط¸â€‍ط·آ¥ط·آ¨ط¸â€‍ط·آ§ط·ط› ط·آ¹ط¸â€  ط¸â€¦ط·آ´ط¸ئ’ط¸â€‍ط·آ© ط¸ظ¾ط¸ظ¹ ط·آ·ط¸â€‍ط·آ¨ ط¸â€¦ط·آ®ط·آ¨ط·آ± (201 Created).
	أ¢â‚¬آ¢ Body: {"issue_type": "shade_mismatch", "description": "Shade does not match A2"}

15. Financial Manager (invoice.*, expense.*, inventory.*, feature.view, subscription.*, report.*)


15.1 Invoice Cancellation, Credit Notes, Patient Financial History & Expenses

أ¢â‚¬آ¢ PATCH /clinic/invoices/{id}/cancel (invoice.cancel): ط·آ¥ط¸â€‍ط·ط›ط·آ§ط·طŒ ط¸ظ¾ط·آ§ط·ع¾ط¸ث†ط·آ±ط·آ© draft ط·آ£ط¸ث† issued ط·آ¨ط·آ´ط·آ±ط·آ· amount_paid = 0 (200 OK).
أ¢â‚¬آ¢ POST /clinic/invoices/{id}/credit-notes (invoice.credit_note.issue): ط·آ¥ط·آµط·آ¯ط·آ§ط·آ± ط·آ¥ط·آ´ط·آ¹ط·آ§ط·آ± ط·آ¯ط·آ§ط·آ¦ط¸â€  ط·آ¹ط¸â€‍ط¸â€° ط¸ظ¾ط·آ§ط·ع¾ط¸ث†ط·آ±ط·آ© ط¸ظ¾ط¸ظ¹ط¸â€،ط·آ§ ط¸â€¦ط·آ¯ط¸ظ¾ط¸ث†ط·آ¹ط·آ§ط·ع¾ (201 Created).
	أ¢â‚¬آ¢ Body: {"amount": 10, "reason": "Discount adjustment after payment"}
أ¢â‚¬آ¢ GET /clinic/patients/{patientId}/financial-history (financial.history.view): ط·آ¹ط·آ±ط·آ¶ ط·آ§ط¸â€‍ط¸ظ¾ط¸ث†ط·آ§ط·ع¾ط¸ظ¹ط·آ± ط¸â€¦ط·آ¹ balance ط¸ث†ط·آ§ط¸â€‍ط¸â€¦ط·آ¯ط¸ظ¾ط¸ث†ط·آ¹ط·آ§ط·ع¾ ط¸ث†ط·آ¥ط·آ´ط·آ¹ط·آ§ط·آ±ط·آ§ط·ع¾ ط·آ§ط¸â€‍ط·آ¯ط·آ§ط·آ¦ط¸â€  (200 OK).
أ¢â‚¬آ¢ POST /clinic/expenses (expense.manage): ط·ع¾ط·آ³ط·آ¬ط¸ظ¹ط¸â€‍ ط¸â€¦ط·آµط·آ±ط¸ث†ط¸ظ¾ ط¸â€‍ط¸â€‍ط·آ¹ط¸ظ¹ط·آ§ط·آ¯ط·آ© ط¸â€¦ط·آ¹ ط·آ¥ط¸ظ¹ط·آµط·آ§ط¸â€‍ ط·آ§ط·آ®ط·ع¾ط¸ظ¹ط·آ§ط·آ±ط¸ظ¹ multipart/form-data (201 Created).
	أ¢â‚¬آ¢ Fields: branch_id (nullable uuid), supplier_id (nullable uuid), category, description, amount, expense_date, payment_method, receipt_file (optional: pdf, jpg, jpeg, png, webp أ¢â‚¬â€‌ max 10MB).

15.2 Suppliers & Admin Inventory Management

أ¢â‚¬آ¢ GET /clinic/suppliers / POST /clinic/suppliers / PATCH /clinic/suppliers/{id} (inventory.supplier.manage).
أ¢â‚¬آ¢ POST /clinic/inventory/items / PATCH /clinic/inventory/items/{id} (inventory.item.manage).
أ¢â‚¬آ¢ PATCH /clinic/inventory/lots/{id} (inventory.lot.manage): ط·ع¾ط·آ­ط·آ¯ط¸ظ¹ط·آ« status (available, quarantined, expired, depleted) ط¸ث† expiry_date.
أ¢â‚¬آ¢ POST /clinic/inventory/admin-transactions (inventory.item.manage): ط·آ¬ط¸â€¦ط¸ظ¹ط·آ¹ ط·آ­ط·آ±ط¸ئ’ط·آ§ط·ع¾ ط·آ§ط¸â€‍ط¸â€¦ط·آ®ط·آ²ط¸ث†ط¸â€  ط·آ¨ط¸â€¦ط·آ§ ط¸ظ¾ط¸ظ¹ط¸â€،ط·آ§ adjustment, transfer, expiry (ط·ع¾ط·ع¾ط·آ·ط¸â€‍ط·آ¨ direction ط¸ث† reason ط¸â€‍ط¸â€‍ط¸â‚¬ adjustment/transfer).

15.3 Feature Bank, Platform Subscription & Stripe Checkout

أ¢â‚¬آ¢ GET /clinic/features (feature.view): ط·آ¹ط·آ±ط·آ¶ ط¸â€¦ط¸ظ¹ط·آ²ط·آ§ط·ع¾ ط·آ§ط¸â€‍ط·آ¹ط¸ظ¹ط·آ§ط·آ¯ط·آ© ط¸â€¦ط·آ¹ derived_state ط¸ث† limit_value ط¸ث† current_usage (200 OK).
أ¢â‚¬آ¢ GET /clinic/subscription (subscription.view): ط·آ¹ط·آ±ط·آ¶ ط·آ§ط¸â€‍ط·آ§ط·آ´ط·ع¾ط·آ±ط·آ§ط¸ئ’ ط·آ§ط¸â€‍ط·آ­ط·آ§ط¸â€‍ط¸ظ¹ current ط¸ث†ط·آ³ط·آ¬ط¸â€‍ ط·آ§ط¸â€‍ط¸ظ¾ط·ع¾ط·آ±ط·آ§ط·ع¾ history (200 OK).
أ¢â‚¬آ¢ POST /clinic/subscription/pay (subscription.pay): ط·آ¥ط¸â€ ط·آ´ط·آ§ط·طŒ ط·آ¬ط¸â€‍ط·آ³ط·آ© Stripe Checkout ط¸ظ¾ط¸ظ¹ ط¸ث†ط·آ¶ط·آ¹ Test ط¸â€¦ط·آ¹ metadata.tenant_id ط¸ث†ط·آ±ط·آ¨ط·آ· stripe_customer_id (200 OK).
أ¢â‚¬آ¢ POST /api/webhooks/stripe (UC113): ط·آ§ط·آ³ط·ع¾ط¸â€ڑط·آ¨ط·آ§ط¸â€‍ ط·آ£ط·آ­ط·آ¯ط·آ§ط·آ« Stripe ط¸â€¦ط·آ¹ ط·آ§ط¸â€‍ط·ع¾ط·آ­ط¸â€ڑط¸â€ڑ ط·آ§ط¸â€‍ط·آ¥ط¸â€‍ط·آ²ط·آ§ط¸â€¦ط¸ظ¹ ط¸â€¦ط¸â€  Stripe-Signature ط¸ث†ط¸â€¦ط¸â€ ط·آ¹ ط·آ§ط¸â€‍ط·ع¾ط¸ئ’ط·آ±ط·آ§ط·آ± (Idempotency) ط·آ¹ط·آ¨ط·آ± provider_event_id.

15.4 Financial & Operational Reports

أ¢â‚¬آ¢ POST /clinic/reports/run: ط·ع¾ط·آ´ط·ط›ط¸ظ¹ط¸â€‍ ط·ع¾ط¸â€ڑط·آ±ط¸ظ¹ط·آ± ط¸ث†ط·ع¾ط·آ³ط·آ¬ط¸ظ¹ط¸â€‍ط¸â€، ط¸ظ¾ط¸ظ¹ report_run (200 OK).
	أ¢â‚¬آ¢ Body: {"report_type": "financial_summary", "date_from": "2026-12-01", "date_to": "2026-12-17", "branch_id": null, "category": null}
	أ¢â‚¬آ¢ Allowed report_type: financial_summary, expense_report, inventory_report, operational_summary.
أ¢â‚¬آ¢ GET /clinic/reports/history (report.clinic.generate): ط·آ¹ط·آ±ط·آ¶ ط·آ¢ط·آ®ط·آ± 50 ط·آ¹ط¸â€¦ط¸â€‍ط¸ظ¹ط·آ© ط·ع¾ط·آ´ط·ط›ط¸ظ¹ط¸â€‍ ط·ع¾ط¸â€ڑط·آ§ط·آ±ط¸ظ¹ط·آ± (200 OK).

16. Current User Context & Extended Admin APIs

أ¢â‚¬آ¢ GET /clinic/me: ط¸ظ¹ط·آ¹ط¸ظ¹ط·آ¯ ط·آ¨ط¸ظ¹ط·آ§ط¸â€ ط·آ§ط·ع¾ ط·آ§ط¸â€‍ط¸â€¦ط·آ³ط·ع¾ط·آ®ط·آ¯ط¸â€¦ ط·آ§ط¸â€‍ط·آ­ط·آ§ط¸â€‍ط¸ظ¹ط·إ’ provider_idط·إ’ ط·آ§ط¸â€‍ط·آ¯ط¸ث†ط·آ± roleط·إ’ ط¸â€¦ط·آµط¸ظ¾ط¸ث†ط¸ظ¾ط·آ© ط·آ§ط¸â€‍ط·آµط¸â€‍ط·آ§ط·آ­ط¸ظ¹ط·آ§ط·ع¾ permissionsط·إ’ ط¸ث†ط·آ§ط¸â€‍ط¸ظ¾ط·آ±ط¸ث†ط·آ¹ ط·آ§ط¸â€‍ط¸â€¦ط·آ³ط¸â€¦ط¸ث†ط·آ­ط·آ© branches (200 OK).
أ¢â‚¬آ¢ PATCH /clinic/patients/{id}/unarchive (patient.archive): ط·آ§ط·آ³ط·ع¾ط·آ¹ط·آ§ط·آ¯ط·آ© ط¸â€¦ط·آ±ط¸ظ¹ط·آ¶ ط¸â€¦ط·آ¤ط·آ±ط·آ´ط¸ظ¾ ط·آ¥ط¸â€‍ط¸â€° active (200 OK).
أ¢â‚¬آ¢ PATCH /clinic/branches/{id} ط¸ث† PATCH /clinic/branches/{id}/deactivate (branch.manage): ط·ع¾ط·آ¹ط·آ¯ط¸ظ¹ط¸â€‍ ط·آ£ط¸ث† ط·ع¾ط·آ¹ط·آ·ط¸ظ¹ط¸â€‍ ط¸ظ¾ط·آ±ط·آ¹ (200 OK).
أ¢â‚¬آ¢ GET /clinic/permissions ط¸ث† POST /clinic/roles (role.manage): ط·آ¹ط·آ±ط·آ¶ ط·آµط¸â€‍ط·آ§ط·آ­ط¸ظ¹ط·آ§ط·ع¾ ط·آ§ط¸â€‍ط·آ¹ط¸ظ¹ط·آ§ط·آ¯ط·آ© ط¸ث†ط·آ¥ط¸â€ ط·آ´ط·آ§ط·طŒ ط·آ¯ط¸ث†ط·آ± ط¸â€¦ط·آ®ط·آµط·آµ (200 OK / 201 Created).
أ¢â‚¬آ¢ GET /clinic/settings ط¸ث† PATCH /clinic/settings (tenant.settings.manage): ط·آ¹ط·آ±ط·آ¶ ط¸ث†ط·ع¾ط·آ­ط·آ¯ط¸ظ¹ط·آ« ط·آ¨ط¸ظ¹ط·آ§ط¸â€ ط·آ§ط·ع¾ ط·آ§ط¸â€‍ط·آ¹ط¸ظ¹ط·آ§ط·آ¯ط·آ© ط¸ث†ط·آ¥ط·آ¹ط·آ¯ط·آ§ط·آ¯ط·آ§ط·ع¾ط¸â€،ط·آ§ (200 OK).
أ¢â‚¬آ¢ PATCH /clinic/features/{featureId}/toggle (feature.manage): ط·ع¾ط¸ظ¾ط·آ¹ط¸ظ¹ط¸â€‍ ط·آ£ط¸ث† ط·ع¾ط·آ¹ط·آ·ط¸ظ¹ط¸â€‍ ط¸â€¦ط¸ظ¹ط·آ²ط·آ© ط¸â€‍ط¸â€‍ط·آ¹ط¸ظ¹ط·آ§ط·آ¯ط·آ© (200 OK).
أ¢â‚¬آ¢ GET /clinic/audit-logs (audit.view): ط·آ¹ط·آ±ط·آ¶ ط·آ³ط·آ¬ط¸â€‍ ط·آ§ط¸â€‍ط·ع¾ط·آ¯ط¸â€ڑط¸ظ¹ط¸â€ڑ ط·آ§ط¸â€‍ط·آ®ط·آ§ط·آµ ط·آ¨ط·آ§ط¸â€‍ط·آ¹ط¸ظ¹ط·آ§ط·آ¯ط·آ© (200 OK).
