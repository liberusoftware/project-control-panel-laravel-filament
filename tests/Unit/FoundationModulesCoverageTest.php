<?php

declare(strict_types=1);

use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Liberu\ControlPanel\AccountsFilament\Resources\AccountResource\Pages\ListAccounts;
use Liberu\Foundation\IdentityFilament\Resources\UserResource;
use Liberu\Foundation\OrganizationsFilament\App\Resources\TeamMemberResource;
use Liberu\Foundation\OrganizationsFilament\App\Resources\TeamRoleLogResource;
use Liberu\Foundation\OrganizationsFilament\App\Resources\TeamRoleResource;
use Liberu\Foundation\OrganizationsFilament\Resources\TeamBackupResource;
use Liberu\Foundation\OrganizationsFilament\Resources\TeamResource;
use Liberu\Foundation\OrganizationsFilament\Resources\TeamSubscriptionResource;
use Liberu\Foundation\RolesPermissionsFilament\Resources\RoleResource;

uses(RefreshDatabase::class);

it('builds forms, tables, and page maps for foundation Filament resources', function (): void {
    $livewire = new ListAccounts();

    $resources = [
        UserResource::class,
        TeamResource::class,
        TeamBackupResource::class,
        TeamSubscriptionResource::class,
        RoleResource::class,
        TeamMemberResource::class,
        TeamRoleLogResource::class,
        TeamRoleResource::class,
    ];

    foreach ($resources as $resource) {
        $schema = $resource::form(Schema::make($livewire));
        $table = $resource::table(Table::make($livewire));
        $pages = $resource::getPages();

        expect($schema->getComponents())->toBeArray()
            ->and($table->getColumns())->not->toBeEmpty()
            ->and($pages)->toBeArray()->not->toBeEmpty()
            ->and($resource::getModel())->toBeString()->not->toBeEmpty();
    }
});

it('resolves every case for every foundation module backed enum', function (): void {
    $files = glob(base_path('modules/*/src/Enums/*.php')) ?: [];
    sort($files);

    $checked = 0;

    foreach ($files as $file) {
        if (str_contains($file, 'modules/control-panel-')) {
            continue;
        }

        $contents = (string) file_get_contents($file);

        if (! preg_match('/namespace\s+([^;]+);/', $contents, $namespaceMatch)) {
            continue;
        }

        if (! preg_match('/enum\s+(\w+)/', $contents, $enumMatch)) {
            continue;
        }

        $fqcn = $namespaceMatch[1].'\\'.$enumMatch[1];

        if (! enum_exists($fqcn) || ! is_subclass_of($fqcn, BackedEnum::class)) {
            continue;
        }

        $cases = $fqcn::cases();
        $checked++;

        expect($cases)->not->toBeEmpty()
            ->and($fqcn::tryFrom('__nonexistent_enum_value__'))->toBeNull();

        foreach ($cases as $case) {
            expect($fqcn::from($case->value))->toBe($case)
                ->and($fqcn::tryFrom($case->value))->toBe($case);
        }
    }

    expect($checked)->toBeGreaterThan(0);
});
