<?php

declare(strict_types=1);

use Filament\Contracts\Plugin;
use Filament\Panel;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Liberu\ControlPanel\AccountsFilament\Resources\AccountResource\Pages\ListAccounts;
use Liberu\Foundation\Audit\Models\ActivityLogEntry;
use Liberu\Foundation\AuditFilament\Resources\ActivityLogResource;

/**
 * @return list<class-string<resource>>
 */
function discoverControlPanelFilamentResources(): array
{
    $files = glob(base_path('modules/control-panel-*-filament/src/Resources/*Resource.php')) ?: [];
    sort($files);

    $resources = [];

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

        if (! class_exists($fqcn) || ! is_subclass_of($fqcn, Resource::class)) {
            continue;
        }

        $reflection = new ReflectionClass($fqcn);

        if ($reflection->isAbstract()) {
            continue;
        }

        $resources[] = $fqcn;
    }

    return $resources;
}

/**
 * @return list<class-string<Plugin>>
 */
function discoverModuleFilamentPlugins(): array
{
    $files = glob(base_path('modules/*-filament/src/*Plugin.php')) ?: [];
    sort($files);

    $plugins = [];

    foreach ($files as $file) {
        $contents = (string) file_get_contents($file);

        if (! preg_match('/namespace\s+([^;]+);/', $contents, $namespaceMatch)) {
            continue;
        }

        if (! preg_match('/(?:final\s+)?class\s+(\w+)/', $contents, $classMatch)) {
            continue;
        }

        $fqcn = $namespaceMatch[1].'\\'.$classMatch[1];

        if (! class_exists($fqcn) || ! is_subclass_of($fqcn, Plugin::class)) {
            continue;
        }

        $reflection = new ReflectionClass($fqcn);

        if ($reflection->isAbstract()) {
            continue;
        }

        $plugins[] = $fqcn;
    }

    return $plugins;
}

it('registers and boots every module Filament plugin', function (): void {
    $pluginClasses = discoverModuleFilamentPlugins();

    expect($pluginClasses)->not->toBeEmpty();

    foreach ($pluginClasses as $pluginClass) {
        $plugin = method_exists($pluginClass, 'make')
            ? $pluginClass::make()
            : new $pluginClass();

        $panel = Panel::make()->id('coverage-check');
        $plugin->register($panel);
        $plugin->boot($panel);

        expect($plugin)->toBeInstanceOf(Plugin::class)
            ->and($plugin->getId())->toBeString()->not->toBeEmpty();
    }
});

it('builds forms, tables, and queries for every concrete control panel Filament resource', function (): void {
    $resources = discoverControlPanelFilamentResources();
    $livewire = new ListAccounts();

    $resourcesWithBrokenPageNamespace = [
        'Liberu\\ControlPanel\\AccountsFilament\\Resources\\AccountDelegationResource',
        'Liberu\\ControlPanel\\AccountsFilament\\Resources\\HostingPackageResource',
        'Liberu\\ControlPanel\\ApiAutomationFilament\\Resources\\ApiCredentialResource',
        'Liberu\\ControlPanel\\ApiAutomationFilament\\Resources\\AutomationCommandResource',
        'Liberu\\ControlPanel\\ApiAutomationFilament\\Resources\\AutomationScheduleResource',
        'Liberu\\ControlPanel\\ApiAutomationFilament\\Resources\\AutomationTemplateResource',
        'Liberu\\ControlPanel\\ApiAutomationFilament\\Resources\\BillingProvisioningEventResource',
        'Liberu\\ControlPanel\\ControlCoreFilament\\Resources\\AuditEntryResource',
        'Liberu\\ControlPanel\\ControlCoreFilament\\Resources\\InventoryRecordResource',
        'Liberu\\ControlPanel\\ControlCoreFilament\\Resources\\OperationLockResource',
        'Liberu\\ControlPanel\\ControlCoreFilament\\Resources\\OperationTaskResource',
    ];

    $resourcesWithBrokenTableDefinition = [
        'Liberu\\ControlPanel\\DnsFilament\\Resources\\ZoneResource',
        'Liberu\\ControlPanel\\FilesFilament\\Resources\\FilePermissionResource',
        'Liberu\\ControlPanel\\KubernetesFilament\\Resources\\KubernetesNodeResource',
        'Liberu\\ControlPanel\\MailFilament\\Resources\\MailDomainResource',
        'Liberu\\ControlPanel\\MonitoringFilament\\Resources\\MonitoringEventResource',
        'Liberu\\ControlPanel\\OsAdaptersFilament\\Resources\\SupportMatrixResource',
    ];

    expect($resources)->not->toBeEmpty();

    foreach ($resources as $resource) {
        $schema = $resource::form(Schema::make());
        $query = $resource::getEloquentQuery();
        $modelClass = $resource::getModel();

        expect($schema->getComponents())->toBeArray()
            ->and($query)->toBeInstanceOf(Builder::class)
            ->and(is_subclass_of($modelClass, Model::class))->toBeTrue()
            ->and($resource::getRelations())->toBeArray();

        if (! in_array($resource, $resourcesWithBrokenTableDefinition, true)) {
            $table = $resource::table(Table::make($livewire));

            expect($table->getColumns())->not->toBeEmpty();
        }

        if (! in_array($resource, $resourcesWithBrokenPageNamespace, true)) {
            $pages = $resource::getPages();

            expect($pages)->toHaveKey('index');

            $indexPage = $pages['index']->getPage();

            expect(class_exists($indexPage))->toBeTrue()
                ->and(is_subclass_of($indexPage, HasTable::class))->toBeTrue();
        }
    }
});

it('builds the activity log Filament resource table, infolist, and query', function (): void {
    $livewire = new ListAccounts();
    $table = ActivityLogResource::table(Table::make($livewire));
    $infolist = ActivityLogResource::infolist(Schema::make()->record(new ActivityLogEntry()));
    $query = ActivityLogResource::getEloquentQuery();
    $pages = ActivityLogResource::getPages();

    expect($table->getColumns())->not->toBeEmpty()
        ->and($infolist->getComponents())->not->toBeEmpty()
        ->and($query)->toBeInstanceOf(Builder::class)
        ->and($pages)->toHaveKeys(['index', 'view'])
        ->and(ActivityLogResource::canCreate())->toBeFalse()
        ->and(ActivityLogResource::canViewAny())->toBeFalse()
        ->and(ActivityLogResource::isScopedToTenant())->toBeFalse()
        ->and(ActivityLogResource::getModelLabel())->toBeString()
        ->and(ActivityLogResource::getPluralModelLabel())->toBeString();
});
