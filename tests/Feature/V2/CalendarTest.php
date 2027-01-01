<?php

declare(strict_types=1);

use App\Livewire\V2\Calendar;
use App\Models\ContentShare;
use App\Models\MealAssignment;
use App\Models\MealPlan;
use App\Models\MealPlanNote;
use App\Models\Recipe;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

use function Pest\Laravel\travelTo;

beforeEach(function () {
    config(['app.calendar_timezone' => 'America/Chicago']);
    travelTo(CarbonImmutable::parse('2027-01-06 18:00', 'UTC'));

    $this->user = User::factory()->create();
});

function planFor(User $user, string $from = '2027-01-04', string $to = '2027-01-10'): MealPlan
{
    return MealPlan::factory()->for($user)->create(['start_date' => $from, 'end_date' => $to]);
}

function mealOn(MealPlan $plan, string $date, string $recipe, string $type = 'dinner'): MealAssignment
{
    return MealAssignment::factory()->for($plan)->create([
        'recipe_id' => Recipe::factory()->create(['name' => $recipe]),
        'date' => $date,
        'meal_type' => $type,
    ]);
}

function calendar(array $params = []): Testable
{
    return Livewire::actingAs(test()->user)->test(Calendar::class, $params);
}

it('shows meals from every plan that overlaps the week, including Sunday', function () {
    $earlier = planFor($this->user, '2026-12-30', '2027-01-05');
    $later = planFor($this->user, '2027-01-06', '2027-01-12');
    mealOn($earlier, '2027-01-03', 'Last Sunday Roast');
    mealOn($earlier, '2027-01-04', 'Monday Soup');
    mealOn($later, '2027-01-10', 'Sunday Pancakes');
    mealOn($later, '2027-01-11', 'Next Monday Curry');

    calendar()
        ->assertSeeTextInOrder(['Monday,', 'January 4', 'Dinner', 'Monday Soup', 'Sunday,', 'January 10', 'Dinner', 'Sunday Pancakes'])
        ->assertDontSeeText(['Last Sunday Roast', 'Next Monday Curry']);
});

it('shows notes alongside meals on their day', function () {
    $plan = planFor($this->user);
    $meal = mealOn($plan, '2027-01-05', 'Fish Tacos');
    MealPlanNote::factory()->for($plan)->create([
        'id' => $meal->id,
        'date' => '2027-01-05',
        'meal_type' => 'lunch',
        'title' => 'Leftovers',
        'details' => 'Finish the soup',
    ]);

    calendar()
        ->assertSeeTextInOrder(['January 5', 'Lunch', 'Leftovers', 'Finish the soup', 'January 6'])
        ->assertSeeText('Fish Tacos')
        ->assertSeeHtml(['wire:key="meal-'.$meal->id.'"', 'wire:key="note-'.$meal->id.'"']);
});

it('shows meals from plans shared with the user but not from other users\' plans', function () {
    $friend = User::factory()->create();
    $shared = planFor($friend);
    ContentShare::factory()->forMealPlan($shared)->create(['owner_id' => $friend->id, 'recipient_id' => $this->user->id]);
    mealOn($shared, '2027-01-06', 'Garlic Bread');
    mealOn(planFor($friend), '2027-01-07', 'Birthday Cake');
    mealOn(planFor(User::factory()->create()), '2027-01-08', 'Beef Stew');
    MealPlanNote::factory()->for(planFor($friend))->create(['date' => '2027-01-08', 'title' => 'Private note']);

    calendar()
        ->assertSeeText('Garlic Bread')
        ->assertDontSeeText(['Birthday Cake', 'Beef Stew', 'Private note']);
});

it('moves to the previous and next week and back to this week', function () {
    $plan = planFor($this->user, '2026-12-28', '2027-01-17');
    mealOn($plan, '2026-12-28', 'Old Year Stew');
    mealOn($plan, '2027-01-04', 'This Week Soup');
    mealOn($plan, '2027-01-11', 'Next Week Curry');

    calendar()
        ->assertSeeText('This Week Soup')
        ->call('nextWeek')
        ->assertSet('week', '2027-01-11')
        ->assertSeeText('Next Week Curry')
        ->assertDontSeeText('This Week Soup')
        ->call('previousWeek')
        ->call('previousWeek')
        ->assertSet('week', '2026-12-28')
        ->assertSeeText('Old Year Stew')
        ->call('thisWeek')
        ->assertSet('week', '')
        ->assertSeeText('This Week Soup')
        ->assertSeeHtml(['aria-label="Previous week"', 'aria-label="Next week"', 'wire:click="thisWeek"']);

    calendar(['week' => '2027-01-14'])->assertSeeText('Next Week Curry');

    Livewire::withQueryParams(['week' => '2027-01-14'])->actingAs($this->user)->test(Calendar::class)
        ->assertSeeText('Next Week Curry');
});

