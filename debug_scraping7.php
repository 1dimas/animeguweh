<?php
require_once 'vendor/autoload.php';

use GuzzleHttp\Client;

$client = new Client();
try {
    $response = $client->get('https://otakudesu.cloud/anime/one-piece/', [
        'headers' => ['User-Agent' => 'Mozilla/5.0'],
        'verify' => false
    ]);
    $html = $response->getBody()->getContents();

    echo "=== Checking if this is the right page ===\n";
    if (strpos($html, 'One Piece') !== false) {
        echo "✓ Page contains 'One Piece'\n";
    } else {
        echo "✗ Page does NOT contain 'One Piece'\n";
    }

    echo "=== Looking for any content that might be episodes ===\n";
    // Look for any div with class venser or venz (from the original code)
    $patterns = [
        '/<div[^>]*class="[^"]*venser[^"]*"[^>]*>(.*?)<\/div>/si',
        '/<div[^>]*class="[^"]*venz[^"]*"[^>]*>(.*?)<\/div>/si',
        '/<div[^>]*class="[^"]*post[^"]*"[^>]*>(.*?)<\/div>/si',
    ];

    foreach ($patterns as $pattern) {
        if (preg_match_all($pattern, $html, $matches)) {
            echo "Pattern " . $pattern . " found " . count($matches[0]) . " matches:\n";
            for ($i = 0; $i < min(2, count($matches[0])); $i++) {
                echo "Match " . ($i + 1) . " (first 400 chars):\n" . substr(strip_tags($matches[1][$i]), 0, 400) . "...\n\n";
            }
        }
    }

    echo "=== Looking for any links that might be episodes ===\n";
    // Look for links that might be episodes
    if (preg_match_all('/<a[^>]*href="([^"]*)"[^>]*>(Episode\s*\d+[^<]*|Download|Watch|Nonton)/i', $html, $matches)) {
        echo "Found " . count($matches[0]) . " potential episode links:\n";
        for ($i = 0; $i < min(10, count($matches[0])); $i++) {
            echo ($i + 1) . ". " . $matches[1][$i] . " - " . $matches[2][$i] . "\n";
        }
    } else {
        echo "No potential episode links found\n";
    }
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . "\n";
}
