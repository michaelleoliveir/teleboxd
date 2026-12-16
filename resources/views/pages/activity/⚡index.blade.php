<?php

use App\Models\User;
use App\Services\ActivityFeedService;
use App\Services\WatchStatsService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Activity |')] class extends Component
{
    use WithPagination;

    #[Computed]
    public function activity(): Paginator
    {
        $service = app(ActivityFeedService::class);

        return $service->paginateFor(Auth::user());
    }

    #[Computed]
    public function following(): Collection
    {
        return Auth::user()->following()->orderByPivot('id', 'desc')->limit(12)->get();
    
    }

    #[Computed]
    public function followingCount(): int
    {
        return Auth::user()->following()->count();
    }

    #[Computed]
    public function popular(): Collection
    {
        $service = app(WatchStatsService::class);

        return $service->mostWatchedSince(now()->subWeek(), 4);
    }

    #[Computed]
    public function suggestions(): Collection
    {
        return User::query()
            ->membersFor(Auth::id())
            ->whereNotIn('id', DB::table('follows')->select('followed_id')->where('follower_id', Auth::id()))
            ->withCount('followers')
            ->orderByDesc('followers_count')
            ->orderBy('id')
            ->limit(5)
            ->get();
    }
};
?>

@php
    $days = $this->activity->getCollection()->groupBy(fn ($item) => $item->occurredAt->toDateString());

    $dayLabel = function (string $date): string {
        $day = \Carbon\CarbonImmutable::parse($date);

        return match (true) {
            $day->isToday() => __('Today'),
            $day->isYesterday() => __('Yesterday'),
            $day->isCurrentYear() => $day->isoFormat('MMMM D'),
            default => $day->isoFormat('MMMM D, YYYY'),
        };
    };
@endphp

