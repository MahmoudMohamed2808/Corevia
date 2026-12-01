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
        Schema::create('work_schedule_template_days', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('work_schedule_template_id');
            $table->unsignedTinyInteger('day_of_week');
            $table->unsignedBigInteger('shift_template_id');
            $table->unsignedTinyInteger('sequence_number')->default(1);
            $table->boolean('is_working_day')->default(true);
            $table->dateTime('created_at', 6);

            $table->unique(
                ['tenant_id', 'work_schedule_template_id', 'day_of_week', 'sequence_number'],
                'uq_wstd',
            );
            $table->index(['tenant_id', 'shift_template_id'], 'idx_wstd_shift');

            $this->tenantFk($table, 'work_schedule_template_id', 'work_schedule_templates', 'fk_wstd_template');
            $this->tenantFk($table, 'shift_template_id', 'shift_templates', 'fk_wstd_shift');
        });

        $this->addCheck(
            'work_schedule_template_days',
            'chk_wstd_dow',
            'day_of_week between 1 and 7',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('work_schedule_template_days');
    }
};