it('opens on the current week in the calendar timezone late on a Sunday evening', function () {
    travelTo(CarbonImmutable::parse('2027-01-11 02:00', 'UTC'));
    $plan = planFor($this->user, '2027-01-04', '2027-01-17');
    mealOn($plan, '2027-01-10', 'Sunday Roast');
    mealOn($plan, '2027-01-11', 'Monday Curry');

    calendar()
        ->assertSeeText('Sunday Roast')
        ->assertDontSeeText('Monday Curry')
        ->assertSeeHtmlInOrder(['wire:key="day-2027-01-10"', 'aria-current="date"'])
        ->assertSeeText('Today')
        ->call('nextWeek')
        ->assertSeeText('Monday Curry')
        ->assertDontSeeHtml('aria-current="date"');
});

it('falls back to the current week when the week in the URL is invalid', function (string $week) {
    mealOn(planFor($this->user), '2027-01-06', 'This Week Soup');

    Livewire::withQueryParams(['week' => $week])->actingAs($this->user)->test(Calendar::class)
        ->assertOk()
        ->assertSeeText(['January 4', 'This Week Soup'])
        ->set('week', $week)
        ->assertSeeText(['January 4', 'This Week Soup'])
        ->call('nextWeek')
        ->assertSet('week', '2027-01-11');
})->with([
    'empty' => '',
    'word' => 'tomorrow',
    'garbage' => 'not-a-date',
    'impossible date' => '2026-02-31',
    'other format' => '01/20/2027',
    'date with time' => '2027-01-20 10:00',
    'null byte' => "2027-01-20\0",
]);

it('shows meals left outside the dates of a shortened plan', function () {
    $plan = planFor($this->user, '2027-01-04', '2027-01-05');
    mealOn($plan, '2027-01-08', 'Leftover Lasagne');
    MealPlanNote::factory()->for($plan)->create(['date' => '2027-01-09', 'title' => 'Orphan note']);

    calendar()->assertSeeText(['Leftover Lasagne', 'Orphan note']);
});

it('orders meals within a day from breakfast to snack', function () {
    $first = planFor($this->user);
    $second = planFor($this->user);
    $note = fn (string $type, string $title): MealPlanNote => MealPlanNote::factory()->for($first)
        ->create(['date' => '2027-01-06', 'meal_type' => $type, 'title' => $title]);

    $note('breakfast', 'Breakfast note');
    mealOn($first, '2027-01-06', 'Apple Slices', 'snack');
    mealOn($first, '2027-01-06', 'Beef Stew', 'dinner');
    mealOn($first, '2027-01-06', 'Club Sandwich', 'lunch');
    mealOn($first, '2027-01-06', 'Eggs', 'breakfast');
    travelTo(now()->addMinute());
    mealOn($second, '2027-01-06', 'Later Eggs', 'breakfast');

    calendar()->assertSeeTextInOrder(['Eggs', 'Later Eggs', 'Breakfast note', 'Club Sandwich', 'Beef Stew', 'Apple Slices']);
});

it('shows all seven days when nothing is planned', function () {
    calendar()
        ->assertSeeTextInOrder(['Monday,', 'January 4', 'Tuesday,', 'Wednesday,', 'Thursday,', 'Friday,', 'Saturday,', 'Sunday,', 'January 10'])
        ->assertSeeText(['Jan 4 – Jan 10, 2027', 'Nothing planned']);
});

it('runs the same number of queries however many meals are planned', function () {
    $planMeals = function (string $date): void {
        $plan = planFor($this->user);
        mealOn($plan, $date, 'Soup '.$date);
        MealPlanNote::factory()->for($plan)->create(['date' => $date]);
    };

    $queryCount = 0;
    DB::listen(function () use (&$queryCount): void {
        $queryCount++;
    });

    $countQueries = function () use (&$queryCount): int {
        $queryCount = 0;
        calendar();

        return $queryCount;
    };

    array_map($planMeals, ['2027-01-04', '2027-01-05', '2027-01-06']);
    $atThree = $countQueries();

    array_map($planMeals, ['2027-01-07', '2027-01-08', '2027-01-09']);

    expect($countQueries())->toBe($atThree);
});
