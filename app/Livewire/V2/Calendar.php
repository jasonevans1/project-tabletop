<?php

namespace App\Livewire\V2;

use App\Enums\MealType;
use App\Models\MealAssignment;
use App\Models\MealPlan;
use App\Models\MealPlanNote;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.v2')]
#[Title('Calendar')]
class Calendar extends Component
{
    /** A date in the shown week (Y-m-d); empty means the current week. */
    #[Url]
    public string $week = '';

    public function previousWeek(): void
    {
        $this->week = $this->monday()->subWeek()->toDateString();
    }

    public function nextWeek(): void
    {
        $this->week = $this->monday()->addWeek()->toDateString();
    }

    public function thisWeek(): void
    {
        $this->week = '';
    }

    public function render(): View
    {
        $monday = $this->monday();

        $inThisWeek = fn (Builder $query): Builder => $query
            ->whereHas('mealPlan', function (Builder $plan): void {
                /** @var Builder<MealPlan> $plan */
                $plan->accessibleBy(auth()->user());
            })
            ->where('date', '>=', $monday->toDateString())
            ->where('date', '<', $monday->addWeek()->toDateString());

        /** @var Collection<int, MealAssignment|MealPlanNote> $unsorted */
        $unsorted = $inThisWeek(MealAssignment::query())->with('recipe')->get()
            ->toBase()
            ->concat($inThisWeek(MealPlanNote::query())->get());

        $entries = $unsorted
            ->sortBy(fn (MealAssignment|MealPlanNote $entry): array => [
                array_search($entry->meal_type, MealType::cases(), true),
                $entry instanceof MealPlanNote,
                $entry->created_at,
            ])
            ->groupBy(fn (MealAssignment|MealPlanNote $entry): string => CarbonImmutable::parse($entry->date)->toDateString());

        return view('livewire.v2.calendar', [
            'days' => collect(range(0, 6))->map(fn (int $offset): CarbonImmutable => $monday->addDays($offset)),
            'entries' => $entries,
            'today' => $this->today(),
        ]);
    }

    private function today(): string
    {
        // ponytail: one timezone for everyone; per-user column when someone outside it joins
        return now(config('app.calendar_timezone'))->toDateString();
    }

    private function monday(): CarbonImmutable
    {
        $isDate = $this->week !== '' && Validator::make(['week' => $this->week], ['week' => 'date_format:Y-m-d'])->passes();

        return CarbonImmutable::parse($isDate ? $this->week : $this->today())->startOfWeek(CarbonInterface::MONDAY);
    }
}
