<?php
require_once 'vendor/autoload.php';

use GuzzleHttp\Client;

$client = new Client();
try {
    // Let's try to find the actual anime page by searching
    $response = $client->get('https://otakudesu.cloud/', [
        'headers' => ['User-Agent' => 'Mozilla/5.0'],
        'verify' => false
    ]);
    $html = $response->getBody()->getContents();

    echo "=== Looking for anime links on homepage ===\n";
    if (preg_match_all('/<a[^>]*href="([^"]*anime[^"]*)"[^>]*>(.*?)<\/a>/si', $html, $matches)) {
        echo "Found " . count($matches[0]) . " anime links:\n";
        for ($i = 0; $i < min(10, count($matches[0])); $i++) {
            $text = strip_tags($matches[2][$i]);
            if (strpos($text, 'One Piece') !== false) {
                echo "✓ FOUND One Piece: " . $matches[1][$i] . " - " . $text . "\n";
                // Try to fetch this URL
                try {
                    $animeResponse = $client->get($matches[1][$i], [
                        'headers' => ['User-Agent' => 'Mozilla/5.0'],
                        'verify' => false
                    ]);
                    $animeHtml = $animeResponse->getBody()->getContents();

                    echo "Anime page title: ";
                    if (preg_match('/<title>(.*?)<\/title>/si', $animeHtml, $titleMatch)) {
                        echo $titleMatch[1] . "\n";
                    }

                    // Look for episodes
                    if (preg_match_all('/<a[^>]*href="([^"]*)"[^>]*>(Episode\s*\d+[^<]*)/i', $animeHtml, $epMatches)) {
                        echo "Found " . count($epMatches[0]) . " episode links on anime page:\n";
                        for ($j = 0; $j < min(5, count($epMatches[0])); $j++) {
                            echo "  " . $epMatches[1][$j] . " - " . $epMatches[2][$j] . "\n";
                        }
                    } else {
                        echo "No episode links found on anime page\n";
                    }
                } catch (Exception $e) {
                    echo "Error fetching anime page: " . $e->getMessage() . "\n";
                }
                break;
            } else {
                echo ($i + 1) . ". " . $matches[1][$i] . " - " . substr($text, 0, 50) . "\n";
            }
        }
    } else {
        echo "No anime links found on homepage\n";
    }
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . "\n";
}
