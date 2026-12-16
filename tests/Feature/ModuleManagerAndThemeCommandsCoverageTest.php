<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Liberu\Foundation\ModuleManager\ModuleInventory;

uses(RefreshDatabase::class);

it('runs module manager inspection and validation artisan commands', function (): void {
    $this->artisan('module:list')->assertSuccessful();
    $this->artisan('module:list', ['--json' => true])->assertSuccessful();
    $this->artisan('module:features')->assertSuccessful();
    $this->artisan('module:features', ['query' => 'auth'])->assertSuccessful();
    $this->artisan('module:validate')->assertSuccessful();

    $inventory = app(ModuleInventory::class);
    $firstModule = array_key_first($inventory->manifests);

    expect($firstModule)->toBeString()->not->toBeEmpty();

    $this->artisan('module:status', ['name' => $firstModule])->assertSuccessful();
    $this->artisan('module:status', ['name' => '__nonexistent_module__'])->assertFailed();
});

it('validates all tracked themes via artisan command', function (): void {
    $this->artisan('theme:validate')->assertSuccessful();
});
