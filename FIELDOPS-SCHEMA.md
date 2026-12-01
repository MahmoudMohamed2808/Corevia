# FieldOps — Database Schema

**Version:** 1.0
**DB:** MySQL 8.0+ / InnoDB / utf8mb4
**Backend:** Laravel 13
**Status:** ✅ مكتمل — 157 جدولًا، 14 جزءًا، مع ملحق ترتيب الـ migrations
**المرجع:** مشروع FieldOps — Laravel 13 / Filament 5 / MySQL 8

> ملف الميزات المرجعي: `FIELDOPS-FEATURES.md`. كل جدول هنا يخدم ميزة مرقّمة هناك.
> **لا يوجد كود Models أو Migrations كامل في هذا الملف** — فقط بلوك الـ schema لكل جدول + أمر الـ artisan الخاص به.

---

## الفهرس

| # | الجزء | الحالة |
|---|---|---|
| 0 | قواعد الالتزام (Conventions) | ✅ |
| 1 | الأساس: عام + SaaS + الهوية والتنظيم | ✅ |
| 2 | الصلاحيات والموظفون والفنيون والمهارات | ✅ |
| 3 | الورديات والحضور | ✅ |
| 4 | Offline / Sync | ✅ |
| 5 | CRM والعملاء | ✅ |
| 6 | الخدمات والحجوزات | ✅ |
| 7 | أوامر العمل والعمليات الميدانية | ✅ |
| 8 | الأصول والمعدات | ✅ |
| 9 | المخازن والمخزون | ✅ |
| 10 | المشتريات والموردون | ✅ |
| 11 | الفوترة والضرائب | ✅ |
| 12 | المحاسبة العامة | ✅ |
| 13 | البوابة والتكاملات | ✅ |
| 14 | Audit والملفات والتقارير | ✅ |

---

## 0. قواعد الالتزام (Conventions)

هذه القواعد مُطبَّقة في **كل** جدول بالملف. أي استثناء مكتوب صراحةً داخل الجدول.

### 0.1 المحرك والترميز

- المحرك: `InnoDB` — الترميز الافتراضي: `utf8mb4` / `utf8mb4_0900_ai_ci`.
- أعمدة `public_id` و`*_uuid` و`public codes`: `CHARACTER SET ascii COLLATE ascii_bin` (26 بايت بدل 104، ومقارنة حساسة لحالة الأحرف).
- ممنوع استخدام `utf8mb3` أو `latin1` في أي جدول جديد.

### 0.2 أنواع البيانات

| النوع | النوع في MySQL |
|---|---|
| معرّف داخلي | `BIGINT UNSIGNED` (AUTO_INCREMENT أو FK) |
| معرّف عام | `CHAR(26)` ascii_bin (ULID) |
| UUID جهاز/عملية | `CHAR(36)` ascii_bin |
| مبلغ مالي | `DECIMAL(19,4)` |
| سعر صرف | `DECIMAL(20,10)` |
| كمية | `DECIMAL(20,6)` |
| نسبة مئوية | `DECIMAL(9,6)` |
| إحداثيات | `DECIMAL(10,7)` |
| دقة موقع | `DECIMAL(10,2)` |
| وقت | `DATETIME(6)` — كلها UTC |
| تاريخ | `DATE` |
| وقت يومي (وردية) | `TIME` |
| منطقي | `TINYINT(1)` |
| مفتاح/قيمة مرنة | `JSON` |

### 0.3 المعرّفات

- `id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY` في كل الجداول الداخلية.
- `public_id CHAR(26) ... NOT NULL` للجداول التي تُعرض في الروابط أو الـ API.
- `public_id` يُولَّد في التطبيق: `(string) Str::ulid()` — لا يُولَّد في قاعدة البيانات.
- لا تُكشف الـ `id` الداخلية في أي رابط عام أو استجابة API.

### 0.4 عزل الشركات (Tenant Isolation)

كل جدول مملوك لشركة يحتوي حتمًا على:

```sql
tenant_id BIGINT UNSIGNED NOT NULL,
UNIQUE KEY uq_<table>_tenant_id (tenant_id, id),
CONSTRAINT fk_<table>_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
    ON DELETE RESTRICT ON UPDATE RESTRICT,
```

وأي علاقة بين جدولين مملوكين لشركة تكون **Composite FK**:

```sql
CONSTRAINT fk_<table>_<rel> FOREIGN KEY (tenant_id, <col_id>)
    REFERENCES <parent> (tenant_id, id)
    ON DELETE RESTRICT ON UPDATE RESTRICT,
```

الاستثناءات المسموحة (Single FK فقط): العلاقة بجدول عام (`countries`, `currencies`, `timezones`) أو بجدول المنصة (`permissions`, `plans`, `users`).

### 0.5 المفاتيح الأجنبية

- `ON DELETE RESTRICT` و`ON UPDATE RESTRICT` هي الافتراضية في كل مكان.
- `CASCADE` ممنوع على أي جدول مالي أو مخزني أو حضوري أو تاريخي.
- أي `CASCADE` مسموح يكون فقط داخل جداول بنود تابعة لمستند **مسودة** (مثل بنود طلب شراء) — ومكتوب صراحةً عند الجدول.
- كل عمود FK يجب أن يكون له فهرس (InnoDB ينشئه تلقائيًا، لكن نُسمّيه صراحةً في البلوكات).

### 0.6 الحذف

| الفئة | السياسة |
|---|---|
| بيانات رئيسية (عملاء، فروع، أدوار، مهارات، خدمات) | `deleted_at` (Soft Delete) |
| مستندات تشغيلية (أوامر عمل، حجوزات، زيارات) | لا تُحذف — تُلغى بحالة `CANCELLED` |
| بيانات مالية ومخزنية | لا تُحذف — تُعكس بمستند عكسي |
| سجلات حضور ومزامنة | لا تُحذف نهائيًا |
| `audit_logs` | لا تُحذف أبدًا |

### 0.7 أكواد فريدة مع Soft Delete

MySQL بلا partial index، لذلك أي `code` على جدول فيه `deleted_at` يستخدم عمودًا مولّدًا:

```sql
code VARCHAR(50) NOT NULL,
deleted_at DATETIME(6) NULL,
code_active VARCHAR(50) GENERATED ALWAYS AS (IF(deleted_at IS NULL, code, NULL)) STORED,
UNIQUE KEY uq_x_tenant_code (tenant_id, code_active),
```

العمود المولّد **لا يُكتب** من التطبيق ولا يدخل `$fillable` (`$guarded = []` في الموديل يغطي ذلك).

### 0.8 الـ Enums

- كل حالة: `VARCHAR(30) NOT NULL` — **وليس** `ENUM` ولا lookup table.
- القيم المسموحة مكتوبة في تعليق فوق الجدول (`-- values: ACTIVE | INACTIVE | ...`).
- في التطبيق: PHP backed enum + cast في الموديل.
- `CHECK` في الـ DB يُستخدم فقط حين يكسر الخطأ **بنية** البيانات (نطاق، تعارض نطاق، توازن) — لا لتعداد كل الحالات.
- اصطلاح القيم: `UPPER_SNAKE_CASE` في كل المخطط.

### 0.9 الفهارس

- `idx_<table>_<cols>` للفهارس العادية، `uq_` للفريد، `fk_` للمفاتيح الأجنبية.
- كل جدول tenant-owned: فهرس على `(tenant_id)` يغطيه `uq_<table>_tenant_id` الأول، ثم `(tenant_id, <most_queried>)`.
- أعمدة التواريخ والحالات المستخدمة في التقارير: مفهرسة.

### 0.10 ملاحظات Laravel

```php
// فهرس فريد مركّب
$table->unique(['tenant_id', 'code_active'], 'uq_branches_tenant_code');

// مفتاح أجنبي مركّب (tenant-safe)
$table->foreign(['tenant_id', 'branch_id'])
      ->references(['tenant_id', 'id'])->on('branches')
      ->restrictOnDelete()->restrictOnUpdate();

// عمود مولّد
$table->string('code_active', 50)->storedAs('if(deleted_at is null, code, null)');

// عمود ascii
$table->char('public_id', 26)->charset('ascii')->collation('ascii_bin');

// CHECK (MySQL 8.0.16+)
DB::statement("ALTER TABLE x ADD CONSTRAINT chk_x CHECK (...)");
```

- `created_at`/`updated_at` في Laravel هما `TIMESTAMP` افتراضيًا — **عطّلها** في `config/database.php` أو اكتب `$table->dateTime('created_at', 6)` صراحةً لكل جدول.
- `timezones` بلا timestamps → `public $timestamps = false;` في الموديل.

### 0.11 ترتيب التنفيذ

ترتيب الجداول في هذا الملف = ترتيب الـ migrations المطلوب (كل جدول بعد كل ما يشير إليه). استخدم `php artisan make:model X -mfs` بهذا الترتيب.

---

## 1. الجزء الأول — الأساس

**الهدف:** البنية التي يقف عليها كل شيء: البيانات المرجعية، المنصة (SaaS)، الهوية، الشركات والفروع.
**علاقته بالمشروع:** كل جدول آخر في الملف يعتمد على `tenants` و`branches` و`users`.

### 1.1 الجداول العامة (Global)

> ليست مملوكة لشركة. لا `tenant_id` فيها. تُزرع بـ Seeder من بيانات ثابتة.

#### `countries`

```bash
php artisan make:model Country -mfs
```

```sql
CREATE TABLE countries (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  iso2          CHAR(2)  CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  iso3          CHAR(3)  CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  name          VARCHAR(150) NOT NULL,
  phone_code    VARCHAR(10) NULL,
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  created_at    DATETIME(6) NULL,
  updated_at    DATETIME(6) NULL,
  UNIQUE KEY uq_countries_iso2 (iso2),
  UNIQUE KEY uq_countries_iso3 (iso3),
  KEY idx_countries_active (is_active)
);
```

#### `currencies`

```bash
php artisan make:model Currency -mfs
```

```sql
CREATE TABLE currencies (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code            CHAR(3) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  name            VARCHAR(100) NOT NULL,
  symbol          VARCHAR(10) NULL,
  decimal_places  TINYINT UNSIGNED NOT NULL DEFAULT 2,
  is_active       TINYINT(1) NOT NULL DEFAULT 1,
  created_at      DATETIME(6) NULL,
  updated_at      DATETIME(6) NULL,
  UNIQUE KEY uq_currencies_code (code),
  KEY idx_currencies_active (is_active)
);
```

#### `timezones`

> **بلا timestamps** → `public $timestamps = false;`

```bash
php artisan make:model Timezone -mfs
```

```sql
CREATE TABLE timezones (
  id        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name      VARCHAR(100) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  label     VARCHAR(150) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_timezones_name (name),
  KEY idx_timezones_active (is_active)
);
```

> `name` هو IANA identifier (`Africa/Cairo`). `tenant_settings.timezone` يشير إليه بـ FK — لذلك يجب أن يكون بنفس الـ charset/collation (ascii_bin).

#### `global_skills`

> كتالوج مشترك بين الشركات؛ كل شركة تستطيع استخدامه أو إضافة مهاراتها الخاصة في `skills`.

```bash
php artisan make:model GlobalSkill -mfs
```

```sql
CREATE TABLE global_skills (
  id                     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code                   VARCHAR(60) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  name                   VARCHAR(150) NOT NULL,
  category               VARCHAR(100) NULL,
  requires_certification TINYINT(1) NOT NULL DEFAULT 0,
  is_active              TINYINT(1) NOT NULL DEFAULT 1,
  created_at             DATETIME(6) NULL,
  updated_at             DATETIME(6) NULL,
  UNIQUE KEY uq_global_skills_code (code),
  KEY idx_global_skills_category (category, is_active)
);
```

---

### 1.2 جداول المنصة (SaaS)

> مملوكة لـ FieldOps نفسها، وليست لشركة عميلة. **لا `tenant_id`**.

#### `plans`

```bash
php artisan make:model Plan -mfs
```

```sql
CREATE TABLE plans (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code        VARCHAR(50) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  name        VARCHAR(150) NOT NULL,
  description TEXT NULL,
  trial_days  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  is_public   TINYINT(1) NOT NULL DEFAULT 1,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  sort_order  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at  DATETIME(6) NULL,
  updated_at  DATETIME(6) NULL,
  deleted_at  DATETIME(6) NULL,
  code_active VARCHAR(50) GENERATED ALWAYS AS (IF(deleted_at IS NULL, code, NULL)) STORED,
  UNIQUE KEY uq_plans_code (code_active),
  KEY idx_plans_active (is_active, sort_order)
);
```

#### `plan_prices`

```bash
php artisan make:model PlanPrice -mfs
```

```sql
CREATE TABLE plan_prices (
  id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  plan_id          BIGINT UNSIGNED NOT NULL,
  currency_id      BIGINT UNSIGNED NOT NULL,
  country_id       BIGINT UNSIGNED NULL,
  country_scope_id BIGINT UNSIGNED GENERATED ALWAYS AS (IFNULL(country_id, 0)) STORED,
  billing_period   VARCHAR(20) NOT NULL,           -- MONTHLY | QUARTERLY | YEARLY
  amount           DECIMAL(19,4) NOT NULL,
  effective_from   DATE NOT NULL,
  effective_until  DATE NULL,
  is_active        TINYINT(1) NOT NULL DEFAULT 1,
  created_at       DATETIME(6) NULL,
  updated_at       DATETIME(6) NULL,
  UNIQUE KEY uq_plan_prices (plan_id, billing_period, currency_id, country_scope_id, effective_from),
  KEY idx_plan_prices_currency (currency_id),
  CONSTRAINT fk_plan_prices_plan FOREIGN KEY (plan_id) REFERENCES plans (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_plan_prices_currency FOREIGN KEY (currency_id) REFERENCES currencies (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_plan_prices_country FOREIGN KEY (country_id) REFERENCES countries (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_plan_prices_period CHECK (effective_until IS NULL OR effective_until >= effective_from)
);
```

#### `features`

> قاموس الخصائص والحدود. `code` يُقرأ في الكود (feature flag) وليس نصًا حرًا.

```bash
php artisan make:model Feature -mfs
```

```sql
CREATE TABLE features (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code        VARCHAR(100) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  module      VARCHAR(80) NOT NULL,
  name        VARCHAR(150) NOT NULL,
  description VARCHAR(255) NULL,
  value_type  VARCHAR(20) NOT NULL,               -- BOOLEAN | LIMIT | METERED
  unit        VARCHAR(30) NULL,                   -- users | branches | storage_mb | sms
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  created_at  DATETIME(6) NULL,
  updated_at  DATETIME(6) NULL,
  UNIQUE KEY uq_features_code (code),
  KEY idx_features_module (module, is_active),
  CONSTRAINT chk_features_value_type CHECK (value_type IN ('BOOLEAN','LIMIT','METERED'))
);
```

#### `plan_features`

```bash
php artisan make:model PlanFeature -mfs
```

