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
        Schema::create('asset_lifecycle_events', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('asset_id');
            $this->state($table, 'event_type');
            $table->dateTime('occurred_at', 6);
            $table->unsignedBigInteger('from_customer_id')->nullable();
            $table->unsignedBigInteger('to_customer_id')->nullable();
            $table->unsignedBigInteger('from_site_id')->nullable();
            $table->unsignedBigInteger('to_site_id')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by_membership_id')->nullable();
            $table->dateTime('created_at', 6);

            $table->index(['tenant_id', 'asset_id', 'occurred_at'], 'idx_ale_asset');
            $table->index(['tenant_id', 'event_type'], 'idx_ale_type');

            $this->tenantFk($table, 'asset_id', 'assets', 'fk_ale_asset');
            $this->tenantFk($table, 'from_customer_id', 'customers', 'fk_ale_from_customer');
            $this->tenantFk($table, 'to_customer_id', 'customers', 'fk_ale_to_customer');
            $this->tenantFk($table, 'from_site_id', 'customer_sites', 'fk_ale_from_site');
            $this->tenantFk($table, 'to_site_id', 'customer_sites', 'fk_ale_to_site');
            $this->tenantFk($table, 'created_by_membership_id', 'tenant_memberships', 'fk_ale_created_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_lifecycle_events');
    }
};
