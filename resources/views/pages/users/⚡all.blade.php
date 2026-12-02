<?php

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('All Members |')] class extends Component
{
    public string $search = '';
    public string $sort = 'followers';

    #[Computed]
    public function members(): Collection
    {
        [$column, $direction] = match ($this->sort) {
            'reviews' => ['reviews_count', 'desc'],
            'recent' => ['created_at', 'desc'],
            'name' => ['name', 'asc'],
            default => ['followers_count', 'desc'],
        };

        return User::query()
            ->membersFor(Auth::id())
            ->withListStats()
            ->when($this->search, fn ($q, $term) => $q->where('name', 'ilike', "%{$term}%"))
            ->orderBy($column, $direction)
            ->orderBy('id')
            ->get();
    }
};
?>

<div>
    <div class="mb-9">
        <a href="{{ route('users.index') }}" wire:navigate
            class="mb-2 inline-block text-xs tracking-[0.2em] text-tlbx-muted uppercase hover:text-tlbx-primary">{{ __('Members') }}</a>
        <h1 class="font-serif text-3xl text-zinc-900 italic sm:text-4xl dark:text-white">{{ __('All members') }}</h1>
    </div>

    <div class="mb-6 flex flex-wrap items-end gap-6">
        <div class="flex flex-col gap-1.5">
            <span class="text-[10px] tracking-[0.15em] text-tlbx-muted uppercase">{{ __('Search') }}</span>
            <flux:input wire:model.live.debounce.300ms="search" :placeholder="__('Search members...')"
                icon="magnifying-glass" autocomplete="off" class="w-56" />
        </div>

        <div class="flex flex-col gap-1.5">
            <span class="text-[10px] tracking-[0.15em] text-tlbx-muted uppercase">{{ __('Sort by') }}</span>
            <flux:select wire:model.live="sort" class="max-w-48">
                <flux:select.option value="followers">{{ __('Most followed') }}</flux:select.option>
                <flux:select.option value="reviews">{{ __('Most reviews') }}</flux:select.option>
                <flux:select.option value="recent">{{ __('Newest') }}</flux:select.option>
                <flux:select.option value="name">{{ __('Name (A–Z)') }}</flux:select.option>
            </flux:select>
        </div>
    </div>

    @if ($this->members->isEmpty())
        <p class="font-serif text-sm text-tlbx-muted italic">{{ __('No members found.') }}</p>
    @else
        <div wire:loading.class="opacity-50" class="divide-y divide-tlbx-border border-y border-tlbx-border transition-opacity">
            @foreach ($this->members as $person)
                <x-user-row :person="$person" wire:key="member-{{ $person->id }}" />
            @endforeach
        </div>
    @endif
</div>