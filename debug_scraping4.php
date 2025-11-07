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

    echo "=== Sample HTML around episode mentions ===\n";
    $lines = explode("\n", $html);
    $episodeLines = [];
    foreach ($lines as $lineNum => $line) {
        if (stripos($line, 'episode') !== false) {
            $episodeLines[] = "Line " . ($lineNum + 1) . ": " . trim($line);
            if (isset($lines[$lineNum + 1])) {
                $episodeLines[] = "Line " . ($lineNum + 2) . ": " . trim($lines[$lineNum + 1]);
            }
            $episodeLines[] = "---";
        }
    }

    if (empty($episodeLines)) {
        echo "No lines containing 'episode' found\n";
    } else {
        foreach (array_slice($episodeLines, 0, 20) as $line) {
            echo $line . "\n";
        }
    }

    echo "\n=== Looking for any links ===\n";
    if (preg_match_all('/<a[^>]*href="([^"]*)"[^>]*>([^<]*)</i', $html, $matches)) {
        echo "Found " . count($matches[0]) . " links total. First 10:\n";
        for ($i = 0; $i < min(10, count($matches[0])); $i++) {
            echo ($i + 1) . ". " . $matches[1][$i] . " - " . strip_tags($matches[2][$i]) . "\n";
        }
    }
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . "\n";
}
