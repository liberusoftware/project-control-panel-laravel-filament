<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Liberu\Foundation\Organizations\Exceptions\TeamImportException;
use Liberu\Foundation\Organizations\Exceptions\TeamNotEmptyException;
use Liberu\Foundation\Organizations\Exceptions\TeamRestoreException;
use Liberu\Foundation\Organizations\Support\AccessContext;
use Liberu\Foundation\Organizations\Support\MembershipRolePolicy;
use Liberu\Foundation\Organizations\Support\NullTeamAuditLogger;
use Liberu\Foundation\Organizations\Support\NullTeamJobNotifier;
use Liberu\Foundation\RolesPermissions\Support\PermissionCatalog;
use Liberu\Foundation\RolesPermissions\Support\RolePermissionCatalog;

uses(RefreshDatabase::class);

it('covers organizations support helpers and exceptions', function (): void {
    AccessContext::clear();
    expect(AccessContext::restrictToOwnerId())->toBeNull()
        ->and(AccessContext::restrictedTerritoryIds())->toBeNull()
        ->and(AccessContext::shouldMaskFields())->toBeFalse();

    AccessContext::restrictTo(42);
    expect(AccessContext::restrictToOwnerId())->toBe(42);

    AccessContext::clear();
    expect(AccessContext::restrictToOwnerId())->toBeNull();

    config()->set('organizations-teams.assignable_roles', ['admin', 'editor', 'super_admin', 'customer']);
    $policy = new MembershipRolePolicy();

    expect($policy->normalize('  Admin '))->toBe('admin')
        ->and($policy->normalize('   '))->toBeNull()
        ->and($policy->allows('admin'))->toBeTrue()
        ->and($policy->allows('super_admin'))->toBeFalse()
        ->and($policy->allows('customer'))->toBeFalse()
        ->and($policy->allows('unknown'))->toBeFalse();

    $user = User::factory()->create();
    (new NullTeamAuditLogger())->record('backup', 'Team backup completed', $user);
    (new NullTeamJobNotifier())->notify($user, 'Backup', 'Completed', true);

    expect(new TeamImportException('import failed'))->toBeInstanceOf(RuntimeException::class)
        ->and(new TeamNotEmptyException('not empty'))->toBeInstanceOf(RuntimeException::class)
        ->and(new TeamRestoreException('restore failed'))->toBeInstanceOf(RuntimeException::class);
});

it('syncs the permission catalog and resolves role permission catalog presets and options', function (): void {
    PermissionCatalog::sync();

    expect(PermissionCatalog::catalogPermissions())->toBeArray()
        ->and(RolePermissionCatalog::presets())->toHaveKeys(['sales', 'support', 'social_media', 'advertising'])
        ->and(RolePermissionCatalog::options(true))->toBeArray()->not->toBeEmpty()
        ->and(RolePermissionCatalog::options(false))->toBeArray()
        ->and(RolePermissionCatalog::preset('sales'))->toBeArray()
        ->and(RolePermissionCatalog::preset('nonexistent'))->toBe([]);
});

it('instantiates every concrete foundation module model and builds its declared relationships', function (): void {
    $files = glob(base_path('modules/*/src/Models/*.php')) ?: [];
    sort($files);

    $modelCount = 0;
    $relationCount = 0;

    foreach ($files as $file) {
        if (str_contains($file, 'modules/control-panel-')) {
            continue;
        }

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

        if (! class_exists($fqcn) || ! is_subclass_of($fqcn, Model::class)) {
            continue;
        }

        $reflection = new ReflectionClass($fqcn);

        if ($reflection->isAbstract()) {
            continue;
        }

        $model = new $fqcn();
        $modelCount++;

        expect($model->getTable())->toBeString()->not->toBeEmpty()
            ->and($model->getFillable())->toBeArray()
            ->and($model->getCasts())->toBeArray();

        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->getDeclaringClass()->getName() !== $fqcn) {
                continue;
            }

            if ($method->isStatic() || $method->getNumberOfRequiredParameters() > 0) {
                continue;
            }

            $returnType = $method->getReturnType();

            if (! $returnType instanceof ReflectionNamedType) {
                continue;
            }

            if (! is_subclass_of($returnType->getName(), Relation::class)) {
                continue;
            }

            $relation = $method->invoke($model);
            $relationCount++;

            expect($relation)->toBeInstanceOf(Relation::class);
        }
    }

    expect($modelCount)->toBeGreaterThan(0)
        ->and($relationCount)->toBeGreaterThan(0);
});
