<?php

declare(strict_types=1);

it('shows this week\'s meals from all my plans and plans shared with me, but not from anyone else\'s', function () {
    itIs('Wednesday, January 6, 2027, 12:00 PM');

    $me = aCook()->withAccessToTheNewSite();
    $friend = aCook();
    $stranger = aCook();

    $me->plansMeals(from: 'January 1', to: 'January 5', meals: [
        'Sunday, January 3' => ['Roast Chicken for dinner'],
        'Monday, January 4' => ['Tomato Soup for lunch'],
    ]);
    $me->plansMeals(from: 'January 6', to: 'January 12', meals: [
        'Wednesday, January 6' => ['Fish Tacos for dinner'],
        'Sunday, January 10' => ['Pancakes for breakfast'],
        'Monday, January 11' => ['Lentil Curry for dinner'],
    ]);

    $sharedPlan = $friend->plansMeals(from: 'January 4', to: 'January 10', meals: [
        'Wednesday, January 6' => ['Garlic Bread for dinner'],
    ]);
    $friend->sharesMealPlan($sharedPlan, with: $me);

    $friend->plansMeals(from: 'January 4', to: 'January 10', meals: [
        'Thursday, January 7' => ['Birthday Cake for snack'],
    ]);
    $stranger->plansMeals(from: 'January 4', to: 'January 10', meals: [
        'Friday, January 8' => ['Beef Stew for dinner'],
    ]);

    expect($me->opensTheCalendar())->toShowExactlyTheseMeals([
        'Monday, January 4' => ['Tomato Soup for lunch'],
        'Wednesday, January 6' => ['Fish Tacos for dinner', 'Garlic Bread for dinner'],
        'Sunday, January 10' => ['Pancakes for breakfast'],
    ]);
});

it('still shows the week that is ending on Sunday evening, with next week one step ahead', function () {
    itIs('Sunday, January 10, 2027, 8:00 PM');

    $me = aCook()->withAccessToTheNewSite();

    $me->plansMeals(from: 'January 4', to: 'January 17', meals: [
        'Sunday, January 10' => ['Roast Chicken for dinner'],
        'Monday, January 11' => ['Lentil Curry for dinner'],
    ]);

    expect($me->opensTheCalendar())->toShowExactlyTheseMeals([
        'Sunday, January 10' => ['Roast Chicken for dinner'],
    ]);
    expect($me->opensTheCalendarAndMovesToNextWeek())->toShowExactlyTheseMeals([
        'Monday, January 11' => ['Lentil Curry for dinner'],
    ]);
});
