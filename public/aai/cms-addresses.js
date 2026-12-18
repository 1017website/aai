(() => {
    const editor = document.querySelector('[data-cms-addresses]');
    if (!editor) return;

    const list = editor.querySelector('[data-address-list]');
    const add = editor.querySelector('[data-add-address]');
    const template = editor.querySelector('[data-address-template]');

    add.hidden = false;
    for (const button of list.querySelectorAll('[data-remove-address]')) {
        button.hidden = false;
    }

    add.addEventListener('click', () => {
        const row = template.content.firstElementChild.cloneNode(true);
        list.append(row);
        row.querySelector('textarea').focus();
    });

    list.addEventListener('click', event => {
        const button = event.target.closest('[data-remove-address]');
        if (!button) return;

        const row = button.closest('[data-address-row]');
        const adjacent = row.nextElementSibling || row.previousElementSibling;
        row.remove();
        (adjacent?.querySelector('textarea') || add).focus();
    });
})();
