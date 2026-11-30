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

document.addEventListener('DOMContentLoaded', () => {
    const tombol = document.querySelector('#tombol-ocr');
    const foto = document.querySelector('#foto');
    const jenis = document.querySelector('#jenis_dokumen');
    const status = document.querySelector('#status-ocr');
    const form = document.querySelector('#form-pendataan-otomatis');

    if (!(tombol instanceof HTMLButtonElement)
        || !(foto instanceof HTMLInputElement)
        || !(jenis instanceof HTMLSelectElement)
        || !(status instanceof HTMLElement)
        || !(form instanceof HTMLFormElement)
    ) {
        return;
    }

    tombol.addEventListener('click', async () => {
        if (!(foto.files instanceof FileList) || foto.files.length !== 1) {
            status.textContent = 'Pilih foto dokumen terlebih dahulu.';
            return;
        }

        if (!jenis.value) {
            status.textContent = 'Pilih jenis dokumen terlebih dahulu.';
            jenis.focus();
            return;
        }

        tombol.disabled = true;
        status.textContent = 'Memproses dokumen…';

        const multipart = new FormData();
        multipart.append('foto', foto.files[0]);
        multipart.append('jenis_dokumen', jenis.value);

        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const response = await fetch('/ocr/ekstrak', {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf ?? '',
                },
                body: multipart,
                credentials: 'same-origin',
            });
            const payload = await response.json();

            if (!response.ok) {
                const pesan = payload.errors?.foto?.[0] ?? payload.message ?? 'Foto tidak dapat diproses.';
                status.textContent = pesan;
                return;
            }

            const saran = payload.saran ?? {};

            for (const [nama, nilai] of Object.entries(saran)) {
                const input = form.elements.namedItem(nama);

                if (nilai !== null
                    && (input instanceof HTMLInputElement || input instanceof HTMLSelectElement || input instanceof HTMLTextAreaElement)
                ) {
                    input.value = nilai;
                }
            }

            status.textContent = payload.pesan;
        } catch {
            status.textContent = 'Pembacaan otomatis tidak dapat dihubungi. Silakan isi data secara manual.';
        } finally {
            tombol.disabled = false;
        }
    });
});