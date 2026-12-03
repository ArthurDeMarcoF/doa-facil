<?php

namespace App\Http\Requests;

use App\Enums\CampaignStatus;
use App\Models\Campaign;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveCampaignRequest extends FormRequest
{
    public function rules(): array
    {
        $imageRules = [
            'bail', 'file', 'max:2048', 'image',
            'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp',
            'dimensions:max_width=4096,max_height=4096',
        ];

        return [
            'institution_id' => $this->route('campaign')
                ? ['missing']
                : ['bail', 'required', 'integer', 'min:1'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:16000'],
            'needs' => ['required', 'string', 'max:16000'],
            'image' => ['nullable', ...$imageRules],
            'gallery' => ['sometimes', 'array'],
            'gallery.*' => ['required', ...$imageRules],
            'remove_gallery' => ['sometimes', 'array'],
            'remove_gallery.*' => ['required', 'integer', 'min:1'],
            'remove_image' => ['sometimes', 'boolean'],
            'start_date' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01'],
            'end_date' => ['bail', 'nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'status' => ['required', Rule::enum(CampaignStatus::class)],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $data = $validator->validated();
            $remaining = $this->route('campaign')?->images()->whereNotIn('id', $data['remove_gallery'] ?? [])->count() ?? 0;

            if ($remaining + count($data['gallery'] ?? []) > Campaign::MAX_GALLERY_IMAGES) {
                $validator->errors()->add('gallery', 'A galeria aceita no máximo 8 imagens.');
            }
        }];
    }

    public function messages(): array
    {
        $messages = [
            'required' => 'Preencha o campo :attribute.',
            'string' => 'Informe um texto válido em :attribute.',
            'max.string' => 'O campo :attribute deve ter no máximo :max caracteres.',
            'date_format' => 'Informe uma data válida em :attribute.',
            'institution_id.integer' => 'Selecione uma instituição válida.',
            'institution_id.min' => 'Selecione uma instituição válida.',
            'institution_id.missing' => 'A instituição da campanha é definida no cadastro.',
            'gallery.array' => 'Envie as imagens da galeria em uma lista.',
            'remove_gallery.array' => 'Selecione as imagens da galeria que deseja remover.',
            'remove_gallery.*.required' => 'Selecione uma imagem válida da galeria.',
            'remove_gallery.*.integer' => 'Selecione uma imagem válida da galeria.',
            'remove_gallery.*.min' => 'Selecione uma imagem válida da galeria.',
            'remove_image.boolean' => 'Indique se deseja remover a imagem de capa.',
            'start_date.after_or_equal' => 'Informe uma data inicial a partir de 01/01/1000.',
            'end_date.after_or_equal' => 'A data final deve ser igual ou posterior à data inicial.',
            'status.enum' => 'Selecione uma situação válida.',
        ];

        $imageMessages = [
            'required' => 'Selecione um arquivo de imagem.',
            'file' => 'Selecione um arquivo de imagem.',
            'uploaded' => 'Envie uma imagem de até 2 MB.',
            'max' => 'A imagem deve ter até 2 MB.',
            'image' => 'Envie uma imagem JPG, PNG ou WebP.',
            'mimes' => 'Envie uma imagem JPG, PNG ou WebP.',
            'extensions' => 'Use um arquivo com extensão JPG, JPEG, PNG ou WebP.',
            'dimensions' => 'Use uma imagem com no máximo 4096 pixels de largura e altura.',
        ];

        foreach ($imageMessages as $rule => $message) {
            $messages['image.'.$rule] = $message;
            $messages['gallery.*.'.$rule] = $message;
        }

        return $messages;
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
