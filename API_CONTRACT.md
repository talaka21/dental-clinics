# DENTALOS — Clinic & Platform API Contract (v2.1)

## 1. Base URL & Multi-Tenancy
يعتمد النظام على الدومين الفرعي (Subdomain) لتحديد العيادة (Tenant) تلقائياً في كل طلب:
- **Local Development:** `http://{clinic_slug}.localhost:8000/api` (مثال: `http://clinic1.localhost`)
- **Production:** `https://{clinic_slug}about:sanitized`

---

## 2. Standard Headers

| Header | Value | Required | Notes |
| :--- | :--- | :--- | :--- |
| `Accept` | `application/json` | Yes | لضمان استجابة JSON دائماً |
| `Content-Type` | `application/json` | Yes (POST / PATCH) | نوع البيانات المرسلة |
| `Authorization` | `Bearer {token}` | Yes (Protected Routes) | التوكن المستلم من تسجيل الدخول |

---

## 3. Authentication Endpoints

### 3.1 Clinic Login
- **Endpoint:** `POST /tenant/login`
- **Auth Required:** No
- **Request Body:**
  ```json
  {
    "email": "admin@clinic1.test",
    "password": "Clinic1-Admin-2026"
  }
  ```
- **Response (`200 OK`):** `{"token": "...", "user": {"id": "uuid", "email": "...", "first_name": "...", "last_name": "..."}}`

### 3.2 Clinic Logout
- **Endpoint:** `POST /tenant/logout`
- **Auth Required:** Yes (`Bearer {token}`)
- **Response (`200 OK`):** `{"message": "Logged out"}`

---

## 4. Dashboard Stats
- **Endpoint:** `GET /clinic/dashboard/stats`
- **Auth Required:** Yes (Active Clinic Member)
- **Response (`200 OK`):**
  ```json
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
  ```

---

## 5. Branches (`branch.manage`)
- **`GET /clinic/branches`**: جلب قائمة الفروع المسموحة للمستخدم (`200 OK`).
- **`POST /clinic/branches`**: إنشاء فرع جديد ضمن حدود الباقة (`201 Created`).
  - **Body:**
    ```json
    {
      "code": "BR-03",
      "name": "West Clinic Branch",
      "phone": "0933999888",
      "email": "west@clinic.com",
      "address": "Damascus",
      "timezone": "Asia/Damascus"
    }
    ```

---

## 6. Staff & Roles (`user.manage`)
- **`GET /clinic/roles`**: جلب قائمة الأدوار المتاحة للعيادة (`Admin`, `Dentist`, `Financial Manager`, `Secretary`) لملء القائمة المنسدلة (`200 OK`).
- **`GET /clinic/staff`**: جلب جميع موظفي العيادة مع أدوارهم وفروعهم (`200 OK`).
- **`POST /clinic/staff`**: إضافة موظف جديد ضمن حد المستخدمين في الباقة (`201 Created`).
  - **Body:**
    ```json
    {
      "email": "dentist1@clinic1.test",
      "password": "StrongPassword123",
      "first_name": "Ahmad",
      "last_name": "Ali",
      "role_id": "uuid",
      "branch_ids": ["branch-uuid-1"]
    }
    ```
- **`PATCH /clinic/staff/{userId}/activate`**: تفعيل عضوية موظف (`200 OK`).
- **`PATCH /clinic/staff/{userId}/deactivate`**: تعطيل عضوية موظف (`200 OK`, يعيد `422` عند محاولة تعطيل الحساب الشخصي).

---

## 7. Providers & Schedules (`provider.manage`, `provider.schedule.manage`)
- **`GET /clinic/providers`**: جلب قائمة الأطباء والممارسين (`200 OK`).
- **`POST /clinic/providers`**: إضافة طبيب/ممارس ضمن حد الباقة (`201 Created`).
  - **Body:** `{"user_id": "uuid-or-null", "provider_type": "dentist", "specialty": "Orthodontics", "license_number": "LIC-901"}`
