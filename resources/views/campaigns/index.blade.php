@extends('layouts.public', [
    'title' => 'Campanhas públicas',
    'subtitle' => 'Encontre causas abertas na sua região e descubra os itens que cada instituição precisa arrecadar.',
    'showPageHeader' => true,
])

@section('content')
    <section id="campanhas" aria-label="Catálogo de campanhas">
        @include('campaigns._listing')
    </section>
@endsection
