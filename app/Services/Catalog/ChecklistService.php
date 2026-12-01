<?php

namespace App\Services\Catalog;

use App\Data\ChecklistSnapshotData;
use App\Events\ChecklistTemplateCreated;
use App\Exceptions\Domain\DuplicateOperationException;
use App\Models\ChecklistTemplate;
use App\Models\ChecklistTemplateItem;
use App\Models\Service;
use App\Services\Support\ClockService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ChecklistService
{
    public function __construct(
        protected ClockService $clock,
        protected ServiceCatalogService $catalog,
    ) {}

    /**
     * @param  array{code?: string, name: string, description?: string|null, service_id?: int|null, is_active?: bool}  $template
     * @param  array<int, array{label: string, input_type?: string, options?: array<int, mixed>|null, is_required?: bool, requires_photo?: bool, sort_order?: int}>  $items
     */
    public function createTemplate(array $template, array $items = []): ChecklistTemplate
    {
        $code = $template['code'] ?? 'CLT-'.Str::upper(Str::random(6));

        if (ChecklistTemplate::query()->where('code', $code)->exists()) {
            throw new DuplicateOperationException("Checklist code already in use: {$code}");
        }

        return DB::transaction(function () use ($template, $items, $code): ChecklistTemplate {
            /** @var ChecklistTemplate $created */
            $created = ChecklistTemplate::query()->create([
                'public_id' => (string) Str::ulid(),
                'service_id' => $template['service_id'] ?? null,
                'code' => $code,
                'name' => $template['name'],
                'description' => $template['description'] ?? null,
                'is_active' => $template['is_active'] ?? true,
                'created_at' => $this->clock->now(),
            ]);

            foreach (array_values($items) as $index => $item) {
                ChecklistTemplateItem::query()->create([
                    'checklist_template_id' => $created->id,
                    'label' => $item['label'],
                    'input_type' => $item['input_type'] ?? 'BOOLEAN',
                    'options' => $item['options'] ?? null,
                    'is_required' => $item['is_required'] ?? true,
                    'requires_photo' => $item['requires_photo'] ?? false,
                    'sort_order' => $item['sort_order'] ?? ($index + 1),
                    'created_at' => $this->clock->now(),
                ]);
            }

            DB::afterCommit(fn (): mixed => event(new ChecklistTemplateCreated($created)));

            return $created;
        });
    }

    public function attachToService(ChecklistTemplate $template, Service $service): ChecklistTemplate
    {
        return DB::transaction(function () use ($template, $service): ChecklistTemplate {
            $template->service_id = $service->id;
            $template->save();

            return $template->refresh();
        });
    }

    /**
     * Freezes the currently resolved template so a visit keeps the questions
     * that were valid when work started.
     */
    public function snapshotFor(Service $service): ChecklistSnapshotData
    {
        $template = $this->catalog->resolveChecklist($service);

        if ($template === null) {
            return new ChecklistSnapshotData(null, null, $this->clock->now());
        }

        $items = $template->items()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (ChecklistTemplateItem $item): array => [
                'id' => $item->id,
                'label' => $item->label,
                'input_type' => $item->input_type,
                'options' => $item->options,
                'is_required' => (bool) $item->is_required,
                'requires_photo' => (bool) $item->requires_photo,
                'sort_order' => (int) $item->sort_order,
            ])
            ->all();

        return new ChecklistSnapshotData(
            $template->id,
            $template->name,
            $this->clock->now(),
            $items,
        );
    }
}
