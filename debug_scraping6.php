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

    echo "=== Looking for episode links in different way ===\n";
    // Look for links that contain episode in URL
    if (preg_match_all('/<a[^>]*href="([^"]*episode[^"]*)"[^>]*>(.*?)<\/a>/si', $html, $matches)) {
        echo "Found " . count($matches[0]) . " links with 'episode' in href:\n";
        for ($i = 0; $i < min(10, count($matches[0])); $i++) {
            echo ($i + 1) . ". URL: " . $matches[1][$i] . "\n   Text: " . strip_tags($matches[2][$i]) . "\n";
        }
    } else {
        echo "No links with 'episode' in href found\n";
    }

    echo "\n=== Looking for any table or structured data ===\n";
    if (preg_match_all('/<table[^>]*>(.*?)<\/table>/si', $html, $matches)) {
        echo "Found " . count($matches[0]) . " tables:\n";
        for ($i = 0; $i < min(2, count($matches[0])); $i++) {
            echo "Table " . ($i + 1) . " content (first 500 chars):\n" . substr(strip_tags($matches[1][$i]), 0, 500) . "...\n\n";
        }
    } else {
        echo "No tables found\n";
    }

    echo "=== Looking for divs with specific classes ===\n";
    $classesToCheck = ['venser', 'venz', 'episode', 'list', 'post'];
    foreach ($classesToCheck as $class) {
        if (preg_match_all('/<div[^>]*class="[^"]*' . $class . '[^"]*"[^>]*>(.*?)<\/div>/si', $html, $matches)) {
            echo "Found " . count($matches[0]) . " divs with class containing '$class':\n";
            for ($i = 0; $i < min(2, count($matches[0])); $i++) {
                echo "Div " . ($i + 1) . " content (first 300 chars):\n" . substr(strip_tags($matches[1][$i]), 0, 300) . "...\n\n";
            }
        }
    }
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . "\n";
}
