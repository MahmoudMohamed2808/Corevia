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
        Schema::create('platform_roles', function (Blueprint $table): void {
            $table->id();
            $this->asciiColumn($table, 'code', 100);
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $this->timestamps6($table);

            $table->unique('code', 'uq_platform_roles_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_roles');
    }
};
