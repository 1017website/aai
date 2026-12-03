(() => {
    const dateFormat = new Intl.DateTimeFormat('id-ID', { dateStyle: 'long', timeZone: 'UTC' });

    document.querySelectorAll('[data-portal-date]').forEach(field => {
        const input = field.querySelector('input');
        if (input.type !== 'date') return;

        const face = field.querySelector('.portal-date-face');
        const value = face.querySelector('[data-portal-date-value]');
        function update() {
            const date = input.valueAsDate;
            value.textContent = date ? dateFormat.format(date) : 'Pilih tanggal';
        }

        input.addEventListener('input', update);
        input.addEventListener('change', update);
        input.form.addEventListener('reset', () => requestAnimationFrame(update));
        update();
        field.setAttribute('data-portal-date-ready', '');
        face.hidden = false;
    });

    document.querySelectorAll('[data-portal-file]').forEach(field => {
        const input = field.querySelector('input');
        const face = field.querySelector('.portal-file-face');
        const value = face.querySelector('[data-portal-file-name]');
        function update() {
            const filename = input.files[0]?.name;
            value.textContent = filename ?? 'Belum ada berkas';
            value.title = filename ?? '';
        }

        input.addEventListener('change', update);
        input.form.addEventListener('reset', () => requestAnimationFrame(update));
        update();
        field.setAttribute('data-portal-file-ready', '');
        face.hidden = false;
    });
})();
