(() => {
    const dialog = document.getElementById('site-announcement');
    if (dialog && typeof dialog.showModal === 'function') {
        const open = () => {
            if (!dialog.open) dialog.showModal();
        };
        document.querySelector('[data-reopen-announcement]')?.addEventListener('click', open);

        const key = 'aai:announcement';
        const token = dialog.dataset.announcementKey;
        let dismissed = false;
        if (!dialog.hasAttribute('data-announcement-preview')) {
            try {
                dismissed = sessionStorage.getItem(key) === token;
                if (!dismissed) sessionStorage.setItem(key, token);
            } catch {
                // The dismiss button still works when browser storage is unavailable.
            }
        }
        if (!dismissed) open();
    }

    const dock = document.querySelector('[data-live-key]');
    const frame = dock?.querySelector('iframe');
    if (!dock || !frame) return;

    const url = frame.getAttribute('src');
    const key = 'aai:live-dock:' + dock.dataset.liveKey;
    const preview = dock.hasAttribute('data-live-preview');
    let savedState = null;
    if (!preview) {
        try {
            savedState = sessionStorage.getItem(key);
        } catch {
            // Storage is optional. The viewport still controls the initial state.
        }
    }
    const compact = window.matchMedia('(max-width: 520px)');
    dock.open = preview || (savedState === null ? !compact.matches : savedState === 'expanded');

    function syncPlayer() {
        if (dock.open && !frame.hasAttribute('src')) frame.src = url;
        if (!dock.open) frame.removeAttribute('src');
    }

    syncPlayer();
    let changedByVisitor = false;
    dock.querySelector('summary').addEventListener('click', () => {
        changedByVisitor = true;
    });
    dock.addEventListener('toggle', () => {
        syncPlayer();
        if (!preview && changedByVisitor) {
            changedByVisitor = false;
            savedState = dock.open ? 'expanded' : 'collapsed';
            try {
                sessionStorage.setItem(key, savedState);
            } catch {
                // The player can still be opened or collapsed.
            }
        }
    });
    compact.addEventListener('change', event => {
        if (!preview && savedState === null) {
            dock.open = !event.matches;
            syncPlayer();
        }
    });
})();
