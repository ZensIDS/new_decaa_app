<?php

namespace App\Http\Requests;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'name' => 'required',
            'pph_type' => ['sometimes', 'required', Rule::in(array_keys(Category::PPH_LABELS))],
            // 'type' => 'nullable',
            // 'outlet_id' => 'nullable',
        ];
    }

    public function messages()
    {
        return [
            'name.required' => 'Nama kategori wajib diisi.',
            'pph_type.required' => 'Jenis PPh wajib dipilih.',
            'pph_type.in' => 'Jenis PPh tidak valid.',
        ];
    }
}