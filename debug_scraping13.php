<?php
require_once 'vendor/autoload.php';

use GuzzleHttp\Client;

$client = new Client();
try {
    // Let's check what the actual ongoing anime page looks like
    $response = $client->get('https://otakudesu.best/ongoing-anime/', [
        'headers' => ['User-Agent' => 'Mozilla/5.0'],
        'verify' => false
    ]);
    $html = $response->getBody()->getContents();

    // Extract the One Piece link
    if (preg_match('/<a[^>]*href="([^"]*)"[^>]*>One Piece[^<]*<\/a>/i', $html, $linkMatch)) {
        $animeUrl = $linkMatch[1];
        if (!preg_match('/^https?:\/\//', $animeUrl)) {
            $animeUrl = 'https://otakudesu.best' . $animeUrl;
        }

        echo "One Piece URL: $animeUrl\n";

        // Fetch the anime page
        $animeResponse = $client->get($animeUrl, [
            'headers' => ['User-Agent' => 'Mozilla/5.0'],
            'verify' => false
        ]);
        $animeHtml = $animeResponse->getBody()->getContents();

        if (preg_match('/<title>(.*?)<\/title>/si', $animeHtml, $titleMatch)) {
            echo "Anime page title: " . $titleMatch[1] . "\n";
        }

        // Look for episodes with different patterns
        $patterns = [
            '/<a[^>]*href="([^"]*)"[^>]*>(Episode\s*\d+[^<]*)/i',
            '/<a[^>]*href="([^"]*episode[^"]*)"[^>]*>([^<]*)/i',
            '/<a[^>]*href="([^"]*)"[^>]*>([^<]*Episode[^<]*)/i'
        ];

        foreach ($patterns as $pattern) {
            if (preg_match_all($pattern, $animeHtml, $matches)) {
                echo "Pattern found " . count($matches[0]) . " matches:\n";
                for ($i = 0; $i < min(5, count($matches[0])); $i++) {
                    echo "  " . $matches[1][$i] . " - " . strip_tags($matches[2][$i]) . "\n";
                }
                echo "\n";
            }
        }

        // Look for any div with episode-related classes
        $classes = ['episodelist', 'episode', 'list'];
        foreach ($classes as $class) {
            if (preg_match('/<div[^>]*class="[^"]*' . $class . '[^"]*"[^>]*>(.*?)<\/div>/si', $animeHtml, $match)) {
                echo "Found div with class containing '$class':\n";
                echo substr(strip_tags($match[1]), 0, 500) . "...\n\n";
            }
        }
    } else {
        echo "One Piece link not found\n";
    }
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . "\n";
}
