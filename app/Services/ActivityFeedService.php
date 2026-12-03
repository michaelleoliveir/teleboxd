<?php

namespace App\Services;

use App\Data\ActivityItem;
use App\Models\Review;
use App\Models\Show;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ActivityFeedService
{
    /**
     * @return Collection<int, \stdClass>
     */
    private function rows(User $viewer, int $limit): Collection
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
            ->orderByDesc('subject_id')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Collection<int, ActivityItem>
     */
    public function recentFor(User $viewer, int $limit = 6): Collection
    {
        $rows = $this->rows($viewer, $limit);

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
}
