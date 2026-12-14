import './datatables';
import './combobox';

const buatPemutar = () => {
    const spinner = document.createElement('span');
    spinner.className = 'ml-2 inline-block size-4 animate-spin rounded-full border-2 border-current border-t-transparent align-[-0.15em]';
    spinner.setAttribute('aria-hidden', 'true');
    return spinner;
};

const setLoadingTombol = (button, loading, label = document.documentElement.dataset.teksMemproses ?? 'Memproses…') => {
    if (!(button instanceof HTMLButtonElement)) return;

    if (loading) {
        if (button.dataset.teksAwal === undefined) button.dataset.teksAwal = button.textContent?.trim() ?? '';
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        button.classList.add('cursor-wait', 'opacity-75');
        button.textContent = label;
        button.append(buatPemutar());
    } else {
        button.disabled = false;
        button.removeAttribute('aria-busy');
        button.classList.remove('cursor-wait', 'opacity-75');
        button.textContent = button.dataset.teksAwal ?? button.textContent ?? '';
        button.querySelector('[aria-hidden="true"]')?.remove();
    }
};

document.addEventListener('DOMContentLoaded', () => {
    const modal = document.querySelector('#feedback-modal');
    if (!(modal instanceof HTMLElement)) return;

    const dialog = modal.querySelector('[role="dialog"]');
    const title = modal.querySelector('[data-feedback-title]');
    const message = modal.querySelector('[data-feedback-message]');
    const icon = modal.querySelector('[data-feedback-icon]');
    const confirm = modal.querySelector('[data-feedback-confirm]');
    const cancel = modal.querySelector('[data-feedback-cancel]');
    const close = modal.querySelector('[data-feedback-close]');
    let previousFocus = null;
    let modalLocked = false;
    let resolveConfirm = null;

    const updateModal = ({ heading = 'Informasi', text = '', type = 'info' }) => {
        if (title instanceof HTMLElement) title.textContent = heading;
        if (message instanceof HTMLElement) message.textContent = text;
        if (icon instanceof HTMLElement) icon.textContent = type === 'success' ? '✓' : type === 'error' ? '!' : type === 'loading' ? '…' : '?';
    };

    const closeModal = (result = false) => {
        modal.hidden = true;
        modalLocked = false;
        if (resolveConfirm) {
            const resolve = resolveConfirm;
            resolveConfirm = null;
            resolve(result);
        }
        if (previousFocus instanceof HTMLElement) previousFocus.focus();
    };

    const openModal = ({ heading = 'Informasi', text = '', type = 'info', confirmLabel = 'Mengerti', cancelLabel = null, locked = false, wait = true, onConfirm = null }) => {
        if (!(title instanceof HTMLElement) || !(message instanceof HTMLElement) || !(confirm instanceof HTMLButtonElement)) return Promise.resolve(false);
        if (modal.hidden) previousFocus = document.activeElement;
        modalLocked = locked;
        updateModal({ heading, text, type });
        confirm.textContent = confirmLabel;
        confirm.hidden = locked;
        if (close instanceof HTMLButtonElement) close.hidden = locked;
        if (cancel instanceof HTMLButtonElement) {
            cancel.hidden = locked || !cancelLabel;
            cancel.textContent = cancelLabel ?? 'Batal';
        }
        modal.hidden = false;
        if (dialog instanceof HTMLElement) dialog.focus();
        if (!wait) return Promise.resolve(true);
        return new Promise((resolve) => {
            resolveConfirm = (value) => {
                if (value && onConfirm) onConfirm();
                resolve(value);
            };
        });
    };

    [close, cancel].forEach((button) => button?.addEventListener('click', () => closeModal(false)));
    confirm.addEventListener('click', () => closeModal(true));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.hidden && !modalLocked) closeModal(false);
    });

    window.rtFeedback = {
        show: (options) => openModal({ ...options, cancelLabel: null }),
        confirm: (options) => openModal(options),
        loading: (options) => openModal({ ...options, type: 'loading', locked: true, wait: false, cancelLabel: null }),
        update: (options) => updateModal(options),
        finish: (options) => openModal({ ...options, cancelLabel: null }),
        close: () => closeModal(false),
    };

    document.querySelectorAll('[data-feedback-error]').forEach((element) => {
        const text = element.textContent?.replace(/\\s+/g, ' ').trim();
        if (text) window.rtFeedback.show({ heading: 'Periksa kembali', text, type: 'error' });
    });

    document.querySelectorAll('[data-feedback-success]').forEach((element) => {
        const text = element.textContent?.replace(/\\s+/g, ' ').trim();
        if (text) window.rtFeedback.show({ heading: 'Berhasil', text, type: 'success' });
    });
});

