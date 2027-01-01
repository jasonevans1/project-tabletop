<?php

declare(strict_types=1);

it('opens the new site only to cooks who were given access, and keeps the current site working for everyone else', function () {
    itIs('Wednesday, January 6, 2027, 12:00 PM');

    $cookWithAccess = aCook()->withAccessToTheNewSite();
    $cookWithoutAccess = aCook();

    $plan = $cookWithoutAccess->plansMeals(from: 'January 4', to: 'January 10', meals: [
        'Wednesday, January 6' => ['Tomato Soup for dinner'],
    ]);

    expect($cookWithAccess->opensTheNewSite())->toBeOpen();
    expect($cookWithoutAccess->opensTheNewSite())->toLookLikeItDoesNotExist();
    expect($cookWithoutAccess->opensOnTheCurrentSite($plan))->toShowMeal('Tomato Soup');
});
