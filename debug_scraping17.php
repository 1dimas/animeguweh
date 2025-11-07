<?php
require_once 'vendor/autoload.php';

use GuzzleHttp\Client;

$client = new Client();
try {
    // Fetch the One Piece page we found
    $response = $client->get('https://otakudesu.best/anime/1piece-sub-indo/', [
        'headers' => ['User-Agent' => 'Mozilla/5.0'],
        'verify' => false
    ]);
    $html = $response->getBody()->getContents();

    // Look for all episode links
    if (preg_match_all('/<a[^>]*href="([^"]*episode[^"]*)"[^>]*>(.*?)<\/a>/si', $html, $matches)) {
        echo "Found " . count($matches[0]) . " episode links:\n";
        $episodes = [];
        for ($i = 0; $i < count($matches[0]); $i++) {
            $url = $matches[1][$i];
            $title = strip_tags($matches[2][$i]);
            $episodes[] = [
                'url' => $url,
                'title' => $title
            ];
            echo ($i + 1) . ". $url - $title\n";
        }

        echo "\n=== Episodes array structure ===\n";
        echo "This is what should be passed to the view:\n";
        echo json_encode(array_slice($episodes, 0, 5), JSON_PRETTY_PRINT);
    } else {
        echo "No episode links found\n";
    }
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . "\n";
}
