<?php

namespace App\Http\Requests\Purchases;

use App\Domain\Purchases\PurchaseSort;
use App\Domain\Shared\Kamas;
use Illuminate\Foundation\Http\FormRequest;

/** Lenient: an invalid filter is ignored rather than rejected (it comes from a shareable URL). */
class PurchasePlanRequest extends FormRequest
{
    public function characterId(): ?int
    {
        return $this->positiveInt('character');
    }

    public function setId(): ?int
    {
        return $this->positiveInt('set');
    }

    public function sort(): PurchaseSort
    {
        return PurchaseSort::tryFrom((string) $this->query('sort')) ?? PurchaseSort::Suggested;
    }

    public function budget(): ?int
    {
        $raw = $this->query('budget');
        $budget = is_string($raw) ? Kamas::parse($raw) : null;

        return $budget !== null && $budget >= 0 && $budget <= Kamas::MAX ? $budget : null;
    }

    private function positiveInt(string $key): ?int
    {
        $value = $this->query($key);

        return is_numeric($value) && (int) $value > 0 ? (int) $value : null;
    }
}
