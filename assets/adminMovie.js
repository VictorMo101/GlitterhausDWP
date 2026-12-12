document.querySelectorAll('[data-movie-genre-picker]').forEach((picker) => {
    const select = picker.querySelector('[data-genre-select]');
    const selectedGenres = picker.querySelector('[data-selected-genres]');

    // Updates or performs the update options browser interaction.
    const updateOptions = () => {
        const selectedIds = new Set(
            Array.from(selectedGenres.querySelectorAll('input[name="genreIds[]"]'))
                .map((input) => input.value)
        );

        Array.from(select.options).forEach((option) => {
            if (option.value !== '') {
                option.disabled = selectedIds.has(option.value);
                option.hidden = selectedIds.has(option.value);
            }
        });
    };

    select.addEventListener('change', () => {
        const option = select.options[select.selectedIndex];
        if (!option || option.value === '') {
            return;
        }

        const chip = document.createElement('span');
        chip.className = 'movie-genre-chip-wrap';
        chip.setAttribute('data-genre-chip', '');

        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'genreIds[]';
        input.value = option.value;

        const button = document.createElement('button');
        button.className = 'movie-genre-chip';
        button.type = 'button';
        button.setAttribute('data-remove-genre', '');
        button.setAttribute('aria-label', `Remove ${option.textContent.trim()}`);
        button.textContent = option.textContent.trim();

        const removeIcon = document.createElement('span');
        removeIcon.setAttribute('aria-hidden', 'true');
        removeIcon.innerHTML = '&times;';
        button.appendChild(removeIcon);

        chip.append(input, button);
        selectedGenres.appendChild(chip);
        select.value = '';
        updateOptions();
    });

    selectedGenres.addEventListener('click', (event) => {
        const button = event.target.closest('[data-remove-genre]');
        if (!button) {
            return;
        }

        button.closest('[data-genre-chip]').remove();
        updateOptions();
    });

    updateOptions();
});
