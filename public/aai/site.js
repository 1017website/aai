(() => {
    const button = document.querySelector('.mobile-toggle');
    const nav = document.getElementById('navmain');
    if (!button || !nav) return;

    const wrap = button.closest('.navwrap');
    const path = button.querySelector('path');
    function setOpen(open) {
        nav.classList.toggle('open', open);
        button.setAttribute('aria-expanded', String(open));
        button.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
        path.setAttribute('d', open ? 'm6 6 12 12M18 6 6 18' : 'M3 6h18M3 12h18M3 18h18');
    }

    button.addEventListener('click', () => setOpen(!nav.classList.contains('open')));
    document.addEventListener('click', event => {
        if (!event.composedPath().includes(wrap)) setOpen(false);
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && nav.classList.contains('open')) {
            setOpen(false);
            button.focus();
        }
    });
})();
