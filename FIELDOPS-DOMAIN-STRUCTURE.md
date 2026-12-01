# FieldOps — Models & Services Structure

**Version:** 1.0
**Stack:** Laravel 13 · PHP 8.3+
**المرجع:** `FIELDOPS-SCHEMA.md` (157 جدولًا) · `FIELDOPS-FILAMENT-STRUCTURE.md` (76 Resource)
**النطاق:** 157 Model · 91 Service · 4 Facade · 7 Service Provider — **هيكل فقط، لا كود كامل.**

---

## 0. القواعد المعمارية

### 0.1 الطبقات

```
HTTP / Filament / API
        ↓
   Action (اختياري، للعمليات المعقّدة من واجهة واحدة)
        ↓
   Service  ← منطق الأعمال + Transaction + Audit + Events
        ↓
   Model    ← العلاقات + Casts + Scopes (بلا منطق أعمال)
        ↓
   MySQL
```

| الطبقة | مسموح لها | ممنوع عليها |
|---|---|---|
| **Model** | relationships، casts، scopes، accessors بسيطة، `booted()` hooks | استدعاء Services، HTTP، إرسال إشعارات، منطق تسعير |
| **Service** | transaction، تحقق من القواعد، استدعاء Models، إطلاق Events، كتابة Audit | معرفة بـ Filament أو Request أو Blade |
| **Action (Filament)** | تحقق صلاحية + استدعاء Service + Notification UI | أي منطق أعمال مباشر |
| **Policy** | `can*()` فقط | استعلامات ثقيلة (تُخزَّن النتيجة) |

### 0.2 لا Repositories

Laravel + Eloquent = طبقة وصول بيانات كافية. إضافة Repository فوق 157 نموذجًا تعني 157 واجهة + 157 تنفيذ بلا قيمة. الاستثناء الوحيد: `SyncOperationHandler` (استراتيجيات معالجة) — نمط Strategy لا Repository.

### 0.3 عقد كل Service

- **مدخلات:** DTO أو معاملات scalar مطبوعة — لا `array $data` بلا شكل.
- **مخرجات:** Model أو DTO أو `void` — لا `array`.
- **أخطاء:** `DomainException` من `app/Exceptions/Domain/`، لا `abort()` ولا `ValidationException` خارج طبقة HTTP.
- **تأثير جانبي:** Transaction واحدة + Events بعد commit (`DB::afterCommit`).
- **Audit:** كل Service يعدّل بيانات حساسة يستدعي `Audit::record()` بنفس الـ transaction.

### 0.4 أسماء

| العنصر | النمط | مثال |
|---|---|---|
| Model | مفرد StudlyCase | `WorkOrder` |
| Service | `{Domain}Service` أو `{Entity}Service` | `WorkOrderService` |
| Action | `{Verb}{Entity}Action` | `CompleteWorkOrderAction` |
| DTO | `{Entity}Data` | `WorkOrderData` |
| Enum | مفرد | `WorkOrderStatus` |
| Event | `{Entity}{PastTense}` | `WorkOrderCompleted` |

---

## 1. شجيرة `app/`

```
app/
├── Enums/                          ← 39 enum
├── Exceptions/
│   ├── Domain/                     ← أخطاء أعمال
│   └── Integration/                ← أخطاء مزوّدين خارجيين
├── Models/
│   ├── Concerns/                   ← 6 traits
│   ├── Reference/                  ← 4
│   ├── Platform/                   ← 14
│   ├── Identity/                   ← 3
│   ├── Organization/               ← 2
│   ├── Access/                     ← 4
│   ├── Staff/                      ← 8
│   ├── Scheduling/                 ← 7
│   ├── Attendance/                 ← 6
│   ├── Sync/                       ← 6
│   ├── CRM/                        ← 9
│   ├── Catalog/                    ← 11
│   ├── Booking/                    ← 5
│   ├── WorkOrder/                  ← 13
│   ├── Asset/                      ← 8
│   ├── Inventory/                  ← 16
│   ├── Purchasing/                 ← 14
│   ├── Finance/                    ← 8
│   ├── Accounting/                 ← 6
│   ├── Communication/              ← 7
│   └── System/                     ← 6
├── Data/                           ← 24 DTO
├── Policies/                       ← 52 policy (الموديلات التي تحتاج تفويضًا)
├── Services/
│   ├── Support/                    ← 6 (Tenant, Money, Clock, ...)
│   ├── Platform/ … System/         ← 18 مجلد مجال
├── Actions/                        ← 33 Action (منفصلة عن Filament UI)
├── Events/                         ← 25 event
├── Listeners/                      ← 18 listener
├── Jobs/                           ← 14 job
├── Contracts/                      ← 6 interface للتكاملات
├── Integrations/                   ← 6 عميل خارجي
├── Support/Facades/                ← 4 facade
└── Providers/                      ← 7 provider
```

---

## 2. Traits و Enums

### 2.1 `app/Models/Concerns/`

| Trait | المسؤولية | ملاحظة تنفيذية |
|---|---|---|
| `BelongsToTenant` | Global scope على `tenant_id` + تعبئة تلقائية عند `creating` | يقرأ من `TenantManager` لا من `auth()` |
| `HasPublicId` | توليد ULID + `getRouteKeyName() = public_id` | `resolveRouteBinding` يقيّد بـ tenant |
| `BranchScoped` | `scopeVisibleToBranches()` | يستخدم `TenantManager::branchIds()` |
| `Auditable` | يرسل `ModelCreated/Updated/Deleted` لـ `AuditService` | لا يسجّل الحقول الحساسة (`password`) |
| `HasStateMachine` | `canTransitionTo()` + `transitionTo()` | يعتمد على enum + `config/state-machines.php` |
| `HasSequenceNumber` | توليد `*_number` من `DocumentSequence` | لا يستخدمه إلا المستندات المرقّمة |

> **تحذير:** الجمع بين `SoftDeletes` و`UNIQUE` على كود يستلزم `code_active` المولّد (مخطط §0.7). لا تحاول حلّها في الـ Model.

### 2.2 `app/Enums/` (39)

`TenantStatus` · `MembershipStatus` · `ScopeType` · `EmploymentType` · `EmployeeStatus` · `AvailabilityStatus` · `ProficiencyLevel` · `ShiftStatus` · `AttendanceStatus` · `AttendanceEventType` · `AttendanceSource` · `ValidationStatus` · `ExceptionSeverity` · `ExceptionStatus` · `AdjustmentStatus` · `DeviceStatus` · `SyncStatus` · `ConflictStatus` · `CustomerKind` · `ServiceType` · `BookingStatus` · `BookingMode` · `WorkOrderStatus` · `WorkOrderType` · `Priority` · `VisitStatus` · `AssetStatus` · `OwnershipType` · `InspectionResult` · `MovementType` · `PurchaseStatus` · `DocumentType` · `InvoiceStatus` · `PaymentStatus` · `EtaStatus` · `AccountType` · `JournalStatus` · `NotificationChannel` · `DeliveryStatus`

> كل enum يحمل: `label()` عربي، `color()` لـ Filament، و`allowedTransitions()` حيث ينطبق. لا `value` منطقي خارج القاعدة.

---

## 3. الموديلات (157)

