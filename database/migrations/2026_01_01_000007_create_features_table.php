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
        Schema::create('features', function (Blueprint $table): void {
            $table->id();
            $this->asciiColumn($table, 'code', 100);
            $table->string('module', 80);
            $table->string('name', 150);
            $table->string('description', 255)->nullable();
            $table->string('value_type', 20);
            $table->string('unit', 30)->nullable();
            $table->boolean('is_active')->default(true);
            $this->timestamps6($table);

            $table->unique('code', 'uq_features_code');
            $table->index(['module', 'is_active'], 'idx_features_module');
        });

        $this->addCheck(
            'features',
            'chk_features_value_type',
            "value_type in ('BOOLEAN','LIMIT','METERED')",
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('features');
    }
};
