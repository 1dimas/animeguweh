<?php
require_once 'vendor/autoload.php';

use GuzzleHttp\Client;

$client = new Client();
try {
    // Try the correct URL format
    $response = $client->get('https://otakudesu.cloud/anime/one-piece/', [
        'headers' => ['User-Agent' => 'Mozilla/5.0'],
        'verify' => false
    ]);
    $html = $response->getBody()->getContents();

    echo "=== Page Title ===\n";
    if (preg_match('/<title>(.*?)<\/title>/si', $html, $match)) {
        echo $match[1] . "\n";
    }

    echo "=== Checking for One Piece content ===\n";
    if (strpos($html, 'One Piece') !== false) {
        echo "✓ Contains 'One Piece'\n";
    } else {
        echo "✗ Does NOT contain 'One Piece'\n";
    }

    echo "=== Looking for episode content ===\n";
    // Look for any mention of episodes
    $episodeKeywords = ['episode', 'Episode', 'EPISODE'];
    $found = false;
    foreach ($episodeKeywords as $keyword) {
        if (strpos($html, $keyword) !== false) {
            echo "✓ Contains '$keyword'\n";
            $found = true;
        }
    }
    if (!$found) {
        echo "✗ No episode keywords found\n";
    }

    echo "=== Sample of page content ===\n";
    // Get a sample of the body content
    if (preg_match('/<body[^>]*>(.*?)<\/body>/si', $html, $match)) {
        $body = strip_tags($match[1]);
        echo substr($body, 0, 1000) . "...\n";
    }
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . "\n";
}
