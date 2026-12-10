<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\Newsroom\Ai\NoAiAvailableException;
use Modules\Newsroom\Support\Headline;
use Throwable;

/**
 * Finds a free photo for an article on Unsplash. The AI looks at the candidates (the small
 * pictures, when a model that sees images is available; else Unsplash's descriptions) and picks
 * the one that fits, or none: no watermarks, logos, text-heavy pictures, and no stock photo that
 * would pass for the real event, person or place. The photo is hot-linked from Unsplash with the
 * photographer's credit and link, and Unsplash's download endpoint is called, as its API terms ask.
 */
class ImageService
{
    public const API = 'https://api.unsplash.com';

    /** Candidates shown to the AI. */
    public const CANDIDATES = 6;

    /** Narrowest photo kept (pixels): the article image is shown up to 1200 wide. */
    public const MIN_WIDTH = 1600;

    public function __construct(
        protected AiService $ai,
    ) {
    }

    public function isConfigured(): bool
    {
        return filled(config('newsroom.unsplash.access_key'));
    }

    /**
     * @param  list<string>  $keywords
     * @return array{image: array{url: string, alt: string, caption: string, credit: string, credit_url: string}|null, reason: string|null, model: string|null, tokens: int}
     */
    public function find(string $title, array $keywords, int $storyId): array
    {
        $none = static fn (string $reason, ?string $model = null, int $tokens = 0): array => ['image' => null, 'reason' => $reason, 'model' => $model, 'tokens' => $tokens];

        if (! $this->isConfigured()) {
            return $none('No image: Unsplash is not set up (Integrations › Content sources).');
        }

        $tokens = 0;
        $models = [];
        $candidates = $this->candidates($title, $keywords, $storyId, $tokens, $models);

        if ($candidates === []) {
            return $none('No image: Unsplash had no fitting landscape photo.', $models[0] ?? null, $tokens);
        }

        $vision = $this->ai->canSeeImages();
        $pictures = $vision ? $this->pictures($candidates) : [];
        $list = '';

        foreach ($candidates as $i => $photo) {
            $list .= '['.($i + 1).'] '.Str::limit(trim(($photo['description'] ?? '').' / '.($photo['alt_description'] ?? ''), ' /'), 240).'; '.$photo['width'].'x'.$photo['height']."\n";
        }

        $ask = fn (array $pictures) => $this->ai->json(
            'image',
            'You are the photo editor of an English news site. You choose the article\'s main picture from free stock photos.',
            "Article headline: {$title}\nKeywords: ".implode(', ', array_slice($keywords, 0, 6))."\n\nCandidate photos"
            .($pictures !== [] ? ' (the pictures follow in the same order)' : ' (Unsplash\'s descriptions)').":\n{$list}\n"
            .'Pick the photo that fits the article best as a clear, relevant illustration. Reject photos with watermarks, logos or brand names, '
            .'much text, poor quality, or anything misleading: a stock photo must never look like the real event, person or place of the story '
            .'(prefer symbolic pictures, e.g. tax forms and a calculator for a tax story; not a random politician for a policy story). '
            .'Return 0 if none of the candidates clearly matches the article\'s topic—never pick an unrelated filler photo. '
            .'Return JSON: {"choice": number of the photo or 0 when none fits, "alt": "what the picture shows, for screen readers, max 120 characters", '
            .'"caption": "short caption that describes the picture as an illustration, never claiming it shows the story\'s event"}.',
            500,
            ['story_id' => $storyId],
            [],
            $pictures,
        );

        try {
            try {
                $result = $ask($pictures);
            } catch (NoAiAvailableException $e) {
                // Only some models see pictures; when they are all busy, any model can choose from the descriptions.
                if ($pictures === []) {
                    throw $e;
                }

                $result = $ask([]);
            }
        } catch (Throwable $e) {
            return $none('No image: '.$e->getMessage(), $models[0] ?? null, $tokens);
        }

        $tokens += $result->reply->tokens();
        $choice = (int) ($result->data['choice'] ?? 0);
        $photo = $candidates[$choice - 1] ?? null;

        if ($photo === null) {
            return $none('No image: none of the Unsplash photos fitted.', $result->modelKey(), $tokens);
        }

        $this->countDownload($photo);

        $name = trim((string) ($photo['user']['name'] ?? '')) ?: 'Unsplash';
        $utm = '?utm_source='.rawurlencode((string) config('newsroom.unsplash.app_name', 'mediaverse')).'&utm_medium=referral';

        return [
            'image' => [
                'url' => (string) $photo['urls']['regular'],
                'alt' => Str::limit(trim(strip_tags((string) ($result->data['alt'] ?? ''))) ?: (string) ($photo['alt_description'] ?? $title), 250, ''),
                'caption' => Str::limit(trim(strip_tags((string) ($result->data['caption'] ?? ''))), 250, ''),
                'credit' => Str::limit("Photo by {$name} on Unsplash", 250, ''),
                'credit_url' => (string) ($photo['user']['links']['html'] ?? 'https://unsplash.com').$utm,
            ],
            'reason' => null,
            'model' => $result->modelKey(),
            'tokens' => $tokens,
        ];
    }

