@extends('layouts.admin', ['title' => $campaign->exists ? 'Editar campanha' : 'Nova campanha'])

@php
    use App\Enums\CampaignStatus;

    $editing = $campaign->exists;
    $textValue = static function (string $field, ?string $default): string {
        $value = old($field, $default);

        return is_string($value) ? $value : '';
    };
@endphp

@section('header-actions')
    <x-button :href="route('management.campaigns.index')" variant="outline">Voltar às campanhas</x-button>
@endsection

@section('content')
    @if (! $editing && $institutions->isEmpty())
        <x-empty-state
            title="Nenhuma instituição disponível"
            description="Para cadastrar uma campanha, sua conta precisa ter acesso a uma instituição."
        />
    @else
        <x-card>
            <form class="form-stack" method="post" enctype="multipart/form-data"
                action="{{ $editing ? route('management.campaigns.update', $campaign) : route('management.campaigns.store') }}">
                @csrf
                @if ($editing)
                    @method('PATCH')
                @endif

                <div class="form-grid">
                    @if ($editing)
                        <div class="form-field col-12">
                            <span class="form-label">Instituição</span>
                            <span>{{ $campaign->institution->name }}</span>
                        </div>
                    @else
                        @php($selectedInstitution = old('institution_id', $institutions->count() === 1 ? $institutions->first()->id : null))
                        <x-field class="col-12" label="Instituição" name="institution_id" required>
                            <select class="form-control" id="institution_id" name="institution_id" required>
                                <option value="">Selecione uma instituição</option>
                                @foreach ($institutions as $institution)
                                    <option value="{{ $institution->id }}"
                                        @selected($selectedInstitution === $institution->id || $selectedInstitution === (string) $institution->id)>
                                        {{ $institution->name }}
                                    </option>
                                @endforeach
                            </select>
                        </x-field>
                    @endif

                    <x-field class="col-12" label="Título" name="title" required>
                        <input class="form-control" id="title" name="title" maxlength="255" required
                            value="{{ $textValue('title', $campaign->title) }}">
                    </x-field>

                    <x-field class="col-12" label="Descrição" name="description" required>
                        <textarea class="form-control" id="description" name="description" maxlength="16000" required>{{ $textValue('description', $campaign->description) }}</textarea>
                    </x-field>

                    <x-field class="col-12" label="Necessidades da campanha" name="needs" required>
                        <textarea class="form-control" id="needs" name="needs" maxlength="16000" required>{{ $textValue('needs', $campaign->needs) }}</textarea>
                    </x-field>

                    <x-field class="col-12" label="Imagem de divulgação" name="image" help="JPG, PNG ou WebP de até 2 MB.">
                        @if ($editing)
                            <x-campaign-thumbnail :campaign="$campaign" />
                        @endif
                        <input class="form-control" type="file" id="image" name="image"
                            accept=".jpg,.jpeg,.png,.webp" aria-describedby="image-help">
                    </x-field>

                    <x-field class="col-4" label="Data inicial" name="start_date" required>
                        <input class="form-control" type="date" id="start_date" name="start_date" required
                            value="{{ $textValue('start_date', $campaign->start_date?->toDateString()) }}">
                    </x-field>

                    <x-field class="col-4" label="Data final" name="end_date">
                        <input class="form-control" type="date" id="end_date" name="end_date"
                            value="{{ $textValue('end_date', $campaign->end_date?->toDateString()) }}">
                    </x-field>

                    <x-field class="col-4" label="Situação" name="status" required>
                        <select class="form-control" id="status" name="status" required>
                            @foreach (CampaignStatus::cases() as $status)
                                <option value="{{ $status->value }}"
                                    @selected(old('status', $campaign->status->value) === $status->value)>
                                    {{ $status->label() }}
                                </option>
                            @endforeach
                        </select>
                    </x-field>
                </div>

                <div class="form-actions">
                    <x-button type="submit">{{ $editing ? 'Salvar alterações' : 'Cadastrar campanha' }}</x-button>
                    <x-button :href="route('management.campaigns.index')" variant="outline">Cancelar</x-button>
                </div>
            </form>
        </x-card>
    @endif
@endsection
