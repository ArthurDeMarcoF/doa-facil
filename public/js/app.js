if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js').catch((error) => {
        console.warn('Não foi possível ativar o acesso offline.', error);
    });
}

const installButton = document.querySelector('[data-install-app]');

if (installButton) {
    let installPrompt;

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        installPrompt = event;
        installButton.hidden = false;
    });

    installButton.addEventListener('click', () => {
        const prompt = installPrompt;
        installPrompt = null;
        installButton.hidden = true;
        prompt?.prompt();
    });

    window.addEventListener('appinstalled', () => {
        installPrompt = null;
        installButton.hidden = true;
    });
}

document.addEventListener('DOMContentLoaded', () => {
    const setupToggle = (buttonSelector, targetId) => {
        const button = document.querySelector(buttonSelector);
        const target = document.getElementById(targetId);

        if (!button || !target) {
            return;
        }

        button.addEventListener('click', () => {
            const isOpen = target.classList.toggle('is-open');
            button.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    };

    setupToggle('[data-sidebar-toggle]', 'admin-sidebar');
    setupToggle('[data-nav-toggle]', 'public-nav');

    const interactiveSelector = 'a, button, input, select, textarea, label, form';

    document.querySelectorAll('tr[data-href]').forEach((row) => {
        row.addEventListener('click', (event) => {
            if (event.target.closest(interactiveSelector)) {
                return;
            }

            window.location.assign(row.dataset.href);
        });

        row.addEventListener('keydown', (event) => {
            if ((event.key === 'Enter' || event.key === ' ') && !event.target.closest(interactiveSelector)) {
                event.preventDefault();
                window.location.assign(row.dataset.href);
            }
        });
    });
});
