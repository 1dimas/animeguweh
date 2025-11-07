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

    // Look for all anime links
    if (preg_match_all('/<a[^>]*href="([^"]*)"[^>]*>([^<]*One Piece[^<]*)/i', $html, $matches)) {
        echo "Found One Piece links:\n";
        for ($i = 0; $i < count($matches[0]); $i++) {
            echo ($i + 1) . ". " . $matches[1][$i] . " - " . strip_tags($matches[2][$i]) . "\n";
        }
    } else {
        echo "No One Piece links found\n";
    }

    // Look for any anime that might be One Piece
    if (preg_match_all('/<a[^>]*href="([^"]*)"[^>]*>([^<]*)/i', $html, $matches)) {
        echo "\nFirst 20 anime links:\n";
        for ($i = 0; $i < min(20, count($matches[0])); $i++) {
            $title = strip_tags($matches[2][$i]);
            if (strpos($title, 'One Piece') !== false) {
                echo "FOUND: " . $matches[1][$i] . " - " . $title . "\n";
            } else {
                echo ($i + 1) . ". " . $matches[1][$i] . " - " . substr($title, 0, 30) . "\n";
            }
        }
    }
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . "\n";
}