<div>
    <div class="mb-8">
        <div class="mb-2 text-xs tracking-[0.2em] text-tlbx-muted uppercase">{{ __('Friends') }}</div>
        <h1 class="font-serif text-3xl text-zinc-900 italic sm:text-4xl dark:text-white">{{ __('Activity') }}</h1>
    </div>

    <div class="grid grid-cols-1 gap-12 lg:grid-cols-[minmax(0,1fr)_18rem] xl:gap-16">
    <div class="min-w-0">
    @if ($this->activity->isEmpty())
        <div class="flex flex-col items-start gap-1">
            <p class="font-serif text-base text-zinc-900 italic dark:text-white">{{ __('Nothing here yet.') }}</p>
            <p class="text-xs text-tlbx-muted">{{ __('Follow people to see what they rate, favorite and like.') }}</p>
            <a href="{{ route('users.index') }}" wire:navigate
                class="mt-2 text-[10px] tracking-[0.15em] text-tlbx-primary uppercase underline-offset-4 hover:underline">
                {{ __('Find members') }}
            </a>
        </div>
    @else
        <div wire:loading.class="opacity-50" class="transition-opacity">
            @foreach ($days as $date => $items)
                <section wire:key="day-{{ $date }}" class="mb-10">
                    <h2 class="mb-1 text-xs tracking-[0.2em] text-tlbx-muted uppercase">{{ $dayLabel($date) }}</h2>

                    <ul class="divide-y divide-tlbx-border">
                        @foreach ($items as $item)
                            <li wire:key="activity-{{ $item->type }}-{{ $item->review?->id ?? $item->show->id }}-{{ $item->actor->id }}"
                                class="flex gap-3 py-4">
                                <a href="{{ route('users.profile', $item->actor) }}" wire:navigate class="shrink-0">
                                    <flux:avatar circle size="sm" :name="$item->actor->name" :initials="$item->actor->initials()" :src="$item->actor->avatar_url" />
                                </a>

                                <div class="min-w-0 flex-1">
                                    <p class="font-serif text-sm text-zinc-900 dark:text-white">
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

                                        <time datetime="{{ $item->occurredAt->toIso8601String() }}" class="ml-2 font-sans text-xs whitespace-nowrap text-tlbx-muted">
                                            {{ $item->occurredAt->format('H:i') }}
                                        </time>
                                    </p>

                                    @if ($item->review?->content)
                                        <p class="mt-2 line-clamp-3 font-serif text-sm leading-relaxed whitespace-pre-line text-zinc-700 dark:text-zinc-300">{{ $item->review->content }}</p>
                                    @endif
                                </div>

                                <a href="{{ route('shows.show', $item->show) }}" wire:navigate class="w-14 shrink-0 sm:w-16">
                                    <div class="aspect-2/3 overflow-hidden rounded-md border border-tlbx-border bg-tlbx-card">
                                        @if ($item->show->poster_path)
                                            <img src="https://image.tmdb.org/t/p/w185{{ $item->show->poster_path }}" alt="{{ $item->show->name }}"
                                                loading="lazy" class="h-full w-full object-cover" />
                                        @endif
                                    </div>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>

        @if ($this->activity->hasPages())
            <nav class="flex items-center justify-between" aria-label="{{ __('Pagination Navigation') }}">
                @if ($this->activity->onFirstPage())
                    <span class="text-[10px] tracking-[0.15em] text-tlbx-muted/40 uppercase">{{ __('Newer') }}</span>
                @else
                    <button type="button" wire:click="previousPage" x-on:click="window.scrollTo({ top: 0, behavior: 'smooth' })"
                        class="cursor-pointer text-[10px] tracking-[0.15em] text-tlbx-muted uppercase hover:text-tlbx-primary">
                        {{ __('Newer') }}
                    </button>
                @endif

                @if ($this->activity->hasMorePages())
                    <button type="button" wire:click="nextPage" x-on:click="window.scrollTo({ top: 0, behavior: 'smooth' })"
                        class="cursor-pointer text-[10px] tracking-[0.15em] text-tlbx-muted uppercase hover:text-tlbx-primary">
                        {{ __('Older') }}
                    </button>
                @else
                    <span class="text-[10px] tracking-[0.15em] text-tlbx-muted/40 uppercase">{{ __('Older') }}</span>
                @endif
            </nav>
        @endif
    @endif
    </div>

    <aside class="flex flex-col gap-10">
        <section>
            <div class="mb-3 flex items-baseline justify-between border-b border-tlbx-border pb-1.5">
                <h2 class="text-xs tracking-[0.2em] text-tlbx-muted uppercase">{{ __('You follow') }}</h2>
                <a href="{{ route('users.follows', ['user' => auth()->user(), 'type' => 'following']) }}" wire:navigate
                    class="text-xs text-tlbx-muted tabular-nums hover:text-tlbx-primary">{{ $this->followingCount }}</a>
            </div>

            @if ($this->following->isEmpty())
                <p class="text-xs text-tlbx-muted">{{ __("You don't follow anyone yet.") }}</p>
            @else
                <div class="flex flex-wrap gap-2">
                    @foreach ($this->following as $person)
                        <a href="{{ route('users.profile', $person) }}" wire:navigate title="{{ $person->name }}">
                            <flux:avatar circle size="sm" :name="$person->name" :initials="$person->initials()" :src="$person->avatar_url" />
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        <section>
            <div class="mb-3 border-b border-tlbx-border pb-1.5">
                <h2 class="text-xs tracking-[0.2em] text-tlbx-muted uppercase">{{ __('Popular this week') }}</h2>
            </div>

            @if ($this->popular->isEmpty())
                <p class="font-serif text-sm text-zinc-900 italic dark:text-white">{{ __('A quiet week so far.') }}</p>
                <p class="mt-0.5 text-xs text-tlbx-muted">{{ __('Shows people watch this week will show up here.') }}</p>
            @else
                <div class="grid grid-cols-4 gap-2">
                    @foreach ($this->popular as $show)
                        <a href="{{ route('shows.show', $show) }}" wire:navigate class="group min-w-0" title="{{ $show->name }}">
                            <div class="aspect-2/3 overflow-hidden rounded-xs border border-tlbx-border bg-tlbx-card">
                                @if ($show->poster_path)
                                    <img src="https://image.tmdb.org/t/p/w185{{ $show->poster_path }}" alt="{{ $show->name }}"
                                        loading="lazy" class="h-full w-full object-cover transition-opacity group-hover:opacity-80" />
                                @endif
                            </div>
                            <div class="mt-1 truncate text-[10px] text-tlbx-muted">{{ trans_choice(':count watching|:count watching', $show->watchers_count) }}</div>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        <section>
            <div class="mb-1 flex items-baseline justify-between border-b border-tlbx-border pb-1.5">
                <h2 class="text-xs tracking-[0.2em] text-tlbx-muted uppercase">{{ __('People to follow') }}</h2>
                <a href="{{ route('users.index') }}" wire:navigate
                    class="text-[10px] tracking-[0.15em] text-tlbx-muted uppercase hover:text-tlbx-primary">{{ __('All') }}</a>
            </div>

            @if ($this->suggestions->isEmpty())
                <p class="mt-2 text-xs text-tlbx-muted">{{ __('You already follow everyone here.') }}</p>
            @else
                <ul class="divide-y divide-tlbx-border">
                    @foreach ($this->suggestions as $person)
                        <li wire:key="suggestion-{{ $person->id }}" class="flex items-center gap-2.5 py-2.5">
                            <a href="{{ route('users.profile', $person) }}" wire:navigate class="group flex min-w-0 flex-1 items-center gap-2.5">
                                <flux:avatar circle size="sm" :name="$person->name" :initials="$person->initials()" :src="$person->avatar_url" />
                                <span class="min-w-0">
                                    <span class="block truncate text-sm font-semibold text-zinc-900 transition-colors group-hover:text-tlbx-blue dark:text-white">{{ $person->name }}</span>
                                    <span class="block text-xs text-tlbx-muted">{{ trans_choice(':count follower|:count followers', $person->followers_count) }}</span>
                                </span>
                            </a>
                            <livewire:pages::users.follow-button :user="$person" :compact="true" :key="'suggestion-follow-' . $person->id" />
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </aside>
    </div>
</div>