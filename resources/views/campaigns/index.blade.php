@extends('layouts.public', [
    'title' => 'Campanhas públicas',
    'showPageHeader' => true,
])

@section('content')
    <section id="campanhas" aria-label="Catálogo de campanhas">
        @include('campaigns._listing')
    </section>
@endsection
