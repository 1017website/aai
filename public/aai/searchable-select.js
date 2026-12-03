(() => {
    const normalize = value => value.trim().toLocaleLowerCase('id');

    for (const picker of document.querySelectorAll('[data-searchable-select]')) {
        const label = picker.querySelector('label');
        const select = picker.querySelector('select');
        const search = picker.querySelector('[data-select-search]');
        const input = search.querySelector('input');
        const results = search.querySelector('[role="listbox"]');
        const empty = search.querySelector('[role="status"]');
        const options = Array.from(select.options).filter(option => !option.disabled && (option.value !== '' || !select.required));
        if (!options.length) continue;

        const emptyIndex = options.find(option => option.value === '')?.index ?? -1;
        let active = -1;

        function setActive(index) {
            results.children[active]?.setAttribute('aria-selected', 'false');
            active = index;
            const option = results.children[active];
            if (option) {
                input.setAttribute('aria-activedescendant', option.id);
                option.setAttribute('aria-selected', 'true');
                option.scrollIntoView({ block: 'nearest' });
            } else {
                input.removeAttribute('aria-activedescendant');
            }
        }

        function close() {
            setActive(-1);
            results.hidden = true;
            empty.hidden = true;
            input.setAttribute('aria-expanded', 'false');
        }

        function showMatches(query) {
            setActive(-1);
            const matches = options.filter(option => normalize(option.label).includes(query));
            results.replaceChildren(...matches.map(option => {
                const item = document.createElement('li');
                item.id = `${results.id}-${option.index}`;
                item.dataset.option = String(option.index);
                item.setAttribute('role', 'option');
                item.setAttribute('aria-selected', 'false');
                item.textContent = option.label;
                return item;
            }));
            results.scrollTop = 0;
            results.hidden = matches.length === 0;
            empty.hidden = matches.length > 0;
            input.setAttribute('aria-expanded', String(matches.length > 0));
        }

        function choose(index) {
            select.selectedIndex = index;
            const option = select.selectedOptions[0];
            input.value = options.includes(option) ? option.label : '';
            input.setCustomValidity('');
            close();
        }

        function open() {
            showMatches(select.selectedIndex < 0 ? normalize(input.value) : '');
        }

        input.addEventListener('focus', () => {
            if (select.selectedIndex >= 0) input.select();
            open();
        });
        input.addEventListener('click', () => {
            if (results.hidden && empty.hidden) open();
        });
        input.addEventListener('input', () => {
            const query = normalize(input.value);
            const exact = options.filter(option => normalize(option.label) === query);
            const exactIndex = exact.length === 1 ? exact[0].index : -1;
            select.selectedIndex = query ? exactIndex : emptyIndex;
            input.setCustomValidity(query && select.selectedIndex < 0 ? 'Pilih salah satu hasil pencarian.' : '');
            showMatches(query);
        });
        input.addEventListener('blur', close);
        input.addEventListener('keydown', event => {
            if (event.key === 'Escape' && (!results.hidden || !empty.hidden)) {
                event.preventDefault();
                close();
            }
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                if (results.hidden) open();
                if (!results.children.length) return;
                const last = results.children.length - 1;
                const previous = active < 0 ? last : Math.max(active - 1, 0);
                setActive(event.key === 'ArrowDown' ? Math.min(active + 1, last) : previous);
            }
            if (event.key === 'Enter' && active >= 0) {
                event.preventDefault();
                choose(Number(results.children[active].dataset.option));
            }
        });
        results.addEventListener('mousedown', event => event.preventDefault());
        results.addEventListener('click', event => {
            const option = event.target.closest('[data-option]');
            if (option) choose(Number(option.dataset.option));
        });
        select.form.addEventListener('reset', () => requestAnimationFrame(() => choose(select.selectedIndex)));

        choose(select.selectedIndex);
        input.required = select.required || emptyIndex < 0;
        select.required = false;
        select.hidden = true;
        label.htmlFor = input.id;
        search.hidden = false;
    }
})();
