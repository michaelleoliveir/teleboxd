<?php

namespace App\Http\Controllers;

use App\Models\Show;
use App\Services\ActivityFeedService;
use App\Services\WatchStatsService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

class ShowController extends Controller
{
    public function index(WatchStatsService $service, ActivityFeedService $feedService): View
    {
        $user = Auth::user();

        $shows = Show::query()
            ->with('actors')
            ->whereNotNull(['poster_path', 'popularity', 'first_air_date'])
            ->orderByRaw('popularity - ((CURRENT_DATE - first_air_date) * 7.5) DESC')
            ->limit(9)
            ->get();

        $actors = $shows->pluck('actors')->flatten()->unique('id')->whereNotNull('profile_path')->take(9);

        $episodesWatched = $service->watchedEpisodesCount($user);
        $hoursWatched = $service->hoursWatched($user);
        $showsCompleted = $service->showsCompletedCount($user);

        $activity = $feedService->recentFor($user);
        $popular = $service->mostWatchedSince(now()->subWeek());

        return view('main', compact('shows', 'actors', 'episodesWatched', 'hoursWatched', 'showsCompleted', 'activity', 'popular'));
    }

    public function show(Show $show): View
    {
        $show->load([
            'genres',
            'actors',
            'reviews' => fn ($q) => $q->withLikedBy(Auth::id())->latest(),
            'reviews.user',
            'seasons',
        ]);

        return view('show', compact('show'));
    }
}
