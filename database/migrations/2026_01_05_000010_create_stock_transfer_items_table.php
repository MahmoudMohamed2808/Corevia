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
        Schema::create('stock_transfer_items', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('stock_transfer_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variant_id')->nullable();
            $this->quantity($table, 'quantity_requested');
            $this->quantity($table, 'quantity_shipped')->default(0);
            $this->quantity($table, 'quantity_received')->default(0);
            $this->money($table, 'unit_cost')->default(0);
            $this->timestamps6($table);

            $table->unique(['tenant_id', 'stock_transfer_id', 'product_id', 'variant_id'], 'uq_sti');
            $table->index(['tenant_id', 'product_id'], 'idx_sti_product');

            $this->tenantFk($table, 'stock_transfer_id', 'stock_transfers', 'fk_sti_transfer');
            $this->tenantFk($table, 'product_id', 'products', 'fk_sti_product');
            $this->tenantFk($table, 'variant_id', 'product_variants', 'fk_sti_variant');
        });

        $this->addCheck(
            'stock_transfer_items',
            'chk_sti_qty',
            'quantity_requested > 0 and quantity_shipped >= 0 and quantity_received >= 0',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_transfer_items');
    }
};
