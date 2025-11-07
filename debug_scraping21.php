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

    echo "=== Testing iframe extraction ===\n";

    // Look for iframe directly
    if (preg_match('/<iframe[^>]*src="([^"]*)"[^>]*>/si', $html, $match)) {
        echo "Found iframe src: " . $match[1] . "\n";
    } else {
        echo "No iframe found\n";
    }

    // Look for player-embed div
    if (preg_match('/<div[^>]*class="player-embed"[^>]*>(.*?)<\/div>/si', $html, $match)) {
        echo "\nFound player-embed div:\n";
        $playerContent = $match[1];

        if (preg_match('/<iframe[^>]*src="([^"]*)"[^>]*>/si', $playerContent, $iframeMatch)) {
            echo "Found iframe in player-embed: " . $iframeMatch[1] . "\n";
        }
    } else {
        echo "\nNo player-embed div found\n";
    }

    // Look for responsive-embed div
    if (preg_match('/<div[^>]*class="responsive-embed"[^>]*>(.*?)<\/div>/si', $html, $match)) {
        echo "\nFound responsive-embed div:\n";
        $responsiveContent = $match[1];

        if (preg_match('/<iframe[^>]*src="([^"]*)"[^>]*>/si', $responsiveContent, $iframeMatch)) {
            echo "Found iframe in responsive-embed: " . $iframeMatch[1] . "\n";
        }
    } else {
        echo "\nNo responsive-embed div found\n";
    }
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . "\n";
}
