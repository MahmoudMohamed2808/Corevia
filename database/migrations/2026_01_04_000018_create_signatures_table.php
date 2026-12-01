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
        Schema::create('signatures', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->string('signable_type', 100);
            $this->ulidColumn($table, 'signable_public_id');
            $table->string('signer_name', 150);
            $table->string('signer_role', 50)->nullable();
            $table->dateTime('signed_at', 6);
            $table->unsignedBigInteger('attachment_id')->nullable();
            $table->char('content_hash', 64)->charset('ascii')->collation('ascii_bin')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->dateTime('created_at', 6);

            $table->unique(['tenant_id', 'public_id'], 'uq_sig_public_id');
            $table->index(['tenant_id', 'signable_type', 'signable_public_id'], 'idx_sig_signable');
            // attachment_id FK is deferred to Part 14 (fk_sig_attachment).
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('signatures');
    }
};