- **`PATCH /clinic/providers/{id}/activate`** & **`/deactivate`**: تفعيل/تعطيل الطبيب (`200 OK`).
- **`GET /clinic/provider-schedules?provider_id=&branch_id=`**: عرض جداول الدوام (`200 OK`).
- **`POST /clinic/provider-schedules`**: إضافة جدول دوام مع فحص منع تداخل الأوقات (`201 Created` | `422` عند وجود تداخل).
  - **Body:**
    ```json
    {
      "branch_id": "uuid",
      "provider_id": "uuid",
      "weekday": 0,
      "start_time": "09:00",
      "end_time": "14:00",
      "slot_minutes": 30,
      "valid_from": "2026-12-11",
      "valid_to": null
    }
    ```
    *(ملاحظة: `weekday` من `0` = الأحد إلى `6` = السبت).*
- **`PATCH /clinic/provider-schedules/{id}/deactivate`**: تعطيل جدول دوام (`200 OK`).

---

## 8. Patients (`patient.view`, `patient.create`, `patient.update`, `patient.archive`)
- **`GET /clinic/patients?search=&include_archived=0`**: البحث وعرض المرضى (`200 OK`).
- **`GET /clinic/patients/{id}`**: عرض ملف مريض (`200 OK`).
- **`POST /clinic/patients`**: تسجيل مريض جديد (`201 Created` | `409 Conflict` عند وجود شبه).
  - **Body:**
    ```json
    {
      "first_name": "Sami",
      "last_name": "Khoury",
      "phone": "0933111222",
      "date_of_birth": "1995-05-10",
      "gender": "male",
      "national_id": "01010012345",
      "emergency_contact_name": "Rami Khoury",
      "emergency_contact_phone": "0944555666",
      "email": "sami@example.com",
      "address": "Damascus",
      "force": false
    }
    ```
  - **Duplicate Warning (`409 Conflict`):** إذا وُجد مريض مشابه ولم تُرسل `force: true`، يعود الرد بقائمة `similar_patients`؛ وعند تأكيد المستخدم يُعاد إرسال الطلب مع `"force": true`.
- **`PATCH /clinic/patients/{id}`**: تعديل بيانات المريض (`200 OK`).
- **`PATCH /clinic/patients/{id}/archive`**: أرشفة المريض بدون حذف سجله (`200 OK`).

---

## 9. Appointments (`appointment.*`)
- **`GET /clinic/appointments?branch_id=&provider_id=&patient_id=&status=&date=YYYY-MM-DD`**: عرض المواعيد (`200 OK`).
- **`GET /clinic/appointments/availability?branch_id=&provider_id=&starts_at=&ends_at=`**: فحص توفر الطبيب قبل الحجز (`200 {data: {available: bool, reason: string|null}}`).
- **`POST /clinic/appointments`**: حجز موعد مع قفل لمنع الحجز المزدوج (`201 Created` | `422` إذا كان خارج الدوام أو متعارضاً).
  - **Body:**
    ```json
    {
      "branch_id": "uuid",
      "patient_id": "uuid",
      "provider_id": "uuid",
      "appointment_type": "checkup",
      "starts_at": "2026-12-13 10:00:00",
      "ends_at": "2026-12-13 10:30:00",
      "notes": "First checkup"
    }
    ```
- **`PATCH /clinic/appointments/{id}/status`**: تغيير حالة الموعد (`200 OK`).
  - **Allowed Statuses:** `confirmed`, `checked_in`, `in_progress`, `completed`, `cancelled`, `no_show`
  - **Body:** `{"status": "cancelled", "cancellation_reason": "Patient requested"}` *(سبب الإلغاء إلزامي عند `cancelled`)*.
- **`GET /clinic/appointments/{id}/history`**: سجل تغييرات حالة الموعد (`200 OK`).

---

## 10. Standard Error Codes
- **`401 Unauthenticated`**: توكن مفقود/منتهي أو لا يتبع للعيادة الحالية.
- **`403 Forbidden`**: المستخدم لا يملك الصلاحية المطلوبة لهذا الإجراء.
- **`404 Not Found`**: السجل أو العيادة غير موجودة.
- **`409 Conflict`**: تحذير تشابه بيانات مريض عند التسجيل.
- **`422 Unprocessable Entity`**: خطأ في المدخلات أو تجاوز حدود الباقة أو تعارض زمني.
