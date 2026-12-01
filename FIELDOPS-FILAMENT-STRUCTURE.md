# FieldOps — Filament 5 Panel Structure

**Version:** 1.0
**Stack:** Filament 5 · Laravel 13 · Livewire 4
**المرجع:** `FIELDOPS-SCHEMA.md` (157 جدولًا) · `FIELDOPS-FEATURES.md`

> **هذا الملف هيكل فقط — لا كود.** يحدد اللوحات، الـ Resources، صفحات كل Resource، الـ Relation Managers، الصفحات المخصصة، والـ Actions.
> **مهم:** عدد الـ Resources **76** فقط من 157 جدولًا. السبب في القسم 0.

---

## 0. ثلاثة قرارات قبل أي سطر

### 0.1 الجدول ≠ Resource

157 جدولًا في القاعدة لا تعني 157 Resource. ثلاث فئات:

| الفئة | كيف تظهر | أمثلة |
|---|---|---|
| **Resource مستقل** (76) | صفحة كاملة L/C/E/V | Customer، WorkOrder، Invoice |
| **Relation Manager** | تاب داخل Resource أب | `work_order_items`، `customer_contacts`، `role_permissions` |
| **صفحة مخصصة** (Custom Page) | شاشة مصمّمة لغرض | Dispatch Board، Trial Balance، Sync Monitor |
| **غير مُدار** (لا واجهة) | يُكتب من Service فقط | `sync_operations`، `audit_logs` (قراءة فقط)، `booking_slots` (توليد آلي) |

**قاعدة:** لو الجدول لا يُمثّل كيانًا يفكر فيه المستخدم كشيء مستقل → Relation Manager. لو الشاشة تحتاج تفاعلًا غير CRUD → Custom Page.

### 0.2 الـ Tenancy: شركة + فرع

- اللوحة الرئيسية `Admin` تستخدم **Filament Tenancy** على `Tenant`.
- `User` يطبّق `HasTenants` و`getTenants()` تقرأ `tenant_memberships` بحالة `ACTIVE` — **لا** علاقة مباشرة بين `users` و`tenants`.
- **نطاق الفرع ليس tenancy ثانيًا:** هو طبقة `TenantContext` (singleton) تحمل `tenant_id` + `allowedBranchIds` (من `membership_branches` ∩ `membership_role_assignments.scope_type = BRANCH`).
- كل Resource يمرّ على trait `ScopedToTenant` (global scope على `tenant_id`) و`ScopedToBranch` (`whereIn('branch_id', allowedBranchIds)` عندما الجدول فيه `branch_id`).
- **قاعدة أمنية:** `tenant_id` و`branch_id` لا يُقبلان من الـ request أبدًا — يُحقنان من `TenantContext`.

### 0.3 الصفحات الافتراضية

`schema` لتوليد الـ Resource في Filament 5 ينتج:

```
app/Filament/Resources/Customers/          ← مجلد مفرد باسم الجمع
├── CustomerResource.php
├── Schemas/
│   ├── CustomerForm.php
│   └── CustomerInfolist.php
├── Tables/
│   └── CustomersTable.php
└── Pages/
    ├── ListCustomers.php
    ├── CreateCustomer.php
    └── EditCustomer.php
```

الـ Relation Managers تُضاف في `RelationManagers/` داخل نفس المجلد.

**اختصارات في هذا الملف:** `L` = List، `C` = Create، `E` = Edit، `V` = View (infolist)، `RM` = Relation Manager، `PA` = Page Action (header)، `TA` = Table Action (row)، `BA` = Bulk Action، `FA` = Form Action.

---

## 1. اللوحات (Panels)

| اللوحة | Path | المستخدمون | الوحدات |
|---|---|---|---|
| **Admin** | `/admin` | كل موظفي الشركة | كل الـ Clusters ما عدا Platform |
| **Platform** | `/platform` | فريق FieldOps فقط | Tenants، Plans، Features، Addons، Subscriptions، Platform Users، Monitoring |

**ملاحظات:**

- المستخدم الواحد قد يرى لوحة أو لوحتين: `canAccessPanel()` يتحقق من `tenant_memberships` (Admin) و`platform_user_roles` (Platform).
- لوحة `Platform` **بلا tenancy** (تعمل على كل الشركات) — وكل صفحة فيها تحتاج صلاحية `platform.*`.
- `Impersonation` (PLT-10) هو الرابط الوحيد من Platform إلى Admin: يفتح جلسة كموظف شركة مع banner ثابت و`audit_logs` إجباري.

---

## 2. الهيكل العام للمجلدات

