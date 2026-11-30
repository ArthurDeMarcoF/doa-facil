@props([
    'type' => null,
    'message' => null,
])

@php
    $successMessage = $type === 'success' ? $message : (session('success') ?? session('status'));
    $errorMessage = $type === 'error' ? $message : session('error');
@endphp

@if ($successMessage)
    <div class="alert alert-success" role="status">
        {{ $successMessage }}
    </div>
@endif

@if ($errorMessage)
    <div class="alert alert-error" role="alert">
        {{ $errorMessage }}
    </div>
@endif

@if ($type === null && $errors->any())
    <div class="alert alert-error" role="alert">
        <p class="alert-title">Corrija os campos destacados antes de continuar:</p>
        <ul class="alert-list form-errors">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