document.addEventListener('click', async (event) => {
    const button = event.target instanceof Element ? event.target.closest('[data-salin-nilai]') : null;
    if (!(button instanceof HTMLButtonElement)) return;

    const nilai = button.dataset.salinNilai ?? '';
    if (!nilai) return;

    try {
        if (navigator.clipboard?.writeText) {
            await navigator.clipboard.writeText(nilai);
        } else {
            const input = document.createElement('textarea');
            input.value = nilai;
            input.style.position = 'fixed';
            input.style.opacity = '0';
            document.body.append(input);
            input.select();
            document.execCommand('copy');
            input.remove();
        }
        const labelAwal = button.textContent;
        button.textContent = 'Tersalin';
        window.setTimeout(() => { button.textContent = labelAwal; }, 1500);
    } catch {
        window.rtFeedback?.show({ heading: 'Gagal menyalin', text: 'Salin nilai tersebut secara manual.', type: 'error' });
    }
});

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    const tombolSubmit = form.matches('[data-feedback-loading]')
        ? form.querySelectorAll('button[type="submit"]')
        : form.querySelectorAll('button[data-cegah-ganda]');

    tombolSubmit.forEach((button) => {
        if (!(button instanceof HTMLButtonElement)) {
            return;
        }

        if (!button.dataset.teksAwal) {
            button.dataset.teksAwal = button.textContent ?? '';
        }

        setLoadingTombol(button);
    });
}, true);