```
app/
├── Providers/Filament/
│   ├── AdminPanelProvider.php
│   └── PlatformPanelProvider.php
│
└── Filament/
    ├── Actions/                     ← Action classes مشتركة (لا تُكتب داخل Resources)
    ├── Concerns/                    ← Traits: ScopedToTenant, ScopedToBranch, HasTenantColumns
    ├── Clusters/
    │   ├── Operations/
    │   ├── Customers/
    │   ├── Catalogue/
    │   ├── Team/
    │   ├── Assets/
    │   ├── Inventory/
    │   ├── Purchasing/
    │   ├── Finance/
    │   ├── Organization/
    │   └── System/
    ├── Platform/                    ← لوحة المنصة
    │   ├── Clusters/Platform/
    │   └── Resources/
    ├── Pages/                       ← صفحات مخصصة على مستوى اللوحة
    ├── Widgets/
    └── Resources/                   ← موارد غير تابعة لـ Cluster (نادرة)
```

**قرار:** كل Cluster يولّد `app/Filament/Clusters/{Cluster}/` ونطاق `App\Filament\Clusters\{Cluster}\Resources`. الموارد العامة (Branches، Memberships) تبقى داخل `Organization` Cluster — لا استثناءات بلا سبب.

---

## 3. لوحة الإدارة — الشجيرة الكاملة

```
Admin
├── Dashboard (custom)
│
├── Operations (Cluster)
│   ├── Work Orders ────────── Visits RM · Items RM · Assignments RM · Materials RM
│   │                         · Approvals RM · Diagnostics RM · Reports RM · Attachments RM
│   ├── Bookings ──────────── Status History RM · Approvals RM · Assignments RM
│   ├── Dispatch Board (page)
│   ├── Field Schedule (page)
│   └── Booking Calendar (page)
│
├── Customers (Cluster)
│   ├── Customers ─────────── Contacts RM · Sites RM · Addresses RM · Notes RM
│   │                         · Interactions RM · Agreements RM · Portal Users RM
│   │                         · Assets RM · Invoices RM · Attachments RM
│   ├── Customer Types
│   ├── Customer Agreements ─ Attachments RM
│   └── Portal Users
│
├── Catalogue (Cluster)
│   ├── Service Categories ── Services RM
│   ├── Services ──────────── Prices RM · Checklist Templates RM · Packages RM
│   ├── Service Packages ──── Items RM
│   ├── Service Areas ─────── Branches RM
│   ├── Availability Rules
│   ├── Checklist Templates ─ Items RM (reorderable)
│   └── Tax Rates
│
├── Team (Cluster)
│   ├── Employees ─────────── Branch Assignments RM · Skills RM · Specialties RM
│   │                         · Certifications RM · Work Schedules RM
│   │                         · Shift Assignments RM · Leaves RM · Attachments RM
│   ├── Technicians
│   ├── Skills ────────────── Employees RM
│   ├── Specialties ───────── Employees RM
│   ├── Certifications
│   ├── Shift Templates
│   ├── Work Schedule Templates ─ Days RM
│   ├── Shift Assignments
│   ├── Attendance Policies ─ Assignments RM
│   ├── Attendance Records ── Events RM · Exceptions RM · Adjustments RM
│   ├── Attendance Exceptions
│   ├── Attendance Adjustments
│   ├── Holidays
│   └── Leave Requests
│
├── Assets (Cluster)
│   ├── Assets ────────────── Warranties RM · Inspections RM · Maintenance Plans RM
│   │                         · Lifecycle RM · Work Orders RM · Attachments RM
│   ├── Asset Categories
│   ├── Manufacturers
│   └── Asset Models
│
├── Inventory (Cluster)
│   ├── Warehouses ────────── Locations RM · Stock Balances RM · Transfers RM
│   ├── Products ──────────── Variants RM · Stock Balances RM · Movements RM
│   ├── Product Categories
│   ├── Units of Measure
│   ├── Stock Transfers ───── Items RM
│   ├── Stock Adjustments ─── Items RM
│   ├── Stock Counts ──────── Items RM
│   └── Stock Movements (read-only)
│
├── Purchasing (Cluster)
│   ├── Suppliers ─────────── Contacts RM · Purchase Orders RM · Invoices RM
│   │                         · Payments RM · Returns RM · Attachments RM
│   ├── Purchase Requests ─── Items RM
│   ├── Purchase Orders ───── Items RM · Receipts RM · Invoices RM
│   ├── Goods Receipts ────── Items RM
│   ├── Supplier Invoices ─── Items RM · Payments RM
│   ├── Supplier Payments ─── Allocations RM
│   └── Supplier Returns ──── Items RM
│
├── Finance (Cluster)
│   ├── Customer Invoices ─── Lines RM · Payments RM · ETA Submissions RM · Attachments RM
│   ├── Customer Payments ─── Allocations RM
│   ├── Expenses
│   ├── Expense Categories
│   ├── Exchange Rates
│   ├── Accounts
│   ├── Cost Centers
│   ├── Fiscal Years ──────── Periods RM
│   ├── Journal Entries ───── Lines RM
│   ├── ETA Submissions (read-only)
│   ├── Trial Balance (page)
│   ├── General Ledger (page)
│   └── Financial Statements (page)
│
├── Organization (Cluster)
│   ├── Branches ──────────── Members RM · Employees RM · Warehouses RM
│   │                         · Shift Templates RM · Holidays RM · Policies RM
│   ├── Memberships ───────── Branch Access RM · Role Assignments RM
│   └── Roles ─────────────── Permissions RM · Assignments RM
│
├── System (Cluster)
│   ├── Devices ───────────── Sync Cursors RM · Sync Batches RM
│   ├── Sync Conflicts
│   ├── Webhooks ──────────── Deliveries RM
│   ├── API Clients
│   ├── Notification Templates
│   ├── Notification Deliveries (read-only)
│   ├── Integration Logs (read-only)
│   ├── Audit Logs (read-only)
│   ├── Export Jobs (read-only)
│   ├── Attachments
│   └── Sync Monitor (page)
│
└── Settings (pages)
    ├── Company Profile
    ├── Localization & Currency
    ├── Booking Rules
    ├── Numbering Sequences
    ├── Integrations (ETA / WhatsApp / SMS)
    └── Import / Export Center
```

