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

    echo "=== Checking for episodelist ===\n";
    if (strpos($html, 'episodelist') !== false) {
        echo "episodelist found in HTML\n";

        // Extract episodelist content
        preg_match('/<div[^>]*class="[^"]*episodelist[^"]*"[^>]*>(.*?)<\/div>/s', $html, $matches);
        if ($matches) {
            echo "episodelist content (first 500 chars):\n" . substr($matches[1], 0, 500) . "...\n\n";
        }
    } else {
        echo "episodelist NOT found in HTML\n\n";
    }

    echo "=== Looking for episode links ===\n";
    // Look for episode links
    if (preg_match_all('/<a[^>]*href="([^"]*episode[^"]*)"[^>]*>(.*?)<\/a>/i', $html, $matches)) {
        echo "Found " . count($matches[0]) . " episode links:\n";
        for ($i = 0; $i < min(10, count($matches[0])); $i++) {
            echo ($i + 1) . ". Link: " . $matches[1][$i] . " - Title: " . strip_tags($matches[2][$i]) . "\n";
        }
    } else {
        echo "No episode links found with pattern\n";
    }

    echo "\n=== Looking for alternative patterns ===\n";
    // Look for other patterns
    if (preg_match_all('/<a[^>]*href="([^"]*)"[^>]*>Episode\s*\d+.*?<\/a>/i', $html, $matches)) {
        echo "Found " . count($matches[0]) . " alternative episode links:\n";
        for ($i = 0; $i < min(5, count($matches[0])); $i++) {
            echo ($i + 1) . ". " . $matches[1][$i] . "\n";
        }
    }
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . "\n";
}
