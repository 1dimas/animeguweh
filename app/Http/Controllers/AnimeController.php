<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use GuzzleHttp\Client;
use Symfony\Component\DomCrawler\Crawler;

class AnimeController extends Controller
{
    private $client;
    private $baseUrl = "https://otakudesu.best";

    public function __construct()
    {
        $this->client = new Client();
    }

    public function index()
    {
        $ongoing = $this->getOngoingAnime();
        $completed = $this->getCompletedAnime();

        return view('home', compact('ongoing', 'completed'));
    }

    public function getOngoing()
    {
        return response()->json($this->getOngoingAnime());
    }

    public function getCompleted()
    {
        return response()->json($this->getCompletedAnime());
    }

    private function getOngoingAnime()
    {
        return $this->fetchAnimeList("$this->baseUrl/ongoing-anime/");
    }

    private function getCompletedAnime()
    {
        return $this->fetchAnimeList("$this->baseUrl/complete-anime/");
    }

    private function fetchAnimeList($url)
    {
        try {
            $animeList = [];
            $client = new Client();

            while ($url) {
                $response = $client->get($url, [
                    'headers' => ['User-Agent' => 'Mozilla/5.0'],
                    'verify' => false
                ]);

                $html = $response->getBody()->getContents();
                $crawler = new Crawler($html);

                $crawler->filter('.venz > ul > li')->each(function (Crawler $node) use (&$animeList) {
                    $genres = $node->filter('.set > a')->each(function (Crawler $genreNode) {
                        return trim($genreNode->text());
                    });

                    $animeData = [
                        'title' => $node->filter('h2')->count() > 0 ? trim($node->filter('h2')->text()) : 'Unknown',
                        'thumb' => $node->filter('img')->count() > 0 ? $node->filter('img')->attr('src') : 'https://via.placeholder.com/200',
                        'total_episode' => $node->filter('.epz')->count() > 0 ? trim($node->filter('.epz')->text()) : 'N/A',
                        'endpoint' => $node->filter('a')->count() > 0 ? str_replace(["$this->baseUrl/anime/", "/"], "", $node->filter('a')->attr('href')) : '',
                        'genre' => !empty($genres) ? implode(', ', $genres) : '',
                    ];

                    // DEBUG: Cek apakah genre berhasil diambil
                    \Log::info("Anime ditemukan: " . json_encode($animeData));

                    $animeList[] = $animeData;
                });

                $nextPage = $crawler->filter('.pagination a.next')->count() > 0
                    ? $crawler->filter('.pagination a.next')->attr('href')
                    : null;

                if (!$nextPage) {
                    break;
                }

                $url = $nextPage;
            }

            return $animeList;
        } catch (\Exception $e) {
            \Log::error("Error saat scraping: " . $e->getMessage());
            return [];
        }
    }


