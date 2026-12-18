(() => {
    const key = 'course-commons-theme';
    let saved = null;
    try { saved = localStorage.getItem(key); } catch {}
    const systemDark = window.matchMedia?.('(prefers-color-scheme: dark)').matches;
    const apply = theme => {
        document.documentElement.dataset.theme = theme;
        const button = document.querySelector('.theme-toggle');
        if (button) {
            const dark = theme === 'dark';
            button.setAttribute('aria-label', `Switch to ${dark ? 'light' : 'dark'} mode`);
            button.title = `Switch to ${dark ? 'light' : 'dark'} mode`;
            button.querySelector('.theme-icon').textContent = dark ? '☀' : '☾';
            button.querySelector('.theme-label').textContent = dark ? 'Light mode' : 'Dark mode';
        }
    };
    apply(saved === 'dark' || (saved !== 'light' && systemDark) ? 'dark' : 'light');
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelector('.theme-toggle')?.addEventListener('click', () => {
            const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
            apply(next);
            try { localStorage.setItem(key, next); } catch {}
        });
    });
})();
