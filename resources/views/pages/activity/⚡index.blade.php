<?php

use App\Services\ActivityFeedService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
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
};
?>

<div>
    @foreach ($this->activity as $item)
        <p>{{ $item->actor->name }}: {{ $item->type }} · {{ $item->show->name }}</p>
    @endforeach
    {{ $this->activity->links() }}
</div>  