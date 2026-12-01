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
        Schema::create('checklist_templates', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->unsignedBigInteger('service_id')->nullable();
            $table->string('code', 50);
            $table->string('name', 200);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();
            $this->softDeletes6($table);
            $this->activeCode($table, 'code', 50);

            $table->unique(['tenant_id', 'public_id'], 'uq_ctl_public_id');
            $table->unique(['tenant_id', 'code_active'], 'uq_ctl_code');
            $table->index(['tenant_id', 'service_id'], 'idx_ctl_service');

            $this->tenantFk($table, 'service_id', 'services', 'fk_ctl_service');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checklist_templates');
    }
};
