@props(['person'])

<div {{ $attributes->merge(['class' => 'grid grid-cols-[minmax(0,1fr)_2rem] items-center gap-x-4 py-2.5 text-xs text-tlbx-muted sm:grid-cols-[minmax(0,1fr)_4.5rem_4.5rem_4.5rem_2rem]']) }}>
    <a href="{{ route('users.profile', $person) }}" wire:navigate class="group flex min-w-0 items-center gap-2.5">
        <flux:avatar circle :name="$person->name" :initials="$person->initials()" :src="$person->avatar_url" />
        <span class="min-w-0">
            <span class="block truncate text-base leading-tight font-semibold text-zinc-900 transition-colors group-hover:text-tlbx-blue dark:text-white">{{ $person->name }}</span>
            <span class="block truncate">
                {{ trans_choice(':count follower|:count followers', $person->followers_count) }}, {{ __('following :count', ['count' => $person->following_count]) }}
            </span>
        </span>
    </a>

    <span class="flex items-center gap-1.5 tabular-nums max-sm:hidden">
        <flux:icon.eye variant="micro" class="size-4 text-tlbx-primary" />
        <span class="sr-only">{{ __('Watched') }}</span>
        {{ $person->watched_count }}
    </span>
    <span class="flex items-center gap-1.5 tabular-nums max-sm:hidden">
        <flux:icon.pencil-square variant="micro" class="size-4 text-tlbx-blue" />
        <span class="sr-only">{{ __('Reviews') }}</span>
        {{ $person->reviews_count }}
    </span>
    <span class="flex items-center gap-1.5 tabular-nums max-sm:hidden">
        <flux:icon.heart variant="micro" class="size-4 text-tlbx-orange" />
        <span class="sr-only">{{ __('Favorites') }}</span>
        {{ $person->favorites_count }}
    </span>

    @if ($person->id !== \Illuminate\Support\Facades\Auth::id())
        <livewire:pages::users.follow-button :user="$person" :compact="true" :key="'follow-' . $person->id" />
    @endif
</div>
