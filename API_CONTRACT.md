# DENTALOS — Clinic & Platform API Contract (v3.0)

## 1. Base URL & Multi-Tenancy
يعتمد النظام على الدومين الفرعي (Subdomain) لتحديد العيادة (Tenant) تلقائياً في كل طلب:
- **Local Development:** `http://{clinic_slug}.localhost:8000/api` (مثال: `http://clinic1.localhost`)
- **Production:** `https://{clinic_slug}about:sanitized`

---

## 2. Standard Headers

| Header | Value | Required | Notes |
| :--- | :--- | :--- | :--- |
| `Accept` | `application/json` | Yes | لضمان استجابة JSON دائماً |
| `Content-Type` | `application/json` | Yes (POST / PUT / PATCH) | نوع البيانات المرسلة (استخدم `multipart/form-data` عند رفع الملفات) |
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
  - **Body:** `{"code": "BR-03", "name": "West Clinic Branch", "phone": "0933999888", "email": "west@clinic.com", "address": "Damascus", "timezone": "Asia/Damascus"}`

---

## 6. Staff & Roles (`user.manage`)
- **`GET /clinic/roles`**: جلب قائمة الأدوار المتاحة للعيادة (`Admin`, `Dentist`, `Financial Manager`, `Secretary`) (`200 OK`).
- **`GET /clinic/staff`**: جلب جميع موظفي العيادة مع أدوارهم وفروعهم (`200 OK`).
- **`POST /clinic/staff`**: إضافة موظف جديد ضمن حد المستخدمين في الباقة (`201 Created`).
  - **Body:** `{"email": "dentist1@clinic1.test", "password": "StrongPassword123", "first_name": "Ahmad", "last_name": "Ali", "role_id": "uuid", "branch_ids": ["branch-uuid-1"]}`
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
  - **Body:** `{"branch_id": "uuid", "provider_id": "uuid", "weekday": 0, "start_time": "09:00", "end_time": "14:00", "slot_minutes": 30, "valid_from": "2026-12-11", "valid_to": null}`
    *(ملاحظة: `weekday` من `0` = الأحد إلى `6` = السبت).*
- **`PATCH /clinic/provider-schedules/{id}/deactivate`**: تعطيل جدول دوام (`200 OK`).

---

## 8. Patients, Consents & Documents (`patient.*`)
- **`GET /clinic/patients?search=&include_archived=0`**: البحث وعرض المرضى (`200 OK`).
- **`GET /clinic/patients/{id}`**: عرض ملف مريض (`200 OK`).
- **`POST /clinic/patients`**: تسجيل مريض جديد (`201 Created` | `409 Conflict` عند وجود شبه).
  - **Body:** `{"first_name": "Sami", "last_name": "Khoury", "phone": "0933111222", "date_of_birth": "1995-05-10", "gender": "male", "national_id": "01010012345", "emergency_contact_name": "Rami Khoury", "emergency_contact_phone": "0944555666", "email": "sami@example.com", "address": "Damascus", "force": false}`
  - **Duplicate Warning (`409 Conflict`):** يعود بقائمة `similar_patients`؛ عند التأكيد يُعاد إرسال الطلب مع `"force": true`.
- **`PATCH /clinic/patients/{id}`**: تعديل بيانات المريض (`200 OK`).
- **`PATCH /clinic/patients/{id}/archive`**: أرشفة المريض بدون حذف سجله (`200 OK`).

### 8.1 Patient Consents (`patient.consent.manage`)
- **`GET /clinic/patients/{patientId}/consents`**: عرض موافقات المريض (`200 OK`).
- **`POST /clinic/patients/{patientId}/consents`**: تسجيل موافقة (`201 Created`).
  - **Body:** `{"consent_type": "treatment_general", "method": "written", "related_treatment_plan_id": null, "document_id": null}`
    *(قيم `method`: `written`, `electronic`, `verbal`)*.
- **`PATCH /clinic/patients/{patientId}/consents/{consentId}/revoke`**: إلغاء الموافقة (`200 OK`).

