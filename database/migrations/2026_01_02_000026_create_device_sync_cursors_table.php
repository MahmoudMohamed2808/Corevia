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
        Schema::create('device_sync_cursors', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('device_id');
            $table->string('resource_type', 100);
            $table->unsignedBigInteger('last_server_sequence')->default(0);
            $table->dateTime('last_synced_at', 6)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'device_id', 'resource_type'], 'uq_dsc');

            $this->tenantFk($table, 'device_id', 'devices', 'fk_dsc_device');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_sync_cursors');
    }
};
