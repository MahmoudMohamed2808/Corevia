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
        Schema::create('sync_batches', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->unsignedBigInteger('device_id');
            $table->unsignedBigInteger('user_id');
            $table->char('batch_uuid', 36)->charset('ascii')->collation('ascii_bin');
            $table->unsignedInteger('operation_count')->default(0);
            $this->state($table, 'status');
            $table->dateTime('received_at', 6)->nullable();
            $table->dateTime('processed_at', 6)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'public_id'], 'uq_sb_public_id');
            $table->unique(['tenant_id', 'batch_uuid'], 'uq_sb_batch_uuid');
            $table->index(['tenant_id', 'device_id', 'created_at'], 'idx_sb_device');
            $table->index(['tenant_id', 'status'], 'idx_sb_status');

            $this->tenantFk($table, 'device_id', 'devices', 'fk_sb_device');
            $this->globalFk($table, 'user_id', 'users', 'fk_sb_user');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_batches');
    }
};
