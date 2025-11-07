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

    echo "=== Ongoing Anime Page ===\n";
    if (preg_match('/<title>(.*?)<\/title>/si', $html, $match)) {
        echo "Title: " . $match[1] . "\n";
    }

    // Look for One Piece in ongoing
    if (strpos($html, 'One Piece') !== false) {
        echo "✓ Contains 'One Piece'\n";
        // Extract the link
        if (preg_match('/<a[^>]*href="([^"]*)"[^>]*>One Piece[^<]*<\/a>/i', $html, $linkMatch)) {
            echo "One Piece link: " . $linkMatch[1] . "\n";

            // Try to fetch the actual anime page
            try {
                $animeUrl = $linkMatch[1];
                if (!preg_match('/^https?:\/\//', $animeUrl)) {
                    $animeUrl = 'https://otakudesu.best' . $animeUrl;
                }

                echo "Fetching: $animeUrl\n";
                $animeResponse = $client->get($animeUrl, [
                    'headers' => ['User-Agent' => 'Mozilla/5.0'],
                    'verify' => false
                ]);
                $animeHtml = $animeResponse->getBody()->getContents();

                if (preg_match('/<title>(.*?)<\/title>/si', $animeHtml, $titleMatch)) {
                    echo "Anime page title: " . $titleMatch[1] . "\n";
                }

                // Look for episodes
                if (preg_match_all('/<a[^>]*href="([^"]*)"[^>]*>(Episode\s*\d+[^<]*)/i', $animeHtml, $epMatches)) {
                    echo "Found " . count($epMatches[0]) . " episode links:\n";
                    for ($i = 0; $i < min(5, count($epMatches[0])); $i++) {
                        echo "  " . $epMatches[1][$i] . " - " . $epMatches[2][$i] . "\n";
                    }
                } else {
                    echo "No episode links found\n";
                }

                // Look for episodelist
                if (preg_match('/<div[^>]*class="[^"]*episodelist[^"]*"[^>]*>(.*?)<\/div>/si', $animeHtml, $epListMatch)) {
                    echo "Found episodelist div with content:\n";
                    echo substr(strip_tags($epListMatch[1]), 0, 300) . "...\n";
                } else {
                    echo "No episodelist div found\n";
                }
            } catch (Exception $e) {
                echo "Error fetching anime page: " . $e->getMessage() . "\n";
            }
        }
    } else {
        echo "✗ Does NOT contain 'One Piece'\n";
    }
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . "\n";
}