**اختصارات:** `BT` = BelongsToTenant · `PI` = HasPublicId · `BS` = BranchScoped · `AU` = Auditable · `SD` = SoftDeletes · `SM` = HasStateMachine · `SQ` = HasSequenceNumber

### 3.1 Reference (4)

| Model | Table | Traits | Casts | العلاقات |
|---|---|---|---|---|
| Country | countries | — | isActive:bool | branches(), customers() |
| Currency | currencies | — | decimalPlaces:int | tenantSettings(), invoices() |
| Timezone | timezones | timestamps=false | — | — |
| GlobalSkill | global_skills | — | requiresCertification:bool | skills() |

### 3.2 Platform (14)

| Model | Table | Traits | Casts | العلاقات |
|---|---|---|---|---|
| Tenant | tenants | PI, SD, SM | status:TenantStatus | settings(), memberships(), branches(), subscriptions(), usageMetrics() |
| TenantSetting | tenant_settings | BT | bookingMode:BookingMode, settings:array | tenant(), currency(), timezone |
| Plan | plans | PI, SD | trialDays:int | prices(), features(), subscriptions() |
| PlanPrice | plan_prices | — | amount:decimal:4 | plan(), currency(), country() |
| Feature | features | — | valueType:FeatureValueType | planFeatures(), addons() |
| PlanFeature | plan_features | — | limitValue:decimal:4 | plan(), feature() |
| Addon | addons | SD | — | prices(), feature(), subscriptions() |
| AddonPrice | addon_prices | — | amount:decimal:4 | addon(), currency(), country() |
| TenantSubscription | tenant_subscriptions | BT, AU, SM | status, billingPeriod, contractedUnitAmount:decimal:4 | tenant(), plan(), addons() |
| TenantSubscriptionAddon | tenant_subscription_addons | BT | contractedUnitAmount:decimal:4 | subscription(), addon() |
| PlatformRole | platform_roles | — | — | permissions(), users() |
| PlatformPermission | platform_permissions | — | — | roles() |
| PlatformRolePermission | platform_role_permissions | — | — | role(), permission() |
| PlatformUserRole | platform_user_roles | — | — | user(), role() |

### 3.3 Identity (3)

| Model | Table | Traits | Casts | العلاقات |
|---|---|---|---|---|
| User | users | PI, SD, HasTenants | status:UserStatus, password:hashed | memberships(), customerAccounts(), platformRoles(), devices() |
| TenantMembership | tenant_memberships | BT, SD, AU | status:MembershipStatus | tenant(), user(), branches(), roleAssignments(), employee() |
| MembershipBranch | membership_branches | BT | isDefault:bool | membership(), branch() |

> `User::getTenants()` تُرجع `Tenant` من خلال `memberships` بحالة `ACTIVE` — وهي نقطة ربط Filament tenancy.

### 3.4 Organization (2)

| Model | Table | Traits | Casts | العلاقات |
|---|---|---|---|---|
| Branch | branches | BT, PI, SD, AU | isMain:bool, latitude:decimal:7 | tenant(), country(), members(), employees(), warehouses(), holidays() |
| DocumentSequence | document_sequences | BT | nextNumber:int | tenant() |

> `DocumentSequence::next()` غير موجود على الموديل — التخصيص في `DocumentNumberService` بـ `lockForUpdate()`.

### 3.5 Access (4)

| Model | Table | Traits | Casts | العلاقات |
|---|---|---|---|---|
| Permission | permissions | — | — | roles() |
| Role | roles | BT, PI, SD, AU | isSystem:bool, isActive:bool | tenant(), permissions(), assignments() |
| RolePermission | role_permissions | BT | — | role(), permission() |
| MembershipRoleAssignment | membership_role_assignments | BT, AU | scopeType:ScopeType | membership(), role(), branch(), assignedBy() |

### 3.6 Staff (8)

| Model | Table | Traits | Casts | العلاقات |
|---|---|---|---|---|
| Employee | employees | BT, PI, SD, AU | status:EmployeeStatus, employmentType, hireDate:date | membership(), manager(), branches(), technicianProfile(), skills(), specialties(), certifications(), workSchedules(), shiftAssignments(), leaves() |
| EmployeeBranchAssignment | employee_branch_assignments | BT | effectiveFrom:date | employee(), branch(), assignedBy() |
| TechnicianProfile | technician_profiles | BT, SD | availability:AvailabilityStatus, canReceiveAssignments:bool | employee(), workOrderAssignments(), visits() |
| Skill | skills | BT, PI, SD | requiresCertification:bool | globalSkill(), employees(), services() |
| Specialty | specialties | BT, PI, SD | — | employees(), services() |
| EmployeeSkill | employee_skills | BT | proficiency:ProficiencyLevel, validUntil:date | employee(), skill(), verifiedBy() |
| EmployeeSpecialty | employee_specialties | BT | proficiency:ProficiencyLevel | employee(), specialty() |
| EmployeeCertification | employee_certifications | BT, AU | verificationStatus, issuedAt:date, expiresAt:date | employee(), attachments() |

### 3.7 Scheduling (7)

| Model | Table | Traits | Casts | العلاقات |
|---|---|---|---|---|
| ShiftTemplate | shift_templates | BT, PI, SD | crossesMidnight:bool, startTime | branch(), scheduleDays(), assignments() |
| WorkScheduleTemplate | work_schedule_templates | BT, PI, SD | — | days(), employeeSchedules() |
| WorkScheduleTemplateDay | work_schedule_template_days | BT | dayOfWeek:int | template(), shiftTemplate() |
| EmployeeWorkSchedule | employee_work_schedules | BT, AU | effectiveFrom:date | employee(), template(), branch() |
| ShiftAssignment | shift_assignments | BT, PI, AU, SM | status:ShiftStatus, scheduledStartAt:datetime | employee(), branch(), template(), attendanceRecord() |
| Holiday | holidays | BT | holidayDate:date, isPaid:bool | branch() |
| EmployeeLeave | employee_leaves | BT, PI, AU, SM | status:LeaveStatus | employee(), approvedBy() |

### 3.8 Attendance (6)

| Model | Table | Traits | Casts | العلاقات |
|---|---|---|---|---|
| AttendancePolicy | attendance_policies | BT, PI, SD | allowOfflineAttendance:bool, requireLocation:bool | assignments(), records() |
| AttendancePolicyAssignment | attendance_policy_assignments | BT | effectiveFrom:date | policy(), branch(), employee() |
| AttendanceRecord | attendance_records | BT, PI, AU, SM | status:AttendanceStatus, validationStatus, policySnapshot:array | employee(), shift(), events(), exceptions(), adjustments(), policy() |
| AttendanceEvent | attendance_events | BT, PI | eventType:AttendanceEventType, source, validationStatus, metadata:array | employee(), shift(), device(), syncOperation() |
| AttendanceException | attendance_exceptions | BT, PI, AU, SM | severity, status | employee(), record(), event(), shift(), resolvedBy() |
| AttendanceAdjustment | attendance_adjustments | BT, PI, AU, SM | status | record(), targetEvent(), requestedBy(), reviewedBy(), resultingEvent() |

### 3.9 Sync (6)

