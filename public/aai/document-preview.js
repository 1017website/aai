(() => {
    const popup = document.querySelector('#document-preview');
    if (!popup || typeof popup.showModal !== 'function') return;

    const title = popup.querySelector('h2');
    const body = popup.querySelector('[data-document-content]');
    const openLink = popup.querySelector('[data-document-open]');
    const download = popup.querySelector('[data-document-download]');
    let pending;
    let opener;

    function message(text) {
        const status = document.createElement('p');
        status.className = 'file-dialog-message';
        status.setAttribute('role', 'status');
        status.textContent = text;
        body.replaceChildren(status);
        return status;
    }

    document.addEventListener('click', async event => {
        const link = event.target.closest('a[data-document-preview]');
        if (!link || event.defaultPrevented || event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

        event.preventDefault();
        const controller = new AbortController();
        pending?.abort();
        pending = controller;
        opener = link;
        title.textContent = 'Pratinjau berkas';
        openLink.hidden = download.hidden = true;
        message('Memuat pratinjau…');
        if (!popup.open) popup.showModal();

        try {
            const response = await fetch(link.href, {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
                cache: 'no-store',
            });
            if (!response.ok || response.redirected) throw new Error('Preview unavailable');
            const file = await response.json();
            if (controller.signal.aborted || !popup.open) return;

            title.textContent = file.title;
            if (file.isPdf) {
                const preview = document.createElement('iframe');
                preview.title = file.title;
                preview.src = file.previewUrl;
                body.replaceChildren(preview);
            } else {
                const preview = document.createElement('img');
                preview.alt = file.title;
                preview.addEventListener('error', () => {
                    if (!controller.signal.aborted) message('Gambar tidak dapat dimuat. Coba buka berkas di tab baru.');
                });
                preview.src = file.previewUrl;
                body.replaceChildren(preview);
            }
            openLink.href = file.previewUrl;
            download.href = file.downloadUrl;
            openLink.hidden = download.hidden = false;
        } catch {
            if (controller.signal.aborted || !popup.open) return;
            const status = message('Pratinjau tidak bisa dimuat. ');
            const fallback = document.createElement('a');
            fallback.className = 'textlink';
            fallback.href = link.href;
            fallback.textContent = 'Buka halaman berkas';
            status.append(fallback);
        }
    });

    popup.addEventListener('click', event => {
        if (event.target !== popup) return;

        const box = popup.getBoundingClientRect();
        if (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom) {
            popup.close();
        }
    });

    popup.addEventListener('close', () => {
        if (popup.open) return;
        pending?.abort();
        body.replaceChildren();
        opener?.focus();
    });
})();
