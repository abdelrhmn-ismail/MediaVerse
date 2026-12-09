<?php

declare(strict_types=1);

namespace Modules\Distribution\Channels;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\Distribution\Contracts\ChannelPoster;
use RuntimeException;
use Throwable;

/**
 * The site's Bluesky account (free AT Protocol API): signs in with the handle and an app password
 * (com.atproto.server.createSession; the session is kept an hour, encrypted), then creates a post
 * with a link card (app.bsky.embed.external) and, when the article has a featured image, its
 * thumbnail (com.atproto.repo.uploadBlob).
 */
class BlueskyPoster implements ChannelPoster
{
    /** Bluesky's limits: 300 characters of text, images up to about 1 MB. */
    public const MAX_TEXT = 300;

    public const MAX_IMAGE_BYTES = 950_000;

    public function post(SocialPost $post, array $settings): PostResult
    {
        $session = $this->session($settings);
        $external = [
            'uri' => $post->url,
            'title' => Str::limit($post->title, 300, ''),
            'description' => Str::limit($post->description, 1000, ''),
        ];

        if ($thumb = $this->thumbnail($post->imageUrl, $session['accessJwt'])) {
            $external['thumb'] = $thumb;
        }

        try {
            $created = $this->call('com.atproto.repo.createRecord', [
                'repo' => $session['did'],
                'collection' => 'app.bsky.feed.post',
                'record' => [
                    '$type' => 'app.bsky.feed.post',
                    'text' => Str::limit($post->text, self::MAX_TEXT - 3),
                    'createdAt' => now()->utc()->format('Y-m-d\TH:i:s.v\Z'),
                    'langs' => ['en'],
                    'embed' => ['$type' => 'app.bsky.embed.external', 'external' => $external],
                ],
            ], $session['accessJwt']);
        } catch (Throwable $e) {
            Cache::forget($this->cacheKey($settings)); // an expired session signs in again next time

            throw $e;
        }

        $uri = (string) $created->json('uri');
        $rkey = Str::afterLast($uri, '/');

        return new PostResult($uri ?: null, $rkey !== '' ? "https://bsky.app/profile/{$session['handle']}/post/{$rkey}" : null);
    }

    public function verify(array $settings): string
    {
        Cache::forget($this->cacheKey($settings));
        $session = $this->session($settings);

        return __('distribution.check.bluesky_ok', ['handle' => '@'.$session['handle']]);
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array{accessJwt: string, did: string, handle: string}
     */
    protected function session(array $settings): array
    {
        $handle = ltrim(trim((string) ($settings['bluesky_handle'] ?? '')), '@');
        $password = (string) ($settings['bluesky_password'] ?? '');

        if ($handle === '' || $password === '') {
            throw new RuntimeException(__('distribution.check.bluesky_missing'));
        }

        $cached = Cache::get($this->cacheKey($settings));

        if (is_string($cached)) {
            try {
                return (array) Crypt::decrypt($cached);
            } catch (Throwable) {
                // Made with another APP_KEY: sign in again.
            }
        }

        $response = $this->call('com.atproto.server.createSession', ['identifier' => $handle, 'password' => $password]);
        $session = [
            'accessJwt' => (string) $response->json('accessJwt'),
            'did' => (string) $response->json('did'),
            'handle' => (string) ($response->json('handle') ?: $handle),
        ];

        // Bluesky's session lasts about two hours; signing in for every post would hit its limits.
        Cache::put($this->cacheKey($settings), Crypt::encrypt($session), now()->addHour());

        return $session;
    }

    /**
     * Uploads the article's image as a blob for the link card; null when there is none or it
     * cannot be used (too big, not an image, not reachable): the post goes out without it.
     *
     * @return array<string, mixed>|null
     */
    protected function thumbnail(?string $imageUrl, string $token): ?array
    {
        if ($imageUrl === null || $imageUrl === '') {
            return null;
        }

        try {
            $image = Http::timeout(15)->get($imageUrl);
            $type = (string) $image->header('Content-Type');

            if (! $image->successful() || ! str_starts_with($type, 'image/') || strlen($image->body()) > self::MAX_IMAGE_BYTES) {
                return null;
            }

            $blob = Http::timeout(30)
                ->withToken($token)
                ->withBody($image->body(), $type)
                ->post($this->service().'/xrpc/com.atproto.repo.uploadBlob');

            return $blob->successful() ? (array) $blob->json('blob') : null;
        } catch (Throwable) {
            return null;
        }
    }

    /** @param  array<string, mixed>  $data */
    protected function call(string $method, array $data, ?string $token = null): Response
    {
        $request = Http::timeout(20)->asJson();

        if ($token !== null) {
            $request = $request->withToken($token);
        }

        $response = $request->post($this->service().'/xrpc/'.$method, $data);

        if (! $response->successful()) {
            throw new RuntimeException('Bluesky answered '.$response->status().': '.($response->json('message') ?? $response->json('error') ?? 'no details'));
        }

        return $response;
    }

    protected function service(): string
    {
        return rtrim((string) config('distribution.bluesky.service', 'https://bsky.social'), '/');
    }

    /** @param  array<string, mixed>  $settings */
    protected function cacheKey(array $settings): string
    {
        // Per site already (cache prefix); the password is in the hash, so a new one signs in again.
        return 'distribution-bluesky:'.hash('sha256', ($settings['bluesky_handle'] ?? '').'|'.($settings['bluesky_password'] ?? ''));
    }
}