    /**
     * Landscape photos at least MIN_WIDTH wide: tries the given keywords and headline words first,
     * and asks the AI for visual stock-photo queries only when those return nothing.
     *
     * @param  list<string>  $keywords
     * @param  list<string>  $models
     * @return list<array<string, mixed>>
     */
    protected function candidates(string $title, array $keywords, int $storyId, int &$tokens, array &$models): array
    {
        $words = Headline::words($title);
        $queries = $this->uniqueQueries([
            ...array_slice($keywords, 0, 5),
            implode(' ', array_slice($words, 0, 3)),
            implode(' ', array_slice($words, -3)),
        ]);

        $photos = $this->collectPhotos($queries);

        if ($photos === []) {
            $suggested = $this->suggestVisualQueries($title, $keywords, $storyId, $tokens, $models);
            $photos = $this->collectPhotos($this->uniqueQueries($suggested, $queries));
        }

        return array_slice(array_values($photos), 0, self::CANDIDATES);
    }

    /**
     * @param  list<string>  $queries
     * @param  array<string, array<string, mixed>>  $photos
     * @return array<string, array<string, mixed>>
     */
    protected function collectPhotos(array $queries, array $photos = []): array
    {
        foreach ($queries as $query) {
            foreach ($this->search($query) as $photo) {
                if (! isset($photos[$photo['id']]) && (int) $photo['width'] >= self::MIN_WIDTH && (int) $photo['width'] > (int) $photo['height'] && filled($photo['urls']['regular'] ?? null)) {
                    $photos[$photo['id']] = $photo;
                }
            }

            if (count($photos) >= self::CANDIDATES) {
                break;
            }
        }

        return $photos;
    }

    /**
     * Deduplicated non-empty search strings, optionally excluding queries already tried.
     *
     * @param  list<string>  $raw
     * @param  list<string>  $exclude
     * @return list<string>
     */
    protected function uniqueQueries(array $raw, array $exclude = []): array
    {
        $seen = array_fill_keys(array_map('mb_strtolower', $exclude), true);
        $out = [];

        foreach ($raw as $item) {
            $q = trim((string) preg_replace('/\s+/u', ' ', $item));
            $key = mb_strtolower($q);

            if ($q === '' || isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $out[] = $q;
        }

        return $out;
    }

    /**
     * Asks the AI for 2-3 literal, topic-faithful stock-photo search queries when specific names
     * or keywords returned zero photos on Unsplash.
     *
     * @param  list<string>  $keywords
     * @param  list<string>  $models
     * @return list<string>
     */
    protected function suggestVisualQueries(string $title, array $keywords, int $storyId, int &$tokens, array &$models): array
    {
        try {
            $result = $this->ai->json(
                'image_query',
                'You suggest Unsplash stock-photo search terms for an English news site.',
                "Headline: {$title}\nKeywords: ".implode(', ', array_slice($keywords, 0, 6))."\n\n"
                .'Give 3 short English search queries (2 to 4 words each) for a literal, clearly relevant landscape stock photo. '
                .'Describe the real visual setting or subject of the story (for example, "san francisco office building" or "commercial real estate" for an office tower deal). '
                .'Never include private company names, person names, or street numbers, and never suggest unrelated generic filler. '
                .'Return JSON: {"queries": ["query 1", "query 2", "query 3"]}.',
                180,
                ['story_id' => $storyId],
            );
        } catch (Throwable) {
            return [];
        }

        $tokens += $result->reply->tokens();
        $models[] = $result->modelKey();

        return array_values(array_slice(array_filter(array_map(
            static fn (mixed $q): string => trim(strip_tags((string) $q)),
            (array) ($result->data['queries'] ?? []),
        )), 0, 3));
    }

    /** @return list<array<string, mixed>> */
    protected function search(string $query): array
    {
        try {
            $response = $this->unsplash()->get(self::API.'/search/photos', [
                'query' => $query,
                'per_page' => 15,
                'orientation' => 'landscape',
                'content_filter' => 'high',
            ]);
        } catch (Throwable) {
            return [];
        }

        return $response->successful() ? array_values(array_filter((array) $response->json('results', []), 'is_array')) : [];
    }

    /**
     * The candidates' small pictures as data URLs (some models only take pictures sent inline).
     * A picture that cannot be fetched leaves the whole set out: the AI then reads the descriptions.
     *
     * @param  list<array<string, mixed>>  $candidates
     * @return list<string>
     */
    protected function pictures(array $candidates): array
    {
        $pictures = [];

        foreach ($candidates as $photo) {
            try {
                $response = Http::timeout(15)->get((string) ($photo['urls']['small'] ?? $photo['urls']['thumb'] ?? ''));
            } catch (Throwable) {
                return [];
            }

            if (! $response->successful()) {
                return [];
            }

            $type = Str::before((string) $response->header('Content-Type'), ';') ?: 'image/jpeg';
            $pictures[] = 'data:'.$type.';base64,'.base64_encode($response->body());
        }

        return $pictures;
    }

    /** Unsplash counts a download when a photo is used (required by its API terms). */
    protected function countDownload(array $photo): void
    {
        $url = $photo['links']['download_location'] ?? null;

        if (! is_string($url) || $url === '') {
            return;
        }

        try {
            $this->unsplash()->get($url);
        } catch (Throwable) {
            // Not counted this time; the photo is still credited and linked.
        }
    }

    protected function unsplash(): \Illuminate\Http\Client\PendingRequest
    {
        return Http::timeout(20)->withHeaders([
            'Authorization' => 'Client-ID '.config('newsroom.unsplash.access_key'),
            'Accept-Version' => 'v1',
        ]);
    }
}