### 8.2 Patient Documents (`patient.document.upload`, `patient.document.view`)
- **`GET /clinic/patients/{patientId}/documents`**: عرض وثائق المريض (`200 OK`).
- **`POST /clinic/patients/{patientId}/documents`**: رفع وثيقة (`multipart/form-data`, `201 Created` | `422` عند تجاوز حد التخزين).
  - **Form Fields:** `document_type` (string), `file` (pdf, jpg, jpeg, png, webp, doc, docx — max 10MB).
- **`GET /clinic/patients/{patientId}/documents/{documentId}/download`**: تحميل الملف مع تسجيل التدقيق (`200 File Stream`).

---

## 9. Appointments (`appointment.*`)
- **`GET /clinic/appointments?branch_id=&provider_id=&patient_id=&status=&date=YYYY-MM-DD`**: عرض المواعيد (`200 OK`).
- **`GET /clinic/appointments/availability?branch_id=&provider_id=&starts_at=&ends_at=`**: فحص توفر الطبيب (`200 {data: {available: bool, reason: string|null}}`).
- **`POST /clinic/appointments`**: حجز موعد مع قفل لمنع الحجز المزدوج (`201 Created` | `422` إذا كان خارج الدوام أو متعارضاً).
  - **Body:** `{"branch_id": "uuid", "patient_id": "uuid", "provider_id": "uuid", "appointment_type": "checkup", "starts_at": "2026-12-13 10:00:00", "ends_at": "2026-12-13 10:30:00", "notes": "First checkup"}`
- **`PATCH /clinic/appointments/{id}/reschedule`**: إعادة جدولة موعد (`scheduled` أو `confirmed`) وإعادته لحالة `scheduled` (`200 OK`).
  - **Body:** `{"starts_at": "2026-12-13 11:00:00", "ends_at": "2026-12-13 11:30:00"}`
- **`PATCH /clinic/appointments/{id}/status`**: تغيير حالة الموعد (`200 OK`).
  - **Allowed Statuses:** `confirmed`, `checked_in`, `in_progress`, `completed`, `cancelled`, `no_show`
  - **Body:** `{"status": "cancelled", "cancellation_reason": "Patient requested"}` *(سبب الإلغاء إلزامي عند `cancelled`)*.
- **`GET /clinic/appointments/{id}/history`**: سجل تغييرات حالة الموعد (`200 OK`).

---

## 10. Patient Invoices & Payments (`invoice.*`, `payment.record`)
- **`GET /clinic/invoices?patient_id=&status=`**: عرض الفواتير (`200 OK`).
- **`GET /clinic/invoices/{id}`**: عرض تفاصيل الفاتورة وبنودها ومدفوعاتها (`200 OK`).
- **`POST /clinic/invoices`**: إنشاء فاتورة مسودة `draft` بعملة العيادة (`201 Created`).
  - **Body:** `{"branch_id": "uuid", "patient_id": "uuid", "appointment_id": null, "insurance_note": "Optional text", "due_date": "2026-12-30"}`
- **`GET /clinic/patients/{patientId}/unbilled-procedures`**: عرض الإجراءات المنفّذة المكتملة غير المفوترة (`200 OK`).
- **`POST /clinic/invoices/{id}/items`**: إضافة بند لفاتورة مسودة (`201 Created`).
  - **Body (يدوي أو مربوط بإجراء):** `{"performed_procedure_id": null, "procedure_id": null, "description": "Checkup", "quantity": 1, "unit_price": 100, "discount_amount": 0, "tax_amount": 0}`
- **`DELETE /clinic/invoices/{id}/items/{itemId}`**: حذف بند من فاتورة مسودة (`200 OK`).
- **`PATCH /clinic/invoices/{id}/issue`**: إصدار الفاتورة وتحويلها إلى `issued` (`200 OK`).
- **`POST /clinic/invoices/{id}/payments`**: تسجيل دفعة كاملة أو جزئية (`201 Created` | `422` عند الدفع الزائد).
  - **Body:** `{"amount": 40, "payment_method": "cash", "reference_number": "REC-001", "paid_at": "2026-12-11 17:30:00"}`

---

