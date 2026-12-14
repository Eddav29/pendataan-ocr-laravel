<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\RoleUser;
use App\Enums\StatusAkun;
use App\Models\Penduduk;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Tests\TestCase;

class TampilanTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_home_is_indonesian_and_has_a_login_link(): void
    {
        $this->get(route('beranda'))
            ->assertOk()
            ->assertSee('<html lang="id"', false)
            ->assertSee('name="viewport" content="width=device-width, initial-scale=1"', false)
            ->assertSee(route('login'), false)
            ->assertSee('Pendataan Otomatis', false)
            ->assertSee(route('pendataan-otomatis.create'), false)
            ->assertSee('Lacak Pengajuan', false)
            ->assertSee(route('lacak.index'), false);
    }

    public function test_role_layouts_render_post_logout_forms_with_csrf(): void
    {
        $penduduk = Penduduk::factory()->create();
        $warga = User::factory()->create([
            'role_user' => RoleUser::Warga,
            'status_aktif' => StatusAkun::Aktif,
            'id_penduduk' => $penduduk->id_penduduk,
        ]);
        $this->actingAs($warga);

        $this->get(route('warga.dashboard'))
            ->assertOk()
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('Profil akun');

        $ketua = User::factory()->ketuaRt()->create(['status_aktif' => StatusAkun::Aktif]);
        $this->actingAs($ketua);

        $this->get(route('ketua-rt.dashboard'))
            ->assertOk()
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee($ketua->nama);
    }

    public function test_login_form_displays_summary_and_field_validation_errors(): void
    {
        $this->from(route('login'))
            ->post(route('login.proses'), [])
            ->assertRedirect(route('login'));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee(__('pendataan.ui.ringkasan_galat', [], 'id'))
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('id="field-email-error"', false)
            ->assertSee(__('validation.required', ['attribute' => 'email'], 'id'));
    }

    public function test_error_views_render_in_indonesian_without_session_or_database_layouts(): void
    {
        $views = [
            'errors.403' => __('pendataan.errors.403_judul', [], 'id'),
            'errors.404' => __('pendataan.errors.404_judul', [], 'id'),
            'errors.500' => __('pendataan.errors.500_judul', [], 'id'),
            'errors.503' => __('pendataan.errors.503_judul', [], 'id'),
        ];

        foreach ($views as $viewName => $judul) {
            $html = view($viewName)->render();
            $this->assertStringContainsString($judul, $html);
            $this->assertStringContainsString('<html lang="id"', $html);
        }

        $html429 = view('errors.429', [
            'exception' => new TooManyRequestsHttpException(30),
        ])->render();
        $this->assertStringContainsString(
            __('pendataan.errors.429_tunggu', ['seconds' => 30], 'id'),
            $html429,
        );
    }

    public function test_session_cookie_settings_match_the_required_policy(): void
    {
        $this->assertSame(120, config('session.lifetime'));
        $this->assertTrue(config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));
    }

    public function test_success_flash_accepts_array_payload(): void
    {
        $this->withSession([
            'pengajuan_berhasil' => ['kode_pengajuan' => 'PD-2026-00001'],
            'token_pelacakan' => 'token-sintetis',
        ])
            ->get(route('pendataan-otomatis.create'))
            ->assertOk()
            ->assertSee('PD-2026-00001')
            ->assertSee('token-sintetis');
    }

    public function test_automatic_registration_form_submits_uploaded_documents_as_multipart(): void
    {
        $wilayah = Wilayah::factory()->create();

        $this->withSession([
            'pendataan_otomatis' => [
                'id_wilayah' => $wilayah->id_wilayah,
                'status_hunian' => 'Kos',
                'kategori_penghuni' => 'Mahasiswa',
            ],
        ])
            ->get(route('pendataan-otomatis.create'))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="foto"', false);
    }

    public function test_automatic_registration_form_offers_all_document_types_for_mahasiswa(): void
    {
        $wilayah = Wilayah::factory()->create();

        $this->withSession([
            'pendataan_otomatis' => [
                'id_wilayah' => $wilayah->id_wilayah,
                'status_hunian' => 'Kos',
                'kategori_penghuni' => 'Mahasiswa',
            ],
        ])
            ->get(route('pendataan-otomatis.create'))
            ->assertOk()
            ->assertSee('<option value="SIM">SIM</option>', false)
            ->assertSee('<option value="KTM">KTM Polinema</option>', false);
    }

    public function test_public_page_remains_available_to_authenticated_users(): void
    {
        $user = User::factory()->ketuaRt()->create(['status_aktif' => StatusAkun::Aktif]);

        $this->actingAs($user)->get(route('beranda'))->assertOk();
    }

    public function test_public_landing_page_has_mobile_bottom_navigation(): void
    {
        $this->get(route('beranda'))
            ->assertOk()
            ->assertSee('aria-label="Navigasi bawah"', false)
            ->assertSee(route('pendataan-otomatis.create'), false)
            ->assertSee(route('lacak.index'), false)
            ->assertDontSee('id="nav-publik-drawer"', false);
    }

    public function test_warga_dashboard_displays_masked_nik_and_isolates_other_residents_data(): void
    {
        $pendudukSaya = Penduduk::factory()->create([
            'nik' => '3573011234567890',
            'nama_lengkap' => 'Budi Santoso',
        ]);
        $pendudukLain = Penduduk::factory()->create([
            'nik' => '3573019876543210',
            'nama_lengkap' => 'Warga Lain Rahasia',
        ]);
        $warga = User::factory()->create([
            'role_user' => RoleUser::Warga,
            'status_aktif' => StatusAkun::Aktif,
            'id_penduduk' => $pendudukSaya->id_penduduk,
        ]);

        $this->actingAs($warga)
            ->get(route('warga.dashboard', ['bagian' => 'profil']))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('3573************')
            ->assertDontSee('3573011234567890')
            ->assertDontSee($pendudukLain->nama_lengkap)
            ->assertSee('aria-label="Navigasi bawah"', false)
            ->assertSee('data-sidebar-toggle', false)
            ->assertSee('data-more-toggle', false);

        $this->actingAs($warga)
            ->get(route('warga.dashboard', ['bagian' => 'administrasi']))
            ->assertOk()
            ->assertSee('Buka Layanan Administrasi');

        $this->actingAs($warga)
            ->get(route('ketua-rt.dashboard'))
            ->assertForbidden();
    }

    public function test_ketua_rt_dashboard_displays_stats_masked_nik_and_enforces_role(): void
    {
        $penduduk = Penduduk::factory()->create([
            'nik' => '3573055566778899',
            'nama_lengkap' => 'Siti Aminah',
        ]);
        $ketua = User::factory()->ketuaRt()->create(['status_aktif' => StatusAkun::Aktif]);

        $this->actingAs($ketua)
            ->get(route('ketua-rt.dashboard'))
            ->assertOk()
            ->assertSee('Penduduk Terdaftar')
            ->assertSee('aria-label="Navigasi bawah"', false)
            ->assertSee('data-sidebar-toggle', false);

        $this->actingAs($ketua)
            ->get(route('ketua-rt.dashboard', ['bagian' => 'penduduk']))
            ->assertOk()
            ->assertSee($penduduk->nama_lengkap)
            ->assertSee('3573************')
            ->assertDontSee('3573055566778899');

        $this->actingAs($ketua)
            ->get(route('ketua-rt.dashboard', ['bagian' => 'kk']))
            ->assertOk()
            ->assertSee('Kartu Keluarga');

        $this->actingAs($ketua)
            ->get(route('warga.dashboard'))
            ->assertForbidden();
    }
}
