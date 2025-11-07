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

    echo "=== One Piece Anime Page ===\n";
    if (preg_match('/<title>(.*?)<\/title>/si', $html, $match)) {
        echo "Title: " . $match[1] . "\n";
    }

    // Look for episodelist div content
    if (preg_match('/<div[^>]*class="[^"]*episodelist[^"]*"[^>]*>(.*?)<\/div>/si', $html, $match)) {
        echo "Found episodelist div content:\n";
        $content = $match[1];

        // Look for links within episodelist
        if (preg_match_all('/<a[^>]*href="([^"]*)"[^>]*>(.*?)<\/a>/si', $content, $linkMatches)) {
            echo "Found " . count($linkMatches[0]) . " links in episodelist:\n";
            for ($i = 0; $i < min(10, count($linkMatches[0])); $i++) {
                echo ($i + 1) . ". " . $linkMatches[1][$i] . " - " . strip_tags($linkMatches[2][$i]) . "\n";
            }
        } else {
            echo "No links found in episodelist\n";
        }

        // Show raw content
        echo "\nRaw episodelist content (first 1000 chars):\n";
        echo substr(strip_tags($content), 0, 1000) . "...\n";
    } else {
        echo "No episodelist div found\n";
    }

    // Look for any episode-related content
    if (preg_match_all('/<a[^>]*href="([^"]*episode[^"]*)"[^>]*>(.*?)<\/a>/si', $html, $matches)) {
        echo "\nFound episode links anywhere on page:\n";
        for ($i = 0; $i < min(10, count($matches[0])); $i++) {
            echo ($i + 1) . ". " . $matches[1][$i] . " - " . strip_tags($matches[2][$i]) . "\n";
        }
    } else {
        echo "\nNo episode links found anywhere\n";
    }
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . "\n";
}
