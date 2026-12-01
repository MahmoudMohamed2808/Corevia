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
        Schema::create('timezones', function (Blueprint $table): void {
            $table->id();
            $this->asciiColumn($table, 'name', 100);
            $table->string('label', 150);
            $table->boolean('is_active')->default(true);

            $table->unique('name', 'uq_timezones_name');
            $table->index('is_active', 'idx_timezones_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timezones');
    }
};
