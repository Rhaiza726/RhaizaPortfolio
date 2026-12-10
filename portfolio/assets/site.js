window.lucide?.createIcons();

const menu = document.querySelector('.menu-toggle');
const navigation = document.querySelector('#site-nav');
if (menu && navigation) {
    const openMenu = open => {
        menu.setAttribute('aria-expanded', String(open));
        navigation.classList.toggle('open', open);
    };
    menu.addEventListener('click', () => openMenu(menu.getAttribute('aria-expanded') === 'false'));
    navigation.addEventListener('click', event => {
        if (event.target.closest('a')) openMenu(false);
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && menu.getAttribute('aria-expanded') === 'true') {
            openMenu(false);
            menu.focus();
        }
    });
}

const backTop = document.querySelector('.back-top');
if (backTop) {
    const update = () => { backTop.hidden = scrollY < 480; };
    addEventListener('scroll', update, { passive: true });
    update();
}

const motion = matchMedia('(prefers-reduced-motion: reduce)');
const role = document.querySelector('[data-roles]');
if (role) {
    const roles = role.dataset.roles.split('|').map(text => text.trim()).filter(Boolean);
    let index = 0;
    if (roles.length > 1) {
        setInterval(() => {
            if (motion.matches || document.hidden) return;
            role.textContent = roles[++index % roles.length];
            role.animate([{ opacity: 0.3, transform: 'translateY(5px)' }, { opacity: 1, transform: 'none' }], { duration: 330 });
        }, 3800);
    }
}
if (!motion.matches && 'IntersectionObserver' in window) {
    const observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('arrive');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1 });
    document.querySelectorAll('.reveal').forEach(item => observer.observe(item));
}

const copy = document.querySelector('.copy-email');
copy?.addEventListener('click', async () => {
    const status = document.querySelector('#copy-status');
    try {
        await navigator.clipboard.writeText(copy.dataset.email);
        status.textContent = 'Email copied.';
    } catch {
        status.textContent = 'Select the email address to copy it.';
    }
});

document.querySelectorAll('form[data-confirm]').forEach(form => {
    form.addEventListener('submit', event => {
        if (!confirm(form.dataset.confirm)) event.preventDefault();
    });
});
