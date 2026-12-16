<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Liberu\ControlPanel\Accounts\AccountsServiceProvider;
use Liberu\ControlPanel\Accounts\Actions\ActivateAccount;
use Liberu\ControlPanel\Accounts\Actions\ArchiveAccount;
use Liberu\ControlPanel\Accounts\Actions\CreateAccount;
use Liberu\ControlPanel\Accounts\Actions\SuspendAccount;
use Liberu\ControlPanel\Accounts\Enums\AccountStatus;
use Liberu\ControlPanel\OsAdapters\Actions\RegisterOsAdapter;
use Liberu\ControlPanel\OsAdapters\OsAdaptersServiceProvider;
use Liberu\Foundation\Organizations\Models\Team;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app()->register(AccountsServiceProvider::class);
    app()->register(OsAdaptersServiceProvider::class);
    $this->artisan('migrate');
});

it('activates suspended accounts and rejects activating archived accounts', function (): void {
    $team = Team::factory()->create();
    $account = app(CreateAccount::class)->execute([
        'team_id' => $team->getKey(),
        'name' => 'Acme Hosting',
        'owner_id' => 'owner-1',
        'type' => 'customer',
    ]);

    $suspended = app(SuspendAccount::class)->execute($account, 'Billing hold');
    expect($suspended->status)->toBe(AccountStatus::Suspended);

    $activated = app(ActivateAccount::class)->execute($suspended);
    expect($activated->status)->toBe(AccountStatus::Active)
        ->and($activated->suspended_reason)->toBeNull()
        ->and($activated->suspended_at)->toBeNull();

    $archived = app(ArchiveAccount::class)->execute($activated);
    expect(fn () => app(ActivateAccount::class)->execute($archived))
        ->toThrow(ValidationException::class);
});

it('registers and idempotently updates an OS adapter', function (): void {
    $team = Team::factory()->create();
    $nodeId = (string) Str::uuid();
    $action = app(RegisterOsAdapter::class);

    $created = $action->execute([
        'team_id' => (string) $team->getKey(),
        'node_id' => $nodeId,
        'operating_system' => 'ubuntu',
        'version' => '24.04',
    ]);

    $updated = $action->execute([
        'team_id' => (string) $team->getKey(),
        'node_id' => $nodeId,
        'operating_system' => 'ubuntu',
        'version' => '24.04.1',
    ]);

    expect($updated->getKey())->toBe($created->getKey())
        ->and($updated->version)->toBe('24.04.1');
});
