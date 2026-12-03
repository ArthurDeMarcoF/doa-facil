@auth
    @if (session()->has('impersonator_id'))
        <div class="impersonation-banner" role="status">
            <p class="impersonation-banner-text">
                <x-icon name="shield" />
                <span>Você está acessando a conta de <strong>{{ auth()->user()->name }}</strong> ({{ auth()->user()->email }}).</span>
            </p>
            <form method="post" action="{{ route('impersonation.stop') }}">
                @csrf
                <button type="submit" class="impersonation-banner-btn">
                    <x-icon name="logout" />
                    <span>Voltar para minha conta</span>
                </button>
            </form>
        </div>
    @endif
@endauth
