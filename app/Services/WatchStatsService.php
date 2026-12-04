<?php

namespace App\Services;

use App\Models\Show;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class WatchStatsService
{
    public function watchedEpisodesCount(User $user, ?Show $show = null): int
    {
        $query = $user->watchedSeasons();

        if ($show) {
            $query->where('show_id', $show->id);
        }

        return (int) $query->sum('last_watched_episode');
    }

    public function watchedSeasonsCount(User $user, ?Show $show = null): int
    {
        $query = $user->watchedSeasons();

        if ($show) {
            $query->where('show_id', $show->id);
        }

        return (int) $query->whereColumn('watched_seasons.last_watched_episode', '>=', 'seasons.episode_count')->count();
    }

    /**
     * @param  Collection<int, int>  $usersIds
     * @return array<int, int>
     */
    public function watchedSeasonsCountForUsers(Collection $usersIds, Show $show): array
    {
        return DB::table('watched_seasons')
            ->join('seasons', 'seasons.id', '=', 'watched_seasons.season_id')
            ->where('seasons.show_id', $show->id)
            ->whereIn('watched_seasons.user_id', $usersIds)
            ->whereColumn('watched_seasons.last_watched_episode', '>=', 'seasons.episode_count')
            ->groupBy('watched_seasons.user_id')
            ->select('watched_seasons.user_id', DB::raw('count(*) as total'))
            ->pluck('total', 'user_id')
            ->all();
    }

    public function hoursWatched(User $user): float
    {
        $totalMinutes = DB::table('watched_seasons')
            ->join('seasons', 'seasons.id', '=', 'watched_seasons.season_id')
            ->join('shows', 'shows.id', '=', 'seasons.show_id')
            ->where('watched_seasons.user_id', $user->id)
            ->selectRaw('SUM(watched_seasons.last_watched_episode * shows.episode_run_time) as total_minutes')
            ->value('total_minutes');

        return (float) $totalMinutes / 60;
    }

    public function showsCompletedCount(User $user): int
    {
        return DB::table('watched_seasons')
            ->join('seasons', 'seasons.id', '=', 'watched_seasons.season_id')
            ->join('shows', 'shows.id', '=', 'seasons.show_id')
            ->where('watched_seasons.user_id', $user->id)
            ->whereColumn('watched_seasons.last_watched_episode', '>=', 'seasons.episode_count')
            ->groupBy('shows.id', 'shows.number_of_seasons')
            ->havingRaw('COUNT(*) = shows.number_of_seasons')
            ->select('shows.id')
            ->count();
    }

    /**
     * @return Collection<int, Show>
     */
    public function mostWatchedSince(CarbonImmutable $since, int $limit = 5): Collection
    {
        return Show::query()
            ->select('shows.*')
            ->selectRaw('count(distinct watched_seasons.user_id) as watchers_count')
            ->join('seasons', 'seasons.show_id', '=', 'shows.id')
            ->join('watched_seasons', 'watched_seasons.season_id', '=', 'seasons.id')
            ->where('watched_seasons.updated_at', '>=', $since)
            ->groupBy('shows.id')
            ->orderByDesc('watchers_count')
            ->orderBy('shows.id')
            ->limit($limit)
            ->get();
    }
}
