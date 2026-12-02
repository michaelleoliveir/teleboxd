<?php

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Members |')] class extends Component
{
    #[Computed]
    public function featured(): Collection
    {
        return User::query()
            ->membersFor(Auth::id())
            ->withListStats()
            ->with('favorites', fn ($q) => $q->latest('favorites.created_at')->limit(4))
            ->orderByDesc('followers_count')
            ->orderBy('id')
            ->limit(5)
            ->get();
    }

    #[Computed]
    public function members(): Collection
    {
        return User::query()
            ->membersFor(Auth::id())
            ->whereKeyNot($this->featured->modelKeys())
            ->withListStats()
            ->orderByDesc('followers_count')
            ->orderBy('id')
            ->limit(10)
            ->get();
    }
};
?>

<div>
    <div class="mb-10">
        <div class="mb-2 text-xs tracking-[0.2em] text-tlbx-muted uppercase">{{ __('Community') }}</div>
        <h1 class="font-serif text-3xl text-zinc-900 italic sm:text-4xl dark:text-white">{{ __('Members') }}</h1>
    </div>

    @if ($this->featured->isEmpty())
        <p class="font-serif text-sm text-tlbx-muted italic">{{ __('No other members yet.') }}</p>
    @else
        <section class="mb-14 grid grid-cols-2 gap-x-6 gap-y-10 sm:grid-cols-3 lg:grid-cols-5">
            @foreach ($this->featured as $person)
                <div wire:key="featured-{{ $person->id }}" class="flex min-w-0 flex-col items-center text-center">
                    <div class="relative">
                        <a href="{{ route('users.profile', $person) }}" wire:navigate class="block">
                            @if ($person->avatar_path)
                                <img src="{{ $person->avatar_url }}" alt="{{ $person->name }}"
                                    class="size-28 rounded-full object-cover sm:size-32">
                            @else
                                <flux:avatar circle :name="$person->name" :initials="$person->initials()" class="size-28 text-2xl sm:size-32" />
                            @endif
                        </a>
                        <div class="absolute right-1 bottom-1">
                            <livewire:pages::users.follow-button :user="$person" :compact="true" :key="'featured-follow-' . $person->id" />
                        </div>
                    </div>

                    <a href="{{ route('users.profile', $person) }}" wire:navigate
                        class="mt-3 max-w-full truncate text-sm font-semibold text-zinc-900 transition-colors hover:text-tlbx-blue dark:text-white">
                        {{ $person->name }}
                    </a>
                    <div class="mt-0.5 text-xs text-tlbx-muted">
                        {{ __(':count watched', ['count' => $person->watched_count]) }}
                        <span aria-hidden="true">·</span>
                        {{ trans_choice(':count review|:count reviews', $person->reviews_count) }}
                    </div>

                    <div class="mt-3 grid w-full max-w-44 grid-cols-4 gap-1">
                        @foreach ($person->favorites as $show)
                            <a href="{{ route('shows.show', $show) }}" wire:navigate title="{{ $show->name }}"
                                class="aspect-2/3 overflow-hidden rounded-xs border border-tlbx-border bg-tlbx-card">
                                @if ($show->poster_path)
                                    <img src="https://image.tmdb.org/t/p/w185{{ $show->poster_path }}" alt="{{ $show->name }}"
                                        loading="lazy" class="h-full w-full object-cover" />
                                @endif
                            </a>
                        @endforeach
                        @for ($i = $person->favorites->count(); $i < 4; $i++)
                            <div class="tlbx-stripe aspect-2/3 rounded-xs border border-tlbx-border" aria-hidden="true"></div>
                        @endfor
                    </div>
                </div>
            @endforeach
        </section>

        @if ($this->members->isNotEmpty())
            <div class="divide-y divide-tlbx-border border-y border-tlbx-border">
                @foreach ($this->members as $person)
                    <x-user-row :person="$person" wire:key="member-{{ $person->id }}" />
                @endforeach
            </div>
        @endif

        <div class="mt-4 text-right">
            <a href="{{ route('users.all') }}" wire:navigate
                class="text-[10px] tracking-[0.15em] text-tlbx-muted uppercase underline-offset-4 hover:text-tlbx-primary hover:underline">
                {{ __('View more') }}
            </a>
        </div>
    @endif
</div>