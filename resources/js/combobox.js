const jeda = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

const teksStatus = (root, pesan) => {
    const status = root.querySelector('[data-combobox-status]');
    if (status) status.textContent = pesan;
};

const sembunyikanDaftar = (root) => {
    const list = root.querySelector('[data-combobox-list]');
    if (list) {
        list.hidden = true;
        list.innerHTML = '';
    }
    const input = root.querySelector('[data-combobox-input]');
    if (input) input.setAttribute('aria-expanded', 'false');
};

const bersihkanPilihan = (root) => {
    const hidden = root.querySelector('[data-combobox-value]');
    if (hidden) {
        hidden.value = '';
        hidden.dispatchEvent(new Event('change', { bubbles: true }));
    }
};

const pilihItem = (root, item) => {
    const input = root.querySelector('[data-combobox-input]');
    const hidden = root.querySelector('[data-combobox-value]');
    if (!input || !hidden) return;

    hidden.value = item.dataset.value ?? '';
    input.value = item.dataset.label ?? '';
    input.dataset.labelTerpilih = input.value;
    teksStatus(root, `Dipilih: ${input.value}`);
    sembunyikanDaftar(root);
    hidden.dispatchEvent(new Event('change', { bubbles: true }));
};

const renderHasil = (root, daftar) => {
    const list = root.querySelector('[data-combobox-list]');
    const input = root.querySelector('[data-combobox-input]');
    if (!list || !input) return;

    list.innerHTML = '';

    if (daftar.length === 0) {
        list.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        teksStatus(root, 'Penduduk tidak ditemukan.');
        return;
    }

    daftar.forEach((item, index) => {
        const li = document.createElement('li');
        li.dataset.value = String(item.id);
        li.dataset.label = item.label;
        li.id = `${list.id}-opsi-${index}`;
        li.setAttribute('role', 'option');
        li.setAttribute('aria-selected', 'false');
        li.tabIndex = -1;
        li.className = 'cursor-pointer rounded-lg px-3 py-2 text-sm hover:bg-[#EAF2F8] focus:bg-[#EAF2F8] focus:outline-none';

        const judul = document.createElement('span');
        judul.className = 'block font-semibold text-[#1E293B]';
        judul.textContent = item.label;

        const keterangan = document.createElement('span');
        keterangan.className = 'block text-xs text-[#64748B]';
        keterangan.textContent = item.keterangan ?? '';

        li.append(judul, keterangan);
        li.addEventListener('mousedown', (event) => {
            event.preventDefault();
            pilihItem(root, li);
        });
        list.append(li);
    });

    list.hidden = false;
    input.setAttribute('aria-expanded', 'true');
    teksStatus(root, `${daftar.length} penduduk ditemukan.`);
};

const cari = async (root, kataKunci, controller) => {
    const url = new URL(root.dataset.url, window.location.origin);
    url.searchParams.set('q', kataKunci);

    const kecuali = root.dataset.kecuali;
    if (kecuali) url.searchParams.set('kecuali_akun', kecuali);

    teksStatus(root, 'Mencari penduduk…');

    try {
        const response = await fetch(url, {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        });

        if (!response.ok) {
            teksStatus(root, 'Pencarian gagal. Coba lagi.');
            return;
        }

        const hasil = await response.json();
        renderHasil(root, Array.isArray(hasil.data) ? hasil.data : []);
    } catch (error) {
        if (error.name !== 'AbortError') teksStatus(root, 'Pencarian gagal. Coba lagi.');
    }
};

const inisialisasiCombobox = (root) => {
    const input = root.querySelector('[data-combobox-input]');
    const hidden = root.querySelector('[data-combobox-value]');
    const list = root.querySelector('[data-combobox-list]');
    const clear = root.querySelector('[data-combobox-clear]');

    if (!input || !hidden || !list) return;

    if (!list.id) list.id = `combobox-list-${Math.random().toString(36).slice(2, 9)}`;
    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-controls', list.id);
    input.setAttribute('aria-expanded', 'false');
    input.dataset.labelTerpilih = input.value;

    let timer;
    let controller;
    let indeksAktif = -1;

    const pilihAktif = () => {
        const opsi = [...list.querySelectorAll('[role="option"]')];
        if (indeksAktif >= 0 && opsi[indeksAktif]) pilihItem(root, opsi[indeksAktif]);
    };

    input.addEventListener('input', () => {
        const kataKunci = input.value.trim();

        if (input.value !== input.dataset.labelTerpilih) bersihkanPilihan(root);

        window.clearTimeout(timer);
        controller?.abort();
        indeksAktif = -1;

        if (kataKunci.length < 2) {
            sembunyikanDaftar(root);
            teksStatus(root, 'Ketik minimal 2 karakter untuk mencari.');
            return;
        }

        timer = window.setTimeout(() => {
            controller = new AbortController();
            cari(root, kataKunci, controller);
        }, 250);
    });

    input.addEventListener('keydown', (event) => {
        const opsi = [...list.querySelectorAll('[role="option"]')];

        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            if (opsi.length === 0) return;
            event.preventDefault();
            indeksAktif = event.key === 'ArrowDown'
                ? (indeksAktif + 1) % opsi.length
                : (indeksAktif - 1 + opsi.length) % opsi.length;
            opsi.forEach((opsiItem, index) => {
                const aktif = index === indeksAktif;
                opsiItem.setAttribute('aria-selected', aktif ? 'true' : 'false');
                opsiItem.classList.toggle('bg-[#EAF2F8]', aktif);
            });
            opsi[indeksAktif]?.scrollIntoView({ block: 'nearest' });
            input.setAttribute('aria-activedescendant', opsi[indeksAktif].id);
            return;
        }

        if (event.key === 'Enter' && indeksAktif >= 0) {
            event.preventDefault();
            pilihAktif();
            return;
        }

        if (event.key === 'Escape') {
            sembunyikanDaftar(root);
        }
    });

    input.addEventListener('blur', () => {
        window.setTimeout(() => sembunyikanDaftar(root), 120);
    });

    clear?.addEventListener('click', () => {
        input.value = '';
        input.dataset.labelTerpilih = '';
        input.focus();
        sembunyikanDaftar(root);
        teksStatus(root, 'Ketik minimal 2 karakter untuk mencari.');
        bersihkanPilihan(root);
    });

    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Node) || root.contains(event.target)) return;
        sembunyikanDaftar(root);
    });
};

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-combobox]').forEach(inisialisasiCombobox);
});

// Dipakai modal Sekretaris yang dirender belakangan.
document.addEventListener('combobox:pasang', () => {
    document.querySelectorAll('[data-combobox]:not([data-combobox-siap])').forEach((root) => {
        root.dataset.comboboxSiap = 'true';
        inisialisasiCombobox(root);
    });
});
