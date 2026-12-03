(() => {
    const forms = document.querySelectorAll('[data-member-form]');
    const fallback = 'Pengiriman gagal. Isian dan berkas pilihan masih tersedia. Silakan coba lagi.';
    const failureMessages = {
        401: 'Sesi Anda berakhir. Isian dan berkas pilihan masih tersedia di halaman ini.',
        413: 'Ukuran total unggahan terlalu besar. Ganti berkas yang terlalu besar dan kirim kembali.',
        419: 'Sesi Anda berakhir. Isian dan berkas pilihan masih tersedia di halaman ini.',
    };
    let sending = false;

    for (const form of forms) {
        const feedback = document.createElement('div');
        feedback.className = 'inline-note form-error';
        feedback.setAttribute('role', 'alert');
        feedback.tabIndex = -1;
        feedback.hidden = true;
        form.prepend(feedback);

        function showErrors(messages) {
            const list = document.createElement('ul');
            list.append(...messages.map(message => {
                const item = document.createElement('li');
                item.textContent = message;
                return item;
            }));
            feedback.replaceChildren(list);
            feedback.hidden = false;
            feedback.focus();
        }

        form.addEventListener('submit', async event => {
            event.preventDefault();
            if (sending) return;

            const buttons = document.querySelectorAll('[data-member-form] button[type="submit"]:enabled');
            sending = true;
            feedback.hidden = true;
            form.setAttribute('aria-busy', 'true');
            buttons.forEach(button => { button.disabled = true; });

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: { Accept: 'application/json' },
                    body: new FormData(form),
                });
                const result = await response.json().catch(() => null);
                if (response.ok && result?.redirect) {
                    window.location.assign(result.redirect);
                    return;
                }

                if (response.status === 422 && result?.errors) {
                    const messages = Object.values(result.errors).flat().filter(message => typeof message === 'string');
                    showErrors(messages.length ? messages : [fallback]);
                } else {
                    const conflict = response.status === 409 ? result?.message : null;
                    showErrors([failureMessages[response.status] ?? conflict ?? fallback]);
                }
            } catch {
                showErrors([fallback]);
            } finally {
                sending = false;
                form.removeAttribute('aria-busy');
                buttons.forEach(button => { button.disabled = false; });
            }
        });
    }
})();
