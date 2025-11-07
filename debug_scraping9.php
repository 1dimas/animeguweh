<?php
require_once 'vendor/autoload.php';

use GuzzleHttp\Client;

$client = new Client();
try {
    // Try a different URL - maybe the site structure changed
    $urls = [
        'https://otakudesu.cloud/anime/one-piece/',
        'https://otakudesu.io/anime/one-piece/',
        'https://otakudesu.cloud/',
        'https://otakudesu.io/'
    ];

    foreach ($urls as $url) {
        echo "=== Trying URL: $url ===\n";
        try {
            $response = $client->get($url, [
                'headers' => ['User-Agent' => 'Mozilla/5.0'],
                'verify' => false
            ]);
            $html = $response->getBody()->getContents();

            if (preg_match('/<title>(.*?)<\/title>/si', $html, $match)) {
                echo "Title: " . $match[1] . "\n";
            }

            if (strpos($html, 'One Piece') !== false) {
                echo "✓ Contains 'One Piece'\n";
                // Look for episode links
                if (preg_match_all('/<a[^>]*href="([^"]*)"[^>]*>(Episode\s*\d+[^<]*)/i', $html, $matches)) {
                    echo "Found " . count($matches[0]) . " episode links:\n";
                    for ($i = 0; $i < min(5, count($matches[0])); $i++) {
                        echo "  " . $matches[1][$i] . " - " . $matches[2][$i] . "\n";
                    }
                } else {
                    echo "No episode links found\n";
                }
                break;
            } else {
                echo "✗ Does NOT contain 'One Piece'\n";
            }
        } catch (Exception $e) {
            echo "Error fetching $url: " . $e->getMessage() . "\n";
        }
        echo "\n";
    }
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . "\n";
}
