<?php

namespace App\Providers;

use App\Events\AttendanceEventAccepted;
use App\Events\InvoiceIssued;
use App\Events\PaymentRecorded;
use App\Events\WorkOrderCompleted;
use App\Listeners\NotifyCustomerOfCompletion;
use App\Listeners\PostInvoiceToLedger;
use App\Listeners\PostPaymentToLedger;
use App\Listeners\QueueEtaSubmission;
use App\Listeners\RecalculateAttendanceRecord;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

/**
 * Events are auto-discovered in Laravel 13; this provider is registered
 * explicitly to make listener ordering visible to readers of the project.
 *
 * @var array<class-string, array<int, class-string>>
 */
class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        WorkOrderCompleted::class => [
            NotifyCustomerOfCompletion::class,
        ],
        InvoiceIssued::class => [
            PostInvoiceToLedger::class,
            QueueEtaSubmission::class,
        ],
        PaymentRecorded::class => [
            PostPaymentToLedger::class,
        ],
        AttendanceEventAccepted::class => [
            RecalculateAttendanceRecord::class,
        ],
    ];
}
