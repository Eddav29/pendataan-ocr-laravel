<?php

declare(strict_types=1);

namespace App\Http\Controllers\KetuaRt;

use App\Enums\KategoriLog;
use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Auth\KataSandiService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditAktivitasController extends Controller
{
    private const BATAS_EKSPOR = 10000;

    private const KUNCI_METADATA_AMAN = [
        'status', 'hasil', 'jumlah_baris', 'jumlah_total', 'dibatasi', 'role',
        'nama_rute', 'metode', 'status_http', 'jenis', 'jenis_dokumen',
        'id_kk', 'id_penduduk', 'id_wilayah', 'id_user', 'id_pengajuan',
        'id_pengajuan_layanan', 'nama_jalan', 'nomor_rumah', 'blok', 'rt', 'rw',
        'kk_aktif', 'pengajuan_aktif',
    ];

    public function index(Request $request): View
    {
        $filter = $this->validasiFilter($request);
        $log = $this->queryLog($filter)
            ->orderByDesc('created_at')
            ->orderByDesc('id_log')
            ->paginate(25)
            ->withQueryString();

        $log->getCollection()->transform(function (LogAktivitas $item): LogAktivitas {
            $item->setAttribute('nilai_lama', $this->metadataAman($item->nilai_lama));
            $item->setAttribute('nilai_baru', $this->metadataAman($item->nilai_baru));

            return $item;
        });

        return view('ketua-rt.audit.index', [
            'log' => $log,
            'filter' => $filter,
            'kategori' => KategoriLog::cases(),
        ]);
    }

    public function export(
        Request $request,
        KataSandiService $kataSandiService,
        AuditLogger $auditLogger,
    ): StreamedResponse {
        $validated = $request->validate([
            ...$this->aturanFilter(),
            'kata_sandi_saat_ini' => ['required', 'string', 'max:255'],
        ]);
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        if (! $kataSandiService->verifikasiSaatIni($user, $validated['kata_sandi_saat_ini'])) {
            throw ValidationException::withMessages([
                'kata_sandi_saat_ini' => 'Konfirmasi kata sandi tidak sesuai.',
            ]);
        }

        $filter = $this->filterDariValidasi($validated);
        $query = $this->queryLog($filter);
        $batasId = (int) ((clone $query)->max('id_log') ?? 0);
        $jumlahTotal = (int) (clone $query)->where('id_log', '<=', $batasId)->count();
        $jumlahBaris = min($jumlahTotal, self::BATAS_EKSPOR);

        $auditLogger->catat(
            KategoriLog::Keamanan,
            'audit.diekspor',
            LogAktivitas::class,
            nilaiBaru: [
                'filter' => $filter,
                'jumlah_baris' => $jumlahBaris,
                'jumlah_total' => $jumlahTotal,
                'dibatasi' => $jumlahTotal > self::BATAS_EKSPOR,
            ],
            aktor: $user,
        );

        return Response::streamDownload(function () use ($filter, $batasId, $jumlahBaris): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'Waktu (Asia/Jakarta)', 'Aktor', 'Kategori', 'Aksi',
                'Entitas', 'ID Entitas', 'Hasil', 'Metadata Lama', 'Metadata Baru',
            ]);

            for ($offset = 0; $offset < $jumlahBaris; $offset += 500) {
                $log = $this->queryLog($filter)
                    ->where('id_log', '<=', $batasId)
                    ->orderByDesc('created_at')
                    ->orderByDesc('id_log')
                    ->offset($offset)
                    ->limit(min(500, $jumlahBaris - $offset))
                    ->get();

                foreach ($log as $item) {
                    $metadataLama = $this->metadataAman($item->nilai_lama);
                    $metadataBaru = $this->metadataAman($item->nilai_baru);
                    $hasil = $metadataBaru['status'] ?? $metadataBaru['hasil'] ?? '';

                    fputcsv($handle, array_map($this->csvCell(...), [
                        $item->created_at->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
                        $item->nama_aktor,
                        $item->kategori->value,
                        $item->aksi,
                        $item->target_tipe,
                        $item->target_id,
                        (string) $hasil,
                        json_encode($metadataLama, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                        json_encode($metadataBaru, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    ]));
                }
            }

            fclose($handle);
        }, 'audit-aktivitas-'.now('Asia/Jakarta')->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /** @return array<string, string|int> */
    private function validasiFilter(Request $request): array
    {
        return $this->filterDariValidasi($request->validate($this->aturanFilter()));
    }

    /** @return array<string, list<string|Enum>> */
    private function aturanFilter(): array
    {
        return [
            'mulai' => ['nullable', 'date'],
            'akhir' => ['nullable', 'date', 'after_or_equal:mulai'],
            'aktor' => ['nullable', 'string', 'max:150'],
            'kategori' => ['nullable', Rule::enum(KategoriLog::class)],
            'aksi' => ['nullable', 'string', 'max:100'],
            'target_tipe' => ['nullable', 'string', 'max:50'],
            'target_id' => ['nullable', 'integer', 'min:1'],
            'hasil' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, string|int>
     */
    private function filterDariValidasi(array $validated): array
    {
        $filter = [];

        foreach (['mulai', 'akhir', 'aktor', 'kategori', 'aksi', 'target_tipe', 'target_id', 'hasil'] as $key) {
            if (isset($validated[$key]) && $validated[$key] !== '') {
                $filter[$key] = $key === 'target_id'
                    ? (int) $validated[$key]
                    : (string) $validated[$key];
            }
        }

        return $filter;
    }

    /**
     * @param  array<string, string|int>  $filter
     * @return Builder<LogAktivitas>
     */
    private function queryLog(array $filter): Builder
    {
        $query = LogAktivitas::query();

        if (isset($filter['mulai'])) {
            $query->where('created_at', '>=', CarbonImmutable::parse((string) $filter['mulai'], 'Asia/Jakarta')->startOfDay()->utc());
        }
        if (isset($filter['akhir'])) {
            $query->where('created_at', '<=', CarbonImmutable::parse((string) $filter['akhir'], 'Asia/Jakarta')->endOfDay()->utc());
        }
        if (isset($filter['aktor'])) {
            $query->where('nama_aktor', 'like', '%'.$filter['aktor'].'%');
        }
        if (isset($filter['kategori'])) {
            $query->where('kategori', $filter['kategori']);
        }
        if (isset($filter['aksi'])) {
            $query->where('aksi', $filter['aksi']);
        }
        if (isset($filter['target_tipe'])) {
            $query->where('target_tipe', $filter['target_tipe']);
        }
        if (isset($filter['target_id'])) {
            $query->where('target_id', $filter['target_id']);
        }
        if (isset($filter['hasil'])) {
            $query->where('nilai_baru->status', $filter['hasil']);
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>|null  $metadata
     * @return array<string, scalar|null>
     */
    private function metadataAman(?array $metadata): array
    {
        if ($metadata === null) {
            return [];
        }

        $aman = [];
        foreach (self::KUNCI_METADATA_AMAN as $key) {
            $value = $metadata[$key] ?? null;
            if (is_scalar($value) || $value === null) {
                if (array_key_exists($key, $metadata)) {
                    $aman[$key] = $value;
                }
            }
        }

        return $aman;
    }

    private function csvCell(string|int|null $value): string
    {
        $cell = (string) $value;

        return preg_match('/^[\\x00-\\x20]*[=+\\-@]/', $cell) === 1 ? "'".$cell : $cell;
    }
}