```sql
CREATE TABLE plan_features (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  plan_id     BIGINT UNSIGNED NOT NULL,
  feature_id  BIGINT UNSIGNED NOT NULL,
  is_enabled  TINYINT(1) NOT NULL DEFAULT 1,
  limit_value DECIMAL(20,4) NULL,                 -- NULL = غير محدود
  created_at  DATETIME(6) NULL,
  updated_at  DATETIME(6) NULL,
  UNIQUE KEY uq_plan_features (plan_id, feature_id),
  KEY idx_plan_features_feature (feature_id),
  CONSTRAINT fk_plan_features_plan FOREIGN KEY (plan_id) REFERENCES plans (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_plan_features_feature FOREIGN KEY (feature_id) REFERENCES features (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `addons`

```bash
php artisan make:model Addon -mfs
```

```sql
CREATE TABLE addons (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code         VARCHAR(50) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  name         VARCHAR(150) NOT NULL,
  description  TEXT NULL,
  feature_id   BIGINT UNSIGNED NOT NULL,          -- الميزة التي يفتحها/يزيد حدها
  is_active    TINYINT(1) NOT NULL DEFAULT 1,
  created_at   DATETIME(6) NULL,
  updated_at   DATETIME(6) NULL,
  deleted_at   DATETIME(6) NULL,
  code_active  VARCHAR(50) GENERATED ALWAYS AS (IF(deleted_at IS NULL, code, NULL)) STORED,
  UNIQUE KEY uq_addons_code (code_active),
  KEY idx_addons_feature (feature_id),
  CONSTRAINT fk_addons_feature FOREIGN KEY (feature_id) REFERENCES features (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `addon_prices`

```bash
php artisan make:model AddonPrice -mfs
```

```sql
CREATE TABLE addon_prices (
  id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  addon_id         BIGINT UNSIGNED NOT NULL,
  currency_id      BIGINT UNSIGNED NOT NULL,
  country_id       BIGINT UNSIGNED NULL,
  country_scope_id BIGINT UNSIGNED GENERATED ALWAYS AS (IFNULL(country_id, 0)) STORED,
  billing_period   VARCHAR(20) NOT NULL,           -- MONTHLY | YEARLY | ONE_TIME
  amount           DECIMAL(19,4) NOT NULL,
  effective_from   DATE NOT NULL,
  effective_until  DATE NULL,
  is_active        TINYINT(1) NOT NULL DEFAULT 1,
  created_at       DATETIME(6) NULL,
  updated_at       DATETIME(6) NULL,
  UNIQUE KEY uq_addon_prices (addon_id, billing_period, currency_id, country_scope_id, effective_from),
  KEY idx_addon_prices_currency (currency_id),
  CONSTRAINT fk_addon_prices_addon FOREIGN KEY (addon_id) REFERENCES addons (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_addon_prices_currency FOREIGN KEY (currency_id) REFERENCES currencies (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_addon_prices_country FOREIGN KEY (country_id) REFERENCES countries (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_addon_prices_dates CHECK (effective_until IS NULL OR effective_until >= effective_from)
);
```

---

### 1.3 الهوية والتنظيم

#### `tenants`

> `deleted_at` موجودة لأن الشركة قد تُؤرشف — لكن الحذف النهائي ممنوع لو فيه بيانات تشغيلية.

```bash
php artisan make:model Tenant -mfs
```

```sql
CREATE TABLE tenants (
  id                       BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  public_id                CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  code                     VARCHAR(50) NOT NULL,
  name                     VARCHAR(200) NOT NULL,
  legal_name               VARCHAR(200) NULL,
  tax_registration_number   VARCHAR(100) NULL,
  country_id               BIGINT UNSIGNED NOT NULL,
  status                   VARCHAR(30) NOT NULL,   -- PENDING | TRIAL | ACTIVE | SUSPENDED | ARCHIVED
  trial_ends_at            DATETIME(6) NULL,
  activated_at             DATETIME(6) NULL,
  suspended_at             DATETIME(6) NULL,
  created_at               DATETIME(6) NULL,
  updated_at               DATETIME(6) NULL,
  deleted_at               DATETIME(6) NULL,
  code_active              VARCHAR(50) GENERATED ALWAYS AS (IF(deleted_at IS NULL, code, NULL)) STORED,
  UNIQUE KEY uq_tenants_public_id (public_id),
  UNIQUE KEY uq_tenants_code (code_active),
  KEY idx_tenants_status (status),
  KEY idx_tenants_country (country_id),
  CONSTRAINT fk_tenants_country FOREIGN KEY (country_id) REFERENCES countries (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `tenant_settings`

> صف واحد لكل شركة. أي إعداد جديد يُضاف إما كعمود صريح أو داخل `settings` JSON.

```bash
php artisan make:model TenantSetting -mfs
```

```sql
CREATE TABLE tenant_settings (
  id                         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id                  BIGINT UNSIGNED NOT NULL,
  default_currency_id        BIGINT UNSIGNED NOT NULL,
  timezone                   VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'Africa/Cairo',
  locale                     VARCHAR(10) NOT NULL DEFAULT 'ar',
  date_format                VARCHAR(30) NULL,
  booking_mode               VARCHAR(20) NOT NULL DEFAULT 'APPROVAL',  -- APPROVAL | DIRECT | BOTH
  financial_year_start_month TINYINT UNSIGNED NOT NULL DEFAULT 1,
  allow_multi_currency       TINYINT(1) NOT NULL DEFAULT 0,
  settings                   JSON NULL,
  created_at                 DATETIME(6) NULL,
  updated_at                 DATETIME(6) NULL,
  UNIQUE KEY uq_tenant_settings_tenant (tenant_id),
  KEY idx_tenant_settings_currency (default_currency_id),
  KEY idx_tenant_settings_timezone (timezone),
  CONSTRAINT fk_tenant_settings_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_tenant_settings_currency FOREIGN KEY (default_currency_id) REFERENCES currencies (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_tenant_settings_timezone FOREIGN KEY (timezone) REFERENCES timezones (name)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_tenant_settings_booking_mode CHECK (booking_mode IN ('APPROVAL','DIRECT','BOTH')),
  CONSTRAINT chk_tenant_settings_fy CHECK (financial_year_start_month BETWEEN 1 AND 12)
);
```

#### `tenant_subscriptions`

> يحفظ **السعر المتعاقد عليه** وقت العقد (`contracted_*`) حتى لو تغيّر سعر الخطة لاحقًا.

```bash
php artisan make:model TenantSubscription -mfs
```

```sql
CREATE TABLE tenant_subscriptions (
  id                       BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id                BIGINT UNSIGNED NOT NULL,
  plan_id                  BIGINT UNSIGNED NOT NULL,
  plan_price_id            BIGINT UNSIGNED NULL,
  status                   VARCHAR(30) NOT NULL,  -- TRIALING | ACTIVE | PAST_DUE | CANCELED | EXPIRED
  billing_period           VARCHAR(20) NOT NULL,  -- MONTHLY | QUARTERLY | YEARLY
  contracted_currency_id   BIGINT UNSIGNED NOT NULL,
  contracted_unit_amount   DECIMAL(19,4) NOT NULL,
  quantity                 INT UNSIGNED NOT NULL DEFAULT 1,  -- عدد المقاعد
  starts_at                DATETIME(6) NOT NULL,
  ends_at                  DATETIME(6) NULL,
  trial_ends_at            DATETIME(6) NULL,
  canceled_at              DATETIME(6) NULL,
  cancel_reason            VARCHAR(255) NULL,
  created_at               DATETIME(6) NULL,
  updated_at               DATETIME(6) NULL,
  UNIQUE KEY uq_tenant_subscriptions_tenant_id (tenant_id, id),
  KEY idx_tenant_subscriptions_tenant_status (tenant_id, status),
  KEY idx_tenant_subscriptions_plan (plan_id),
  KEY idx_tenant_subscriptions_ends (ends_at),
  CONSTRAINT fk_tenant_subscriptions_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_tenant_subscriptions_plan FOREIGN KEY (plan_id) REFERENCES plans (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_tenant_subscriptions_price FOREIGN KEY (plan_price_id) REFERENCES plan_prices (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_tenant_subscriptions_currency FOREIGN KEY (contracted_currency_id) REFERENCES currencies (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_tenant_subscriptions_dates CHECK (ends_at IS NULL OR ends_at > starts_at)
);
```

> **قاعدة:** لا يسمح بوجود اشتراكين `ACTIVE` لنفس الشركة — تُفرض في Service داخل transaction مع `SELECT ... FOR UPDATE` على صفوف الشركة (MySQL لا تدعم partial unique index).

#### `tenant_subscription_addons`

```bash
php artisan make:model TenantSubscriptionAddon -mfs
```

```sql
CREATE TABLE tenant_subscription_addons (
  id                     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id              BIGINT UNSIGNED NOT NULL,
  tenant_subscription_id BIGINT UNSIGNED NOT NULL,
  addon_id               BIGINT UNSIGNED NOT NULL,
  addon_price_id         BIGINT UNSIGNED NULL,
  status                 VARCHAR(30) NOT NULL DEFAULT 'ACTIVE',  -- ACTIVE | CANCELED | EXPIRED
  quantity               INT UNSIGNED NOT NULL DEFAULT 1,
  contracted_currency_id BIGINT UNSIGNED NOT NULL,
  contracted_unit_amount DECIMAL(19,4) NOT NULL,
  starts_at              DATETIME(6) NOT NULL,
  ends_at                DATETIME(6) NULL,
  canceled_at            DATETIME(6) NULL,
  created_at             DATETIME(6) NULL,
  updated_at             DATETIME(6) NULL,
  UNIQUE KEY uq_tsa_tenant_id (tenant_id, id),
  UNIQUE KEY uq_tsa_scope (tenant_id, tenant_subscription_id, addon_id, starts_at),
  KEY idx_tsa_addon (addon_id),
  CONSTRAINT fk_tsa_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_tsa_subscription FOREIGN KEY (tenant_id, tenant_subscription_id)
      REFERENCES tenant_subscriptions (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_tsa_addon FOREIGN KEY (addon_id) REFERENCES addons (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_tsa_price FOREIGN KEY (addon_price_id) REFERENCES addon_prices (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_tsa_currency FOREIGN KEY (contracted_currency_id) REFERENCES currencies (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `users`

> الهوية العامة — **ليست** عضوية في شركة. `email` فريد عالميًا (شخص واحد = حساب واحد).
> يبدأ من migration الـ starter kit ويُعدَّل فيها مباشرة (القاعدة فاضية).

```bash
php artisan make:model User -mfs   # موجود بالفعل في الـ starter kit — عدّل الـ migration الأصلية
```

```sql
CREATE TABLE users (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  public_id         CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  name              VARCHAR(150) NOT NULL,
  email             VARCHAR(190) NULL,
  phone             VARCHAR(30) NULL,
  password          VARCHAR(255) NOT NULL,
  email_verified_at DATETIME(6) NULL,
  phone_verified_at DATETIME(6) NULL,
  status            VARCHAR(30) NOT NULL DEFAULT 'ACTIVE',  -- ACTIVE | INACTIVE | LOCKED
  last_login_at     DATETIME(6) NULL,
  created_at        DATETIME(6) NULL,
  updated_at        DATETIME(6) NULL,
  deleted_at        DATETIME(6) NULL,
  UNIQUE KEY uq_users_public_id (public_id),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_phone (phone),
  KEY idx_users_status (status)
);
```

> `passkeys` و 2FA من الـ starter kit يشيرون إلى `users.id` — لا تتأثروا.

#### `tenant_memberships`

> العضوية داخل شركة. مستخدم واحد يمكن أن يكون عضوًا في أكثر من شركة.

```bash
php artisan make:model TenantMembership -mfs
```

```sql
CREATE TABLE tenant_memberships (
  id                     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id              BIGINT UNSIGNED NOT NULL,
  user_id                BIGINT UNSIGNED NOT NULL,
  membership_number      VARCHAR(50) NULL,
  status                 VARCHAR(30) NOT NULL,   -- INVITED | ACTIVE | SUSPENDED | LEFT
  joined_at              DATETIME(6) NULL,
  invited_by_user_id     BIGINT UNSIGNED NULL,
  created_at             DATETIME(6) NULL,
  updated_at             DATETIME(6) NULL,
  deleted_at             DATETIME(6) NULL,
  membership_number_active VARCHAR(50)
      GENERATED ALWAYS AS (IF(deleted_at IS NULL, membership_number, NULL)) STORED,
  UNIQUE KEY uq_tm_tenant_id (tenant_id, id),
  UNIQUE KEY uq_tm_tenant_user (tenant_id, user_id),
  UNIQUE KEY uq_tm_tenant_number (tenant_id, membership_number_active),
  KEY idx_tm_user (user_id),
  KEY idx_tm_status (tenant_id, status),
  CONSTRAINT fk_tm_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_tm_user FOREIGN KEY (user_id) REFERENCES users (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_tm_invited_by FOREIGN KEY (invited_by_user_id) REFERENCES users (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `branches`

```bash
php artisan make:model Branch -mfs
```

```sql
CREATE TABLE branches (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id   BIGINT UNSIGNED NOT NULL,
  public_id   CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  code        VARCHAR(50) NOT NULL,
  name        VARCHAR(150) NOT NULL,
  phone       VARCHAR(30) NULL,
  email       VARCHAR(190) NULL,
  country_id  BIGINT UNSIGNED NOT NULL,
  city        VARCHAR(100) NULL,
  address     TEXT NULL,
  latitude    DECIMAL(10,7) NULL,
  longitude   DECIMAL(10,7) NULL,
  is_main     TINYINT(1) NOT NULL DEFAULT 0,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  created_at  DATETIME(6) NULL,
  updated_at  DATETIME(6) NULL,
  deleted_at  DATETIME(6) NULL,
  code_active VARCHAR(50) GENERATED ALWAYS AS (IF(deleted_at IS NULL, code, NULL)) STORED,
  UNIQUE KEY uq_branches_tenant_id (tenant_id, id),
  UNIQUE KEY uq_branches_public_id (tenant_id, public_id),
  UNIQUE KEY uq_branches_tenant_code (tenant_id, code_active),
  KEY idx_branches_country (country_id),
  KEY idx_branches_active (tenant_id, is_active),
  KEY idx_branches_main (tenant_id, is_main),
  CONSTRAINT fk_branches_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_branches_country FOREIGN KEY (country_id) REFERENCES countries (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `membership_branches`

> **مصدر الحقيقة للوصول** إلى الفروع (لا `employee_branch_assignments`). يحدد أي فرع يستطيع الحساب رؤيته.

```bash
php artisan make:model MembershipBranch -mfs
```

```sql
CREATE TABLE membership_branches (
  id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id           BIGINT UNSIGNED NOT NULL,
  tenant_membership_id BIGINT UNSIGNED NOT NULL,
  branch_id           BIGINT UNSIGNED NOT NULL,
  is_default          TINYINT(1) NOT NULL DEFAULT 0,
  created_at          DATETIME(6) NULL,
  UNIQUE KEY uq_mb_scope (tenant_id, tenant_membership_id, branch_id),
  KEY idx_mb_branch (tenant_id, branch_id),
  CONSTRAINT fk_mb_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_mb_membership FOREIGN KEY (tenant_id, tenant_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_mb_branch FOREIGN KEY (tenant_id, branch_id)
      REFERENCES branches (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `document_sequences`

> تخصيص أرقام المستندات (فواتير، أوامر عمل، حجوزات، إيصالات). **الصفوف تُقفل بـ `SELECT ... FOR UPDATE`** داخل نفس transaction التي تنشئ المستند — لا transaction منفصلة، وإلا تظهر فجوات.

```bash
php artisan make:model DocumentSequence -mfs
```

```sql
CREATE TABLE document_sequences (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id       BIGINT UNSIGNED NOT NULL,
  document_type   VARCHAR(60) NOT NULL,       -- invoice | credit_note | debit_note | work_order | booking | receipt | expense | journal_entry
  fiscal_year     SMALLINT UNSIGNED NOT NULL,
  branch_id       BIGINT UNSIGNED NULL,
  branch_scope_id BIGINT UNSIGNED GENERATED ALWAYS AS (IFNULL(branch_id, 0)) STORED,
  prefix          VARCHAR(20) NOT NULL DEFAULT '',
  next_number     BIGINT UNSIGNED NOT NULL DEFAULT 1,
  padding         TINYINT UNSIGNED NOT NULL DEFAULT 6,
  created_at      DATETIME(6) NOT NULL,
  updated_at      DATETIME(6) NULL,
  UNIQUE KEY uq_ds_tenant_id (tenant_id, id),
  UNIQUE KEY uq_ds_scope (tenant_id, document_type, fiscal_year, branch_scope_id),
  KEY idx_ds_branch (tenant_id, branch_id),
  CONSTRAINT fk_ds_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ds_branch FOREIGN KEY (tenant_id, branch_id) REFERENCES branches (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_ds_next CHECK (next_number > 0),
  CONSTRAINT chk_ds_padding CHECK (padding BETWEEN 1 AND 12)
);
```

> **لا يُحذف صف** بعد استخدامه. إعادة الترقيم من بداية السنة المالية تُنشئ صفًا جديدًا بـ `fiscal_year` مختلف.

---

## 2. الجزء الثاني — الصلاحيات والموظفون

**الهدف:** RBAC بنطاق فرع + الموظفون والفنيون والمهارات.
**علاقته بالمشروع:** كل قرار وصول في النظام يمر من هنا؛ وكل إسناد عمل في الأجزاء التالية يعتمد على `employees` و`technician_profiles`.

### 2.1 التحكم في الوصول

#### `permissions`

> كتالوج عام (لا `tenant_id`). يُزرع من الكود بأمر `permissions:sync` — لا يُعدَّل يدويًا من الواجهة.

```bash
php artisan make:model Permission -mfs
```

```sql
CREATE TABLE permissions (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code        VARCHAR(150) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  module      VARCHAR(80) NOT NULL,
  name        VARCHAR(150) NOT NULL,
  description VARCHAR(255) NULL,
  created_at  DATETIME(6) NULL,
  updated_at  DATETIME(6) NULL,
  UNIQUE KEY uq_permissions_code (code),
  KEY idx_permissions_module (module)
);
```

#### `roles`

```bash
php artisan make:model Role -mfs
```

```sql
CREATE TABLE roles (
  id                        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id                 BIGINT UNSIGNED NOT NULL,
  public_id                 CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  code                      VARCHAR(100) NOT NULL,
  name                      VARCHAR(150) NOT NULL,
  description               TEXT NULL,
  is_system                 TINYINT(1) NOT NULL DEFAULT 0,
  is_active                 TINYINT(1) NOT NULL DEFAULT 1,
  created_by_membership_id  BIGINT UNSIGNED NULL,
  created_at                DATETIME(6) NULL,
  updated_at                DATETIME(6) NULL,
  deleted_at                DATETIME(6) NULL,
  code_active               VARCHAR(100) GENERATED ALWAYS AS (IF(deleted_at IS NULL, code, NULL)) STORED,
  UNIQUE KEY uq_roles_tenant_id (tenant_id, id),
  UNIQUE KEY uq_roles_public_id (tenant_id, public_id),
  UNIQUE KEY uq_roles_tenant_code (tenant_id, code_active),
  KEY idx_roles_membership (tenant_id, created_by_membership_id),
  KEY idx_roles_active (tenant_id, is_active),
  CONSTRAINT fk_roles_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_roles_created_by FOREIGN KEY (tenant_id, created_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `role_permissions`

```bash
php artisan make:model RolePermission -mfs
```

```sql
CREATE TABLE role_permissions (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id     BIGINT UNSIGNED NOT NULL,
  role_id       BIGINT UNSIGNED NOT NULL,
  permission_id BIGINT UNSIGNED NOT NULL,
  created_at    DATETIME(6) NULL,
  UNIQUE KEY uq_role_permissions (tenant_id, role_id, permission_id),
  KEY idx_rp_permission (tenant_id, permission_id),
  CONSTRAINT fk_rp_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_rp_role FOREIGN KEY (tenant_id, role_id) REFERENCES roles (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_rp_permission FOREIGN KEY (permission_id) REFERENCES permissions (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `membership_role_assignments`

> `scope_branch_id` المولّد يحل مشكلة NULL في الـ unique index (MySQL يعتبر NULLs متمايزة).

```bash
php artisan make:model MembershipRoleAssignment -mfs
```

```sql
CREATE TABLE membership_role_assignments (
  id                        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id                 BIGINT UNSIGNED NOT NULL,
  tenant_membership_id      BIGINT UNSIGNED NOT NULL,
  role_id                   BIGINT UNSIGNED NOT NULL,
  scope_type                VARCHAR(20) NOT NULL,       -- TENANT | BRANCH
  branch_id                 BIGINT UNSIGNED NULL,
  scope_branch_id           BIGINT UNSIGNED GENERATED ALWAYS AS (IFNULL(branch_id, 0)) STORED,
  assigned_by_membership_id BIGINT UNSIGNED NULL,
  starts_at                 DATETIME(6) NULL,
  expires_at                DATETIME(6) NULL,
  revoked_at                DATETIME(6) NULL,
  created_at                DATETIME(6) NOT NULL,
  updated_at                DATETIME(6) NULL,
  UNIQUE KEY uq_mra_scope (tenant_id, tenant_membership_id, role_id, scope_type, scope_branch_id),
  KEY idx_mra_membership (tenant_id, tenant_membership_id),
  KEY idx_mra_role (tenant_id, role_id),
  KEY idx_mra_branch (tenant_id, branch_id),
  KEY idx_mra_validity (tenant_id, revoked_at, expires_at),
  CONSTRAINT fk_mra_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_mra_membership FOREIGN KEY (tenant_id, tenant_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_mra_role FOREIGN KEY (tenant_id, role_id) REFERENCES roles (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_mra_branch FOREIGN KEY (tenant_id, branch_id) REFERENCES branches (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_mra_assigned_by FOREIGN KEY (tenant_id, assigned_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_mra_scope CHECK (
      (scope_type = 'TENANT' AND branch_id IS NULL) OR
      (scope_type = 'BRANCH' AND branch_id IS NOT NULL)
  ),
  CONSTRAINT chk_mra_dates CHECK (expires_at IS NULL OR starts_at IS NULL OR expires_at > starts_at)
);
```

#### `platform_roles`

> خاصة بفريق FieldOps — لا `tenant_id`.

```bash
php artisan make:model PlatformRole -mfs
```

```sql
CREATE TABLE platform_roles (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code        VARCHAR(100) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  name        VARCHAR(150) NOT NULL,
  description TEXT NULL,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  created_at  DATETIME(6) NULL,
  updated_at  DATETIME(6) NULL,
  UNIQUE KEY uq_platform_roles_code (code)
);
```

#### `platform_permissions`

```bash
php artisan make:model PlatformPermission -mfs
```

```sql
CREATE TABLE platform_permissions (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code        VARCHAR(150) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  module      VARCHAR(80) NOT NULL,
  name        VARCHAR(150) NOT NULL,
  description VARCHAR(255) NULL,
  created_at  DATETIME(6) NULL,
  updated_at  DATETIME(6) NULL,
  UNIQUE KEY uq_platform_permissions_code (code),
  KEY idx_platform_permissions_module (module)
);
```

#### `platform_role_permissions`

```bash
php artisan make:model PlatformRolePermission -mfs
```

```sql
CREATE TABLE platform_role_permissions (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  role_id       BIGINT UNSIGNED NOT NULL,
  permission_id BIGINT UNSIGNED NOT NULL,
  created_at    DATETIME(6) NULL,
  UNIQUE KEY uq_prp (role_id, permission_id),
  KEY idx_prp_permission (permission_id),
  CONSTRAINT fk_prp_role FOREIGN KEY (role_id) REFERENCES platform_roles (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_prp_permission FOREIGN KEY (permission_id) REFERENCES platform_permissions (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `platform_user_roles`

```bash
php artisan make:model PlatformUserRole -mfs
```

```sql
CREATE TABLE platform_user_roles (
  id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id             BIGINT UNSIGNED NOT NULL,
  role_id             BIGINT UNSIGNED NOT NULL,
  assigned_by_user_id BIGINT UNSIGNED NULL,
  created_at          DATETIME(6) NULL,
  UNIQUE KEY uq_pur (user_id, role_id),
  KEY idx_pur_role (role_id),
  CONSTRAINT fk_pur_user FOREIGN KEY (user_id) REFERENCES users (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_pur_role FOREIGN KEY (role_id) REFERENCES platform_roles (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_pur_assigned_by FOREIGN KEY (assigned_by_user_id) REFERENCES users (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

---

### 2.2 الموظفون والفنيون

#### `employees`

> الموظف ليس بالضرورة مستخدمًا للنظام. `tenant_membership_id` يربط الحساب إن وُجد.

```bash
php artisan make:model Employee -mfs
```

```sql
CREATE TABLE employees (
  id                   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id            BIGINT UNSIGNED NOT NULL,
  public_id            CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  tenant_membership_id BIGINT UNSIGNED NULL,
  employee_code        VARCHAR(40) NOT NULL,
  first_name           VARCHAR(100) NOT NULL,
  last_name            VARCHAR(100) NOT NULL,
  display_name         VARCHAR(150) NULL,
  job_title            VARCHAR(120) NULL,
  employment_type      VARCHAR(30) NOT NULL,   -- FULL_TIME | PART_TIME | CONTRACTOR | TEMPORARY
  hire_date            DATE NULL,
  termination_date     DATE NULL,
  manager_employee_id  BIGINT UNSIGNED NULL,
  status               VARCHAR(30) NOT NULL DEFAULT 'ACTIVE',  -- ACTIVE | INACTIVE | SUSPENDED | TERMINATED
  notes                TEXT NULL,
  created_at           DATETIME(6) NOT NULL,
  updated_at           DATETIME(6) NULL,
  deleted_at           DATETIME(6) NULL,
  employee_code_active VARCHAR(40) GENERATED ALWAYS AS (IF(deleted_at IS NULL, employee_code, NULL)) STORED,
  UNIQUE KEY uq_employees_tenant_id (tenant_id, id),
  UNIQUE KEY uq_employees_public_id (tenant_id, public_id),
  UNIQUE KEY uq_employees_code (tenant_id, employee_code_active),
  UNIQUE KEY uq_employees_membership (tenant_id, tenant_membership_id),
  KEY idx_employees_status (tenant_id, status),
  KEY idx_employees_name (tenant_id, first_name, last_name),
  KEY idx_employees_manager (tenant_id, manager_employee_id),
  CONSTRAINT fk_employees_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_employees_membership FOREIGN KEY (tenant_id, tenant_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_employees_manager FOREIGN KEY (tenant_id, manager_employee_id)
      REFERENCES employees (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_employees_dates CHECK (termination_date IS NULL OR hire_date IS NULL OR termination_date >= hire_date)
);
```

> `UNIQUE (tenant_id, tenant_membership_id)` مع NULL: MySQL يسمح بعدة صفوف بـ NULL، وهو المطلوب للموظفين بلا حساب.

#### `employee_branch_assignments`

> المكان الذي **يعمل** فيه الموظف (تشغيلي). الفروع التي **يصل** إليها حسابه في `membership_branches`.

```bash
php artisan make:model EmployeeBranchAssignment -mfs
```

```sql
CREATE TABLE employee_branch_assignments (
  id                        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id                 BIGINT UNSIGNED NOT NULL,
  employee_id               BIGINT UNSIGNED NOT NULL,
  branch_id                 BIGINT UNSIGNED NOT NULL,
  is_primary                TINYINT(1) NOT NULL DEFAULT 0,
  effective_from            DATE NOT NULL,
  effective_until           DATE NULL,
  assignment_note           VARCHAR(255) NULL,
  assigned_by_membership_id BIGINT UNSIGNED NULL,
  created_at                DATETIME(6) NOT NULL,
  updated_at                DATETIME(6) NULL,
  UNIQUE KEY uq_eba (tenant_id, employee_id, branch_id, effective_from),
  KEY idx_eba_employee (tenant_id, employee_id),
  KEY idx_eba_branch (tenant_id, branch_id),
  KEY idx_eba_primary (tenant_id, employee_id, is_primary),
  CONSTRAINT fk_eba_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_eba_employee FOREIGN KEY (tenant_id, employee_id) REFERENCES employees (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_eba_branch FOREIGN KEY (tenant_id, branch_id) REFERENCES branches (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_eba_assigned_by FOREIGN KEY (tenant_id, assigned_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_eba_dates CHECK (effective_until IS NULL OR effective_until >= effective_from)
);
```

> "فرع أساسي واحد فعال" لا يمكن فرضه بـ unique index (لأن الفعالية زمنية) — يُفرض في Service داخل transaction.

#### `technician_profiles`

```bash
php artisan make:model TechnicianProfile -mfs
```

```sql
CREATE TABLE technician_profiles (
  id                      BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id               BIGINT UNSIGNED NOT NULL,
  employee_id             BIGINT UNSIGNED NOT NULL,
  technician_code         VARCHAR(40) NOT NULL,
  can_receive_assignments TINYINT(1) NOT NULL DEFAULT 1,
  availability_status     VARCHAR(30) NOT NULL DEFAULT 'AVAILABLE',
                          -- AVAILABLE | BUSY | UNAVAILABLE | ON_LEAVE | SUSPENDED
  max_open_jobs           SMALLINT UNSIGNED NOT NULL DEFAULT 5,
  service_radius_km       DECIMAL(8,2) NULL,
  notes                   TEXT NULL,
  created_at              DATETIME(6) NOT NULL,
  updated_at              DATETIME(6) NULL,
  deleted_at              DATETIME(6) NULL,
  technician_code_active  VARCHAR(40) GENERATED ALWAYS AS (IF(deleted_at IS NULL, technician_code, NULL)) STORED,
  UNIQUE KEY uq_tp_tenant_id (tenant_id, id),
  UNIQUE KEY uq_tp_employee (tenant_id, employee_id),
  UNIQUE KEY uq_tp_code (tenant_id, technician_code_active),
  KEY idx_tp_availability (tenant_id, availability_status, can_receive_assignments),
  CONSTRAINT fk_tp_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_tp_employee FOREIGN KEY (tenant_id, employee_id) REFERENCES employees (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `skills`

```bash
php artisan make:model Skill -mfs
```

```sql
CREATE TABLE skills (
  id                     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id              BIGINT UNSIGNED NOT NULL,
  public_id              CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  global_skill_id        BIGINT UNSIGNED NULL,
  code                   VARCHAR(60) NOT NULL,
  name                   VARCHAR(150) NOT NULL,
  category               VARCHAR(100) NULL,
  description            TEXT NULL,
  requires_certification TINYINT(1) NOT NULL DEFAULT 0,
  is_active              TINYINT(1) NOT NULL DEFAULT 1,
  created_at             DATETIME(6) NOT NULL,
  updated_at             DATETIME(6) NULL,
  deleted_at             DATETIME(6) NULL,
  code_active            VARCHAR(60) GENERATED ALWAYS AS (IF(deleted_at IS NULL, code, NULL)) STORED,
  UNIQUE KEY uq_skills_tenant_id (tenant_id, id),
  UNIQUE KEY uq_skills_public_id (tenant_id, public_id),
  UNIQUE KEY uq_skills_code (tenant_id, code_active),
  KEY idx_skills_global (global_skill_id),
  KEY idx_skills_category (tenant_id, category),
  KEY idx_skills_active (tenant_id, is_active),
  CONSTRAINT fk_skills_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_skills_global FOREIGN KEY (global_skill_id) REFERENCES global_skills (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `specialties`

```bash
php artisan make:model Specialty -mfs
```

```sql
CREATE TABLE specialties (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id   BIGINT UNSIGNED NOT NULL,
  public_id   CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  code        VARCHAR(60) NOT NULL,
  name        VARCHAR(150) NOT NULL,
  description TEXT NULL,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  created_at  DATETIME(6) NOT NULL,
  updated_at  DATETIME(6) NULL,
  deleted_at  DATETIME(6) NULL,
  code_active VARCHAR(60) GENERATED ALWAYS AS (IF(deleted_at IS NULL, code, NULL)) STORED,
  UNIQUE KEY uq_specialties_tenant_id (tenant_id, id),
  UNIQUE KEY uq_specialties_public_id (tenant_id, public_id),
  UNIQUE KEY uq_specialties_code (tenant_id, code_active),
  KEY idx_specialties_active (tenant_id, is_active),
  CONSTRAINT fk_specialties_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `employee_skills`

```bash
php artisan make:model EmployeeSkill -mfs
```

```sql
CREATE TABLE employee_skills (
  id                       BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id                BIGINT UNSIGNED NOT NULL,
  employee_id              BIGINT UNSIGNED NOT NULL,
  skill_id                 BIGINT UNSIGNED NOT NULL,
  proficiency_level        VARCHAR(30) NOT NULL,   -- BEGINNER | INTERMEDIATE | ADVANCED | EXPERT
  experience_months        SMALLINT UNSIGNED NULL,
  is_verified              TINYINT(1) NOT NULL DEFAULT 0,
  verified_by_employee_id  BIGINT UNSIGNED NULL,
  verified_at              DATETIME(6) NULL,
  valid_until              DATE NULL,
  notes                    TEXT NULL,
  created_at               DATETIME(6) NOT NULL,
  updated_at               DATETIME(6) NULL,
  UNIQUE KEY uq_employee_skills (tenant_id, employee_id, skill_id),
  KEY idx_es_skill (tenant_id, skill_id),
  KEY idx_es_level (tenant_id, proficiency_level),
  KEY idx_es_verified (tenant_id, is_verified),
  KEY idx_es_verified_by (tenant_id, verified_by_employee_id),
  CONSTRAINT fk_es_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_es_employee FOREIGN KEY (tenant_id, employee_id) REFERENCES employees (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_es_skill FOREIGN KEY (tenant_id, skill_id) REFERENCES skills (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_es_verified_by FOREIGN KEY (tenant_id, verified_by_employee_id)
      REFERENCES employees (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_es_verified CHECK (
      (is_verified = 0 AND verified_at IS NULL) OR
      (is_verified = 1 AND verified_at IS NOT NULL AND verified_by_employee_id IS NOT NULL)
  )
);
```

#### `employee_specialties`

```bash
php artisan make:model EmployeeSpecialty -mfs
```

```sql
CREATE TABLE employee_specialties (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id         BIGINT UNSIGNED NOT NULL,
  employee_id       BIGINT UNSIGNED NOT NULL,
  specialty_id      BIGINT UNSIGNED NOT NULL,
  proficiency_level VARCHAR(30) NOT NULL,
  is_primary        TINYINT(1) NOT NULL DEFAULT 0,
  created_at        DATETIME(6) NOT NULL,
  updated_at        DATETIME(6) NULL,
  UNIQUE KEY uq_employee_specialties (tenant_id, employee_id, specialty_id),
  KEY idx_esp_specialty (tenant_id, specialty_id),
  KEY idx_esp_primary (tenant_id, employee_id, is_primary),
  CONSTRAINT fk_esp_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_esp_employee FOREIGN KEY (tenant_id, employee_id) REFERENCES employees (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_esp_specialty FOREIGN KEY (tenant_id, specialty_id) REFERENCES specialties (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `employee_certifications`

```bash
php artisan make:model EmployeeCertification -mfs
```

```sql
CREATE TABLE employee_certifications (
  id                        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id                 BIGINT UNSIGNED NOT NULL,
  employee_id               BIGINT UNSIGNED NOT NULL,
  certification_name        VARCHAR(180) NOT NULL,
  issuing_authority         VARCHAR(180) NULL,
  certificate_number        VARCHAR(100) NULL,
  issued_at                 DATE NULL,
  expires_at                DATE NULL,
  verification_status       VARCHAR(30) NOT NULL DEFAULT 'PENDING',
                            -- PENDING | VERIFIED | REJECTED | EXPIRED
  notes                     TEXT NULL,
  created_by_membership_id  BIGINT UNSIGNED NULL,
  created_at                DATETIME(6) NOT NULL,
  updated_at                DATETIME(6) NULL,
  KEY idx_ec_employee (tenant_id, employee_id),
  KEY idx_ec_expiry (tenant_id, expires_at),
  KEY idx_ec_status (tenant_id, verification_status),
  CONSTRAINT fk_ec_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ec_employee FOREIGN KEY (tenant_id, employee_id) REFERENCES employees (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ec_created_by FOREIGN KEY (tenant_id, created_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_ec_dates CHECK (expires_at IS NULL OR issued_at IS NULL OR expires_at >= issued_at)
);
```

---

## 3. الجزء الثالث — الورديات والحضور

**الهدف:** أربع طبقات منفصلة (Template → Schedule → Assignment → Attendance) تمنع تغيّر التاريخ عند تعديل التعريف.
**علاقته بالمشروع:** كل ساعة عمل وتكلفة عمالة في أوامر العمل والفواتير تعتمد على هذه السجلات.

### 3.1 الورديات

#### `shift_templates`

```bash
php artisan make:model ShiftTemplate -mfs
```

```sql
CREATE TABLE shift_templates (
  id                   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id            BIGINT UNSIGNED NOT NULL,
  public_id            CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  branch_id            BIGINT UNSIGNED NULL,
  code                 VARCHAR(50) NOT NULL,
  name                 VARCHAR(120) NOT NULL,
  start_time           TIME NOT NULL,
  end_time             TIME NOT NULL,
  crosses_midnight     TINYINT(1) NOT NULL DEFAULT 0,
  planned_break_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  is_active            TINYINT(1) NOT NULL DEFAULT 1,
  description          VARCHAR(255) NULL,
  created_at           DATETIME(6) NOT NULL,
  updated_at           DATETIME(6) NULL,
  deleted_at           DATETIME(6) NULL,
  code_active          VARCHAR(50) GENERATED ALWAYS AS (IF(deleted_at IS NULL, code, NULL)) STORED,
  UNIQUE KEY uq_st_tenant_id (tenant_id, id),
  UNIQUE KEY uq_st_public_id (tenant_id, public_id),
  UNIQUE KEY uq_st_code (tenant_id, code_active),
  KEY idx_st_branch (tenant_id, branch_id, is_active),
  CONSTRAINT fk_st_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_st_branch FOREIGN KEY (tenant_id, branch_id) REFERENCES branches (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_st_crosses CHECK (crosses_midnight = 1 OR end_time > start_time)
);
```

> `branch_id = NULL` = وردية عامة للشركة. `start_time`/`end_time` بالتوقيت المحلي للشركة، والتحويل إلى UTC يحدث عند إنشاء `shift_assignments` فقط.

#### `work_schedule_templates`

```bash
php artisan make:model WorkScheduleTemplate -mfs
```

```sql
CREATE TABLE work_schedule_templates (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id   BIGINT UNSIGNED NOT NULL,
  public_id   CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  code        VARCHAR(50) NOT NULL,
  name        VARCHAR(150) NOT NULL,
  description TEXT NULL,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  created_at  DATETIME(6) NOT NULL,
  updated_at  DATETIME(6) NULL,
  deleted_at  DATETIME(6) NULL,
  code_active VARCHAR(50) GENERATED ALWAYS AS (IF(deleted_at IS NULL, code, NULL)) STORED,
  UNIQUE KEY uq_wst_tenant_id (tenant_id, id),
  UNIQUE KEY uq_wst_public_id (tenant_id, public_id),
  UNIQUE KEY uq_wst_code (tenant_id, code_active),
  CONSTRAINT fk_wst_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `work_schedule_template_days`

> `day_of_week`: 1=Monday … 7=Sunday. `sequence_number` يسمح بأكثر من وردية في اليوم.

```bash
php artisan make:model WorkScheduleTemplateDay -mfs
```

```sql
CREATE TABLE work_schedule_template_days (
  id                        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id                 BIGINT UNSIGNED NOT NULL,
  work_schedule_template_id BIGINT UNSIGNED NOT NULL,
  day_of_week               TINYINT UNSIGNED NOT NULL,
  shift_template_id         BIGINT UNSIGNED NOT NULL,
  sequence_number           TINYINT UNSIGNED NOT NULL DEFAULT 1,
  is_working_day            TINYINT(1) NOT NULL DEFAULT 1,
  created_at                DATETIME(6) NOT NULL,
  UNIQUE KEY uq_wstd (tenant_id, work_schedule_template_id, day_of_week, sequence_number),
  KEY idx_wstd_shift (tenant_id, shift_template_id),
  CONSTRAINT fk_wstd_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_wstd_template FOREIGN KEY (tenant_id, work_schedule_template_id)
      REFERENCES work_schedule_templates (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_wstd_shift FOREIGN KEY (tenant_id, shift_template_id)
      REFERENCES shift_templates (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_wstd_dow CHECK (day_of_week BETWEEN 1 AND 7)
);
```

#### `employee_work_schedules`

```bash
php artisan make:model EmployeeWorkSchedule -mfs
```

```sql
CREATE TABLE employee_work_schedules (
  id                        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id                 BIGINT UNSIGNED NOT NULL,
  employee_id               BIGINT UNSIGNED NOT NULL,
  work_schedule_template_id BIGINT UNSIGNED NOT NULL,
  branch_id                 BIGINT UNSIGNED NOT NULL,
  effective_from            DATE NOT NULL,
  effective_until           DATE NULL,
  assigned_by_membership_id BIGINT UNSIGNED NULL,
  created_at                DATETIME(6) NOT NULL,
  updated_at                DATETIME(6) NULL,
  UNIQUE KEY uq_ews_tenant_id (tenant_id, id),
  KEY idx_ews_employee (tenant_id, employee_id, effective_from, effective_until),
  KEY idx_ews_branch (tenant_id, branch_id),
  CONSTRAINT fk_ews_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ews_employee FOREIGN KEY (tenant_id, employee_id) REFERENCES employees (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ews_template FOREIGN KEY (tenant_id, work_schedule_template_id)
      REFERENCES work_schedule_templates (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ews_branch FOREIGN KEY (tenant_id, branch_id) REFERENCES branches (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ews_assigned_by FOREIGN KEY (tenant_id, assigned_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_ews_dates CHECK (effective_until IS NULL OR effective_until >= effective_from)
);
```

#### `shift_assignments`

> **Snapshot** للوقت: UTC + المحلي + المنطقة الزمنية. هذا ما تمنع به التقارير التاريخية التغيّر.

```bash
php artisan make:model ShiftAssignment -mfs
```

```sql
CREATE TABLE shift_assignments (
  id                        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id                 BIGINT UNSIGNED NOT NULL,
  public_id                 CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  employee_id               BIGINT UNSIGNED NOT NULL,
  branch_id                 BIGINT UNSIGNED NOT NULL,
  shift_template_id         BIGINT UNSIGNED NULL,
  employee_work_schedule_id BIGINT UNSIGNED NULL,
  shift_date                DATE NOT NULL,
  timezone                  VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'Africa/Cairo',
  local_start_at            DATETIME NOT NULL,
  local_end_at              DATETIME NOT NULL,
  scheduled_start_at        DATETIME(6) NOT NULL,
  scheduled_end_at          DATETIME(6) NOT NULL,
  planned_break_minutes     SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  status                    VARCHAR(30) NOT NULL DEFAULT 'SCHEDULED',
                            -- SCHEDULED | CONFIRMED | CANCELLED | COMPLETED
  assigned_by_membership_id BIGINT UNSIGNED NULL,
  assigned_at               DATETIME(6) NULL,
  notes                     VARCHAR(255) NULL,
  created_at                DATETIME(6) NOT NULL,
  updated_at                DATETIME(6) NULL,
  UNIQUE KEY uq_sa_tenant_id (tenant_id, id),
  UNIQUE KEY uq_sa_public_id (tenant_id, public_id),
  KEY idx_sa_employee (tenant_id, employee_id, shift_date),
  KEY idx_sa_branch (tenant_id, branch_id, shift_date),
  KEY idx_sa_status (tenant_id, status),
  KEY idx_sa_start (tenant_id, scheduled_start_at),
  CONSTRAINT fk_sa_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sa_employee FOREIGN KEY (tenant_id, employee_id) REFERENCES employees (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sa_branch FOREIGN KEY (tenant_id, branch_id) REFERENCES branches (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sa_template FOREIGN KEY (tenant_id, shift_template_id)
      REFERENCES shift_templates (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sa_ews FOREIGN KEY (tenant_id, employee_work_schedule_id)
      REFERENCES employee_work_schedules (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sa_assigned_by FOREIGN KEY (tenant_id, assigned_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_sa_window CHECK (scheduled_end_at > scheduled_start_at)
);
```

> **منع تداخل الورديات** لا يمكن فرضه بـ constraint في MySQL. يُفرض في `ShiftAssignmentService` داخل transaction مع `SELECT ... FOR UPDATE` على `(employee_id, shift_date)`، ويُغطى باختبارات.

---

### 3.2 سياسات الحضور

#### `attendance_policies`

```bash
php artisan make:model AttendancePolicy -mfs
```

```sql
CREATE TABLE attendance_policies (
  id                          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id                   BIGINT UNSIGNED NOT NULL,
  public_id                   CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  code                        VARCHAR(50) NOT NULL,
  name                        VARCHAR(150) NOT NULL,
  grace_period_minutes        SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  early_check_in_minutes      SMALLINT UNSIGNED NOT NULL DEFAULT 30,
  late_after_minutes          SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  allow_offline_attendance    TINYINT(1) NOT NULL DEFAULT 1,
  max_offline_age_minutes     INT UNSIGNED NULL,
  require_location            TINYINT(1) NOT NULL DEFAULT 0,
  max_location_accuracy_meters DECIMAL(8,2) NULL,
  auto_close_missing_checkout TINYINT(1) NOT NULL DEFAULT 0,
  is_active                   TINYINT(1) NOT NULL DEFAULT 1,
  created_at                  DATETIME(6) NOT NULL,
  updated_at                  DATETIME(6) NULL,
  code_active                 VARCHAR(50) GENERATED ALWAYS AS (IF(deleted_at IS NULL, code, NULL)) STORED,
  deleted_at                  DATETIME(6) NULL,
  UNIQUE KEY uq_ap_tenant_id (tenant_id, id),
  UNIQUE KEY uq_ap_public_id (tenant_id, public_id),
  UNIQUE KEY uq_ap_code (tenant_id, code_active),
  KEY idx_ap_active (tenant_id, is_active),
  CONSTRAINT fk_ap_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `attendance_policy_assignments`

> الأولوية عند التعارض: Employee → Branch → Tenant Default. `branch_id` و`employee_id` لا يكونان معًا غير فارغين.

```bash
php artisan make:model AttendancePolicyAssignment -mfs
```

```sql
CREATE TABLE attendance_policy_assignments (
  id                   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id            BIGINT UNSIGNED NOT NULL,
  attendance_policy_id BIGINT UNSIGNED NOT NULL,
  branch_id            BIGINT UNSIGNED NULL,
  employee_id          BIGINT UNSIGNED NULL,
  effective_from       DATE NOT NULL,
  effective_until      DATE NULL,
  created_at           DATETIME(6) NOT NULL,
  updated_at           DATETIME(6) NULL,
  KEY idx_apa_branch (tenant_id, branch_id, effective_from),
  KEY idx_apa_employee (tenant_id, employee_id, effective_from),
  KEY idx_apa_policy (tenant_id, attendance_policy_id),
  CONSTRAINT fk_apa_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_apa_policy FOREIGN KEY (tenant_id, attendance_policy_id)
      REFERENCES attendance_policies (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_apa_branch FOREIGN KEY (tenant_id, branch_id) REFERENCES branches (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_apa_employee FOREIGN KEY (tenant_id, employee_id) REFERENCES employees (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_apa_target CHECK (branch_id IS NULL OR employee_id IS NULL),
  CONSTRAINT chk_apa_dates CHECK (effective_until IS NULL OR effective_until >= effective_from)
);
```

### 3.3 الحضور

#### `attendance_records`

> ملخص مشتق من الأحداث. `applied_attendance_policy_id` + `policy_snapshot` يثبّتان تفسير السجل تاريخيًا.

```bash
php artisan make:model AttendanceRecord -mfs
```

```sql
CREATE TABLE attendance_records (
  id                             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id                      BIGINT UNSIGNED NOT NULL,
  public_id                      CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  employee_id                    BIGINT UNSIGNED NOT NULL,
  shift_assignment_id            BIGINT UNSIGNED NOT NULL,
  attendance_date                DATE NOT NULL,
  attendance_status              VARCHAR(30) NOT NULL DEFAULT 'PENDING',
                                 -- PENDING | PRESENT | LATE | ABSENT | INCOMPLETE | REST_DAY | EXCUSED
  first_check_in_at              DATETIME(6) NULL,
  last_check_out_at              DATETIME(6) NULL,
  worked_minutes                 INT UNSIGNED NOT NULL DEFAULT 0,
  break_minutes                  INT UNSIGNED NOT NULL DEFAULT 0,
  late_minutes                   INT UNSIGNED NOT NULL DEFAULT 0,
  early_leave_minutes            INT UNSIGNED NOT NULL DEFAULT 0,
  overtime_minutes               INT UNSIGNED NOT NULL DEFAULT 0,
  validation_status              VARCHAR(30) NOT NULL DEFAULT 'PENDING',
                                 -- PENDING | VALIDATED | REQUIRES_REVIEW | REJECTED
  applied_attendance_policy_id   BIGINT UNSIGNED NULL,
  policy_snapshot                JSON NULL,
  calculated_at                  DATETIME(6) NULL,
  reviewed_by_membership_id      BIGINT UNSIGNED NULL,
  reviewed_at                    DATETIME(6) NULL,
  notes                          TEXT NULL,
  created_at                     DATETIME(6) NOT NULL,
  updated_at                     DATETIME(6) NULL,
  UNIQUE KEY uq_ar_tenant_id (tenant_id, id),
  UNIQUE KEY uq_ar_public_id (tenant_id, public_id),
  UNIQUE KEY uq_ar_shift (tenant_id, shift_assignment_id),
  KEY idx_ar_employee_date (tenant_id, employee_id, attendance_date),
  KEY idx_ar_date_status (tenant_id, attendance_date, attendance_status),
  KEY idx_ar_validation (tenant_id, validation_status),
  KEY idx_ar_policy (tenant_id, applied_attendance_policy_id),
  KEY idx_ar_reviewer (tenant_id, reviewed_by_membership_id),
  CONSTRAINT fk_ar_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ar_employee FOREIGN KEY (tenant_id, employee_id) REFERENCES employees (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ar_shift FOREIGN KEY (tenant_id, shift_assignment_id)
      REFERENCES shift_assignments (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ar_policy FOREIGN KEY (tenant_id, applied_attendance_policy_id)
      REFERENCES attendance_policies (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ar_reviewer FOREIGN KEY (tenant_id, reviewed_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `attendance_events`

> **لا يشير إلى `attendance_records`** (كسر الدايرة). الربط بـ `(employee_id, shift_assignment_id)`.

```bash
php artisan make:model AttendanceEvent -mfs
```

```sql
CREATE TABLE attendance_events (
  id                        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id                 BIGINT UNSIGNED NOT NULL,
  public_id                 CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  event_uuid                CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  employee_id               BIGINT UNSIGNED NOT NULL,
  shift_assignment_id       BIGINT UNSIGNED NULL,
  device_id                 BIGINT UNSIGNED NULL,
  sync_operation_id         BIGINT UNSIGNED NULL,
  event_type                VARCHAR(30) NOT NULL,   -- CHECK_IN | CHECK_OUT | BREAK_START | BREAK_END
  source                    VARCHAR(20) NOT NULL,   -- ONLINE | OFFLINE | MANUAL
  client_occurred_at        DATETIME(6) NULL,
  client_timezone           VARCHAR(64) NULL,
  client_utc_offset_minutes SMALLINT NULL,
  device_clock_offset_seconds INT NULL,
  server_received_at        DATETIME(6) NOT NULL,
  normalized_occurred_at    DATETIME(6) NULL,
  latitude                  DECIMAL(10,7) NULL,
  longitude                 DECIMAL(10,7) NULL,
  location_accuracy_meters  DECIMAL(8,2) NULL,
  validation_status         VARCHAR(30) NOT NULL DEFAULT 'PENDING',
                            -- PENDING | ACCEPTED | REJECTED | REQUIRES_REVIEW
  rejection_reason          VARCHAR(255) NULL,
  metadata                  JSON NULL,
  created_at                DATETIME(6) NOT NULL,
  updated_at                DATETIME(6) NULL,
  UNIQUE KEY uq_ae_tenant_id (tenant_id, id),
  UNIQUE KEY uq_ae_public_id (tenant_id, public_id),
  UNIQUE KEY uq_ae_event_uuid (tenant_id, event_uuid),
  KEY idx_ae_employee_received (tenant_id, employee_id, server_received_at),
  KEY idx_ae_employee_occurred (tenant_id, employee_id, normalized_occurred_at),
  KEY idx_ae_shift_type (tenant_id, shift_assignment_id, event_type),
  KEY idx_ae_validation (tenant_id, validation_status),
  KEY idx_ae_device (tenant_id, device_id),
  KEY idx_ae_sync_op (tenant_id, sync_operation_id),
  CONSTRAINT fk_ae_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ae_employee FOREIGN KEY (tenant_id, employee_id) REFERENCES employees (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ae_shift FOREIGN KEY (tenant_id, shift_assignment_id)
      REFERENCES shift_assignments (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ae_device FOREIGN KEY (tenant_id, device_id) REFERENCES devices (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ae_sync_op FOREIGN KEY (tenant_id, sync_operation_id)
      REFERENCES sync_operations (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

> **دورة إنشاء:** `devices` و`sync_operations` (الجزء 4) ← `attendance_events` ← `attendance_records` ← `attendance_exceptions` / `attendance_adjustments`. لذلك لزم أن يسبق الجزءُ 4 الجدولَ في ترتيب الـ migrations — راجع ترتيب التنفيذ عند التنفيذ الفعلي (انظر ملاحظة الجزء 4).

#### `attendance_exceptions`

```bash
php artisan make:model AttendanceException -mfs
```

```sql
CREATE TABLE attendance_exceptions (
  id                          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id                   BIGINT UNSIGNED NOT NULL,
  public_id                   CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  employee_id                 BIGINT UNSIGNED NOT NULL,
  attendance_record_id        BIGINT UNSIGNED NULL,
  attendance_event_id         BIGINT UNSIGNED NULL,
  shift_assignment_id         BIGINT UNSIGNED NULL,
  exception_code              VARCHAR(60) NOT NULL,
  severity                    VARCHAR(20) NOT NULL DEFAULT 'WARNING',  -- INFO | WARNING | CRITICAL
  description                 TEXT NULL,
  evidence                    JSON NULL,
  status                      VARCHAR(30) NOT NULL DEFAULT 'OPEN',     -- OPEN | IN_REVIEW | RESOLVED | WAIVED
  resolved_by_membership_id   BIGINT UNSIGNED NULL,
  resolution_note             TEXT NULL,
  resolved_at                 DATETIME(6) NULL,
  created_at                  DATETIME(6) NOT NULL,
  updated_at                  DATETIME(6) NULL,
  UNIQUE KEY uq_aex_tenant_id (tenant_id, id),
  UNIQUE KEY uq_aex_public_id (tenant_id, public_id),
  KEY idx_aex_employee (tenant_id, employee_id, status),
  KEY idx_aex_code (tenant_id, exception_code, status),
  KEY idx_aex_created (tenant_id, created_at),
  KEY idx_aex_record (tenant_id, attendance_record_id),
  KEY idx_aex_event (tenant_id, attendance_event_id),
  KEY idx_aex_shift (tenant_id, shift_assignment_id),
  CONSTRAINT fk_aex_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_aex_employee FOREIGN KEY (tenant_id, employee_id) REFERENCES employees (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_aex_record FOREIGN KEY (tenant_id, attendance_record_id)
      REFERENCES attendance_records (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_aex_event FOREIGN KEY (tenant_id, attendance_event_id)
      REFERENCES attendance_events (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_aex_shift FOREIGN KEY (tenant_id, shift_assignment_id)
      REFERENCES shift_assignments (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_aex_resolved_by FOREIGN KEY (tenant_id, resolved_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_aex_severity CHECK (severity IN ('INFO','WARNING','CRITICAL'))
);
```

#### `attendance_adjustments`

```bash
php artisan make:model AttendanceAdjustment -mfs
```

```sql
CREATE TABLE attendance_adjustments (
  id                         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id                  BIGINT UNSIGNED NOT NULL,
  public_id                  CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  attendance_record_id       BIGINT UNSIGNED NOT NULL,
  target_event_id            BIGINT UNSIGNED NULL,
  requested_by_membership_id BIGINT UNSIGNED NOT NULL,
  proposed_event_type        VARCHAR(30) NOT NULL,
  proposed_occurred_at       DATETIME(6) NOT NULL,
  original_snapshot          JSON NULL,
  reason                     TEXT NOT NULL,
  status                     VARCHAR(30) NOT NULL DEFAULT 'PENDING',
                             -- PENDING | APPROVED | REJECTED | CANCELLED
  reviewed_by_membership_id  BIGINT UNSIGNED NULL,
  reviewed_at                DATETIME(6) NULL,
  decision_note              TEXT NULL,
  resulting_event_id         BIGINT UNSIGNED NULL,
  created_at                 DATETIME(6) NOT NULL,
  updated_at                 DATETIME(6) NULL,
  UNIQUE KEY uq_aadj_tenant_id (tenant_id, id),
  UNIQUE KEY uq_aadj_public_id (tenant_id, public_id),
  KEY idx_aadj_record (tenant_id, attendance_record_id),
  KEY idx_aadj_status (tenant_id, status),
  KEY idx_aadj_requested_by (tenant_id, requested_by_membership_id),
  KEY idx_aadj_target (tenant_id, target_event_id),
  KEY idx_aadj_result (tenant_id, resulting_event_id),
  CONSTRAINT fk_aadj_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_aadj_record FOREIGN KEY (tenant_id, attendance_record_id)
      REFERENCES attendance_records (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_aadj_target FOREIGN KEY (tenant_id, target_event_id)
      REFERENCES attendance_events (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_aadj_requested_by FOREIGN KEY (tenant_id, requested_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_aadj_reviewed_by FOREIGN KEY (tenant_id, reviewed_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_aadj_result FOREIGN KEY (tenant_id, resulting_event_id)
      REFERENCES attendance_events (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_aadj_self_review CHECK (reviewed_by_membership_id IS NULL OR reviewed_by_membership_id <> requested_by_membership_id)
);
```

### 3.4 العطلات والإجازات

#### `holidays`

```bash
php artisan make:model Holiday -mfs
```

```sql
CREATE TABLE holidays (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id    BIGINT UNSIGNED NOT NULL,
  branch_id    BIGINT UNSIGNED NULL,
  name         VARCHAR(150) NOT NULL,
  holiday_date DATE NOT NULL,
  is_paid      TINYINT(1) NOT NULL DEFAULT 1,
  created_at   DATETIME(6) NOT NULL,
  updated_at   DATETIME(6) NULL,
  UNIQUE KEY uq_holidays (tenant_id, branch_id, holiday_date),
  KEY idx_holidays_date (tenant_id, holiday_date),
  CONSTRAINT fk_holidays_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_holidays_branch FOREIGN KEY (tenant_id, branch_id) REFERENCES branches (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `employee_leaves`

```bash
php artisan make:model EmployeeLeave -mfs
```

```sql
CREATE TABLE employee_leaves (
  id                        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id                 BIGINT UNSIGNED NOT NULL,
  public_id                 CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  employee_id               BIGINT UNSIGNED NOT NULL,
  leave_type                VARCHAR(30) NOT NULL,   -- ANNUAL | SICK | UNPAID | EMERGENCY
  starts_at                 DATETIME(6) NOT NULL,
  ends_at                   DATETIME(6) NOT NULL,
  status                    VARCHAR(30) NOT NULL DEFAULT 'PENDING',  -- PENDING | APPROVED | REJECTED | CANCELLED
  reason                    VARCHAR(255) NULL,
  approved_by_membership_id BIGINT UNSIGNED NULL,
  approved_at               DATETIME(6) NULL,
  created_at                DATETIME(6) NOT NULL,
  updated_at                DATETIME(6) NULL,
  UNIQUE KEY uq_el_tenant_id (tenant_id, id),
  UNIQUE KEY uq_el_public_id (tenant_id, public_id),
  KEY idx_el_employee (tenant_id, employee_id, starts_at),
  KEY idx_el_status (tenant_id, status),
  CONSTRAINT fk_el_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_el_employee FOREIGN KEY (tenant_id, employee_id) REFERENCES employees (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_el_approved_by FOREIGN KEY (tenant_id, approved_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_el_dates CHECK (ends_at >= starts_at)
);
```

---

## 4. الجزء الرابع — Offline / Sync

**الهدف:** جعل عمل الفني بلا إنترنت ممكنًا دون أن يصبح الجهاز مصدر حقيقة.
**علاقته بالمشروع:** كل حدث حضور أو زيارة أو استهلاك قطعة يأتي من هنا؛ وهو المدخل الوحيد للعمليات القادمة من التطبيق.

> **ترتيب تنفيذي:** هذا الجزء يُنشأ **قبل** `attendance_events` فعليًا (لأنه يشير إليه). أُبقي هنا بترتيب المجالات للقراءة فقط.

#### `devices`

```bash
php artisan make:model Device -mfs
```

```sql
CREATE TABLE devices (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id    BIGINT UNSIGNED NOT NULL,
  public_id    CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  user_id      BIGINT UNSIGNED NOT NULL,
  device_uuid  CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  device_name  VARCHAR(150) NULL,
  platform     VARCHAR(30) NULL,          -- ANDROID | IOS | WEB | PWA
  app_version  VARCHAR(50) NULL,
  os_version   VARCHAR(100) NULL,
  last_ip      VARCHAR(45) NULL,
  last_seen_at DATETIME(6) NULL,
  last_sync_at DATETIME(6) NULL,
  status       VARCHAR(30) NOT NULL DEFAULT 'ACTIVE',  -- ACTIVE | REVOKED | BLOCKED
  revoked_at   DATETIME(6) NULL,
  created_at   DATETIME(6) NOT NULL,
  updated_at   DATETIME(6) NULL,
  UNIQUE KEY uq_devices_tenant_id (tenant_id, id),
  UNIQUE KEY uq_devices_public_id (tenant_id, public_id),
  UNIQUE KEY uq_devices_uuid (tenant_id, device_uuid),
  KEY idx_devices_user (tenant_id, user_id),
  KEY idx_devices_status (tenant_id, status),
  KEY idx_devices_last_seen (tenant_id, last_seen_at),
  CONSTRAINT fk_devices_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_devices_user FOREIGN KEY (user_id) REFERENCES users (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

> لا يوجد `UNIQUE(device_uuid)` عالميًا: نفس الجهاز يمكن أن يعمل لشركتين (فني متعاقد).

#### `sync_batches`

```bash
php artisan make:model SyncBatch -mfs
```

```sql
CREATE TABLE sync_batches (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id       BIGINT UNSIGNED NOT NULL,
  public_id       CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  device_id       BIGINT UNSIGNED NOT NULL,
  user_id         BIGINT UNSIGNED NOT NULL,
  batch_uuid      CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  operation_count INT UNSIGNED NOT NULL DEFAULT 0,
  status          VARCHAR(30) NOT NULL,   -- RECEIVED | PROCESSING | PROCESSED | PARTIAL | FAILED
  received_at     DATETIME(6) NULL,
  processed_at    DATETIME(6) NULL,
  created_at      DATETIME(6) NOT NULL,
  updated_at      DATETIME(6) NULL,
  UNIQUE KEY uq_sb_tenant_id (tenant_id, id),
  UNIQUE KEY uq_sb_public_id (tenant_id, public_id),
  UNIQUE KEY uq_sb_batch_uuid (tenant_id, batch_uuid),
  KEY idx_sb_device (tenant_id, device_id, created_at),
  KEY idx_sb_status (tenant_id, status),
  CONSTRAINT fk_sb_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sb_device FOREIGN KEY (tenant_id, device_id) REFERENCES devices (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sb_user FOREIGN KEY (user_id) REFERENCES users (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `sync_operations`

> `result_payload` يضمن أن إعادة الإرسال تُرجع **نفس** النتيجة لا نتيجة محسوبة من جديد.

```bash
php artisan make:model SyncOperation -mfs
```

```sql
CREATE TABLE sync_operations (
  id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id          BIGINT UNSIGNED NOT NULL,
  public_id          CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  sync_batch_id      BIGINT UNSIGNED NOT NULL,
  device_id          BIGINT UNSIGNED NOT NULL,
  operation_uuid     CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  sequence_number    BIGINT UNSIGNED NOT NULL,
  entity_type        VARCHAR(100) NOT NULL,
  entity_public_id   CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  operation_type     VARCHAR(50) NOT NULL,   -- CREATE | UPDATE | DELETE | CHECK_IN | CHECK_OUT | ...
  payload            JSON NOT NULL,
  client_created_at  DATETIME(6) NULL,
  server_received_at DATETIME(6) NOT NULL,
  processed_at       DATETIME(6) NULL,
  status             VARCHAR(30) NOT NULL,   -- PENDING | PROCESSED | CONFLICT | REJECTED | DUPLICATE
  result_status      VARCHAR(30) NULL,       -- ACCEPTED | REQUIRES_REVIEW | REJECTED
  result_payload     JSON NULL,
  error_code         VARCHAR(100) NULL,
  error_message      TEXT NULL,
  attempts           TINYINT UNSIGNED NOT NULL DEFAULT 0,
  created_at         DATETIME(6) NOT NULL,
  updated_at         DATETIME(6) NULL,
  UNIQUE KEY uq_so_tenant_id (tenant_id, id),
  UNIQUE KEY uq_so_public_id (tenant_id, public_id),
  UNIQUE KEY uq_so_operation_uuid (tenant_id, operation_uuid),
  UNIQUE KEY uq_so_device_sequence (tenant_id, device_id, sequence_number),
  KEY idx_so_batch (tenant_id, sync_batch_id),
  KEY idx_so_entity (tenant_id, entity_type, entity_public_id),
  KEY idx_so_status (tenant_id, status),
  KEY idx_so_received (tenant_id, server_received_at),
  CONSTRAINT fk_so_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_so_batch FOREIGN KEY (tenant_id, sync_batch_id) REFERENCES sync_batches (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_so_device FOREIGN KEY (tenant_id, device_id) REFERENCES devices (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_so_sequence CHECK (sequence_number > 0)
);
```

#### `sync_conflicts`

```bash
php artisan make:model SyncConflict -mfs
```

```sql
CREATE TABLE sync_conflicts (
  id                   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id            BIGINT UNSIGNED NOT NULL,
  sync_operation_id    BIGINT UNSIGNED NOT NULL,
  entity_type          VARCHAR(100) NOT NULL,
  entity_public_id     CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  conflict_type        VARCHAR(100) NOT NULL,
  server_snapshot      JSON NULL,
  client_snapshot      JSON NULL,
  resolution_strategy  VARCHAR(50) NULL,   -- SERVER_WINS | CLIENT_WINS | MANUAL | MERGED
  resolved_by_user_id  BIGINT UNSIGNED NULL,
  resolved_at          DATETIME(6) NULL,
  status               VARCHAR(30) NOT NULL DEFAULT 'OPEN',  -- OPEN | RESOLVED | IGNORED
  created_at           DATETIME(6) NOT NULL,
  updated_at           DATETIME(6) NULL,
  UNIQUE KEY uq_sc_tenant_id (tenant_id, id),
  KEY idx_sc_operation (tenant_id, sync_operation_id),
  KEY idx_sc_entity (tenant_id, entity_type, entity_public_id),
  KEY idx_sc_status (tenant_id, status, created_at),
  KEY idx_sc_resolver (tenant_id, resolved_by_user_id),
  CONSTRAINT fk_sc_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sc_operation FOREIGN KEY (tenant_id, sync_operation_id)
      REFERENCES sync_operations (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sc_resolver FOREIGN KEY (resolved_by_user_id) REFERENCES users (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `sync_server_events`

> سجل تغييرات السيرفر الذي يقرأه الجهاز (delta pull). `sequence_number` متسلسل على مستوى الشركة.

```bash
php artisan make:model SyncServerEvent -mfs
```

```sql
CREATE TABLE sync_server_events (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id         BIGINT UNSIGNED NOT NULL,
  sequence_number   BIGINT UNSIGNED NOT NULL,
  entity_type       VARCHAR(100) NOT NULL,
  entity_public_id  CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  event_type        VARCHAR(100) NOT NULL,   -- CREATED | UPDATED | DELETED | STATUS_CHANGED
  payload           JSON NULL,
  created_at        DATETIME(6) NOT NULL,
  UNIQUE KEY uq_sse_tenant_seq (tenant_id, sequence_number),
  KEY idx_sse_entity (tenant_id, entity_type, entity_public_id),
  KEY idx_sse_created (tenant_id, created_at),
  CONSTRAINT fk_sse_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

> التخصيص المتسلسل يتم داخل transaction: `tenant_sync_counters` (عمود `last_sequence` على `tenant_settings` أو جدول منفصل). الأبسط: `UPDATE tenants ... SELECT last_insert` — لكن الأفضل جدول `sync_sequences (tenant_id PK, last_sequence)` يُضاف عند التنفيذ. لا يُحذف أي صف من هذا الجدول قبل عبور كل الأجهزة له؛ الحذف يتم بـ retention job على `created_at`.

#### `device_sync_cursors`

```bash
php artisan make:model DeviceSyncCursor -mfs
```

```sql
CREATE TABLE device_sync_cursors (
  id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id           BIGINT UNSIGNED NOT NULL,
  device_id           BIGINT UNSIGNED NOT NULL,
  resource_type       VARCHAR(100) NOT NULL,
  last_server_sequence BIGINT UNSIGNED NOT NULL DEFAULT 0,
  last_synced_at      DATETIME(6) NULL,
  created_at          DATETIME(6) NOT NULL,
  updated_at          DATETIME(6) NULL,
  UNIQUE KEY uq_dsc (tenant_id, device_id, resource_type),
  UNIQUE KEY uq_dsc_tenant_id (tenant_id, id),
  CONSTRAINT fk_dsc_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_dsc_device FOREIGN KEY (tenant_id, device_id) REFERENCES devices (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

---

## 5. الجزء الخامس — CRM والعملاء

**الهدف:** العميل ومواقعه وجهات اتصاله وتاريخ التعامل — الأساس الذي تُبنى عليه كل حجز وأمر عمل وفاتورة.

#### `customer_types`

```bash
php artisan make:model CustomerType -mfs
```

```sql
CREATE TABLE customer_types (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id   BIGINT UNSIGNED NOT NULL,
  code        VARCHAR(50) NOT NULL,
  name        VARCHAR(150) NOT NULL,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  created_at  DATETIME(6) NOT NULL,
  updated_at  DATETIME(6) NULL,
  deleted_at  DATETIME(6) NULL,
  code_active VARCHAR(50) GENERATED ALWAYS AS (IF(deleted_at IS NULL, code, NULL)) STORED,
  UNIQUE KEY uq_ct_tenant_id (tenant_id, id),
  UNIQUE KEY uq_ct_code (tenant_id, code_active),
  CONSTRAINT fk_ct_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `customers`

```bash
php artisan make:model Customer -mfs
```

```sql
CREATE TABLE customers (
  id                     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id              BIGINT UNSIGNED NOT NULL,
  public_id              CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  customer_type_id       BIGINT UNSIGNED NULL,
  kind                   VARCHAR(20) NOT NULL,   -- INDIVIDUAL | COMPANY | ENTITY
  name                   VARCHAR(200) NOT NULL,
  legal_name             VARCHAR(200) NULL,
  tax_registration_number VARCHAR(100) NULL,
  phone                  VARCHAR(30) NULL,
  email                  VARCHAR(190) NULL,
  national_id            VARCHAR(30) NULL,
  credit_limit           DECIMAL(19,4) NULL,
  payment_terms_days     SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  default_branch_id      BIGINT UNSIGNED NULL,
  status                 VARCHAR(30) NOT NULL DEFAULT 'ACTIVE',  -- ACTIVE | INACTIVE | BLOCKED
  notes                  TEXT NULL,
  created_at             DATETIME(6) NOT NULL,
  updated_at             DATETIME(6) NULL,
  deleted_at             DATETIME(6) NULL,
  UNIQUE KEY uq_customers_tenant_id (tenant_id, id),
  UNIQUE KEY uq_customers_public_id (tenant_id, public_id),
  KEY idx_customers_phone (tenant_id, phone),
  KEY idx_customers_email (tenant_id, email),
  KEY idx_customers_tax (tenant_id, tax_registration_number),
  KEY idx_customers_name (tenant_id, name),
  KEY idx_customers_status (tenant_id, status),
  KEY idx_customers_branch (tenant_id, default_branch_id),
  KEY idx_customers_type (tenant_id, customer_type_id),
  CONSTRAINT fk_customers_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_customers_type FOREIGN KEY (tenant_id, customer_type_id)
      REFERENCES customer_types (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_customers_branch FOREIGN KEY (tenant_id, default_branch_id)
      REFERENCES branches (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_customers_kind CHECK (kind IN ('INDIVIDUAL','COMPANY','ENTITY'))
);
```

> لا `UNIQUE` على `phone`/`email` لأن العميل قد يُسجَّل بهاتف مشترك؛ منع التكرار يتم بـ duplicate-check عند الإنشاء (بحث + تنبيه، ثم قرار المستخدم).

#### `customer_contacts`

```bash
php artisan make:model CustomerContact -mfs
```

```sql
CREATE TABLE customer_contacts (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id         BIGINT UNSIGNED NOT NULL,
  customer_id       BIGINT UNSIGNED NOT NULL,
  name              VARCHAR(150) NOT NULL,
  job_title         VARCHAR(120) NULL,
  phone             VARCHAR(30) NULL,
  email             VARCHAR(190) NULL,
  is_primary        TINYINT(1) NOT NULL DEFAULT 0,
  receives_notifications TINYINT(1) NOT NULL DEFAULT 1,
  notes             VARCHAR(255) NULL,
  created_at        DATETIME(6) NOT NULL,
  updated_at        DATETIME(6) NULL,
  deleted_at        DATETIME(6) NULL,
  KEY idx_cc_customer (tenant_id, customer_id),
  KEY idx_cc_phone (tenant_id, phone),
  CONSTRAINT fk_cc_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_cc_customer FOREIGN KEY (tenant_id, customer_id) REFERENCES customers (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

> "جهة اتصال رئيسية واحدة" تُفرض في Service (لا يمكن بـ unique index مع إمكانية وجود عدة غير رئيسية).

#### `customer_sites`

> موقع الخدمة: المكان الذي يذهب إليه الفني، مع بيانات وصول.

```bash
php artisan make:model CustomerSite -mfs
```

```sql
CREATE TABLE customer_sites (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id       BIGINT UNSIGNED NOT NULL,
  public_id       CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  customer_id     BIGINT UNSIGNED NOT NULL,
  branch_id       BIGINT UNSIGNED NULL,
  name            VARCHAR(150) NOT NULL,
  contact_name    VARCHAR(150) NULL,
  contact_phone   VARCHAR(30) NULL,
  country_id      BIGINT UNSIGNED NULL,
  city            VARCHAR(100) NULL,
  area            VARCHAR(100) NULL,
  address         TEXT NULL,
  building        VARCHAR(100) NULL,
  floor           VARCHAR(50) NULL,
  apartment       VARCHAR(50) NULL,
  latitude        DECIMAL(10,7) NULL,
  longitude       DECIMAL(10,7) NULL,
  access_notes    TEXT NULL,
  is_primary      TINYINT(1) NOT NULL DEFAULT 0,
  is_active       TINYINT(1) NOT NULL DEFAULT 1,
  created_at      DATETIME(6) NOT NULL,
  updated_at      DATETIME(6) NULL,
  deleted_at      DATETIME(6) NULL,
  UNIQUE KEY uq_cs_tenant_id (tenant_id, id),
  UNIQUE KEY uq_cs_public_id (tenant_id, public_id),
  KEY idx_cs_customer (tenant_id, customer_id, is_active),
  KEY idx_cs_branch (tenant_id, branch_id),
  KEY idx_cs_geo (tenant_id, latitude, longitude),
  CONSTRAINT fk_cs_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_cs_customer FOREIGN KEY (tenant_id, customer_id) REFERENCES customers (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_cs_branch FOREIGN KEY (tenant_id, branch_id) REFERENCES branches (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_cs_country FOREIGN KEY (country_id) REFERENCES countries (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `customer_addresses`

> عناوين الفوترة/المراسلات (مختلفة عن موقع الخدمة).

```bash
php artisan make:model CustomerAddress -mfs
```

```sql
CREATE TABLE customer_addresses (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id    BIGINT UNSIGNED NOT NULL,
  customer_id  BIGINT UNSIGNED NOT NULL,
  address_type VARCHAR(20) NOT NULL DEFAULT 'BILLING',  -- BILLING | SHIPPING | OTHER
  country_id   BIGINT UNSIGNED NULL,
  city         VARCHAR(100) NULL,
  area         VARCHAR(100) NULL,
  address      TEXT NOT NULL,
  postal_code  VARCHAR(20) NULL,
  is_default   TINYINT(1) NOT NULL DEFAULT 0,
  created_at   DATETIME(6) NOT NULL,
  updated_at   DATETIME(6) NULL,
  KEY idx_ca_customer (tenant_id, customer_id),
  CONSTRAINT fk_ca_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ca_customer FOREIGN KEY (tenant_id, customer_id) REFERENCES customers (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ca_country FOREIGN KEY (country_id) REFERENCES countries (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `customer_notes`

```bash
php artisan make:model CustomerNote -mfs
```

```sql
CREATE TABLE customer_notes (
  id                        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id                 BIGINT UNSIGNED NOT NULL,
  customer_id               BIGINT UNSIGNED NOT NULL,
  body                      TEXT NOT NULL,
  is_pinned                 TINYINT(1) NOT NULL DEFAULT 0,
  created_by_membership_id  BIGINT UNSIGNED NULL,
  created_at                DATETIME(6) NOT NULL,
  updated_at                DATETIME(6) NULL,
  deleted_at                DATETIME(6) NULL,
  KEY idx_cn_customer (tenant_id, customer_id, is_pinned),
  KEY idx_cn_author (tenant_id, created_by_membership_id),
  CONSTRAINT fk_cn_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_cn_customer FOREIGN KEY (tenant_id, customer_id) REFERENCES customers (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_cn_author FOREIGN KEY (tenant_id, created_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `customer_interactions`

> تايم لاين موحّد. `related_*` مرجع عام (بدون FK) لأن الحدث قد يشير إلى حجز أو أمر عمل أو فاتورة في أجزاء لاحقة.

```bash
php artisan make:model CustomerInteraction -mfs
```

```sql
CREATE TABLE customer_interactions (
  id                       BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id                BIGINT UNSIGNED NOT NULL,
  customer_id              BIGINT UNSIGNED NOT NULL,
  interaction_type         VARCHAR(30) NOT NULL,  -- CALL | EMAIL | WHATSAPP | VISIT | SMS | SYSTEM
  direction                VARCHAR(10) NULL,      -- INBOUND | OUTBOUND
  subject                  VARCHAR(255) NULL,
  body                     TEXT NULL,
  occurred_at              DATETIME(6) NOT NULL,
  related_type             VARCHAR(100) NULL,     -- booking | work_order | invoice
  related_public_id        CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NULL,
  created_by_membership_id BIGINT UNSIGNED NULL,
  created_at               DATETIME(6) NOT NULL,
  updated_at               DATETIME(6) NULL,
  KEY idx_ci_customer (tenant_id, customer_id, occurred_at),
  KEY idx_ci_type (tenant_id, interaction_type),
  KEY idx_ci_related (tenant_id, related_type, related_public_id),
  CONSTRAINT fk_ci_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ci_customer FOREIGN KEY (tenant_id, customer_id) REFERENCES customers (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ci_author FOREIGN KEY (tenant_id, created_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `customer_agreements`

```bash
php artisan make:model CustomerAgreement -mfs
```

```sql
CREATE TABLE customer_agreements (
  id                     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id              BIGINT UNSIGNED NOT NULL,
  public_id              CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  customer_id            BIGINT UNSIGNED NOT NULL,
  branch_id              BIGINT UNSIGNED NULL,
  agreement_number       VARCHAR(50) NOT NULL,
  title                  VARCHAR(200) NOT NULL,
  starts_on              DATE NOT NULL,
  ends_on                DATE NULL,
  status                 VARCHAR(30) NOT NULL DEFAULT 'DRAFT',
                         -- DRAFT | ACTIVE | EXPIRED | TERMINATED
  sla_response_hours     SMALLINT UNSIGNED NULL,
  sla_resolution_hours   SMALLINT UNSIGNED NULL,
  discount_percent       DECIMAL(9,6) NULL,
  payment_terms_days     SMALLINT UNSIGNED NULL,
  auto_renew             TINYINT(1) NOT NULL DEFAULT 0,
  signed_at              DATETIME(6) NULL,
  notes                  TEXT NULL,
  created_at             DATETIME(6) NOT NULL,
  updated_at             DATETIME(6) NULL,
  deleted_at             DATETIME(6) NULL,
  agreement_number_active VARCHAR(50) GENERATED ALWAYS AS (IF(deleted_at IS NULL, agreement_number, NULL)) STORED,
  UNIQUE KEY uq_cag_tenant_id (tenant_id, id),
  UNIQUE KEY uq_cag_public_id (tenant_id, public_id),
  UNIQUE KEY uq_cag_number (tenant_id, agreement_number_active),
  KEY idx_cag_customer (tenant_id, customer_id, status),
  KEY idx_cag_dates (tenant_id, ends_on),
  KEY idx_cag_branch (tenant_id, branch_id),
  CONSTRAINT fk_cag_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_cag_customer FOREIGN KEY (tenant_id, customer_id) REFERENCES customers (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_cag_branch FOREIGN KEY (tenant_id, branch_id) REFERENCES branches (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_cag_dates CHECK (ends_on IS NULL OR ends_on >= starts_on)
);
```

#### `customer_users`

> هوية بوابة العميل: تفويض بالـ `customer_id`، **وليس** بـ `tenant_memberships`.

```bash
php artisan make:model CustomerUser -mfs
```

```sql
CREATE TABLE customer_users (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id     BIGINT UNSIGNED NOT NULL,
  public_id     CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  customer_id   BIGINT UNSIGNED NOT NULL,
  user_id       BIGINT UNSIGNED NOT NULL,
  status        VARCHAR(30) NOT NULL DEFAULT 'INVITED',  -- INVITED | ACTIVE | SUSPENDED | REVOKED
  can_see_billing   TINYINT(1) NOT NULL DEFAULT 1,
  can_create_bookings TINYINT(1) NOT NULL DEFAULT 1,
  can_view_assets   TINYINT(1) NOT NULL DEFAULT 1,
  invited_at    DATETIME(6) NULL,
  activated_at  DATETIME(6) NULL,
  last_login_at DATETIME(6) NULL,
  created_at    DATETIME(6) NOT NULL,
  updated_at    DATETIME(6) NULL,
  deleted_at    DATETIME(6) NULL,
  UNIQUE KEY uq_cu_tenant_id (tenant_id, id),
  UNIQUE KEY uq_cu_public_id (tenant_id, public_id),
  UNIQUE KEY uq_cu_scope (tenant_id, customer_id, user_id),
  KEY idx_cu_user (user_id),
  KEY idx_cu_status (tenant_id, status),
  CONSTRAINT fk_cu_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_cu_customer FOREIGN KEY (tenant_id, customer_id) REFERENCES customers (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_cu_user FOREIGN KEY (user_id) REFERENCES users (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

> **ملاحظة:** لا يوجد جدول `customer_documents` — المستندات تُخزَّن في `attachments` الموحّد (الجزء 14) بنوع `customer`. هذا يمنع تكرار جدول مستندات لكل كيان.

---

## 6. الجزء السادس — الخدمات والحجوزات

**الهدف:** ما تبيعه الشركة (خدمة، سعر، منطقة، توفر) وكيف يصل الطلب (حجز) حتى يصبح أمر عمل.
**علاقته بالمشروع:** الحجز هو بداية دورة الخدمة؛ كل أمر عمل في الجزء 7 يُنشأ من حجز أو عقد.

### 6.0 إعداد مشترك (يخدم الفوترة لاحقًا)

#### `tax_rates`

> يعيش هنا لأن الخدمات والمنتجات تحتاج مرجع ضريبة؛ والجزء 11 يستخدمه في الفواتير.

```bash
php artisan make:model TaxRate -mfs
```

```sql
CREATE TABLE tax_rates (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id       BIGINT UNSIGNED NOT NULL,
  code            VARCHAR(50) NOT NULL,
  name            VARCHAR(150) NOT NULL,
  tax_type        VARCHAR(20) NOT NULL DEFAULT 'VAT',  -- VAT | WHT | STAMP | OTHER
  rate_percent    DECIMAL(9,6) NOT NULL,
  is_inclusive    TINYINT(1) NOT NULL DEFAULT 0,
  is_default      TINYINT(1) NOT NULL DEFAULT 0,
  is_active       TINYINT(1) NOT NULL DEFAULT 1,
  effective_from  DATE NULL,
  effective_until DATE NULL,
  created_at      DATETIME(6) NOT NULL,
  updated_at      DATETIME(6) NULL,
  deleted_at      DATETIME(6) NULL,
  code_active     VARCHAR(50) GENERATED ALWAYS AS (IF(deleted_at IS NULL, code, NULL)) STORED,
  UNIQUE KEY uq_tr_tenant_id (tenant_id, id),
  UNIQUE KEY uq_tr_code (tenant_id, code_active),
  KEY idx_tr_active (tenant_id, is_active),
  CONSTRAINT fk_tr_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_tr_rate CHECK (rate_percent >= 0 AND rate_percent <= 100)
);
```

### 6.1 كتالوج الخدمات

#### `service_categories`

```bash
php artisan make:model ServiceCategory -mfs
```

```sql
CREATE TABLE service_categories (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id   BIGINT UNSIGNED NOT NULL,
  public_id   CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  parent_id   BIGINT UNSIGNED NULL,
  code        VARCHAR(50) NOT NULL,
  name        VARCHAR(150) NOT NULL,
  description TEXT NULL,
  sort_order  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  created_at  DATETIME(6) NOT NULL,
  updated_at  DATETIME(6) NULL,
  deleted_at  DATETIME(6) NULL,
  code_active VARCHAR(50) GENERATED ALWAYS AS (IF(deleted_at IS NULL, code, NULL)) STORED,
  UNIQUE KEY uq_scat_tenant_id (tenant_id, id),
  UNIQUE KEY uq_scat_public_id (tenant_id, public_id),
  UNIQUE KEY uq_scat_code (tenant_id, code_active),
  KEY idx_scat_parent (tenant_id, parent_id),
  KEY idx_scat_active (tenant_id, is_active, sort_order),
  CONSTRAINT fk_scat_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_scat_parent FOREIGN KEY (tenant_id, parent_id)
      REFERENCES service_categories (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `services`

```bash
php artisan make:model Service -mfs
```

```sql
CREATE TABLE services (
  id                          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id                   BIGINT UNSIGNED NOT NULL,
  public_id                   CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  service_category_id         BIGINT UNSIGNED NULL,
  code                        VARCHAR(50) NOT NULL,
  name                        VARCHAR(200) NOT NULL,
  description                 TEXT NULL,
  service_type                VARCHAR(30) NOT NULL,  -- REPAIR | MAINTENANCE | INSTALLATION | INSPECTION
  base_price                  DECIMAL(19,4) NOT NULL DEFAULT 0,
  tax_rate_id                 BIGINT UNSIGNED NULL,
  duration_minutes            SMALLINT UNSIGNED NOT NULL DEFAULT 60,
  required_skill_id           BIGINT UNSIGNED NULL,
  required_specialty_id       BIGINT UNSIGNED NULL,
  default_checklist_template_id BIGINT UNSIGNED NULL,
  requires_asset              TINYINT(1) NOT NULL DEFAULT 0,
  requires_approval           TINYINT(1) NULL,       -- NULL = اتبع إعداد الشركة
  is_bookable                 TINYINT(1) NOT NULL DEFAULT 1,
  is_active                   TINYINT(1) NOT NULL DEFAULT 1,
  sort_order                  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at                  DATETIME(6) NOT NULL,
  updated_at                  DATETIME(6) NULL,
  deleted_at                  DATETIME(6) NULL,
  code_active                 VARCHAR(50) GENERATED ALWAYS AS (IF(deleted_at IS NULL, code, NULL)) STORED,
  UNIQUE KEY uq_services_tenant_id (tenant_id, id),
  UNIQUE KEY uq_services_public_id (tenant_id, public_id),
  UNIQUE KEY uq_services_code (tenant_id, code_active),
  KEY idx_services_category (tenant_id, service_category_id, is_active),
  KEY idx_services_skill (tenant_id, required_skill_id),
  KEY idx_services_specialty (tenant_id, required_specialty_id),
  KEY idx_services_tax (tenant_id, tax_rate_id),
  KEY idx_services_bookable (tenant_id, is_bookable, is_active),
  CONSTRAINT fk_services_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_services_category FOREIGN KEY (tenant_id, service_category_id)
      REFERENCES service_categories (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_services_tax FOREIGN KEY (tenant_id, tax_rate_id)
      REFERENCES tax_rates (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_services_skill FOREIGN KEY (tenant_id, required_skill_id)
      REFERENCES skills (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_services_specialty FOREIGN KEY (tenant_id, required_specialty_id)
      REFERENCES specialties (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_services_price CHECK (base_price >= 0),
  CONSTRAINT chk_services_duration CHECK (duration_minutes > 0)
);
```

> `default_checklist_template_id` يُضاف كـ FK في migration لاحق بعد إنشاء `checklist_templates` (داخل نفس الدفعة، بلا بيانات). البديل النظيف: إنشاء جدول القوالب قبل `services` — وهو المفضّل عند التنفيذ.

#### `service_prices`

> سعر الخدمة حسب النطاق. `scope_key` المولّد يجعل الـ unique صالحًا مع وجود NULL.

```bash
php artisan make:model ServicePrice -mfs
```

```sql
CREATE TABLE service_prices (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id       BIGINT UNSIGNED NOT NULL,
  service_id      BIGINT UNSIGNED NOT NULL,
  branch_id       BIGINT UNSIGNED NULL,
  service_area_id BIGINT UNSIGNED NULL,
  customer_id     BIGINT UNSIGNED NULL,
  scope_key       VARCHAR(120) GENERATED ALWAYS AS (
                    CONCAT(IFNULL(branch_id,0),':',IFNULL(service_area_id,0),':',IFNULL(customer_id,0))
                  ) STORED,
  price           DECIMAL(19,4) NOT NULL,
  min_price       DECIMAL(19,4) NULL,
  effective_from  DATE NOT NULL,
  effective_until DATE NULL,
  is_active       TINYINT(1) NOT NULL DEFAULT 1,
  created_at      DATETIME(6) NOT NULL,
  updated_at      DATETIME(6) NULL,
  UNIQUE KEY uq_sp_scope (tenant_id, service_id, scope_key, effective_from),
  KEY idx_sp_branch (tenant_id, branch_id),
  KEY idx_sp_area (tenant_id, service_area_id),
  KEY idx_sp_customer (tenant_id, customer_id),
  CONSTRAINT fk_sp_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sp_service FOREIGN KEY (tenant_id, service_id) REFERENCES services (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sp_branch FOREIGN KEY (tenant_id, branch_id) REFERENCES branches (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sp_area FOREIGN KEY (tenant_id, service_area_id)
      REFERENCES service_areas (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sp_customer FOREIGN KEY (tenant_id, customer_id) REFERENCES customers (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_sp_price CHECK (price >= 0),
  CONSTRAINT chk_sp_dates CHECK (effective_until IS NULL OR effective_until >= effective_from)
);
```

> **حلّ الأولوية** (Customer → Area → Branch → Base) في `ServicePricingResolver`: يجلب كل الصفوف السارية ويختار الأعلى خصوصية. لا يُحسب في SQL بـ `ORDER BY` فقط لأن الأولوية منطق عمل.
> **ترتيب التنفيذ:** هذا الجدول يشير إلى `service_areas`، فأنشئ `service_areas` قبله (انظر الملحق §15، الدفعة 13).

#### `service_packages`

```bash
php artisan make:model ServicePackage -mfs
```

```sql
CREATE TABLE service_packages (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id    BIGINT UNSIGNED NOT NULL,
  public_id    CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  code         VARCHAR(50) NOT NULL,
  name         VARCHAR(200) NOT NULL,
  description  TEXT NULL,
  package_price DECIMAL(19,4) NOT NULL,
  tax_rate_id  BIGINT UNSIGNED NULL,
  is_active    TINYINT(1) NOT NULL DEFAULT 1,
  created_at   DATETIME(6) NOT NULL,
  updated_at   DATETIME(6) NULL,
  deleted_at   DATETIME(6) NULL,
  code_active  VARCHAR(50) GENERATED ALWAYS AS (IF(deleted_at IS NULL, code, NULL)) STORED,
  UNIQUE KEY uq_spkg_tenant_id (tenant_id, id),
  UNIQUE KEY uq_spkg_public_id (tenant_id, public_id),
  UNIQUE KEY uq_spkg_code (tenant_id, code_active),
  KEY idx_spkg_tax (tenant_id, tax_rate_id),
  CONSTRAINT fk_spkg_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_spkg_tax FOREIGN KEY (tenant_id, tax_rate_id) REFERENCES tax_rates (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `service_package_items`

```bash
php artisan make:model ServicePackageItem -mfs
```

```sql
CREATE TABLE service_package_items (
  id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id          BIGINT UNSIGNED NOT NULL,
  service_package_id BIGINT UNSIGNED NOT NULL,
  service_id         BIGINT UNSIGNED NOT NULL,
  quantity           DECIMAL(20,6) NOT NULL DEFAULT 1,
  sort_order         SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at         DATETIME(6) NOT NULL,
  UNIQUE KEY uq_spi (tenant_id, service_package_id, service_id),
  KEY idx_spi_service (tenant_id, service_id),
  CONSTRAINT fk_spi_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_spi_package FOREIGN KEY (tenant_id, service_package_id)
      REFERENCES service_packages (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_spi_service FOREIGN KEY (tenant_id, service_id) REFERENCES services (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_spi_qty CHECK (quantity > 0)
);
```

### 6.2 المناطق والتوفر

#### `service_areas`

```bash
php artisan make:model ServiceArea -mfs
```

```sql
CREATE TABLE service_areas (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id   BIGINT UNSIGNED NOT NULL,
  public_id   CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  name        VARCHAR(150) NOT NULL,
  city        VARCHAR(100) NULL,
  area        VARCHAR(100) NULL,
  country_id  BIGINT UNSIGNED NULL,
  polygon     JSON NULL,       -- GeoJSON للمناطق المتقدمة (اختياري)
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  created_at  DATETIME(6) NOT NULL,
  updated_at  DATETIME(6) NULL,
  deleted_at  DATETIME(6) NULL,
  UNIQUE KEY uq_sa_area_tenant_id (tenant_id, id),
  UNIQUE KEY uq_sa_area_public_id (tenant_id, public_id),
  KEY idx_sa_area_lookup (tenant_id, city, area),
  CONSTRAINT fk_sa_area_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sa_area_country FOREIGN KEY (country_id) REFERENCES countries (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `service_area_branches`

```bash
php artisan make:model ServiceAreaBranch -mfs
```

```sql
CREATE TABLE service_area_branches (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id       BIGINT UNSIGNED NOT NULL,
  service_area_id BIGINT UNSIGNED NOT NULL,
  branch_id       BIGINT UNSIGNED NOT NULL,
  created_at      DATETIME(6) NOT NULL,
  UNIQUE KEY uq_sab (tenant_id, service_area_id, branch_id),
  KEY idx_sab_branch (tenant_id, branch_id),
  CONSTRAINT fk_sab_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sab_area FOREIGN KEY (tenant_id, service_area_id)
      REFERENCES service_areas (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sab_branch FOREIGN KEY (tenant_id, branch_id) REFERENCES branches (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `service_availability_rules`

```bash
php artisan make:model ServiceAvailabilityRule -mfs
```

```sql
CREATE TABLE service_availability_rules (
  id                   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id            BIGINT UNSIGNED NOT NULL,
  branch_id            BIGINT UNSIGNED NULL,
  service_id           BIGINT UNSIGNED NULL,
  day_of_week          TINYINT UNSIGNED NOT NULL,   -- 1=Mon .. 7=Sun
  open_time            TIME NOT NULL,
  close_time           TIME NOT NULL,
  slot_duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 60,
  capacity_per_slot    SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  lead_time_hours      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  max_advance_days     SMALLINT UNSIGNED NOT NULL DEFAULT 30,
  is_active            TINYINT(1) NOT NULL DEFAULT 1,
  created_at           DATETIME(6) NOT NULL,
  updated_at           DATETIME(6) NULL,
  KEY idx_sar_lookup (tenant_id, branch_id, service_id, day_of_week),
  CONSTRAINT fk_sar_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sar_branch FOREIGN KEY (tenant_id, branch_id) REFERENCES branches (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sar_service FOREIGN KEY (tenant_id, service_id) REFERENCES services (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_sar_time CHECK (close_time > open_time),
  CONSTRAINT chk_sar_capacity CHECK (capacity_per_slot > 0)
);
```

#### `checklist_templates`

```bash
php artisan make:model ChecklistTemplate -mfs
```

```sql
CREATE TABLE checklist_templates (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id   BIGINT UNSIGNED NOT NULL,
  public_id   CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  service_id  BIGINT UNSIGNED NULL,
  code        VARCHAR(50) NOT NULL,
  name        VARCHAR(200) NOT NULL,
  description TEXT NULL,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  created_at  DATETIME(6) NOT NULL,
  updated_at  DATETIME(6) NULL,
  deleted_at  DATETIME(6) NULL,
  code_active VARCHAR(50) GENERATED ALWAYS AS (IF(deleted_at IS NULL, code, NULL)) STORED,
  UNIQUE KEY uq_ctl_tenant_id (tenant_id, id),
  UNIQUE KEY uq_ctl_public_id (tenant_id, public_id),
  UNIQUE KEY uq_ctl_code (tenant_id, code_active),
  KEY idx_ctl_service (tenant_id, service_id),
  CONSTRAINT fk_ctl_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ctl_service FOREIGN KEY (tenant_id, service_id) REFERENCES services (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

> حلّ الدايرة: `services.default_checklist_template_id` يُضاف كـ FK في migration لاحق (بعد إنشاء القوالب). هذا طبيعي في MySQL عند وجود دورتين بين جدولين.

#### `checklist_template_items`

```bash
php artisan make:model ChecklistTemplateItem -mfs
```

```sql
CREATE TABLE checklist_template_items (
  id                     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id              BIGINT UNSIGNED NOT NULL,
  checklist_template_id  BIGINT UNSIGNED NOT NULL,
  label                  VARCHAR(255) NOT NULL,
  input_type             VARCHAR(20) NOT NULL DEFAULT 'BOOLEAN',
                         -- BOOLEAN | TEXT | NUMBER | SELECT | PHOTO
  options                JSON NULL,
  is_required            TINYINT(1) NOT NULL DEFAULT 0,
  requires_photo         TINYINT(1) NOT NULL DEFAULT 0,
  sort_order             SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at             DATETIME(6) NOT NULL,
  UNIQUE KEY uq_ctli (tenant_id, checklist_template_id, sort_order),
  CONSTRAINT fk_ctli_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ctli_template FOREIGN KEY (tenant_id, checklist_template_id)
      REFERENCES checklist_templates (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

### 6.3 الحجوزات

#### `booking_slots`

> سعة مادية مادّية: زيادة `booked_count` بـ `UPDATE ... WHERE booked_count < capacity` هي ما يمنع الـ double booking دون locks ثقيلة.

```bash
php artisan make:model BookingSlot -mfs
```

```sql
CREATE TABLE booking_slots (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id      BIGINT UNSIGNED NOT NULL,
  branch_id      BIGINT UNSIGNED NOT NULL,
  service_id     BIGINT UNSIGNED NULL,
  service_scope_id BIGINT UNSIGNED GENERATED ALWAYS AS (IFNULL(service_id, 0)) STORED,
  slot_start_at  DATETIME(6) NOT NULL,
  slot_end_at    DATETIME(6) NOT NULL,
  capacity       SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  booked_count   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  is_active      TINYINT(1) NOT NULL DEFAULT 1,
  created_at     DATETIME(6) NOT NULL,
  updated_at     DATETIME(6) NULL,
  UNIQUE KEY uq_bslot (tenant_id, branch_id, service_scope_id, slot_start_at),
  KEY idx_bslot_start (tenant_id, slot_start_at),
  CONSTRAINT fk_bslot_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_bslot_branch FOREIGN KEY (tenant_id, branch_id) REFERENCES branches (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_bslot_service FOREIGN KEY (tenant_id, service_id) REFERENCES services (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_bslot_counts CHECK (booked_count <= capacity),
  CONSTRAINT chk_bslot_window CHECK (slot_end_at > slot_start_at)
);
```

> الصفوف تُولَّد مسبقًا (job ليلي لـ 60 يومًا قادمة) من `service_availability_rules`. الحجز يفعّل `UPDATE booking_slots SET booked_count = booked_count + 1 WHERE id = ? AND booked_count < capacity` ويُتحقق من `affected_rows = 1`.
> عند التزامن على slot خدمة محددة، لا يلزم `SELECT FOR UPDATE` — الـ conditional update كافٍ.

#### `bookings`

> لا FK إلى `work_orders` (تحاشي دورة). الربط يتم من `work_orders.booking_id`.

```bash
php artisan make:model Booking -mfs
```

```sql
CREATE TABLE bookings (
  id                       BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id                BIGINT UNSIGNED NOT NULL,
  public_id                CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  booking_number           VARCHAR(50) NOT NULL,
  customer_id              BIGINT UNSIGNED NOT NULL,
  customer_site_id         BIGINT UNSIGNED NULL,
  customer_contact_id      BIGINT UNSIGNED NULL,
  asset_id                 BIGINT UNSIGNED NULL,        -- FK لاحق (الجزء 8)
  branch_id                BIGINT UNSIGNED NOT NULL,
  service_id               BIGINT UNSIGNED NOT NULL,
  service_package_id       BIGINT UNSIGNED NULL,
  booking_slot_id          BIGINT UNSIGNED NULL,
  booking_mode             VARCHAR(20) NOT NULL,        -- APPROVAL | DIRECT
  status                   VARCHAR(30) NOT NULL DEFAULT 'REQUESTED',
                           -- REQUESTED | APPROVED | CONFIRMED | RESCHEDULED | CANCELLED | NO_SHOW | CONVERTED
  source                   VARCHAR(20) NOT NULL DEFAULT 'STAFF',  -- STAFF | PORTAL | WHATSAPP | API
  priority                 VARCHAR(20) NOT NULL DEFAULT 'NORMAL', -- LOW | NORMAL | HIGH | URGENT
  requested_start_at       DATETIME(6) NOT NULL,
  requested_end_at         DATETIME(6) NULL,
  confirmed_start_at       DATETIME(6) NULL,
  confirmed_end_at         DATETIME(6) NULL,
  customer_note            TEXT NULL,
  internal_note            TEXT NULL,
  cancellation_reason      VARCHAR(255) NULL,
  created_by_membership_id BIGINT UNSIGNED NULL,
  customer_user_id         BIGINT UNSIGNED NULL,
  approved_at              DATETIME(6) NULL,
  approved_by_membership_id BIGINT UNSIGNED NULL,
  converted_at             DATETIME(6) NULL,
  created_at               DATETIME(6) NOT NULL,
  updated_at               DATETIME(6) NULL,
  UNIQUE KEY uq_bookings_tenant_id (tenant_id, id),
  UNIQUE KEY uq_bookings_public_id (tenant_id, public_id),
  UNIQUE KEY uq_bookings_number (tenant_id, booking_number),
  KEY idx_bookings_customer (tenant_id, customer_id, status),
  KEY idx_bookings_branch_date (tenant_id, branch_id, requested_start_at),
  KEY idx_bookings_status (tenant_id, status, requested_start_at),
  KEY idx_bookings_slot (tenant_id, booking_slot_id),
  KEY idx_bookings_created_by (tenant_id, created_by_membership_id),
  CONSTRAINT fk_bookings_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_bookings_customer FOREIGN KEY (tenant_id, customer_id)
      REFERENCES customers (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_bookings_site FOREIGN KEY (tenant_id, customer_site_id)
      REFERENCES customer_sites (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_bookings_contact FOREIGN KEY (tenant_id, customer_contact_id)
      REFERENCES customer_contacts (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_bookings_branch FOREIGN KEY (tenant_id, branch_id) REFERENCES branches (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_bookings_service FOREIGN KEY (tenant_id, service_id) REFERENCES services (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_bookings_package FOREIGN KEY (tenant_id, service_package_id)
      REFERENCES service_packages (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_bookings_slot FOREIGN KEY (tenant_id, booking_slot_id)
      REFERENCES booking_slots (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_bookings_created_by FOREIGN KEY (tenant_id, created_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_bookings_customer_user FOREIGN KEY (tenant_id, customer_user_id)
      REFERENCES customer_users (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_bookings_approved_by FOREIGN KEY (tenant_id, approved_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_bookings_mode CHECK (booking_mode IN ('APPROVAL','DIRECT')),
  CONSTRAINT chk_bookings_window CHECK (requested_end_at IS NULL OR requested_end_at > requested_start_at)
);
```

> `asset_id` يُضاف كـ FK بعد الجزء 8. `booking_number` فريد داخل الشركة (من `document_sequences`).

#### `booking_status_history`

```bash
php artisan make:model BookingStatusHistory -mfs
```

```sql
CREATE TABLE booking_status_history (
  id                       BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id                BIGINT UNSIGNED NOT NULL,
  booking_id               BIGINT UNSIGNED NOT NULL,
  from_status              VARCHAR(30) NULL,
  to_status                VARCHAR(30) NOT NULL,
  reason                   VARCHAR(255) NULL,
  changed_by_membership_id BIGINT UNSIGNED NULL,
  changed_by_user_id       BIGINT UNSIGNED NULL,
  created_at               DATETIME(6) NOT NULL,
  KEY idx_bsh_booking (tenant_id, booking_id, created_at),
  KEY idx_bsh_to_status (tenant_id, to_status),
  CONSTRAINT fk_bsh_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_bsh_booking FOREIGN KEY (tenant_id, booking_id) REFERENCES bookings (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_bsh_membership FOREIGN KEY (tenant_id, changed_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_bsh_user FOREIGN KEY (changed_by_user_id) REFERENCES users (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `booking_approvals`

```bash
php artisan make:model BookingApproval -mfs
```

```sql
CREATE TABLE booking_approvals (
  id                        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id                 BIGINT UNSIGNED NOT NULL,
  booking_id                BIGINT UNSIGNED NOT NULL,
  decision                  VARCHAR(20) NOT NULL,   -- APPROVED | REJECTED
  reason                    VARCHAR(255) NULL,
  decided_by_membership_id  BIGINT UNSIGNED NOT NULL,
  decided_at                DATETIME(6) NOT NULL,
  created_at                DATETIME(6) NOT NULL,
  UNIQUE KEY uq_ba_booking (tenant_id, booking_id),
  KEY idx_ba_decider (tenant_id, decided_by_membership_id),
  CONSTRAINT fk_ba_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ba_booking FOREIGN KEY (tenant_id, booking_id) REFERENCES bookings (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ba_decider FOREIGN KEY (tenant_id, decided_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_ba_decision CHECK (decision IN ('APPROVED','REJECTED')),
  CONSTRAINT chk_ba_reason CHECK (decision = 'APPROVED' OR reason IS NOT NULL)
);
```

#### `booking_assignments`

> تخصيص فني/فريق للحجز قبل تحويله لأمر عمل (اختياري في وضع `APPROVAL`).

```bash
php artisan make:model BookingAssignment -mfs
```

```sql
CREATE TABLE booking_assignments (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id   BIGINT UNSIGNED NOT NULL,
  booking_id  BIGINT UNSIGNED NOT NULL,
  employee_id BIGINT UNSIGNED NOT NULL,
  status      VARCHAR(20) NOT NULL DEFAULT 'ASSIGNED',  -- ASSIGNED | ACCEPTED | DECLINED | REMOVED
  assigned_by_membership_id BIGINT UNSIGNED NULL,
  assigned_at DATETIME(6) NOT NULL,
  responded_at DATETIME(6) NULL,
  created_at  DATETIME(6) NOT NULL,
  updated_at  DATETIME(6) NULL,
  UNIQUE KEY uq_ba_assign (tenant_id, booking_id, employee_id),
  KEY idx_ba_employee (tenant_id, employee_id, status),
  CONSTRAINT fk_ba_assign_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ba_assign_booking FOREIGN KEY (tenant_id, booking_id) REFERENCES bookings (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ba_assign_employee FOREIGN KEY (tenant_id, employee_id)
      REFERENCES employees (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ba_assign_by FOREIGN KEY (tenant_id, assigned_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

> **تحويل الحجز إلى أمر عمل** يتم في Service واحد داخل transaction: قراءة الحجز بـ `FOR UPDATE` → التحقق من الحالة → إنشاء `work_orders` (+ بنود من الخدمة/الباقة) → تحديث الحجز إلى `CONVERTED` + `converted_at` → تسجيل في `booking_status_history` → بث `WorkOrderCreated` event.

---

## 7. الجزء السابع — أوامر العمل والعمليات الميدانية

**الهدف:** كيان العمل المركزي: ما يجب تنفيذه، بواسطة من، في أي وقت، وبأي نتيجة.
**علاقته بالمشروع:** يجمع الحجز + العميل + الأصل + الفني + القطع + الموافقة، وينتهي بفاتورة.

> **ملاحظات ترتيب:** `asset_id` و`product_id` و`attachment_id` ستُضاف كـ FKs في الأجزاء 8 و9 و14 (الأعمدة موجودة من الآن). هذه الطريقة المعتادة لكسر الدورات بين المجالات.

#### `work_orders`

```bash
php artisan make:model WorkOrder -mfs
```

```sql
CREATE TABLE work_orders (
  id                        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id                 BIGINT UNSIGNED NOT NULL,
  public_id                 CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  work_order_number         VARCHAR(50) NOT NULL,
  booking_id                BIGINT UNSIGNED NULL,
  customer_id               BIGINT UNSIGNED NOT NULL,
  customer_site_id          BIGINT UNSIGNED NULL,
  asset_id                  BIGINT UNSIGNED NULL,
  customer_agreement_id     BIGINT UNSIGNED NULL,
  branch_id                 BIGINT UNSIGNED NOT NULL,
  service_id                BIGINT UNSIGNED NULL,
  service_package_id        BIGINT UNSIGNED NULL,
  work_type                 VARCHAR(30) NOT NULL DEFAULT 'REPAIR',
                            -- REPAIR | MAINTENANCE | INSTALLATION | INSPECTION | WARRANTY | CONTRACT
  priority                  VARCHAR(20) NOT NULL DEFAULT 'NORMAL', -- LOW | NORMAL | HIGH | URGENT
  status                    VARCHAR(30) NOT NULL DEFAULT 'DRAFT',
                            -- DRAFT | SCHEDULED | ASSIGNED | IN_PROGRESS | ON_HOLD | COMPLETED | CANCELLED | CLOSED
  source                    VARCHAR(20) NOT NULL DEFAULT 'MANUAL', -- BOOKING | MANUAL | CONTRACT | API
  is_warranty               TINYINT(1) NOT NULL DEFAULT 0,
  sla_due_at                DATETIME(6) NULL,
  scheduled_start_at        DATETIME(6) NULL,
  scheduled_end_at          DATETIME(6) NULL,
  description               TEXT NULL,
  internal_note             TEXT NULL,
  estimated_total           DECIMAL(19,4) NULL,
  actual_total              DECIMAL(19,4) NULL,
  created_by_membership_id  BIGINT UNSIGNED NULL,
  closed_at                 DATETIME(6) NULL,
  closed_by_membership_id   BIGINT UNSIGNED NULL,
  cancelled_at              DATETIME(6) NULL,
  cancellation_reason       VARCHAR(255) NULL,
  created_at                DATETIME(6) NOT NULL,
  updated_at                DATETIME(6) NULL,
  UNIQUE KEY uq_wo_tenant_id (tenant_id, id),
  UNIQUE KEY uq_wo_public_id (tenant_id, public_id),
  UNIQUE KEY uq_wo_number (tenant_id, work_order_number),
  KEY idx_wo_customer (tenant_id, customer_id, status),
  KEY idx_wo_branch_sched (tenant_id, branch_id, status, scheduled_start_at),
  KEY idx_wo_sla (tenant_id, status, sla_due_at),
  KEY idx_wo_booking (tenant_id, booking_id),
  KEY idx_wo_asset (tenant_id, asset_id),
  KEY idx_wo_agreement (tenant_id, customer_agreement_id),
  KEY idx_wo_service (tenant_id, service_id),
  KEY idx_wo_site (tenant_id, customer_site_id),
  KEY idx_wo_created_by (tenant_id, created_by_membership_id),
  CONSTRAINT fk_wo_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_wo_booking FOREIGN KEY (tenant_id, booking_id) REFERENCES bookings (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_wo_customer FOREIGN KEY (tenant_id, customer_id) REFERENCES customers (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_wo_site FOREIGN KEY (tenant_id, customer_site_id)
      REFERENCES customer_sites (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_wo_agreement FOREIGN KEY (tenant_id, customer_agreement_id)
      REFERENCES customer_agreements (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_wo_branch FOREIGN KEY (tenant_id, branch_id) REFERENCES branches (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_wo_service FOREIGN KEY (tenant_id, service_id) REFERENCES services (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_wo_package FOREIGN KEY (tenant_id, service_package_id)
      REFERENCES service_packages (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_wo_created_by FOREIGN KEY (tenant_id, created_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_wo_closed_by FOREIGN KEY (tenant_id, closed_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_wo_window CHECK (scheduled_end_at IS NULL OR scheduled_start_at IS NULL OR scheduled_end_at > scheduled_start_at),
  CONSTRAINT chk_wo_cancel CHECK (status <> 'CANCELLED' OR cancelled_at IS NOT NULL)
);
```

#### `work_order_items`

> `tax_percent` و`unit_price` **snapshots** وقت الإنشاء — لا تُقرأ من `services` لاحقًا.

```bash
php artisan make:model WorkOrderItem -mfs
```

```sql
CREATE TABLE work_order_items (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id      BIGINT UNSIGNED NOT NULL,
  work_order_id  BIGINT UNSIGNED NOT NULL,
  item_type      VARCHAR(20) NOT NULL,   -- SERVICE | PART | LABOR | FEE | DISCOUNT
  service_id     BIGINT UNSIGNED NULL,
  product_id     BIGINT UNSIGNED NULL,
  tax_rate_id    BIGINT UNSIGNED NULL,
  description    VARCHAR(255) NOT NULL,
  quantity       DECIMAL(20,6) NOT NULL DEFAULT 1,
  unit_price     DECIMAL(19,4) NOT NULL DEFAULT 0,
  unit_cost      DECIMAL(19,4) NULL,
  discount_amount DECIMAL(19,4) NOT NULL DEFAULT 0,
  tax_percent    DECIMAL(9,6) NOT NULL DEFAULT 0,
  tax_amount     DECIMAL(19,4) NOT NULL DEFAULT 0,
  line_total     DECIMAL(19,4) NOT NULL DEFAULT 0,
  is_estimate    TINYINT(1) NOT NULL DEFAULT 0,
  is_billable    TINYINT(1) NOT NULL DEFAULT 1,
  sort_order     SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at     DATETIME(6) NOT NULL,
  updated_at     DATETIME(6) NULL,
  KEY idx_woi_wo (tenant_id, work_order_id),
  KEY idx_woi_service (tenant_id, service_id),
  KEY idx_woi_product (tenant_id, product_id),
  KEY idx_woi_type (tenant_id, item_type),
  CONSTRAINT fk_woi_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_woi_wo FOREIGN KEY (tenant_id, work_order_id) REFERENCES work_orders (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_woi_service FOREIGN KEY (tenant_id, service_id) REFERENCES services (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_woi_tax FOREIGN KEY (tenant_id, tax_rate_id) REFERENCES tax_rates (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_woi_qty CHECK (quantity > 0),
  CONSTRAINT chk_woi_amounts CHECK (unit_price >= 0 AND discount_amount >= 0 AND tax_amount >= 0)
);
```

#### `work_order_status_history`

```bash
php artisan make:model WorkOrderStatusHistory -mfs
```

```sql
CREATE TABLE work_order_status_history (
  id                       BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id                BIGINT UNSIGNED NOT NULL,
  work_order_id            BIGINT UNSIGNED NOT NULL,
  from_status              VARCHAR(30) NULL,
  to_status                VARCHAR(30) NOT NULL,
  reason                   VARCHAR(255) NULL,
  changed_by_membership_id BIGINT UNSIGNED NULL,
  changed_by_user_id       BIGINT UNSIGNED NULL,
  created_at               DATETIME(6) NOT NULL,
  KEY idx_wsh_wo (tenant_id, work_order_id, created_at),
  KEY idx_wsh_to_status (tenant_id, to_status, created_at),
  CONSTRAINT fk_wsh_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_wsh_wo FOREIGN KEY (tenant_id, work_order_id) REFERENCES work_orders (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_wsh_membership FOREIGN KEY (tenant_id, changed_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_wsh_user FOREIGN KEY (changed_by_user_id) REFERENCES users (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `work_order_assignments`

```bash
php artisan make:model WorkOrderAssignment -mfs
```

```sql
CREATE TABLE work_order_assignments (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id     BIGINT UNSIGNED NOT NULL,
  work_order_id BIGINT UNSIGNED NOT NULL,
  employee_id   BIGINT UNSIGNED NOT NULL,
  assignment_role VARCHAR(20) NOT NULL DEFAULT 'LEAD',  -- LEAD | ASSISTANT
  status        VARCHAR(20) NOT NULL DEFAULT 'ASSIGNED',
                -- ASSIGNED | ACCEPTED | DECLINED | COMPLETED | REMOVED
  assigned_by_membership_id BIGINT UNSIGNED NULL,
  assigned_at   DATETIME(6) NOT NULL,
  responded_at  DATETIME(6) NULL,
  ended_at      DATETIME(6) NULL,
  notes         VARCHAR(255) NULL,
  created_at    DATETIME(6) NOT NULL,
  updated_at    DATETIME(6) NULL,
  UNIQUE KEY uq_woa (tenant_id, work_order_id, employee_id),
  KEY idx_woa_employee (tenant_id, employee_id, status),
  CONSTRAINT fk_woa_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_woa_wo FOREIGN KEY (tenant_id, work_order_id) REFERENCES work_orders (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_woa_employee FOREIGN KEY (tenant_id, employee_id) REFERENCES employees (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_woa_assigned_by FOREIGN KEY (tenant_id, assigned_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `visits`

> الزيارة هي الحدث الميداني. check-in/out بموقع ووقت، وتُسجَّل offline ثم تُمزَّم.

```bash
php artisan make:model Visit -mfs
```

```sql
CREATE TABLE visits (
  id                    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id             BIGINT UNSIGNED NOT NULL,
  public_id             CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  work_order_id         BIGINT UNSIGNED NOT NULL,
  employee_id           BIGINT UNSIGNED NOT NULL,
  branch_id             BIGINT UNSIGNED NOT NULL,
  visit_number          SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  status                VARCHAR(30) NOT NULL DEFAULT 'SCHEDULED',
                        -- SCHEDULED | EN_ROUTE | ON_SITE | COMPLETED | CANCELLED | NO_SHOW
  scheduled_start_at    DATETIME(6) NULL,
  scheduled_end_at      DATETIME(6) NULL,
  checked_in_at         DATETIME(6) NULL,
  checked_out_at        DATETIME(6) NULL,
  check_in_latitude     DECIMAL(10,7) NULL,
  check_in_longitude    DECIMAL(10,7) NULL,
  check_in_accuracy_meters DECIMAL(8,2) NULL,
  check_out_latitude    DECIMAL(10,7) NULL,
  check_out_longitude   DECIMAL(10,7) NULL,
  check_out_accuracy_meters DECIMAL(8,2) NULL,
  source                VARCHAR(20) NOT NULL DEFAULT 'ONLINE', -- ONLINE | OFFLINE | MANUAL
  notes                 TEXT NULL,
  created_by_membership_id BIGINT UNSIGNED NULL,
  created_at            DATETIME(6) NOT NULL,
  updated_at            DATETIME(6) NULL,
  UNIQUE KEY uq_visits_tenant_id (tenant_id, id),
  UNIQUE KEY uq_visits_public_id (tenant_id, public_id),
  UNIQUE KEY uq_visits_number (tenant_id, work_order_id, visit_number),
  KEY idx_visits_employee (tenant_id, employee_id, status, scheduled_start_at),
  KEY idx_visits_branch (tenant_id, branch_id, scheduled_start_at),
  KEY idx_visits_wo (tenant_id, work_order_id),
  CONSTRAINT fk_visits_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_visits_wo FOREIGN KEY (tenant_id, work_order_id) REFERENCES work_orders (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_visits_employee FOREIGN KEY (tenant_id, employee_id) REFERENCES employees (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_visits_branch FOREIGN KEY (tenant_id, branch_id) REFERENCES branches (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_visits_created_by FOREIGN KEY (tenant_id, created_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_visits_checkout CHECK (checked_out_at IS NULL OR checked_in_at IS NULL OR checked_out_at > checked_in_at)
);
```

#### `visit_checklist_results`

```bash
php artisan make:model VisitChecklistResult -mfs
```

```sql
CREATE TABLE visit_checklist_results (
  id                        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id                 BIGINT UNSIGNED NOT NULL,
  visit_id                  BIGINT UNSIGNED NOT NULL,
  checklist_template_item_id BIGINT UNSIGNED NOT NULL,
  value_bool                TINYINT(1) NULL,
  value_text                TEXT NULL,
  value_number              DECIMAL(20,6) NULL,
  value_json                JSON NULL,
  attachment_id             BIGINT UNSIGNED NULL,   -- FK في الجزء 14
  is_failed                 TINYINT(1) NOT NULL DEFAULT 0,
  notes                     VARCHAR(255) NULL,
  completed_at              DATETIME(6) NULL,
  created_at                DATETIME(6) NOT NULL,
  updated_at                DATETIME(6) NULL,
  UNIQUE KEY uq_vcr (tenant_id, visit_id, checklist_template_item_id),
  KEY idx_vcr_item (tenant_id, checklist_template_item_id),
  CONSTRAINT fk_vcr_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_vcr_visit FOREIGN KEY (tenant_id, visit_id) REFERENCES visits (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_vcr_item FOREIGN KEY (tenant_id, checklist_template_item_id)
      REFERENCES checklist_template_items (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `work_logs`

```bash
php artisan make:model WorkLog -mfs
```

```sql
CREATE TABLE work_logs (
  id                    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id             BIGINT UNSIGNED NOT NULL,
  work_order_id         BIGINT UNSIGNED NOT NULL,
  visit_id              BIGINT UNSIGNED NULL,
  employee_id           BIGINT UNSIGNED NOT NULL,
  category              VARCHAR(20) NOT NULL DEFAULT 'LABOR',  -- TRAVEL | LABOR | WAIT | DIAGNOSIS
  started_at            DATETIME(6) NOT NULL,
  ended_at              DATETIME(6) NULL,
  duration_minutes      INT UNSIGNED NULL,
  description           TEXT NULL,
  is_billable           TINYINT(1) NOT NULL DEFAULT 1,
  source                VARCHAR(20) NOT NULL DEFAULT 'ONLINE',  -- ONLINE | OFFLINE | MANUAL
  sync_operation_id     BIGINT UNSIGNED NULL,
  client_occurred_at    DATETIME(6) NULL,
  created_at            DATETIME(6) NOT NULL,
  updated_at            DATETIME(6) NULL,
  KEY idx_wl_wo (tenant_id, work_order_id),
  KEY idx_wl_employee (tenant_id, employee_id, started_at),
  KEY idx_wl_visit (tenant_id, visit_id),
  KEY idx_wl_sync (tenant_id, sync_operation_id),
  CONSTRAINT fk_wl_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_wl_wo FOREIGN KEY (tenant_id, work_order_id) REFERENCES work_orders (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_wl_visit FOREIGN KEY (tenant_id, visit_id) REFERENCES visits (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_wl_employee FOREIGN KEY (tenant_id, employee_id) REFERENCES employees (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_wl_sync FOREIGN KEY (tenant_id, sync_operation_id)
      REFERENCES sync_operations (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_wl_duration CHECK (ended_at IS NULL OR ended_at > started_at)
);
```

#### `diagnoses`

```bash
php artisan make:model Diagnosis -mfs
```

```sql
CREATE TABLE diagnoses (
  id                       BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id                BIGINT UNSIGNED NOT NULL,
  work_order_id            BIGINT UNSIGNED NOT NULL,
  visit_id                 BIGINT UNSIGNED NULL,
  asset_id                 BIGINT UNSIGNED NULL,
  symptom                  TEXT NOT NULL,
  root_cause               TEXT NULL,
  severity                 VARCHAR(20) NOT NULL DEFAULT 'MINOR', -- MINOR | MAJOR | CRITICAL
  is_confirmed             TINYINT(1) NOT NULL DEFAULT 0,
  diagnosed_by_employee_id BIGINT UNSIGNED NULL,
  created_at               DATETIME(6) NOT NULL,
  updated_at               DATETIME(6) NULL,
  KEY idx_dg_wo (tenant_id, work_order_id),
  KEY idx_dg_visit (tenant_id, visit_id),
  KEY idx_dg_asset (tenant_id, asset_id),
  CONSTRAINT fk_dg_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_dg_wo FOREIGN KEY (tenant_id, work_order_id) REFERENCES work_orders (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_dg_visit FOREIGN KEY (tenant_id, visit_id) REFERENCES visits (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_dg_employee FOREIGN KEY (tenant_id, diagnosed_by_employee_id)
      REFERENCES employees (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `repair_actions`

```bash
php artisan make:model RepairAction -mfs
```

```sql
CREATE TABLE repair_actions (
  id                       BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id                BIGINT UNSIGNED NOT NULL,
  work_order_id            BIGINT UNSIGNED NOT NULL,
  diagnosis_id             BIGINT UNSIGNED NULL,
  action_type              VARCHAR(20) NOT NULL,  -- REPLACE | REPAIR | ADJUST | CLEAN | TEST
  description              VARCHAR(255) NOT NULL,
  performed_by_employee_id BIGINT UNSIGNED NULL,
  performed_at             DATETIME(6) NULL,
  result                   VARCHAR(20) NULL,      -- FIXED | PARTIAL | NOT_FIXED
  created_at               DATETIME(6) NOT NULL,
  updated_at               DATETIME(6) NULL,
  KEY idx_ra_wo (tenant_id, work_order_id),
  KEY idx_ra_diagnosis (tenant_id, diagnosis_id),
  CONSTRAINT fk_ra_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ra_wo FOREIGN KEY (tenant_id, work_order_id) REFERENCES work_orders (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ra_diagnosis FOREIGN KEY (tenant_id, diagnosis_id) REFERENCES diagnoses (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ra_employee FOREIGN KEY (tenant_id, performed_by_employee_id)
      REFERENCES employees (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `signatures`

> عام: يوقّع العميل على الموافقة أو إقفال الزيارة. الملف نفسه في `attachments`.

```bash
php artisan make:model Signature -mfs
```

```sql
CREATE TABLE signatures (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id         BIGINT UNSIGNED NOT NULL,
  public_id         CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  signable_type     VARCHAR(100) NOT NULL,      -- work_order | customer_approval | visit
  signable_public_id CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  signer_name       VARCHAR(150) NOT NULL,
  signer_role       VARCHAR(50) NULL,
  signed_at         DATETIME(6) NOT NULL,
  attachment_id     BIGINT UNSIGNED NULL,       -- FK في الجزء 14
  content_hash      CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
  ip_address        VARCHAR(45) NULL,
  user_agent        VARCHAR(255) NULL,
  created_at        DATETIME(6) NOT NULL,
  UNIQUE KEY uq_sig_tenant_id (tenant_id, id),
  UNIQUE KEY uq_sig_public_id (tenant_id, public_id),
  KEY idx_sig_signable (tenant_id, signable_type, signable_public_id),
  CONSTRAINT fk_sig_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `customer_approvals`

```bash
php artisan make:model CustomerApproval -mfs
```

```sql
CREATE TABLE customer_approvals (
  id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id           BIGINT UNSIGNED NOT NULL,
  public_id           CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  work_order_id       BIGINT UNSIGNED NOT NULL,
  approval_type       VARCHAR(30) NOT NULL,  -- QUOTE | EXTRA_WORK | COMPLETION
  amount              DECIMAL(19,4) NULL,
  status              VARCHAR(20) NOT NULL DEFAULT 'PENDING', -- PENDING | APPROVED | REJECTED | EXPIRED
  channel             VARCHAR(20) NOT NULL DEFAULT 'ONSITE',  -- ONSITE | PHONE | WHATSAPP | PORTAL
  requested_at        DATETIME(6) NOT NULL,
  responded_at        DATETIME(6) NULL,
  approved_by_name    VARCHAR(150) NULL,
  signature_id        BIGINT UNSIGNED NULL,
  notes               TEXT NULL,
  created_at          DATETIME(6) NOT NULL,
  updated_at          DATETIME(6) NULL,
  UNIQUE KEY uq_ca_tenant_id (tenant_id, id),
  UNIQUE KEY uq_ca_public_id (tenant_id, public_id),
  KEY idx_ca_wo (tenant_id, work_order_id, status),
  CONSTRAINT fk_ca_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ca_wo FOREIGN KEY (tenant_id, work_order_id) REFERENCES work_orders (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ca_signature FOREIGN KEY (tenant_id, signature_id) REFERENCES signatures (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_ca_rejected CHECK (status <> 'REJECTED' OR responded_at IS NOT NULL)
);
```

#### `service_reports`

```bash
php artisan make:model ServiceReport -mfs
```

```sql
CREATE TABLE service_reports (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id      BIGINT UNSIGNED NOT NULL,
  public_id      CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  work_order_id  BIGINT UNSIGNED NOT NULL,
  report_number  VARCHAR(50) NOT NULL,
  status         VARCHAR(20) NOT NULL DEFAULT 'DRAFT',  -- DRAFT | ISSUED | SENT
  snapshot       JSON NULL,                 -- بيانات التقرير وقت الإصدار
  pdf_attachment_id BIGINT UNSIGNED NULL,   -- FK في الجزء 14
  issued_at      DATETIME(6) NULL,
  created_by_membership_id BIGINT UNSIGNED NULL,
  created_at     DATETIME(6) NOT NULL,
  updated_at     DATETIME(6) NULL,
  UNIQUE KEY uq_sr_tenant_id (tenant_id, id),
  UNIQUE KEY uq_sr_public_id (tenant_id, public_id),
  UNIQUE KEY uq_sr_number (tenant_id, report_number),
  KEY idx_sr_wo (tenant_id, work_order_id),
  CONSTRAINT fk_sr_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sr_wo FOREIGN KEY (tenant_id, work_order_id) REFERENCES work_orders (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sr_created_by FOREIGN KEY (tenant_id, created_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `work_order_completions`

```bash
php artisan make:model WorkOrderCompletion -mfs
```

```sql
CREATE TABLE work_order_completions (
  id                       BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id                BIGINT UNSIGNED NOT NULL,
  work_order_id            BIGINT UNSIGNED NOT NULL,
  completed_by_employee_id BIGINT UNSIGNED NOT NULL,
  completed_at             DATETIME(6) NOT NULL,
  work_summary             TEXT NULL,
  first_time_fix           TINYINT(1) NULL,
  customer_rating          TINYINT UNSIGNED NULL,
  customer_rating_note     VARCHAR(255) NULL,
  follow_up_required       TINYINT(1) NOT NULL DEFAULT 0,
  follow_up_reason         VARCHAR(255) NULL,
  created_at               DATETIME(6) NOT NULL,
  updated_at               DATETIME(6) NULL,
  UNIQUE KEY uq_woc_wo (tenant_id, work_order_id),
  KEY idx_woc_completed_by (tenant_id, completed_by_employee_id),
  KEY idx_woc_rating (tenant_id, customer_rating),
  CONSTRAINT fk_woc_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_woc_wo FOREIGN KEY (tenant_id, work_order_id) REFERENCES work_orders (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_woc_employee FOREIGN KEY (tenant_id, completed_by_employee_id)
      REFERENCES employees (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_woc_rating CHECK (customer_rating IS NULL OR customer_rating BETWEEN 1 AND 5)
);
```

---

## 8. الجزء الثامن — الأصول والمعدات

**الهدف:** سجل دائم لجهاز العميل: الضمان، تاريخه، فحوصه، وصيانته الدورية.
**علاقته بالمشروع:** يُربط بأمر العمل (`work_orders.asset_id`) وبالزيارات وبالقطع المستخدمة.

> **إضافات بعد هذا الجزء:** `ALTER TABLE work_orders ADD CONSTRAINT fk_wo_asset FOREIGN KEY (tenant_id, asset_id) REFERENCES assets (tenant_id, id) ...` وكذلك `bookings.asset_id` و`diagnoses.asset_id`.

#### `asset_categories`

```bash
php artisan make:model AssetCategory -mfs
```

```sql
CREATE TABLE asset_categories (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id   BIGINT UNSIGNED NOT NULL,
  public_id   CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  parent_id   BIGINT UNSIGNED NULL,
  code        VARCHAR(50) NOT NULL,
  name        VARCHAR(150) NOT NULL,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  created_at  DATETIME(6) NOT NULL,
  updated_at  DATETIME(6) NULL,
  deleted_at  DATETIME(6) NULL,
  code_active VARCHAR(50) GENERATED ALWAYS AS (IF(deleted_at IS NULL, code, NULL)) STORED,
  UNIQUE KEY uq_ac_tenant_id (tenant_id, id),
  UNIQUE KEY uq_ac_public_id (tenant_id, public_id),
  UNIQUE KEY uq_ac_code (tenant_id, code_active),
  KEY idx_ac_parent (tenant_id, parent_id),
  CONSTRAINT fk_ac_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ac_parent FOREIGN KEY (tenant_id, parent_id) REFERENCES asset_categories (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `manufacturers`

```bash
php artisan make:model Manufacturer -mfs
```

```sql
CREATE TABLE manufacturers (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id   BIGINT UNSIGNED NOT NULL,
  public_id   CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  name        VARCHAR(150) NOT NULL,
  country_id  BIGINT UNSIGNED NULL,
  website     VARCHAR(200) NULL,
  support_phone VARCHAR(30) NULL,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  created_at  DATETIME(6) NOT NULL,
  updated_at  DATETIME(6) NULL,
  deleted_at  DATETIME(6) NULL,
  UNIQUE KEY uq_mf_tenant_id (tenant_id, id),
  UNIQUE KEY uq_mf_public_id (tenant_id, public_id),
  KEY idx_mf_name (tenant_id, name),
  CONSTRAINT fk_mf_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_mf_country FOREIGN KEY (country_id) REFERENCES countries (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `asset_models`

```bash
php artisan make:model AssetModel -mfs
```

```sql
CREATE TABLE asset_models (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id       BIGINT UNSIGNED NOT NULL,
  public_id       CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  manufacturer_id BIGINT UNSIGNED NULL,
  asset_category_id BIGINT UNSIGNED NULL,
  model_number    VARCHAR(100) NOT NULL,
  name            VARCHAR(150) NULL,
  expected_life_months SMALLINT UNSIGNED NULL,
  warranty_months SMALLINT UNSIGNED NULL,
  specs           JSON NULL,
  is_active       TINYINT(1) NOT NULL DEFAULT 1,
  created_at      DATETIME(6) NOT NULL,
  updated_at      DATETIME(6) NULL,
  deleted_at      DATETIME(6) NULL,
  UNIQUE KEY uq_am_tenant_id (tenant_id, id),
  UNIQUE KEY uq_am_public_id (tenant_id, public_id),
  UNIQUE KEY uq_am_model (tenant_id, manufacturer_id, model_number),
  KEY idx_am_category (tenant_id, asset_category_id),
  CONSTRAINT fk_am_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_am_manufacturer FOREIGN KEY (tenant_id, manufacturer_id)
      REFERENCES manufacturers (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_am_category FOREIGN KEY (tenant_id, asset_category_id)
      REFERENCES asset_categories (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `assets`

```bash
php artisan make:model Asset -mfs
```

```sql
CREATE TABLE assets (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id         BIGINT UNSIGNED NOT NULL,
  public_id         CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  asset_code        VARCHAR(50) NOT NULL,
  customer_id       BIGINT UNSIGNED NOT NULL,
  customer_site_id  BIGINT UNSIGNED NULL,
  asset_category_id BIGINT UNSIGNED NULL,
  asset_model_id    BIGINT UNSIGNED NULL,
  serial_number     VARCHAR(120) NULL,
  name              VARCHAR(200) NULL,
  ownership         VARCHAR(20) NOT NULL DEFAULT 'CUSTOMER',  -- CUSTOMER | LEASED | RENTED
  location_note     VARCHAR(255) NULL,
  installed_at      DATE NULL,
  purchased_at      DATE NULL,
  purchase_cost     DECIMAL(19,4) NULL,
  warranty_starts_at DATE NULL,
  warranty_ends_at  DATE NULL,
  expected_life_months SMALLINT UNSIGNED NULL,
  status            VARCHAR(30) NOT NULL DEFAULT 'ACTIVE',
                    -- ACTIVE | UNDER_REPAIR | RETIRED | SCRAPPED | LOST
  qr_token          CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NULL,
  notes             TEXT NULL,
  created_at        DATETIME(6) NOT NULL,
  updated_at        DATETIME(6) NULL,
  deleted_at        DATETIME(6) NULL,
  UNIQUE KEY uq_assets_tenant_id (tenant_id, id),
  UNIQUE KEY uq_assets_public_id (tenant_id, public_id),
  UNIQUE KEY uq_assets_code (tenant_id, asset_code),
  UNIQUE KEY uq_assets_serial (tenant_id, serial_number),
  UNIQUE KEY uq_assets_qr (tenant_id, qr_token),
  KEY idx_assets_customer (tenant_id, customer_id, status),
  KEY idx_assets_site (tenant_id, customer_site_id),
  KEY idx_assets_model (tenant_id, asset_model_id),
  KEY idx_assets_warranty (tenant_id, warranty_ends_at),
  CONSTRAINT fk_assets_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_assets_customer FOREIGN KEY (tenant_id, customer_id) REFERENCES customers (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_assets_site FOREIGN KEY (tenant_id, customer_site_id)
      REFERENCES customer_sites (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_assets_category FOREIGN KEY (tenant_id, asset_category_id)
      REFERENCES asset_categories (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_assets_model FOREIGN KEY (tenant_id, asset_model_id)
      REFERENCES asset_models (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_assets_warranty CHECK (warranty_ends_at IS NULL OR warranty_starts_at IS NULL OR warranty_ends_at >= warranty_starts_at)
);
```

> `serial_number` فريد داخل الشركة عند وجوده (NULL مسموح ومتعدد). `qr_token` ULID قصير للطباعة على الملصق.

#### `asset_warranties`

```bash
php artisan make:model AssetWarranty -mfs
```

```sql
CREATE TABLE asset_warranties (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id       BIGINT UNSIGNED NOT NULL,
  asset_id        BIGINT UNSIGNED NOT NULL,
  warranty_type   VARCHAR(20) NOT NULL DEFAULT 'MANUFACTURER', -- MANUFACTURER | VENDOR | EXTENDED
  provider_name   VARCHAR(150) NULL,
  policy_number   VARCHAR(100) NULL,
  starts_at       DATE NOT NULL,
  ends_at         DATE NOT NULL,
  terms           TEXT NULL,
  claim_phone     VARCHAR(30) NULL,
  status          VARCHAR(20) NOT NULL DEFAULT 'ACTIVE', -- ACTIVE | EXPIRED | VOID
  created_at      DATETIME(6) NOT NULL,
  updated_at      DATETIME(6) NULL,
  KEY idx_aw_asset (tenant_id, asset_id),
  KEY idx_aw_expiry (tenant_id, ends_at),
  CONSTRAINT fk_aw_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_aw_asset FOREIGN KEY (tenant_id, asset_id) REFERENCES assets (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_aw_dates CHECK (ends_at >= starts_at)
);
```

#### `asset_inspections`

```bash
php artisan make:model AssetInspection -mfs
```

```sql
CREATE TABLE asset_inspections (
  id                    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id             BIGINT UNSIGNED NOT NULL,
  public_id             CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  asset_id              BIGINT UNSIGNED NOT NULL,
  work_order_id         BIGINT UNSIGNED NULL,
  visit_id              BIGINT UNSIGNED NULL,
  inspection_type       VARCHAR(30) NOT NULL DEFAULT 'PERIODIC', -- PERIODIC | AD_HOC | POST_REPAIR
  inspected_at          DATETIME(6) NOT NULL,
  inspected_by_employee_id BIGINT UNSIGNED NULL,
  result                VARCHAR(20) NOT NULL,  -- PASS | FAIL | NEEDS_FOLLOWUP
  findings              TEXT NULL,
  next_due_at           DATE NULL,
  created_at            DATETIME(6) NOT NULL,
  updated_at            DATETIME(6) NULL,
  UNIQUE KEY uq_ai_tenant_id (tenant_id, id),
  UNIQUE KEY uq_ai_public_id (tenant_id, public_id),
  KEY idx_ai_asset (tenant_id, asset_id, inspected_at),
  KEY idx_ai_due (tenant_id, next_due_at),
  KEY idx_ai_wo (tenant_id, work_order_id),
  CONSTRAINT fk_ai_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ai_asset FOREIGN KEY (tenant_id, asset_id) REFERENCES assets (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ai_wo FOREIGN KEY (tenant_id, work_order_id) REFERENCES work_orders (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ai_visit FOREIGN KEY (tenant_id, visit_id) REFERENCES visits (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ai_employee FOREIGN KEY (tenant_id, inspected_by_employee_id)
      REFERENCES employees (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `asset_maintenance_plans`

```bash
php artisan make:model AssetMaintenancePlan -mfs
```

```sql
CREATE TABLE asset_maintenance_plans (
  id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id           BIGINT UNSIGNED NOT NULL,
  public_id           CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  asset_id            BIGINT UNSIGNED NOT NULL,
  service_id          BIGINT UNSIGNED NULL,
  name                VARCHAR(150) NOT NULL,
  interval_type       VARCHAR(20) NOT NULL,   -- DAYS | WEEKS | MONTHS | YEARS
  interval_value      SMALLINT UNSIGNED NOT NULL,
  last_performed_at   DATE NULL,
  next_due_at         DATE NULL,
  auto_create_work_order TINYINT(1) NOT NULL DEFAULT 1,
  is_active           TINYINT(1) NOT NULL DEFAULT 1,
  notes               TEXT NULL,
  created_at          DATETIME(6) NOT NULL,
  updated_at          DATETIME(6) NULL,
  deleted_at          DATETIME(6) NULL,
  UNIQUE KEY uq_amp_tenant_id (tenant_id, id),
  UNIQUE KEY uq_amp_public_id (tenant_id, public_id),
  KEY idx_amp_asset (tenant_id, asset_id, is_active),
  KEY idx_amp_due (tenant_id, next_due_at, is_active),
  CONSTRAINT fk_amp_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_amp_asset FOREIGN KEY (tenant_id, asset_id) REFERENCES assets (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_amp_service FOREIGN KEY (tenant_id, service_id) REFERENCES services (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_amp_interval CHECK (interval_value > 0)
);
```

> **تاريخ الصيانة** لا يُخزَّن في جدول منفصل: يُشتق من `work_orders` + `visits` + `asset_inspections` (كلها تحمل `asset_id`). هذا يمنع ازدواج الحقيقة.

#### `asset_lifecycle_events`

```bash
php artisan make:model AssetLifecycleEvent -mfs
```

```sql
CREATE TABLE asset_lifecycle_events (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id         BIGINT UNSIGNED NOT NULL,
  asset_id          BIGINT UNSIGNED NOT NULL,
  event_type        VARCHAR(30) NOT NULL,  -- INSTALLED | TRANSFERRED | OWNERSHIP_CHANGED | UNDER_REPAIR | RETIRED | SCRAPPED
  occurred_at       DATETIME(6) NOT NULL,
  from_customer_id  BIGINT UNSIGNED NULL,
  to_customer_id    BIGINT UNSIGNED NULL,
  from_site_id      BIGINT UNSIGNED NULL,
  to_site_id        BIGINT UNSIGNED NULL,
  notes             TEXT NULL,
  created_by_membership_id BIGINT UNSIGNED NULL,
  created_at        DATETIME(6) NOT NULL,
  KEY idx_ale_asset (tenant_id, asset_id, occurred_at),
  KEY idx_ale_type (tenant_id, event_type),
  CONSTRAINT fk_ale_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ale_asset FOREIGN KEY (tenant_id, asset_id) REFERENCES assets (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ale_from_customer FOREIGN KEY (tenant_id, from_customer_id)
      REFERENCES customers (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ale_to_customer FOREIGN KEY (tenant_id, to_customer_id)
      REFERENCES customers (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ale_from_site FOREIGN KEY (tenant_id, from_site_id)
      REFERENCES customer_sites (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ale_to_site FOREIGN KEY (tenant_id, to_site_id)
      REFERENCES customer_sites (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ale_created_by FOREIGN KEY (tenant_id, created_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

> **`asset_documents` غير موجود**: المستندات في `attachments` الموحّد (الجزء 14) بنوع `asset`.

---

## 9. الجزء التاسع — المخازن والمخزون

**الهدف:** كمية موثوقة لكل قطعة في كل مخزن، مع أثر كامل لكل حركة.
**علاقته بالمشروع:** أمر العمل يستهلك قطعًا؛ والفاتورة تُسعّرها؛ والترحيل المحاسبي يقيّدها.

> **قواعد ثابتة:** `stock_balances` هو الرصيد الحالي (مشتق من الحركات)، و`stock_movements` هو السجل غير القابل للتعديل. أي تصحيح يتم بحركة عكسية أو `stock_adjustments`.

#### `warehouses`

```bash
php artisan make:model Warehouse -mfs
```

```sql
CREATE TABLE warehouses (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id   BIGINT UNSIGNED NOT NULL,
  public_id   CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  branch_id   BIGINT UNSIGNED NULL,
  code        VARCHAR(50) NOT NULL,
  name        VARCHAR(150) NOT NULL,
  warehouse_type VARCHAR(20) NOT NULL DEFAULT 'BRANCH',  -- MAIN | BRANCH | VAN | CONSIGNMENT
  address     TEXT NULL,
  is_default  TINYINT(1) NOT NULL DEFAULT 0,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  created_at  DATETIME(6) NOT NULL,
  updated_at  DATETIME(6) NULL,
  deleted_at  DATETIME(6) NULL,
  code_active VARCHAR(50) GENERATED ALWAYS AS (IF(deleted_at IS NULL, code, NULL)) STORED,
  UNIQUE KEY uq_wh_tenant_id (tenant_id, id),
  UNIQUE KEY uq_wh_public_id (tenant_id, public_id),
  UNIQUE KEY uq_wh_code (tenant_id, code_active),
  KEY idx_wh_branch (tenant_id, branch_id, is_active),
  CONSTRAINT fk_wh_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_wh_branch FOREIGN KEY (tenant_id, branch_id) REFERENCES branches (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `warehouse_locations`

```bash
php artisan make:model WarehouseLocation -mfs
```

```sql
CREATE TABLE warehouse_locations (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id     BIGINT UNSIGNED NOT NULL,
  warehouse_id  BIGINT UNSIGNED NOT NULL,
  code          VARCHAR(50) NOT NULL,
  name          VARCHAR(150) NULL,
  barcode       VARCHAR(100) NULL,
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  created_at    DATETIME(6) NOT NULL,
  updated_at    DATETIME(6) NULL,
  UNIQUE KEY uq_wl (tenant_id, warehouse_id, code),
  KEY idx_wl_barcode (tenant_id, barcode),
  CONSTRAINT fk_wl_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_wl_warehouse FOREIGN KEY (tenant_id, warehouse_id) REFERENCES warehouses (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `product_categories`

```bash
php artisan make:model ProductCategory -mfs
```

```sql
CREATE TABLE product_categories (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id   BIGINT UNSIGNED NOT NULL,
  public_id   CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  parent_id   BIGINT UNSIGNED NULL,
  code        VARCHAR(50) NOT NULL,
  name        VARCHAR(150) NOT NULL,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  created_at  DATETIME(6) NOT NULL,
  updated_at  DATETIME(6) NULL,
  deleted_at  DATETIME(6) NULL,
  code_active VARCHAR(50) GENERATED ALWAYS AS (IF(deleted_at IS NULL, code, NULL)) STORED,
  UNIQUE KEY uq_pc_tenant_id (tenant_id, id),
  UNIQUE KEY uq_pc_public_id (tenant_id, public_id),
  UNIQUE KEY uq_pc_code (tenant_id, code_active),
  KEY idx_pc_parent (tenant_id, parent_id),
  CONSTRAINT fk_pc_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_pc_parent FOREIGN KEY (tenant_id, parent_id) REFERENCES product_categories (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `units_of_measure`

```bash
php artisan make:model UnitOfMeasure -mfs
```

```sql
CREATE TABLE units_of_measure (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id      BIGINT UNSIGNED NOT NULL,
  code           VARCHAR(20) NOT NULL,
  name           VARCHAR(80) NOT NULL,
  allows_decimals TINYINT(1) NOT NULL DEFAULT 0,
  is_active      TINYINT(1) NOT NULL DEFAULT 1,
  created_at     DATETIME(6) NOT NULL,
  updated_at     DATETIME(6) NULL,
  deleted_at     DATETIME(6) NULL,
  code_active    VARCHAR(20) GENERATED ALWAYS AS (IF(deleted_at IS NULL, code, NULL)) STORED,
  UNIQUE KEY uq_uom_tenant_id (tenant_id, id),
  UNIQUE KEY uq_uom_code (tenant_id, code_active),
  CONSTRAINT fk_uom_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `products`

```bash
php artisan make:model Product -mfs
```

```sql
CREATE TABLE products (
  id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id          BIGINT UNSIGNED NOT NULL,
  public_id          CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  product_category_id BIGINT UNSIGNED NULL,
  uom_id             BIGINT UNSIGNED NULL,
  tax_rate_id        BIGINT UNSIGNED NULL,
  sku                VARCHAR(80) NOT NULL,
  barcode            VARCHAR(100) NULL,
  name               VARCHAR(200) NOT NULL,
  description        TEXT NULL,
  product_type       VARCHAR(20) NOT NULL DEFAULT 'PART',  -- PART | CONSUMABLE | TOOL
  manufacturer_id    BIGINT UNSIGNED NULL,
  cost_price         DECIMAL(19,4) NOT NULL DEFAULT 0,
  selling_price      DECIMAL(19,4) NOT NULL DEFAULT 0,
  is_stockable       TINYINT(1) NOT NULL DEFAULT 1,
  is_serialized      TINYINT(1) NOT NULL DEFAULT 0,
  reorder_level      DECIMAL(20,6) NULL,
  reorder_quantity   DECIMAL(20,6) NULL,
  is_active          TINYINT(1) NOT NULL DEFAULT 1,
  created_at         DATETIME(6) NOT NULL,
  updated_at         DATETIME(6) NULL,
  deleted_at         DATETIME(6) NULL,
  sku_active         VARCHAR(80) GENERATED ALWAYS AS (IF(deleted_at IS NULL, sku, NULL)) STORED,
  UNIQUE KEY uq_products_tenant_id (tenant_id, id),
  UNIQUE KEY uq_products_public_id (tenant_id, public_id),
  UNIQUE KEY uq_products_sku (tenant_id, sku_active),
  KEY idx_products_barcode (tenant_id, barcode),
  KEY idx_products_category (tenant_id, product_category_id, is_active),
  KEY idx_products_name (tenant_id, name),
  KEY idx_products_tax (tenant_id, tax_rate_id),
  CONSTRAINT fk_products_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_products_category FOREIGN KEY (tenant_id, product_category_id)
      REFERENCES product_categories (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_products_uom FOREIGN KEY (tenant_id, uom_id) REFERENCES units_of_measure (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_products_tax FOREIGN KEY (tenant_id, tax_rate_id) REFERENCES tax_rates (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_products_manufacturer FOREIGN KEY (tenant_id, manufacturer_id)
      REFERENCES manufacturers (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

> `barcode` ليس unique: قد يتكرر بين منتجين (باركود مورّد). البحث يعرض الاحتمالات.

#### `product_variants`

```bash
php artisan make:model ProductVariant -mfs
```

```sql
CREATE TABLE product_variants (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id  BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  sku        VARCHAR(80) NOT NULL,
  barcode    VARCHAR(100) NULL,
  name       VARCHAR(150) NULL,
  attributes JSON NULL,
  cost_price DECIMAL(19,4) NULL,
  selling_price DECIMAL(19,4) NULL,
  is_active  TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME(6) NOT NULL,
  updated_at DATETIME(6) NULL,
  deleted_at DATETIME(6) NULL,
  sku_active VARCHAR(80) GENERATED ALWAYS AS (IF(deleted_at IS NULL, sku, NULL)) STORED,
  UNIQUE KEY uq_pv (tenant_id, sku_active),
  KEY idx_pv_product (tenant_id, product_id),
  CONSTRAINT fk_pv_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_pv_product FOREIGN KEY (tenant_id, product_id) REFERENCES products (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `stock_balances`

> `location_scope_id` و`variant_scope_id` المولّدان يجعلان الـ unique صالحًا مع NULL.

```bash
php artisan make:model StockBalance -mfs
```

```sql
CREATE TABLE stock_balances (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id         BIGINT UNSIGNED NOT NULL,
  warehouse_id      BIGINT UNSIGNED NOT NULL,
  location_id       BIGINT UNSIGNED NULL,
  location_scope_id BIGINT UNSIGNED GENERATED ALWAYS AS (IFNULL(location_id, 0)) STORED,
  product_id        BIGINT UNSIGNED NOT NULL,
  variant_id        BIGINT UNSIGNED NULL,
  variant_scope_id  BIGINT UNSIGNED GENERATED ALWAYS AS (IFNULL(variant_id, 0)) STORED,
  quantity          DECIMAL(20,6) NOT NULL DEFAULT 0,
  reserved_quantity DECIMAL(20,6) NOT NULL DEFAULT 0,
  last_movement_at  DATETIME(6) NULL,
  updated_at        DATETIME(6) NULL,
  created_at        DATETIME(6) NOT NULL,
  UNIQUE KEY uq_sb_stock (tenant_id, warehouse_id, location_scope_id, product_id, variant_scope_id),
  KEY idx_sbstock_product (tenant_id, product_id),
  KEY idx_sbstock_variant (tenant_id, variant_id),
  KEY idx_sbstock_warehouse (tenant_id, warehouse_id),
  CONSTRAINT fk_sbstock_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sbstock_warehouse FOREIGN KEY (tenant_id, warehouse_id)
      REFERENCES warehouses (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sbstock_location FOREIGN KEY (tenant_id, location_id)
      REFERENCES warehouse_locations (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sbstock_product FOREIGN KEY (tenant_id, product_id) REFERENCES products (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sbstock_variant FOREIGN KEY (tenant_id, variant_id)
      REFERENCES product_variants (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_sbstock_qty CHECK (reserved_quantity >= 0 AND reserved_quantity <= quantity)
);
```

> التحديث دائمًا ذرّي: `INSERT ... ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)`, مع `CHECK` كخط دفاع أخير.

#### `stock_movements`

> سجل غير قابل للتعديل. الكمية موقّعة: موجب = دخول، سالب = خروج.

```bash
php artisan make:model StockMovement -mfs
```

```sql
CREATE TABLE stock_movements (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id      BIGINT UNSIGNED NOT NULL,
  public_id      CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  warehouse_id   BIGINT UNSIGNED NOT NULL,
  location_id    BIGINT UNSIGNED NULL,
  product_id     BIGINT UNSIGNED NOT NULL,
  variant_id     BIGINT UNSIGNED NULL,
  movement_type  VARCHAR(30) NOT NULL,
                 -- RECEIPT | ISSUE | TRANSFER_OUT | TRANSFER_IN | ADJUSTMENT | RETURN_IN | RETURN_OUT | WORK_ORDER_CONSUMPTION
  quantity       DECIMAL(20,6) NOT NULL,
  unit_cost      DECIMAL(19,4) NOT NULL DEFAULT 0,
  total_cost     DECIMAL(19,4) NOT NULL DEFAULT 0,
  reference_type VARCHAR(50) NULL,      -- work_order | transfer | adjustment | purchase_receipt
  reference_public_id CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NULL,
  work_order_id  BIGINT UNSIGNED NULL,
  stock_transfer_id BIGINT UNSIGNED NULL,
  stock_adjustment_id BIGINT UNSIGNED NULL,
  occurred_at    DATETIME(6) NOT NULL,
  notes          VARCHAR(255) NULL,
  created_by_membership_id BIGINT UNSIGNED NULL,
  created_at     DATETIME(6) NOT NULL,
  UNIQUE KEY uq_sm_tenant_id (tenant_id, id),
  UNIQUE KEY uq_sm_public_id (tenant_id, public_id),
  KEY idx_sm_product (tenant_id, product_id, occurred_at),
  KEY idx_sm_warehouse (tenant_id, warehouse_id, occurred_at),
  KEY idx_sm_reference (tenant_id, reference_type, reference_public_id),
  KEY idx_sm_wo (tenant_id, work_order_id),
  KEY idx_sm_type (tenant_id, movement_type, occurred_at),
  CONSTRAINT fk_sm_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sm_warehouse FOREIGN KEY (tenant_id, warehouse_id) REFERENCES warehouses (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sm_location FOREIGN KEY (tenant_id, location_id)
      REFERENCES warehouse_locations (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sm_product FOREIGN KEY (tenant_id, product_id) REFERENCES products (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sm_variant FOREIGN KEY (tenant_id, variant_id)
      REFERENCES product_variants (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sm_wo FOREIGN KEY (tenant_id, work_order_id) REFERENCES work_orders (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_sm_qty CHECK (quantity <> 0),
  CONSTRAINT chk_sm_cost CHECK (unit_cost >= 0 AND total_cost >= 0)
);
```

#### `stock_transfers`

```bash
php artisan make:model StockTransfer -mfs
```

```sql
CREATE TABLE stock_transfers (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id         BIGINT UNSIGNED NOT NULL,
  public_id         CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  transfer_number   VARCHAR(50) NOT NULL,
  from_warehouse_id BIGINT UNSIGNED NOT NULL,
  to_warehouse_id   BIGINT UNSIGNED NOT NULL,
  status            VARCHAR(30) NOT NULL DEFAULT 'DRAFT',
                    -- DRAFT | PENDING_APPROVAL | APPROVED | IN_TRANSIT | COMPLETED | CANCELLED
  requested_by_membership_id BIGINT UNSIGNED NULL,
  approved_by_membership_id  BIGINT UNSIGNED NULL,
  requested_at      DATETIME(6) NULL,
  approved_at       DATETIME(6) NULL,
  completed_at      DATETIME(6) NULL,
  notes             TEXT NULL,
  created_at        DATETIME(6) NOT NULL,
  updated_at        DATETIME(6) NULL,
  UNIQUE KEY uq_str_tenant_id (tenant_id, id),
  UNIQUE KEY uq_str_public_id (tenant_id, public_id),
  UNIQUE KEY uq_str_number (tenant_id, transfer_number),
  KEY idx_str_from (tenant_id, from_warehouse_id, status),
  KEY idx_str_to (tenant_id, to_warehouse_id, status),
  CONSTRAINT fk_str_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_str_from FOREIGN KEY (tenant_id, from_warehouse_id) REFERENCES warehouses (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_str_to FOREIGN KEY (tenant_id, to_warehouse_id) REFERENCES warehouses (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_str_requested_by FOREIGN KEY (tenant_id, requested_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_str_approved_by FOREIGN KEY (tenant_id, approved_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_str_wh CHECK (from_warehouse_id <> to_warehouse_id)
);
```

#### `stock_transfer_items`

```bash
php artisan make:model StockTransferItem -mfs
```

```sql
CREATE TABLE stock_transfer_items (
  id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id           BIGINT UNSIGNED NOT NULL,
  stock_transfer_id   BIGINT UNSIGNED NOT NULL,
  product_id          BIGINT UNSIGNED NOT NULL,
  variant_id          BIGINT UNSIGNED NULL,
  quantity_requested  DECIMAL(20,6) NOT NULL,
  quantity_shipped    DECIMAL(20,6) NOT NULL DEFAULT 0,
  quantity_received   DECIMAL(20,6) NOT NULL DEFAULT 0,
  unit_cost           DECIMAL(19,4) NOT NULL DEFAULT 0,
  created_at          DATETIME(6) NOT NULL,
  updated_at          DATETIME(6) NULL,
  UNIQUE KEY uq_sti (tenant_id, stock_transfer_id, product_id, variant_id),
  KEY idx_sti_product (tenant_id, product_id),
  CONSTRAINT fk_sti_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sti_transfer FOREIGN KEY (tenant_id, stock_transfer_id)
      REFERENCES stock_transfers (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sti_product FOREIGN KEY (tenant_id, product_id) REFERENCES products (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sti_variant FOREIGN KEY (tenant_id, variant_id)
      REFERENCES product_variants (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_sti_qty CHECK (quantity_requested > 0 AND quantity_shipped >= 0 AND quantity_received >= 0)
);
```

> **تنبيه:** `UNIQUE (tenant_id, ..., variant_id)` مع `variant_id` NULL يسمح بتكرار الصف لنفس المنتج بلا variant. للتنفيذ: أضف `variant_scope_id` مولّدًا (نفس نمط `stock_balances`) قبل الاعتماد على هذا الـ unique.

#### `stock_reservations`

```bash
php artisan make:model StockReservation -mfs
```

```sql
CREATE TABLE stock_reservations (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id     BIGINT UNSIGNED NOT NULL,
  work_order_id BIGINT UNSIGNED NOT NULL,
  warehouse_id  BIGINT UNSIGNED NOT NULL,
  product_id    BIGINT UNSIGNED NOT NULL,
  variant_id    BIGINT UNSIGNED NULL,
  quantity      DECIMAL(20,6) NOT NULL,
  status        VARCHAR(20) NOT NULL DEFAULT 'RESERVED',  -- RESERVED | RELEASED | CONSUMED | EXPIRED
  expires_at    DATETIME(6) NULL,
  created_by_membership_id BIGINT UNSIGNED NULL,
  created_at    DATETIME(6) NOT NULL,
  updated_at    DATETIME(6) NULL,
  KEY idx_sr_wo (tenant_id, work_order_id, status),
  KEY idx_sr_product (tenant_id, warehouse_id, product_id),
  KEY idx_sr_expiry (tenant_id, expires_at, status),
  CONSTRAINT fk_sr_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sr_wo FOREIGN KEY (tenant_id, work_order_id) REFERENCES work_orders (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sr_warehouse FOREIGN KEY (tenant_id, warehouse_id) REFERENCES warehouses (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sr_product FOREIGN KEY (tenant_id, product_id) REFERENCES products (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sr_variant FOREIGN KEY (tenant_id, variant_id)
      REFERENCES product_variants (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sr_created_by FOREIGN KEY (tenant_id, created_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_sr_qty CHECK (quantity > 0)
);
```

#### `stock_adjustments`

```bash
php artisan make:model StockAdjustment -mfs
```

```sql
CREATE TABLE stock_adjustments (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id         BIGINT UNSIGNED NOT NULL,
  public_id         CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  adjustment_number VARCHAR(50) NOT NULL,
  warehouse_id      BIGINT UNSIGNED NOT NULL,
  reason_code       VARCHAR(30) NOT NULL,  -- DAMAGE | LOSS | COUNT_CORRECTION | EXPIRY | OTHER
  status            VARCHAR(20) NOT NULL DEFAULT 'DRAFT',  -- DRAFT | POSTED | CANCELLED
  notes             TEXT NULL,
  created_by_membership_id BIGINT UNSIGNED NULL,
  posted_by_membership_id  BIGINT UNSIGNED NULL,
  posted_at         DATETIME(6) NULL,
  created_at        DATETIME(6) NOT NULL,
  updated_at        DATETIME(6) NULL,
  UNIQUE KEY uq_sadj_tenant_id (tenant_id, id),
  UNIQUE KEY uq_sadj_public_id (tenant_id, public_id),
  UNIQUE KEY uq_sadj_number (tenant_id, adjustment_number),
  KEY idx_sadj_warehouse (tenant_id, warehouse_id, status),
  CONSTRAINT fk_sadj_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sadj_warehouse FOREIGN KEY (tenant_id, warehouse_id) REFERENCES warehouses (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sadj_created_by FOREIGN KEY (tenant_id, created_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sadj_posted_by FOREIGN KEY (tenant_id, posted_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_sadj_posted CHECK (status <> 'POSTED' OR posted_at IS NOT NULL)
);
```

#### `stock_adjustment_items`

```bash
php artisan make:model StockAdjustmentItem -mfs
```

```sql
CREATE TABLE stock_adjustment_items (
  id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id           BIGINT UNSIGNED NOT NULL,
  stock_adjustment_id BIGINT UNSIGNED NOT NULL,
  product_id          BIGINT UNSIGNED NOT NULL,
  variant_id          BIGINT UNSIGNED NULL,
  quantity_delta      DECIMAL(20,6) NOT NULL,   -- موجب/سالب
  unit_cost           DECIMAL(19,4) NOT NULL DEFAULT 0,
  reason              VARCHAR(255) NULL,
  created_at          DATETIME(6) NOT NULL,
  KEY idx_sadi_adjustment (tenant_id, stock_adjustment_id),
  KEY idx_sadi_product (tenant_id, product_id),
  CONSTRAINT fk_sadi_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sadi_adjustment FOREIGN KEY (tenant_id, stock_adjustment_id)
      REFERENCES stock_adjustments (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sadi_product FOREIGN KEY (tenant_id, product_id) REFERENCES products (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sadi_variant FOREIGN KEY (tenant_id, variant_id)
      REFERENCES product_variants (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_sadi_delta CHECK (quantity_delta <> 0)
);
```

#### `stock_counts`

```bash
php artisan make:model StockCount -mfs
```

```sql
CREATE TABLE stock_counts (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id      BIGINT UNSIGNED NOT NULL,
  public_id      CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  count_number   VARCHAR(50) NOT NULL,
  warehouse_id   BIGINT UNSIGNED NOT NULL,
  scope          VARCHAR(20) NOT NULL DEFAULT 'FULL',  -- FULL | PARTIAL | CYCLE
  status         VARCHAR(20) NOT NULL DEFAULT 'DRAFT', -- DRAFT | COUNTING | REVIEW | POSTED | CANCELLED
  started_at     DATETIME(6) NULL,
  completed_at   DATETIME(6) NULL,
  posted_by_membership_id BIGINT UNSIGNED NULL,
  notes          TEXT NULL,
  created_at     DATETIME(6) NOT NULL,
  updated_at     DATETIME(6) NULL,
  UNIQUE KEY uq_scnt_tenant_id (tenant_id, id),
  UNIQUE KEY uq_scnt_public_id (tenant_id, public_id),
  UNIQUE KEY uq_scnt_number (tenant_id, count_number),
  KEY idx_scnt_warehouse (tenant_id, warehouse_id, status),
  CONSTRAINT fk_scnt_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_scnt_warehouse FOREIGN KEY (tenant_id, warehouse_id) REFERENCES warehouses (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_scnt_posted_by FOREIGN KEY (tenant_id, posted_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `stock_count_items`

```bash
php artisan make:model StockCountItem -mfs
```

```sql
CREATE TABLE stock_count_items (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id         BIGINT UNSIGNED NOT NULL,
  stock_count_id    BIGINT UNSIGNED NOT NULL,
  product_id        BIGINT UNSIGNED NOT NULL,
  variant_id        BIGINT UNSIGNED NULL,
  location_id       BIGINT UNSIGNED NULL,
  expected_quantity DECIMAL(20,6) NOT NULL DEFAULT 0,
  counted_quantity  DECIMAL(20,6) NULL,
  variance_quantity DECIMAL(20,6) NULL,
  unit_cost         DECIMAL(19,4) NOT NULL DEFAULT 0,
  notes             VARCHAR(255) NULL,
  created_at        DATETIME(6) NOT NULL,
  updated_at        DATETIME(6) NULL,
  KEY idx_sci_count (tenant_id, stock_count_id),
  KEY idx_sci_product (tenant_id, product_id),
  CONSTRAINT fk_sci_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sci_count FOREIGN KEY (tenant_id, stock_count_id) REFERENCES stock_counts (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sci_product FOREIGN KEY (tenant_id, product_id) REFERENCES products (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sci_variant FOREIGN KEY (tenant_id, variant_id)
      REFERENCES product_variants (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sci_location FOREIGN KEY (tenant_id, location_id)
      REFERENCES warehouse_locations (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `work_order_materials`

> القطع المستخدمة في أمر عمل. `is_returned` للقطع التي أُخذت ثم أُعيدت للمخزن.

```bash
php artisan make:model WorkOrderMaterial -mfs
```

```sql
CREATE TABLE work_order_materials (
  id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id        BIGINT UNSIGNED NOT NULL,
  work_order_id    BIGINT UNSIGNED NOT NULL,
  visit_id         BIGINT UNSIGNED NULL,
  product_id       BIGINT UNSIGNED NOT NULL,
  variant_id       BIGINT UNSIGNED NULL,
  warehouse_id     BIGINT UNSIGNED NOT NULL,
  quantity         DECIMAL(20,6) NOT NULL,
  unit_cost        DECIMAL(19,4) NOT NULL DEFAULT 0,
  unit_price       DECIMAL(19,4) NOT NULL DEFAULT 0,
  source           VARCHAR(20) NOT NULL DEFAULT 'STOCK',  -- STOCK | VAN | PURCHASE | CUSTOMER_SUPPLIED
  stock_movement_id BIGINT UNSIGNED NULL,
  is_returned      TINYINT(1) NOT NULL DEFAULT 0,
  returned_quantity DECIMAL(20,6) NOT NULL DEFAULT 0,
  created_by_employee_id BIGINT UNSIGNED NULL,
  created_at       DATETIME(6) NOT NULL,
  updated_at       DATETIME(6) NULL,
  KEY idx_wom_wo (tenant_id, work_order_id),
  KEY idx_wom_product (tenant_id, product_id),
  KEY idx_wom_visit (tenant_id, visit_id),
  KEY idx_wom_movement (tenant_id, stock_movement_id),
  CONSTRAINT fk_wom_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_wom_wo FOREIGN KEY (tenant_id, work_order_id) REFERENCES work_orders (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_wom_visit FOREIGN KEY (tenant_id, visit_id) REFERENCES visits (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_wom_product FOREIGN KEY (tenant_id, product_id) REFERENCES products (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_wom_variant FOREIGN KEY (tenant_id, variant_id)
      REFERENCES product_variants (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_wom_warehouse FOREIGN KEY (tenant_id, warehouse_id) REFERENCES warehouses (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_wom_movement FOREIGN KEY (tenant_id, stock_movement_id)
      REFERENCES stock_movements (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_wom_employee FOREIGN KEY (tenant_id, created_by_employee_id)
      REFERENCES employees (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_wom_qty CHECK (quantity > 0 AND returned_quantity >= 0 AND returned_quantity <= quantity)
);
```

> **تقييم المخزون** (FIFO/متوسط) غير مُنمذج في V1: `unit_cost` على الحركة يكفي لحساب تكلفة أمر العمل مباشرة. جدول `inventory_valuation_layers` يُضاف في V2 دون كسر أي علاقة.

---

## 10. الجزء العاشر — المشتريات والموردون

**الهدف:** دورة الشراء: طلب → أمر شراء → استلام → فاتورة مورد → سداد، مع أثر مخزني ومحاسبي.
**علاقته بالمشروع:** الاستلام يُنشئ `stock_movements`؛ الفاتورة تُنشئ التزامًا في `supplier_ledger` عبر القيود.

#### `suppliers`

```bash
php artisan make:model Supplier -mfs
```

```sql
CREATE TABLE suppliers (
  id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id          BIGINT UNSIGNED NOT NULL,
  public_id          CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  code               VARCHAR(50) NOT NULL,
  name               VARCHAR(200) NOT NULL,
  legal_name         VARCHAR(200) NULL,
  tax_registration_number VARCHAR(100) NULL,
  currency_id        BIGINT UNSIGNED NULL,
  payment_terms_days SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  phone              VARCHAR(30) NULL,
  email              VARCHAR(190) NULL,
  address            TEXT NULL,
  status             VARCHAR(20) NOT NULL DEFAULT 'ACTIVE',  -- ACTIVE | INACTIVE | BLOCKED
  notes              TEXT NULL,
  created_at         DATETIME(6) NOT NULL,
  updated_at         DATETIME(6) NULL,
  deleted_at         DATETIME(6) NULL,
  code_active        VARCHAR(50) GENERATED ALWAYS AS (IF(deleted_at IS NULL, code, NULL)) STORED,
  UNIQUE KEY uq_sup_tenant_id (tenant_id, id),
  UNIQUE KEY uq_sup_public_id (tenant_id, public_id),
  UNIQUE KEY uq_sup_code (tenant_id, code_active),
  KEY idx_sup_name (tenant_id, name),
  KEY idx_sup_status (tenant_id, status),
  CONSTRAINT fk_sup_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sup_currency FOREIGN KEY (currency_id) REFERENCES currencies (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `supplier_contacts`

```bash
php artisan make:model SupplierContact -mfs
```

```sql
CREATE TABLE supplier_contacts (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id   BIGINT UNSIGNED NOT NULL,
  supplier_id BIGINT UNSIGNED NOT NULL,
  name        VARCHAR(150) NOT NULL,
  job_title   VARCHAR(120) NULL,
  phone       VARCHAR(30) NULL,
  email       VARCHAR(190) NULL,
  is_primary  TINYINT(1) NOT NULL DEFAULT 0,
  created_at  DATETIME(6) NOT NULL,
  updated_at  DATETIME(6) NULL,
  KEY idx_suc_supplier (tenant_id, supplier_id),
  CONSTRAINT fk_suc_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_suc_supplier FOREIGN KEY (tenant_id, supplier_id) REFERENCES suppliers (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `purchase_requests`

```bash
php artisan make:model PurchaseRequest -mfs
```

```sql
CREATE TABLE purchase_requests (
  id                       BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id                BIGINT UNSIGNED NOT NULL,
  public_id                CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  request_number           VARCHAR(50) NOT NULL,
  branch_id                BIGINT UNSIGNED NOT NULL,
  warehouse_id             BIGINT UNSIGNED NULL,
  requested_by_membership_id BIGINT UNSIGNED NOT NULL,
  needed_by                DATE NULL,
  priority                 VARCHAR(20) NOT NULL DEFAULT 'NORMAL',
  status                   VARCHAR(20) NOT NULL DEFAULT 'DRAFT',
                           -- DRAFT | SUBMITTED | APPROVED | REJECTED | CONVERTED | CANCELLED
  approved_by_membership_id BIGINT UNSIGNED NULL,
  approved_at              DATETIME(6) NULL,
  rejection_reason         VARCHAR(255) NULL,
  notes                    TEXT NULL,
  created_at               DATETIME(6) NOT NULL,
  updated_at               DATETIME(6) NULL,
  UNIQUE KEY uq_pr_tenant_id (tenant_id, id),
  UNIQUE KEY uq_pr_public_id (tenant_id, public_id),
  UNIQUE KEY uq_pr_number (tenant_id, request_number),
  KEY idx_pr_status (tenant_id, status, created_at),
  KEY idx_pr_branch (tenant_id, branch_id),
  CONSTRAINT fk_pr_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_pr_branch FOREIGN KEY (tenant_id, branch_id) REFERENCES branches (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_pr_warehouse FOREIGN KEY (tenant_id, warehouse_id) REFERENCES warehouses (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_pr_requested_by FOREIGN KEY (tenant_id, requested_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_pr_approved_by FOREIGN KEY (tenant_id, approved_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `purchase_request_items`

```bash
php artisan make:model PurchaseRequestItem -mfs
```

```sql
CREATE TABLE purchase_request_items (
  id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id           BIGINT UNSIGNED NOT NULL,
  purchase_request_id BIGINT UNSIGNED NOT NULL,
  product_id          BIGINT UNSIGNED NOT NULL,
  variant_id          BIGINT UNSIGNED NULL,
  quantity            DECIMAL(20,6) NOT NULL,
  estimated_unit_price DECIMAL(19,4) NULL,
  supplier_id         BIGINT UNSIGNED NULL,
  notes               VARCHAR(255) NULL,
  created_at          DATETIME(6) NOT NULL,
  KEY idx_pri_request (tenant_id, purchase_request_id),
  KEY idx_pri_product (tenant_id, product_id),
  CONSTRAINT fk_pri_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_pri_request FOREIGN KEY (tenant_id, purchase_request_id)
      REFERENCES purchase_requests (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_pri_product FOREIGN KEY (tenant_id, product_id) REFERENCES products (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_pri_variant FOREIGN KEY (tenant_id, variant_id)
      REFERENCES product_variants (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_pri_supplier FOREIGN KEY (tenant_id, supplier_id) REFERENCES suppliers (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_pri_qty CHECK (quantity > 0)
);
```

#### `purchase_orders`

```bash
php artisan make:model PurchaseOrder -mfs
```

```sql
CREATE TABLE purchase_orders (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id         BIGINT UNSIGNED NOT NULL,
  public_id         CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  order_number      VARCHAR(50) NOT NULL,
  supplier_id       BIGINT UNSIGNED NOT NULL,
  branch_id         BIGINT UNSIGNED NOT NULL,
  warehouse_id      BIGINT UNSIGNED NOT NULL,
  purchase_request_id BIGINT UNSIGNED NULL,
  currency_id       BIGINT UNSIGNED NOT NULL,
  exchange_rate     DECIMAL(20,10) NOT NULL DEFAULT 1,
  status            VARCHAR(30) NOT NULL DEFAULT 'DRAFT',
                    -- DRAFT | SENT | PARTIALLY_RECEIVED | RECEIVED | CANCELLED | CLOSED
  order_date        DATE NOT NULL,
  expected_date     DATE NULL,
  subtotal          DECIMAL(19,4) NOT NULL DEFAULT 0,
  discount_total    DECIMAL(19,4) NOT NULL DEFAULT 0,
  tax_total         DECIMAL(19,4) NOT NULL DEFAULT 0,
  total             DECIMAL(19,4) NOT NULL DEFAULT 0,
  notes             TEXT NULL,
  approved_by_membership_id BIGINT UNSIGNED NULL,
  approved_at       DATETIME(6) NULL,
  created_by_membership_id BIGINT UNSIGNED NULL,
  created_at        DATETIME(6) NOT NULL,
  updated_at        DATETIME(6) NULL,
  UNIQUE KEY uq_po_tenant_id (tenant_id, id),
  UNIQUE KEY uq_po_public_id (tenant_id, public_id),
  UNIQUE KEY uq_po_number (tenant_id, order_number),
  KEY idx_po_supplier (tenant_id, supplier_id, status),
  KEY idx_po_status (tenant_id, status, order_date),
  KEY idx_po_branch (tenant_id, branch_id),
  CONSTRAINT fk_po_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_po_supplier FOREIGN KEY (tenant_id, supplier_id) REFERENCES suppliers (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_po_branch FOREIGN KEY (tenant_id, branch_id) REFERENCES branches (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_po_warehouse FOREIGN KEY (tenant_id, warehouse_id) REFERENCES warehouses (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_po_request FOREIGN KEY (tenant_id, purchase_request_id)
      REFERENCES purchase_requests (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_po_currency FOREIGN KEY (currency_id) REFERENCES currencies (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_po_approved_by FOREIGN KEY (tenant_id, approved_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_po_created_by FOREIGN KEY (tenant_id, created_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_po_totals CHECK (subtotal >= 0 AND total = subtotal - discount_total + tax_total)
);
```

#### `purchase_order_items`

```bash
php artisan make:model PurchaseOrderItem -mfs
```

```sql
CREATE TABLE purchase_order_items (
  id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id        BIGINT UNSIGNED NOT NULL,
  purchase_order_id BIGINT UNSIGNED NOT NULL,
  product_id       BIGINT UNSIGNED NOT NULL,
  variant_id       BIGINT UNSIGNED NULL,
  description      VARCHAR(255) NULL,
  quantity_ordered DECIMAL(20,6) NOT NULL,
  quantity_received DECIMAL(20,6) NOT NULL DEFAULT 0,
  unit_cost        DECIMAL(19,4) NOT NULL,
  discount_amount  DECIMAL(19,4) NOT NULL DEFAULT 0,
  tax_rate_id      BIGINT UNSIGNED NULL,
  tax_percent      DECIMAL(9,6) NOT NULL DEFAULT 0,
  tax_amount       DECIMAL(19,4) NOT NULL DEFAULT 0,
  line_total       DECIMAL(19,4) NOT NULL DEFAULT 0,
  sort_order       SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at       DATETIME(6) NOT NULL,
  updated_at       DATETIME(6) NULL,
  KEY idx_poi_order (tenant_id, purchase_order_id),
  KEY idx_poi_product (tenant_id, product_id),
  CONSTRAINT fk_poi_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_poi_order FOREIGN KEY (tenant_id, purchase_order_id)
      REFERENCES purchase_orders (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_poi_product FOREIGN KEY (tenant_id, product_id) REFERENCES products (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_poi_variant FOREIGN KEY (tenant_id, variant_id)
      REFERENCES product_variants (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_poi_tax FOREIGN KEY (tenant_id, tax_rate_id) REFERENCES tax_rates (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_poi_qty CHECK (quantity_ordered > 0 AND quantity_received >= 0 AND quantity_received <= quantity_ordered)
);
```

#### `goods_receipts`

```bash
php artisan make:model GoodsReceipt -mfs
```

```sql
CREATE TABLE goods_receipts (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id         BIGINT UNSIGNED NOT NULL,
  public_id         CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  receipt_number    VARCHAR(50) NOT NULL,
  purchase_order_id BIGINT UNSIGNED NOT NULL,
  warehouse_id      BIGINT UNSIGNED NOT NULL,
  supplier_delivery_note VARCHAR(100) NULL,
  status            VARCHAR(20) NOT NULL DEFAULT 'DRAFT',  -- DRAFT | POSTED | CANCELLED
  received_at       DATETIME(6) NULL,
  received_by_membership_id BIGINT UNSIGNED NULL,
  notes             TEXT NULL,
  created_at        DATETIME(6) NOT NULL,
  updated_at        DATETIME(6) NULL,
  UNIQUE KEY uq_gr_tenant_id (tenant_id, id),
  UNIQUE KEY uq_gr_public_id (tenant_id, public_id),
  UNIQUE KEY uq_gr_number (tenant_id, receipt_number),
  KEY idx_gr_po (tenant_id, purchase_order_id),
  KEY idx_gr_status (tenant_id, status, received_at),
  CONSTRAINT fk_gr_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_gr_po FOREIGN KEY (tenant_id, purchase_order_id)
      REFERENCES purchase_orders (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_gr_warehouse FOREIGN KEY (tenant_id, warehouse_id) REFERENCES warehouses (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_gr_received_by FOREIGN KEY (tenant_id, received_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_gr_posted CHECK (status <> 'POSTED' OR received_at IS NOT NULL)
);
```

#### `goods_receipt_items`

```bash
php artisan make:model GoodsReceiptItem -mfs
```

```sql
CREATE TABLE goods_receipt_items (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id         BIGINT UNSIGNED NOT NULL,
  goods_receipt_id  BIGINT UNSIGNED NOT NULL,
  purchase_order_item_id BIGINT UNSIGNED NULL,
  product_id        BIGINT UNSIGNED NOT NULL,
  variant_id        BIGINT UNSIGNED NULL,
  quantity_received DECIMAL(20,6) NOT NULL,
  unit_cost         DECIMAL(19,4) NOT NULL,
  stock_movement_id BIGINT UNSIGNED NULL,
  created_at        DATETIME(6) NOT NULL,
  KEY idx_gri_receipt (tenant_id, goods_receipt_id),
  KEY idx_gri_product (tenant_id, product_id),
  CONSTRAINT fk_gri_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_gri_receipt FOREIGN KEY (tenant_id, goods_receipt_id)
      REFERENCES goods_receipts (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_gri_po_item FOREIGN KEY (tenant_id, purchase_order_item_id)
      REFERENCES purchase_order_items (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_gri_product FOREIGN KEY (tenant_id, product_id) REFERENCES products (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_gri_variant FOREIGN KEY (tenant_id, variant_id)
      REFERENCES product_variants (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_gri_movement FOREIGN KEY (tenant_id, stock_movement_id)
      REFERENCES stock_movements (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_gri_qty CHECK (quantity_received > 0)
);
```

#### `supplier_invoices`

```bash
php artisan make:model SupplierInvoice -mfs
```

```sql
CREATE TABLE supplier_invoices (
  id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id          BIGINT UNSIGNED NOT NULL,
  public_id          CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  supplier_id        BIGINT UNSIGNED NOT NULL,
  purchase_order_id  BIGINT UNSIGNED NULL,
  goods_receipt_id   BIGINT UNSIGNED NULL,
  supplier_invoice_number VARCHAR(100) NOT NULL,
  internal_number    VARCHAR(50) NULL,
  currency_id        BIGINT UNSIGNED NOT NULL,
  exchange_rate      DECIMAL(20,10) NOT NULL DEFAULT 1,
  issue_date         DATE NOT NULL,
  due_date           DATE NULL,
  subtotal           DECIMAL(19,4) NOT NULL DEFAULT 0,
  tax_total          DECIMAL(19,4) NOT NULL DEFAULT 0,
  total              DECIMAL(19,4) NOT NULL DEFAULT 0,
  paid_amount        DECIMAL(19,4) NOT NULL DEFAULT 0,
  balance            DECIMAL(19,4) NOT NULL DEFAULT 0,
  status             VARCHAR(20) NOT NULL DEFAULT 'DRAFT',  -- DRAFT | POSTED | PARTIALLY_PAID | PAID | VOID
  match_status       VARCHAR(20) NOT NULL DEFAULT 'PENDING', -- PENDING | MATCHED | VARIANCE | BYPASSED
  variance_amount    DECIMAL(19,4) NULL,
  notes              TEXT NULL,
  posted_at          DATETIME(6) NULL,
  created_at         DATETIME(6) NOT NULL,
  updated_at         DATETIME(6) NULL,
  UNIQUE KEY uq_si_tenant_id (tenant_id, id),
  UNIQUE KEY uq_si_public_id (tenant_id, public_id),
  UNIQUE KEY uq_si_supplier_number (tenant_id, supplier_id, supplier_invoice_number),
  KEY idx_si_supplier (tenant_id, supplier_id, status),
  KEY idx_si_due (tenant_id, due_date, status),
  KEY idx_si_po (tenant_id, purchase_order_id),
  CONSTRAINT fk_si_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_si_supplier FOREIGN KEY (tenant_id, supplier_id) REFERENCES suppliers (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_si_po FOREIGN KEY (tenant_id, purchase_order_id)
      REFERENCES purchase_orders (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_si_receipt FOREIGN KEY (tenant_id, goods_receipt_id)
      REFERENCES goods_receipts (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_si_currency FOREIGN KEY (currency_id) REFERENCES currencies (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_si_totals CHECK (total >= 0 AND paid_amount >= 0 AND balance >= 0)
);
```

#### `supplier_invoice_items`

```bash
php artisan make:model SupplierInvoiceItem -mfs
```

```sql
CREATE TABLE supplier_invoice_items (
  id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id           BIGINT UNSIGNED NOT NULL,
  supplier_invoice_id BIGINT UNSIGNED NOT NULL,
  purchase_order_item_id BIGINT UNSIGNED NULL,
  product_id          BIGINT UNSIGNED NULL,
  description         VARCHAR(255) NOT NULL,
  quantity            DECIMAL(20,6) NOT NULL DEFAULT 1,
  unit_cost           DECIMAL(19,4) NOT NULL DEFAULT 0,
  tax_percent         DECIMAL(9,6) NOT NULL DEFAULT 0,
  tax_amount          DECIMAL(19,4) NOT NULL DEFAULT 0,
  line_total          DECIMAL(19,4) NOT NULL DEFAULT 0,
  created_at          DATETIME(6) NOT NULL,
  KEY idx_sii_invoice (tenant_id, supplier_invoice_id),
  KEY idx_sii_product (tenant_id, product_id),
  CONSTRAINT fk_sii_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sii_invoice FOREIGN KEY (tenant_id, supplier_invoice_id)
      REFERENCES supplier_invoices (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sii_po_item FOREIGN KEY (tenant_id, purchase_order_item_id)
      REFERENCES purchase_order_items (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sii_product FOREIGN KEY (tenant_id, product_id) REFERENCES products (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `supplier_payments`

```bash
php artisan make:model SupplierPayment -mfs
```

```sql
CREATE TABLE supplier_payments (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id      BIGINT UNSIGNED NOT NULL,
  public_id      CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  payment_number VARCHAR(50) NOT NULL,
  supplier_id    BIGINT UNSIGNED NOT NULL,
  currency_id    BIGINT UNSIGNED NOT NULL,
  exchange_rate  DECIMAL(20,10) NOT NULL DEFAULT 1,
  amount         DECIMAL(19,4) NOT NULL,
  unallocated_amount DECIMAL(19,4) NOT NULL DEFAULT 0,
  method         VARCHAR(20) NOT NULL DEFAULT 'CASH',  -- CASH | BANK | CHEQUE | WALLET
  reference      VARCHAR(100) NULL,
  paid_at        DATETIME(6) NOT NULL,
  status         VARCHAR(20) NOT NULL DEFAULT 'POSTED', -- DRAFT | POSTED | VOID
  notes          TEXT NULL,
  created_by_membership_id BIGINT UNSIGNED NULL,
  created_at     DATETIME(6) NOT NULL,
  updated_at     DATETIME(6) NULL,
  UNIQUE KEY uq_spay_tenant_id (tenant_id, id),
  UNIQUE KEY uq_spay_public_id (tenant_id, public_id),
  UNIQUE KEY uq_spay_number (tenant_id, payment_number),
  KEY idx_spay_supplier (tenant_id, supplier_id, paid_at),
  CONSTRAINT fk_spay_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_spay_supplier FOREIGN KEY (tenant_id, supplier_id) REFERENCES suppliers (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_spay_currency FOREIGN KEY (currency_id) REFERENCES currencies (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_spay_created_by FOREIGN KEY (tenant_id, created_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_spay_amount CHECK (amount > 0 AND unallocated_amount >= 0)
);
```

#### `supplier_payment_allocations`

```bash
php artisan make:model SupplierPaymentAllocation -mfs
```

```sql
CREATE TABLE supplier_payment_allocations (
  id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id           BIGINT UNSIGNED NOT NULL,
  supplier_payment_id BIGINT UNSIGNED NOT NULL,
  supplier_invoice_id BIGINT UNSIGNED NOT NULL,
  amount              DECIMAL(19,4) NOT NULL,
  created_at          DATETIME(6) NOT NULL,
  UNIQUE KEY uq_spa (tenant_id, supplier_payment_id, supplier_invoice_id),
  KEY idx_spa_invoice (tenant_id, supplier_invoice_id),
  CONSTRAINT fk_spa_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_spa_payment FOREIGN KEY (tenant_id, supplier_payment_id)
      REFERENCES supplier_payments (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_spa_invoice FOREIGN KEY (tenant_id, supplier_invoice_id)
      REFERENCES supplier_invoices (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_spa_amount CHECK (amount > 0)
);
```

#### `supplier_returns`

```bash
php artisan make:model SupplierReturn -mfs
```

```sql
CREATE TABLE supplier_returns (
  id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id        BIGINT UNSIGNED NOT NULL,
  public_id        CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  return_number    VARCHAR(50) NOT NULL,
  supplier_id      BIGINT UNSIGNED NOT NULL,
  goods_receipt_id BIGINT UNSIGNED NULL,
  warehouse_id     BIGINT UNSIGNED NOT NULL,
  status           VARCHAR(20) NOT NULL DEFAULT 'DRAFT',  -- DRAFT | POSTED | CANCELLED
  reason           VARCHAR(255) NULL,
  total            DECIMAL(19,4) NOT NULL DEFAULT 0,
  returned_at      DATETIME(6) NULL,
  created_by_membership_id BIGINT UNSIGNED NULL,
  created_at       DATETIME(6) NOT NULL,
  updated_at       DATETIME(6) NULL,
  UNIQUE KEY uq_sret_tenant_id (tenant_id, id),
  UNIQUE KEY uq_sret_public_id (tenant_id, public_id),
  UNIQUE KEY uq_sret_number (tenant_id, return_number),
  KEY idx_sret_supplier (tenant_id, supplier_id, status),
  CONSTRAINT fk_sret_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sret_supplier FOREIGN KEY (tenant_id, supplier_id) REFERENCES suppliers (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sret_receipt FOREIGN KEY (tenant_id, goods_receipt_id)
      REFERENCES goods_receipts (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sret_warehouse FOREIGN KEY (tenant_id, warehouse_id)
      REFERENCES warehouses (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sret_created_by FOREIGN KEY (tenant_id, created_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `supplier_return_items`

```bash
php artisan make:model SupplierReturnItem -mfs
```

```sql
CREATE TABLE supplier_return_items (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id         BIGINT UNSIGNED NOT NULL,
  supplier_return_id BIGINT UNSIGNED NOT NULL,
  product_id        BIGINT UNSIGNED NOT NULL,
  variant_id        BIGINT UNSIGNED NULL,
  quantity          DECIMAL(20,6) NOT NULL,
  unit_cost         DECIMAL(19,4) NOT NULL DEFAULT 0,
  stock_movement_id BIGINT UNSIGNED NULL,
  created_at        DATETIME(6) NOT NULL,
  KEY idx_sreti_return (tenant_id, supplier_return_id),
  CONSTRAINT fk_sreti_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sreti_return FOREIGN KEY (tenant_id, supplier_return_id)
      REFERENCES supplier_returns (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sreti_product FOREIGN KEY (tenant_id, product_id) REFERENCES products (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sreti_variant FOREIGN KEY (tenant_id, variant_id)
      REFERENCES product_variants (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_sreti_movement FOREIGN KEY (tenant_id, stock_movement_id)
      REFERENCES stock_movements (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_sreti_qty CHECK (quantity > 0)
);
```

> **Three-way matching** لا يحتاج جدولًا جديدًا: `supplier_invoices.match_status` + `variance_amount` + المقارنة بين `purchase_order_items` و`goods_receipt_items` و`supplier_invoice_items` هي المنطق نفسه. السجل التفصيلي للفروق يُحفظ في `metadata` (JSON) على الفاتورة عند التنفيذ.

---

## 11. الجزء الحادي عشر — الفوترة والضرائب

**الهدف:** مستند بيعي غير قابل للتعديل بعد الترحيل، ومتوافق مع منظومة الفاتورة الإلكترونية المصرية.
**علاقته بالمشروع:** ناتج أمر العمل، ومصدر القيد المحاسبي، ومصدر تحصيل النقد.

> **قرار تصميمي:** الفاتورة والإشعار الدائن والإشعار المدين في جدول واحد `customer_invoices` بعمود `document_type`.
> **السبب:** نفس البنود، نفس العميل، نفس الترقيم، نفس متطلبات ETA — وثلاثة جداول متطابقة تعني ثلاثة أضعاف كود الترحيل والاختبارات. يتم الفصل منطقيًا لا فيزيائيًا.
> **لا يوجد `tax_rules`** في V1: `tax_rates` + `services.tax_rate_id` + `products.tax_rate_id` تكفي. قواعد الضريبة المركّبة (حسب المنطقة/نوع العميل) تُضاف كطبقة أعلى لاحقًا دون تغيير الجداول.

#### `customer_invoices`

```bash
php artisan make:model CustomerInvoice -mfs
```

```sql
CREATE TABLE customer_invoices (
  id                    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id             BIGINT UNSIGNED NOT NULL,
  public_id             CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  document_type         VARCHAR(20) NOT NULL DEFAULT 'INVOICE',  -- INVOICE | CREDIT_NOTE | DEBIT_NOTE
  document_number       VARCHAR(50) NOT NULL,
  parent_invoice_id     BIGINT UNSIGNED NULL,
  customer_id           BIGINT UNSIGNED NOT NULL,
  customer_site_id      BIGINT UNSIGNED NULL,
  work_order_id         BIGINT UNSIGNED NULL,
  booking_id            BIGINT UNSIGNED NULL,
  customer_agreement_id BIGINT UNSIGNED NULL,
  branch_id             BIGINT UNSIGNED NOT NULL,
  currency_id           BIGINT UNSIGNED NOT NULL,
  exchange_rate         DECIMAL(20,10) NOT NULL DEFAULT 1,
  subtotal              DECIMAL(19,4) NOT NULL DEFAULT 0,
  discount_total        DECIMAL(19,4) NOT NULL DEFAULT 0,
  tax_total             DECIMAL(19,4) NOT NULL DEFAULT 0,
  total                 DECIMAL(19,4) NOT NULL DEFAULT 0,
  base_total            DECIMAL(19,4) NOT NULL DEFAULT 0,  -- بعملة الشركة
  paid_amount           DECIMAL(19,4) NOT NULL DEFAULT 0,
  balance               DECIMAL(19,4) NOT NULL DEFAULT 0,
  status                VARCHAR(20) NOT NULL DEFAULT 'DRAFT',
                        -- DRAFT | ISSUED | PARTIALLY_PAID | PAID | VOID
  issue_date            DATE NOT NULL,
  due_date              DATE NULL,
  posted_at             DATETIME(6) NULL,
  voided_at             DATETIME(6) NULL,
  void_reason           VARCHAR(255) NULL,
  eta_status            VARCHAR(30) NOT NULL DEFAULT 'NOT_SUBMITTED',
                        -- NOT_SUBMITTED | PENDING | SUBMITTED | ACCEPTED | REJECTED | FAILED
  eta_uuid              CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  eta_reference         VARCHAR(100) NULL,
  eta_submitted_at      DATETIME(6) NULL,
  eta_accepted_at       DATETIME(6) NULL,
  notes                 TEXT NULL,
  created_by_membership_id BIGINT UNSIGNED NULL,
  created_at            DATETIME(6) NOT NULL,
  updated_at            DATETIME(6) NULL,
  UNIQUE KEY uq_ci_tenant_id (tenant_id, id),
  UNIQUE KEY uq_ci_public_id (tenant_id, public_id),
  UNIQUE KEY uq_ci_number (tenant_id, document_type, document_number),
  UNIQUE KEY uq_ci_eta_uuid (tenant_id, eta_uuid),
  KEY idx_ci_customer (tenant_id, customer_id, status),
  KEY idx_ci_due (tenant_id, due_date, status),
  KEY idx_ci_wo (tenant_id, work_order_id),
  KEY idx_ci_booking (tenant_id, booking_id),
  KEY idx_ci_parent (tenant_id, parent_invoice_id),
  KEY idx_ci_eta (tenant_id, eta_status),
  KEY idx_ci_branch_date (tenant_id, branch_id, issue_date),
  CONSTRAINT fk_ci_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ci_parent FOREIGN KEY (tenant_id, parent_invoice_id)
      REFERENCES customer_invoices (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ci_customer FOREIGN KEY (tenant_id, customer_id) REFERENCES customers (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ci_site FOREIGN KEY (tenant_id, customer_site_id)
      REFERENCES customer_sites (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ci_wo FOREIGN KEY (tenant_id, work_order_id) REFERENCES work_orders (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ci_booking FOREIGN KEY (tenant_id, booking_id) REFERENCES bookings (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ci_agreement FOREIGN KEY (tenant_id, customer_agreement_id)
      REFERENCES customer_agreements (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ci_branch FOREIGN KEY (tenant_id, branch_id) REFERENCES branches (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ci_currency FOREIGN KEY (currency_id) REFERENCES currencies (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ci_created_by FOREIGN KEY (tenant_id, created_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_ci_amounts CHECK (subtotal >= 0 AND discount_total >= 0 AND tax_total >= 0 AND total >= 0 AND paid_amount >= 0 AND balance >= 0),
  CONSTRAINT chk_ci_credit_note CHECK (document_type <> 'CREDIT_NOTE' OR parent_invoice_id IS NOT NULL),
  CONSTRAINT chk_ci_immutable CHECK (status <> 'VOID' OR voided_at IS NOT NULL)
);
```

> **عدم قابلية التعديل:** بعد `status = ISSUED` يُمنع أي `UPDATE` على المبالغ أو البنود بواسطة `Model::updating` guard + policy. التصحيح بـ `CREDIT_NOTE` مرتبط بـ `parent_invoice_id`.
> **`eta_uuid` فريد** لأن ETA ترفض التكرار؛ و`eta_status` يمنع إعادة الإرسال بعد `ACCEPTED`.

#### `customer_invoice_lines`

```bash
php artisan make:model CustomerInvoiceLine -mfs
```

```sql
CREATE TABLE customer_invoice_lines (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id         BIGINT UNSIGNED NOT NULL,
  customer_invoice_id BIGINT UNSIGNED NOT NULL,
  line_type         VARCHAR(20) NOT NULL,   -- SERVICE | PART | LABOR | FEE | DISCOUNT
  service_id        BIGINT UNSIGNED NULL,
  product_id        BIGINT UNSIGNED NULL,
  work_order_item_id BIGINT UNSIGNED NULL,
  description       VARCHAR(255) NOT NULL,
  quantity          DECIMAL(20,6) NOT NULL DEFAULT 1,
  unit_price        DECIMAL(19,4) NOT NULL DEFAULT 0,
  discount_amount   DECIMAL(19,4) NOT NULL DEFAULT 0,
  tax_rate_id       BIGINT UNSIGNED NULL,
  tax_percent       DECIMAL(9,6) NOT NULL DEFAULT 0,
  tax_amount        DECIMAL(19,4) NOT NULL DEFAULT 0,
  line_total        DECIMAL(19,4) NOT NULL DEFAULT 0,
  tax_code          VARCHAR(20) NULL,       -- كود ETA للتصنيف الضريبي
  sort_order        SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at        DATETIME(6) NOT NULL,
  KEY idx_cil_invoice (tenant_id, customer_invoice_id, sort_order),
  KEY idx_cil_service (tenant_id, service_id),
  KEY idx_cil_product (tenant_id, product_id),
  KEY idx_cil_wo_item (tenant_id, work_order_item_id),
  CONSTRAINT fk_cil_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_cil_invoice FOREIGN KEY (tenant_id, customer_invoice_id)
      REFERENCES customer_invoices (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_cil_service FOREIGN KEY (tenant_id, service_id) REFERENCES services (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_cil_product FOREIGN KEY (tenant_id, product_id) REFERENCES products (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_cil_wo_item FOREIGN KEY (tenant_id, work_order_item_id)
      REFERENCES work_order_items (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_cil_tax FOREIGN KEY (tenant_id, tax_rate_id) REFERENCES tax_rates (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_cil_qty CHECK (quantity <> 0),
  CONSTRAINT chk_cil_amounts CHECK (unit_price >= 0 AND discount_amount >= 0 AND tax_amount >= 0)
);
```

#### `customer_payments`

```bash
php artisan make:model CustomerPayment -mfs
```

```sql
CREATE TABLE customer_payments (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id         BIGINT UNSIGNED NOT NULL,
  public_id         CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  payment_number    VARCHAR(50) NOT NULL,
  customer_id       BIGINT UNSIGNED NOT NULL,
  branch_id         BIGINT UNSIGNED NULL,
  currency_id       BIGINT UNSIGNED NOT NULL,
  exchange_rate     DECIMAL(20,10) NOT NULL DEFAULT 1,
  amount            DECIMAL(19,4) NOT NULL,
  base_amount       DECIMAL(19,4) NOT NULL DEFAULT 0,
  unallocated_amount DECIMAL(19,4) NOT NULL DEFAULT 0,
  method            VARCHAR(20) NOT NULL DEFAULT 'CASH',  -- CASH | BANK | CARD | WALLET | CHEQUE
  reference         VARCHAR(100) NULL,
  received_at       DATETIME(6) NOT NULL,
  status            VARCHAR(20) NOT NULL DEFAULT 'POSTED',  -- DRAFT | POSTED | VOID
  notes             TEXT NULL,
  created_by_membership_id BIGINT UNSIGNED NULL,
  created_at        DATETIME(6) NOT NULL,
  updated_at        DATETIME(6) NULL,
  UNIQUE KEY uq_cp_tenant_id (tenant_id, id),
  UNIQUE KEY uq_cp_public_id (tenant_id, public_id),
  UNIQUE KEY uq_cp_number (tenant_id, payment_number),
  KEY idx_cp_customer (tenant_id, customer_id, received_at),
  KEY idx_cp_branch (tenant_id, branch_id, received_at),
  CONSTRAINT fk_cp_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_cp_customer FOREIGN KEY (tenant_id, customer_id) REFERENCES customers (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_cp_branch FOREIGN KEY (tenant_id, branch_id) REFERENCES branches (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_cp_currency FOREIGN KEY (currency_id) REFERENCES currencies (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_cp_created_by FOREIGN KEY (tenant_id, created_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_cp_amount CHECK (amount > 0 AND unallocated_amount >= 0 AND unallocated_amount <= amount)
);
```

#### `payment_allocations`

```bash
php artisan make:model PaymentAllocation -mfs
```

```sql
CREATE TABLE payment_allocations (
  id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id           BIGINT UNSIGNED NOT NULL,
  customer_payment_id BIGINT UNSIGNED NOT NULL,
  customer_invoice_id BIGINT UNSIGNED NOT NULL,
  amount              DECIMAL(19,4) NOT NULL,
  created_at          DATETIME(6) NOT NULL,
  UNIQUE KEY uq_pay_alloc (tenant_id, customer_payment_id, customer_invoice_id),
  KEY idx_pay_alloc_invoice (tenant_id, customer_invoice_id),
  CONSTRAINT fk_pay_alloc_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_pay_alloc_payment FOREIGN KEY (tenant_id, customer_payment_id)
      REFERENCES customer_payments (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_pay_alloc_invoice FOREIGN KEY (tenant_id, customer_invoice_id)
      REFERENCES customer_invoices (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_pay_alloc_amount CHECK (amount > 0)
);
```

> **قاعدة تطبيق (Allocation):** المجموع على الفاتورة لا يتجاوز `balance`، والمجموع على الدفعة لا يتجاوز `amount`. تُفرض داخل transaction مع `SELECT ... FOR UPDATE` على الفاتورة والدفعة.

#### `expense_categories`

```bash
php artisan make:model ExpenseCategory -mfs
```

```sql
CREATE TABLE expense_categories (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id   BIGINT UNSIGNED NOT NULL,
  code        VARCHAR(50) NOT NULL,
  name        VARCHAR(150) NOT NULL,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  created_at  DATETIME(6) NOT NULL,
  updated_at  DATETIME(6) NULL,
  deleted_at  DATETIME(6) NULL,
  code_active VARCHAR(50) GENERATED ALWAYS AS (IF(deleted_at IS NULL, code, NULL)) STORED,
  UNIQUE KEY uq_exc_tenant_id (tenant_id, id),
  UNIQUE KEY uq_exc_code (tenant_id, code_active),
  CONSTRAINT fk_exc_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `expenses`

```bash
php artisan make:model Expense -mfs
```

```sql
CREATE TABLE expenses (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id         BIGINT UNSIGNED NOT NULL,
  public_id         CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  expense_number    VARCHAR(50) NOT NULL,
  expense_category_id BIGINT UNSIGNED NULL,
  branch_id         BIGINT UNSIGNED NOT NULL,
  supplier_id       BIGINT UNSIGNED NULL,
  work_order_id     BIGINT UNSIGNED NULL,
  currency_id       BIGINT UNSIGNED NOT NULL,
  exchange_rate     DECIMAL(20,10) NOT NULL DEFAULT 1,
  amount            DECIMAL(19,4) NOT NULL,
  tax_amount        DECIMAL(19,4) NOT NULL DEFAULT 0,
  total             DECIMAL(19,4) NOT NULL DEFAULT 0,
  paid_at           DATETIME(6) NULL,
  payment_method    VARCHAR(20) NULL,
  status            VARCHAR(20) NOT NULL DEFAULT 'DRAFT',  -- DRAFT | APPROVED | PAID | VOID
  description       VARCHAR(255) NULL,
  receipt_attachment_id BIGINT UNSIGNED NULL,   -- FK في الجزء 14
  created_by_membership_id BIGINT UNSIGNED NULL,
  approved_by_membership_id BIGINT UNSIGNED NULL,
  approved_at       DATETIME(6) NULL,
  created_at        DATETIME(6) NOT NULL,
  updated_at        DATETIME(6) NULL,
  UNIQUE KEY uq_exp_tenant_id (tenant_id, id),
  UNIQUE KEY uq_exp_public_id (tenant_id, public_id),
  UNIQUE KEY uq_exp_number (tenant_id, expense_number),
  KEY idx_exp_date (tenant_id, created_at),
  KEY idx_exp_branch (tenant_id, branch_id),
  KEY idx_exp_category (tenant_id, expense_category_id),
  KEY idx_exp_wo (tenant_id, work_order_id),
  CONSTRAINT fk_exp_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_exp_category FOREIGN KEY (tenant_id, expense_category_id)
      REFERENCES expense_categories (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_exp_branch FOREIGN KEY (tenant_id, branch_id) REFERENCES branches (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_exp_supplier FOREIGN KEY (tenant_id, supplier_id) REFERENCES suppliers (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_exp_wo FOREIGN KEY (tenant_id, work_order_id) REFERENCES work_orders (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_exp_currency FOREIGN KEY (currency_id) REFERENCES currencies (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_exp_created_by FOREIGN KEY (tenant_id, created_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_exp_approved_by FOREIGN KEY (tenant_id, approved_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_exp_amounts CHECK (amount >= 0 AND tax_amount >= 0 AND total = amount + tax_amount)
);
```

#### `exchange_rates`

```bash
php artisan make:model ExchangeRate -mfs
```

```sql
CREATE TABLE exchange_rates (
  id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id        BIGINT UNSIGNED NOT NULL,
  base_currency_id BIGINT UNSIGNED NOT NULL,
  quote_currency_id BIGINT UNSIGNED NOT NULL,
  rate             DECIMAL(20,10) NOT NULL,
  effective_date   DATE NOT NULL,
  source           VARCHAR(50) NULL,       -- CBE | MANUAL | PROVIDER
  created_at       DATETIME(6) NOT NULL,
  updated_at       DATETIME(6) NULL,
  UNIQUE KEY uq_fx (tenant_id, base_currency_id, quote_currency_id, effective_date),
  KEY idx_fx_date (tenant_id, effective_date),
  CONSTRAINT fk_fx_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_fx_base FOREIGN KEY (base_currency_id) REFERENCES currencies (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_fx_quote FOREIGN KEY (quote_currency_id) REFERENCES currencies (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_fx_rate CHECK (rate > 0),
  CONSTRAINT chk_fx_pair CHECK (base_currency_id <> quote_currency_id)
);
```

#### `eta_submissions`

> سجل محاولات الإرسال لمنظومة الضرائب. يحفظ الطلب والرد كاملين للمراجعة والدعم.

```bash
php artisan make:model EtaSubmission -mfs
```

```sql
CREATE TABLE eta_submissions (
  id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id          BIGINT UNSIGNED NOT NULL,
  customer_invoice_id BIGINT UNSIGNED NOT NULL,
  document_type      VARCHAR(20) NOT NULL,
  attempt_number     SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  request_payload    JSON NULL,
  response_payload   JSON NULL,
  http_status        SMALLINT UNSIGNED NULL,
  status             VARCHAR(30) NOT NULL,
                     -- SUBMITTED | ACCEPTED | REJECTED | FAILED | INVALID
  eta_uuid           CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL,
  eta_reference      VARCHAR(100) NULL,
  error_code         VARCHAR(100) NULL,
  error_message      TEXT NULL,
  submitted_at       DATETIME(6) NOT NULL,
  created_at         DATETIME(6) NOT NULL,
  KEY idx_eta_invoice (tenant_id, customer_invoice_id),
  KEY idx_eta_status (tenant_id, status, submitted_at),
  CONSTRAINT fk_eta_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_eta_invoice FOREIGN KEY (tenant_id, customer_invoice_id)
      REFERENCES customer_invoices (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

> **`eta_submissions` للقراءة فقط:** لا يُحذف أي صف. الفشل يعاد إرساله بمحاولة جديدة (`attempt_number + 1`) لا بتعديل الصف.

---

## 12. الجزء الثاني عشر — المحاسبة العامة

**الهدف:** قيد مزدوج كامل: من أي مستند تشغيلي إلى ميزان مراجعة وقوائم مالية.
**علاقته بالمشروع:** يستقبل القيود من الفواتير والمدفوعات والمخزون والمصروفات؛ ولا يستقبل تعديلًا مباشرًا على قيد مُرحَّل.

> **قاعدة حاكمة:** `journal_entry_lines` هو مصدر الحقيقة الوحيد للأرصدة. `account_balances` (وليس جدولًا ماديًا) هو استعلام تجميعي أو Materialized View. أضف جدول تجميع لاحقًا فقط عند الحاجة للأداء، ويُبنى من الـ lines.

#### `accounts`

```bash
php artisan make:model Account -mfs
```

```sql
CREATE TABLE accounts (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id     BIGINT UNSIGNED NOT NULL,
  public_id     CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  parent_id     BIGINT UNSIGNED NULL,
  code          VARCHAR(30) NOT NULL,
  name          VARCHAR(200) NOT NULL,
  account_type  VARCHAR(20) NOT NULL,  -- ASSET | LIABILITY | EQUITY | REVENUE | EXPENSE
  normal_balance VARCHAR(10) NOT NULL, -- DEBIT | CREDIT
  is_control    TINYINT(1) NOT NULL DEFAULT 0,  -- حساب مراقبة (ذمم عملاء، مخزون)
  is_postable   TINYINT(1) NOT NULL DEFAULT 1,  -- يُسمح بالترحيل عليه
  currency_id   BIGINT UNSIGNED NULL,           -- لعملة أجنبية فقط
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  description   VARCHAR(255) NULL,
  created_at    DATETIME(6) NOT NULL,
  updated_at    DATETIME(6) NULL,
  UNIQUE KEY uq_acc_tenant_id (tenant_id, id),
  UNIQUE KEY uq_acc_public_id (tenant_id, public_id),
  UNIQUE KEY uq_acc_code (tenant_id, code),
  KEY idx_acc_parent (tenant_id, parent_id),
  KEY idx_acc_type (tenant_id, account_type, is_active),
  CONSTRAINT fk_acc_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_acc_parent FOREIGN KEY (tenant_id, parent_id) REFERENCES accounts (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_acc_type CHECK (account_type IN ('ASSET','LIABILITY','EQUITY','REVENUE','EXPENSE')),
  CONSTRAINT chk_acc_normal CHECK (normal_balance IN ('DEBIT','CREDIT'))
);
```

#### `cost_centers`

```bash
php artisan make:model CostCenter -mfs
```

```sql
CREATE TABLE cost_centers (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id   BIGINT UNSIGNED NOT NULL,
  public_id   CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  branch_id   BIGINT UNSIGNED NULL,
  code        VARCHAR(50) NOT NULL,
  name        VARCHAR(150) NOT NULL,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  created_at  DATETIME(6) NOT NULL,
  updated_at  DATETIME(6) NULL,
  UNIQUE KEY uq_cc_tenant_id (tenant_id, id),
  UNIQUE KEY uq_cc_public_id (tenant_id, public_id),
  UNIQUE KEY uq_cc_code (tenant_id, code),
  KEY idx_cc_branch (tenant_id, branch_id),
  CONSTRAINT fk_cc_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_cc_branch FOREIGN KEY (tenant_id, branch_id) REFERENCES branches (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `fiscal_years`

```bash
php artisan make:model FiscalYear -mfs
```

```sql
CREATE TABLE fiscal_years (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id  BIGINT UNSIGNED NOT NULL,
  public_id  CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  name       VARCHAR(100) NOT NULL,
  starts_on  DATE NOT NULL,
  ends_on    DATE NOT NULL,
  status     VARCHAR(20) NOT NULL DEFAULT 'OPEN',  -- OPEN | CLOSED
  closed_at  DATETIME(6) NULL,
  closed_by_membership_id BIGINT UNSIGNED NULL,
  created_at DATETIME(6) NOT NULL,
  updated_at DATETIME(6) NULL,
  UNIQUE KEY uq_fy_tenant_id (tenant_id, id),
  UNIQUE KEY uq_fy_public_id (tenant_id, public_id),
  UNIQUE KEY uq_fy_start (tenant_id, starts_on),
  CONSTRAINT fk_fy_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_fy_closed_by FOREIGN KEY (tenant_id, closed_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_fy_dates CHECK (ends_on > starts_on)
);
```

#### `accounting_periods`

```bash
php artisan make:model AccountingPeriod -mfs
```

```sql
CREATE TABLE accounting_periods (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id     BIGINT UNSIGNED NOT NULL,
  fiscal_year_id BIGINT UNSIGNED NOT NULL,
  period_number TINYINT UNSIGNED NOT NULL,
  name          VARCHAR(60) NULL,
  starts_on     DATE NOT NULL,
  ends_on       DATE NOT NULL,
  status        VARCHAR(20) NOT NULL DEFAULT 'OPEN',  -- OPEN | LOCKED | CLOSED
  closed_at     DATETIME(6) NULL,
  closed_by_membership_id BIGINT UNSIGNED NULL,
  created_at    DATETIME(6) NOT NULL,
  updated_at    DATETIME(6) NULL,
  UNIQUE KEY uq_ap_period (tenant_id, fiscal_year_id, period_number),
  KEY idx_ap_dates (tenant_id, starts_on, ends_on),
  CONSTRAINT fk_ap_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ap_fy FOREIGN KEY (tenant_id, fiscal_year_id) REFERENCES fiscal_years (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ap_closed_by FOREIGN KEY (tenant_id, closed_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_ap_dates CHECK (ends_on >= starts_on),
  CONSTRAINT chk_ap_number CHECK (period_number BETWEEN 1 AND 12)
);
```

#### `journal_entries`

```bash
php artisan make:model JournalEntry -mfs
```

```sql
CREATE TABLE journal_entries (
  id                    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id             BIGINT UNSIGNED NOT NULL,
  public_id             CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  entry_number          VARCHAR(50) NOT NULL,
  entry_date            DATE NOT NULL,
  accounting_period_id  BIGINT UNSIGNED NULL,
  source_type           VARCHAR(50) NOT NULL,  -- invoice | payment | stock | expense | adjustment | manual
  source_public_id      CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NULL,
  description           VARCHAR(255) NOT NULL,
  total_debit           DECIMAL(19,4) NOT NULL DEFAULT 0,
  total_credit          DECIMAL(19,4) NOT NULL DEFAULT 0,
  currency_id           BIGINT UNSIGNED NOT NULL,
  exchange_rate         DECIMAL(20,10) NOT NULL DEFAULT 1,
  status                VARCHAR(20) NOT NULL DEFAULT 'DRAFT',  -- DRAFT | POSTED | REVERSED
  reversal_of_entry_id  BIGINT UNSIGNED NULL,
  posted_at             DATETIME(6) NULL,
  posted_by_membership_id BIGINT UNSIGNED NULL,
  created_by_membership_id BIGINT UNSIGNED NULL,
  created_at            DATETIME(6) NOT NULL,
  updated_at            DATETIME(6) NULL,
  UNIQUE KEY uq_je_tenant_id (tenant_id, id),
  UNIQUE KEY uq_je_public_id (tenant_id, public_id),
  UNIQUE KEY uq_je_number (tenant_id, entry_number),
  KEY idx_je_date (tenant_id, entry_date, status),
  KEY idx_je_source (tenant_id, source_type, source_public_id),
  KEY idx_je_period (tenant_id, accounting_period_id),
  KEY idx_je_reversal (tenant_id, reversal_of_entry_id),
  CONSTRAINT fk_je_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_je_period FOREIGN KEY (tenant_id, accounting_period_id)
      REFERENCES accounting_periods (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_je_currency FOREIGN KEY (currency_id) REFERENCES currencies (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_je_reversal FOREIGN KEY (tenant_id, reversal_of_entry_id)
      REFERENCES journal_entries (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_je_posted_by FOREIGN KEY (tenant_id, posted_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_je_created_by FOREIGN KEY (tenant_id, created_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_je_balanced CHECK (total_debit = total_credit),
  CONSTRAINT chk_je_posted CHECK (status <> 'POSTED' OR posted_at IS NOT NULL)
);
```

> **توازن القيد** محمي على مستويين: `CHECK` على الإجماليات (يمنع الـ UPDATE غير المتوازن)، والتحقق من مجموع السطور داخل transaction قبل الترحيل (لأن `CHECK` لا يرى صفوف `journal_entry_lines`).
> **الترحيل العكسي:** `reversal_of_entry_id` + إنشاء قيد معاكس `status = POSTED`. لا يُعدَّل القيد الأصلي أبدًا.

#### `journal_entry_lines`

```bash
php artisan make:model JournalEntryLine -mfs
```

```sql
CREATE TABLE journal_entry_lines (
  id                    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id             BIGINT UNSIGNED NOT NULL,
  journal_entry_id      BIGINT UNSIGNED NOT NULL,
  line_number           SMALLINT UNSIGNED NOT NULL,
  account_id            BIGINT UNSIGNED NOT NULL,
  debit_amount          DECIMAL(19,4) NOT NULL DEFAULT 0,
  credit_amount         DECIMAL(19,4) NOT NULL DEFAULT 0,
  description           VARCHAR(255) NULL,
  branch_id             BIGINT UNSIGNED NULL,
  cost_center_id        BIGINT UNSIGNED NULL,
  customer_id           BIGINT UNSIGNED NULL,
  supplier_id           BIGINT UNSIGNED NULL,
  work_order_id         BIGINT UNSIGNED NULL,
  created_at            DATETIME(6) NOT NULL,
  UNIQUE KEY uq_jel (tenant_id, journal_entry_id, line_number),
  KEY idx_jel_account (tenant_id, account_id, journal_entry_id),
  KEY idx_jel_branch (tenant_id, branch_id),
  KEY idx_jel_cost_center (tenant_id, cost_center_id),
  KEY idx_jel_customer (tenant_id, customer_id),
  KEY idx_jel_supplier (tenant_id, supplier_id),
  KEY idx_jel_wo (tenant_id, work_order_id),
  CONSTRAINT fk_jel_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_jel_entry FOREIGN KEY (tenant_id, journal_entry_id)
      REFERENCES journal_entries (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_jel_account FOREIGN KEY (tenant_id, account_id) REFERENCES accounts (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_jel_branch FOREIGN KEY (tenant_id, branch_id) REFERENCES branches (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_jel_cost_center FOREIGN KEY (tenant_id, cost_center_id)
      REFERENCES cost_centers (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_jel_customer FOREIGN KEY (tenant_id, customer_id) REFERENCES customers (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_jel_supplier FOREIGN KEY (tenant_id, supplier_id) REFERENCES suppliers (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_jel_wo FOREIGN KEY (tenant_id, work_order_id) REFERENCES work_orders (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_jel_side CHECK (
      (debit_amount > 0 AND credit_amount = 0) OR
      (debit_amount = 0 AND credit_amount > 0)
  ),
  CONSTRAINT chk_jel_nonneg CHECK (debit_amount >= 0 AND credit_amount >= 0)
);
```

> **الأبعاد المحاسبية** (Branch / Cost Center / Customer / Supplier / Work Order) أعمدة صريحة على السطر لا جدول EAV — لأن الجداول المفتوحة تقتل أداء ميزان المراجعة. إضافة بُعد جديد لاحقًا = عمود جديد، وهذا مقبول.

---

## 13. الجزء الثالث عشر — البوابة والتكاملات

**الهدف:** توصيل النظام بالعالم: إشعارات، واتساب، webhooks، وواجهة API خارجية.
**علاقته بالمشروع:** كل حدث تشغيلي (حجز، زيارة، فاتورة) يُترجم إلى رسالة أو طلب خارجي.

#### `notification_templates`

```bash
php artisan make:model NotificationTemplate -mfs
```

```sql
CREATE TABLE notification_templates (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id    BIGINT UNSIGNED NOT NULL,
  code         VARCHAR(60) NOT NULL,
  channel      VARCHAR(20) NOT NULL,  -- EMAIL | SMS | WHATSAPP | PUSH | IN_APP
  locale       VARCHAR(10) NOT NULL DEFAULT 'ar',
  subject      VARCHAR(255) NULL,
  body         TEXT NOT NULL,
  variables    JSON NULL,
  is_active    TINYINT(1) NOT NULL DEFAULT 1,
  created_at   DATETIME(6) NOT NULL,
  updated_at   DATETIME(6) NULL,
  deleted_at   DATETIME(6) NULL,
  code_active  VARCHAR(60) GENERATED ALWAYS AS (IF(deleted_at IS NULL, code, NULL)) STORED,
  UNIQUE KEY uq_nt (tenant_id, code_active, channel, locale),
  CONSTRAINT fk_nt_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `notification_deliveries`

```bash
php artisan make:model NotificationDelivery -mfs
```

```sql
CREATE TABLE notification_deliveries (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id         BIGINT UNSIGNED NOT NULL,
  public_id         CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  notification_template_id BIGINT UNSIGNED NULL,
  channel           VARCHAR(20) NOT NULL,
  recipient_type    VARCHAR(50) NOT NULL,   -- user | customer_contact | customer_user
  recipient_id      BIGINT UNSIGNED NOT NULL,
  recipient_address VARCHAR(190) NULL,
  subject           VARCHAR(255) NULL,
  body              TEXT NULL,
  related_type      VARCHAR(50) NULL,
  related_public_id CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NULL,
  status            VARCHAR(20) NOT NULL DEFAULT 'QUEUED',  -- QUEUED | SENT | DELIVERED | FAILED | CANCELLED
  provider_message_id VARCHAR(150) NULL,
  error_message     TEXT NULL,
  attempts          TINYINT UNSIGNED NOT NULL DEFAULT 0,
  scheduled_at      DATETIME(6) NULL,
  sent_at           DATETIME(6) NULL,
  created_at        DATETIME(6) NOT NULL,
  updated_at        DATETIME(6) NULL,
  UNIQUE KEY uq_nd_tenant_id (tenant_id, id),
  UNIQUE KEY uq_nd_public_id (tenant_id, public_id),
  KEY idx_nd_status (tenant_id, status, scheduled_at),
  KEY idx_nd_recipient (tenant_id, recipient_type, recipient_id),
  KEY idx_nd_related (tenant_id, related_type, related_public_id),
  CONSTRAINT fk_nd_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_nd_template FOREIGN KEY (tenant_id, notification_template_id)
      REFERENCES notification_templates (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `webhooks`

```bash
php artisan make:model Webhook -mfs
```

```sql
CREATE TABLE webhooks (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id      BIGINT UNSIGNED NOT NULL,
  public_id      CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  name           VARCHAR(150) NOT NULL,
  url            VARCHAR(500) NOT NULL,
  events         JSON NOT NULL,
  secret         VARCHAR(255) NOT NULL,
  is_active      TINYINT(1) NOT NULL DEFAULT 1,
  last_triggered_at DATETIME(6) NULL,
  failure_count  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at     DATETIME(6) NOT NULL,
  updated_at     DATETIME(6) NULL,
  UNIQUE KEY uq_wh_tenant_id (tenant_id, id),
  UNIQUE KEY uq_wh_public_id (tenant_id, public_id),
  CONSTRAINT fk_wh_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `webhook_deliveries`

```bash
php artisan make:model WebhookDelivery -mfs
```

```sql
CREATE TABLE webhook_deliveries (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id      BIGINT UNSIGNED NOT NULL,
  webhook_id     BIGINT UNSIGNED NOT NULL,
  event_type     VARCHAR(100) NOT NULL,
  payload        JSON NOT NULL,
  response_status SMALLINT UNSIGNED NULL,
  response_body  TEXT NULL,
  status         VARCHAR(20) NOT NULL DEFAULT 'PENDING',  -- PENDING | DELIVERED | FAILED
  attempts       TINYINT UNSIGNED NOT NULL DEFAULT 0,
  next_retry_at  DATETIME(6) NULL,
  delivered_at   DATETIME(6) NULL,
  created_at     DATETIME(6) NOT NULL,
  KEY idx_wd_webhook (tenant_id, webhook_id, created_at),
  KEY idx_wd_status (tenant_id, status, next_retry_at),
  CONSTRAINT fk_wd_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_wd_webhook FOREIGN KEY (tenant_id, webhook_id) REFERENCES webhooks (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `api_clients`

```bash
php artisan make:model ApiClient -mfs
```

```sql
CREATE TABLE api_clients (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id      BIGINT UNSIGNED NOT NULL,
  public_id      CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  name           VARCHAR(150) NOT NULL,
  client_key     CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  abilities      JSON NULL,
  allowed_ips    JSON NULL,
  rate_limit_per_minute SMALLINT UNSIGNED NOT NULL DEFAULT 60,
  is_active      TINYINT(1) NOT NULL DEFAULT 1,
  last_used_at   DATETIME(6) NULL,
  expires_at     DATETIME(6) NULL,
  created_by_membership_id BIGINT UNSIGNED NULL,
  created_at     DATETIME(6) NOT NULL,
  updated_at     DATETIME(6) NULL,
  UNIQUE KEY uq_apic_tenant_id (tenant_id, id),
  UNIQUE KEY uq_apic_public_id (tenant_id, public_id),
  UNIQUE KEY uq_apic_key (client_key),
  CONSTRAINT fk_apic_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_apic_created_by FOREIGN KEY (tenant_id, created_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

> السر (token) لا يُخزَّن هنا: يُخزَّن مُهشَّرًا في `personal_access_tokens` (Sanctum) مع `abilities`. `client_key` للتعريف فقط.

#### `integration_logs`

```bash
php artisan make:model IntegrationLog -mfs
```

```sql
CREATE TABLE integration_logs (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id       BIGINT UNSIGNED NOT NULL,
  integration     VARCHAR(50) NOT NULL,  -- ETA | WHATSAPP | SMS | PAYMOB | WEBHOOK
  direction       VARCHAR(10) NOT NULL,  -- OUTBOUND | INBOUND
  operation       VARCHAR(100) NULL,
  related_type    VARCHAR(50) NULL,
  related_public_id CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NULL,
  request_payload JSON NULL,
  response_payload JSON NULL,
  http_status     SMALLINT UNSIGNED NULL,
  duration_ms     INT UNSIGNED NULL,
  status          VARCHAR(20) NOT NULL,  -- SUCCESS | FAILED | RETRYING
  error_message   TEXT NULL,
  created_at      DATETIME(6) NOT NULL,
  KEY idx_il_lookup (tenant_id, integration, created_at),
  KEY idx_il_status (tenant_id, status, created_at),
  KEY idx_il_related (tenant_id, related_type, related_public_id),
  CONSTRAINT fk_il_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `customer_notification_preferences`

```bash
php artisan make:model CustomerNotificationPreference -mfs
```

```sql
CREATE TABLE customer_notification_preferences (
  id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id        BIGINT UNSIGNED NOT NULL,
  customer_id      BIGINT UNSIGNED NOT NULL,
  allow_email      TINYINT(1) NOT NULL DEFAULT 1,
  allow_sms        TINYINT(1) NOT NULL DEFAULT 1,
  allow_whatsapp   TINYINT(1) NOT NULL DEFAULT 1,
  booking_updates  TINYINT(1) NOT NULL DEFAULT 1,
  invoice_reminders TINYINT(1) NOT NULL DEFAULT 1,
  marketing        TINYINT(1) NOT NULL DEFAULT 0,
  updated_at       DATETIME(6) NULL,
  created_at       DATETIME(6) NOT NULL,
  UNIQUE KEY uq_cnp (tenant_id, customer_id),
  CONSTRAINT fk_cnp_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_cnp_customer FOREIGN KEY (tenant_id, customer_id) REFERENCES customers (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

---

## 14. الجزء الرابع عشر — Audit والملفات والتقارير

**الهدف:** من فعل ماذا ومتى، وأين الملف، وكيف يُصدَّر التقرير بدون تعطيل النظام.
**علاقته بالمشروع:** يغطي كل الأجزاء السابقة؛ ولا يوجد جدول واحد فيها بلا مسار تدقيق.

#### `document_categories`

```bash
php artisan make:model DocumentCategory -mfs
```

```sql
CREATE TABLE document_categories (
  id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id        BIGINT UNSIGNED NOT NULL,
  code             VARCHAR(50) NOT NULL,
  name             VARCHAR(150) NOT NULL,
  applies_to       VARCHAR(30) NOT NULL,  -- customer | asset | work_order | employee | supplier
  is_required      TINYINT(1) NOT NULL DEFAULT 0,
  expires_after_days SMALLINT UNSIGNED NULL,
  is_active        TINYINT(1) NOT NULL DEFAULT 1,
  created_at       DATETIME(6) NOT NULL,
  updated_at       DATETIME(6) NULL,
  deleted_at       DATETIME(6) NULL,
  code_active      VARCHAR(50) GENERATED ALWAYS AS (IF(deleted_at IS NULL, code, NULL)) STORED,
  UNIQUE KEY uq_dcat_tenant_id (tenant_id, id),
  UNIQUE KEY uq_dcat (tenant_id, code_active, applies_to),
  CONSTRAINT fk_dcat_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `attachments`

> طبقة الـ tenant فوق `media` (Spatie). `media` نفسه يبقى كما هو + نضيف له `tenant_id` و`branch_id` في migration مخصّصة على الجدول (عبر `Media::saving`).

```bash
php artisan make:model Attachment -mfs
```

```sql
CREATE TABLE attachments (
  id                    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id             BIGINT UNSIGNED NOT NULL,
  public_id             CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  branch_id             BIGINT UNSIGNED NULL,
  media_id              BIGINT UNSIGNED NULL,
  attachable_type       VARCHAR(100) NOT NULL,   -- customer | asset | work_order | visit | employee | supplier | invoice
  attachable_public_id  CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  document_category_id  BIGINT UNSIGNED NULL,
  original_name         VARCHAR(255) NOT NULL,
  mime_type             VARCHAR(100) NULL,
  size_bytes            BIGINT UNSIGNED NULL,
  visibility            VARCHAR(20) NOT NULL DEFAULT 'PRIVATE',  -- PRIVATE | TENANT | CUSTOMER
  uploaded_by_user_id   BIGINT UNSIGNED NULL,
  uploaded_by_membership_id BIGINT UNSIGNED NULL,
  expires_at            DATE NULL,
  notes                 VARCHAR(255) NULL,
  created_at            DATETIME(6) NOT NULL,
  updated_at            DATETIME(6) NULL,
  deleted_at            DATETIME(6) NULL,
  UNIQUE KEY uq_att_tenant_id (tenant_id, id),
  UNIQUE KEY uq_att_public_id (tenant_id, public_id),
  KEY idx_att_subject (tenant_id, attachable_type, attachable_public_id),
  KEY idx_att_media (media_id),
  KEY idx_att_category (tenant_id, document_category_id),
  KEY idx_att_expiry (tenant_id, expires_at),
  CONSTRAINT fk_att_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_att_branch FOREIGN KEY (tenant_id, branch_id) REFERENCES branches (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_att_media FOREIGN KEY (media_id) REFERENCES media (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_att_category FOREIGN KEY (tenant_id, document_category_id)
      REFERENCES document_categories (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_att_uploaded_by FOREIGN KEY (tenant_id, uploaded_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

> **لماذا جدول `attachments`؟** لدعم `attachable_type` + `branch_id` + `document_category` + `expires_at` + `visibility` — وهي بيانات أعمال لا تخص مكتبة الوسائط. الملف الفيزيائي يبقى في `media` (Spatie) والعلاقة `media_id`.
> **الأمان:** كل تنزيل يمر بـ policy يتحقق من `tenant_id` + `branch scope` + `visibility` قبل توليد رابط موقّع مؤقت.

> **التعديل المطلوب في FKs المؤجلة:** بعد إنشاء هذا الجدول نفّذ:
> ```sql
> ALTER TABLE visits /* لا شيء — المرفقات عبر visit_checklist_results */;
> ALTER TABLE visit_checklist_results ADD CONSTRAINT fk_vcr_attachment
>   FOREIGN KEY (tenant_id, attachment_id) REFERENCES attachments (tenant_id, id);
> ALTER TABLE signatures ADD CONSTRAINT fk_sig_attachment
>   FOREIGN KEY (tenant_id, attachment_id) REFERENCES attachments (tenant_id, id);
> ALTER TABLE service_reports ADD CONSTRAINT fk_sr_pdf
>   FOREIGN KEY (tenant_id, pdf_attachment_id) REFERENCES attachments (tenant_id, id);
> ALTER TABLE expenses ADD CONSTRAINT fk_exp_receipt
>   FOREIGN KEY (tenant_id, receipt_attachment_id) REFERENCES attachments (tenant_id, id);
> ```

#### `audit_logs`

> لا تُعدَّل ولا تُحذف. `tenant_id` nullable لأن عمليات المنصة ليس لها شركة.

```bash
php artisan make:model AuditLog -mfs
```

```sql
CREATE TABLE audit_logs (
  id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id           BIGINT UNSIGNED NULL,
  actor_user_id       BIGINT UNSIGNED NULL,
  actor_membership_id BIGINT UNSIGNED NULL,
  action              VARCHAR(100) NOT NULL,   -- role.updated | attendance.adjusted | device.revoked
  module              VARCHAR(80) NULL,
  subject_type        VARCHAR(100) NULL,
  subject_id          BIGINT UNSIGNED NULL,
  subject_public_id   CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NULL,
  old_values          JSON NULL,
  new_values          JSON NULL,
  ip_address          VARCHAR(45) NULL,
  user_agent          VARCHAR(255) NULL,
  device_id           BIGINT UNSIGNED NULL,
  occurred_at         DATETIME(6) NOT NULL,
  created_at          DATETIME(6) NOT NULL,
  KEY idx_al_tenant_time (tenant_id, occurred_at),
  KEY idx_al_subject (tenant_id, subject_type, subject_public_id),
  KEY idx_al_actor (tenant_id, actor_user_id, occurred_at),
  KEY idx_al_action (tenant_id, action, occurred_at),
  CONSTRAINT fk_al_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_al_device FOREIGN KEY (tenant_id, device_id) REFERENCES devices (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_al_subject CHECK (subject_type IS NULL OR subject_public_id IS NOT NULL)
);
```

> `actor_user_id` و`actor_membership_id` بلا FK: السجل يجب أن يبقى مقروءًا حتى لو حُذف/عُطّل المستخدم (وهذا مطلب Audit صريح). يُخزَّن الاسم المختصر في `old_values`/`new_values` عند الحاجة.
> **الاحتفاظ:** لا partitioning في V1. سياسة: 24 شهرًا online ثم أرشيف `audit_logs_archive` بنفس الـ DDL (بلا FKs) — بنفس قرار الجزء 0.

#### `export_jobs`

```bash
php artisan make:model ExportJob -mfs
```

```sql
CREATE TABLE export_jobs (
  id                       BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id                BIGINT UNSIGNED NOT NULL,
  public_id                CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  requested_by_membership_id BIGINT UNSIGNED NOT NULL,
  report_key               VARCHAR(100) NOT NULL,
  format                   VARCHAR(10) NOT NULL,  -- XLSX | CSV | PDF
  filters                  JSON NULL,
  status                   VARCHAR(20) NOT NULL DEFAULT 'QUEUED',
                           -- QUEUED | PROCESSING | COMPLETED | FAILED | EXPIRED
  rows_count               INT UNSIGNED NULL,
  file_attachment_id       BIGINT UNSIGNED NULL,
  error_message            TEXT NULL,
  started_at               DATETIME(6) NULL,
  completed_at             DATETIME(6) NULL,
  expires_at               DATETIME(6) NULL,
  created_at               DATETIME(6) NOT NULL,
  updated_at               DATETIME(6) NULL,
  UNIQUE KEY uq_ej_tenant_id (tenant_id, id),
  UNIQUE KEY uq_ej_public_id (tenant_id, public_id),
  KEY idx_ej_status (tenant_id, status, created_at),
  KEY idx_ej_requester (tenant_id, requested_by_membership_id),
  CONSTRAINT fk_ej_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ej_requester FOREIGN KEY (tenant_id, requested_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_ej_file FOREIGN KEY (tenant_id, file_attachment_id)
      REFERENCES attachments (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `saved_reports`

```bash
php artisan make:model SavedReport -mfs
```

```sql
CREATE TABLE saved_reports (
  id                        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id                 BIGINT UNSIGNED NOT NULL,
  public_id                 CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  name                      VARCHAR(150) NOT NULL,
  report_key                VARCHAR(100) NOT NULL,
  filters                   JSON NULL,
  is_shared                 TINYINT(1) NOT NULL DEFAULT 0,
  created_by_membership_id  BIGINT UNSIGNED NULL,
  created_at                DATETIME(6) NOT NULL,
  updated_at                DATETIME(6) NULL,
  UNIQUE KEY uq_srep_tenant_id (tenant_id, id),
  UNIQUE KEY uq_srep_public_id (tenant_id, public_id),
  KEY idx_srep_owner (tenant_id, created_by_membership_id),
  CONSTRAINT fk_srep_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_srep_owner FOREIGN KEY (tenant_id, created_by_membership_id)
      REFERENCES tenant_memberships (tenant_id, id)
      ON DELETE RESTRICT ON UPDATE RESTRICT
);
```

#### `tenant_usage_metrics`

```bash
php artisan make:model TenantUsageMetric -mfs
```

```sql
CREATE TABLE tenant_usage_metrics (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tenant_id    BIGINT UNSIGNED NOT NULL,
  metric_code  VARCHAR(60) NOT NULL,   -- active_users | branches | storage_mb | sms_count | eta_submissions
  period_start DATE NOT NULL,
  period_end   DATE NOT NULL,
  value        DECIMAL(20,4) NOT NULL DEFAULT 0,
  created_at   DATETIME(6) NOT NULL,
  updated_at   DATETIME(6) NULL,
  UNIQUE KEY uq_tum (tenant_id, metric_code, period_start),
  KEY idx_tum_period (tenant_id, period_start),
  CONSTRAINT fk_tum_tenant FOREIGN KEY (tenant_id) REFERENCES tenants (id)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_tum_period CHECK (period_end >= period_start)
);
```

> **غير مُنمذج في V1 (مقصود):** `reports` و`report_filters` كجداول مستقلة — التقارير معرّفة في الكود بـ `report_key`، والمرشّحات تُحفظ في `saved_reports.filters`. `dashboard_widgets` و`system_logs` كذلك: الأولوية للـ audit log ولـ Laravel logs.

---

## 15. ملحق — ترتيب تنفيذ الـ migrations

الترتيب أدناه هو الترتيب الفعلي (كل جدول بعد ما يشير إليه). الأجزاء في الملف مرتبة بالمجال، وهذا هو الترتيب التقني:

| # | الدفعة | الجداول |
|---|---|---|
| 1 | مرجعي | countries, currencies, timezones |
| 2 | منصة | plans, plan_prices, features, plan_features, addons, addon_prices |
| 3 | شركات | tenants, tenant_settings, tenant_subscriptions, tenant_subscription_addons |
| 4 | هوية | users (تعديل), tenant_memberships |
| 5 | تنظيم | branches, membership_branches, document_sequences |
| 6 | صلاحيات | permissions, roles, role_permissions, membership_role_assignments, platform_roles, platform_permissions, platform_role_permissions, platform_user_roles |
| 7 | موظفون | employees, employee_branch_assignments, technician_profiles |
| 8 | مهارات | global_skills, skills, specialties, employee_skills, employee_specialties, employee_certifications |
| 9 | ورديات | shift_templates, work_schedule_templates, work_schedule_template_days, employee_work_schedules, shift_assignments |
| 10 | مزامنة | devices, sync_batches, sync_operations, sync_conflicts, sync_server_events, device_sync_cursors |
| 11 | حضور | attendance_policies, attendance_policy_assignments, attendance_records, attendance_events, attendance_exceptions, attendance_adjustments, holidays, employee_leaves |
| 12 | CRM | customer_types, customers, customer_contacts, customer_sites, customer_addresses, customer_notes, customer_interactions, customer_agreements, customer_users |
| 13 | خدمات | tax_rates, service_categories, services, service_areas, service_area_branches, service_prices, service_packages, service_package_items, service_availability_rules, checklist_templates, checklist_template_items |
| 14 | حجوزات | booking_slots, bookings, booking_status_history, booking_approvals, booking_assignments |
| 15 | أوامر عمل | work_orders, work_order_items, work_order_status_history, work_order_assignments, visits, visit_checklist_results, work_logs, diagnoses, repair_actions, signatures, customer_approvals, service_reports, work_order_completions |
| 16 | أصول | asset_categories, manufacturers, asset_models, assets, asset_warranties, asset_inspections, asset_maintenance_plans, asset_lifecycle_events |
| 17 | مخزون | warehouses, warehouse_locations, product_categories, units_of_measure, products, product_variants, stock_balances, stock_movements, stock_transfers, stock_transfer_items, stock_reservations, stock_adjustments, stock_adjustment_items, stock_counts, stock_count_items, work_order_materials |
| 18 | مشتريات | suppliers, supplier_contacts, purchase_requests, purchase_request_items, purchase_orders, purchase_order_items, goods_receipts, goods_receipt_items, supplier_invoices, supplier_invoice_items, supplier_payments, supplier_payment_allocations, supplier_returns, supplier_return_items |
| 19 | فوترة | customer_invoices, customer_invoice_lines, customer_payments, payment_allocations, expense_categories, expenses, exchange_rates, eta_submissions |
| 20 | محاسبة | accounts, cost_centers, fiscal_years, accounting_periods, journal_entries, journal_entry_lines |
| 21 | تكاملات | notification_templates, notification_deliveries, webhooks, webhook_deliveries, api_clients, integration_logs, customer_notification_preferences |
| 22 | ملفات/تدقيق | document_categories, attachments, audit_logs, export_jobs, saved_reports, tenant_usage_metrics |
| 23 | FKs مؤجلة | `work_orders.asset_id`, `bookings.asset_id`, `diagnoses.asset_id`, `work_order_items.product_id`, `services.default_checklist_template_id`, وكل `attachment_id` (انظر 14) |

### ملاحظات تنفيذية على الترتيب

1. `global_skills` يُنشأ قبل `skills` (وهو كذلك في ترتيب الملف: القسم 1.1 قبل 2.2).
2. `attendance_events` يشير إلى `devices` و`sync_operations` → الدفعة 10 قبل 11.
3. `devices` يشير إلى `users` → الدفعة 4 قبل 10.
4. `tax_rates` قبل `services`/`products` → الدفعة 13.
5. `checklist_templates` قبل `services` (أو أضف الـ FK لاحقًا كما هو مذكور).
6. `attachments` قبل `export_jobs` → الدفعة 22.
7. أي `ALTER TABLE ... ADD CONSTRAINT` للـ FKs المؤجلة يعمل فقط بعد أن تصبح القاعدة **فارغة من الصفوف المخالفة** — وهي كذلك في التشغيل الأول.

---

## 16. إحصاءات ومراجع

| البند | العدد |
|---|---|
| الأجزاء | 14 جزءًا + ملحقان |
| الجداول | **157** |
| جداول tenant-owned (تحتوي `tenant_id`) | **141** |
| جداول عالمية/منصة (بلا `tenant_id`) | **16** |
| أوامر `artisan make:model` | **157** |
| جداول بلا `deleted_at` (تشغيلية/مالية/سجلات) | حسب سياسة 0.6 |

**المراجع الداخلية:**
- `FIELDOPS-FEATURES.md` — الميزات التي يخدمها كل جدول.
- قواعد 0.x في بداية هذا الملف — إلزامية لأي جدول جديد.

---

## ⏭️ نهاية المخطط

اكتمل مخطط V1. أي جدول جديد يجب أن يمرّ على قائمة 0.x أولًا، ويُضاف في الجزء المناسب بترتيب dependency صحيح.
