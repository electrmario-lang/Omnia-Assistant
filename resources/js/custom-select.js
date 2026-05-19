function closeAllCustomSelects(except = null) {
    document.querySelectorAll('[data-custom-select]').forEach((select) => {
        if (except && select === except) {
            return;
        }

        const menu = select.querySelector('[data-custom-select-menu]');
        const arrow = select.querySelector('[data-custom-select-arrow]');

        menu?.classList.add('hidden');
        arrow?.classList.remove('rotate-180');
    });
}

function refreshSelectedMarks(select, selectedValue) {
    select.querySelectorAll('[data-custom-select-option]').forEach((option) => {
        const oldMark = option.querySelector('[data-custom-select-check]');

        if (oldMark) {
            oldMark.remove();
        }

        const optionValue = option.dataset.value ?? '';

        if (optionValue === selectedValue) {
            const mark = document.createElement('span');
            mark.dataset.customSelectCheck = 'true';
            mark.className = 'text-cyan-300';
            mark.textContent = '✓';

            option.appendChild(mark);
        }
    });
}

document.addEventListener('click', function (event) {
    const button = event.target.closest('[data-custom-select-button]');
    const option = event.target.closest('[data-custom-select-option]');

    if (button) {
        const select = button.closest('[data-custom-select]');
        const menu = select?.querySelector('[data-custom-select-menu]');
        const arrow = select?.querySelector('[data-custom-select-arrow]');

        if (!select || !menu) {
            return;
        }

        const isOpen = !menu.classList.contains('hidden');

        closeAllCustomSelects(select);

        menu.classList.toggle('hidden', isOpen);
        arrow?.classList.toggle('rotate-180', !isOpen);

        return;
    }

    if (option) {
        const select = option.closest('[data-custom-select]');
        const input = select?.querySelector('[data-custom-select-input]');
        const label = select?.querySelector('[data-custom-select-label]');
        const menu = select?.querySelector('[data-custom-select-menu]');
        const arrow = select?.querySelector('[data-custom-select-arrow]');

        if (!select) {
            return;
        }

        const value = option.dataset.value ?? '';
        const textElement = option.querySelector('span:first-child');
        const text = textElement?.textContent?.trim() || 'Tutti';

        if (input) {
            input.value = value;
        }

        if (label) {
            label.textContent = text;
        }

        refreshSelectedMarks(select, value);

        menu?.classList.add('hidden');
        arrow?.classList.remove('rotate-180');

        return;
    }

    if (!event.target.closest('[data-custom-select]')) {
        closeAllCustomSelects();
    }
});

document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
        closeAllCustomSelects();
    }
});