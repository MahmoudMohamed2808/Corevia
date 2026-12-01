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
        Schema::create('holidays', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('name', 150);
            $table->date('holiday_date');
            $table->boolean('is_paid')->default(true);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'branch_id', 'holiday_date'], 'uq_holidays');
            $table->index(['tenant_id', 'holiday_date'], 'idx_holidays_date');

            $this->tenantFk($table, 'branch_id', 'branches', 'fk_holidays_branch');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('holidays');
    }
};
