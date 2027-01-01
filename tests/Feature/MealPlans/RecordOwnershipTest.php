<?php

declare(strict_types=1);

use App\Livewire\MealPlans\Show;
use App\Models\MealAssignment;
use App\Models\MealPlan;
use App\Models\MealPlanNote;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $user = User::factory()->create();
    $ownPlan = MealPlan::factory()->for($user)->create();
    $otherPlan = MealPlan::factory()->create();

    $this->otherAssignment = MealAssignment::factory()->for($otherPlan)->create();
    $this->otherNote = MealPlanNote::factory()->for($otherPlan)->create(['title' => 'Private note']);
    $this->page = Livewire::actingAs($user)->test(Show::class, ['mealPlan' => $ownPlan]);
});

it('does not remove a meal that belongs to another meal plan', function () {
    $this->page->call('removeAssignment', $this->otherAssignment->id)->assertNotFound();

    expect($this->otherAssignment->fresh())->not->toBeNull();
});

it('does not delete a note that belongs to another meal plan', function () {
    $this->page->call('deleteNote', $this->otherNote->id)->assertNotFound();

    expect($this->otherNote->fresh())->not->toBeNull();
});

it('does not open records that belong to another meal plan', function (string $action, string $record) {
    $this->page->call($action, $this->{$record}->id)->assertNotFound();
})->with([
    'recipe drawer' => ['openRecipeDrawer', 'otherAssignment'],
    'note drawer' => ['openNoteDrawer', 'otherNote'],
    'note editor' => ['editNote', 'otherNote'],
]);

it('does not save over a note from another meal plan when the note id is tampered with', function () {
    $this->page
        ->set('editingNoteId', $this->otherNote->id)
        ->set('selectedDate', '2027-01-06')
        ->set('selectedMealType', 'dinner')
        ->set('noteTitle', 'Overwritten')
        ->call('saveNote');

    expect($this->otherNote->fresh())
        ->title->toBe('Private note')
        ->meal_plan_id->toBe($this->otherNote->meal_plan_id);
});

it('does not expose records from another meal plan when the selected id is tampered with', function () {
    $this->page
        ->set('selectedNoteId', $this->otherNote->id)
        ->set('selectedAssignmentId', $this->otherAssignment->id);

    expect($this->page->instance()->getSelectedNoteProperty())->toBeNull()
        ->and($this->page->instance()->getSelectedAssignmentProperty())->toBeNull();
});
