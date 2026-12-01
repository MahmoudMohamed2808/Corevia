<?php

namespace App\Data;

/**
 * Effective portal abilities for a customer user. Revoked or suspended users
 * receive a fully disabled set.
 */
final readonly class PortalAbilitiesData
{
    public function __construct(
        public bool $canSeeBilling,
        public bool $canCreateBookings,
        public bool $canViewAssets,
    ) {}
}
