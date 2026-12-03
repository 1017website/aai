(() => {
    const picker = document.querySelector('[data-city-picker]');
    if (!picker) return;

    const label = picker.querySelector('label');
    const select = picker.querySelector('select');
    const search = picker.querySelector('[data-city-search]');
    const input = search.querySelector('input');
    const results = search.querySelector('[role="listbox"]');
    const empty = search.querySelector('[role="status"]');
    const cities = Array.from(select.options, option => option.value).filter(Boolean);
    const normalize = value => value.trim().toLocaleLowerCase('id');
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
        const matches = cities.filter(city => normalize(city).includes(query));
        results.replaceChildren(...matches.map((city, index) => {
            const option = document.createElement('li');
            option.id = `${results.id}-${index}`;
            option.setAttribute('role', 'option');
            option.setAttribute('aria-selected', 'false');
            option.textContent = city;
            return option;
        }));
        results.scrollTop = 0;
        results.hidden = matches.length === 0;
        empty.hidden = matches.length > 0;
        input.setAttribute('aria-expanded', String(matches.length > 0));
    }

    function choose(city) {
        select.value = city;
        input.value = city;
        input.setCustomValidity('');
        close();
    }

    input.addEventListener('focus', () => {
        if (select.value) input.select();
        showMatches(select.value ? '' : normalize(input.value));
    });
    input.addEventListener('click', () => {
        if (results.hidden && empty.hidden) showMatches(select.value ? '' : normalize(input.value));
    });
    input.addEventListener('input', () => {
        const query = normalize(input.value);
        select.value = cities.find(city => normalize(city) === query) ?? '';
        input.setCustomValidity(query && !select.value ? 'Pilih kota atau kabupaten dari hasil pencarian.' : '');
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
            if (results.hidden) showMatches(select.value ? '' : normalize(input.value));
            if (!results.children.length) return;
            const last = results.children.length - 1;
            const previous = active < 0 ? last : Math.max(active - 1, 0);
            setActive(event.key === 'ArrowDown' ? Math.min(active + 1, last) : previous);
        }
        if (event.key === 'Enter' && active >= 0) {
            event.preventDefault();
            choose(results.children[active].textContent);
        }
    });
    results.addEventListener('mousedown', event => event.preventDefault());
    results.addEventListener('click', event => {
        const option = event.target.closest('[role="option"]');
        if (option) choose(option.textContent);
    });
    select.form.addEventListener('reset', () => requestAnimationFrame(() => choose(select.value)));

    input.value = select.value;
    input.required = select.required;
    select.required = false;
    select.hidden = true;
    label.htmlFor = input.id;
    search.hidden = false;
})();
