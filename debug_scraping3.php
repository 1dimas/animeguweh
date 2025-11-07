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

    echo "=== Looking for /episode/ links ===\n";
    if (preg_match_all('/href="([^"]*\/episode\/[^"]*)"[^>]*>([^<]*)/i', $html, $matches)) {
        echo "Found " . count($matches[0]) . " /episode/ links:\n";
        for ($i = 0; $i < min(10, count($matches[0])); $i++) {
            echo ($i + 1) . ". " . $matches[1][$i] . " - " . strip_tags($matches[2][$i]) . "\n";
        }
    } else {
        echo "No /episode/ links found\n";
    }

    echo "\n=== Looking for any episode pattern ===\n";
    if (preg_match_all('/<a[^>]*href="([^"]*)"[^>]*>(Episode\s*\d+[^<]*)</i', $html, $matches)) {
        echo "Found " . count($matches[0]) . " episode pattern links:\n";
        for ($i = 0; $i < min(10, count($matches[0])); $i++) {
            echo ($i + 1) . ". " . $matches[1][$i] . " - " . $matches[2][$i] . "\n";
        }
    } else {
        echo "No episode pattern links found\n";
    }

    echo "\n=== Sample HTML around episode mentions ===\n";
    $lines = explode("\n", $html);
    foreach ($lines as $lineNum => $line) {
        if (stripos($line, 'episode') !== false) {
            echo "Line " . ($lineNum + 1) . ": " . trim($line) . "\n";
            if (isset($lines[$lineNum + 1])) {
                echo "Line " . ($lineNum + 2) . ": " . trim($lines[$lineNum + 1]) . "\n";
            }
            echo "---\n";
        }
    }
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . "\n";
}
