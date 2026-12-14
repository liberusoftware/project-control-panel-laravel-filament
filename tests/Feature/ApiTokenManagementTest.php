<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Liberu\Foundation\Sessions\Queries\SessionReader;
use Liberu\Foundation\SessionsDevicesFilament\Pages\AccountSecurity;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->artisan('migrate');
});

it('lists the authenticated user sessions and identifies the current session', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    $currentId = session()->getId();

    DB::table('sessions')->insert([
        ['id' => $currentId, 'user_id' => $user->id, 'ip_address' => '192.0.2.18', 'user_agent' => 'Browser', 'payload' => '', 'last_activity' => time()],
        ['id' => 'other-session', 'user_id' => $user->id, 'ip_address' => '192.0.2.42', 'user_agent' => 'Browser', 'payload' => '', 'last_activity' => time() - 10],
    ]);

    $page = app(AccountSecurity::class);
    $page->mount(app(SessionReader::class));

    expect($page->sessions)->toHaveCount(2)
        ->and($page->sessions->firstWhere('id', $currentId)->is_current)->toBeTrue()
        ->and($page->sessions->firstWhere('id', $currentId)->ip_address)->toBe('192.0.2.0');
});

it('revokes another session for the authenticated user while preserving the current session', function (): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $this->actingAs($user);
    $currentId = session()->getId();

    DB::table('sessions')->insert([
        ['id' => $currentId, 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()],
        ['id' => 'other-session', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time() - 10],
        ['id' => 'other-user-session', 'user_id' => $otherUser->id, 'payload' => '', 'last_activity' => time() - 20],
    ]);

    $reader = app(SessionReader::class);
    $page = app(AccountSecurity::class);
    $page->revoke('other-user-session', $reader);
    expect(DB::table('sessions')->where('id', 'other-user-session')->exists())->toBeTrue();

    $page->revoke('other-session', $reader);
    $page->revoke($currentId, $reader);

    expect(DB::table('sessions')->where('id', 'other-session')->exists())->toBeFalse()
        ->and(DB::table('sessions')->where('id', $currentId)->exists())->toBeTrue();
});
