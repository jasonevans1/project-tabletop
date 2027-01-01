<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Calendar') }}</flux:heading>
            <flux:text class="mt-1" aria-live="polite">
                {{ $days->first()->translatedFormat($days->first()->isSameYear($days->last()) ? 'M j' : 'M j, Y') }} – {{ $days->last()->translatedFormat('M j, Y') }}
            </flux:text>
        </div>

        <div class="flex gap-2">
            <flux:button size="sm" icon="chevron-left" wire:click="previousWeek" aria-label="{{ __('Previous week') }}" />
            <flux:button size="sm" wire:click="thisWeek">{{ __('This week') }}</flux:button>
            <flux:button size="sm" icon="chevron-right" wire:click="nextWeek" aria-label="{{ __('Next week') }}" />
        </div>
    </div>

    <ul class="grid gap-2 lg:grid-cols-7">
        @foreach ($days as $day)
            @php($isToday = $day->toDateString() === $today)
            <li
                wire:key="day-{{ $day->toDateString() }}"
                @if ($isToday) aria-current="date" @endif
                @class(['flex min-w-0 flex-col gap-2 rounded-xl bg-zinc-100 p-2 dark:bg-zinc-800', 'ring-2 ring-accent' => $isToday])
            >
                <div class="flex items-start justify-between gap-1 px-1 lg:flex-col">
                    <h2>
                        <span class="block text-xs font-medium text-zinc-600 dark:text-zinc-400">{{ $day->translatedFormat('l') }}<span class="sr-only">,</span></span>
                        <span class="block text-lg/6 font-semibold">{{ $day->translatedFormat('F j') }}</span>
                    </h2>
                    @if ($isToday)
                        <flux:badge size="sm" color="blue">{{ __('Today') }}</flux:badge>
                    @endif
                </div>

                @if ($entries->has($day->toDateString()))
                    <ul class="flex flex-col gap-2">
                        @foreach ($entries[$day->toDateString()] as $entry)
                            @if ($entry instanceof \App\Models\MealPlanNote)
                                <li wire:key="note-{{ $entry->id }}" class="rounded-lg border border-dashed border-zinc-300 px-3 py-2 break-words dark:border-zinc-600">
                                    <p class="text-xs text-zinc-600 dark:text-zinc-400">{{ __(ucfirst($entry->meal_type->value)) }} · {{ __('Note') }}</p>
                                    <p class="text-sm font-semibold">{{ $entry->title }}</p>
                                    @if ($entry->details)
                                        <p class="text-xs whitespace-pre-line text-zinc-600 dark:text-zinc-400">{{ $entry->details }}</p>
                                    @endif
                                </li>
                            @else
                                <li wire:key="meal-{{ $entry->id }}" class="rounded-lg bg-white px-3 py-2 break-words shadow dark:bg-zinc-900">
                                    <p class="text-xs text-zinc-600 dark:text-zinc-400">{{ __(ucfirst($entry->meal_type->value)) }}</p>
                                    <p class="text-sm font-semibold">{{ $entry->recipe->name }}</p>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                @else
                    <p class="px-1 text-xs text-zinc-600 dark:text-zinc-400">{{ __('Nothing planned') }}</p>
                @endif
            </li>
        @endforeach
    </ul>
</div>
