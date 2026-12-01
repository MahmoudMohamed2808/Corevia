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
        Schema::create('plan_features', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('plan_id');
            $table->unsignedBigInteger('feature_id');
            $table->boolean('is_enabled')->default(true);
            $table->decimal('limit_value', 20, 4)->nullable();
            $this->timestamps6($table);

            $table->unique(['plan_id', 'feature_id'], 'uq_plan_features');
            $table->index('feature_id', 'idx_plan_features_feature');

            $this->globalFk($table, 'plan_id', 'plans', 'fk_plan_features_plan');
            $this->globalFk($table, 'feature_id', 'features', 'fk_plan_features_feature');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_features');
    }
};