## 11. Inventory (`inventory.*`)
- **`GET /clinic/inventory/items`**: عرض أصناف المخزون النشطة وأرصدتها (`200 OK`).
- **`POST /clinic/inventory/transactions`**: تسجيل حركة مخزون (`purchase`, `consumption`, `return`) مع منع الرصيد السالب (`201 Created`).
  - **Body:** `{"branch_id": "uuid", "item_id": "uuid", "lot_id": null, "type": "purchase", "quantity": 10, "unit_cost": 5.5, "reason": "Restock"}`
- **`POST /clinic/inventory/consumptions`**: تسجيل استهلاك مواد يدوي (`201 Created`).
  - **Body:** `{"branch_id": "uuid", "item_id": "uuid", "lot_id": null, "quantity": 2, "patient_id": null, "appointment_id": null, "performed_procedure_id": null, "reason": "Treatment usage"}`
- **`POST /clinic/inventory/shipments`**: استلام شحنة مخزون وإنشاء دفعات `lots` (`201 Created`).
  - **Body:** `{"branch_id": "uuid", "supplier_id": null, "lines": [{"item_id": "uuid", "quantity": 20, "unit_cost": 5, "lot_number": "LOT-101", "expiry_date": "2028-01-01"}]}`

---

## 12. Dental Labs & Lab Orders (`lab.*`)
- **`GET /clinic/labs`**: عرض قائمة مخابر الأسنان (`200 OK`).
- **`POST /clinic/labs`**: إضافة مخبر أسنان (`201 Created`).
  - **Body:** `{"name": "Damascus Dental Lab", "contact_person": "Hani", "phone": "0933444555", "email": "lab@example.com", "address": "Damascus", "avg_turnaround_days": 4}`
- **`PUT /clinic/labs/{id}`**: تعديل بيانات مخبر (`200 OK`).
- **`GET /clinic/lab-orders`**: عرض طلبات المخبر (`200 OK`).
- **`POST /clinic/lab-orders`**: إنشاء طلب مخبر بحالة `draft` (`201 Created`).
• Body: {"lab_id": "uuid", "patient_id": "uuid", "provider_id": null, "appointment_id": null, "delivery_appointment_id": null, "prosthetic_type": "Zirconia Crown", "tooth_numbers": ["11", "21"], "shade_code": "A2", "material": "Zirconia", "expected_delivery_date": "2026-12-18", "lab_cost": 85, "notes": "Urgent"}
• PATCH /clinic/lab-orders/{id}: تحديث حالة/تتبع طلب المخبر (sent, in_production, delivered, cancelled) (200 OK).
	• Body: {"status": "sent", "expected_delivery_date": "2026-12-18", "notes": "Sent via courier"}
• PATCH /clinic/lab-orders/{orderId}/issues/{issueId}/resolve: حل مشكلة مفتوحة في طلب مخبر (200 OK).
	• Body: {"resolution": "Adjusted shade and re-sent"}

13. Notifications (notification.manage)

• GET /clinic/notifications?status=&notification_type=: عرض إشعارات المستخدم وإشعارات مرضى العيادة (200 OK).
• PATCH /clinic/notifications/{id}/read: تحديد إشعار كمقروء (200 OK).

14. Standard Error Codes

• 401 Unauthenticated: توكن مفقود/منتهي أو لا يتبع للعيادة الحالية.
• 403 Forbidden: المستخدم لا يملك الصلاحية المطلوبة لهذا الإجراء.
• 404 Not Found: السجل أو العيادة غير موجودة.
• 409 Conflict: تحذير تشابه بيانات مريض عند التسجيل.
• 422 Unprocessable Entity: خطأ في المدخلات أو تجاوز حدود الباقة أو تعارض زمني أو مخزون غير كافٍ.
## 14. Dentist Clinical Records (`clinical.*`)

### 14.1 Medical History, Allergies & Dental Chart
- **`POST /clinic/patients/{patientId}/medical-history`** (`clinical.medical_history.manage`):
  - **Body:** `{"condition_name": "Hypertension", "details": "Controlled", "status": "chronic", "diagnosed_at": "2020-01-01"}` ➔ `201 Created`
- **`PATCH /clinic/patients/{patientId}/medical-history/{historyId}`**: تحديث سجل التاريخ الطبي (`200 OK`).
- **`POST /clinic/patients/{patientId}/allergies`** (`clinical.allergy.manage`):
  - **Body:** `{"allergen": "Penicillin", "reaction": "Rash", "severity": "severe"}` ➔ `201 Created`
