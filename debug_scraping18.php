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

    echo "=== One Piece Episode 1148 Page ===\n";
    if (preg_match('/<title>(.*?)<\/title>/si', $html, $match)) {
        echo "Title: " . $match[1] . "\n";
    }

    // Look for iframe
    if (preg_match('/<iframe[^>]*src="([^"]*)"[^>]*>/si', $html, $match)) {
        echo "Found iframe src: " . $match[1] . "\n";
    } else {
        echo "No iframe found\n";
    }

    // Look for mirror_link divs
    if (preg_match_all('/<div[^>]*class="[^"]*mirror_link[^"]*"[^>]*>(.*?)<\/div>/si', $html, $matches)) {
        echo "Found " . count($matches[0]) . " mirror_link divs:\n";
        for ($i = 0; $i < count($matches[0]); $i++) {
            echo "Mirror " . ($i + 1) . ":\n";
            $content = $matches[1][$i];

            // Look for h4 (resolution)
            if (preg_match('/<h4[^>]*>(.*?)<\/h4>/si', $content, $h4Match)) {
                echo "  Resolution: " . strip_tags($h4Match[1]) . "\n";
            }

            // Look for links
            if (preg_match_all('/<a[^>]*href="([^"]*)"[^>]*>(.*?)<\/a>/si', $content, $linkMatches)) {
                echo "  Links:\n";
                for ($j = 0; $j < count($linkMatches[0]); $j++) {
                    echo "    " . $linkMatches[1][$j] . " - " . strip_tags($linkMatches[2][$j]) . "\n";
                }
            }
        }
    } else {
        echo "No mirror_link divs found\n";
    }
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . "\n";
}
