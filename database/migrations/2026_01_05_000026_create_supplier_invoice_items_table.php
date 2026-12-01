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
        Schema::create('supplier_invoice_items', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('supplier_invoice_id');
            $table->unsignedBigInteger('purchase_order_item_id')->nullable();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->string('description', 255);
            $this->quantity($table, 'quantity')->default(1);
            $this->money($table, 'unit_cost')->default(0);
            $this->percent($table, 'tax_percent')->default(0);
            $this->money($table, 'tax_amount')->default(0);
            $this->money($table, 'line_total')->default(0);
            $table->dateTime('created_at', 6);

            $table->index(['tenant_id', 'supplier_invoice_id'], 'idx_sii_invoice');
            $table->index(['tenant_id', 'product_id'], 'idx_sii_product');

            $this->tenantFk($table, 'supplier_invoice_id', 'supplier_invoices', 'fk_sii_invoice');
            $this->tenantFk($table, 'purchase_order_item_id', 'purchase_order_items', 'fk_sii_po_item');
            $this->tenantFk($table, 'product_id', 'products', 'fk_sii_product');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_invoice_items');
    }
};