**إجمالي لوحة Admin:** 69 Resource · 14 صفحة مخصصة · 9 Widget.

**إجمالي لوحة Platform:** 7 Resource · 2 صفحة · 3 Widget.

---

## 4. الموارد بالتفصيل

> **الصفحات:** `L / C / E / V` — أي Resource بلا `C` يعني يُنشأ من Service فقط.
> **Actions:** `PA` = header، `TA` = row، `BA` = bulk.
> **ترقيم الصفوف:** يشمل الصفحات المخصصة المذكورة داخل الجداول (3 صفحات في Operations). إجمالي الصفوف 72 = 69 Resource + 3 صفحات.

### 4.1 Operations

| # | Resource | الموديل | الصفحات | Relation Managers | Actions |
|---|---|---|---|---|---|
| 1 | Work Orders | `WorkOrder` | L / C / E / V | Visits، Items، Assignments، Materials، Approvals، Diagnostics، Reports، Attachments | PA: New from Booking، Assign، Bulk Assign، Export<br>TA: Start، Hold، Complete، Cancel، Create Invoice، Print Report<br>BA: Assign، Change Status، Export |
| 2 | Bookings | `Booking` | L / C / E / V | Status History، Approvals، Assignments | PA: Create Booking، Calendar<br>TA: Approve، Reject، Confirm، Reschedule، Convert to Work Order، Cancel<br>BA: Approve، Reject |
| 3 | Dispatch Board | — | Custom Page | — | Board actions: Assign، Reassign، Start، Flag، Open WO |
| 4 | Field Schedule | — | Custom Page | — | Calendar: Reschedule، Open Visit، Call Tech |
| 5 | Booking Calendar | — | Custom Page | — | Slot actions: Block، Open Booking |

**قرارات:**

- **`Visit` ليست Resource** في V1: تُدار من `WorkOrder` RM + صفحة Field Schedule. سبب: الزيارة بلا معنى خارج أمر عمل، وتكرار الـ Resource يخلق مسارين لتعديل نفس السجل.
- **`Diagnosis` و`RepairAction`** RMs فقط — يكتبهما الفني داخل الزيارة.
- **`WorkOrderCompletion`** و`Signature` و`CustomerApproval` ليست Resources: تُنشأ من Actions مخصّصة (`CompleteWorkOrderAction`، `CaptureSignatureAction`).

### 4.2 Customers

| # | Resource | الموديل | الصفحات | Relation Managers | Actions |
|---|---|---|---|---|---|
| 6 | Customers | `Customer` | L / C / E / V | Contacts، Sites، Addresses، Notes، Interactions، Agreements، Portal Users، Assets، Invoices، Attachments | PA: New Booking، New Work Order، Invite to Portal، Statement، Export<br>TA: Block / Unblock، Merge Duplicate، Deactivate |
| 7 | Customer Types | `CustomerType` | L / C / E | — | TA: Deactivate |
| 8 | Customer Agreements | `CustomerAgreement` | L / C / E / V | Attachments | PA: Renew<br>TA: Activate، Terminate |
| 9 | Portal Users | `CustomerUser` | L / E | — | PA: Invite<br>TA: Resend Invite، Revoke، Force Logout |

> **Portal Users** Resource منفصل لأن التفويض هنا بالـ `customer_id` لا بالـ membership — ويحتاج شاشة تجميعية لكل عملاء الشركة، لا تاب داخل عميل واحد.

### 4.3 Catalogue

| # | Resource | الموديل | الصفحات | Relation Managers | Actions |
|---|---|---|---|---|---|
| 10 | Service Categories | `ServiceCategory` | L / C / E | Services | TA: Duplicate، Activate/Deactivate |
| 11 | Services | `Service` | L / C / E | Prices، Checklist Templates، Packages | PA: Duplicate<br>TA: Set Branch Price، Toggle Bookable |
| 12 | Service Packages | `ServicePackage` | L / C / E | Items | TA: Duplicate |
| 13 | Service Areas | `ServiceArea` | L / C / E | Branches | TA: Activate/Deactivate |
| 14 | Availability Rules | `ServiceAvailabilityRule` | L / C / E | — | PA: Bulk Create (week)<br>TA: Duplicate to Branch |
| 15 | Checklist Templates | `ChecklistTemplate` | L / C / E | Items (reorderable) | PA: Duplicate<br>TA: Preview |
| 16 | Tax Rates | `TaxRate` | L / C / E | — | TA: Set Default، Deactivate |

