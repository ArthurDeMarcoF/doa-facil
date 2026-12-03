@php
    use App\Enums\CampaignStatus;
    use App\Models\Campaign;

    $editing = $campaign->exists;
    $textValue = static function (string $field, ?string $default): string {
        $value = old($field, $default);

        return is_string($value) ? $value : '';
    };
    $hasExistingCover = $editing && ! empty($campaign->image);
    $coverRemovedOld = $hasExistingCover && filter_var(old('remove_image', false), FILTER_VALIDATE_BOOLEAN);
    $existingCoverUrl = $hasExistingCover ? route('management.campaigns.image', $campaign) : '';
    $existingGallery = $editing ? $campaign->images : collect();
    $oldRemovedGallery = collect(old('remove_gallery', []))
        ->filter(fn ($id) => is_scalar($id))
        ->map(fn ($id) => (int) $id)
        ->all();
    $maxGalleryImages = Campaign::MAX_GALLERY_IMAGES;
    $activeGalleryCount = $existingGallery
        ->reject(fn ($item) => in_array($item->id, $oldRemovedGallery, true))
        ->count();
    $galleryErrors = collect([
        ...$errors->get('gallery'),
        ...collect($errors->get('gallery.*'))->flatten()->all(),
        ...$errors->get('remove_gallery'),
        ...collect($errors->get('remove_gallery.*'))->flatten()->all(),
    ])->unique()->values();
@endphp

@extends('layouts.admin', [
    'title' => $editing ? 'Editar campanha' : 'Nova campanha',
    'subtitle' => $editing
        ? 'Atualize as informações, necessidades, imagem ou situação da campanha.'
        : 'Preencha os dados da campanha para divulgá-la à comunidade.',
])

@section('header-actions')
    @if ($editing && $campaign->isPubliclyVisible())
        <x-button :href="route('campaigns.show', $campaign)" variant="outline" size="sm">
            <x-icon name="external-link" />
            <span>Ver página pública</span>
        </x-button>
    @endif
    <x-button :href="route('management.campaigns.index')" variant="outline" size="sm">
        <x-icon name="arrow-left" />
        <span>Voltar às campanhas</span>
    </x-button>
@endsection

