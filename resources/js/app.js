document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    form.querySelectorAll('button[data-cegah-ganda]').forEach((button) => {
        if (!(button instanceof HTMLButtonElement)) {
            return;
        }

        if (!button.dataset.teksAwal) {
            button.dataset.teksAwal = button.textContent ?? '';
        }

        button.disabled = true;
        button.textContent = document.documentElement.dataset.teksMemproses;
    });
}, true);

window.addEventListener('pageshow', () => {
    document.querySelectorAll('button[data-cegah-ganda]').forEach((button) => {
        if (!(button instanceof HTMLButtonElement)) {
            return;
        }

        if (button.dataset.teksAwal !== undefined) {
            button.textContent = button.dataset.teksAwal;
        }

        button.disabled = false;
    });
});