<?php
require_once 'vendor/autoload.php';

use GuzzleHttp\Client;

$client = new Client();
try {
    // Test the One Piece episode page
    $response = $client->get('https://otakudesu.best/episode/wpoiec-episode-1148-sub-indo/', [
        'headers' => ['User-Agent' => 'Mozilla/5.0'],
        'verify' => false
    ]);
    $html = $response->getBody()->getContents();

    // Look for all divs that might contain mirrors
    if (preg_match_all('/<div[^>]*class="([^"]*)"[^>]*>.*?<\/div>/si', $html, $matches)) {
        echo "Found div classes:\n";
        $classes = [];
        foreach ($matches[1] as $class) {
            if (!in_array($class, $classes)) {
                $classes[] = $class;
                echo "  $class\n";
            }
        }
    }

    // Look for any div with "mirror" in class or content
    if (preg_match_all('/<div[^>]*>(.*?(?:mirror|server|quality).*?)<\/div>/si', $html, $matches)) {
        echo "\nFound divs with mirror/server/quality content:\n";
        for ($i = 0; $i < min(5, count($matches[0])); $i++) {
            echo "Div " . ($i + 1) . ":\n";
            echo "  " . substr(strip_tags($matches[1][$i]), 0, 200) . "...\n";
        }
    }

    // Look for any links that might be mirrors
    if (preg_match_all('/<a[^>]*href="([^"]*)"[^>]*class="([^"]*)"[^>]*>(.*?)<\/a>/si', $html, $matches)) {
        echo "\nFound links with classes:\n";
        for ($i = 0; $i < min(10, count($matches[0])); $i++) {
            $href = $matches[1][$i];
            $class = $matches[2][$i];
            $text = strip_tags($matches[3][$i]);
            if (strpos($class, 'mirror') !== false || strpos($text, 'mirror') !== false || strpos($text, 'server') !== false) {
                echo "  $href - $text (class: $class)\n";
            }
        }
    }
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . "\n";
}
