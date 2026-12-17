<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\ServiceProvider;
use Liberu\ControlPanel\OsAdapters\Queries\ServiceStatusReport;
use Liberu\Foundation\Organizations\Models\Team;

uses(RefreshDatabase::class);

/**
 * @return list<class-string<ServiceProvider>>
 */
function discoverControlPanelCoreServiceProviders(): array
{
    $files = glob(base_path('modules/control-panel-*/src/*ServiceProvider.php')) ?: [];
    sort($files);

    $providers = [];

    foreach ($files as $file) {
        $moduleDirectory = basename(dirname($file, 2));

        if (str_ends_with($moduleDirectory, '-api') || str_ends_with($moduleDirectory, '-filament') || str_ends_with($moduleDirectory, '-livewire')) {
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
 * @return list<class-string>
 */
function discoverControlPanelQueryClasses(): array
{
    $files = glob(base_path('modules/control-panel-*/src/Queries/*.php')) ?: [];
    sort($files);

    $queries = [];

    foreach ($files as $file) {
        $contents = (string) file_get_contents($file);

        if (! preg_match('/namespace\s+([^;]+);/', $contents, $namespaceMatch)) {
            continue;
        }

        if (! preg_match('/(?:final\s+)?class\s+(\w+)/', $contents, $classMatch)) {
            continue;
        }

        $fqcn = $namespaceMatch[1].'\\'.$classMatch[1];

        if (class_exists($fqcn)) {
            $queries[] = $fqcn;
        }
    }

    return $queries;
}

beforeEach(function (): void {
    foreach (discoverControlPanelCoreServiceProviders() as $provider) {
        app()->register($provider);
    }

    $this->artisan('migrate');
});

it('executes every control panel query class against a migrated database', function (): void {
    $team = Team::factory()->create();
    $teamId = (string) $team->getKey();

    $queries = discoverControlPanelQueryClasses();

    expect($queries)->not->toBeEmpty();

    $executed = 0;

    foreach ($queries as $queryClass) {
        $instance = app($queryClass);
        $reflection = new ReflectionClass($queryClass);

        if (! $reflection->hasMethod('execute')) {
            continue;
        }

        $method = $reflection->getMethod('execute');
        $params = $method->getParameters();

        $result = $instance->execute($teamId);
        $executed++;

        expect($result)->not->toBeNull();

        if (count($params) >= 3 && $params[2]->getName() === 'search') {
            $filtered = $instance->execute($teamId, 10, 'example');

            expect($filtered)->not->toBeNull();
        }
    }

    expect($executed)->toBeGreaterThanOrEqual(20);
});

it('executes all ServiceStatusReport query methods', function (): void {
    $team = Team::factory()->create();
    $teamId = (string) $team->getKey();
    $report = app(ServiceStatusReport::class);

    expect($report->all($teamId))->toBeIterable()
        ->and($report->missing($teamId))->toBeIterable()
        ->and($report->stopped($teamId))->toBeIterable()
        ->and($report->find($teamId, 'nginx'))->toBeNull();
});