| Model | Table | Traits | Casts | العلاقات |
|---|---|---|---|---|
| Device | devices | BT, PI | status:DeviceStatus | user(), batches(), cursors(), operations(), conflicts() |
| SyncBatch | sync_batches | BT, PI | status:SyncStatus | device(), operations() |
| SyncOperation | sync_operations | BT, PI | payload:array, resultPayload:array, status:SyncStatus | batch(), device(), conflicts() |
| SyncConflict | sync_conflicts | BT | status:ConflictStatus, serverSnapshot:array | operation(), resolver() |
| SyncServerEvent | sync_server_events | BT | payload:array | — |
| DeviceSyncCursor | device_sync_cursors | BT | lastServerSequence:int | device() |

### 3.10 CRM (9)

| Model | Table | Traits | Casts | العلاقات |
|---|---|---|---|---|
| CustomerType | customer_types | BT, SD | — | customers() |
| Customer | customers | BT, PI, SD, AU | kind:CustomerKind, creditLimit:decimal:4 | type(), contacts(), sites(), addresses(), notes(), interactions(), agreements(), portalUsers(), assets(), workOrders(), invoices(), payments(), balance() |
| CustomerContact | customer_contacts | BT, SD | isPrimary:bool | customer() |
| CustomerSite | customer_sites | BT, PI, SD | latitude:decimal:7 | customer(), branch(), assets(), bookings(), workOrders() |
| CustomerAddress | customer_addresses | BT | addressType | customer() |
| CustomerNote | customer_notes | BT, SD, AU | isPinned:bool | customer(), author() |
| CustomerInteraction | customer_interactions | BT | occurredAt:datetime | customer(), author() |
| CustomerAgreement | customer_agreements | BT, PI, SD, AU, SM | status, slaResponseHours:int | customer(), branch(), workOrders(), invoices() |
| CustomerUser | customer_users | BT, PI, SD | status | customer(), user() |

### 3.11 Catalog (11)

| Model | Table | Traits | Casts | العلاقات |
|---|---|---|---|---|
| TaxRate | tax_rates | BT, SD | ratePercent:decimal:6, isInclusive:bool | services(), products(), invoiceLines() |
| ServiceCategory | service_categories | BT, PI, SD | — | parent(), children(), services() |
| Service | services | BT, PI, SD, AU | serviceType:ServiceType, basePrice:decimal:4 | category(), prices(), taxRate(), packages(), checklistTemplates(), bookings(), workOrders() |
| ServicePrice | service_prices | BT | price:decimal:4 | service(), branch(), area(), customer() |
| ServicePackage | service_packages | BT, PI, SD | packagePrice:decimal:4 | items(), bookings() |
| ServicePackageItem | service_package_items | BT | quantity:decimal:6 | package(), service() |
| ServiceArea | service_areas | BT, PI, SD | polygon:array | branches(), prices() |
| ServiceAreaBranch | service_area_branches | BT | — | area(), branch() |
| ServiceAvailabilityRule | service_availability_rules | BT | dayOfWeek:int, capacityPerSlot:int | branch(), service() |
| ChecklistTemplate | checklist_templates | BT, PI, SD | — | items(), service(), visitResults() |
| ChecklistTemplateItem | checklist_template_items | BT | inputType, options:array | template(), results() |

### 3.12 Booking (5)

| Model | Table | Traits | Casts | العلاقات |
|---|---|---|---|---|
| BookingSlot | booking_slots | BT | capacity:int, bookedCount:int | branch(), service(), bookings() |
| Booking | bookings | BT, PI, AU, SM, SQ | status:BookingStatus, priority, requestedStartAt:datetime | customer(), site(), contact(), branch(), service(), slot(), statusHistory(), approvals(), assignments(), workOrder() |
| BookingStatusHistory | booking_status_history | BT | fromStatus, toStatus | booking(), changedBy() |
| BookingApproval | booking_approvals | BT | decision, decidedAt:datetime | booking(), decidedBy() |
| BookingAssignment | booking_assignments | BT | status | booking(), employee() |

### 3.13 WorkOrder (13)

| Model | Table | Traits | Casts | العلاقات |
|---|---|---|---|---|
| WorkOrder | work_orders | BT, PI, AU, SM, SQ | status:WorkOrderStatus, priority, workType, slaDueAt:datetime, estimatedTotal:decimal:4 | customer(), site(), asset(), branch(), service(), booking(), agreement(), items(), assignments(), visits(), materials(), invoices(), approvals(), diagnoses(), reports(), completion() |
| WorkOrderItem | work_order_items | BT | quantity:decimal:6, unitPrice:decimal:4, taxPercent:decimal:6 | workOrder(), service(), product(), taxRate() |
| WorkOrderStatusHistory | work_order_status_history | BT | fromStatus, toStatus | workOrder(), changedBy() |
| WorkOrderAssignment | work_order_assignments | BT | status, assignmentRole | workOrder(), employee() |
| Visit | visits | BT, PI, SM | status:VisitStatus, checkedInAt:datetime, latitude:decimal:7 | workOrder(), employee(), branch(), checklistResults(), workLogs(), materials(), inspections() |
| VisitChecklistResult | visit_checklist_results | BT | valueBool:bool, valueNumber:decimal:6 | visit(), item(), attachment() |
| WorkLog | work_logs | BT | startedAt:datetime, durationMinutes:int | workOrder(), visit(), employee() |
| Diagnosis | diagnoses | BT | severity | workOrder(), visit(), asset(), actions() |
| RepairAction | repair_actions | BT | actionType, result | workOrder(), diagnosis(), employee() |
| Signature | signatures | BT, PI | signedAt:datetime | attachment(), signable() |
| CustomerApproval | customer_approvals | BT, PI, SM | status, amount:decimal:4 | workOrder(), signature() |
| ServiceReport | service_reports | BT, PI | status, snapshot:array | workOrder(), pdf() |
| WorkOrderCompletion | work_order_completions | BT | firstTimeFix:bool, customerRating:int | workOrder(), employee() |

### 3.14 Asset (8)

| Model | Table | Traits | Casts | العلاقات |
|---|---|---|---|---|
| AssetCategory | asset_categories | BT, PI, SD | — | parent(), children(), assets() |
| Manufacturer | manufacturers | BT, PI, SD | — | models(), assets() |
| AssetModel | asset_models | BT, PI, SD | specs:array, warrantyMonths:int | manufacturer(), category(), assets() |
| Asset | assets | BT, PI, SD, AU, SM | status:AssetStatus, ownership, warrantyEndsAt:date | customer(), site(), model(), category(), warranties(), inspections(), maintenancePlans(), lifecycleEvents(), workOrders(), attachments() |
| AssetWarranty | asset_warranties | BT | startsAt:date, endsAt:date | asset() |
| AssetInspection | asset_inspections | BT, PI | inspectedAt:datetime, result | asset(), workOrder(), visit(), employee() |
| AssetMaintenancePlan | asset_maintenance_plans | BT, PI, SD | intervalType, intervalValue:int, nextDueAt:date | asset(), service() |
| AssetLifecycleEvent | asset_lifecycle_events | BT | eventType, occurredAt:datetime | asset(), fromCustomer(), toCustomer(), fromSite(), toSite() |

### 3.15 Inventory (16)

