<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRoleRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return ['role' => ['required', Rule::in(['admin', 'player'])]];
    }

    public function role(): string
    {
        return (string) $this->validated('role');
    }
}
