@extends('layouts.admin', [
    'title' => 'Nova instituição',
    'subtitle' => 'Preencha os dados cadastrais da instituição social.',
])

@section('header-actions')
    <x-button :href="route('institutions.index')" variant="outline" size="sm">
        Voltar para instituições
    </x-button>
@endsection

@section('content')
    <x-card title="Dados da instituição" subtitle="Os campos marcados com * são obrigatórios.">
        <form method="post" action="{{ route('institutions.store') }}" class="form-stack">
            @csrf

            @include('institutions._form')

            <div class="form-actions">
                <x-button type="submit" variant="primary">
                    Cadastrar instituição
                </x-button>
                <x-button :href="route('institutions.index')" variant="outline">
                    Cancelar
                </x-button>
            </div>
        </form>
    </x-card>
@endsection
