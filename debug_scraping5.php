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

    echo "=== First 2000 characters of HTML ===\n";
    echo substr($html, 0, 2000) . "\n\n";

    echo "=== Looking for any div with class containing 'list' ===\n";
    if (preg_match_all('/<div[^>]*class="[^"]*list[^"]*"[^>]*>(.*?)<\/div>/si', $html, $matches)) {
        echo "Found " . count($matches[0]) . " divs with 'list' in class:\n";
        for ($i = 0; $i < min(3, count($matches[0])); $i++) {
            echo "Div " . ($i + 1) . " content (first 300 chars):\n" . substr(strip_tags($matches[1][$i]), 0, 300) . "...\n\n";
        }
    } else {
        echo "No divs with 'list' in class found\n";
    }

    echo "=== Looking for any ul or ol elements ===\n";
    if (preg_match_all('/<(ul|ol)[^>]*>(.*?)<\/\1>/si', $html, $matches)) {
        echo "Found " . count($matches[0]) . " list elements:\n";
        for ($i = 0; $i < min(3, count($matches[0])); $i++) {
            echo "List " . ($i + 1) . " content (first 300 chars):\n" . substr(strip_tags($matches[2][$i]), 0, 300) . "...\n\n";
        }
    } else {
        echo "No ul or ol elements found\n";
    }
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . "\n";
}
