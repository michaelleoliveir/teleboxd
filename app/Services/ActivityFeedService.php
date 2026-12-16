<?php

namespace App\Services;

use App\Data\ActivityItem;
use App\Models\Review;
use App\Models\Show;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ActivityFeedService
{
    private function query(User $viewer): Builder
    {
        $following = DB::table('follows')->select('followed_id')->where('follower_id', $viewer->id);
        $activeReviews = DB::table('reviews')->select('id')->whereNull('deleted_at');

        $reviews = DB::table('reviews')
            ->selectRaw("'review' as type, user_id, id as subject_id, created_at")
            ->whereIn('user_id', $following)
            ->whereNull('deleted_at');

        $favorites = DB::table('favorites')
            ->selectRaw("'favorite' as type, user_id, show_id as subject_id, created_at")
            ->whereIn('user_id', $following);

        $likes = DB::table('review_likes')
            ->selectRaw("'review_like' as type, user_id, review_id as subject_id, created_at")
            ->whereIn('user_id', $following)
            ->whereIn('review_id', $activeReviews);

        return $reviews
            ->unionAll($favorites)
            ->unionAll($likes)
            ->orderByDesc('created_at')
            ->orderBy('type')
            ->orderByDesc('subject_id');
    }

    /**
     * @param  Collection<int, \stdClass>  $rows
     * @return Collection<int, ActivityItem>
     */
    private function hydrate(Collection $rows): Collection
    {
        $reviewIds = $rows->whereIn('type', ['review', 'review_like'])->pluck('subject_id');
        $showsIds = $rows->where('type', 'favorite')->pluck('subject_id');

        $actors = User::whereIn('id', $rows->pluck('user_id'))->get()->keyBy('id');
        $reviews = Review::with(['show', 'user'])->whereIn('id', $reviewIds)->get()->keyBy('id');
        $shows = Show::whereIn('id', $showsIds)->get()->keyBy('id');

        return $rows->map(fn ($row) => match ($row->type) {
            'review', 'review_like' => new ActivityItem(
                type: $row->type,
                actor: $actors[$row->user_id],
                occurredAt: CarbonImmutable::parse($row->created_at),
                show: $reviews[$row->subject_id]->show,
                review: $reviews[$row->subject_id]
            ),
            'favorite' => new ActivityItem(
                type: $row->type,
                actor: $actors[$row->user_id],
                occurredAt: CarbonImmutable::parse($row->created_at),
                show: $shows[$row->subject_id],
            ),
            default => throw new \LogicException("Tipo desconhecido: {$row->type}"),
        });
    }

    /**
     * @return Collection<int, ActivityItem>
     */
    public function recentFor(User $viewer, int $limit = 6): Collection
    {
        return $this->hydrate($this->query($viewer)->limit($limit)->get());
    }

    /**
     * @return Paginator<int, ActivityItem>
     */
    public function paginateFor(User $viewer, int $perPage = 20): Paginator
    {
        $currentPage = Paginator::resolveCurrentPage();

        $rows = $this->query($viewer)
            ->offset(($currentPage - 1) * $perPage)
            ->limit($perPage + 1)
            ->get();

        return new Paginator($this->hydrate($rows), $perPage, $currentPage);
    }
}