window.addEventListener('pageshow', () => {
    document.querySelectorAll('button[data-cegah-ganda], [data-feedback-loading] button[type="submit"]').forEach((button) => {
        if (!(button instanceof HTMLButtonElement)) {
            return;
        }

        setLoadingTombol(button, false);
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
            const programStudi = form.elements.namedItem('program_studi');
            if (programStudi instanceof HTMLInputElement) programStudi.value = '';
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
        const disetujui = await window.rtFeedback?.confirm({
            heading: 'Konfirmasi proses OCR',
            text: `Pastikan foto sesuai dengan jenis OCR yang dipilih (${jenis.value}). Anda yakin ingin memproses foto ini?`,
            type: 'info',
            confirmLabel: 'Proses foto',
            cancelLabel: 'Batal',
        });
        if (!disetujui) return;

        setLoadingTombol(tombol, true, 'Mengunggah foto…');
        window.rtFeedback?.loading({ heading: 'Memproses dokumen', text: 'Mengunggah foto…' });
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
            window.rtFeedback?.update({ heading: 'Memproses dokumen', text: 'Membaca dokumen dengan OCR…', type: 'loading' });
            const payload = await response.json();
            if (!response.ok) {
                const pesan = payload.errors?.foto?.[0] ?? payload.message ?? 'Foto tidak dapat diproses.';
                status.textContent = pesan;
                await window.rtFeedback?.finish({ heading: 'OCR belum berhasil', text: pesan, type: 'error' });
                return;
            }

            window.rtFeedback?.update({ heading: 'Memproses dokumen', text: 'Menyiapkan hasil untuk diperiksa…', type: 'loading' });
            for (const [nama, nilai] of Object.entries(payload.saran ?? {})) {
                const input = form.elements.namedItem(nama);
                if (nilai !== null
                    && (input instanceof HTMLInputElement || input instanceof HTMLSelectElement || input instanceof HTMLTextAreaElement)
                ) {
                    input.value = nilai;
                }
            }
            status.textContent = 'Hasil OCR sudah diisi. Silakan periksa kembali sebelum mengirim.';
            await window.rtFeedback?.finish({ heading: 'OCR selesai', text: 'Hasil OCR sudah diisi. Silakan periksa kembali sebelum mengirim.', type: 'success' });
        } catch {
            const pesan = 'Pembacaan otomatis tidak tersedia. Silakan isi data secara manual.';
            status.textContent = pesan;
            await window.rtFeedback?.finish({ heading: 'OCR tidak tersedia', text: pesan, type: 'error' });
        } finally {
            setLoadingTombol(tombol, false);
            tombol.focus();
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
    const fieldProgramStudi = form.querySelector('#field-program-studi');
    const fieldAlamatKtp = form.querySelector('#field-alamat-ktp');
    const fieldGolonganDarah = form.querySelector('#field-golongan-darah');
    const fieldKewarganegaraan = form.querySelector('#field-kewarganegaraan');
    const peranKk = form.querySelector('[name="role_kk"]');
    const statusPerkawinan = form.querySelector('[name="status_perkawinan"]');
    const kewarganegaraan = form.querySelector('[name="kewarganegaraan"]');
    const golonganDarah = form.querySelector('[name="golongan_darah"]');
    const aturDefaultSelectAnggota = (select, nilai) => {
        if (!(select instanceof HTMLSelectElement)) return;
        if (!select.value) {
            select.value = nilai;
            select.dataset.defaultAnggota = nilai;
        }
    };
    const hapusDefaultSelectAnggota = (select) => {
        if (!(select instanceof HTMLSelectElement)) return;
        if (select.dataset.defaultAnggota === select.value) select.value = '';
        delete select.dataset.defaultAnggota;
    };
    const aturDefaultAnggota = () => {
        const adalahAnggota = peranKk instanceof HTMLSelectElement && peranKk.value === 'Anggota';
        if (adalahAnggota) {
            aturDefaultSelectAnggota(statusPerkawinan, 'Belum Kawin');
            aturDefaultSelectAnggota(kewarganegaraan, 'WNI');
            aturDefaultSelectAnggota(golonganDarah, '-');
        } else {
            hapusDefaultSelectAnggota(statusPerkawinan);
            hapusDefaultSelectAnggota(kewarganegaraan);
            hapusDefaultSelectAnggota(golonganDarah);
        }
        return adalahAnggota;
    };
    const aturFieldDokumen = () => {
        const adalahKtp = jenis.value === 'KTP';
        const adalahSim = jenis.value === 'SIM';
        const adalahKtm = jenis.value === 'KTM';
        const adalahAnggota = aturDefaultAnggota();
        [fieldNim, fieldJurusan, fieldKampus, fieldProgramStudi].forEach((element) => {
            if (element instanceof HTMLElement) element.hidden = !adalahKtm;
        });
        [fieldNomorSim, fieldGolonganSim].forEach((element) => {
            if (element instanceof HTMLElement) element.hidden = !adalahSim;
        });
        if (fieldAlamatKtp instanceof HTMLElement) fieldAlamatKtp.hidden = !adalahKtp;
        if (fieldGolonganDarah instanceof HTMLElement) fieldGolonganDarah.hidden = !(adalahKtp || adalahSim || adalahAnggota);
        if (fieldKewarganegaraan instanceof HTMLElement) fieldKewarganegaraan.hidden = !(adalahKtp || adalahAnggota);
    };
    peranKk?.addEventListener('change', aturFieldDokumen);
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
        const disetujui = await window.rtFeedback?.confirm({
            heading: 'Konfirmasi proses OCR',
            text: `Pastikan foto sesuai dengan jenis OCR yang dipilih (${jenis.value}). Anda yakin ingin memproses foto ini?`,
            type: 'info',
            confirmLabel: 'Proses foto',
            cancelLabel: 'Batal',
        });
        if (!disetujui) return;

        setLoadingTombol(tombol, true, 'Mengunggah foto…');
        window.rtFeedback?.loading({ heading: 'Memproses dokumen', text: 'Mengunggah foto…' });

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
            window.rtFeedback?.update({ heading: 'Memproses dokumen', text: 'Membaca dokumen dengan OCR…', type: 'loading' });
            const payload = await response.json();

            if (!response.ok) {
                const pesan = payload.errors?.foto?.[0] ?? payload.message ?? 'Foto tidak dapat diproses.';
                status.textContent = pesan;
                await window.rtFeedback?.finish({ heading: 'OCR belum berhasil', text: pesan, type: 'error' });
                return;
            }

            window.rtFeedback?.update({ heading: 'Memproses dokumen', text: 'Menyiapkan hasil untuk diperiksa…', type: 'loading' });
            const saran = payload.saran ?? {};

            for (const [nama, nilai] of Object.entries(saran)) {
                const input = form.elements.namedItem(nama);

                if (nilai !== null
                    && (input instanceof HTMLInputElement || input instanceof HTMLSelectElement || input instanceof HTMLTextAreaElement)
                ) {
                    input.value = nilai;
                }
            }

            status.textContent = 'Hasil OCR sudah diisi. Silakan periksa kembali sebelum mengirim.';
            await window.rtFeedback?.finish({ heading: 'OCR selesai', text: 'Hasil OCR sudah diisi. Silakan periksa kembali sebelum mengirim.', type: 'success' });
        } catch {
            const pesan = 'Pembacaan otomatis tidak dapat dihubungi. Silakan isi data secara manual.';
            status.textContent = pesan;
            await window.rtFeedback?.finish({ heading: 'OCR tidak tersedia', text: pesan, type: 'error' });
        } finally {
            setLoadingTombol(tombol, false);
            tombol.focus();
        }
    });
});

document.addEventListener('DOMContentLoaded', () => {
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
document.addEventListener('DOMContentLoaded', () => {
    const siapkanDialog = (dialog) => {
        if (!(dialog instanceof HTMLDialogElement) || dialog.dataset.dialogSiap === 'true') return;
        dialog.dataset.dialogSiap = 'true';

        if (dialog.hasAttribute('data-auto-open')) dialog.showModal();

        dialog.querySelectorAll('[data-dialog-tutup]').forEach((tombol) => {
            tombol.addEventListener('click', () => dialog.close());
        });

        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) dialog.close();
        });
    };

    document.querySelectorAll('[data-dialog]').forEach(siapkanDialog);

    document.addEventListener('click', (event) => {
        const pemicu = event.target instanceof Element ? event.target.closest('[data-dialog-buka]') : null;
        if (!pemicu) return;

        const dialog = document.getElementById(pemicu.dataset.dialogBuka ?? '');
        if (dialog instanceof HTMLDialogElement) {
            siapkanDialog(dialog);
            dialog.showModal();
        }
    });
});
