<?php

namespace App\Events;

use App\Models\EmployeeCertification;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class CertificationVerified
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly EmployeeCertification $certification) {}
}
