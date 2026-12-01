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
        Schema::create('platform_permissions', function (Blueprint $table): void {
            $table->id();
            $this->asciiColumn($table, 'code', 150);
            $table->string('module', 80);
            $table->string('name', 150);
            $table->string('description', 255)->nullable();
            $this->timestamps6($table);

            $table->unique('code', 'uq_platform_permissions_code');
            $table->index('module', 'idx_platform_permissions_module');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_permissions');
    }
};
