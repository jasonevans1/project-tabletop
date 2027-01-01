<?php

declare(strict_types=1);

use App\Livewire\V2\Calendar;
use App\Models\ContentShare;
use App\Models\MealAssignment;
use App\Models\MealPlan;
use App\Models\Recipe;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Pennant\Feature;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\travelTo;

/**
 * Sets the clock to a moment in the household's time zone (US Central).
 * Call it first: dates written without a year use the year set here.
 */
function itIs(string $moment): void
{
    config(['app.calendar_timezone' => 'America/Chicago']);

    travelTo(CarbonImmutable::parse($moment, 'America/Chicago')->utc());
}

function aCook(): Cook
{
    return new Cook(User::factory()->create());
}

final readonly class Cook
{
    public function __construct(private User $user) {}

    public function withAccessToTheNewSite(): self
    {
        Feature::for($this->user)->activate('v2');

        return $this;
    }

    /**
     * @param  array<string, list<string>>  $meals  Day => meals, e.g. ['Monday, January 4' => ['Tomato Soup for dinner']]
     */
    public function plansMeals(string $from, string $to, array $meals): MealPlan
    {
        $plan = MealPlan::factory()->for($this->user)->create([
            'start_date' => CarbonImmutable::parse($from)->toDateString(),
            'end_date' => CarbonImmutable::parse($to)->toDateString(),
        ]);

        foreach ($meals as $day => $mealsThatDay) {
            foreach ($mealsThatDay as $meal) {
                MealAssignment::factory()->for($plan)->create([
                    'recipe_id' => Recipe::factory()->for($this->user)->create(['name' => Str::beforeLast($meal, ' for ')]),
                    'date' => CarbonImmutable::parse($day)->toDateString(),
                    'meal_type' => Str::afterLast($meal, ' for '),
                ]);
            }
        }

        return $plan;
    }

    public function sharesMealPlan(MealPlan $plan, Cook $with): void
    {
        ContentShare::factory()->forMealPlan($plan)->create([
            'owner_id' => $this->user->id,
            'recipient_id' => $with->user->id,
        ]);
    }

    public function opensOnTheCurrentSite(MealPlan $plan): TestResponse
    {
        return actingAs($this->user)->get(route('meal-plans.show', $plan));
    }

    /**
     * Must make a real page request as this cook, because Livewire::test() skips the access check.
     */
    public function opensTheNewSite(): TestResponse
    {
        return actingAs($this->user)->get(route('v2.calendar'));
    }

    /**
     * Must read the days and meals from the page the cook is shown, never from the database.
     */
    public function opensTheCalendar(): WeekOfMeals
    {
        $page = $this->opensTheNewSite()->assertOk()->getContent();

        return WeekOfMeals::readFrom($page);
    }

    /**
     * Must open the calendar on its default week, use its next-week control once, then read the page as above.
     */
    public function opensTheCalendarAndMovesToNextWeek(): WeekOfMeals
    {
        $calendar = Livewire::actingAs($this->user)->test(Calendar::class);
        $nextWeek = xpathOf($calendar->html())->evaluate('string(//button[@aria-label="Next week"]/@*[name()="wire:click"])');

        expect($nextWeek)->not->toBeEmpty();

        return WeekOfMeals::readFrom($calendar->call($nextWeek)->html());
    }
}

/**
 * The week a cook sees on the calendar.
 */
final readonly class WeekOfMeals
{
    /**
     * @param  array<string, list<string>>  $days  Every day shown, in order, including days with no meals: ['Monday, January 4' => ['Tomato Soup for dinner'], 'Tuesday, January 5' => [], ...]
     */
    public function __construct(public array $days) {}

    public static function readFrom(string $page): self
    {
        $xpath = xpathOf($page);
        $text = fn (string $query, DOMNode $within): string => Str::squish($xpath->evaluate("string({$query})", $within));
        $days = [];

        foreach ($xpath->query('//li[starts-with(@*[name()="wire:key"], "day-")]') as $day) {
            $meals = [];

            foreach ($xpath->query('.//li[starts-with(@*[name()="wire:key"], "meal-")]', $day) as $meal) {
                $meals[] = $text('p[2]', $meal).' for '.Str::lower($text('p[1]', $meal));
            }

            $days[$text('.//h2', $day)] = $meals;
        }

        return new self($days);
    }
}

function xpathOf(string $page): DOMXPath
{
    $document = new DOMDocument;
    $document->loadHTML('<?xml encoding="UTF-8">'.$page, LIBXML_NOERROR);

    return new DOMXPath($document);
}
