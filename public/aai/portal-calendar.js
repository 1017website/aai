(() => {
    const longDate = new Intl.DateTimeFormat('id-ID', { dateStyle: 'long', timeZone: 'UTC' });
    const monthName = new Intl.DateTimeFormat('id-ID', { month: 'long', timeZone: 'UTC' });

    function dateAt(year, month, day = 1) {
        const date = new Date(0);
        date.setUTCFullYear(year, month, day);
        return date;
    }

    function moveMonth(date, step) {
        const year = date.getUTCFullYear();
        const month = date.getUTCMonth() + step;
        return dateAt(year, month, Math.min(date.getUTCDate(), dateAt(year, month + 1, 0).getUTCDate()));
    }

    for (const field of document.querySelectorAll('[data-portal-date]')) {
        const dialog = field.querySelector('dialog');
        if (typeof dialog.showModal !== 'function') continue;

        const input = field.querySelector('input[type="date"]');
        const trigger = field.querySelector('[data-date-trigger]');
        const value = field.querySelector('[data-date-value]');
        const error = field.querySelector('[data-date-error]');
        const close = dialog.querySelector('[data-date-close]');
        const previous = dialog.querySelector('[data-date-previous]');
        const next = dialog.querySelector('[data-date-next]');
        const month = dialog.querySelector('[data-date-month]');
        const year = dialog.querySelector('[data-date-year]');
        const days = dialog.querySelector('[data-date-days]');
        const hint = dialog.querySelector('[data-date-hint]');
        const min = new Date(input.min || '0001-01-01');
        const max = new Date(input.max || '9999-12-31');
        const now = new Date();
        const today = dateAt(now.getFullYear(), now.getMonth(), now.getDate());
        let current;
        let draftDate;

        for (let index = 0; index < 12; index++) {
            month.add(new Option(monthName.format(dateAt(2000, index)), String(index)));
        }

        function showValue() {
            value.textContent = input.value ? longDate.format(new Date(input.value)) : 'Pilih tanggal';
            if (input.validity.valid) {
                error.hidden = true;
                trigger.removeAttribute('aria-invalid');
            }
        }

        function showMonth(date, focusDay = false) {
            current = date < min ? min : date > max ? max : date;
            const y = current.getUTCFullYear();
            const m = current.getUTCMonth();
            const first = dateAt(y, m);
            const start = (first.getUTCDay() + 6) % 7;
            const total = dateAt(y, m + 1, 0).getUTCDate();
            const selected = draftDate?.getTime();
            const rows = document.createDocumentFragment();
            const monthCount = Math.ceil((start + total) / 7);

            year.value = String(y);
            month.value = String(m);
            for (const option of month.options) {
                const index = Number(option.value);
                option.disabled = dateAt(y, index + 1, 0) < min || dateAt(y, index) > max;
            }
            previous.disabled = first <= min;
            next.disabled = dateAt(y, m + 1) > max;
            hint.hidden = Boolean(draftDate);
            hint.textContent = input.value
                ? 'Hari sebelumnya tidak tersedia. Pilih hari untuk menyimpan perubahan.'
                : 'Pilih angka hari untuk menetapkan tanggal.';

            for (let week = 0; week < monthCount; week++) {
                const row = document.createElement('tr');
                for (let weekday = 0; weekday < 7; weekday++) {
                    const cell = row.insertCell();
                    const day = week * 7 + weekday - start + 1;
                    if (day < 1 || day > total) continue;

                    const dayDate = dateAt(y, m, day);
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.textContent = String(day);
                    button.dataset.day = dayDate.toISOString().slice(0, 10);
                    button.disabled = dayDate < min || dayDate > max;
                    button.tabIndex = dayDate.getTime() === current.getTime() ? 0 : -1;
                    button.setAttribute('aria-label', longDate.format(dayDate));
                    button.setAttribute('aria-pressed', String(dayDate.getTime() === selected));
                    if (dayDate.getTime() === today.getTime()) button.setAttribute('aria-current', 'date');
                    cell.append(button);
                }
                rows.append(row);
            }
            days.replaceChildren(rows);
            if (focusDay) days.querySelector('[tabindex="0"]')?.focus();
        }

        function changeMonthOrYear(y, m) {
            if (input.value) {
                const date = dateAt(y, m, new Date(input.value).getUTCDate());
                draftDate = date.getUTCMonth() === m && date >= min && date <= max ? date : null;
            }

            const months = (y - current.getUTCFullYear()) * 12 + m - current.getUTCMonth();
            showMonth(moveMonth(current, months));
        }

        function changeYear() {
            const entered = Number(year.value);
            if (!/^\d{1,4}$/.test(year.value) || entered < 1) {
                year.value = String(current.getUTCFullYear());
                return;
            }
            if (entered !== current.getUTCFullYear()) {
                changeMonthOrYear(entered, current.getUTCMonth());
            }
        }

        function saveDate(date) {
            if (input.value !== date) {
                input.value = date;
                input.dispatchEvent(new Event('change', { bubbles: true }));
            }
            dialog.close();
        }

        trigger.addEventListener('click', () => {
            draftDate = input.value ? new Date(input.value) : null;
            dialog.showModal();
            showMonth(draftDate ?? current ?? today, true);
        });
        close.addEventListener('pointerdown', event => {
            // Keep the calendar from moving if blurring the year field redraws it during the tap.
            if (document.activeElement === year) event.preventDefault();
        });
        close.addEventListener('click', () => {
            changeYear();
            if (draftDate) {
                saveDate(draftDate.toISOString().slice(0, 10));
            } else {
                dialog.close();
            }
        });
        dialog.querySelector('[data-date-clear]')?.addEventListener('click', () => {
            current = undefined;
            saveDate('');
        });
        dialog.addEventListener('close', () => trigger.focus());
        previous.addEventListener('click', () => showMonth(moveMonth(current, -1)));
        next.addEventListener('click', () => showMonth(moveMonth(current, 1)));
        month.addEventListener('change', () => changeMonthOrYear(current.getUTCFullYear(), Number(month.value)));
        year.addEventListener('change', changeYear);
        year.addEventListener('keydown', event => {
            if (event.key !== 'Enter') return;
            event.preventDefault();
            changeYear();
            days.querySelector('[tabindex="0"]')?.focus();
        });

        days.addEventListener('click', event => {
            const choice = event.target.closest('button[data-day]');
            if (!choice || choice.disabled) return;

            saveDate(choice.dataset.day);
        });
        days.addEventListener('keydown', event => {
            const button = event.target.closest('button[data-day]');
            if (!button) return;

            const date = new Date(button.dataset.day);
            const offset = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }[event.key];
            if (typeof offset === 'number') {
                date.setUTCDate(date.getUTCDate() + offset);
            } else if (event.key === 'PageUp' || event.key === 'PageDown') {
                date.setTime(moveMonth(date, event.key === 'PageUp' ? -1 : 1).getTime());
            } else {
                return;
            }
            event.preventDefault();
            showMonth(date, true);
        });

        input.addEventListener('change', showValue);
        input.addEventListener('invalid', event => {
            event.preventDefault();
            error.textContent = input.validity.valueMissing ? 'Pilih tanggal terlebih dahulu.' : 'Pilih tanggal dalam rentang yang tersedia.';
            error.hidden = false;
            trigger.setAttribute('aria-invalid', 'true');
            trigger.focus();
        });
        input.form.addEventListener('reset', () => {
            current = undefined;
            requestAnimationFrame(showValue);
        });
        showValue();
        input.hidden = true;
        trigger.hidden = false;
        field.querySelector('label').htmlFor = trigger.id;
    }
})();
