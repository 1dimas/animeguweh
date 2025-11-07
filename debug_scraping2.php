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

    echo "=== Dumping some HTML structure ===\n";
    // Look for divs that might contain episodes
    if (preg_match_all('/<div[^>]*class="([^"]*)"[^>]*>.*?<\/div>/s', $html, $matches)) {
        $classes = array_unique($matches[1]);
        echo "Found div classes:\n";
        foreach ($classes as $class) {
            if (strpos($class, 'episode') !== false || strpos($class, 'list') !== false) {
                echo "- $class\n";
            }
        }
    }

    // Look for any links containing "episode"
    if (preg_match_all('/<a[^>]*href="([^"]*episode[^"]*)"[^>]*>/i', $html, $matches)) {
        echo "\nFound episode hrefs:\n";
        $unique = array_unique($matches[1]);
        foreach (array_slice($unique, 0, 10) as $href) {
            echo "- $href\n";
        }
    }

    // Look for any div with id containing episode
    if (preg_match_all('/<div[^>]*id="([^"]*episode[^"]*)"[^>]*>(.*?)<\/div>/si', $html, $matches)) {
        echo "\nFound episode divs by ID:\n";
        for ($i = 0; $i < min(3, count($matches[0])); $i++) {
            echo "ID: " . $matches[1][$i] . "\nContent: " . substr(strip_tags($matches[2][$i]), 0, 200) . "...\n\n";
        }
    }
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . "\n";
}
