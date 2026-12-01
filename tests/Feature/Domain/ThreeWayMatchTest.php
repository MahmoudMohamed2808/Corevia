<?php

use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\SupplierInvoice;
use App\Models\SupplierInvoiceItem;
use App\Models\Tenant;
use App\Services\Purchasing\ThreeWayMatchService;

it('detects a variance when the invoice bills more than was received', function (): void {
    $this->activateTenant(Tenant::factory()->create());

    $product = Product::factory()->create();
    $order = PurchaseOrder::factory()->create();

    $orderItem = PurchaseOrderItem::factory()->create([
        'purchase_order_id' => $order->id,
        'product_id' => $product->id,
        'quantity_ordered' => 10,
        'quantity_received' => 8,
        'unit_cost' => 100,
        'tax_percent' => 0,
        'tax_amount' => 0,
        'line_total' => 1000,
    ]);

    $receipt = GoodsReceipt::factory()->posted()->create([
        'purchase_order_id' => $order->id,
    ]);

    GoodsReceiptItem::factory()->create([
        'goods_receipt_id' => $receipt->id,
        'purchase_order_item_id' => $orderItem->id,
        'product_id' => $product->id,
        'quantity_received' => 8,
        'unit_cost' => 100,
    ]);

    $invoice = SupplierInvoice::factory()->create([
        'supplier_id' => $order->supplier_id,
        'purchase_order_id' => $order->id,
        'total' => 1000,
        'balance' => 1000,
    ]);

    SupplierInvoiceItem::factory()->create([
        'supplier_invoice_id' => $invoice->id,
        'purchase_order_item_id' => $orderItem->id,
        'product_id' => $product->id,
        'quantity' => 10,
        'unit_cost' => 100,
        'tax_percent' => 0,
        'tax_amount' => 0,
        'line_total' => 1000,
    ]);

    $service = app(ThreeWayMatchService::class);
    $variance = $service->variance($invoice);

    expect($variance['quantity_variance'])->toBe(2.0)
        ->and($variance['amount_variance'])->toBe(200.0);

    $service->match($invoice);

    expect($invoice->fresh()->match_status)->toBe('VARIANCE')
        ->and((float) $invoice->fresh()->variance_amount)->toBe(200.0);
});