| Model | Table | Traits | Casts | العلاقات |
|---|---|---|---|---|
| Warehouse | warehouses | BT, PI, SD | warehouseType, isDefault:bool | branch(), locations(), balances(), transfers() |
| WarehouseLocation | warehouse_locations | BT | — | warehouse(), balances() |
| ProductCategory | product_categories | BT, PI, SD | — | parent(), children(), products() |
| UnitOfMeasure | units_of_measure | BT, SD | allowsDecimals:bool | products() |
| Product | products | BT, PI, SD, AU | costPrice:decimal:4, sellingPrice:decimal:4, isSerialized:bool | category(), uom(), taxRate(), manufacturer(), variants(), balances(), movements() |
| ProductVariant | product_variants | BT, SD | attributes:array | product(), balances() |
| StockBalance | stock_balances | BT | quantity:decimal:6, reservedQuantity:decimal:6 | warehouse(), location(), product(), variant() |
| StockMovement | stock_movements | BT, PI | movementType:MovementType, quantity:decimal:6, occurredAt:datetime | warehouse(), location(), product(), workOrder(), adjustment(), transfer() |
| StockTransfer | stock_transfers | BT, PI, AU, SM, SQ | status, approvedAt:datetime | fromWarehouse(), toWarehouse(), items(), requester(), approver() |
| StockTransferItem | stock_transfer_items | BT | quantityRequested:decimal:6 | transfer(), product(), variant() |
| StockReservation | stock_reservations | BT, SM | quantity:decimal:6, expiresAt:datetime | workOrder(), warehouse(), product(), variant() |
| StockAdjustment | stock_adjustments | BT, PI, AU, SM, SQ | status, reasonCode | warehouse(), items(), postedBy() |
| StockAdjustmentItem | stock_adjustment_items | BT | quantityDelta:decimal:6 | adjustment(), product(), variant() |
| StockCount | stock_counts | BT, PI, AU, SM, SQ | status, scope | warehouse(), items(), postedBy() |
| StockCountItem | stock_count_items | BT | expectedQuantity:decimal:6, countedQuantity:decimal:6 | count(), product(), variant() |
| WorkOrderMaterial | work_order_materials | BT | quantity:decimal:6, unitCost:decimal:4 | workOrder(), visit(), product(), warehouse(), movement() |

### 3.16 Purchasing (14)

| Model | Table | Traits | Casts | العلاقات |
|---|---|---|---|---|
| Supplier | suppliers | BT, PI, SD, AU | status, paymentTermsDays:int | contacts(), purchaseOrders(), invoices(), payments(), returns(), attachments() |
| SupplierContact | supplier_contacts | BT | isPrimary:bool | supplier() |
| PurchaseRequest | purchase_requests | BT, PI, AU, SM, SQ | status, priority | branch(), warehouse(), requester(), approver(), items() |
| PurchaseRequestItem | purchase_request_items | BT | quantity:decimal:6 | request(), product(), variant(), supplier() |
| PurchaseOrder | purchase_orders | BT, PI, AU, SM, SQ | status, subtotal:decimal:4, total:decimal:4 | supplier(), branch(), warehouse(), items(), receipts(), invoices(), request() |
| PurchaseOrderItem | purchase_order_items | BT | quantityOrdered:decimal:6, unitCost:decimal:4 | order(), product(), variant(), receiptItems() |
| GoodsReceipt | goods_receipts | BT, PI, AU, SM, SQ | status, receivedAt:datetime | purchaseOrder(), warehouse(), items(), receivedBy() |
| GoodsReceiptItem | goods_receipt_items | BT | quantityReceived:decimal:6 | receipt(), purchaseOrderItem(), product(), movement() |
| SupplierInvoice | supplier_invoices | BT, PI, AU, SM, SQ | status, matchStatus, total:decimal:4, balance:decimal:4 | supplier(), purchaseOrder(), receipt(), items(), payments(), allocations() |
| SupplierInvoiceItem | supplier_invoice_items | BT | quantity:decimal:6, unitCost:decimal:4 | invoice(), purchaseOrderItem(), product() |
| SupplierPayment | supplier_payments | BT, PI, AU, SM, SQ | status, amount:decimal:4 | supplier(), allocations() |
| SupplierPaymentAllocation | supplier_payment_allocations | BT | amount:decimal:4 | payment(), invoice() |
| SupplierReturn | supplier_returns | BT, PI, AU, SM, SQ | status, total:decimal:4 | supplier(), receipt(), items() |
| SupplierReturnItem | supplier_return_items | BT | quantity:decimal:6 | supplierReturn(), product(), movement() |

### 3.17 Finance (8)

| Model | Table | Traits | Casts | العلاقات |
|---|---|---|---|---|
| CustomerInvoice | customer_invoices | BT, PI, AU, SM, SQ | documentType:DocumentType, status:InvoiceStatus, etaStatus:EtaStatus, total:decimal:4, balance:decimal:4 | customer(), workOrder(), booking(), branch(), lines(), payments(), allocations(), parent(), creditNotes(), etaSubmissions(), attachments() |
| CustomerInvoiceLine | customer_invoice_lines | BT | quantity:decimal:6, unitPrice:decimal:4, taxPercent:decimal:6 | invoice(), service(), product(), workOrderItem(), taxRate() |
| CustomerPayment | customer_payments | BT, PI, AU, SM, SQ | amount:decimal:4, method | customer(), branch(), allocations(), invoices() |
| PaymentAllocation | payment_allocations | BT | amount:decimal:4 | payment(), invoice() |
| ExpenseCategory | expense_categories | BT, SD | — | expenses() |
| Expense | expenses | BT, PI, AU, SM, SQ | status, total:decimal:4 | category(), branch(), supplier(), workOrder(), receipt() |
| ExchangeRate | exchange_rates | BT | rate:decimal:10 | baseCurrency(), quoteCurrency() |
| EtaSubmission | eta_submissions | BT | status:EtaStatus, requestPayload:array, responsePayload:array | invoice() |

### 3.18 Accounting (6)

| Model | Table | Traits | Casts | العلاقات |
|---|---|---|---|---|
| Account | accounts | BT, PI | accountType:AccountType, normalBalance | parent(), children(), lines() |
| CostCenter | cost_centers | BT, PI | — | branch(), lines() |
| FiscalYear | fiscal_years | BT, PI, SM | status, startsOn:date | periods() |
| AccountingPeriod | accounting_periods | BT, SM | status, periodNumber:int | fiscalYear(), entries() |
| JournalEntry | journal_entries | BT, PI, AU, SM, SQ | status:JournalStatus, totalDebit:decimal:4 | period(), lines(), reversalOf(), currency() |
| JournalEntryLine | journal_entry_lines | BT | debitAmount:decimal:4, creditAmount:decimal:4 | entry(), account(), costCenter(), customer(), supplier(), workOrder() |

### 3.19 Communication (7)

| Model | Table | Traits | Casts | العلاقات |
|---|---|---|---|---|
| NotificationTemplate | notification_templates | BT, SD | channel:NotificationChannel | deliveries() |
| NotificationDelivery | notification_deliveries | BT, PI | status:DeliveryStatus, channel | template(), recipient() |
| Webhook | webhooks | BT, PI | events:array | deliveries() |
| WebhookDelivery | webhook_deliveries | BT | status, payload:array, responseStatus:int | webhook() |
| ApiClient | api_clients | BT, PI | abilities:array, allowedIps:array | — |
| IntegrationLog | integration_logs | BT | status, requestPayload:array, responsePayload:array | — |
| CustomerNotificationPreference | customer_notification_preferences | BT | booleans | customer() |

