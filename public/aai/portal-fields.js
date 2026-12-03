(() => {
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
