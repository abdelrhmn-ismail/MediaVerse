<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Modules\Newsroom\Enums\SourceType;
use Modules\Newsroom\Models\Source;
use Modules\Newsroom\Repositories\Contracts\SourceRepositoryInterface;

/**
 * The news feeds (RSS / Atom) the newsroom reads to find the day's stories and research them.
 * A feed is checked (read once) before it is added or when its address changes. When a site has
 * no feed at all, FeedService adds its niche's default feeds again.
 */
class SourceService
{
    public function __construct(
        protected SourceRepositoryInterface $sources,
        protected FeedService $feeds,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data  name, url, is_active
     *
     * @throws ValidationException
     */
    public function create(array $data): Source
    {
        $data = $this->clean($data);
        $this->feeds->check($data['url']);

        /** @var Source $source */
        $source = $this->sources->create($data + ['type' => SourceType::Rss, 'last_fetched_at' => now(), 'last_error' => null]);

        return $source;
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function update(Source $source, array $data): Source
    {
        $data = $this->clean($data);

        if ($data['url'] !== $source->url) {
            $this->feeds->check($data['url']);
            $data['last_error'] = null;
        }

        /** @var Source $source */
        $source = $this->sources->update($source, $data);

        return $source;
    }

    public function setActive(Source $source, bool $active): void
    {
        $this->sources->update($source, ['is_active' => $active]);
    }

    public function delete(Source $source): void
    {
        $this->sources->delete($source);
    }

    /**
     * Reads the feed now and keeps the result on the source.
     *
     * @return int number of items
     *
     * @throws ValidationException
     */
    public function check(Source $source): int
    {
        try {
            $count = $this->feeds->check($source->url);
        } catch (ValidationException $e) {
            $this->sources->update($source, ['last_fetched_at' => now(), 'last_error' => mb_substr((string) Arr::first(Arr::flatten($e->errors())), 0, 500)]);

            throw $e;
        }

        $this->sources->update($source, ['last_fetched_at' => now(), 'last_error' => null]);

        return $count;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{name: string, url: string, is_active: bool}
     *
     * @throws ValidationException
     */
    protected function clean(array $data): array
    {
        $url = trim((string) ($data['url'] ?? ''));

        if (! preg_match('#^https?://\S+$#i', $url)) {
            throw ValidationException::withMessages(['url' => __('newsroom.errors.feed_url')]);
        }

        return [
            'name' => mb_substr(trim((string) ($data['name'] ?? '')) ?: (string) parse_url($url, PHP_URL_HOST), 0, 120),
            'url' => $url,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];
    }
}