### 3.20 System (6)

| Model | Table | Traits | Casts | العلاقات |
|---|---|---|---|---|
| DocumentCategory | document_categories | BT, SD | appliesTo, isRequired:bool | attachments() |
| Attachment | attachments | BT, PI, SD | sizeBytes:int, visibility | media (Spatie HasMedia), attachable() |
| AuditLog | audit_logs | — (tenant_id nullable) | oldValues:array, newValues:array, occurredAt:datetime | actor(), subject() |
| ExportJob | export_jobs | BT, PI | status, filters:array | requester(), file() |
| SavedReport | saved_reports | BT, PI | filters:array | owner() |
| TenantUsageMetric | tenant_usage_metrics | BT | value:decimal:4 | tenant() |

> **`AuditLog` بلا `BT`:** لا global scope — لأنه يحتاج رؤية سجلات المنصة أيضًا. تُفلتر صراحةً في الاستعلام.

---

## 4. الخدمات (91)

**قاعدة القراءة:** كل Service في `app/Services/{Domain}/`. الميثودز المذكورة هي **العقد العام** — التفاصيل الداخلية لا تُعرض.

### 4.1 Support (6)

| Service | المسؤولية | الميثودز | ملاحظات |
|---|---|---|---|
| `TenantManager` | حالة الشركة/الفرع الحالية في الطلب | `set()`, `tenant()`, `tenantId()`, `branchIds()`, `runFor(Tenant, Closure)` | `scoped` لا `singleton` |
| `MoneyService` | تنسيق/تحويل/تقريب | `format()`, `toBase()`, `parse()`, `round()` | `decimal:4` دائمًا |
| `ClockService` | وقت قابل للتحكم في الاختبارات | `now()`, `today()`, `setTestNow()` | يمنع `now()` مباشرة في Services |
| `TimezoneService` | تحويل UTC ↔ محلي | `toTenant()`, `toUtc()`, `localDate()` | يعتمد على `tenant_settings.timezone` |
| `FeatureLimitService` | حدود الخطة | `allows()`, `remaining()`, `consume()`, `assert()` | يُستخدم في middleware + policies |
| `SequenceService` | أرقام المستندات | `next(type, fiscalYear, branchId)`, `peek()` | `lockForUpdate` |

### 4.2 Platform (5)

| Service | الميثودز | يعتمد على |
|---|---|---|
| `TenantProvisioningService` | `provision()`, `seedDefaultRoles()`, `createMainBranch()`, `createDefaultWarehouse()`, `createSequences()` | Tenant, Role, Branch, Warehouse, SequenceService |
| `SubscriptionService` | `subscribe()`, `renew()`, `changePlan()`, `cancel()`, `extendTrial()` | TenantSubscription, PlanPrice |
| `EntitlementService` | `resolve()`, `refreshCache()`, `assertFeature()` | FeatureLimitService |
| `AddonService` | `activate()`, `deactivate()`, `meter()` | TenantSubscriptionAddon |
| `PlatformBillingService` | `invoiceTenant()`, `markPaid()`, `dunning()` | PaymentGateway contract |

### 4.3 Access (3)

| Service | الميثودز | ملاحظات |
|---|---|---|
| `AuthorizationService` | `permissionsFor(membership)`, `can(membership, code, branchId)`, `effectiveScopes()`, `invalidateCache()` | cache key = `membership:{id}:perms` |
| `RoleService` | `createRole()`, `syncPermissions()`, `duplicate()`, `deactivate()` | يمنع تعديل `is_system` بلا صلاحية |
| `MembershipService` | `invite()`, `activate()`, `suspend()`, `revoke()`, `assignBranchAccess()` | يولّد `membership_branches` |

### 4.4 Organization (3)

| Service | الميثودز |
|---|---|
| `BranchService` | `create()`, `setMain()`, `deactivate()`, `syncMembers()` |
| `SettingsService` | `get()`, `update()`, `bookingMode()`, `timezone()`, `currency()` — مع cache + flush عند التغيير |
| `DocumentNumberService` | `next(documentType)`, `peek()`, `reset(fiscalYear)` |

### 4.5 Staff (4)

| Service | الميثودز |
|---|---|
| `EmployeeService` | `hire()`, `terminate()`, `transferBranch()`, `promoteToTechnician()` |
| `TechnicianService` | `setAvailability()`, `canReceive()`, `openJobsCount()`, `assertCapacity()` |
| `SkillService` | `attach()`, `verify()`, `expire()`, `mergeSkill()` |
| `CertificationService` | `add()`, `verify()`, `reject()`, `expireDue()` |

### 4.6 Scheduling (3)

| Service | الميثودز | ملاحظات |
|---|---|---|
| `ShiftAssignmentService` | `assign()`, `reschedule()`, `cancel()`, `assertNoOverlap()` | `assertNoOverlap` داخل transaction |
| `ScheduleGenerationService` | `generateForEmployee()`, `generateForBranch()`, `preview()` | يحسب UTC بتوقيت الشركة (DST) |
| `WorkScheduleService` | `assign()`, `effectiveFor(date)`, `end()` | يمنع التداخل |

### 4.7 Attendance (5)

| Service | الميثودز | ملاحظات |
|---|---|---|
| `AttendanceEventService` | `ingest(SyncOperation|array)`, `normalizeTime()`, `detectClockDrift()` | idempotent بـ `event_uuid` |
| `AttendanceCalculationService` | `recalculate(record)`, `calculateWorked()`, `calculateLate()` | يقرأ `policy_snapshot` |
| `AttendancePolicyResolver` | `resolve(employee, date)`, `priorityChain()` | Employee → Branch → Tenant |
| `AttendanceExceptionService` | `raise()`, `resolve()`, `waive()`, `bulkResolve()` | |
| `AttendanceAdjustmentService` | `request()`, `approve()`, `reject()`, `applyAsManualEvent()` | يمنع self-approval |

### 4.8 Sync (5)

| Service | الميثودز | ملاحظات |
|---|---|---|
| `SyncBatchService` | `receive()`, `process()`, `markPartial()` | يعيد `batch_uuid` |
| `SyncOperationProcessor` | `register(entityType, handler)`, `process(operation)` | Strategy registry |
| `SyncConflictService` | `detect()`, `resolve(strategy)`, `autoResolve()` | |
| `SyncEventPublisher` | `publish(entity, eventType)`, `nextSequence()` | يغذّي `sync_server_events` |
| `SyncCursorService` | `cursorFor(device, resource)`, `advance()` | |

### 4.9 CRM (4)

| Service | الميثودز |
|---|---|
| `CustomerService` | `create()`, `update()`, `findDuplicates()`, `merge()`, `block()` |
| `CustomerSiteService` | `create()`, `primary()`, `geocodeIfMissing()` |
| `AgreementService` | `create()`, `activate()`, `renew()`, `terminate()`, `isCovered(customer, date)` |
| `PortalAccessService` | `invite()`, `activate()`, `revoke()`, `abilitiesFor(customerUser)` |

### 4.10 Catalog (4)

