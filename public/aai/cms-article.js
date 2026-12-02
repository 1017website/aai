(() => {
    const parts = document.querySelector('[data-article-parts]');
    const add = document.querySelector('[data-add-part]');
    const template = document.querySelector('#cms-article-part');
    if (!parts || !add || !template) return;

    let index = parts.children.length;
    function updateButtons() {
        add.hidden = parts.children.length >= 20;
        for (const button of parts.querySelectorAll('[data-remove-part]')) {
            button.hidden = parts.children.length === 1;
        }
    }

    add.addEventListener('click', () => {
        const part = template.content.firstElementChild.cloneNode(true);
        for (const field of part.querySelectorAll('[data-part-field]')) {
            field.name = 'sections[' + index + '][' + field.dataset.partField + ']';
        }
        index++;
        parts.append(part);
        updateButtons();
        part.querySelector('input').focus();
    });

    parts.addEventListener('click', event => {
        const button = event.target.closest('[data-remove-part]');
        if (!button || parts.children.length === 1) return;
        const part = button.closest('[data-article-part]');
        const adjacent = part.nextElementSibling || part.previousElementSibling;
        part.remove();
        updateButtons();
        adjacent.querySelector('input').focus();
    });

    updateButtons();
})();
