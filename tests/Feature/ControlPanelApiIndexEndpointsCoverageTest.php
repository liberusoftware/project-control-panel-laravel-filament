<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Liberu\Foundation\Organizations\Models\Team;

uses(RefreshDatabase::class);

/**
 * @return list<class-string<ServiceProvider>>
 */
function discoverControlPanelApiProviders(): array
{
    $files = glob(base_path('modules/control-panel-*/src/*ServiceProvider.php')) ?: [];
    sort($files);

    $providers = [];

    foreach ($files as $file) {
        $moduleDirectory = basename(dirname($file, 2));

        if (str_ends_with($moduleDirectory, '-filament') || str_ends_with($moduleDirectory, '-livewire')) {
            continue;
        }

        $contents = (string) file_get_contents($file);

        if (! preg_match('/namespace\s+([^;]+);/', $contents, $namespaceMatch)) {
            continue;
        }

        if (! preg_match('/(?:final\s+)?class\s+(\w+)/', $contents, $classMatch)) {
            continue;
        }

        $fqcn = $namespaceMatch[1].'\\'.$classMatch[1];

        if (class_exists($fqcn) && is_subclass_of($fqcn, ServiceProvider::class)) {
            $providers[] = $fqcn;
        }
    }

    return $providers;
}

/**
 * @return list<string>
 */
function discoverParameterlessControlPanelGetUris(): array
{
    $uris = [];

    foreach (Route::getRoutes() as $route) {
        if (! $route instanceof LaravelRoute) {
            continue;
        }

        $name = (string) $route->getName();

        if (! str_starts_with($name, 'control-panel.')) {
            continue;
        }

        if (! in_array('GET', $route->methods(), true)) {
            continue;
        }

        $uri = '/'.ltrim($route->uri(), '/');

        if (str_contains($uri, '{')) {
            continue;
        }

        $uris[] = $uri;
    }

    $uris = array_values(array_unique($uris));
    sort($uris);

    return $uris;
}

beforeEach(function (): void {
    foreach (discoverControlPanelApiProviders() as $provider) {
        app()->register($provider);
    }

    $this->artisan('migrate');
    $this->withoutMiddleware(ThrottleRequests::class);
});

it('serves every parameterless control panel GET API endpoint with team scoping and auth enforcement', function (): void {
    $uris = discoverParameterlessControlPanelGetUris();

    expect($uris)->not->toBeEmpty();

    $team = Team::factory()->create();
    $teamUser = User::factory()->create(['current_team_id' => $team->getKey()]);
    $teamUser->setAttribute('current_team_id', (string) $team->getKey());
    $teamlessUser = User::factory()->create(['current_team_id' => null]);

    $queryStrings = [
        '/api/v1/control-panel/containers/assets' => '?kind=image',
        '/api/v1/control-panel/kubernetes/assets' => '?kind=node',
    ];

    foreach ($uris as $uri) {
        $requestUri = $uri.($queryStrings[$uri] ?? '');

        auth()->forgetGuards();

        $this->getJson($requestUri)->assertUnauthorized();

        $this->actingAs($teamlessUser, 'sanctum')
            ->getJson($requestUri)
            ->assertForbidden();

        $this->actingAs($teamUser, 'sanctum')
            ->getJson($requestUri)
            ->assertOk();
    }
});
