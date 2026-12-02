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
    if (!preview) {
        try {
            if (sessionStorage.getItem(key) === 'collapsed') {
                dock.open = false;
                frame.removeAttribute('src');
            }
        } catch {
            // Browser storage only remembers the dock state during this tab session.
        }
    }

    dock.addEventListener('toggle', () => {
        if (dock.open && !frame.hasAttribute('src')) frame.src = url;
        if (!dock.open) frame.removeAttribute('src');
        if (!preview) {
            try {
                sessionStorage.setItem(key, dock.open ? 'expanded' : 'collapsed');
            } catch {
                // The player can still be opened or collapsed.
            }
        }
    });
})();
