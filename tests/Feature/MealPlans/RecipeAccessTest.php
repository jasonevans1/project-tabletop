<?php

declare(strict_types=1);

use App\Livewire\MealPlans\Show;
use App\Models\ContentShare;
use App\Models\MealAssignment;
use App\Models\MealPlan;
use App\Models\Recipe;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->plan = MealPlan::factory()->for($this->user)->create([
        'start_date' => '2027-01-04',
        'end_date' => '2027-01-10',
    ]);
    $this->privateRecipe = Recipe::factory()->for(User::factory())->create();
});

it('does not add another user\'s private recipe from the meal plan page', function () {
    Livewire::actingAs($this->user)
        ->test(Show::class, ['mealPlan' => $this->plan])
        ->call('openRecipeSelector', '2027-01-06', 'dinner')
        ->call('assignRecipe', $this->privateRecipe->id)
        ->assertForbidden();

    expect(MealAssignment::count())->toBe(0);
});

it('does not add another user\'s private recipe through a form post', function () {
    $this->actingAs($this->user)
        ->post(route('meal-plans.assignments.store', $this->plan), [
            'recipe_id' => $this->privateRecipe->id,
            'date' => '2027-01-06',
            'meal_type' => 'dinner',
        ])
        ->assertForbidden();

    expect(MealAssignment::count())->toBe(0);
});

it('does not swap a planned meal to another user\'s private recipe', function () {
    $ownRecipe = Recipe::factory()->for($this->user)->create();
    $assignment = MealAssignment::factory()->for($this->plan)->for($ownRecipe)->create();

    $this->actingAs($this->user)
        ->put(route('meal-plans.assignments.update', [$this->plan, $assignment]), ['recipe_id' => $this->privateRecipe->id])
        ->assertForbidden();

    expect($assignment->fresh()->recipe_id)->toBe($ownRecipe->id);
});

it('adds a recipe that was shared with the user', function () {
    ContentShare::factory()->forRecipe($this->privateRecipe)->create([
        'owner_id' => $this->privateRecipe->user_id,
        'recipient_id' => $this->user->id,
    ]);

    Livewire::actingAs($this->user)
        ->test(Show::class, ['mealPlan' => $this->plan])
        ->call('openRecipeSelector', '2027-01-06', 'dinner')
        ->call('assignRecipe', $this->privateRecipe->id)
        ->assertOk();

    expect($this->plan->mealAssignments()->pluck('recipe_id')->all())->toBe([$this->privateRecipe->id]);
});

it('lets a collaborator edit the notes of a meal whose recipe they cannot open', function () {
    $collaborator = User::factory()->create();
    ContentShare::factory()->forMealPlan($this->plan)->withWritePermission()->create([
        'owner_id' => $this->user->id,
        'recipient_id' => $collaborator->id,
    ]);
    $recipe = Recipe::factory()->for($this->user)->create();
    $assignment = MealAssignment::factory()->for($this->plan)->for($recipe)->create();

    $this->actingAs($collaborator)
        ->put(route('meal-plans.assignments.update', [$this->plan, $assignment]), ['recipe_id' => $recipe->id, 'notes' => 'Extra garlic'])
        ->assertRedirect();

    expect($assignment->fresh()->notes)->toBe('Extra garlic');
});
