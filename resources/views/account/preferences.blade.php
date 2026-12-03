@extends('layouts.admin', [
    'title' => 'Preferências',
    'subtitle' => 'Personalize a aparência do DoaFácil neste navegador.',
])

@section('content')
    <x-card title="Tema" subtitle="A escolha fica salva neste dispositivo e é aplicada imediatamente.">
        <fieldset class="theme-options" data-theme-options>
            <legend class="sr-only">Tema da interface</legend>

            <label class="theme-option">
                <input type="radio" name="theme" value="system">
                <span class="theme-preview theme-preview-system" aria-hidden="true"></span>
                <span class="theme-option-label">Automático</span>
                <span class="theme-option-help">Segue o sistema</span>
            </label>

            <label class="theme-option">
                <input type="radio" name="theme" value="light">
                <span class="theme-preview theme-preview-light" aria-hidden="true"></span>
                <span class="theme-option-label">Claro</span>
                <span class="theme-option-help">Fundo branco</span>
            </label>

            <label class="theme-option">
                <input type="radio" name="theme" value="dark">
                <span class="theme-preview theme-preview-dark" aria-hidden="true"></span>
                <span class="theme-option-label">Escuro</span>
                <span class="theme-option-help">Reduz o brilho</span>
            </label>
        </fieldset>
    </x-card>
@endsection
