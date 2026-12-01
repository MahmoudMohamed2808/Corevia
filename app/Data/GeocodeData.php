<?php

namespace App\Data;

/**
 * Coordinates supplied by the geocoding integration layer for a customer site.
 */
final readonly class GeocodeData
{
    public function __construct(
        public float $latitude,
        public float $longitude,
        public ?string $source = null,
    ) {}
}
