<?php
require_once 'vendor/autoload.php';

use GuzzleHttp\Client;

$client = new Client();
try {
    // Let's try to search for One Piece
    $response = $client->get('https://otakudesu.best/?s=one+piece', [
        'headers' => ['User-Agent' => 'Mozilla/5.0'],
        'verify' => false
    ]);
    $html = $response->getBody()->getContents();

    echo "=== Search Results for 'one piece' ===\n";
    if (preg_match('/<title>(.*?)<\/title>/si', $html, $match)) {
        echo "Title: " . $match[1] . "\n";
    }

    // Look for search results
    if (preg_match_all('/<a[^>]*href="([^"]*anime[^"]*)"[^>]*>([^<]*One Piece[^<]*)/i', $html, $matches)) {
        echo "Found One Piece anime links in search:\n";
        for ($i = 0; $i < count($matches[0]); $i++) {
            echo ($i + 1) . ". " . $matches[1][$i] . " - " . strip_tags($matches[2][$i]) . "\n";

            // Try to fetch this anime page
            try {
                $animeUrl = $matches[1][$i];
                if (!preg_match('/^https?:\/\//', $animeUrl)) {
                    $animeUrl = 'https://otakudesu.best' . $animeUrl;
                }

                echo "Fetching anime page: $animeUrl\n";
                $animeResponse = $client->get($animeUrl, [
                    'headers' => ['User-Agent' => 'Mozilla/5.0'],
                    'verify' => false
                ]);
                $animeHtml = $animeResponse->getBody()->getContents();

                // Look for episodes
                if (preg_match_all('/<a[^>]*href="([^"]*)"[^>]*>(Episode\s*\d+[^<]*)/i', $animeHtml, $epMatches)) {
                    echo "Found " . count($epMatches[0]) . " episode links:\n";
                    for ($j = 0; $j < min(5, count($epMatches[0])); $j++) {
                        echo "  " . $epMatches[1][$j] . " - " . $epMatches[2][$j] . "\n";
                    }
                } else {
                    echo "No episode links found\n";
                }

                // Look for episodelist
                if (preg_match('/<div[^>]*class="[^"]*episodelist[^"]*"[^>]*>(.*?)<\/div>/si', $animeHtml, $epListMatch)) {
                    echo "Found episodelist div:\n";
                    echo substr(strip_tags($epListMatch[1]), 0, 300) . "...\n";
                } else {
                    echo "No episodelist div found\n";
                }

                break; // Only check first result

            } catch (Exception $e) {
                echo "Error fetching anime page: " . $e->getMessage() . "\n";
            }
        }
    } else {
        echo "No One Piece results found in search\n";
    }
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . "\n";
}
