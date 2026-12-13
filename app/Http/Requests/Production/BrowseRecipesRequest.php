<?php

namespace App\Http\Requests\Production;

use App\Domain\Production\ProfessionResolver;
use Illuminate\Foundation\Http\FormRequest;

/** Lenient: an invalid filter is ignored instead of failing the page. */
class BrowseRecipesRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [];
    }

    public function profession(): ?string
    {
        $value = $this->query('profession');

        return is_string($value) && app(ProfessionResolver::class)->exists($value) ? $value : null;
    }

    public function search(): ?string
    {
        $value = $this->query('q');

        return is_string($value) && trim($value) !== '' ? mb_substr(trim($value), 0, 80) : null;
    }

    public function levelMin(): ?int
    {
        return $this->level('level_min');
    }

    public function levelMax(): ?int
    {
        return $this->level('level_max');
    }

    private function level(string $key): ?int
    {
        $value = $this->query($key);

        return is_numeric($value) && (int) $value >= 1 && (int) $value <= 200 ? (int) $value : null;
    }
}
