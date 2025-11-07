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

    echo "=== Testing mirrorstream links ===\n";

    // Look for mirrorstream div and extract actual links
    if (preg_match('/<div[^>]*class="mirrorstream"[^>]*>(.*?)<\/div>/si', $html, $match)) {
        echo "Found mirrorstream div:\n";
        $mirrorContent = $match[1];

        // Look for onclick attributes that might contain actual links
        if (preg_match_all('/onclick="[^"]*window\.open\([^"]*[\'"]([^\'"]*)[\'"]/si', $mirrorContent, $onclickMatches)) {
            echo "Found onclick links:\n";
            for ($i = 0; $i < count($onclickMatches[1]); $i++) {
                echo ($i + 1) . ". " . $onclickMatches[1][$i] . "\n";
            }
        }

        // Look for data attributes
        if (preg_match_all('/data-(?:url|link)="([^"]*)"/si', $mirrorContent, $dataMatches)) {
            echo "\nFound data-url/data-link attributes:\n";
            for ($i = 0; $i < count($dataMatches[1]); $i++) {
                echo ($i + 1) . ". " . $dataMatches[1][$i] . "\n";
            }
        }

        // Look for any href that are not #
        if (preg_match_all('/href="([^"]*)"/si', $mirrorContent, $hrefMatches)) {
            echo "\nFound all href attributes:\n";
            for ($i = 0; $i < count($hrefMatches[1]); $i++) {
                $href = $hrefMatches[1][$i];
                if ($href !== '#') {
                    echo ($i + 1) . ". " . $href . "\n";
                }
            }
        }
    } else {
        echo "No mirrorstream div found\n";
    }
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . "\n";
}
