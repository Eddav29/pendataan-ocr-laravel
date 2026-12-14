import DataTable from 'datatables.net';
import 'datatables.net-responsive';

const escapeHtml = (value) => String(value ?? '—')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#039;');

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

const readFilters = (table, data) => {
    const form = table.closest('[data-datatable-shell]')?.querySelector('[data-datatable-filters]');
    const params = new URLSearchParams();
    params.set('draw', data.draw);
    params.set('start', data.start);
    params.set('length', data.length);
    const externalSearch = table.closest('[data-datatable-shell]')?.querySelector('[data-datatable-search]')?.value ?? '';
    const searchValue = data.search?.value || externalSearch;
    params.set('search[value]', searchValue);
    params.set('cari', searchValue);
    if (form instanceof HTMLFormElement) {
        new FormData(form).forEach((value, key) => {
            if (key !== 'cari' && value !== '') params.set(key, value);
        });
    }

    const order = data.order?.[0];
    const column = table.querySelectorAll('thead th')[order?.column ?? 0];
    if (column?.dataset.sort) {
        params.set('sort', column.dataset.sort);
        if (order?.dir) params.set('direction', order.dir);
    } else if (!params.has('sort') && table.dataset.defaultSort) {
        params.set('sort', table.dataset.defaultSort);
    }
    return params;
};

const syncPendudukExport = (table, params) => {
    const shell = table.closest('[data-datatable-shell]');
    const exportForm = shell?.querySelector('[data-penduduk-export-form]');
    const exportAll = shell?.querySelector('[data-penduduk-export-all]');
    const exportParams = new URLSearchParams(params);
    ['draw', 'start', 'length', 'search[value]'].forEach((key) => exportParams.delete(key));
    exportParams.set('bagian', 'penduduk');

    if (exportAll instanceof HTMLAnchorElement) {
        exportAll.href = `${exportAll.dataset.baseUrl}?${exportParams.toString()}`;
    }
    if (exportForm instanceof HTMLFormElement) {
        exportForm.querySelectorAll('input[type="hidden"]').forEach((input) => input.remove());
        exportParams.forEach((value, key) => {
            if (key === 'bagian' || key === 'ids[]') return;
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = key;
            input.value = value;
            input.dataset.dynamicExport = 'true';
            exportForm.append(input);
        });
    }
};

const text = (value) => escapeHtml(value);
const escapeRegExp = (value) => String(value).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
const highlight = (value, term) => {
    const raw = String(value ?? '—');
    const query = String(term ?? '').trim();
    if (query === '') return escapeHtml(raw);

    const pattern = new RegExp(escapeRegExp(query), 'giu');
    let result = '';
    let lastIndex = 0;
    let match;
    while ((match = pattern.exec(raw)) !== null) {
        result += escapeHtml(raw.slice(lastIndex, match.index));
        result += `<mark class="rounded-sm bg-yellow-200 px-0.5 text-inherit">${escapeHtml(match[0])}</mark>`;
        lastIndex = match.index + match[0].length;
        if (match[0] === '') pattern.lastIndex += 1;
    }
    return result + escapeHtml(raw.slice(lastIndex));
};
const link = (url, label) => url
    ? `<a href="${escapeHtml(url)}" class="font-semibold text-[#0B4677] hover:underline">${text(label)}</a>`
    : '—';
const linkHtml = (url, label) => url
    ? `<a href="${escapeHtml(url)}" class="font-semibold text-[#0B4677] hover:underline">${label}</a>`
    : '—';

const icons = {
    detail: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/></svg>',
    edit: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 20h4l11-11a2.1 2.1 0 0 0-4-4L4 16v4Z"/><path d="m13.5 6.5 4 4"/></svg>',
    archive: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 7h16M10 11v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>',
};


const filterLabels = {
    status_hunian: 'Status hunian',
    jenis_kelamin: 'Jenis kelamin',
    status_kk: 'Status dalam KK',
    wilayah: 'Wilayah',
    anggota_min: 'Anggota minimal',
    anggota_max: 'Anggota maksimal',
    status: 'Status',
    jenis_pengajuan: 'Jenis pengajuan',
    jenis_layanan: 'Jenis layanan',
    tanggal_mulai: 'Mulai',
    tanggal_akhir: 'Sampai',
};

const closeFilterPanel = (table) => {
    const shell = table.closest('[data-datatable-shell]');
    const panel = shell?.querySelector('[data-datatable-advanced]');
    const toggle = shell?.querySelector('[data-filter-toggle]');
    if (panel instanceof HTMLElement) panel.hidden = true;
    if (toggle instanceof HTMLElement) toggle.setAttribute('aria-expanded', 'false');
};