- **`PATCH /clinic/patients/{patientId}/allergies/{allergyId}/resolve`**: إغلاق الحساسية دون حذفها (`200 OK`).
- **`POST /clinic/patients/{patientId}/dental-chart`** (`clinical.chart.manage`):
  - **Body:** `{"tooth_number": "16", "surface": "occlusal", "condition_code": "caries", "diagnosis": "Deep caries", "status": "active"}` ➔ `201 Created`
- **`GET /clinic/patients/{patientId}/clinical-history`** (`clinical.history.view`): عرض السجل السريري الشامل للمريض (`200 OK`).

### 14.2 Procedure Catalog & Materials
- **Admin Default Fee (`US-ADM-39`):** يمكن للأدمن تمرير `default_fee` (رقم `>= 0`) ضمن `POST /clinic/procedures` أو `PATCH /clinic/procedures/{id}`؛ بينما يُرفض الحقل للطبيب.

- **`GET /clinic/procedures`**: عرض دليل الإجراءات (`200 OK`).
- **`POST /clinic/procedures`** (`procedure.catalog.manage`): إنشاء إجراء (`default_fee` للـ Admin فقط) (`201 Created`).
  - **Body:** `{"code": "PROC-101", "name": "Composite Filling", "category": "Restorative", "default_duration_minutes": 45, "requires_lab": false}`
- **`PATCH /clinic/procedures/{id}`**: تعديل أو تعطيل إجراء (`200 OK`).
- **`POST /clinic/procedures/{procedureId}/materials`** (`procedure.material.manage`): ربط مادة من المخزون بالإجراء (`201 Created`).
  - **Body:** `{"inventory_item_id": "uuid", "standard_quantity": 1.5, "is_optional": false}`

### 14.3 Treatment Plans (`treatment_plan.*`)
- **`POST /clinic/treatment-plans`**: إنشاء خطة علاجية بحالة `draft` (`201 Created`).
  - **Body:** `{"patient_id": "uuid", "title": "Full Restorative Plan", "description": "...", "estimated_total": 150, "planned_start_date": "2026-12-15", "planned_end_date": "2026-12-30"}`
- **`GET /clinic/treatment-plans/{id}`**: عرض الخطة ومراحلها وخطواتها وموافقاتها (`200 OK`).
- **`POST /clinic/treatment-plans/{planId}/phases`**: إضافة مرحلة للخطة (`201 Created`).
  - **Body:** `{"phase_number": 1, "title": "Phase 1", "estimated_cost": 150}`
- **`POST /clinic/treatment-plans/{planId}/steps`**: إضافة خطوة علاجية لمرحلة (`201 Created`).
  - **Body:** `{"phase_id": "uuid", "procedure_id": "uuid", "step_number": 1, "tooth_number": "16", "estimated_cost": 150}`
- **`PATCH /clinic/treatment-plans/{planId}/status`**: تغيير حالة الخطة (`proposed`, `in_progress`, `completed`, `cancelled`) (`200 OK`).
- **`POST /clinic/treatment-plans/{planId}/accept`**: قبول الخطة العلاجية (من `proposed` إلى `accepted`) مع تسجيل موافقة المريض تلقائياً (`200 OK`).
  - **Body:** `{"method": "written", "document_id": null}`

### 14.4 Clinical Notes, Performed Procedures, X-Rays & Voice Notes
- **`POST /clinic/clinical-notes`** (`clinical.note.manage`): إنشاء ملاحظة سريرية `draft` (`201 Created`).
  - **Body:** `{"patient_id": "uuid", "appointment_id": null, "note_type": "soap", "subjective": "...", "objective": "...", "assessment": "...", "plan": "..."}`
