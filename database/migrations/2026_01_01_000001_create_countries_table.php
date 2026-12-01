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
        Schema::create('countries', function (Blueprint $table): void {
            $table->id();
            $table->char('iso2', 2)->charset('ascii')->collation('ascii_bin');
            $table->char('iso3', 3)->charset('ascii')->collation('ascii_bin');
            $table->string('name', 150);
            $table->string('phone_code', 10)->nullable();
            $table->boolean('is_active')->default(true);
            $this->timestamps6($table);

            $table->unique('iso2', 'uq_countries_iso2');
            $table->unique('iso3', 'uq_countries_iso3');
            $table->index('is_active', 'idx_countries_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('countries');
    }
};
