<?php

declare(strict_types=1);

use Pest\Expectation;

expect()->extend('toBeOpen', function (): Expectation {
    $this->value->assertOk();

    return $this;
});

expect()->extend('toLookLikeItDoesNotExist', function (): Expectation {
    $this->value->assertNotFound();

    return $this;
});

expect()->extend('toShowMeal', function (string $recipe): Expectation {
    $this->value->assertOk()->assertSee($recipe);

    return $this;
});

/**
 * The calendar shows one Monday-to-Sunday week with these meals on these days and no others.
 * The order of meals within a day does not matter here.
 *
 * @param  array<string, list<string>>  $meals
 */
expect()->extend('toShowExactlyTheseMeals', function (array $meals): Expectation {
    $shown = $this->value->days;
    $weekdays = array_map(fn (string $day): string => strtok($day, ','), array_keys($shown));

    expect($weekdays)->toBe(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday']);

    $sortMeals = function (array $mealsThatDay): array {
        sort($mealsThatDay);

        return $mealsThatDay;
    };

    expect(array_map($sortMeals, array_filter($shown)))->toBe(array_map($sortMeals, $meals));

    return $this;
});