| Service | الميثودز | ملاحظات |
|---|---|---|
| `ServiceCatalogService` | `create()`, `duplicate()`, `toggleBookable()`, `resolveChecklist()` | |
| `PricingResolver` | `resolve(service, customer, branch, date)`, `explain()` | يرجّع سبب اختيار السعر |
| `AvailabilityService` | `rulesFor(branch, service)`, `isSlotAvailable()`, `leadTimeOk()` | |
| `ChecklistService` | `createTemplate()`, `attachToService()`, `snapshotFor(service)` | Snapshot عند الزيارة |

### 4.11 Booking (4)

| Service | الميثودز | ملاحظات |
|---|---|---|
| `BookingService` | `create()`, `reschedule()`, `cancel()`, `noShow()`, `confirm()` | |
| `SlotService` | `generate(branch, days)`, `reserve(slot)`, `release(slot)` | `UPDATE ... WHERE booked_count < capacity` |
| `BookingApprovalService` | `approve()`, `reject()`, `assertReason()` | |
| `BookingConversionService` | `convertToWorkOrder(booking)` | Transaction + Event |

### 4.12 WorkOrder (7)

| Service | الميثودز | ملاحظات |
|---|---|---|
| `WorkOrderService` | `create()`, `update()`, `addItem()`, `calculateTotals()`, `cancel()` | |
| `WorkOrderStateMachine` | `transition()`, `allowed()` | الانتقالات في `config/state-machines.php` |
| `AssignmentService` | `assign()`, `reassign()`, `accept()`, `decline()`, `remove()` | يتحقق من السعة والمهارة |
| `DispatchService` | `suggest()`, `score()`, `bulkAssign()` | Skill + load + distance |
| `VisitService` | `schedule()`, `checkIn()`, `checkOut()`, `complete()` | يسجّل geo + source |
| `CompletionService` | `complete()`, `assertChecklistComplete()`, `assertMaterialsIssued()` | يغلق WO + ينشئ مسودة فاتورة |
| `ServiceReportService` | `generate()`, `issue()`, `render()` | يحفظ `snapshot` |

### 4.13 Asset (3)

| Service | الميثودز |
|---|---|
| `AssetService` | `register()`, `transferOwnership()`, `retire()`, `history()` |
| `MaintenancePlanService` | `create()`, `nextDue()`, `generateDueWorkOrders()` |
| `WarrantyService` | `activeFor(asset, date)`, `expiringSoon()`, `claim()` |

### 4.14 Inventory (6)

| Service | الميثودز | ملاحظات |
|---|---|---|
| `StockService` | `post(movement)`, `balanceFor()`, `availableFor()` | الحركة + الرصيد في transaction واحدة |
| `TransferService` | `create()`, `approve()`, `ship()`, `receive()`, `cancel()` | |
| `AdjustmentService` | `create()`, `post()`, `cancel()` | |
| `CountService` | `start()`, `record()`, `post()` | يُنشئ Adjustment |
| `ReservationService` | `reserve()`, `release()`, `consume()` | |
| `CostingService` | `unitCost()`, `totalCost()`, `movingAverage()` | V1: تكلفة الحركة |

### 4.15 Purchasing (6)

| Service | الميثودز |
|---|---|
| `SupplierService` | `create()`, `block()`, `statement()` |
| `PurchaseRequestService` | `submit()`, `approve()`, `reject()`, `convertToOrder()` |
| `PurchaseOrderService` | `create()`, `send()`, `close()`, `cancel()` |
| `ReceivingService` | `receive()`, `post()` | يُنشئ `stock_movements` |
| `SupplierInvoiceService` | `create()`, `post()`, `void()` |
| `ThreeWayMatchService` | `match()`, `variance()`, `bypass()` |

### 4.16 Finance (8)

| Service | الميثودز | ملاحظات |
|---|---|---|
| `InvoiceService` | `createDraft()`, `issue()`, `void()`, `recalculate()` | الترقيم عند `issue` فقط |
| `InvoiceLineService` | `addService()`, `addPart()`, `addDiscount()`, `snapshotTax()` | |
| `PaymentService` | `record()`, `post()`, `void()` | |
| `AllocationService` | `allocate()`, `deallocate()` | `lockForUpdate` على الفاتورة والدفعة |
| `CreditNoteService` | `createFor()`, `issue()` | `parent_invoice_id` |
| `ExpenseService` | `create()`, `approve()`, `pay()` | |
| `TaxService` | `resolve()`, `computeLine()`, `assertTotal()` | شامل/غير شامل |
| `EtaService` | `submit()`, `retry()`, `syncStatus()`, `buildPayload()` | يحفظ `eta_submissions` |

### 4.17 Accounting (5)

| Service | الميثودز | ملاحظات |
|---|---|---|
| `PostingService` | `postInvoice()`, `postPayment()`, `postStock()`, `postExpense()` | Mapping في `config/accounting.php` |
| `JournalService` | `createManual()`, `post()`, `reverse()`, `assertBalanced()` | |
| `LedgerService` | `accountStatement()`, `trialBalance()`, `aging()` | |
| `FinancialReportService` | `profitAndLoss()`, `balanceSheet()`, `cashFlow()` | |
| `PeriodService` | `current()`, `close()`, `reopen()`, `assertOpen(date)` | |

### 4.18 Communication (5)

| Service | الميثودز |
|---|---|
| `NotificationService` | `queue()`, `sendNow()`, `retry()` |
| `TemplateRenderer` | `render(template, vars)`, `variablesFor(entity)` |
| `WebhookDispatcher` | `dispatch(event)`, `retry()` |
| `WhatsAppService` | `sendTemplate()`, `sendDocument()`, `verifyWebhook()` |
| `SmsService` | `send()`, `balance()` |

### 4.19 System (5)

| Service | الميثودز |
|---|---|
| `AuditService` | `record()`, `forSubject()`, `prune()` |
| `AttachmentService` | `upload()`, `delete()`, `signedUrl()`, `assertVisible()` |
| `ExportService` | `queue()`, `run()`, `download()`, `prune()` |
| `ReportService` | `run(reportKey, filters)`, `catalog()` |
| `UsageMeterService` | `increment()`, `snapshot()`, `periodValue()` |

---

## 5. الـ Actions (33) — بين Filament والـ Services

`app/Actions/` منفصل عن `app/Filament/Actions/`: الأول منطق قابل للاستدعاء من API/Jobs، والثاني غلاف UI (تحقق صلاحية + إشعار + إعادة توجيه).

| المجلد | الأفعال |
|---|---|
| `Operations/` | ConvertBookingToWorkOrder، AssignTechnician، StartVisit، CompleteVisit، CompleteWorkOrder، CaptureSignature، GenerateServiceReport |
| `Attendance/` | IngestAttendanceEvent، RecalculateAttendance، RequestAdjustment، ApproveAdjustment، GenerateShifts |
| `Inventory/` | PostAdjustment، PostTransfer، ReceiveTransfer، PostCount |
| `Purchasing/` | ApprovePurchaseRequest، ConvertRequestToOrder، PostGoodsReceipt، RunThreeWayMatch |
| `Finance/` | IssueInvoice، SubmitInvoiceToEta، RecordPayment، AllocatePayment، CreateCreditNote، VoidInvoice، PostJournalEntry |
| `Organization/` | InviteMembership، AssignRole، SaveSettings |
| `System/` | RevokeDevice، ResolveConflict، RetryIntegration |

**القاعدة:** Action تستدعي Service واحدًا أو أكثر وتكون `__invoke()` أو `handle()`. لا Action تستدعي Action أخرى.

