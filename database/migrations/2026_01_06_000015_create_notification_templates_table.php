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
        Schema::create('notification_templates', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->string('code', 60);
            $table->string('channel', 20);
            $table->string('locale', 10)->default('ar');
            $table->string('subject', 255)->nullable();
            $table->text('body');
            $table->json('variables')->nullable();
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();
            $this->softDeletes6($table);
            $this->activeCode($table, 'code', 60);

            $table->unique(['tenant_id', 'code_active', 'channel', 'locale'], 'uq_nt');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_templates');
    }
};
