@props(['item'])

{{-- @var \App\Data\ActivityItem $item --}}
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
