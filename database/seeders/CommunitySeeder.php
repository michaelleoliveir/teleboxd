<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class CommunitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = $this->seedUsers();
        $this->seedFollows($users);
    }

    /**
     * @return Collection<int, User>
     */
    private function seedUsers(): Collection
    {
        $users = User::factory()
            ->count(40)
            ->state(fn() => ['email' => fake()->unique()->userName() . '@seed.teleboxd.test'])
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
}
