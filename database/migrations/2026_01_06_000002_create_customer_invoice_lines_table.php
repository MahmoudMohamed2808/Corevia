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
        Schema::create('customer_invoice_lines', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('customer_invoice_id');
            $table->string('line_type', 20);
            $table->unsignedBigInteger('service_id')->nullable();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->unsignedBigInteger('work_order_item_id')->nullable();
            $table->string('description', 255);
            $this->quantity($table, 'quantity')->default(1);
            $this->money($table, 'unit_price')->default(0);
            $this->money($table, 'discount_amount')->default(0);
            $table->unsignedBigInteger('tax_rate_id')->nullable();
            $this->percent($table, 'tax_percent')->default(0);
            $this->money($table, 'tax_amount')->default(0);
            $this->money($table, 'line_total')->default(0);
            $table->string('tax_code', 20)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->dateTime('created_at', 6);

            $table->index(['tenant_id', 'customer_invoice_id', 'sort_order'], 'idx_cil_invoice');
            $table->index(['tenant_id', 'service_id'], 'idx_cil_service');
            $table->index(['tenant_id', 'product_id'], 'idx_cil_product');
            $table->index(['tenant_id', 'work_order_item_id'], 'idx_cil_wo_item');

            $this->tenantFk($table, 'customer_invoice_id', 'customer_invoices', 'fk_cil_invoice');
            $this->tenantFk($table, 'service_id', 'services', 'fk_cil_service');
            $this->tenantFk($table, 'product_id', 'products', 'fk_cil_product');
            $this->tenantFk($table, 'work_order_item_id', 'work_order_items', 'fk_cil_wo_item');
            $this->tenantFk($table, 'tax_rate_id', 'tax_rates', 'fk_cil_tax');
        });

        $this->addCheck('customer_invoice_lines', 'chk_cil_qty', 'quantity <> 0');
        $this->addCheck(
            'customer_invoice_lines',
            'chk_cil_amounts',
            'unit_price >= 0 and discount_amount >= 0 and tax_amount >= 0',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_invoice_lines');
    }
};