- **`PATCH /clinic/clinical-notes/{id}`**: تعديل ملاحظة `draft` (`200 OK`).
- **`POST /clinic/clinical-notes/{id}/sign`**: توقيع الملاحظة (`signed`) (`200 OK`).
- **`POST /clinic/clinical-notes/{id}/amend`**: تعديل ملاحظة موقّعة مع حفظ النسخة السابقة (`amended`) (`200 OK`).
- **`GET /clinic/clinical-notes/{id}/versions`**: عرض سجل إصدارات الملاحظة المعدّلة (`200 OK`).
- **`POST /clinic/performed-procedures`** (`clinical.procedure.record`): تسجيل إجراء منفّذ (`201 Created`).
  - **Body:** `{"patient_id": "uuid", "procedure_id": "uuid", "appointment_id": null, "treatment_plan_step_id": null, "clinical_note_id": null, "tooth_number": "16", "surfaces": "O", "fee_charged": 120, "fee_override_reason": null, "status": "completed"}`
- **`POST /clinic/xrays`** (`clinical.xray.manage`): رفع صورة أشعة (`multipart/form-data`: `patient_id`, `xray_type`, `file`) (`201 Created`).
- **`POST /clinic/xrays/{id}/reviews`**: إضافة مراجعة طبية لصورة أشعة (`201 Created`).
  - **Body:** `{"review_notes": "Periapical radiolucency noted on #16"}`
- **`POST /clinic/voice-notes`** (`clinical.voice_note.manage`): رفع ملاحظة صوتية (`multipart/form-data`: `patient_id`, `file`) (`201 Created`).
- **`POST /clinic/voice-notes/{id}/confirm`**: تأكيد مراجعة الملاحظة الصوتية (`200 OK`).

### 14.5 Dentist Lab Files & Issues
- **`GET /clinic/lab-orders/{orderId}/files`** (`lab.file.view`): عرض ملفات طلب المخبر (`200 OK`).
- **`POST /clinic/lab-orders/{orderId}/files`** (`lab.file.upload`): رفع نتيجة/ملف مخبر (`multipart/form-data`: `file_type` [lab_result|invoice|other], `file`) (`201 Created`).
- **`POST /clinic/lab-orders/{orderId}/issues`** (`lab.issue.report`): الإبلاغ عن مشكلة في طلب مخبر (`201 Created`).
  - **Body:** `{"issue_type": "shade_mismatch", "description": "Shade does not match A2"}`
## 15. Financial Manager (`invoice.*`, `expense.*`, `inventory.*`, `feature.view`, `subscription.*`, `report.*`)

### 15.1 Invoice Cancellation, Credit Notes, Patient Financial History & Expenses
- **`PATCH /clinic/invoices/{id}/cancel`** (`invoice.cancel`): إلغاء فاتورة `draft` أو `issued` بشرط `amount_paid = 0` (`200 OK`).
- **`POST /clinic/invoices/{id}/credit-notes`** (`invoice.credit_note.issue`): إصدار إشعار دائن على فاتورة فيها مدفوعات (`201 Created`).
  - **Body:** `{"amount": 10, "reason": "Discount adjustment after payment"}`
- **`GET /clinic/patients/{patientId}/financial-history`** (`financial.history.view`): عرض الفواتير مع `balance` والمدفوعات وإشعارات الدائن (`200 OK`).
- **`POST /clinic/expenses`** (`expense.manage`): تسجيل مصروف للعيادة مع إيصال اختياري `multipart/form-data` (`201 Created`).
  - **Fields:** `branch_id` (nullable uuid), `supplier_id` (nullable uuid), `category`, `description`, `amount`, `expense_date`, `payment_method`, `receipt_file` (optional: pdf, jpg, jpeg, png, webp — max 10MB).

### 15.2 Suppliers & Admin Inventory Management
- **`GET /clinic/suppliers`** / **`POST /clinic/suppliers`** / **`PATCH /clinic/suppliers/{id}`** (`inventory.supplier.manage`).
- **`POST /clinic/inventory/items`** / **`PATCH /clinic/inventory/items/{id}`** (`inventory.item.manage`).
- **`PATCH /clinic/inventory/lots/{id}`** (`inventory.lot.manage`): تحديث `status` (`available`, `quarantined`, `expired`, `depleted`) و `expiry_date`.
- **`POST /clinic/inventory/admin-transactions`** (`inventory.item.manage`): جميع حركات المخزون بما فيها `adjustment`, `transfer`, `expiry` (تتطلب `direction` و `reason` للـ `adjustment`/`transfer`).