> **`ServicePrice` ليست Resource:** تُدار كـ RM `Prices` داخل الخدمة، وعرضها في شاشة واحدة أوضح لمستخدم التسعير. الاستثناء: تقرير "الأسعار المفقودة" كصفحة.

### 4.4 Team

| # | Resource | الموديل | الصفحات | Relation Managers | Actions |
|---|---|---|---|---|---|
| 17 | Employees | `Employee` | L / C / E / V | Branch Assignments، Skills، Specialties، Certifications، Work Schedules، Shift Assignments، Leaves، Attachments | PA: Make Technician، Terminate، Transfer Branch<br>TA: Activate، Suspend<br>BA: Assign Branch، Change Status |
| 18 | Technicians | `TechnicianProfile` | L / E | — | PA: Availability Board<br>TA: Set Availability، Toggle Assignments |
| 19 | Skills | `Skill` | L / C / E | Employees | TA: Merge into، Deactivate |
| 20 | Specialties | `Specialty` | L / C / E | Employees | TA: Deactivate |
| 21 | Certifications | `EmployeeCertification` | L / E | — | TA: Verify، Reject، Mark Expired<br>BA: Verify |
| 22 | Shift Templates | `ShiftTemplate` | L / C / E | — | TA: Duplicate، Preview Timeline |
| 23 | Work Schedule Templates | `WorkScheduleTemplate` | L / C / E | Days (reorderable) | TA: Duplicate، Generate Shifts |
| 24 | Shift Assignments | `ShiftAssignment` | L / E | — | PA: Generate for Period<br>TA: Confirm، Cancel، Reassign<br>BA: Confirm، Cancel |
| 25 | Attendance Policies | `AttendancePolicy` | L / C / E | Assignments | TA: Set as Tenant Default، Duplicate |
| 26 | Attendance Records | `AttendanceRecord` | L / V | Events، Exceptions، Adjustments | PA: Run Daily Recalculation، Export Timesheet<br>TA: Recalculate، Validate، Request Adjustment، Mark Absent<br>BA: Validate |
| 27 | Attendance Exceptions | `AttendanceException` | L / V | — | PA: Bulk Resolve<br>TA: Resolve، Waive، Escalate<br>BA: Assign to Me، Waive |
| 28 | Attendance Adjustments | `AttendanceAdjustment` | L / V | — | TA: Approve، Reject (reason required)، View Original |
| 29 | Holidays | `Holiday` | L / C / E | — | PA: Import Country Calendar |
| 30 | Leave Requests | `EmployeeLeave` | L / C / E | — | TA: Approve، Reject |

**قرارات:**

- **`ShiftAssignment` Resource موجود** رغم أن `Employee` فيه RM: مطلوب شاشة أسبوعية للمشرف وتوليد جماعي — والتوليد عملية على نطاق الشركة لا على موظف واحد.
- **`AttendanceRecord` بلا Create/Edit:** السجل مشتق. التعديل فقط عبر Adjustment (كما في المخطط).
- **`AttendanceEvent` ليس Resource:** أحداث خام immutable؛ تُعرض في RM للقراءة فقط.

### 4.5 Assets

| # | Resource | الموديل | الصفحات | Relation Managers | Actions |
|---|---|---|---|---|---|
| 31 | Assets | `Asset` | L / C / E / V | Warranties، Inspections، Maintenance Plans، Lifecycle، Work Orders، Attachments | PA: Print QR Label، New Work Order، Schedule Maintenance<br>TA: Transfer Ownership، Retire، Scan QR |
| 32 | Asset Categories | `AssetCategory` | L / C / E | — | TA: Deactivate |
| 33 | Manufacturers | `Manufacturer` | L / C / E | — | TA: Deactivate |
| 34 | Asset Models | `AssetModel` | L / C / E | — | TA: Duplicate |

> **`AssetMaintenancePlan` تُدار كـ RM** داخل الأصل (خطة الأصل جزء من هويته)، مع Widget "Maintenance Due" في الداشبورد.

### 4.6 Inventory

| # | Resource | الموديل | الصفحات | Relation Managers | Actions |
|---|---|---|---|---|---|
| 35 | Warehouses | `Warehouse` | L / C / E | Locations، Stock Balances، Transfers | TA: Set Default، Deactivate |
| 36 | Products | `Product` | L / C / E | Variants، Stock Balances، Movements | PA: Stock Adjustment، Import CSV<br>TA: Print Barcode، Reorder، Deactivate |
| 37 | Product Categories | `ProductCategory` | L / C / E | — | TA: Deactivate |
| 38 | Units of Measure | `UnitOfMeasure` | L / C / E | — | TA: Deactivate |
| 39 | Stock Transfers | `StockTransfer` | L / C / E / V | Items | PA: New Transfer<br>TA: Submit، Approve، Ship، Receive، Cancel<br>BA: Approve |
| 40 | Stock Adjustments | `StockAdjustment` | L / C / E / V | Items | TA: Post، Cancel<br>BA: Post |
| 41 | Stock Counts | `StockCount` | L / C / E / V | Items | PA: Start Count، Export Sheet<br>TA: Enter Counts، Post (creates adjustment) |
| 42 | Stock Movements | `StockMovement` | L | — | PA: Export<br>TA: View Source Document |

