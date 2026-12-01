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
        Schema::create('plans', function (Blueprint $table): void {
            $table->id();
            $this->asciiColumn($table, 'code', 50);
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('trial_days')->default(0);
            $table->boolean('is_public')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $this->timestamps6($table);
            $this->softDeletes6($table);
            $this->activeCode($table, 'code', 50);

            $table->unique('code_active', 'uq_plans_code');
            $table->index(['is_active', 'sort_order'], 'idx_plans_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
