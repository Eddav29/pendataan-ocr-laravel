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
    const tombol = document.querySelector('#tombol-ocr-anggota');
    const foto = document.querySelector('#foto-anggota');
    const jenis = document.querySelector('#jenis-dokumen-anggota');
    const status = document.querySelector('#status-ocr-anggota');
    const form = document.querySelector('#form-tambah-anggota');

    if (!(tombol instanceof HTMLButtonElement)
        || !(foto instanceof HTMLInputElement)
        || !(jenis instanceof HTMLSelectElement)
        || !(status instanceof HTMLElement)
        || !(form instanceof HTMLFormElement)
    ) {
        return;
    }

    const fieldNim = form.querySelector('#field-nim');
    const fieldJurusan = form.querySelector('#field-jurusan');
    const fieldNomorSim = form.querySelector('#field-nomor-sim');
    const fieldGolonganDarah = form.querySelector('#field-golongan-darah');
    const fieldKewarganegaraan = form.querySelector('#field-kewarganegaraan');
    const aturFieldDokumen = () => {
        const adalahKtm = jenis.value === 'KTM';
        const adalahSim = jenis.value === 'SIM';
        const adalahKtp = jenis.value === 'KTP';
        [fieldNim, fieldJurusan].forEach((element) => {
            if (element instanceof HTMLElement) element.hidden = !adalahKtm;
        });
        if (fieldNomorSim instanceof HTMLElement) fieldNomorSim.hidden = !adalahSim;
        [fieldGolonganDarah, fieldKewarganegaraan].forEach((element) => {
            if (element instanceof HTMLElement) element.hidden = adalahKtm;
        });
        if (!adalahKtm) {
            const nim = form.elements.namedItem('nim');
            if (nim instanceof HTMLInputElement) nim.value = '';
            const jurusan = form.elements.namedItem('jurusan');
            if (jurusan instanceof HTMLInputElement) jurusan.value = '';
        }
        if (!adalahSim) {
            const nomorSim = form.elements.namedItem('nomor_sim');
            if (nomorSim instanceof HTMLInputElement) nomorSim.value = '';
        }
        if (adalahKtm) {
            const golongan = form.elements.namedItem('golongan_darah');
            if (golongan instanceof HTMLSelectElement) golongan.value = '';
            const kewarganegaraan = form.elements.namedItem('kewarganegaraan');
            if (kewarganegaraan instanceof HTMLSelectElement) kewarganegaraan.value = '';
        }
    };
    jenis.addEventListener('change', aturFieldDokumen);
    aturFieldDokumen();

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
                status.textContent = payload.errors?.foto?.[0] ?? payload.message ?? 'Foto tidak dapat diproses.';
                return;
            }

            for (const [nama, nilai] of Object.entries(payload.saran ?? {})) {
                const input = form.elements.namedItem(nama);
                if (nilai !== null
                    && (input instanceof HTMLInputElement || input instanceof HTMLSelectElement || input instanceof HTMLTextAreaElement)
                ) {
                    input.value = nilai;
                }
            }
            status.textContent = payload.pesan;
        } catch {
            status.textContent = 'Pembacaan otomatis tidak tersedia. Silakan isi data secara manual.';
        } finally {
            tombol.disabled = false;
        }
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

    const fieldNim = form.querySelector('#field-nim');
    const fieldJurusan = form.querySelector('#field-jurusan');
    const fieldNomorSim = form.querySelector('#field-nomor-sim');
    const fieldGolonganSim = form.querySelector('#field-golongan-sim');
    const fieldKampus = form.querySelector('#field-kampus');
    const fieldAlamatKtp = form.querySelector('#field-alamat-ktp');
    const fieldGolonganDarah = form.querySelector('#field-golongan-darah');
    const fieldKewarganegaraan = form.querySelector('#field-kewarganegaraan');
    const aturFieldDokumen = () => {
        const adalahKtp = jenis.value === 'KTP';
        const adalahSim = jenis.value === 'SIM';
        const adalahKtm = jenis.value === 'KTM';
        [fieldNim, fieldJurusan, fieldKampus].forEach((element) => {
            if (element instanceof HTMLElement) element.hidden = !adalahKtm;
        });
        [fieldNomorSim, fieldGolonganSim].forEach((element) => {
            if (element instanceof HTMLElement) element.hidden = !adalahSim;
        });
        if (fieldAlamatKtp instanceof HTMLElement) fieldAlamatKtp.hidden = !adalahKtp;
        if (fieldGolonganDarah instanceof HTMLElement) fieldGolonganDarah.hidden = !(adalahKtp || adalahSim);
        if (fieldKewarganegaraan instanceof HTMLElement) fieldKewarganegaraan.hidden = !adalahKtp;
    };
    jenis.addEventListener('change', aturFieldDokumen);
    aturFieldDokumen();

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

document.addEventListener('DOMContentLoaded', () => {
    const publicToggle = document.querySelector('[data-nav-toggle]');
    const publicDrawer = document.querySelector('[data-nav-drawer]');

    if (publicToggle instanceof HTMLButtonElement && publicDrawer instanceof HTMLElement) {
        const setPublicNav = (open) => {
            publicDrawer.hidden = !open;
            publicToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        };

        publicToggle.addEventListener('click', () => {
            setPublicNav(publicDrawer.hidden);
        });

        publicDrawer.querySelectorAll('[data-nav-close]').forEach((el) => {
            el.addEventListener('click', () => setPublicNav(false));
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !publicDrawer.hidden) {
                setPublicNav(false);
                publicToggle.focus();
            }
        });
    }

    const sidebar = document.querySelector('[data-sidebar]');
    const sidebarToggle = document.querySelector('[data-sidebar-toggle]');

    if (sidebar instanceof HTMLElement && sidebarToggle instanceof HTMLButtonElement) {
        const chevron = sidebar.querySelector('[data-sidebar-chevron]');
        const labels = sidebar.querySelectorAll('[data-sidebar-label]');

        const applyCollapsed = (collapsed) => {
            sidebar.dataset.collapsed = collapsed ? 'true' : 'false';
            sidebar.classList.toggle('lg:w-64', !collapsed);
            sidebar.classList.toggle('lg:w-20', collapsed);
            sidebarToggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');

            if (chevron instanceof SVGElement) {
                chevron.classList.toggle('rotate-180', collapsed);
            }

            labels.forEach((label) => {
                label.classList.toggle('lg:hidden', collapsed);
            });
        };

        sidebarToggle.addEventListener('click', () => {
            const next = sidebar.dataset.collapsed !== 'true';
            applyCollapsed(next);
        });
    }

    const moreToggle = document.querySelector('[data-more-toggle]');
    const moreDrawer = document.querySelector('[data-more-drawer]');

    if (moreToggle instanceof HTMLButtonElement && moreDrawer instanceof HTMLElement) {
        const setMoreDrawer = (open) => {
            moreDrawer.hidden = !open;
            moreToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        };

        moreToggle.addEventListener('click', () => {
            setMoreDrawer(moreDrawer.hidden);
        });

        moreDrawer.querySelectorAll('[data-more-close]').forEach((el) => {
            el.addEventListener('click', () => setMoreDrawer(false));
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !moreDrawer.hidden) {
                setMoreDrawer(false);
                moreToggle.focus();
            }
        });
    }
});