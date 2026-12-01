<?php

use App\Support\Migrations\UsesFieldOpsSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    use UsesFieldOpsSchema;

    public function up(): void
    {
        Schema::create('services', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->unsignedBigInteger('service_category_id')->nullable();
            $table->string('code', 50);
            $table->string('name', 200);
            $table->text('description')->nullable();
            $this->state($table, 'service_type');
            $this->money($table, 'base_price')->default(0);
            $table->unsignedBigInteger('tax_rate_id')->nullable();
            $table->unsignedSmallInteger('duration_minutes')->default(60);
            $table->unsignedBigInteger('required_skill_id')->nullable();
            $table->unsignedBigInteger('required_specialty_id')->nullable();
            $table->unsignedBigInteger('default_checklist_template_id')->nullable();
            $table->boolean('requires_asset')->default(false);
            $table->boolean('requires_approval')->nullable();
            $table->boolean('is_bookable')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();
            $this->softDeletes6($table);
            $this->activeCode($table, 'code', 50);

            $table->unique(['tenant_id', 'public_id'], 'uq_services_public_id');
            $table->unique(['tenant_id', 'code_active'], 'uq_services_code');
            $table->index(['tenant_id', 'service_category_id', 'is_active'], 'idx_services_category');
            $table->index(['tenant_id', 'required_skill_id'], 'idx_services_skill');
            $table->index(['tenant_id', 'required_specialty_id'], 'idx_services_specialty');
            $table->index(['tenant_id', 'tax_rate_id'], 'idx_services_tax');
            $table->index(['tenant_id', 'is_bookable', 'is_active'], 'idx_services_bookable');

            $this->tenantFk($table, 'service_category_id', 'service_categories', 'fk_services_category');
            $this->tenantFk($table, 'tax_rate_id', 'tax_rates', 'fk_services_tax');

            // required_skill_id -> skills, required_specialty_id -> specialties and
            // default_checklist_template_id -> checklist_templates have no FK here:
            // those tables are created in later batches (see report).
        });

        $this->addCheck('services', 'chk_services_price', 'base_price >= 0');
        $this->addCheck('services', 'chk_services_duration', 'duration_minutes > 0');
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
