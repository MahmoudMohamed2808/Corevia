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
        Schema::create('fiscal_years', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->string('name', 100);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 20)->default('OPEN');
            $table->dateTime('closed_at', 6)->nullable();
            $table->unsignedBigInteger('closed_by_membership_id')->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'public_id'], 'uq_fy_public_id');
            $table->unique(['tenant_id', 'starts_on'], 'uq_fy_start');

            $this->tenantFk($table, 'closed_by_membership_id', 'tenant_memberships', 'fk_fy_closed_by');
        });

        $this->addCheck('fiscal_years', 'chk_fy_dates', 'ends_on > starts_on');
    }

    public function down(): void
    {
        Schema::dropIfExists('fiscal_years');
    }
};
