@php
    $canManageStatus = auth()->user()?->can('manage-institutions') ?? false;
    $currentActive = old('active', $institution->exists ? ($institution->active ? '1' : '0') : '1');
    $currentState = old('state', $institution->state ?? 'SC');
@endphp

<div class="form-grid">
    <x-field class="col-8" label="Nome" for="name" name="name" :required="true">
        <input
            class="form-control"
            id="name"
            name="name"
            type="text"
            required
            maxlength="255"
            value="{{ is_string(old('name')) ? old('name') : $institution->name }}"
        >
    </x-field>

    <x-field class="col-4" label="Documento (opcional)" for="document" name="document" help="CNPJ ou outro identificador institucional.">
        <input
            class="form-control"
            id="document"
            name="document"
            type="text"
            maxlength="32"
            value="{{ is_string(old('document')) ? old('document') : $institution->document }}"
        >
    </x-field>

    <x-field class="col-12" label="Descrição" for="description" name="description" :required="true">
        <textarea
            class="form-control"
            id="description"
            name="description"
            rows="4"
            required
        >{{ is_string(old('description')) ? old('description') : $institution->description }}</textarea>
    </x-field>

    <x-field class="col-6" label="Telefone" for="phone" name="phone" :required="true">
        <input
            class="form-control"
            id="phone"
            name="phone"
            type="text"
            required
            maxlength="32"
            value="{{ is_string(old('phone')) ? old('phone') : $institution->phone }}"
        >
    </x-field>

    <x-field class="col-6" label="E-mail" for="email" name="email" :required="true">
        <input
            class="form-control"
            id="email"
            name="email"
            type="email"
            required
            maxlength="255"
            value="{{ is_string(old('email')) ? old('email') : $institution->email }}"
        >
    </x-field>

    <x-field class="col-6" label="Cidade" for="city" name="city" :required="true">
        <input
            class="form-control"
            id="city"
            name="city"
            type="text"
            required
            maxlength="255"
            value="{{ is_string(old('city')) ? old('city') : $institution->city }}"
        >
    </x-field>

    <x-field class="col-3" label="Estado" for="state" name="state" :required="true">
        <select class="form-control" id="state" name="state" required>
            @foreach ($states as $abbr => $stateName)
                <option value="{{ $abbr }}" @selected($currentState === $abbr)>
                    {{ $abbr }} — {{ $stateName }}
                </option>
            @endforeach
        </select>
    </x-field>

    <x-field class="col-3" label="Situação" for="active" name="active" :required="$canManageStatus">
        @if ($canManageStatus)
            <select class="form-control" id="active" name="active" required>
                <option value="1" @selected((string) $currentActive === '1')>Ativa</option>
                <option value="0" @selected((string) $currentActive === '0')>Inativa</option>
            </select>
        @else
            <div style="padding-top: 0.375rem;">
                <x-badge :variant="$institution->active ? 'success' : 'neutral'">
                    {{ $institution->active ? 'Ativa' : 'Inativa' }}
                </x-badge>
                <small class="form-help" style="display: block; margin-top: 0.25rem;">
                    Campo restrito ao administrador.
                </small>
            </div>
        @endif
    </x-field>

    <x-field class="col-12" label="Endereço (opcional)" for="address" name="address">
        <input
            class="form-control"
            id="address"
            name="address"
            type="text"
            maxlength="255"
            value="{{ is_string(old('address')) ? old('address') : $institution->address }}"
        >
    </x-field>
</div>
