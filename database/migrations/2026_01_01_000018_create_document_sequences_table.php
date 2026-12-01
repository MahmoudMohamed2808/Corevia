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
        Schema::create('document_sequences', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->string('document_type', 60);
            $table->unsignedSmallInteger('fiscal_year');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('branch_scope_id')->storedAs('ifnull(branch_id, 0)');
            $table->string('prefix', 20)->default('');
            $table->unsignedBigInteger('next_number')->default(1);
            $table->unsignedTinyInteger('padding')->default(6);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(
                ['tenant_id', 'document_type', 'fiscal_year', 'branch_scope_id'],
                'uq_ds_scope',
            );
            $table->index(['tenant_id', 'branch_id'], 'idx_ds_branch');

            $this->tenantFk($table, 'branch_id', 'branches', 'fk_ds_branch');
        });

        $this->addCheck('document_sequences', 'chk_ds_next', 'next_number > 0');
        $this->addCheck('document_sequences', 'chk_ds_padding', 'padding between 1 and 12');
    }

    public function down(): void
    {
        Schema::dropIfExists('document_sequences');
    }
};