> **`StockMovement` للقراءة فقط** — لا يُنشأ يدويًا أبدًا؛ كل حركة نتيجة مستند. أي تعديل = مستند جديد.

### 4.7 Purchasing

| # | Resource | الموديل | الصفحات | Relation Managers | Actions |
|---|---|---|---|---|---|
| 43 | Suppliers | `Supplier` | L / C / E / V | Contacts، Purchase Orders، Invoices، Payments، Returns، Attachments | PA: New PO، New Payment<br>TA: Block، Statement |
| 44 | Purchase Requests | `PurchaseRequest` | L / C / E / V | Items | TA: Submit، Approve، Reject، Convert to PO |
| 45 | Purchase Orders | `PurchaseOrder` | L / C / E / V | Items، Receipts، Invoices | PA: Receive<br>TA: Send، Print PDF، Close، Cancel |
| 46 | Goods Receipts | `GoodsReceipt` | L / C / E / V | Items | TA: Post (creates stock)، Cancel |
| 47 | Supplier Invoices | `SupplierInvoice` | L / C / E / V | Items، Payments | PA: Record Payment<br>TA: Post، Run 3-Way Match، Void |
| 48 | Supplier Payments | `SupplierPayment` | L / C / E | Allocations | TA: Allocate، Post، Void، Print |
| 49 | Supplier Returns | `SupplierReturn` | L / C / E | Items | TA: Post، Cancel |

### 4.8 Finance

| # | Resource | الموديل | الصفحات | Relation Managers | Actions |
|---|---|---|---|---|---|
| 50 | Customer Invoices | `CustomerInvoice` | L / C / E / V | Lines، Payments، ETA Submissions، Attachments | PA: New Invoice، Issue<br>TA: Record Payment، Create Credit Note، Submit to ETA، Retry ETA، Print، Send (Email/WhatsApp)، Void<br>BA: Submit to ETA، Export |
| 51 | Customer Payments | `CustomerPayment` | L / C / E / V | Allocations | TA: Allocate، Post، Void، Print Receipt |
| 52 | Expenses | `Expense` | L / C / E | — | TA: Approve، Mark Paid، Attach Receipt |
| 53 | Expense Categories | `ExpenseCategory` | L / C / E | — | TA: Deactivate |
| 54 | Exchange Rates | `ExchangeRate` | L / C / E | — | PA: Fetch CBE Rates |
| 55 | Accounts | `Account` | L / C / E | — | PA: Import Chart Template<br>TA: Deactivate، View Ledger |
| 56 | Cost Centers | `CostCenter` | L / C / E | — | TA: Deactivate |
| 57 | Fiscal Years | `FiscalYear` | L / E | Periods | TA: Generate Periods، Close Year |
| 58 | Journal Entries | `JournalEntry` | L / C / E / V | Lines | TA: Post، Reverse، Print<br>BA: Post |
| 59 | ETA Submissions | `EtaSubmission` | L / V | — | TA: Resubmit، Download Payload |

**قرارات مالية مهمة:**

- **`CustomerInvoice` بلا V عند الحالة `DRAFT`?** لا — `V` موجودة دائمًا، لكن `E` مغلق عبر `canEdit()` بعد `ISSUED`. هذا هو موضع الحماية الحقيقي، لا في الـ UI.
- **`Create Credit Note`** يفتح `CustomerInvoice` جديدة بنوع `CREDIT_NOTE` و`parent_invoice_id` مُقفل — Action واحد لا Resource منفصل.
- **`EtaSubmission` read-only**؛ إعادة الإرسال = صف جديد.

### 4.9 Organization

| # | Resource | الموديل | الصفحات | Relation Managers | Actions |
|---|---|---|---|---|---|
| 60 | Branches | `Branch` | L / C / E | Members، Employees، Warehouses، Shift Templates، Holidays، Policies | TA: Set as Main، Activate/Deactivate |
| 61 | Memberships | `TenantMembership` | L / E | Branch Access، Role Assignments | PA: Invite User<br>TA: Resend Invite، Suspend، Revoke، Resign Roles |
| 62 | Roles | `Role` | L / C / E | Permissions، Assignments | PA: Duplicate Role<br>TA: Activate/Deactivate، View Matrix |

> **`User` ليس Resource في Admin:** المستخدم موجود ضمن membership. حساب بلا عضوية لا يعني شيئًا داخل شركة. حساباته تُدار من Platform عند الحاجة.

### 4.10 System

