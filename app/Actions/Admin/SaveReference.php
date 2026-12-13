<?php

namespace App\Actions\Admin;

use App\Domain\Admin\Exceptions\ReferenceSlugAlreadyUsed;
use App\Domain\Admin\ReferenceAdmin;
use App\Domain\Admin\ReferenceData;
use App\Domain\Admin\ReferenceType;
use Illuminate\Support\Str;

class SaveReference
{
    public function __construct(private readonly ReferenceAdmin $references) {}

    /**
     * An explicit slug must be unique; a generated one gets a numeric suffix when needed.
     *
     * @throws ReferenceSlugAlreadyUsed
     */
    public function create(ReferenceType $type, ReferenceData $data): int
    {
        if ($data->slug !== null && $data->slug !== '') {
            if ($this->references->slugExists($type, $data->slug)) {
                throw ReferenceSlugAlreadyUsed::forSlug($data->slug);
            }

            return $this->references->create($type, $data, $data->slug);
        }

        $base = Str::slug($data->name) ?: 'element';
        $slug = $base;

        for ($i = 2; $this->references->slugExists($type, $slug); $i++) {
            $slug = "$base-$i";
        }

        return $this->references->create($type, $data, $slug);
    }

    /**
     * The slug of a slot is locked (referenced by config/catalog.php); classes and servers may change it.
     *
     * @throws ReferenceSlugAlreadyUsed
     */
    public function update(ReferenceType $type, int $id, ReferenceData $data): void
    {
        $slug = $type === ReferenceType::Slots || $data->slug === null || $data->slug === '' ? null : $data->slug;

        if ($slug !== null && $this->references->slugExists($type, $slug, $id)) {
            throw ReferenceSlugAlreadyUsed::forSlug($slug);
        }

        $this->references->update($type, $id, $data, $slug);
    }
}
