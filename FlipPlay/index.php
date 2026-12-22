<?php


require_once __DIR__ . '/src/models/Media.php';
require_once __DIR__ . '/src/models/Anime.php';
require_once __DIR__ . '/src/models/Movie.php';
require_once __DIR__ . '/src/models/Manga.php';
require_once __DIR__ . '/src/models/User.php';
require_once __DIR__ . '/src/Sservices/MediaLibrary.php';

use FlipPlay\Models\{Anime, Manga, Movie, User};
use FlipPlay\Services\MediaLibrary;

$library = new MediaLibrary();
$user    = new User(1, 'Rafi', 'rafi@email.com', 'Premium');
$guest   = new User(2, 'Nisa', 'nisa@email.com', 'Free');

// 1. tambah media
echo "1. Tambah Media\n";
$library->add(new Anime(1, 'Attack on Titan', 'Action',       9.0, 2013, 'MAPPA',          87,   'Completed'));
$library->add(new Anime(2, 'Demon Slayer',    'Action',       8.7, 2019, 'ufotable',        44,   'Ongoing'));
$library->add(new Movie(3, 'Crash Landing on You', 'Romance', 8.8, 2019, 'Korea',           16,   'Completed'));
$library->add(new Movie(4, 'Interstellar',    'Sci-Fi',       8.6, 2014, 'USA',             1,    'Completed'));
$library->add(new Manga(5, 'One Piece',       'Adventure',    9.1, 1997, 'Eiichiro Oda',    1110, 'Ongoing'));
$library->add(new Manga(6, 'Berserk',         'Dark Fantasy', 9.4, 1989, 'Kentaro Miura',   374,  'Hiatus'));

// 2. daftar semua media
echo "\n2. Daftar Media\n";
$library->showAll();

// 3. pencarian
echo "\n3. Pencarian\n";
$library->search('demon');
$library->search('naruto');

// 4. detail media
echo "\n4. Detail Media\n";
$library->showDetail(1);
$library->showDetail(3);

// 5. watchlist
echo "\n5. Watchlist\n";
$user->addToWatchlist($library->find(1));
$user->addToWatchlist($library->find(3));
$user->addToWatchlist($library->find(1)); // duplikat
$guest->addToWatchlist($library->find(2));

$user->showWatchlist();
$guest->showWatchlist();