| # | Resource | الموديل | الصفحات | Relation Managers | Actions |
|---|---|---|---|---|---|
| 63 | Devices | `Device` | L / E | Sync Cursors، Sync Batches | PA: Sync Report<br>TA: Revoke، Unrevoke، Force Full Resync |
| 64 | Sync Conflicts | `SyncConflict` | L / V | — | PA: Bulk Auto-Resolve (server wins)<br>TA: Resolve (Server / Client / Manual)، Ignore |
| 65 | Webhooks | `Webhook` | L / C / E | Deliveries | TA: Send Test، Rotate Secret |
| 66 | API Clients | `ApiClient` | L / C / E | — | TA: Rotate Token، Revoke |
| 67 | Notification Templates | `NotificationTemplate` | L / C / E | — | TA: Preview، Send Test |
| 68 | Notification Deliveries | `NotificationDelivery` | L | — | TA: Retry، View Payload |
| 69 | Integration Logs | `IntegrationLog` | L / V | — | TA: Retry (where supported) |
| 70 | Audit Logs | `AuditLog` | L / V | — | PA: Export |
| 71 | Export Jobs | `ExportJob` | L | — | TA: Download، Retry، Delete File |
| 72 | Attachments | `Attachment` | L | — | PA: Upload<br>TA: Download، Delete، Set Category |

> **`AuditLog` و`IntegrationLog` بلا Create/Edit/Delete نهائيًا.** حتى زر الحذف غير موجود.

### 4.11 Settings (Custom Pages)

| الصفحة | الغرض | المحتوى |
|---|---|---|
| Company Profile | بيانات الشركة القانونية + اللوجو | name، legal_name، tax number، logo (media)، country |
| Localization & Currency | إعدادات العرض | timezone (FK)، locale، currency، date format، multi-currency، fiscal start |
| Booking Rules | سياسة الحجز | booking_mode، مواعيد، lead time، slot duration، إلغاء |
| Numbering Sequences | `document_sequences` | جدول قابل للتعديل لكل نوع مستند + معاينة الرقم التالي |
| Integrations | مفاتيح وربط | ETA (client id/secret، بيئة)، WhatsApp (token، phone id)، SMS (provider) |
| Import / Export Center | `export_jobs` + استيراد | رفع CSV، معاينة، أخطاء، تنزيل نتائج |

> **`tenant_settings` ليست Resource:** صف واحد، وتقسيمه إلى 3 صفحات مسمّاة أسهل على المستخدم من فورم من 12 حقلًا. الحفظ عبر `SaveTenantSettingsAction` واحد.

---

## 5. لوحة Platform

```
Platform
├── Dashboard (custom)
├── Tenants ───────────── Subscriptions RM · Addons RM · Usage RM
├── Plans ─────────────── Prices RM · Features RM
├── Features
├── Addons ────────────── Prices RM
├── Subscriptions
├── Platform Users ────── Roles RM
├── Platform Roles ────── Permissions RM
├── Monitoring (page)
└── Revenue (page)
```

| # | Resource | الموديل | الصفحات | Relation Managers | Actions |
|---|---|---|---|---|---|
| P1 | Tenants | `Tenant` | L / C / E / V | Subscriptions، Addons، Memberships (read)، Usage | PA: Impersonate، Change Plan<br>TA: Activate، Suspend، Extend Trial، Archive، Resend Welcome |
| P2 | Plans | `Plan` | L / C / E | Prices، Features | TA: Duplicate، Publish/Unpublish |
| P3 | Features | `Feature` | L / C / E | — | TA: Deactivate |
| P4 | Addons | `Addon` | L / C / E | Prices | TA: Deactivate |
| P5 | Subscriptions | `TenantSubscription` | L / E / V | Addons | TA: Renew، Cancel، Change Plan، Extend Trial |
| P6 | Platform Users | `User` | L / C / E | Roles | TA: Disable، Reset 2FA |
| P7 | Platform Roles | `PlatformRole` | L / C / E | Permissions | TA: Duplicate |

**Pages:**

| الصفحة | الغرض |
|---|---|
| Monitoring | Queue health، فشل المزامنة، فشل ETA، فشل الإشعارات |
| Revenue | MRR، تجديدات قادمة، اشتراكات معلّقة |

**قيد أمني:** لا يوجد في لوحة Platform أي وصول لبيانات التشغيل (أوامر عمل، عملاء) — فقط عدّادات ومقاييس. الاستثناء الوحيد: Impersonation، وهو مسجَّل بـ audit.

---

## 6. الصفحات المخصصة (Custom Pages) — التفاصيل

