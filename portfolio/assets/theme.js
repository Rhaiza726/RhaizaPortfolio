(() => {
    const root = document.documentElement;
    const system = matchMedia('(prefers-color-scheme: dark)');
    const key = 'rhaiweb-theme';
    const saved = () => {
        try { return localStorage.getItem(key); } catch { return null; }
    };
    const apply = () => {
        const theme = saved() || root.dataset.defaultTheme;
        root.dataset.theme = ['light', 'dark'].includes(theme) ? theme : (system.matches ? 'dark' : 'light');
        document.querySelectorAll('.theme-toggle').forEach(button => {
            button.setAttribute('aria-pressed', String(root.dataset.theme === 'dark'));
        });
    };
    apply();
    system.addEventListener('change', apply);
    document.addEventListener('DOMContentLoaded', () => {
        apply();
        document.querySelectorAll('.theme-toggle').forEach(button => {
            button.addEventListener('click', () => {
                const next = root.dataset.theme === 'dark' ? 'light' : 'dark';
                try { localStorage.setItem(key, next); } catch {}
                root.dataset.theme = next;
                button.setAttribute('aria-pressed', String(next === 'dark'));
            });
        });
    });
})();
