<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Exceptions\AturanBisnisException;
use App\Exceptions\SistemSibukException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ExceptionHandlingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('web')->get('/_uji/aturan', static function (Request $request): never {
            throw new AturanBisnisException('Aturan pengajuan ditolak.', 'aturan_uji');
        });
        Route::middleware('web')->get('/_uji/sibuk', static function (): never {
            throw new SistemSibukException;
        });
    }

    public function test_it_redirects_web_business_rule_errors_with_input(): void
    {
        $this->from('/')
            ->get('/_uji/aturan?catatan=nilai-uji')
            ->assertRedirect('/')
            ->assertSessionHasErrors(['aturan' => 'Aturan pengajuan ditolak.'])
            ->assertSessionHasInput('catatan', 'nilai-uji');
    }

    public function test_it_returns_json_422_for_business_rule_errors(): void
    {
        $this->getJson('/_uji/aturan')
            ->assertUnprocessable()
            ->assertExactJson(['message' => 'Aturan pengajuan ditolak.']);
    }

    public function test_it_returns_a_service_unavailable_response_for_busy_systems(): void
    {
        $this->get('/_uji/sibuk')->assertStatus(503);

        $this->getJson('/_uji/sibuk')
            ->assertStatus(503)
            ->assertExactJson(['message' => 'Sistem sedang sibuk, coba lagi.']);
    }

    public function test_business_error_responses_do_not_include_a_full_nik(): void
    {
        $this->getJson('/_uji/aturan')
            ->assertDontSee('1234567890123456');
    }
}