| # | الصفحة | اللوحة | لماذا ليست Resource | أهم Actions |
|---|---|---|---|---|
| 1 | Dashboard | Admin | Widgets متعددة حسب الدور | فلترة بالفترة/الفرع |
| 2 | Dispatch Board | Admin | Kanban أفقي بأعمدة الحالة | Assign، Reassign، Start، Priority، Open، Bulk Assign |
| 3 | Field Schedule | Admin | تقويم أسبوعي للفنيين | Reschedule، Reassign، Open Visit |
| 4 | Booking Calendar | Admin | تقويم فترات | Block Slot، Open Booking، Approve |
| 5 | Trial Balance | Admin | تجميع محاسبي بفترة | Print، Export، Drill-down للحساب |
| 6 | General Ledger | Admin | كشف حساب | فلترة الحساب/الفترة، Export |
| 7 | Financial Statements | Admin | P&L / ميزانية / تدفقات | اختيار الفترة، مقارنة، Export |
| 8 | Sync Monitor | Admin | صحة المزامنة عبر الأجهزة | Retry Batch، View Conflicts، Revoke Device |
| 9 | Company Profile | Admin | صفحة إعدادات | Save |
| 10 | Localization & Currency | Admin | إعدادات | Save |
| 11 | Booking Rules | Admin | إعدادات | Save |
| 12 | Numbering Sequences | Admin | جدول تحرير مباشر | Save، Reset Preview |
| 13 | Integrations | Admin | مفاتيح سرية | Save & Test، Disconnect |
| 14 | Import / Export Center | Admin | عمليات طويلة | Upload، Run، Download |
| 15 | Monitoring | Platform | مراقبة | View Queue، Retry |
| 16 | Revenue | Platform | تقارير مالية للمنصة | Filter، Export |

**قاعدة:** أي صفحة تحتاج Hash/Query params معقّدة أو تفاعلًا خارج CRUD (drag & drop، تقويم، تجميع) تُبنى كصفحة مخصصة — لا تُحشر داخل Resource.

---

## 7. Widgets

| # | Widget | النوع | اللوحة | يعرض |
|---|---|---|---|---|
| W1 | OperationsOverview | StatsOverview | Admin | مهام اليوم، غير مسندة، متأخرة، مفتوحة |
| W2 | SlaAtRisk | Table | Admin | أوامر تقترب من الـ SLA |
| W3 | RevenueChart | Chart | Admin | الإيراد والتحصيل شهريًا |
| W4 | TechnicianLoad | Chart | Admin | حمل كل فني |
| W5 | AttendanceToday | StatsOverview | Admin | حاضر/متأخر/غائب/معلق |
| W6 | PartsLowStock | Table | Admin | تحت حد الطلب |
| W7 | MaintenanceDue | Table | Admin | خطط صيانة مستحقة |
| W8 | EtaFailures | StatsOverview | Admin | فواتير مرفوضة/فاشلة |
| W9 | MyDay | Table | Admin | مهام المستخدم الحالي (للفنيين على الويب) |
| W10 | PlatformHealth | StatsOverview | Platform | tenants، queue، errors |
| W11 | MrrChart | Chart | Platform | MRR وتجديدات |
| W12 | TenantUsage | Table | Platform | استهلاك الحدود |

كل Widget يحترم `TenantContext` (الشركة/الفروع) — لا Widget بدون فلترة.

---

## 8. Actions المشتركة (Action Classes)

> **قاعدة معمارية:** لا يُكتب منطق العمل داخل `Resource` أو `Page`. كل Action class تستدعي Service:

```
app/Filament/Actions/
├── Operations/
│   ├── AssignTechnicianAction.php
│   ├── StartWorkOrderAction.php
│   ├── CompleteWorkOrderAction.php
│   ├── ConvertBookingToWorkOrderAction.php
│   ├── CaptureSignatureAction.php
│   └── GenerateServiceReportAction.php
├── Attendance/
│   ├── RecalculateAttendanceAction.php
│   ├── ValidateAttendanceAction.php
│   ├── RequestAttendanceAdjustmentAction.php
│   ├── ApproveAttendanceAdjustmentAction.php
│   └── GenerateShiftAssignmentsAction.php
├── Inventory/
│   ├── PostStockAdjustmentAction.php
│   ├── PostStockTransferAction.php
│   ├── ReceiveStockTransferAction.php
│   └── PostStockCountAction.php
├── Purchasing/
│   ├── ApprovePurchaseRequestAction.php
│   ├── ConvertRequestToPoAction.php
│   ├── PostGoodsReceiptAction.php
│   └── RunThreeWayMatchAction.php
├── Finance/
│   ├── IssueInvoiceAction.php
│   ├── SubmitInvoiceToEtaAction.php
│   ├── RecordCustomerPaymentAction.php
│   ├── AllocatePaymentAction.php
│   ├── CreateCreditNoteAction.php
│   ├── VoidInvoiceAction.php
│   └── PostJournalEntryAction.php
├── Organization/
│   ├── InviteMembershipAction.php
│   ├── AssignRoleAction.php
│   └── SaveTenantSettingsAction.php
└── System/
    ├── RevokeDeviceAction.php
    ├── ResolveSyncConflictAction.php
    └── RetryIntegrationAction.php
```

**كل Action من هذه القائمة:**

1. تتحقق من الصلاحية (`permission` + branch scope) قبل التنفيذ.
2. تنفّذ داخل `DB::transaction`.
3. تكتب `audit_logs`.
4. تُطلق Event عند الحاجة (`WorkOrderCompleted`، `InvoiceIssued`).
5. تُرجع نتيجة موحّدة (`ActionResult`) لتوليد Notification موحّد في الـ UI.