---

## 6. Contracts و Integrations

| Contract | التنفيذ | يُختار بواسطة |
|---|---|---|
| `EtaClient` | `HttpEtaClient` + `FakeEtaClient` | `config('integrations.eta.driver')` |
| `WhatsAppClient` | `MetaWhatsAppClient` + `FakeWhatsAppClient` | `config('integrations.whatsapp.driver')` |
| `SmsGateway` | `TwilioSmsGateway` + `EgyptSmsGateway` + `LogSmsGateway` | `config('integrations.sms.driver')` |
| `PaymentGateway` | `PaymobGateway` + `FawryGateway` + `FakeGateway` | `config('integrations.payments.driver')` |
| `StorageDriver` | `LocalPrivateDriver` + `S3Driver` | `config('filesystems.default')` |
| `Clock` | `SystemClock` + `FrozenClock` | اختبارات فقط |

> كل Integration يرمي `IntegrationException` تحمل `provider`, `code`, `payload` — و**لا** تُترك أخطاء HTTP خام تصل للـ Service.

---

## 7. Service Providers (7)

### 7.1 `AppServiceProvider`

- `Model::shouldBeStrict(! app()->isProduction())` — يمنع lazy loading صامتًا مع 157 نموذجًا.
- `Relation::morphMap([...])` — `attachment`, `signature`, `audit` بدل أسماء كلاسات كاملة (مستخدَم في `attachable_type`, `signable_type`, `subject_type`).
- `Model::preventSilentlyDiscardingAttributes()`.
- `Gate::before` لحساب Platform (ليس super-admin صامتًا — فقط `platform.*`).

### 7.2 `DomainServiceProvider`

يسجّل كل شيء داخل `app/Services`:

| النوع | الربط | لماذا |
|---|---|---|
| Contracts | `EtaClient`, `WhatsAppClient`, `SmsGateway`, `PaymentGateway`, `Clock` | قابلة للتبديل + fake في الاختبارات |
| Scoped | `TenantManager` | حالة لكل طلب، لا تتسرب بين jobs |
| Singleton | الخدمات بلا حالة (Sequence, Pricing, Report, Template, …) | توفير إنشاء |
| Normal | الخدمات ذات الحالة (Invoice, Payment, Sync…) | لا تُشارك بين طلبات |

```
register():
  ├─ $this->app->scoped(TenantManager::class)
  ├─ $this->app->bind(EtaClient::class, fn () => match(config(...)) { ... })
  ├─ $this->app->singleton(SequenceService::class)
  └─ $this->app->bind(AttendancePolicyResolver::class)   // بلا حالة لكن يحتاج TenantManager

boot():
  ├─ DB::listen في local (تحذير N+1)
  └─ Model::observe للـ Auditable
```

### 7.3 `EventServiceProvider`

Laravel 11+ يكتشف المستمعين تلقائيًا، لكن نُسجّله صراحةً في `bootstrap/providers.php` لسببين: **ترتيب التنفيذ** و**الوضوح** لمن يقرأ المشروع.

```
$listen = [
  WorkOrderCompleted::class   => [GenerateInvoiceDraft::class, NotifyCustomerOfCompletion::class, UpdateAssetHistory::class],
  InvoiceIssued::class        => [PostInvoiceToLedger::class, QueueEtaSubmission::class, SendInvoiceToCustomer::class],
  PaymentRecorded::class      => [PostPaymentToLedger::class, RecalculateCustomerBalance::class],
  AttendanceEventAccepted::class => [RecalculateAttendanceRecord::class],
  AttendanceRecordValidated::class => [DetectAttendanceExceptions::class],
  SyncBatchProcessed::class   => [PublishSyncEvents::class],
  StockMovementPosted::class  => [RecalculateStockBalance::class],
];
```

### 7.4 `IntegrationServiceProvider`

- يتحقق من إعدادات التكاملات عند الإقلاع (`config()` ناقص = `InvalidConfigurationException` في non-production فقط).
- يسجّل `Http::macro` موحّد مع timeout/retry/headers.
- `RateLimiter::for('eta')`, `for('whatsapp')`, `for('api-clients')`.

### 7.5 `Filament/AdminPanelProvider` و `PlatformPanelProvider`

تفاصيلهما في `FIELDOPS-FILAMENT-STRUCTURE.md`. ما يهم هنا: تسجيل `TenantManager` كـ context للوحة، و`->tenant(Tenant::class)` في Admin فقط.

### 7.6 `FacadeServiceProvider`

يسجّل الأسماء المستعارة (aliases) للأربع Facades. **لا نُعدّل `config/app.php`** — نستخدم `AliasLoader`.

```
register():
  $loader = AliasLoader::getInstance();
  $loader->alias('Tenant',       App\Support\Facades\Tenant::class);
  $loader->alias('Entitlements', App\Support\Facades\Entitlements::class);
  $loader->alias('Money',        App\Support\Facades\Money::class);
  $loader->alias('Audit',        App\Support\Facades\Audit::class);
```

### 7.7 `bootstrap/providers.php`

```
App\Providers\AppServiceProvider::class,
App\Providers\DomainServiceProvider::class,
App\Providers\EventServiceProvider::class,
App\Providers\IntegrationServiceProvider::class,
App\Providers\FacadeServiceProvider::class,
App\Providers\Filament\AdminPanelProvider::class,
App\Providers\Filament\PlatformPanelProvider::class,
```

---

## 8. Facades (4)

> **قاعدة:** Facade تُستخدم فقط حين تكون الخدمة **سياقية أو مُستخدَمة في كل مكان** (scope، formatting، entitlements). أي Service آخر يُحقن بالـ constructor. إضافة Facade خامسة تحتاج مبررًا مكتوبًا.

| Facade | Accessor | أهم الميثودز | تُستخدم في |
|---|---|---|---|
| `Tenant` | `TenantManager::class` | `id()`, `get()`, `branchIds()`, `canAccessBranch()`, `runFor()` | Traits، Policies، Filament، Jobs، Resources |
| `Entitlements` | `FeatureLimitService::class` | `allows()`, `remaining()`, `consume()`, `assert()` | Middleware، Policies، UI (إخفاء ميزات) |
| `Money` | `MoneyService::class` | `format()`, `toBase()`, `round()` | Blade، Exports، PDFs |
| `Audit` | `AuditService::class` | `record()`, `forSubject()` | Services، Actions |

**تنفيذ مبسّط:**

```
class Tenant extends Facade {
    protected static function getFacadeAccessor(): string { return TenantManager::class; }
}
```

**ملاحظة مهمة:** الـ Facades تعمل بالـ FQCN (`App\Support\Facades\Tenant::id()`) حتى بدون alias. الـ alias مريح فقط في Blade و`\Tenant::` داخل الـ seeders.

---

## 9. Events / Listeners / Jobs

### 9.1 Events (25)

