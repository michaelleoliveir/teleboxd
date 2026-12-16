<x-layouts::app :title="__('Home |')">
    <div class="mb-9 flex flex-wrap items-end justify-between gap-6">
        <div>
            <div class="mb-2 text-xs tracking-[0.2em] text-tlbx-muted uppercase">{{ now()->format('F j, Y') }}</div>
            <h1 class="font-serif text-3xl text-zinc-900 italic sm:text-4xl dark:text-white">
                {{ __('Welcome back, :name.', ['name' => \Illuminate\Support\Facades\Auth::user()->name]) }}
            </h1>
        </div>

        <div class="flex gap-8 text-right">
            <div>
                <div class="font-serif text-3xl text-zinc-900 dark:text-white">{{ $episodesWatched }}</div>
                <div class="text-[10px] tracking-[0.15em] text-tlbx-muted uppercase">{{ __('Episodes') }}</div>
            </div>
            <div>
                <div class="font-serif text-3xl text-zinc-900 dark:text-white">{{ number_format($hoursWatched, 0) }}h</div>
                <div class="text-[10px] tracking-[0.15em] text-tlbx-muted uppercase">{{ __('Hours') }}</div>
            </div>
            <div>
                <div class="font-serif text-3xl text-zinc-900 dark:text-white">{{ $showsCompleted }}</div>
                <div class="text-[10px] tracking-[0.15em] text-tlbx-muted uppercase">{{ __('Completed') }}</div>
            </div>
        </div>
    </div>

    @if ($shows->isNotEmpty())
        <section class="mb-10">
            <div class="mb-4 text-xs tracking-[0.2em] text-tlbx-muted uppercase">{{ __('Trending') }}</div>

            <div class="tlbx-scrollrow flex gap-5 overflow-x-auto px-1 pb-3">
                @foreach ($shows as $show)
                    <a href="{{ route('shows.show', $show) }}" class="w-32 shrink-0">
                        <x-poster-card
                            :poster="$show->poster_path ? 'https://image.tmdb.org/t/p/w500'.$show->poster_path : null"
                            :title="$show->name"
                            :rating="$show->average_rating"
                        />
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <div class="mb-10 grid grid-cols-1 gap-10 md:grid-cols-2">
        <section>
            <div class="mb-3 flex items-baseline justify-between gap-4">
                <div class="text-xs tracking-[0.2em] text-tlbx-muted uppercase">{{ __('Friends activity') }}</div>
                @if ($activity->isNotEmpty())
                    <a href="{{ route('activity.index') }}" wire:navigate
                        class="text-[10px] tracking-[0.15em] text-tlbx-muted uppercase underline-offset-4 hover:text-tlbx-primary hover:underline">
                        {{ __('View all') }}
                    </a>
                @endif
            </div>

            @if ($activity->isEmpty())
                <div class="flex flex-col items-start gap-1">
                    <p class="font-serif text-base text-zinc-900 italic dark:text-white">{{ __('Nothing here yet.') }}</p>
                    <p class="text-xs text-tlbx-muted">{{ __('Follow people to see what they rate, favorite and like.') }}</p>
                    <a href="{{ route('users.index') }}" wire:navigate
                        class="mt-2 text-[10px] tracking-[0.15em] text-tlbx-primary uppercase underline-offset-4 hover:underline">
                        {{ __('Find members') }}
                    </a>
                </div>
            @else
                <ul class="flex flex-col gap-3 font-serif text-sm text-zinc-900 dark:text-white">
                    @foreach ($activity as $item)
                        <li>
                            <span>
                                <a href="{{ route('users.profile', $item->actor) }}" wire:navigate class="italic hover:text-tlbx-primary">{{ $item->actor->name }}</a>

                                @if ($item->type === 'review')
                                    {{ __('rated') }}
                                    <a href="{{ route('shows.show', $item->show) }}" wire:navigate class="font-bold hover:text-tlbx-primary">{{ $item->show->name }}</a>
                                    <span class="text-tlbx-orange" aria-label="{{ trans_choice(':count star|:count stars', $item->review->rating) }}">{{ str_repeat('★', $item->review->rating) }}</span>
                                @elseif ($item->type === 'favorite')
                                    {{ __('favorited') }}
                                    <a href="{{ route('shows.show', $item->show) }}" wire:navigate class="font-bold hover:text-tlbx-primary">{{ $item->show->name }}</a>
                                @else
                                    {{ __('liked') }}
                                    @if ($item->review->user)
                                        <a href="{{ route('users.profile', $item->review->user) }}" wire:navigate class="italic hover:text-tlbx-primary">{{ $item->review->user->name }}</a>{{ __("'s review of") }}
                                    @else
                                        {{ __('a review of') }}
                                    @endif
                                    <a href="{{ route('shows.show', $item->show) }}" wire:navigate class="font-bold hover:text-tlbx-primary">{{ $item->show->name }}</a>
                                @endif
                            </span>
                            <time datetime="{{ $item->occurredAt->toIso8601String() }}" class="ml-2 font-sans text-xs whitespace-nowrap text-tlbx-muted">
                                {{ $item->occurredAt->diffForHumans(short: true) }}
                            </time>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section>
            <div class="mb-3 text-xs tracking-[0.2em] text-tlbx-muted uppercase">{{ __('Popular this week') }}</div>

            @if ($popular->isEmpty())
                <div class="flex flex-col items-start gap-1">
                    <p class="font-serif text-base text-zinc-900 italic dark:text-white">{{ __('A quiet week so far.') }}</p>
                    <p class="text-xs text-tlbx-muted">{{ __('Shows people watch this week will show up here.') }}</p>
                </div>
            @else
                <div class="grid grid-cols-5 gap-3">
                    @foreach ($popular as $show)
                        <a href="{{ route('shows.show', $show) }}" wire:navigate class="group min-w-0">
                            <div class="aspect-2/3 overflow-hidden rounded-md border border-tlbx-border bg-tlbx-card">
                                @if ($show->poster_path)
                                    <img src="https://image.tmdb.org/t/p/w185{{ $show->poster_path }}" alt="{{ $show->name }}"
                                        loading="lazy" class="h-full w-full object-cover transition-opacity group-hover:opacity-80" />
                                @else
                                    <div class="tlbx-stripe h-full w-full"></div>
                                @endif
                            </div>
                            <div class="mt-1.5 truncate text-[11px] text-tlbx-muted">
                                {{ trans_choice(':count watching|:count watching', $show->watchers_count) }}
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    @if ($actors->isNotEmpty())
        <section>
            <div class="mb-4 flex items-baseline justify-between gap-4">
                <div class="text-xs tracking-[0.2em] text-tlbx-muted uppercase">{{ __('Trending cast') }}</div>
                <div class="font-serif text-sm text-tlbx-muted italic">{{ __("who's in what you're watching") }}</div>
            </div>

            <div class="tlbx-scrollrow flex gap-6 overflow-x-auto px-1 pb-3">
                @foreach ($actors as $actor)
                    <x-actor-card
                        :photo="$actor->profile_path ? 'https://image.tmdb.org/t/p/w185'.$actor->profile_path : null"
                        :name="$actor->name"
                    />
                @endforeach
            </div>
        </section>
    @endif
</x-layouts::app>