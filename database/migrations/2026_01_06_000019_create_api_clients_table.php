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
        Schema::create('api_clients', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->string('name', 150);
            $table->char('client_key', 36)->charset('ascii')->collation('ascii_bin');
            $table->json('abilities')->nullable();
            $table->json('allowed_ips')->nullable();
            $table->unsignedSmallInteger('rate_limit_per_minute')->default(60);
            $table->boolean('is_active')->default(true);
            $table->dateTime('last_used_at', 6)->nullable();
            $table->dateTime('expires_at', 6)->nullable();
            $table->unsignedBigInteger('created_by_membership_id')->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'public_id'], 'uq_apic_public_id');
            $table->unique('client_key', 'uq_apic_key');

            $this->tenantFk($table, 'created_by_membership_id', 'tenant_memberships', 'fk_apic_created_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_clients');
    }
};