const updateFilterChips = (table) => {
    const shell = table.closest('[data-datatable-shell]');
    const form = shell?.querySelector('[data-datatable-filters]');
    const chips = shell?.querySelector('[data-penduduk-chips], [data-datatable-chips]');
    if (!(form instanceof HTMLFormElement) || !(chips instanceof HTMLElement)) return;

    const active = [];
    new FormData(form).forEach((value, key) => {
        if (filterLabels[key] && value !== '') active.push({ key, value: String(value) });
    });
    chips.innerHTML = active.map(({ key, value }) => `<span class="inline-flex items-center gap-1 rounded-full bg-[#EAF2F8] px-3 py-1.5 font-semibold text-[#0B4677]">${escapeHtml(filterLabels[key])}: ${escapeHtml(value)} <button type="button" data-filter-remove="${escapeHtml(key)}" aria-label="Hapus filter ${escapeHtml(filterLabels[key])}">×</button></span>`).join('');
    if (active.length > 0) chips.insertAdjacentHTML('afterbegin', '<span class="font-semibold text-[#64748B]">Filter aktif:</span>');
    if (active.length > 0) chips.insertAdjacentHTML('beforeend', '<button type="button" data-datatable-reset class="font-bold text-red-700 hover:underline">Hapus semua</button>');
    chips.hidden = active.length === 0;
};

const renderPenduduk = (row, term = '') => {
    let actions = `<a href="${escapeHtml(row.detail_url)}" title="Detail" aria-label="Lihat detail ${text(row.nama)}" class="inline-flex size-9 items-center justify-center rounded-lg text-[#64748B] hover:border hover:border-[#E2E8F0] hover:bg-[#EAF2F8] hover:text-[#0B4677] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677]">${icons.detail}</a>`;
    if (row.can_manage) {
        actions += `<a href="${escapeHtml(row.edit_url)}" title="Edit" aria-label="Edit ${text(row.nama)}" class="inline-flex size-9 items-center justify-center rounded-lg text-[#64748B] hover:border hover:border-[#E2E8F0] hover:bg-[#EAF2F8] hover:text-[#0B4677] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677]">${icons.edit}</a>
            <button type="button" data-archive-button data-archive-url="${escapeHtml(row.archive_url)}" title="Arsipkan" aria-label="Arsipkan ${text(row.nama)}" class="inline-flex size-9 items-center justify-center rounded-lg text-[#64748B] hover:border hover:border-red-200 hover:bg-red-50 hover:text-red-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500">${icons.archive}</button>`;
    }

    return [
        highlight(row.no, term),
        `<div><div class="font-semibold text-[#1E293B]">${highlight(row.nama, term)}</div><div class="text-xs text-[#64748B]">${highlight(row.jenis_kelamin, term)}${row.umur ? ` · ${highlight(row.umur, term)} tahun` : ''}</div></div>`,
        `<span class="font-mono tabular-nums">${highlight(row.nik, term)}</span>`,
        `<span class="font-mono tabular-nums">${highlight(row.nomor_kk, term)}</span>`,
        `<span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ${row.status_hunian === 'Tetap' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800'}">${highlight(row.status_hunian, term)}</span>`,
        highlight(row.status_kk === 'KepalaKeluarga' ? 'Kepala keluarga' : row.status_kk, term),
        `<div class="flex items-center justify-center gap-1" data-row-actions>${actions}</div>`,
    ];
};

const renderKk = (row, term = '') => [
    highlight(row.no, term), linkHtml(row.detail_url, highlight(row.nomor_kk, term)), highlight(row.kepala_keluarga, term),
    highlight(row.wilayah, term), highlight(row.jumlah_anggota, term), highlight(row.tanggal_pendataan, term),
];

