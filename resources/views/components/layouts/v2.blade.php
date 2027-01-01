<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="theme-cobalt theme-v2 min-h-screen bg-white text-zinc-900 antialiased dark:bg-zinc-900 dark:text-zinc-100">
        @php
            $links = [
                ['Calendar', 'calendar', 'v2.calendar', 'v2.*'],
                ['Groceries', 'shopping-cart', 'grocery-lists.index', 'grocery-lists.*'],
                ['Recipes', 'book-open', 'recipes.index', 'recipes.*'],
            ];
        @endphp

        <flux:header class="border-b border-white/10 bg-cobalt-800 text-white">
            <div class="mx-auto flex h-16 w-full max-w-6xl items-center gap-4 lg:gap-10">
                <flux:sidebar.toggle class="text-white! hover:bg-white/15! lg:hidden" icon="bars-2" inset="left" />

                <a href="{{ route('v2.calendar') }}" class="flex items-center gap-2 text-xl font-bold" wire:navigate>
                    <x-app-logo-icon class="size-8 fill-current" aria-hidden="true" />
                    {{ config('app.name') }}
                </a>

                <nav class="hidden gap-7 text-sm font-medium lg:flex" aria-label="{{ __('Main') }}">
                    @foreach ($links as [$label, $icon, $route, $pattern])
                        <a
                            href="{{ route($route) }}"
                            class="text-white/75 underline-offset-8 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white aria-[current=page]:text-white aria-[current=page]:underline aria-[current=page]:decoration-2"
                            @if (request()->routeIs($pattern)) aria-current="page" @endif
                            wire:navigate
                        >{{ __($label) }}</a>
                    @endforeach
                </nav>

                <flux:spacer />

                <flux:dropdown position="bottom" align="end">
                    <flux:profile
                        class="cursor-pointer hover:bg-white/15! [&_svg]:text-white/80!"
                        :initials="auth()->user()->initials()"
                        aria-label="{{ __('User menu') }}"
                    />

                    <flux:menu>
                        <div class="grid px-2 py-1.5 text-sm leading-tight">
                            <span class="truncate font-semibold">{{ auth()->user()->name }}</span>
                            <span class="truncate text-xs">{{ auth()->user()->email }}</span>
                        </div>

                        <flux:menu.separator />

                        <flux:menu.item :href="route('settings.profile')" icon="cog" wire:navigate>{{ __('Settings') }}</flux:menu.item>
                        <flux:menu.item :href="route('dashboard')" icon="arrow-uturn-left" wire:navigate>{{ __('Back to current site') }}</flux:menu.item>

                        <flux:menu.separator />

                        <form method="POST" action="{{ route('logout') }}" class="w-full">
                            @csrf
                            <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full">
                                {{ __('Log Out') }}
                            </flux:menu.item>
                        </form>
                    </flux:menu>
                </flux:dropdown>
            </div>
        </flux:header>

        <flux:sidebar collapsible="mobile" sticky class="border-e border-zinc-200 bg-zinc-50 lg:hidden dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.toggle class="lg:hidden" icon="x-mark" />

            <flux:navlist variant="outline">
                @foreach ($links as [$label, $icon, $route, $pattern])
                    <flux:navlist.item :$icon :href="route($route)" :current="request()->routeIs($pattern)" wire:navigate>
                        {{ __($label) }}
                    </flux:navlist.item>
                @endforeach
            </flux:navlist>
        </flux:sidebar>

        <flux:main>
            <div class="mx-auto w-full max-w-6xl">
                {{ $slot }}
            </div>
        </flux:main>

        <x-flash-messages />

        @fluxScripts
    </body>
</html>
