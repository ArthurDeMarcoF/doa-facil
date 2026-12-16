{{-- Opção discreta de instalação. Fica oculta até o app.js confirmar que a instalação é possível e que
     a página não roda em modo standalone. No Android/Chrome usa o prompt nativo; no iOS abre as instruções. --}}
<div class="install-app" data-install-app hidden>
    <button type="button" class="btn btn-outline btn-sm install-app-btn" data-install-trigger>
        <x-icon name="download" />
        <span>Instalar aplicativo</span>
    </button>

    <dialog class="modal-dialog" data-install-dialog aria-labelledby="install-dialog-title">
        <div class="modal-surface">
            <header class="modal-header">
                <h2 class="modal-title" id="install-dialog-title">Instalar o DoaFácil</h2>
                <button type="button" class="modal-close-btn" data-install-close aria-label="Fechar">
                    <x-icon name="x" />
                </button>
            </header>
            <div class="modal-body">
                <p class="install-steps-intro">No iPhone e no iPad, a instalação é feita pelo Safari:</p>
                <ol class="install-steps">
                    <li>Toque no botão <strong>Compartilhar</strong> (quadrado com uma seta para cima) na barra do Safari.</li>
                    <li>Role o menu e escolha <strong>Adicionar à Tela de Início</strong>.</li>
                    <li>Confirme em <strong>Adicionar</strong> e abra o <strong>DoaFácil</strong> pelo novo ícone.</li>
                </ol>
                <p class="form-help">Se você estiver em outro navegador, abra este endereço no Safari para instalar.</p>
            </div>
            <footer class="modal-footer">
                <button type="button" class="btn btn-primary" data-install-close autofocus>Entendi</button>
            </footer>
        </div>
    </dialog>
</div>
