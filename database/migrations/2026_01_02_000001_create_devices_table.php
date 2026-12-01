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
        Schema::create('devices', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->unsignedBigInteger('user_id');
            $table->char('device_uuid', 36)->charset('ascii')->collation('ascii_bin');
            $table->string('device_name', 150)->nullable();
            $table->string('platform', 30)->nullable();
            $table->string('app_version', 50)->nullable();
            $table->string('os_version', 100)->nullable();
            $table->string('last_ip', 45)->nullable();
            $table->dateTime('last_seen_at', 6)->nullable();
            $table->dateTime('last_sync_at', 6)->nullable();
            $this->state($table, 'status')->default('ACTIVE');
            $table->dateTime('revoked_at', 6)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'public_id'], 'uq_devices_public_id');
            $table->unique(['tenant_id', 'device_uuid'], 'uq_devices_uuid');
            $table->index(['tenant_id', 'user_id'], 'idx_devices_user');
            $table->index(['tenant_id', 'status'], 'idx_devices_status');
            $table->index(['tenant_id', 'last_seen_at'], 'idx_devices_last_seen');

            $this->globalFk($table, 'user_id', 'users', 'fk_devices_user');
        });

        Schema::table('audit_logs', fn (Blueprint $t) => $t->foreign(['tenant_id', 'device_id'], 'fk_al_device')
            ->references(['tenant_id', 'id'])->on('devices')
            ->restrictOnDelete()->restrictOnUpdate());
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->dropForeign('fk_al_device');
        });

        Schema::dropIfExists('devices');
    }
};
