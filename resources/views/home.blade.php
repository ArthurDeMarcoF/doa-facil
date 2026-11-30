@extends('layouts.public')

@section('hero')
    <section class="hero-section" aria-labelledby="home-title">
        <h1 class="hero-title" id="home-title">Pequenas ações, grandes mudanças.</h1>
        <p class="hero-description">
            Encontre campanhas solidárias e descubra o que as instituições da sua comunidade precisam arrecadar.
        </p>
    </section>
@endsection

@section('content')
    <section id="campanhas" aria-labelledby="campaigns-title">
        <div class="section-header">
            <h2 class="section-title" id="campaigns-title">Campanhas abertas</h2>
        </div>
        @include('campaigns._listing')
    </section>
@endsection
