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

    // Look for download section which might contain mirrors
    if (preg_match('/<div[^>]*class="download"[^>]*>(.*?)<\/div>/si', $html, $match)) {
        echo "Found download div:\n";
        $downloadContent = $match[1];

        // Look for links within download section
        if (preg_match_all('/<a[^>]*href="([^"]*)"[^>]*>(.*?)<\/a>/si', $downloadContent, $linkMatches)) {
            echo "Found " . count($linkMatches[0]) . " links in download section:\n";
            for ($i = 0; $i < min(20, count($linkMatches[0])); $i++) {
                echo ($i + 1) . ". " . $linkMatches[1][$i] . " - " . strip_tags($linkMatches[2][$i]) . "\n";
            }
        }

        // Look for quality/resolution patterns
        if (preg_match_all('/(?:Mp4|MKV)\s+(\d+p)/i', $downloadContent, $qualityMatches)) {
            echo "\nFound quality options:\n";
            foreach ($qualityMatches[1] as $quality) {
                echo "  $quality\n";
            }
        }
    } else {
        echo "No download div found\n";
    }

    // Look for mirrorstream div
    if (preg_match('/<div[^>]*class="mirrorstream"[^>]*>(.*?)<\/div>/si', $html, $match)) {
        echo "\nFound mirrorstream div:\n";
        $mirrorContent = $match[1];

        // Look for links within mirrorstream
        if (preg_match_all('/<a[^>]*href="([^"]*)"[^>]*>(.*?)<\/a>/si', $mirrorContent, $linkMatches)) {
            echo "Found " . count($linkMatches[0]) . " links in mirrorstream:\n";
            for ($i = 0; $i < min(10, count($linkMatches[0])); $i++) {
                echo ($i + 1) . ". " . $linkMatches[1][$i] . " - " . strip_tags($linkMatches[2][$i]) . "\n";
            }
        }
    } else {
        echo "\nNo mirrorstream div found\n";
    }
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . "\n";
}
