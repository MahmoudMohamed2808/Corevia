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
        Schema::create('units_of_measure', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->string('code', 20);
            $table->string('name', 80);
            $table->boolean('allows_decimals')->default(false);
            $table->boolean('is_active')->default(true);
            $this->timestamps6($table);
            $this->softDeletes6($table);
            $this->activeCode($table, 'code', 20);

            $table->unique(['tenant_id', 'code_active'], 'uq_uom_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('units_of_measure');
    }
};
