<?php

declare(strict_types=1);

use App\Models\User;
use Laravel\Pennant\Feature;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->user = User::factory()->create();
    Feature::for($this->user)->activate('v2');
    actingAs($this->user);
});

it('renders v2 pages with the cobalt theme', function () {
    $this->get(route('v2.calendar'))
        ->assertOk()
        ->assertSee('class="theme-cobalt theme-v2', false)
        ->assertSee('<title>Calendar - '.config('app.name').'</title>', false);
});

it('links to the calendar, groceries and recipes from the v2 navigation', function () {
    $this->get(route('v2.calendar'))
        ->assertSee('href="'.route('v2.calendar').'"', false)
        ->assertSee('href="'.route('grocery-lists.index').'"', false)
        ->assertSee('href="'.route('recipes.index').'"', false)
        ->assertSee('aria-current="page"', false)
        ->assertSeeText(['Calendar', 'Groceries', 'Recipes']);
});

it('offers a way back to the current site', function () {
    $this->get(route('v2.calendar'))
        ->assertSee('href="'.route('dashboard').'"', false)
        ->assertSee('href="'.route('settings.profile').'"', false)
        ->assertSee('aria-label="User menu"', false)
        ->assertSeeText('Back to current site');
});

it('lets the user log out from v2', function () {
    $this->get(route('v2.calendar'))
        ->assertSee('method="POST" action="'.route('logout').'"', false)
        ->assertSee('name="_token"', false)
        ->assertSeeText('Log Out');

    $this->post(route('logout'));

    $this->assertGuest();
});

it('does not apply the v2 theme to current pages', function () {
    $this->get(route('dashboard'))->assertOk()->assertDontSee('theme-v2');
});
