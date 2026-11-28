<?php

declare(strict_types=1);

namespace Tests\Feature\Middleware;

use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use App\Models\PengajuanPendataan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SesiKoreksiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'sesi.koreksi'])
            ->get('/_uji/koreksi', static function (Request $request): array {
                $pengajuan = $request->attributes->get('pengajuan_koreksi');

                return ['id_pengajuan' => $pengajuan->id_pengajuan];
            });
    }

    public function test_it_rejects_requests_without_a_correction_session_key(): void
    {
        $this->get('/_uji/koreksi')->assertForbidden();
    }

    public function test_it_clears_the_session_key_for_missing_or_non_revisable_proposals(): void
    {
        foreach ([
            [StatusPengajuan::Pending, JenisPengajuan::PendataanAwal],
            [StatusPengajuan::Disetujui, JenisPengajuan::PendataanAwal],
            [StatusPengajuan::Ditolak, JenisPengajuan::PendataanAwal],
            [StatusPengajuan::Revisi, JenisPengajuan::UbahKK],
        ] as [$status, $jenis]) {
            $proposal = $this->createProposal($status, $jenis);

            $this->withSession(['koreksi_pengajuan_id' => $proposal->id_pengajuan])
                ->get('/_uji/koreksi')
                ->assertForbidden()
                ->assertSessionMissing('koreksi_pengajuan_id');
        }

        $this->withSession(['koreksi_pengajuan_id' => 999999])
            ->get('/_uji/koreksi')
            ->assertForbidden()
            ->assertSessionMissing('koreksi_pengajuan_id');

        $this->withSession(['koreksi_pengajuan_id' => 'invalid'])
            ->get('/_uji/koreksi')
            ->assertForbidden()
            ->assertSessionMissing('koreksi_pengajuan_id');
    }

    public function test_it_attaches_an_initial_proposal_in_revision_to_the_request(): void
    {
        $proposal = $this->createProposal(
            StatusPengajuan::Revisi,
            JenisPengajuan::PendataanAwal,
        );

        $this->withSession(['koreksi_pengajuan_id' => $proposal->id_pengajuan])
            ->getJson('/_uji/koreksi')
            ->assertOk()
            ->assertExactJson(['id_pengajuan' => $proposal->id_pengajuan]);
    }

    public function test_it_rechecks_the_proposal_status_on_each_request(): void
    {
        $proposal = $this->createProposal(
            StatusPengajuan::Revisi,
            JenisPengajuan::PendataanAwal,
        );

        $this->withSession(['koreksi_pengajuan_id' => $proposal->id_pengajuan])
            ->get('/_uji/koreksi')
            ->assertOk();

        $proposal->update(['status' => StatusPengajuan::Disetujui]);

        $this->withSession(['koreksi_pengajuan_id' => $proposal->id_pengajuan])
            ->get('/_uji/koreksi')
            ->assertForbidden()
            ->assertSessionMissing('koreksi_pengajuan_id');
    }

    private function createProposal(
        StatusPengajuan $status,
        JenisPengajuan $jenis,
    ): PengajuanPendataan {
        $user = User::factory()->create();

        return PengajuanPendataan::create([
            'jenis_pengajuan' => $jenis,
            'status' => $status,
            'tanggal_pengajuan' => now(),
            'id_user' => $user->id_user,
        ]);
    }
}
