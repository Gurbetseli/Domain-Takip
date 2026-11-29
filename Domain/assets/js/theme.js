(() => {
    const key = 'gurbetselis-theme';
    const stored = (() => {
        try { return localStorage.getItem(key); } catch { return null; }
    })();
    const initial = stored === 'dark' || stored === 'light'
        ? stored
        : (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');

    const apply = (theme) => {
        document.documentElement.dataset.theme = theme;
        try { localStorage.setItem(key, theme); } catch { /* storage may be disabled */ }
        const dark = theme === 'dark';
        document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
            button.setAttribute('aria-label', dark ? 'Gündüz temasına geç' : 'Gece temasına geç');
            button.setAttribute('aria-pressed', String(dark));
            const icon = button.querySelector('i');
            if (icon) icon.className = dark ? 'fas fa-sun' : 'fas fa-moon';
            const label = button.querySelector('span');
            if (label) label.textContent = dark ? 'Gündüz' : 'Gece';
        });
    };

    apply(initial);
    let buttons = [...document.querySelectorAll('[data-theme-toggle]')];
    if (buttons.length === 0) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'theme-toggle';
        button.dataset.themeToggle = '';
        button.innerHTML = '<i class="fas fa-moon" aria-hidden="true"></i><span>Gece</span>';
        const host = document.querySelector('.user-menu') || document.querySelector('.login-box');
        if (host) host.append(button);
        buttons = [button];
    }
    buttons.forEach((button) => button.addEventListener('click', () => apply(document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark')));
    apply(document.documentElement.dataset.theme || initial);
})();