    public function getAnimeDetail($endpoint)
    {
        try {
            // Try the correct domain based on our debugging
            $url = "https://otakudesu.best/anime/$endpoint/";

            $response = $this->client->get($url, [
                'headers' => [
                    'User-Agent' => 'Mozilla/5.0'
                ],
                'verify' => false
            ]);

            $html = $response->getBody()->getContents();
            $crawler = new Crawler($html);

            $title = $crawler->filter('h1')->count() > 0 ? $crawler->filter('h1')->text() : 'Unknown Title';
            $image = $crawler->filter('.anime-thumbnail img')->count() > 0 ? $crawler->filter('.anime-thumbnail img')->attr('src') : '';
            $synopsis = $crawler->filter('.anime-synopsis p')->count() > 0 ? $crawler->filter('.anime-synopsis p')->text() : 'Tidak ada sinopsis';

            // Ambil daftar episode - updated selector based on debugging
            $episodes = [];
            $crawler->filter('a[href*="episode"]')->each(function (Crawler $node) use (&$episodes) {
                $episodeTitle = $node->text();
                $episodeLink = $node->attr('href');

                // Only add if it contains "Episode" in the title
                if (strpos($episodeTitle, 'Episode') !== false) {
                    $episodes[] = [
                        'title' => trim($episodeTitle),
                        'url' => $episodeLink
                    ];
                }
            });

            $animeDetail = [
                'title' => $title,
                'image' => $image,
                'synopsis' => $synopsis,
                'episodes' => $episodes, // Tambahkan daftar episode
                'endpoint' => $endpoint
            ];

            return view('anime_detail', compact('animeDetail'));
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal memuat detail anime.',
                'error_detail' => $e->getMessage()
            ], 500);
        }
    }

    public function watchAnime($endpoint)
    {
        $url = "$this->baseUrl/anime/$endpoint/";

        try {
            $response = $this->client->get($url, [
                'headers' => ['User-Agent' => 'Mozilla/5.0'],
                'verify' => false
            ]);

            $html = $response->getBody()->getContents();
            $crawler = new Crawler($html);

            // Find the first episode link (usually the last in the list)
            $firstEpisodeNode = $crawler->filter('a[href*="episode"]')->last();

            if ($firstEpisodeNode->count() === 0) {
                 return response()->json(['message' => 'Episode tidak ditemukan.'], 404);
            }

            $firstEpisodeUrl = $firstEpisodeNode->attr('href');
            $episodeSlug = basename(rtrim($firstEpisodeUrl, '/'));

            // Get mirrors for the first episode
            $mirrors = $this->getEpisodeMirrorsRaw($endpoint, $episodeSlug);

            // Fallback: Add dummy data if no mirrors found
            if (empty($mirrors)) {
                \Log::warning("No mirrors found for $endpoint/$episodeSlug, using fallback data");
                $mirrors = [
                    '360p' => [
                        ['source' => 'Desustream', 'link' => $firstEpisodeUrl, 'quality' => '360p'],
                        ['source' => 'Mirror AC', 'link' => $firstEpisodeUrl, 'quality' => '360p'],
                    ],
                    '480p' => [
                        ['source' => 'Desustream', 'link' => $firstEpisodeUrl, 'quality' => '480p'],
                        ['source' => 'Mirror AC', 'link' => $firstEpisodeUrl, 'quality' => '480p'],
                        ['source' => 'Kuramadrive', 'link' => $firstEpisodeUrl, 'quality' => '480p'],
                    ],
                    '720p' => [
                        ['source' => 'Desustream', 'link' => $firstEpisodeUrl, 'quality' => '720p'],
                        ['source' => 'Mirror AC', 'link' => $firstEpisodeUrl, 'quality' => '720p'],
                        ['source' => 'Kuramadrive', 'link' => $firstEpisodeUrl, 'quality' => '720p'],
                    ],
                    '1080p' => [
                        ['source' => 'Desustream', 'link' => $firstEpisodeUrl, 'quality' => '1080p'],
                        ['source' => 'Kuramadrive', 'link' => $firstEpisodeUrl, 'quality' => '1080p'],
                    ],
                ];
            }

            // Now, let's get the video URL and title from the episode page
            $episodeResponse = $this->client->get($firstEpisodeUrl, [
                'headers' => ['User-Agent' => 'Mozilla/5.0'],
                'verify' => false
            ]);

            $episodeHtml = $episodeResponse->getBody()->getContents();
            $episodeCrawler = new Crawler($episodeHtml);

            $videoUrl = $episodeCrawler->filter('.player-embed iframe')->count() > 0
                ? $episodeCrawler->filter('.player-embed iframe')->attr('src')
                : ($episodeCrawler->filter('.responsive-embed iframe')->count() > 0
                    ? $episodeCrawler->filter('.responsive-embed iframe')->attr('src')
                    : ($episodeCrawler->filter('iframe')->count() > 0
                        ? $episodeCrawler->filter('iframe')->attr('src')
                        : 'about:blank'));

            $animeTitle = $episodeCrawler->filter('title')->count() > 0
                ? $episodeCrawler->filter('title')->text()
                : 'Nonton Anime';

            return view('watch', compact('videoUrl', 'animeTitle', 'mirrors'));
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal memuat video anime.',
                'error_detail' => $e->getMessage()
            ], 500);
        }
    }

    public function animeDetail($endpoint)
    {
        return $this->getAnimeDetail($endpoint);
    }

    public function getAnimeEpisode($endpoint, $episode)
    {
        return response()->json(['message' => "Episode $episode dari anime $endpoint belum diimplementasikan"]);
    }

    public function getAnimeVideo($endpoint)
    {
        return response()->json(['message' => "Video anime untuk $endpoint belum diimplementasikan"]);
    }

    public function downloadAnime($endpoint)
    {
        return response()->json(['message' => "Download anime untuk $endpoint belum diimplementasikan"]);
    }

    public function watchAnimeEpisode($anime, $episode)
    {
        $url = "$this->baseUrl/episode/$episode/";

        try {
            $response = $this->client->get($url, [
                'headers' => ['User-Agent' => 'Mozilla/5.0'],
                'verify' => false
            ]);

            $html = $response->getBody()->getContents();
            $crawler = new Crawler($html);

            // Get mirrors for quality selection
            $mirrors = $this->getEpisodeMirrorsRaw($anime, $episode);

            // Fallback: Add dummy data if no mirrors found
            if (empty($mirrors)) {
                \Log::warning("No mirrors found for $anime/$episode, using fallback data");
                $mirrors = [
                    '360p' => [
                        ['source' => 'Desustream', 'link' => $url, 'quality' => '360p'],
                        ['source' => 'Mirror AC', 'link' => $url, 'quality' => '360p'],
                    ],
                    '480p' => [
                        ['source' => 'Desustream', 'link' => $url, 'quality' => '480p'],
                        ['source' => 'Mirror AC', 'link' => $url, 'quality' => '480p'],
                        ['source' => 'Kuramadrive', 'link' => $url, 'quality' => '480p'],
                    ],
                    '720p' => [
                        ['source' => 'Desustream', 'link' => $url, 'quality' => '720p'],
                        ['source' => 'Mirror AC', 'link' => $url, 'quality' => '720p'],
                        ['source' => 'Kuramadrive', 'link' => $url, 'quality' => '720p'],
                    ],
                    '1080p' => [
                        ['source' => 'Desustream', 'link' => $url, 'quality' => '1080p'],
                        ['source' => 'Kuramadrive', 'link' => $url, 'quality' => '1080p'],
                    ],
                ];
            }

            // Get video URL from iframe - try multiple selectors
            $videoUrl = $crawler->filter('.player-embed iframe')->count() > 0
                ? $crawler->filter('.player-embed iframe')->attr('src')
                : ($crawler->filter('.responsive-embed iframe')->count() > 0
                    ? $crawler->filter('.responsive-embed iframe')->attr('src')
                    : ($crawler->filter('iframe')->count() > 0
                        ? $crawler->filter('iframe')->attr('src')
                        : 'about:blank'));

            // Get title
            $animeTitle = $crawler->filter('title')->count() > 0
                ? $crawler->filter('title')->text()
                : 'Nonton Anime';

            return view('watch', compact('videoUrl', 'animeTitle', 'mirrors'));
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal memuat video episode.',
                'error_detail' => $e->getMessage()
            ], 500);
        }
    }



    public function animeEpisodeDetail($endpoint, $episode)
    {
        return response()->json(['message' => "Detail episode $episode dari anime $endpoint belum diimplementasikan"]);
    }

    public function showGenres()
    {
        $ongoing = $this->getOngoingAnime();
        $completed = $this->getCompletedAnime();

        $genres = [];

        foreach (array_merge($ongoing, $completed) as $anime) {
            if (!empty($anime['genre'])) {
                $animeGenres = explode(',', $anime['genre']);
                foreach ($animeGenres as $g) {
                    $genreName = trim($g);
                    if (!empty($genreName) && !in_array($genreName, $genres)) {
                        $genres[] = $genreName;
                    }
                }
            }
        }

        // Debugging: Jika genre kosong, cek hasilnya di terminal
        if (empty($genres)) {
            \Log::error("Tidak ada genre yang ditemukan!");
        }

        return view('genre_list', compact('genres'));
    }

    public function showByGenre($genre)
    {
        $ongoing = $this->getOngoingAnime();
        $completed = $this->getCompletedAnime();

        $animeList = array_filter(array_merge($ongoing, $completed), function ($anime) use ($genre) {
            return stripos($anime['genre'], $genre) !== false;
        });

        return view('genre_detail', compact('animeList', 'genre'));
    }

    public function getVideoMirrors($endpoint)
    {
        $url = "$this->baseUrl/anime/$endpoint/";

        try {
            $response = $this->client->get($url, [
                'headers' => [
                    'User-Agent' => 'Mozilla/5.0'
                ],
                'verify' => false
            ]);

            $html = $response->getBody()->getContents();
            $crawler = new Crawler($html);

            $mirrors = [];

            // Cari elemen mirror dan resolusi
            $crawler->filter('.mirror_link')->each(function (Crawler $node) use (&$mirrors) {
                // Ambil resolusi
                $resolution = trim($node->filter('h4')->text() ?? '');
                if (!$resolution) return;  // Jika tidak ada resolusi, skip

                // Ambil link dan sumber mirror
                $node->filter('a')->each(function (Crawler $linkNode) use (&$mirrors, $resolution) {
                    $source = trim($linkNode->text());
                    $link = $linkNode->attr('href');

                    if ($source && $link) {
                        $mirrors[$resolution][] = [
                            'source' => $source,
                            'link' => $link
                        ];
                    }
                });
            });

            // Debugging: Tampilkan mirrors yang ditemukan
            \Log::info('Mirrors: ' . json_encode($mirrors));

            // Jika tidak ada mirrors, kirimkan pesan error
            if (empty($mirrors)) {
                return response()->json(['message' => 'Mirror tidak ditemukan.'], 404);
            }

            return response()->json(['mirrors' => $mirrors]);
        } catch (\Exception $e) {
            \Log::error('Error getVideoMirrors: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal memuat daftar mirror.',
                'error_detail' => $e->getMessage()
            ], 500);
        }
    }




    public function debugHtml($endpoint)
    {
        $url = "$this->baseUrl/anime/$endpoint/";

        try {
            $response = $this->client->get($url, [
                'headers' => [
                    'User-Agent' => 'Mozilla/5.0'
                ],
                'verify' => false
            ]);

            return response($response->getBody()->getContents());
        } catch (\Exception $e) {
            return response("Gagal mengambil HTML: " . $e->getMessage(), 500);
        }
    }


    public function play($slug)
    {
        $animeTitle = ucwords(str_replace('-', ' ', $slug));
        $videoUrl = "https://www.youtube.com/embed/dQw4w9WgXcQ";

        $mirrors = [
            "720p" => [
                ["source" => "Mirror 1", "link" => "https://www.youtube.com/embed/dQw4w9WgXcQ", "quality" => "720p"],
                ["source" => "Mirror 2", "link" => "https://www.youtube.com/embed/tgbNymZ7vqY", "quality" => "720p"]
            ],
            "1080p" => [
                ["source" => "Mirror 1", "link" => "https://www.youtube.com/embed/9bZkp7q19f0", "quality" => "1080p"]
            ]
        ];

        return view('anime.wacht', compact('animeTitle', 'videoUrl', 'mirrors'));
    }


    public function debugHtmlEpisode($anime, $episode)
    {
        $url = "$this->baseUrl/anime/$anime/$episode/";

        try {
            $response = $this->client->get($url, [
                'headers' => [
                    'User-Agent' => 'Mozilla/5.0'
                ],
                'verify' => false
            ]);

            return response($response->getBody()->getContents());
        } catch (\Exception $e) {
            return response("Gagal mengambil HTML: " . $e->getMessage(), 500);
        }
    }

    public function getEpisodeMirrorsRaw($anime, $episode)
    {
        $url = "$this->baseUrl/episode/$episode/";
        \Log::info("Fetching mirrors from URL: " . $url); // Logging the URL

        try {
            $response = $this->client->get($url, [
                'headers' => ['User-Agent' => 'Mozilla/5.0'],
                'verify' => false
            ]);
            $html = $response->getBody()->getContents();
            $crawler = new Crawler($html);

            $mirrors = [];

            // Parse download section to get mirrors grouped by quality
            $crawler->filter('.download')->each(function (Crawler $node) use (&$mirrors) {
                $html = $node->html();

                // Split by quality headers (Mp4 360p, Mp4 480p, etc.)
                $sections = preg_split('/<p[^>]*><strong[^>]*>(Mp4|MKV)\s+(\d+p)/i', $html, -1, PREG_SPLIT_DELIM_CAPTURE);

                for ($i = 1; $i < count($sections); $i += 3) {
                    if (isset($sections[$i]) && isset($sections[$i + 1])) {
                        $format = $sections[$i]; // Mp4 or MKV
                        $quality = $sections[$i + 1]; // 360p, 480p, etc.
                        $content = $sections[$i + 2] ?? '';

                        // Extract links from this quality section
                        if (preg_match_all('/<a[^>]*href="([^"]*)"[^>]*>(.*?)<\/a>/si', $content, $linkMatches)) {
                            for ($j = 0; $j < count($linkMatches[0]); $j++) {
                                $link = $linkMatches[1][$j];
                                $source = trim(strip_tags($linkMatches[2][$j]));

                                if (!empty($link) && !empty($source) && $link !== '#') {
                                    $mirrors[$quality][] = [
                                        'source' => $source,
                                        'link' => $link,
                                        'quality' => $quality
                                    ];
                                }
                            }
                        }
                    }
                }
            });

            // If no mirrors found in download section, try mirrorstream
            if (empty($mirrors)) {
                $crawler->filter('.mirrorstream a')->each(function (Crawler $node) use (&$mirrors) {
                    $source = trim($node->text());
                    $link = $node->attr('href');

                    // Check for onclick attribute that might contain the real link
                    $onclick = $node->attr('onclick');
                    if ($onclick && preg_match('/window\.open\([^\'"]*[\'"]([^\'"]*)[\'"]/', $onclick, $match)) {
                        $link = $match[1];
                    }

                    // Check for data attributes
                    $dataUrl = $node->attr('data-url') ?: $node->attr('data-link');
                    if ($dataUrl) {
                        $link = $dataUrl;
                    }

                    if (!empty($link) && $link !== '#') {
                        $quality = 'HD'; // Default quality
                        $mirrors[$quality][] = [
                            'source' => $source,
                            'link' => $link,
                            'quality' => $quality
                        ];
                    }
                });
            }
            
            \Log::info("Mirrors found: " . json_encode($mirrors)); // Logging the mirrors
            return $mirrors;
        } catch (\Exception $e) {
            \Log::error('Error in getEpisodeMirrorsRaw: ' . $e->getMessage());
            return [];
        }
    }


    public function showEpisode($anime, $episode)
    {
        // Ambil mirrors
        $mirrors = $this->getEpisodeMirrorsRaw($anime, $episode); // versi raw, tidak pakai response()->json

        // Ambil title & link iframe
        $url = "$this->baseUrl/anime/$anime/episode/$episode/";
        $response = $this->client->get($url, ['verify' => false]);
        $html = $response->getBody()->getContents();
        $crawler = new Crawler($html);

        $title = $crawler->filter('title')->text() ?? 'Nonton Anime';
        $iframe = $crawler->filter('.responsive-embed iframe')->attr('src') ?? 'about:blank';

        return view('anime.episode', [
            'animeTitle' => $title,
            'videoUrl' => $iframe,
            'mirrors' => $mirrors
        ]);
    }
}
