<?php

declare(strict_types=1);

use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Pages\EditRecord;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Resource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Liberu\Foundation\Organizations\Models\Team;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

/**
 * @return list<class-string>
 */
function discoverControlPanelFilamentPageClasses(string $prefix): array
{
    $files = glob(base_path("modules/control-panel-*-filament/src/Resources/*/Pages/{$prefix}*.php")) ?: [];
    sort($files);

    $classes = [];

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

        if (! class_exists($fqcn)) {
            continue;
        }

        $reflection = new ReflectionClass($fqcn);

        if (! $reflection->isAbstract()) {
            $classes[] = $fqcn;
        }
    }

    return $classes;
}

it('enforces team scoping in mutateFormDataBeforeCreate on every control panel Create page', function (): void {
    $team = Team::factory()->create();
    $teamUser = User::factory()->create(['current_team_id' => $team->getKey()]);
    $teamlessUser = User::factory()->create(['current_team_id' => null]);

    $createPages = discoverControlPanelFilamentPageClasses('Create');

    expect($createPages)->not->toBeEmpty();

    $mutatedCount = 0;

    foreach ($createPages as $pageClass) {
        $reflection = new ReflectionClass($pageClass);

        expect($reflection->isSubclassOf(CreateRecord::class))->toBeTrue()
            ->and(is_subclass_of($pageClass::getResource(), Resource::class))->toBeTrue();

        if (! $reflection->hasMethod('mutateFormDataBeforeCreate')) {
            continue;
        }

        $method = $reflection->getMethod('mutateFormDataBeforeCreate');

        if ($method->getDeclaringClass()->getName() !== $pageClass) {
            continue;
        }

        $page = new $pageClass();
        $this->actingAs($teamUser);
        $mutated = $method->invoke($page, []);
        $mutatedCount++;

        expect($mutated)->toBeArray()
            ->and($mutated)->toHaveKey('team_id')
            ->and((string) $mutated['team_id'])->toBe((string) $team->getKey());

        $this->actingAs($teamlessUser);

        expect(fn () => $method->invoke($page, []))
            ->toThrow(HttpException::class, 'A current team is required.');
    }

    expect($mutatedCount)->toBeGreaterThan(0);
});

it('instantiates every control panel List and Edit Filament page and resolves its resource', function (): void {
    $listPages = discoverControlPanelFilamentPageClasses('List');
    $editPages = discoverControlPanelFilamentPageClasses('Edit');

    expect($listPages)->not->toBeEmpty()
        ->and($editPages)->not->toBeEmpty();

    foreach ($listPages as $pageClass) {
        $page = new $pageClass();

        expect($page)->toBeInstanceOf(ListRecords::class)
            ->and(is_subclass_of($pageClass::getResource(), Resource::class))->toBeTrue();
    }

    foreach ($editPages as $pageClass) {
        $page = new $pageClass();

        expect($page)->toBeInstanceOf(EditRecord::class)
            ->and(is_subclass_of($pageClass::getResource(), Resource::class))->toBeTrue();
    }
});
