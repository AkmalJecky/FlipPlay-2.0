<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Seed Users (Module 3 & Module 5 Roles: user & creator)
        $rafi = User::updateOrCreate(
            ['email' => 'rafi@email.com'],
            [
                'name'       => 'Rafi',
                'membership' => 'Premium',
                'role'       => User::ROLE_USER,
                'password'   => bcrypt('password'),
            ]
        );

        $nisa = User::updateOrCreate(
            ['email' => 'nisa@email.com'],
            [
                'name'       => 'Nisa',
                'membership' => 'Free',
                'role'       => User::ROLE_USER,
                'password'   => bcrypt('password'),
            ]
        );

        $creator = User::updateOrCreate(
            ['email' => 'creator@flipplay.com'],
            [
                'name'       => 'Studio Creator',
                'membership' => 'Premium',
                'role'       => User::ROLE_CREATOR,
                'password'   => bcrypt('password'),
            ]
        );

        // 2. Seed Media (from Module 3)
        $mediaData = [
            [
                'title'    => 'Attack on Titan',
                'type'     => 'Anime',
                'genre'    => 'Action',
                'rating'   => 9.0,
                'year'     => 2013,
                'studio'   => 'MAPPA',
                'episodes' => 87,
                'status'   => 'Completed',
            ],
            [
                'title'    => 'Demon Slayer',
                'type'     => 'Anime',
                'genre'    => 'Action',
                'rating'   => 8.7,
                'year'     => 2019,
                'studio'   => 'ufotable',
                'episodes' => 44,
                'status'   => 'Ongoing',
            ],
            [
                'title'    => 'Crash Landing on You',
                'type'     => 'Movie',
                'genre'    => 'Romance',
                'rating'   => 8.8,
                'year'     => 2019,
                'country'  => 'Korea',
                'episodes' => 16,
                'status'   => 'Completed',
            ],
            [
                'title'    => 'Interstellar',
                'type'     => 'Movie',
                'genre'    => 'Sci-Fi',
                'rating'   => 8.6,
                'year'     => 2014,
                'country'  => 'USA',
                'episodes' => 1,
                'status'   => 'Completed',
            ],
            [
                'title'    => 'One Piece',
                'type'     => 'Manga',
                'genre'    => 'Adventure',
                'rating'   => 9.1,
                'year'     => 1997,
                'author'   => 'Eiichiro Oda',
                'chapters' => 1110,
                'status'   => 'Ongoing',
            ],
            [
                'title'    => 'Berserk',
                'type'     => 'Manga',
                'genre'    => 'Dark Fantasy',
                'rating'   => 9.4,
                'year'     => 1989,
                'author'   => 'Kentaro Miura',
                'chapters' => 374,
                'status'   => 'Hiatus',
            ],
        ];

        $mediaModels = [];
        foreach ($mediaData as $data) {
            $data['created_by'] = $creator->id;
            $mediaModels[$data['title']] = Media::updateOrCreate(
                ['title' => $data['title']],
                $data
            );
        }

        // 3. Seed Watchlist / Collections (from Module 3)
        // Rafi's watchlist: Attack on Titan & Crash Landing on You
        $rafi->media()->syncWithoutDetaching([
            $mediaModels['Attack on Titan']->id        => ['notes' => 'Favorite anime of all time'],
            $mediaModels['Crash Landing on You']->id   => ['notes' => 'Recommended by friend'],
        ]);

        // Nisa's watchlist: Demon Slayer
        $nisa->media()->syncWithoutDetaching([
            $mediaModels['Demon Slayer']->id => ['notes' => 'Watching current season'],
        ]);
    }
}
