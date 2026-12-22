<?php

namespace Database\Seeders;

use App\Models\Review;
use App\Models\ReviewLike;
use App\Models\Season;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class CommunitySeeder extends Seeder
{
    private const EMAIL_DOMAIN = '@seed.teleboxd.test';

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->cleanup();

        $users = $this->seedUsers();
        $this->seedFollows($users);
        $this->seedWatched($users);
        $this->seedReviews($users);
        $this->seedLikes($users);
        $this->seedFavorites($users);
    }

    /**
     * @return Collection<int, User>
     */
    private function seedUsers(): Collection
    {
        $users = User::factory()
            ->count(40)
            ->state(fn () => ['email' => fake()->unique()->userName() . self::EMAIL_DOMAIN])
            ->create();

        foreach ($users as $user) {
            try {
                $response = Http::timeout(10)->get('https://api.dicebear.com/9.x/notionists/png', [
                    'seed' => $user->slug,
                    'size' => 256,
                ]);

                if ($response->successful()) {
                    $path = "avatars/seed-{$user->id}.png";
                    Storage::disk('public')->put($path, $response->body());

                    $user->update(['avatar_path' => $path]);
                }
            } catch (ConnectionException) {
                continue;
            }
        }

        return $users;
    }

    /**
     * @param  Collection<int, User>  $users
     */
    private function seedFollows(Collection $users): void
    {
        foreach ($users as $user) {
            $toFollow = $users
                ->except([$user->id])
                ->random(rand(3, 15));

            $user->following()->attach($toFollow->modelKeys());
        }

        User::find(1)?->following()->syncWithoutDetaching($users->random(10)->modelKeys());
    }

    /**
     * @param  Collection<int, User>  $users
     */
    private function seedWatched(Collection $users): void
    {
        $seasonsByShow = Season::where('episode_count', '>', 0)
            ->orderBy('season_number')
            ->get(['id', 'show_id', 'season_number', 'episode_count'])
            ->groupBy('show_id');

        foreach ($users as $user) {
            $attach = [];

            foreach ($seasonsByShow->keys()->random(rand(2, 8)) as $showId) {
                $seasons = $seasonsByShow[$showId];
                $watchedUntil = rand(1, $seasons->count());

                foreach ($seasons->take($watchedUntil) as $index => $season) {
                    $date = rand(1, 4) === 1
                        ? fake()->dateTimeBetween('-7 days')
                        : fake()->dateTimeBetween('-60 days', '-8 days');

                    $attach[$season->id] = [
                        'last_watched_episode' => $index === $watchedUntil - 1 ? rand(1, $season->episode_count) : $season->episode_count,
                        'created_at' => $date,
                        'updated_at' => $date,
                    ];
                }

            }

            $user->watchedSeasons()->attach($attach);
        }
    }

    /**
     * @param  Collection<int, User>  $users
     */
    private function seedReviews(Collection $users): void
    {
        foreach ($users as $user) {
            $watchedShowIds = $user->watchedSeasons()->pluck('seasons.show_id')->unique();

            $toReview = $watchedShowIds->random(min(rand(0, 4), $watchedShowIds->count()));

            foreach ($toReview as $showId) {
                Review::factory()->create([
                    'user_id' => $user->id,
                    'show_id' => $showId,
                    'created_at' => fake()->dateTimeBetween('-60 days'),
                ]);
            }
        }
    }

    /**
     * @param  Collection<int, User>  $users
     */
    private function seedLikes(Collection $users): void
    {
        $reviews = Review::all(['id', 'user_id', 'created_at']);

        foreach ($users as $user) {
            $others = $reviews->where('user_id', '!=', $user->id);
            $toLike = $others->random(min(rand(0, 10), $others->count()));

            foreach ($toLike as $review) {
                ReviewLike::forceCreate([
                    'review_id' => $review->id,
                    'user_id' => $user->id,
                    'created_at' => fake()->dateTimeBetween($review->created_at),
                ]);
            }
        }
    }

    /**
     * @param  Collection<int, User>  $users
     */
    private function seedFavorites(Collection $users): void
    {
        foreach ($users as $user) {
            $attach = [];

            $watchedShowIds = $user->watchedSeasons()->pluck('seasons.show_id')->unique();

            $toFavorite = $watchedShowIds->random(min(rand(0, 4), $watchedShowIds->count()));

            foreach ($toFavorite as $showId) {
                $date = fake()->dateTimeBetween('-60 days');

                $attach[$showId] = [
                    'created_at' => $date,
                    'updated_at' => $date,
                ];
            }

            $user->favorites()->attach($attach);
        }
    }

    private function cleanup(): void
    {
        $ids = User::where('email', 'like', '%' . self::EMAIL_DOMAIN)->pluck('id');

        ReviewLike::whereIn('user_id', $ids)->get()->each->delete();
        Review::whereIn('user_id', $ids)->get()->each->forceDelete();
        User::whereIn('id', $ids)->get()->each->delete();
    }
}
