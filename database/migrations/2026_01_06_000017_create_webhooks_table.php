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
        Schema::create('webhooks', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->string('name', 150);
            $table->string('url', 500);
            $table->json('events');
            $table->string('secret', 255);
            $table->boolean('is_active')->default(true);
            $table->dateTime('last_triggered_at', 6)->nullable();
            $table->unsignedSmallInteger('failure_count')->default(0);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'public_id'], 'uq_wh_public_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhooks');
    }
};
