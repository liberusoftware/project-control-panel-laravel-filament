<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\ServiceProvider;
use Liberu\Foundation\Organizations\Models\Team;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

/**
 * @return list<class-string<ServiceProvider>>
 */
function discoverControlPanelLivewireProviders(): array
{
    $files = array_merge(
        glob(base_path('modules/control-panel-*/src/*ServiceProvider.php')) ?: [],
    );
    sort($files);

    $providers = [];

    foreach ($files as $file) {
        $moduleDirectory = basename(dirname($file, 2));

        if (str_ends_with($moduleDirectory, '-api') || str_ends_with($moduleDirectory, '-filament')) {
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
 * @return list<class-string<Component>>
 */
function discoverControlPanelLivewireComponents(): array
{
    $files = glob(base_path('modules/control-panel-*-livewire/src/Components/*.php')) ?: [];
    sort($files);

    $components = [];

    foreach ($files as $file) {
        $contents = (string) file_get_contents($file);

        if (! preg_match('/namespace\s+([^;]+);/', $contents, $namespaceMatch)) {
            continue;
        }

        if (! preg_match('/(abstract\s+)?(?:final\s+)?class\s+(\w+)/', $contents, $classMatch)) {
            continue;
        }

        if ($classMatch[1] !== '') {
            continue;
        }

        $fqcn = $namespaceMatch[1].'\\'.$classMatch[2];

        if (! class_exists($fqcn) || ! is_subclass_of($fqcn, Component::class)) {
            continue;
        }

        $reflection = new ReflectionClass($fqcn);

        if (! $reflection->isAbstract()) {
            $components[] = $fqcn;
        }
    }

    return $components;
}

beforeEach(function (): void {
    foreach (discoverControlPanelLivewireProviders() as $provider) {
        app()->register($provider);
    }

    $this->artisan('migrate');
});

it('renders every control panel Livewire inventory component for a team-scoped user', function (): void {
    $team = Team::factory()->create();
    $user = User::factory()->create(['current_team_id' => $team->getKey()]);
    $user->setAttribute('current_team_id', (string) $team->getKey());
    $this->actingAs($user);

    $components = discoverControlPanelLivewireComponents();

    expect($components)->not->toBeEmpty();

    foreach ($components as $componentClass) {
        $component = app($componentClass);
        $view = app()->call([$component, 'render']);

        expect($view)->toBeInstanceOf(View::class);

        if (property_exists($component, 'search')) {
            $component->search = 'example';
            $filteredView = app()->call([$component, 'render']);

            expect($filteredView)->toBeInstanceOf(View::class);
        }
    }
});

it('aborts with 403 when rendering control panel Livewire components without a current team', function (): void {
    $user = User::factory()->create(['current_team_id' => null]);
    $this->actingAs($user);

    $components = discoverControlPanelLivewireComponents();

    expect($components)->not->toBeEmpty();

    foreach ($components as $componentClass) {
        $component = app($componentClass);

        expect(fn () => app()->call([$component, 'render']))
            ->toThrow(HttpException::class, 'A current team is required.');
    }
});
