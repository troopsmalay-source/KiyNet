<?php

namespace Tests\Feature\Api;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Phase 2 contract guard (Agent A).
 *
 * The foundation contract freezes the OpenAPI baseline as the API surface.
 * This test fails when an implemented business endpoint is missing from
 * `dok/03_Agent_Implementation_Pack/contracts/openapi.yaml`, so the document
 * cannot silently drift behind the code.
 *
 * Network endpoints (Agent B) are excluded: they are added to the same
 * document through Agent B's reviewed PRs.
 */
class OpenApiCoverageTest extends TestCase
{
    private const CONTRACT = 'dok/03_Agent_Implementation_Pack/contracts/openapi.yaml';

    public function test_every_business_route_is_documented_in_the_openapi_baseline(): void
    {
        $documented = $this->documentedPaths();
        $missing = [];

        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();

            if (! str_starts_with($uri, 'api/v1/') || str_contains($uri, '/network/')) {
                continue;
            }

            $path = '/'.substr($uri, strlen('api/v1/'));

            if (! in_array($this->normalize($path), array_map([$this, 'normalize'], $documented), true)) {
                $missing[] = $path;
            }
        }

        $this->assertSame([], array_values(array_unique($missing)), 'Undocumented API paths: '.implode(', ', array_unique($missing)));
    }

    public function test_documented_paths_stay_unique_and_well_formed(): void
    {
        $paths = $this->documentedPaths();

        $this->assertNotEmpty($paths);
        $this->assertSame(count($paths), count(array_unique($paths)), 'Duplicate path keys in the OpenAPI baseline.');
    }

    /** @return list<string> */
    private function documentedPaths(): array
    {
        $file = base_path(self::CONTRACT);
        $this->assertFileExists($file, 'OpenAPI baseline is missing.');

        $lines = preg_split('/\r?\n/', (string) file_get_contents($file)) ?: [];
        $paths = [];

        foreach ($lines as $line) {
            if (preg_match('/^ {2}(\/[A-Za-z0-9_{}\/\-]+):\s*$/', $line, $match) === 1) {
                $paths[] = $match[1];
            }
        }

        return $paths;
    }

    /**
     * Route parameters carry attribute names that differ from the contract's
     * camelCase names, so both sides are compared on structure only.
     */
    private function normalize(string $path): string
    {
        return (string) preg_replace('/\{[A-Za-z0-9_]+\}/', '{}', $path);
    }
}
