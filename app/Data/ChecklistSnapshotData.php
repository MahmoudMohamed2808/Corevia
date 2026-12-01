<?php

namespace App\Data;

use Carbon\CarbonImmutable;

/**
 * Immutable copy of a checklist template taken at visit time, so later edits
 * to the template do not change what the technician was asked to inspect.
 *
 * @phpstan-type SnapshotItem array{id: int, label: string, input_type: string, options: array<int, mixed>|null, is_required: bool, requires_photo: bool, sort_order: int}
 */
final readonly class ChecklistSnapshotData
{
    /**
     * @param  array<int, SnapshotItem>  $items
     */
    public function __construct(
        public ?int $templateId,
        public ?string $templateName,
        public CarbonImmutable $snapshottedAt,
        public array $items = [],
    ) {}
}
