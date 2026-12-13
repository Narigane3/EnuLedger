<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Admin\ReferenceAdmin;
use App\Domain\Admin\ReferenceData;
use App\Domain\Admin\ReferenceType;
use App\Models\BreedClass;
use App\Models\CatalogItem;
use App\Models\CatalogType;
use App\Models\Character;
use App\Models\Server;
use App\Models\SetItem;
use App\Models\Slot;
use Illuminate\Database\Eloquent\Model;

class EloquentReferenceAdmin implements ReferenceAdmin
{
    public function list(ReferenceType $type): array
    {
        return match ($type) {
            ReferenceType::Classes => BreedClass::query()->orderBy('name')->get()
                ->map(fn (BreedClass $c) => [
                    'id' => $c->id, 'name' => $c->name, 'slug' => $c->slug,
                    'charactersCount' => Character::withTrashed()->where('breed_class_id', $c->id)->count(),
                ])->all(),
            ReferenceType::Servers => Server::query()->orderBy('name')->get()
                ->map(fn (Server $s) => [
                    'id' => $s->id, 'name' => $s->name, 'slug' => $s->slug,
                    'charactersCount' => Character::withTrashed()->where('server_id', $s->id)->count(),
                ])->all(),
            ReferenceType::Slots => Slot::query()->orderBy('sort_order')->get()
                ->map(fn (Slot $s) => [
                    'id' => $s->id, 'name' => $s->name, 'slug' => $s->slug, 'group' => $s->group,
                    'maxPerSet' => $s->max_per_set, 'sortOrder' => $s->sort_order,
                    'itemsCount' => SetItem::withTrashed()->where('slot_id', $s->id)->count(),
                ])->all(),
        };
    }

    public function slugExists(ReferenceType $type, string $slug, ?int $ignoreId = null): bool
    {
        return $this->model($type)::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }

    public function create(ReferenceType $type, ReferenceData $data, string $slug): int
    {
        $model = match ($type) {
            ReferenceType::Slots => Slot::create([
                'name' => $data->name,
                'slug' => $slug,
                'group' => $data->group ?? 'equipment',
                'max_per_set' => $data->maxPerSet ?? 1,
                'sort_order' => $data->sortOrder ?? ((int) Slot::query()->max('sort_order') + 1),
            ]),
            default => $this->model($type)::create(['name' => $data->name, 'slug' => $slug]),
        };

        return (int) $model->getKey();
    }

    public function update(ReferenceType $type, int $id, ReferenceData $data, ?string $slug): void
    {
        $model = $this->model($type)::query()->findOrFail($id);

        if ($type === ReferenceType::Slots) {
            // The slug of a slot is referenced by config/catalog.php (slot_map): it never changes.
            $model->update(array_filter([
                'name' => $data->name,
                'group' => $data->group,
                'max_per_set' => $data->maxPerSet,
                'sort_order' => $data->sortOrder,
            ], fn ($value) => $value !== null));

            return;
        }

        $model->update(array_filter(['name' => $data->name, 'slug' => $slug], fn ($value) => $value !== null));
    }

    public function nameOf(ReferenceType $type, int $id): ?string
    {
        $name = $this->model($type)::query()->whereKey($id)->value('name');

        return $name === null ? null : (string) $name;
    }

    public function isInUse(ReferenceType $type, int $id): bool
    {
        return match ($type) {
            ReferenceType::Classes => Character::withTrashed()->where('breed_class_id', $id)->exists(),
            ReferenceType::Servers => Character::withTrashed()->where('server_id', $id)->exists(),
            ReferenceType::Slots => SetItem::withTrashed()->where('slot_id', $id)->exists()
                || CatalogType::query()->where('slot_id', $id)->exists()
                || CatalogItem::query()->where('slot_id', $id)->exists(),
        };
    }

    public function delete(ReferenceType $type, int $id): void
    {
        $this->model($type)::query()->whereKey($id)->delete();
    }

    /** @return class-string<Model> */
    private function model(ReferenceType $type): string
    {
        return match ($type) {
            ReferenceType::Classes => BreedClass::class,
            ReferenceType::Servers => Server::class,
            ReferenceType::Slots => Slot::class,
        };
    }
}
