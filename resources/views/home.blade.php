@extends('layouts.public')

@section('hero')
    <section class="home-hero" aria-labelledby="home-title">
        <div class="home-hero-content">
            <span class="home-hero-eyebrow">
                <x-icon name="heart" />
                Doações solidárias na sua comunidade
            </span>
            <h1 class="home-hero-title" id="home-title">Pequenas ações, grandes mudanças.</h1>
            <p class="home-hero-description">
                Encontre campanhas solidárias e descubra o que as instituições da sua comunidade precisam arrecadar.
            </p>

            <ul class="home-hero-highlights" aria-label="Diferenciais do DoaFácil">
                <li>
                    <x-icon name="check" />
                    <span>Doação gratuita, sem taxas</span>
                </li>
                <li>
                    <x-icon name="check" />
                    <span>Instituições cadastradas e verificadas</span>
                </li>
                <li>
                    <x-icon name="check" />
                    <span>Acompanhe o status de cada doação</span>
                </li>
            </ul>
        </div>

        <ol class="home-steps" aria-label="Como funciona">
            <li class="home-step">
                <span class="home-step-icon"><x-icon name="search" /></span>
                <div>
                    <strong>Encontre uma campanha</strong>
                    <p>Pesquise por item necessário, instituição ou cidade.</p>
                </div>
            </li>
            <li class="home-step">
                <span class="home-step-icon"><x-icon name="gift" /></span>
                <div>
                    <strong>Registre sua doação</strong>
                    <p>Informe o que você vai doar em poucos passos.</p>
                </div>
            </li>
            <li class="home-step">
                <span class="home-step-icon"><x-icon name="check" /></span>
                <div>
                    <strong>Acompanhe a entrega</strong>
                    <p>A instituição confirma o recebimento no painel.</p>
                </div>
            </li>
        </ol>
    </section>
@endsection

@section('content')
    <section id="campanhas" class="home-campaigns" aria-labelledby="campaigns-title">
        <div class="section-header">
            <div>
                <h2 class="section-title" id="campaigns-title">Campanhas abertas</h2>
                <p class="section-subtitle">Escolha uma causa e contribua com o que cada instituição precisa.</p>
            </div>
        </div>
        @include('campaigns._listing')
    </section>
@endsection
