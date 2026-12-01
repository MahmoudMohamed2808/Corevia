<?php

namespace App\Events;

use App\Models\GoodsReceipt;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class GoodsReceiptReceived
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly GoodsReceipt $receipt) {}
}