### 15.3 Feature Bank, Platform Subscription & Stripe Checkout
- **`GET /clinic/features`** (`feature.view`): عرض ميزات العيادة مع `derived_state` و `limit_value` و `current_usage` (`200 OK`).
- **`GET /clinic/subscription`** (`subscription.view`): عرض الاشتراك الحالي `current` وسجل الفترات `history` (`200 OK`).
- **`POST /clinic/subscription/pay`** (`subscription.pay`): إنشاء رابط `Stripe checkout` مع `metadata.tenant_id` (`200 OK`).

### 15.4 Financial & Operational Reports
- **`POST /clinic/reports/run`**: تشغيل تقرير وتسجيله في `report_run` (`200 OK`).
  - **Body:** `{"report_type": "financial_summary", "date_from": "2026-12-01", "date_to": "2026-12-17", "branch_id": null, "category": null}`
  - **Allowed `report_type`:** `financial_summary`, `expense_report`, `inventory_report`, `operational_summary`.
- **`GET /clinic/reports/history`** (`report.clinic.generate`): عرض آخر 50 عملية تشغيل تقارير (`200 OK`).

## 16. Current User Context & Extended Admin APIs
- **`GET /clinic/me`**: يعيد بيانات المستخدم الحالي، `provider_id`، الدور `role`، مصفوفة الصلاحيات `permissions`، والفروع المسموحة `branches` (`200 OK`).
- **`PATCH /clinic/patients/{id}/unarchive`** (`patient.archive`): استعادة مريض مؤرشف إلى `active` (`200 OK`).
- **`PATCH /clinic/branches/{id}`** و **`PATCH /clinic/branches/{id}/deactivate`** (`branch.manage`): تعديل أو تعطيل فرع (`200 OK`).
- **`GET /clinic/permissions`** و **`POST /clinic/roles`** (`role.manage`): عرض صلاحيات العيادة وإنشاء دور مخصص (`200` / `201`).
- **`GET /clinic/settings`** و **`PATCH /clinic/settings`** (`tenant.settings.manage`): عرض وتحديث إعدادات العيادة ودوميناتها (`200 OK`).
- **`PATCH /clinic/features/{featureId}/toggle`** (`feature.manage`): تفعيل أو تعطيل ميزة للعيادة (`200 OK`).
- **`GET /clinic/audit-logs`** (`audit.view`): عرض آخر 100 سجل تدقيق للعيادة (`200 OK`).
- **Admin Default Fee (`US-ADM-39`):** يمكن للأدمن تمرير وتعديل `default_fee` ضمن `POST /clinic/procedures` و `PATCH /clinic/procedures/{id}`.
- **Validation & Lists:** جميع قوائم `GET` تعيد `{"data": [...]}` مباشرة بدون Pagination، وأخطاء `422` تعيد `{"message": "...", "errors": {"field": ["..."]}}`.
### 14.6 Voice Note Draft Transcription (US-DEN-22 Scenario 3 Updated)
- **`POST /clinic/voice-notes/transcribe`** (`clinical.voice_note.manage` + Active Dentist): تفريغ تسجيل صوتي إلى نص مسودة يراجعه الطبيب قبل الحفظ دون تخزين الملف أو النص في قاعدة البيانات (`200 OK`).
  - **Request (`multipart/form-data`):** `file` (required, `mp3, wav, m4a, ogg, webm`, max 25MB).
  - **Response (`200 OK`):** `{"data": {"text": "..."}}`
  - **Errors:** `403 Forbidden` لغير الطبيب، `422 Unprocessable Content` عند إرسال نوع ملف غير صوتي.
  # DENTALOS — Clinic Admin & Tenant API Contract

## 1. Base URLs & Multi-Tenancy
- **Local Development:** `http://{clinic_slug}.localhost:8000/api` (مثال: `http://clinic1.localhost`)
- **Production:** `https://{clinic_slug}about:sanitized`
- **Tenant Resolution:** يحدد السيرفر العيادة (`tenant_id`) تلقائياً من الـ Subdomain عبر `ResolveTenant`. أي توكن صادر من `clinic1` يُرفض بـ `401 Unauthorized` إذا أُرسل إلى `clinic2`.
- **Standard Headers (All Authenticated Requests):**
  ```http
  Accept: application/json
  Content-Type: application/json
  Authorization: Bearer {token}
