<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Tests\TestCase;

class DokumentasiApiTest extends TestCase
{
    public function test_the_docs_gate_allows_only_local_and_testing_environments(): void
    {
        $this->app['env'] = 'local';
        $this->assertTrue(Gate::allows('viewApiDocs'));

        $this->app['env'] = 'testing';
        $this->assertTrue(Gate::allows('viewApiDocs'));

        $this->app['env'] = 'production';
        $this->assertFalse(Gate::allows('viewApiDocs'));
    }

    public function test_it_serves_an_openapi_31_documentation_file_in_testing(): void
    {
        $response = $this->get('/docs/api.json')->assertOk();
        $document = json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertStringStartsWith('3.1', $document['openapi']);
        $this->assertSame(config('scramble.info.title'), $document['info']['title']);
        $this->assertSame([], $document['paths'] ?? []);
        $this->assertArrayHasKey('sessionCookie', $document['components']['securitySchemes']);
        $this->assertArrayHasKey('csrfToken', $document['components']['securitySchemes']);
    }

    public function test_it_serves_the_documentation_ui_in_testing(): void
    {
        $this->get('/docs/api')->assertOk();
    }

    public function test_it_forbids_both_docs_routes_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->get('/docs/api.json')->assertForbidden();
        $this->get('/docs/api')->assertForbidden();
    }

    public function test_scramble_exports_valid_json_to_a_temporary_path(): void
    {
        $path = storage_path('logs/scramble-'.Str::uuid().'.json');

        try {
            $exitCode = Artisan::call('scramble:export', ['--path' => $path]);

            $this->assertSame(0, $exitCode, Artisan::output());
            $this->assertFileExists($path);
            json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
            $this->addToAssertionCount(1);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}
