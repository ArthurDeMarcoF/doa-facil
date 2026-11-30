<?php

namespace App\Http\Requests;

use App\Enums\CampaignStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCampaignRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'institution_id' => $this->route('campaign')
                ? ['missing']
                : ['bail', 'required', 'integer', 'exists:institutions,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:16000'],
            'needs' => ['required', 'string', 'max:16000'],
            'image' => [
                'bail', 'nullable', 'file', 'max:2048', 'image',
                'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp',
                'dimensions:max_width=4096,max_height=4096',
            ],
            'start_date' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01'],
            'end_date' => ['bail', 'nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'status' => ['required', Rule::enum(CampaignStatus::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Preencha o campo :attribute.',
            'string' => 'Informe um texto válido em :attribute.',
            'max.string' => 'O campo :attribute deve ter no máximo :max caracteres.',
            'date_format' => 'Informe uma data válida em :attribute.',
            'institution_id.exists' => 'Selecione uma instituição cadastrada.',
            'institution_id.integer' => 'Selecione uma instituição válida.',
            'institution_id.missing' => 'A instituição da campanha é definida no cadastro.',
            'image.file' => 'Selecione um arquivo de imagem.',
            'image.uploaded' => 'Envie uma imagem de até 2 MB.',
            'image.max' => 'A imagem deve ter até 2 MB.',
            'image.image' => 'Envie uma imagem JPG, PNG ou WebP.',
            'image.mimes' => 'Envie uma imagem JPG, PNG ou WebP.',
            'image.extensions' => 'Use um arquivo com extensão JPG, JPEG, PNG ou WebP.',
            'image.dimensions' => 'Use uma imagem com no máximo 4096 pixels de largura e altura.',
            'start_date.after_or_equal' => 'Informe uma data inicial a partir de 01/01/1000.',
            'end_date.after_or_equal' => 'A data final deve ser igual ou posterior à data inicial.',
            'status.enum' => 'Selecione uma situação válida.',
        ];
    }

    public function attributes(): array
    {
        return [
            'institution_id' => 'instituição',
            'title' => 'título',
            'description' => 'descrição',
            'needs' => 'necessidades',
            'image' => 'imagem',
            'start_date' => 'data inicial',
            'end_date' => 'data final',
            'status' => 'situação',
        ];
    }
}
