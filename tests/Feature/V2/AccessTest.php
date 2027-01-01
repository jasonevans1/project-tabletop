<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Testing\TestResponse;
use Laravel\Pennant\Feature;
use Livewire\Mechanisms\HandleRequests\HandleRequests;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\withHeader;

/**
 * Opens /v2 as a new user with access and returns the component snapshot from the page.
 */
function openCalendar(): string
{
    $user = User::factory()->create();
    Feature::for($user)->activate('v2');

    preg_match('/wire:snapshot="([^"]+)"/', actingAs($user)->get('/v2')->assertOk()->getContent(), $matches);

    return html_entity_decode($matches[1], ENT_QUOTES);
}

function postCalendarUpdate(string $snapshot): TestResponse
{
    return withHeader('X-Livewire', 'true')->postJson(app(HandleRequests::class)->getUpdateUri(), [
        'components' => [['snapshot' => $snapshot, 'updates' => [], 'calls' => []]],
    ]);
}

it('shows the v2 calendar to a user with v2 access', function () {
    $user = User::factory()->create();
    Feature::for($user)->activate('v2');

    actingAs($user)->get('/v2')->assertOk()->assertSeeText('Calendar');
});

it('returns not found to a user without v2 access', function () {
    actingAs(User::factory()->create())->get('/v2')->assertNotFound();
});

it('redirects guests from v2 to the login page', function () {
    get('/v2')->assertRedirect(route('login'));
});

it('returns not found after v2 access is removed', function () {
    $user = User::factory()->create();
    Feature::for($user)->activate('v2');
    actingAs($user)->get('/v2')->assertOk();

    Feature::for($user)->deactivate('v2');

    actingAs($user)->get('/v2')->assertNotFound();
});

it('accepts livewire updates from a user with v2 access', function () {
    postCalendarUpdate(openCalendar())->assertOk();
});

it('rejects livewire updates after v2 access is removed', function () {
    $snapshot = openCalendar();

    Feature::for(auth()->user())->deactivate('v2');

    postCalendarUpdate($snapshot)->assertNotFound();
});

it('does not link to v2 from the current dashboard', function () {
    $user = User::factory()->create();
    Feature::for($user)->activate('v2');

    actingAs($user)->get(route('dashboard'))->assertOk()->assertDontSee(route('v2.calendar'));
});
