<?php

/**
 * FlipPlay API - Interactive Demonstration Script
 * Demonstrates all expected flows from Module 4 specification:
 * 1. Adding new media into the system
 * 2. Displaying the list of all media available on FlipPlay
 * 3. Displaying details of one media item along with users who added it to collection
 * 4. Searching media by title (query filter)
 * 5. Adding media into a user's personal collection (including duplicate prevention)
 * 6. Displaying the media collection owned by a user
 * 7. Removing media from a user's collection
 */

require __DIR__ . '/vendor/autoload.php';

use App\Models\Media;
use App\Models\User;
use Illuminate\Http\Request;

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

function callApi($method, $uri, $data = []) {
    global $kernel;
    $server = [
        'HTTP_ACCEPT' => 'application/json',
        'CONTENT_TYPE' => 'application/json',
    ];
    $content = !empty($data) ? json_encode($data) : null;
    $request = Request::create($uri, $method, [], [], [], $server, $content);
    $response = $kernel->handle($request);
    $json = json_decode($response->getContent(), true);
    return ['status' => $response->getStatusCode(), 'body' => $json];
}

echo "           FlipPlay            \n";

// 1. ADD NEW MEDIA INTO SYSTEM
echo "--------------------------------------------------------------------\n";
echo "1. POST /api/media - Adding new media into FlipPlay\n";
$newMedia = [
    'title'    => 'Solo Leveling',
    'type'     => 'Anime',
    'genre'    => 'Action / Fantasy',
    'rating'   => 8.8,
    'year'     => 2024,
    'studio'   => 'A-1 Pictures',
    'episodes' => 12,
    'status'   => 'Completed',
];
$res = callApi('POST', '/api/media', $newMedia);
echo "Status Code: {$res['status']}\n";
echo "Response:\n" . json_encode($res['body'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";

// Validation test: Duplicate title
echo "[Testing Validation: Duplicate Title Prevention]\n";
$dupRes = callApi('POST', '/api/media', $newMedia);
echo "Status Code: {$dupRes['status']} (Expected 422 Unprocessable Content)\n";
echo "Errors: " . json_encode($dupRes['body']['errors'] ?? $dupRes['body']) . "\n\n";

// 2. DISPLAY ALL MEDIA
echo "--------------------------------------------------------------------\n";
echo "2. GET /api/media - Display list of all media available on FlipPlay\n";

$res = callApi('GET', '/api/media');
echo "Status Code: {$res['status']}\n";
echo "Total Media Items: " . ($res['body']['meta']['total'] ?? count($res['body']['data'])) . "\n";
foreach ($res['body']['data'] as $idx => $m) {
    echo "  " . ($idx + 1) . ". {$m['summary']}\n";
}
echo "\n";

// 3. SEARCH MEDIA BY TITLE
echo "--------------------------------------------------------------------\n";
echo "3. GET /api/media?search=demon - Searching media by keyword\n";

$res = callApi('GET', '/api/media?search=demon');
echo "Status Code: {$res['status']}\n";
foreach ($res['body']['data'] as $m) {
    echo "  Found: [ID: {$m['id']}] {$m['title']} ({$m['type']}) - Rating: {$m['rating']}\n";
}

echo "\nSearching keyword: 'naruto'\n";
$resNaruto = callApi('GET', '/api/media?search=naruto');
echo "Results count: " . count($resNaruto['body']['data']) . " (None found)\n\n";

// 4. DISPLAY DETAILS OF ONE MEDIA ITEM ALONG WITH USERS WHO COLLECTED IT
echo "--------------------------------------------------------------------\n";
echo "4. GET /api/media/1 - Display media details with users who collected it\n";

$res = callApi('GET', '/api/media/1');
echo "Status Code: {$res['status']}\n";
$media = $res['body']['data'];
echo "Title:  {$media['title']}\n";
echo "Type:   {$media['type']} | Genre: {$media['genre']} | Rating: {$media['rating']}\n";
echo "Users who added '{$media['title']}' to their collection:\n";
if (!empty($media['collected_by_users'])) {
    foreach ($media['collected_by_users'] as $u) {
        echo "  - User #{$u['id']}: {$u['name']} ({$u['email']}) [Membership: {$u['membership']}]\n";
    }
} else {
    echo "  (No users yet)\n";
}
echo "\n";

// 5. ADD MEDIA INTO A USER'S PERSONAL COLLECTION
echo "--------------------------------------------------------------------\n";
echo "5. POST /api/users/1/collection - Add media into Rafi's personal collection\n";

// Add Demon Slayer (id: 2) to Rafi's collection
$res = callApi('POST', '/api/users/1/collection', ['media_id' => 2, 'notes' => 'Plan to watch next']);
echo "Status Code: {$res['status']}\n";
echo "Message: {$res['body']['message']}\n\n";

// Test duplicate addition
echo "[Testing Duplicate Prevention in Collection]\n";
$dupRes = callApi('POST', '/api/users/1/collection', ['media_id' => 2]);
echo "Status Code: {$dupRes['status']} (Expected 409 Conflict)\n";
echo "Message: {$dupRes['body']['message']}\n\n";

// 6. DISPLAY MEDIA COLLECTION OWNED BY A USER
echo "--------------------------------------------------------------------\n";
echo "6. GET /api/users/1/collection - Display media collection owned by Rafi\n";

$res = callApi('GET', '/api/users/1/collection');
echo "Status Code: {$res['status']}\n";
echo "Collection Owner: {$res['body']['user']['name']} ({$res['body']['user']['membership']})\n";
echo "Total Items: {$res['body']['meta']['total_items']}\n";
foreach ($res['body']['data'] as $idx => $item) {
    echo "  " . ($idx + 1) . ". {$item['summary']}\n";
}
echo "\n";

// 7. REMOVE MEDIA FROM A USER'S COLLECTION
echo "--------------------------------------------------------------------\n";
echo "7. DELETE /api/users/1/collection/2 - Remove media from Rafi's collection\n";

$res = callApi('DELETE', '/api/users/1/collection/2');
echo "Status Code: {$res['status']}\n";
echo "Message: {$res['body']['message']}\n\n";

// Verify removal
$verifyRes = callApi('GET', '/api/users/1/collection');
echo "Updated Collection Count for Rafi: {$verifyRes['body']['meta']['total_items']}\n";
foreach ($verifyRes['body']['data'] as $idx => $item) {
    echo "  " . ($idx + 1) . ". {$item['title']} ({$item['type']})\n";
}


echo "         good bye       \n";

