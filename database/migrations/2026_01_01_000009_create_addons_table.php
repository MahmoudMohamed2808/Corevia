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
        Schema::create('addons', function (Blueprint $table): void {
            $table->id();
            $this->asciiColumn($table, 'code', 50);
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('feature_id');
            $table->boolean('is_active')->default(true);
            $this->timestamps6($table);
            $this->softDeletes6($table);
            $this->activeCode($table, 'code', 50);

            $table->unique('code_active', 'uq_addons_code');
            $table->index('feature_id', 'idx_addons_feature');

            $this->globalFk($table, 'feature_id', 'features', 'fk_addons_feature');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('addons');
    }
};
