<?php

declare(strict_types=1);

namespace Modules\Distribution\Channels;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Modules\Distribution\Contracts\ChannelPoster;
use RuntimeException;

/**
 * The site's Facebook page (Graph API, /{page-id}/feed with a message and the article link, which
 * Facebook turns into a link card). Needs a page access token with pages_manage_posts; outside
 * development mode the Meta app needs app review for that permission.
 */
class FacebookPoster implements ChannelPoster
{
    public function post(SocialPost $post, array $settings): PostResult
    {
        [$page, $token] = $this->credentials($settings);

        $id = (string) $this->call('post', "/{$page}/feed", [
            'message' => $post->text,
            'link' => $post->url,
            'access_token' => $token,
        ])->json('id');

        return new PostResult($id ?: null, $id !== '' ? 'https://www.facebook.com/'.$id : null);
    }

    public function verify(array $settings): string
    {
        [$page, $token] = $this->credentials($settings);

        $name = (string) ($this->call('get', "/{$page}", ['fields' => 'name', 'access_token' => $token])->json('name') ?? $page);

        return __('distribution.check.facebook_ok', ['page' => $name]);
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array{0: string, 1: string}
     */
    protected function credentials(array $settings): array
    {
        $page = trim((string) ($settings['facebook_page_id'] ?? ''));
        $token = (string) ($settings['facebook_token'] ?? '');

        if ($page === '' || $token === '') {
            throw new RuntimeException(__('distribution.check.facebook_missing'));
        }

        return [$page, $token];
    }

    /** @param  array<string, mixed>  $data  sent as a form (the token never goes into the URL) */
    protected function call(string $method, string $path, array $data): Response
    {
        $url = rtrim((string) config('distribution.facebook.graph', 'https://graph.facebook.com/v21.0'), '/').$path;
        $request = Http::timeout(20)->asForm();
        $response = $method === 'get'
            ? $request->withToken((string) $data['access_token'])->get($url, array_diff_key($data, ['access_token' => true]))
            : $request->post($url, $data);

        if (! $response->successful()) {
            throw new RuntimeException('Facebook answered '.$response->status().': '.($response->json('error.message') ?? 'no details'));
        }

        return $response;
    }
}
