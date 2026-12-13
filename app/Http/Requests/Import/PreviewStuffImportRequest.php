<?php

namespace App\Http\Requests\Import;

use Illuminate\Foundation\Http\FormRequest;

class PreviewStuffImportRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'file' => ['nullable', 'required_without:text', 'file', 'mimes:csv,txt', 'max:1024'],
            'text' => ['nullable', 'required_without:file', 'string', 'max:200000'],
        ];
    }

    /** The sheet content, from the uploaded file or the pasted text. */
    public function content(): string
    {
        $file = $this->file('file');

        return $file !== null ? (string) file_get_contents($file->getRealPath()) : (string) $this->validated('text');
    }
}
