<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SegmentPreviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'in:frequency,cltv,favorites,zone'],
            'min_visits' => ['nullable', 'integer', 'min:1'],
            'min_cltv' => ['nullable', 'numeric', 'min:0'],
            'keyword' => ['nullable', 'string', 'max:100'],
            'zone' => ['nullable', 'string', 'max:100'],
        ];
    }
}
