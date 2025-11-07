<?php
require_once 'vendor/autoload.php';

use GuzzleHttp\Client;

$client = new Client();
try {
    // Try the actual domain from the links
    $response = $client->get('https://otakudesu.best/anime/one-piece-sub-indo/', [
        'headers' => ['User-Agent' => 'Mozilla/5.0'],
        'verify' => false
    ]);
    $html = $response->getBody()->getContents();

    echo "=== Trying otakudesu.best URL ===\n";
    if (preg_match('/<title>(.*?)<\/title>/si', $html, $match)) {
        echo "Title: " . $match[1] . "\n";
    }

    if (strpos($html, 'One Piece') !== false) {
        echo "✓ Contains 'One Piece'\n";
    } else {
        echo "✗ Does NOT contain 'One Piece'\n";
    }

    // Look for episodes
    if (preg_match_all('/<a[^>]*href="([^"]*)"[^>]*>(Episode\s*\d+[^<]*)/i', $html, $matches)) {
        echo "Found " . count($matches[0]) . " episode links:\n";
        for ($i = 0; $i < min(10, count($matches[0])); $i++) {
            echo ($i + 1) . ". " . $matches[1][$i] . " - " . $matches[2][$i] . "\n";
        }
    } else {
        echo "No episode links found\n";
    }

    // Look for episodelist class
    if (preg_match('/<div[^>]*class="[^"]*episodelist[^"]*"[^>]*>(.*?)<\/div>/si', $html, $match)) {
        echo "Found episodelist div:\n";
        echo substr(strip_tags($match[1]), 0, 500) . "...\n";
    } else {
        echo "No episodelist div found\n";
    }
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . "\n";
}
