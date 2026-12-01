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
        Schema::create('currencies', function (Blueprint $table): void {
            $table->id();
            $table->char('code', 3)->charset('ascii')->collation('ascii_bin');
            $table->string('name', 100);
            $table->string('symbol', 10)->nullable();
            $table->unsignedTinyInteger('decimal_places')->default(2);
            $table->boolean('is_active')->default(true);
            $this->timestamps6($table);

            $table->unique('code', 'uq_currencies_code');
            $table->index('is_active', 'idx_currencies_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('currencies');
    }
};