@section('content')
    @if (! $editing && $institutions->isEmpty())
        <x-empty-state
            icon="building"
            title="Nenhuma instituição disponível"
            description="Para cadastrar uma campanha, sua conta precisa estar vinculada a pelo menos uma instituição ativa."
        />
    @else
        <x-card
            :title="$editing ? 'Dados da campanha' : 'Informações da nova campanha'"
            subtitle="Os campos marcados com * são obrigatórios."
        >
            <form class="form-stack" method="post" enctype="multipart/form-data"
                action="{{ $editing ? route('management.campaigns.update', $campaign) : route('management.campaigns.store') }}">
                @csrf
                @if ($editing)
                    @method('PATCH')
                @endif

                <div class="form-sections-grid form-sections-grid-weighted">
                    <div class="form-section">
                        <h3 class="form-section-title">Detalhes principais</h3>
                        <div class="form-grid">
                            @if ($editing)
                                <div class="form-field col-12">
                                    <span class="form-label">Instituição responsável</span>
                                    <div class="readonly-field-box">
                                        <span class="readonly-field-value">{{ $campaign->institution->name }}</span>
                                    </div>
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
                                <input
                                    class="form-control"
                                    id="title"
                                    name="title"
                                    placeholder="Ex.: Campanha do Agasalho"
                                    maxlength="255"
                                    required
                                    value="{{ $textValue('title', $campaign->title) }}"
                                >
                            </x-field>

                            <x-field class="col-12" label="Descrição" name="description" required help="Explique o objetivo da campanha e quem será beneficiado.">
                                <textarea
                                    class="form-control"
                                    id="description"
                                    name="description"
                                    maxlength="16000"
                                    required
                                >{{ $textValue('description', $campaign->description) }}</textarea>
                            </x-field>

                            <x-field class="col-12" label="Necessidades da campanha" name="needs" required help="Liste os itens prioritários para orientar os doadores.">
                                <textarea
                                    class="form-control"
                                    id="needs"
                                    name="needs"
                                    maxlength="16000"
                                    required
                                >{{ $textValue('needs', $campaign->needs) }}</textarea>
                            </x-field>
                        </div>
                    </div>

                    <div class="form-section">
                        <h3 class="form-section-title">Capa e vigência</h3>
                        <div class="form-grid">
                            <div class="form-field col-12">
                                <label class="form-label" for="image">Imagem de capa</label>
                                <div
                                    class="cover-uploader"
                                    data-cover-uploader
                                    data-max-size="2097152"
                                    data-max-dimension="4096"
                                    data-has-existing="{{ $hasExistingCover ? 'true' : 'false' }}"
                                    data-existing-url="{{ $existingCoverUrl }}"
                                >
                                    <input
                                        type="hidden"
                                        name="remove_image"
                                        value="{{ $coverRemovedOld ? '1' : '0' }}"
                                        data-cover-remove-input
                                    >
                                    <input
                                        class="sr-only"
                                        type="file"
                                        id="image"
                                        name="image"
                                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                        tabindex="-1"
                                        aria-hidden="true"
                                        data-cover-input
                                        aria-describedby="image-help cover-status"
                                    >

                                    <div
                                        class="cover-dropzone {{ $hasExistingCover ? ($coverRemovedOld ? 'is-removed' : 'has-preview') : '' }}"
                                        data-cover-dropzone
                                    >
                                        <div class="cover-stage">
                                            <div class="cover-preview-wrap" data-cover-preview-wrap @if (! $hasExistingCover) hidden @endif>
                                                <img
                                                    class="cover-preview-img"
                                                    src="{{ $existingCoverUrl }}"
                                                    alt="Pré-visualização da imagem de capa da campanha"
                                                    data-cover-preview
                                                >
                                                <span class="cover-status-pill" data-cover-pill>
                                                    {{ $coverRemovedOld ? 'Será removida ao salvar' : 'Capa atual' }}
                                                </span>
                                                <div class="cover-removed-overlay" data-cover-removed-overlay @if (! $coverRemovedOld) hidden @endif>
                                                    <span class="cover-removed-label">Capa marcada para remoção</span>
                                                </div>
                                            </div>

                                            <button
                                                type="button"
                                                class="cover-empty-btn"
                                                data-cover-empty-trigger
                                                @if ($hasExistingCover) hidden @endif
                                            >
                                                <span class="cover-empty-icon"><x-icon name="upload" /></span>
                                                <span class="cover-empty-title">Arraste e solte a imagem de capa aqui ou clique para enviar</span>
                                                <span class="cover-empty-hint">Proporção 16:9 recomendada • JPG, PNG ou WebP até 2 MB</span>
                                            </button>
                                        </div>

                                        <div class="cover-toolbar">
                                            <span class="cover-file-meta" data-cover-meta hidden></span>
                                            <div class="cover-actions">
                                                <x-button type="button" variant="outline" size="sm" data-cover-trigger>
                                                    <x-icon name="image" />
                                                    <span data-cover-trigger-label>{{ $hasExistingCover ? 'Trocar capa' : 'Escolher capa' }}</span>
                                                </x-button>

                                                <x-button
                                                    type="button"
                                                    variant="danger"
                                                    size="sm"
                                                    data-cover-remove
                                                    :hidden="! $hasExistingCover || $coverRemovedOld"
                                                >
                                                    <x-icon name="trash" />
                                                    <span>Remover capa</span>
                                                </x-button>

                                                <x-button
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                    data-cover-undo
                                                    :hidden="! $coverRemovedOld"
                                                >
                                                    <x-icon name="undo" />
                                                    <span>Desfazer remoção</span>
                                                </x-button>

                                                <x-button
                                                    type="button"
                                                    variant="danger"
                                                    size="sm"
                                                    data-cover-discard
                                                    :hidden="true"
                                                >
                                                    <x-icon name="x" />
                                                    <span>Descartar seleção</span>
                                                </x-button>
                                            </div>
                                        </div>
                                    </div>

                                    <small class="form-help" id="image-help">
                                        A capa aparece nos cards, listagens e destaque da campanha. Formatos JPG, PNG ou WebP de até 2 MB (máximo 4096×4096 px).
                                    </small>

                                    <div class="upload-messages">
                                        <p class="upload-feedback" id="cover-status" role="status" aria-live="polite" data-cover-feedback hidden></p>
                                        <p class="form-error upload-error" role="alert" aria-live="assertive" data-cover-error hidden></p>
                                        @error('image')
                                            <span class="form-error" role="alert">{{ $message }}</span>
                                        @enderror
                                        @error('remove_image')
                                            <span class="form-error" role="alert">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <x-field class="col-6" label="Data inicial" name="start_date" required>
                                <input class="form-control" type="date" id="start_date" name="start_date" required
                                    value="{{ $textValue('start_date', $campaign->start_date?->toDateString()) }}">
                            </x-field>

                            <x-field class="col-6" label="Data final (opcional)" name="end_date">
                                <input class="form-control" type="date" id="end_date" name="end_date"
                                    value="{{ $textValue('end_date', $campaign->end_date?->toDateString()) }}">
                            </x-field>

                            <x-field class="col-12" label="Situação" name="status" required>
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
                    </div>
                </div>

                <div class="form-section form-section-full">
                    <div
                        class="gallery-manager"
                        data-gallery-manager
                        data-max-images="{{ $maxGalleryImages }}"
                        data-max-size="2097152"
                        data-max-dimension="4096"
                    >
                        <div class="gallery-manager-header">
                            <div>
                                <h3 class="form-section-title">Galeria de imagens</h3>
                                <p class="form-help" id="gallery-help">
                                    Adicione até {{ $maxGalleryImages }} fotos extras para ilustrar a campanha. Formatos JPG, PNG ou WebP de até 2 MB cada (máximo 4096×4096 px).
                                </p>
                            </div>
                            <span
                                class="gallery-counter {{ $activeGalleryCount >= $maxGalleryImages ? 'is-limit' : '' }}"
                                data-gallery-counter
                                aria-live="polite"
                            >
                                <strong data-gallery-count>{{ $activeGalleryCount }}</strong> de {{ $maxGalleryImages }}
                            </span>
                        </div>

                        <label for="gallery" class="sr-only">Adicionar imagens à galeria da campanha</label>
                        <input
                            class="sr-only"
                            type="file"
                            id="gallery"
                            name="gallery[]"
                            multiple
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            tabindex="-1"
                            aria-hidden="true"
                            data-gallery-input
                            aria-describedby="gallery-help gallery-status"
                        >

                        <div class="gallery-manager-dropzone" data-gallery-dropzone>
                            <div class="gallery-manager-grid" data-gallery-grid>
                                @foreach ($existingGallery as $galleryImage)
                                    @php($isMarkedForRemoval = in_array($galleryImage->id, $oldRemovedGallery, true))
                                    <div
                                        class="gallery-tile is-existing {{ $isMarkedForRemoval ? 'is-marked-removal' : '' }}"
                                        data-gallery-existing
                                        data-image-id="{{ $galleryImage->id }}"
                                    >
                                        <input
                                            type="checkbox"
                                            name="remove_gallery[]"
                                            value="{{ $galleryImage->id }}"
                                            class="sr-only"
                                            tabindex="-1"
                                            aria-hidden="true"
                                            data-gallery-remove-checkbox
                                            @checked($isMarkedForRemoval)
                                        >
                                        <img
                                            class="gallery-tile-img"
                                            src="{{ route('management.campaigns.gallery.image', [$campaign, $galleryImage]) }}"
                                            alt="Imagem {{ $loop->iteration }} da galeria da campanha"
                                            loading="lazy"
                                            decoding="async"
                                        >
                                        <button
                                            type="button"
                                            class="gallery-tile-remove"
                                            data-gallery-mark-remove
                                            aria-label="Marcar imagem {{ $loop->iteration }} para remoção"
                                            title="Remover imagem"
                                            @if ($isMarkedForRemoval) hidden @endif
                                        >
                                            <x-icon name="trash" />
                                        </button>
                                        <div
                                            class="gallery-tile-removed-overlay"
                                            data-gallery-removed-overlay
                                            @if (! $isMarkedForRemoval) hidden @endif
                                        >
                                            <span class="gallery-tile-removed-badge">Será removida</span>
                                            <button
                                                type="button"
                                                class="btn btn-outline btn-sm gallery-tile-undo"
                                                data-gallery-undo-remove
                                                aria-label="Desfazer remoção da imagem {{ $loop->iteration }}"
                                            >
                                                <x-icon name="undo" />
                                                <span>Desfazer</span>
                                            </button>
                                        </div>
                                    </div>
                                @endforeach

                                <div class="gallery-add-tile" data-gallery-add-tile>
                                    <button
                                        type="button"
                                        class="gallery-add-btn"
                                        data-gallery-add-trigger
                                        @disabled($activeGalleryCount >= $maxGalleryImages)
                                    >
                                        <span class="gallery-add-icon"><x-icon name="plus" /></span>
                                        <span class="gallery-add-label" data-gallery-add-label>
                                            {{ $activeGalleryCount >= $maxGalleryImages ? 'Limite de '.$maxGalleryImages.' atingido' : 'Adicionar imagens' }}
                                        </span>
                                        <span class="gallery-add-hint" data-gallery-add-hint>
                                            {{ $activeGalleryCount >= $maxGalleryImages ? 'Remova uma imagem para liberar espaço' : 'Arraste ou clique' }}
                                        </span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="upload-messages">
                            <p class="upload-feedback" id="gallery-status" role="status" aria-live="polite" data-gallery-feedback hidden></p>
                            <p class="form-error upload-error" role="alert" aria-live="assertive" data-gallery-error hidden></p>
                            @foreach ($galleryErrors as $galleryError)
                                <span class="form-error" role="alert">{{ $galleryError }}</span>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <x-button type="submit" variant="primary">
                        {{ $editing ? 'Salvar alterações' : 'Cadastrar campanha' }}
                    </x-button>
                    <x-button :href="route('management.campaigns.index')" variant="outline">
                        Cancelar
                    </x-button>
                </div>
            </form>
        </x-card>
    @endif
@endsection