const renderPengajuan = (row, term = '') => {
    let actions = link(row.detail_url, 'Detail');
    if (row.can_act) {
        actions += `<div class="mt-2 space-y-2">
            <form method="POST" action="${escapeHtml(row.approve_url)}"><input type="hidden" name="_token" value="${escapeHtml(csrf())}"><button data-cegah-ganda class="font-semibold text-[#0B4677]">Setujui</button></form>
            <form method="POST" action="${escapeHtml(row.revision_url)}"><input type="hidden" name="_token" value="${escapeHtml(csrf())}"><input required maxlength="2000" name="catatan_revisi" placeholder="Catatan revisi" class="w-full rounded-lg border border-[#E2E8F0] px-2 py-1 text-xs"><button data-cegah-ganda class="mt-1 font-semibold text-amber-800">Minta revisi</button></form>
            <form method="POST" action="${escapeHtml(row.reject_url)}"><input type="hidden" name="_token" value="${escapeHtml(csrf())}"><input required maxlength="2000" name="alasan_penolakan" placeholder="Alasan penolakan" class="w-full rounded-lg border border-[#E2E8F0] px-2 py-1 text-xs"><button data-cegah-ganda class="mt-1 font-semibold text-red-700">Tolak</button></form>
        </div>`;
    }
    return [highlight(row.no, term), highlight(row.kode, term), highlight(row.jenis, term), highlight(row.nama, term), `<span class="font-mono">${highlight(row.nik, term)}</span>`, highlight(row.status, term), highlight(row.tanggal, term), actions];
};

const renderLayanan = (row, term = '') => [
    highlight(row.no, term), highlight(row.kode, term), highlight(row.layanan, term), highlight(row.pemohon, term), highlight(row.penduduk, term), highlight(row.status, term), highlight(row.tanggal, term), link(row.detail_url, 'Detail'),
];

const configs = {
    penduduk: { render: renderPenduduk, columns: 7, priorities: [1, 2, 5, 5, 3, 4, 1] },
    kk: { render: renderKk, columns: 6 },
    pengajuan: { render: renderPengajuan, columns: 8 },
    layanan: { render: renderLayanan, columns: 8 },
};

let pendingArchiveUrl = null;

const submitArchive = () => {
    if (!pendingArchiveUrl) return;
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = pendingArchiveUrl;
    form.innerHTML = `<input type="hidden" name="_token" value="${escapeHtml(csrf())}"><input type="hidden" name="_method" value="DELETE">`;
    document.body.append(form);
    form.submit();
};

document.addEventListener('click', (event) => {
    const button = event.target instanceof Element ? event.target.closest('[data-archive-button]') : null;
    if (!(button instanceof HTMLButtonElement)) return;
    pendingArchiveUrl = button.dataset.archiveUrl ?? null;
    const dialog = document.querySelector('[data-archive-dialog]');
    if (dialog instanceof HTMLDialogElement) {
        dialog.showModal();
        return;
    }
    if (window.confirm('Arsipkan data penduduk ini? Data tetap tersimpan dan dapat dilihat pada halaman arsip.')) submitArchive();
}, true);

const initialize = (table) => {
    const config = configs[table.dataset.datatable];
    if (!config) return;
    const renderRow = config.render;
    const priorities = config.priorities ?? [];
    const columns = Array.from({ length: config.columns }, (_, index) => ({
        data: null,
        render: (data, type, row) => renderRow(row, table._highlightTerm ?? '')[index] ?? '—',
    }));


    table._highlightTerm = table.closest('[data-datatable-shell]')?.querySelector('[data-datatable-search]')?.value ?? '';
    const instance = new DataTable(table, {
        processing: true,
        serverSide: true,
        responsive: true,
        searching: false,
        pageLength: 10,
        lengthMenu: [10, 25, 50, 100],
        ordering: true,
        order: [[table.dataset.defaultOrder ?? 0, table.dataset.defaultDirection ?? 'desc']],
        layout: {
            topStart: null,
            topEnd: null,
            bottomStart: 'info',
            bottomEnd: 'paging',
        },
        language: {
            search: 'Cari:',
            searchPlaceholder: table.dataset.placeholder ?? 'Cari data…',
            lengthMenu: '_MENU_ per halaman',
            info: '_START_–_END_ dari _TOTAL_ data',
            infoEmpty: 'Tidak ada data',
            zeroRecords: 'Tidak ada data yang cocok',
            processing: 'Memuat data…',
            paginate: { previous: '‹', next: '›' },
        },
        ajax: (data, callback) => {
            const params = readFilters(table, data);
            syncPendudukExport(table, params);
            table._requestController?.abort();
            const controller = new AbortController();
            const requestId = (table._requestId ?? 0) + 1;
            table._requestId = requestId;
            table._requestController = controller;
            const requestUrl = new URL(table.dataset.url, window.location.origin);
            params.forEach((value, key) => requestUrl.searchParams.set(key, value));
            fetch(requestUrl.toString(), { headers: { Accept: 'application/json' }, signal: controller.signal })
                .then((response) => {
                    if (!response.ok) throw new Error('DataTable request failed');
                    return response.json();
                })
                .then((payload) => {
                    if (table._requestId === requestId) callback(payload);
                })
                .catch((error) => {
                    if (error.name === 'AbortError' || table._requestId !== requestId) return;
                    callback({ draw: data.draw, recordsTotal: 0, recordsFiltered: 0, data: [] });
                });
        },
        columns,
        columnDefs: [{ targets: '_all', defaultContent: '—' }, ...priorities.map((priority, index) => ({ targets: index, responsivePriority: priority }))],

    });
    table._dataTable = instance;
};

