<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMaterialRequest extends FormRequest
{
    // Otorisasi dilakukan di controller lewat Gate::authorize().
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'type' => ['required', Rule::in(['file', 'link'])],
            // url:http,https -> hanya skema http/https. external_url dirender
            // sebagai href dan dibuka mahasiswa, jadi skema lain (mis. javascript:)
            // tidak boleh ikut tersimpan.
            'external_url' => ['required_if:type,link', 'nullable', 'url:http,https', 'max:255'],
            'file' => [
                'required_if:type,file', 'nullable', 'file',
                'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip,txt,jpg,jpeg,png',
                'max:20480', // 20 MB
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'judul',
            'description' => 'deskripsi',
            'type' => 'tipe materi',
            'external_url' => 'tautan',
            'file' => 'berkas',
        ];
    }
}