| المجال | Events |
|---|---|
| Organization | `TenantProvisioned`, `BranchCreated`, `SettingsUpdated` |
| Access | `RoleAssigned`, `RoleRevoked` |
| Staff | `EmployeeHired`, `EmployeeTerminated`, `CertificationVerified` |
| Scheduling | `ShiftAssigned`, `ScheduleGenerated` |
| Attendance | `AttendanceEventAccepted`, `AttendanceRecordValidated`, `AttendanceAdjustmentApproved`, `AttendanceExceptionRaised` |
| Booking | `BookingRequested`, `BookingApproved`, `BookingConverted` |
| WorkOrder | `WorkOrderCreated`, `WorkOrderAssigned`, `WorkOrderCompleted` |
| Inventory | `StockMovementPosted`, `StockBelowReorder` |
| Finance | `InvoiceIssued`, `PaymentRecorded` |
| Sync | `SyncBatchProcessed` |

### 9.2 Listeners (18) — أهمها

| Event | Listener | الطبقة |
|---|---|---|
| `WorkOrderCompleted` | `GenerateInvoiceDraft` | Service |
| `WorkOrderCompleted` | `NotifyCustomerOfCompletion` | Job |
| `InvoiceIssued` | `PostInvoiceToLedger` | Service |
| `InvoiceIssued` | `QueueEtaSubmission` | Job |
| `PaymentRecorded` | `PostPaymentToLedger` | Service |
| `AttendanceEventAccepted` | `RecalculateAttendanceRecord` | Job |
| `StockMovementPosted` | `RecalculateStockBalance` | Service (sync) |
| `SyncBatchProcessed` | `PublishSyncEvents` | Service |

> **قاعدة:** أي Listener يلمس خدمة خارجية (ETA, WhatsApp, S3) **يجب** أن يكون `ShouldQueue`. أي Listener محاسبي يعمل داخل نفس transaction (`sync`) لضمان الاتساق.

### 9.3 Jobs (14)

`ProcessSyncBatch` · `SubmitInvoiceToEta` · `RetryEtaSubmission` · `SendNotification` · `SendWhatsAppMessage` · `GenerateServiceReportPdf` · `GenerateExport` · `GenerateDailyShifts` · `GenerateBookingSlots` · `GenerateDueMaintenanceWorkOrders` · `RecalculateAttendance` · `DetectMissingCheckouts` · `PruneSyncEvents` · `SyncExchangeRates`

كل Job: `tries`, `backoff`, `uniqueId()`, و`ShouldBeUnique` حيث ينطبق.

---

## 10. Exceptions

```
app/Exceptions/Domain/
├── DomainException.php            (base)
├── ValidationFailedException.php
├── InvalidTransitionException.php
├── InsufficientStockException.php
├── InsufficientCapacityException.php
├── DuplicateOperationException.php
├── TenantMismatchException.php
├── BranchAccessDeniedException.php
├── PeriodClosedException.php
├── UnbalancedEntryException.php
├── InvoiceImmutableException.php
└── LimitExceededException.php
app/Exceptions/Integration/
├── IntegrationException.php
├── EtaRejectedException.php
└── ProviderUnavailableException.php
```

كلها تُترجم في `bootstrap/app.php` إلى:
- `ValidationFailedException` → 422
- `TenantMismatchException` / `BranchAccessDeniedException` → 404 (لا 403 — لا نكشف الوجود)
- `InvoiceImmutableException` → 409
- `LimitExceededException` → 402/403 حسب السياق

---

## 11. Policies (52)

تُكتشف تلقائيًا (`App\Models\X` → `App\Policies\XPolicy`). الموديلات التي تحتاج Policy:

`Tenant`, `TenantSubscription`, `Branch`, `TenantMembership`, `Role`, `Employee`, `TechnicianProfile`, `Skill`, `Specialty`, `EmployeeCertification`, `ShiftTemplate`, `EmployeeWorkSchedule`, `ShiftAssignment`, `AttendancePolicy`, `AttendanceRecord`, `AttendanceException`, `AttendanceAdjustment`, `Device`, `SyncConflict`, `Customer`, `CustomerAgreement`, `CustomerUser`, `Service`, `ServicePackage`, `TaxRate`, `ChecklistTemplate`, `Booking`, `WorkOrder`, `Visit`, `WorkOrderCompletion`, `Asset`, `AssetMaintenancePlan`, `Warehouse`, `Product`, `StockTransfer`, `StockAdjustment`, `StockCount`, `Supplier`, `PurchaseRequest`, `PurchaseOrder`, `GoodsReceipt`, `SupplierInvoice`, `CustomerInvoice`, `CustomerPayment`, `Expense`, `Account`, `JournalEntry`, `FiscalYear`, `Attachment`, `ExportJob`, `AuditLog`, `Webhook`.

**قاعدةPolicy:** `viewAny` و`view` يتحققان من `Tenant` + `branch scope`. `update`/`delete` تُغلق بعد الترحيل (`InvoiceImmutableException` منطق + `canEdit()` في Filament).

---

## 12. الاختبارات

| المستوى | يغطي | عدد تقريبي |
|---|---|---|
| Unit — Services | قواعد الأعمال بلا DB إن أمكن | 120 |
| Feature — Services | Transaction، الحدود، العزل | 90 |
| Isolation | شركتان، محاولة وصول متقاطع | 25 |
| State machines | كل انتقال مسموح/ممنوع | 40 |
| Sync | idempotency + replay + conflicts | 20 |
| Accounting | توازن + ترحيل + عكس | 20 |
| Policies | مصفوفة دور × مورد × فرع | 30 |

**أدوات إلزامية:** `RefreshDatabase` + factories + `FrozenClock` + `TenantFactory` مع `TenantManager::runFor()`. لا اختبار يعتمد على `now()` الحقيقي.

---

## 13. ترتيب التنفيذ

| المرحلة | المخرجات |
|---|---|
| **P1** | Concerns + Enums + Models (157) + Factories + `DomainServiceProvider` + `TenantManager` + `AuditService` |
| **P2** | Access + Organization + Staff services + policies + factories |
| **P3** | Attendance + Scheduling (أعقد جزء) + Events/Listeners |
| **P4** | CRM + Catalog + Booking + SlotService |
| **P5** | WorkOrder + Visit + Completion + Posting (أول تكامل مالي) |
| **P6** | Inventory + Purchasing + StockService (قلب الاتساق) |
| **P7** | Finance + ETA + Accounting |
| **P8** | Sync + Integrations + Communication + Facades + Jobs |

**بوابة جودة قبل P5:** كل Service في P1–P4 له اختبار واحد على الأقل، و`phpstan level 6` نظيف، و`Model::shouldBeStrict()` لا يرمي استثناء في أي Feature test.

---

## 14. ملاحظات أخيرة

1. **`Model::shouldBeStrict()`** في التطوير سيكشف كل N+1 — مع 157 نموذجًا هذا ليس رفاهية.
2. **لا `now()` داخل Service:** استخدم `ClockService` وإلا استحال اختبار الحضور والورديات.
3. **TenantManager `scoped` لا `singleton`:** الـ singleton سيسرّب شركة بين jobs في نفس الـ worker.
4. **`DB::afterCommit`** لكل Event يخصّ إشعارًا أو webhook — لا ترسل شيئًا قبل commit.
5. **`assertNoOverlap`** في الخدمات وليس في الـ Model — لأنه يحتاج transaction وبيانات زمنية.
6. **`PricingResolver`** يعيد كائنًا يشرح سبب السعر (للدعم) — لا رقمًا فقط.
7. **كل Service عام** له اختبار Feature بـ `TenantManager::runFor()` — العزل يُختبر في الطبقة لا في الواجهة.