document.addEventListener('DOMContentLoaded', () => {
    const archiveDialog = document.querySelector('[data-archive-dialog]');
    if (archiveDialog instanceof HTMLDialogElement) {
        archiveDialog.querySelector('[data-archive-confirm]')?.addEventListener('click', () => {
            archiveDialog.close();
            submitArchive();
        });
        archiveDialog.querySelectorAll('[data-archive-cancel]').forEach((button) => button.addEventListener('click', () => {
            pendingArchiveUrl = null;
            archiveDialog.close();
        }));
    }

    document.querySelectorAll('[data-datatable-filters]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            const table = form.closest('[data-datatable-shell]')?.querySelector('table[data-datatable]');
            if (!table?._dataTable) return;
            const panelSearch = form.querySelector('[name="cari"]');
            const toolbarSearch = form.closest('[data-datatable-shell]')?.querySelector('[data-datatable-search]');
            if (panelSearch instanceof HTMLInputElement && toolbarSearch instanceof HTMLInputElement) {
                toolbarSearch.value = panelSearch.value;
            }
            table._highlightTerm = toolbarSearch instanceof HTMLInputElement ? toolbarSearch.value : '';
            updateFilterChips(table);
            closeFilterPanel(table);
            table._dataTable.search(table._highlightTerm).draw();
        });
    });

    document.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target : null;
        const remove = target?.closest('[data-filter-remove]');
        const reset = target?.closest('[data-datatable-reset]');
        const control = remove ?? reset;
        if (!(control instanceof HTMLElement)) return;
        const shell = control.closest('[data-datatable-shell]');
        const table = shell?.querySelector('table[data-datatable]');
        if (!table?._dataTable) return;
        event.preventDefault();
        const form = shell.querySelector('[data-datatable-filters]');
        if (remove instanceof HTMLElement) {
            const field = form?.querySelector(`[name="${CSS.escape(remove.dataset.filterRemove ?? '')}"]`);
            if (field instanceof HTMLInputElement) field.value = '';
            if (field instanceof HTMLSelectElement) field.selectedIndex = 0;
        } else {
            form?.querySelectorAll('input, select').forEach((field) => {
                if (field instanceof HTMLInputElement && field.type !== 'hidden') field.value = '';
                if (field instanceof HTMLSelectElement) field.selectedIndex = 0;
            });
            const search = shell.querySelector('[data-datatable-search]');
            if (search instanceof HTMLInputElement) search.value = '';
        }
        const search = shell.querySelector('[data-datatable-search]');
        table._highlightTerm = search instanceof HTMLInputElement ? search.value : '';
        updateFilterChips(table);
        closeFilterPanel(table);
        table._dataTable.search(table._highlightTerm).draw();
    });

    document.querySelectorAll('[data-datatable-search]').forEach((input) => {
        let timer;
        input.addEventListener('input', () => {
            const table = input.closest('[data-datatable-shell]')?.querySelector('table[data-datatable]');
            if (!table?._dataTable) return;
            clearTimeout(timer);
            table._highlightTerm = input.value;
            timer = setTimeout(() => table._dataTable.search(input.value).draw(), 300);
        });
    });
    document.querySelectorAll('[data-datatable-length]').forEach((select) => {
        select.addEventListener('change', () => {
            const table = select.closest('[data-datatable-shell]')?.querySelector('table[data-datatable]');
            if (table?._dataTable) table._dataTable.page.len(Number(select.value)).draw();
        });
    });

    document.querySelectorAll('[data-filter-toggle]').forEach((toggle) => {
        const target = document.getElementById(toggle.getAttribute('aria-controls'));
        if (!(target instanceof HTMLElement)) return;
        toggle.addEventListener('click', () => {
            const open = target.hidden;
            target.hidden = !open;
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    });
    document.querySelectorAll('table[data-datatable]').forEach((table) => {
        initialize(table);
        updateFilterChips(table);
    });
});