---

## 9. ما لن يصبح Resource (ولماذا)

| الجدول | القرار | السبب |
|---|---|---|
| `sync_operations`, `sync_batches`, `sync_server_events`, `sync_conflicts` | قراءة فقط / صفحة | بيانات تقنية عالية الحجم |
| `attendance_events` | RM قراءة فقط | immutable |
| `booking_slots` | لا واجهة | تُولَّد آليًا |
| `stock_balances` | RM | مشتق من الحركات |
| `journal_entry_lines` | RM | القيد وحدة واحدة |
| `customer_invoice_lines` | RM | الفاتورة وحدة واحدة |
| `work_order_items` | RM | |
| `role_permissions`, `membership_role_assignments`, `membership_branches` | RM | جداول ربط |
| `service_prices` | RM | |
| `signatures`, `work_order_completions` | Action فقط | تُنشأ من عملية لا من شاشة |
| `eta_submissions` | قراءة فقط | سجل محاولات |
| `tenant_usage_metrics` | Widget | قياس لا إدخال |
| `exchange_rates` | Resource (بسيط) | مستخدم المالية يحتاج إدخالًا يدويًا |
| `audit_logs` | قراءة فقط | لا تعديل ولا حذف |
| `media` | لا واجهة | يُدار عبر `attachments` |

---

## 10. أوامر التوليد (أمثلة على النمط فقط)

```bash
# Cluster
php artisan make:filament-cluster Operations

# Resource داخل Cluster + Schemas/Tables + صفحات
php artisan make:filament-resource WorkOrder --cluster=Operations --generate

# Relation Manager (داخل Resource)
php artisan make:filament-relation-manager \
    Operations/WorkOrders/WorkOrderResource items description

# صفحة مخصصة داخل Cluster
php artisan make:filament-page DispatchBoard --cluster=Operations

# Widget
php artisan make:filament-widget OperationsOverview --stats-overview
```

**ملاحظات:**

- `--generate` يقرأ أعمدة القاعدة ويولّد `Schemas/` و`Tables/` — استخدمه كنقطة بداية ثم احذف الحقول التي لا يجب أن تُدخل (مثل `total`، `status`).
- بعد كل Resource: أضف الـ policy، وعطّل الـ Actions غير المسموحة في `can*()` لا في الـ `visible()` فقط.

---

## 11. ترتيب التنفيذ المقترح

| المرحلة | الموارد | الصفحات | لماذا الآن |
|---|---|---|---|
| **S1** | Branches، Memberships، Roles، Employees، Technicians، Skills، Specialties | Company Profile، Localization | الأساس الذي تعتمد عليه كل الصفحات |
| **S2** | Customers، Customer Types، Agreements، Portal Users، Services، Packages، Areas، Availability، Checklist Templates، Tax Rates | — | يفتح الشريحة التجارية الأولى |
| **S3** | Bookings، Work Orders + RMs، Sync Conflicts، Devices | Dispatch Board، Field Schedule، Booking Calendar، Sync Monitor | قلب المنتج |
| **S4** | Attendance Policies، Records، Exceptions، Adjustments، Shift Templates، Schedules، Assignments، Holidays، Leaves | — | دورة الموظف |
| **S5** | Assets، Asset Models، Manufacturers، Warehouses، Products، Transfers، Adjustments، Counts، Movements | — | التشغيل بعد أول عميل |
| **S6** | Suppliers، Purchase Requests/Orders/Receipts/Invoices/Payments/Returns | — | الشراء |
| **S7** | Customer Invoices، Payments، Expenses، Exchange Rates، Accounts، Cost Centers، Fiscal Years، Journal Entries، ETA | Trial Balance، GL، Statements | المال |
| **S8** | System كله + Settings + Widgets + Platform | Integration، Import/Export، Monitoring، Revenue | التشغيل والنمو |

---

## 12. ملاحظات نهائية

1. **الصلاحيات قبل الواجهة:** كل Resource يحتاج `permission` في `permissions` catalogue (مثل `work_orders.view`, `work_orders.assign`) — وإلا ستعود لاحقًا لتضيفها بعد بناء 60 شاشة.
2. **Branch scope في كل جدول فيه `branch_id`** عبر trait واحد — لا `modifyQueryUsing` مكرر 60 مرة.
3. **الـ Infolist للقراءة:** كل Resource له `Schemas/{Model}Infolist.php`، وتُستخدم في `V` وفي `ViewAction` بالجداول.
4. **لا تُبنى شاشة "تعديل" لسجل مرحّل.** أخفِ الـ Edit وليس الزر — عبر `canEdit()` في الصفحة.
5. **عدد الشاشات الحقيقي:** 76 Resource + 16 صفحة + 12 Widget ≈ 104 شاشة. أي محاولة لتغطية كل جدول بشاشة مستقلة ستعطي 157 شاشة، وثلثها لن يُستخدم.
