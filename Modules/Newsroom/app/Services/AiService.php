<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Modules\Newsroom\Ai\AiClientFactory;
use Modules\Newsroom\Ai\AiException;
use Modules\Newsroom\Ai\AiReply;
use Modules\Newsroom\Ai\AiResult;
use Modules\Newsroom\Ai\NoAiAvailableException;
use Modules\Newsroom\Repositories\Contracts\AiUsageRepositoryInterface;
use Modules\Newsroom\Repositories\Contracts\RunRepositoryInterface;

/**
 * Asks the AI chain for a JSON answer.
 *
 * Providers are tried in config('newsroom.order'), each model of a provider in turn. A model is
 * skipped while it rests (after a rate limit or an error) or when today's allowance is used up
 * (requests / tokens, counted here because the free limits are per account). The first good
 * answer wins. Every call is counted in the central database and logged in the site's database.
 */
class AiService
{
    /** Longest wait (seconds) for a busy model before the call fails. */
    public const MAX_WAIT = 60;

    /** Smallest answer allowance: thinking models (gpt-oss, Nemotron) reason before they answer. */
    public const MIN_TOKENS = 1500;

    public function __construct(
        protected AiUsageRepositoryInterface $usage,
        protected RunRepositoryInterface $runs,
        protected AiClientFactory $clients,
    ) {
    }

    /**
     * @param  array{story_id?: int|null, article_id?: int|null}  $context
     * @param  list<string>  $preferNot  "provider:model" keys to try last (e.g. the writer, for the fact check)
     * @param  list<string>  $images  pictures to look at (https or data: URLs); only models that see images are asked
     *
     * @throws NoAiAvailableException
     */
    public function json(string $stage, string $system, string $user, int $maxTokens = 2000, array $context = [], array $preferNot = [], array $images = []): AiResult
    {
        $content = $images === [] ? $user : [
            ['type' => 'text', 'text' => $user],
            ...array_map(static fn (string $url): array => ['type' => 'image_url', 'image_url' => ['url' => $url]], $images),
        ];
        $messages = [
            ['role' => 'system', 'content' => $system."\n\nAnswer with one JSON object only, no text before or after it."],
            ['role' => 'user', 'content' => $content],
        ];
        $maxTokens = max($maxTokens, self::MIN_TOKENS);
        // About 300 tokens a small picture.
        $estimate = (int) ceil((mb_strlen($system) + mb_strlen($user)) / 4) + $maxTokens + 300 * count($images);
        $errors = [];

        // Two rounds: when every model is busy but one is free again within MAX_WAIT seconds
        // (a per-minute token limit, a short overload), wait for it instead of failing the article.
        for ($round = 1; $round <= 2; $round++) {
            $soonest = null;

            foreach ($this->candidates($estimate, $preferNot, $images !== []) as [$provider, $model]) {
                $started = microtime(true);

                try {
                    $reply = $this->clients->make($provider, $this->config($provider))->chat($model, $messages, $maxTokens, true);
                } catch (AiException $e) {
                    $this->usage->addFailure($provider, $model, $this->restUntil($e), $e->getMessage());
                    $this->log($stage, $provider, $model, $context, $started, $e->getMessage());
                    $errors[] = "{$provider}:{$model}: {$e->getMessage()}";

                    if ($e->retryAfterSeconds !== null) {
                        $soonest = min($soonest ?? PHP_INT_MAX, $e->retryAfterSeconds);
                    }

                    continue;
                }

                $this->usage->addUse($provider, $model, $reply->tokens(), $reply->limits);
                $data = $reply->finishReason === 'length' ? null : self::decode($reply->content);

                if ($data === null) {
                    $error = $reply->finishReason === 'length' ? 'The answer was cut off (too long).' : 'The answer was not valid JSON.';
                    $this->log($stage, $provider, $model, $context, $started, $error, $reply->promptTokens, $reply->completionTokens);
                    $errors[] = "{$provider}:{$model}: {$error}";

                    continue;
                }

                $this->log($stage, $provider, $model, $context, $started, null, $reply->promptTokens, $reply->completionTokens);

                return new AiResult($data, $provider, $model, $reply);
            }

            if ($round === 1 && $soonest !== null && $soonest <= self::MAX_WAIT) {
                Sleep::for($soonest + 1)->seconds();

                continue;
            }

            break;
        }

        throw new NoAiAvailableException($errors === []
            ? 'No AI provider is available: add an API key in the admin (Integrations › AI providers), or every model has used up today\'s free allowance.'
            : 'Every AI provider failed: '.implode(' | ', array_slice($errors, -5)));
    }

    /**
     * The chain as it stands today, for the settings screen.
     *
     * requests_left / tokens_left: what is left of the daily allowance by MediaVerse's own count
     * (null = not counted). provider_limits: what the provider said with its last answer, if it says anything.
     *
     * @return list<array{provider: string, label: string, model: string|null, configured: bool, free: bool, requests: int, tokens: int, daily_requests: int, daily_tokens: int, requests_left: int|null, tokens_left: int|null, provider_limits: array<string, int|string>, limits_checked_at: CarbonImmutable|null, resting_until: CarbonImmutable|null, last_error: string|null}>
     */
    public function status(?string $only = null): array
    {
        $rows = [];
        $providers = $only === null ? $this->providers() : [$only => $this->config($only)];

        foreach ($providers as $provider => $config) {
            $perAccount = (bool) ($config['per_account'] ?? false);

            $configured = filled($config['key'] ?? null) && ($config['models'] ?? []) !== [];

            foreach (($config['models'] ?? []) ?: [null] as $model) {
                $usage = $model !== null ? $this->usage->today($provider, $model) : null;

                $requests = $perAccount ? $this->usage->providerRequestsToday($provider) : (int) ($usage->requests ?? 0);
                $dailyRequests = (int) ($config['daily_requests'] ?? 0);
                $dailyTokens = (int) ($config['daily_tokens'] ?? 0);

                $rows[] = [
                    'provider' => $provider,
                    'label' => (string) ($config['label'] ?? $provider),
                    'model' => $model,
                    'configured' => $configured,
                    'free' => (bool) ($config['free'] ?? false),
                    // Per-account providers (OpenRouter): every model shows the account's total.
                    'requests' => $requests,
                    'tokens' => (int) ($usage->tokens ?? 0),
                    'daily_requests' => (int) ($config['daily_requests'] ?? 0),
                    'daily_tokens' => (int) ($config['daily_tokens'] ?? 0),
                    'requests_left' => $dailyRequests > 0 ? max(0, $dailyRequests - $requests) : null,
                    'tokens_left' => $dailyTokens > 0 ? max(0, $dailyTokens - (int) ($usage->tokens ?? 0)) : null,
                    'provider_limits' => (array) ($usage->provider_limits ?? []),
                    'limits_checked_at' => $usage?->limits_checked_at ? CarbonImmutable::instance($usage->limits_checked_at) : null,
                    'resting_until' => $usage?->isResting() ? CarbonImmutable::instance($usage->cooldown_until) : null,
                    'last_error' => $usage->last_error ?? null,
                ];
            }
        }

        return $rows;
    }

    /**
     * Counts a call made outside the chain (the "Save and test" button), with what the provider
     * says is left.
     */
    public function recordUse(string $provider, string $model, AiReply $reply): void
    {
        $this->usage->addUse($provider, $model, $reply->tokens(), $reply->limits);
    }

    /**
     * OpenRouter's own figures for the key: credits used and left, and whether it is on the free
     * tier (50 free-model requests a day) or has bought credits (1,000 a day). Null when it cannot be read.
     *
     * @return array{label: string|null, usage: float, usage_daily: float|null, limit: float|null, limit_remaining: float|null, is_free_tier: bool, free_daily_requests: int}|null
     */
    public function openRouterAccount(): ?array
    {
        $config = $this->config('openrouter');

        if (blank($config['key'] ?? null)) {
            return null;
        }

        try {
            $response = Http::withToken((string) $config['key'])->acceptJson()->timeout(15)
                ->get(rtrim((string) $config['url'], '/').'/key');
        } catch (\Throwable) {
            return null;
        }

        $data = $response->successful() ? (array) $response->json('data', []) : [];

        if ($data === []) {
            return null;
        }

        $freeTier = (bool) ($data['is_free_tier'] ?? true);

        return [
            'label' => isset($data['label']) ? (string) $data['label'] : null,
            'usage' => (float) ($data['usage'] ?? 0),
            'usage_daily' => isset($data['usage_daily']) ? (float) $data['usage_daily'] : null,
            'limit' => isset($data['limit']) ? (float) $data['limit'] : null,
            'limit_remaining' => isset($data['limit_remaining']) ? (float) $data['limit_remaining'] : null,
            'is_free_tier' => $freeTier,
            'free_daily_requests' => $freeTier ? 50 : 1000,
        ];
    }

    /**
     * About how many articles today's allowance still covers, if one article takes $calls requests
     * and $tokens tokens. Each model counts on its own; a per-account provider (OpenRouter) counts once.
     * Null when no configured model has a counted limit (nothing to hold the plan back).
     * The allowance is shared by every site, so this is an estimate, not a reservation.
     */
    public function articlesLeftToday(int $calls, int $tokens): ?int
    {
        $total = 0;
        $limited = false;

        foreach ($this->providers() as $provider => $config) {
            if (blank($config['key'] ?? null) || ($config['models'] ?? []) === []) {
                continue;
            }

            $perAccount = (bool) ($config['per_account'] ?? false);
            $dailyRequests = (int) ($config['daily_requests'] ?? 0);
            $dailyTokens = (int) ($config['daily_tokens'] ?? 0);

            if ($dailyRequests <= 0 && $dailyTokens <= 0) {
                return null;
            }

            $limited = true;
            $models = (array) ($config['models'] ?? []);

            foreach ($perAccount ? array_slice($models, 0, 1) : $models as $model) {
                $usage = $this->usage->today($provider, (string) $model);

                if ($usage?->isResting()) {
                    continue;
                }

                $requests = $perAccount ? $this->usage->providerRequestsToday($provider) : (int) ($usage->requests ?? 0);
                $byRequests = $dailyRequests > 0 ? intdiv(max(0, $dailyRequests - $requests), max(1, $calls)) : PHP_INT_MAX;
                $byTokens = $dailyTokens > 0 ? intdiv(max(0, $dailyTokens - (int) ($usage->tokens ?? 0)), max(1, $tokens)) : PHP_INT_MAX;

                $total += min($byRequests, $byTokens);
            }
        }

        return $limited ? $total : null;
    }

    /** True when at least one provider has a key and a model. */
    /** Whether a model that sees images is available right now (for judging photos). */
    public function canSeeImages(): bool
    {
        return $this->candidates(3000, [], true) !== [];
    }

    public function isConfigured(): bool
    {
        foreach ($this->providers() as $config) {
            if (filled($config['key'] ?? null) && ($config['models'] ?? []) !== []) {
                return true;
            }
        }

        return false;
    }

    /**
     * Pull the JSON object out of an answer (some models wrap it in ``` fences or add a sentence).
     *
     * @return array<string, mixed>|null
     */
    public static function decode(string $content): ?array
    {
        $content = trim($content);
        $start = strpos($content, '{');
        $end = strrpos($content, '}');

        if ($start === false || $end === false || $end < $start) {
            return null;
        }

        $data = json_decode(substr($content, $start, $end - $start + 1), true);

        return is_array($data) ? $data : null;
    }

    /**
     * Provider models that may take a call of about $estimate tokens now, in order.
     *
     * @param  list<string>  $preferNot
     * @return list<array{0: string, 1: string}>
     */
    protected function candidates(int $estimate, array $preferNot, bool $vision = false): array
    {
        $first = [];
        $last = [];

        foreach ($this->providers() as $provider => $config) {
            if (blank($config['key'] ?? null)) {
                continue;
            }

            $perAccount = (bool) ($config['per_account'] ?? false);
            $dailyRequests = (int) ($config['daily_requests'] ?? 0);
            $dailyTokens = (int) ($config['daily_tokens'] ?? 0);

            foreach ($config['models'] ?? [] as $model) {
                if ($vision && ! Str::is((array) ($config['vision'] ?? []), $model)) {
                    continue;
                }

                $usage = $this->usage->today($provider, $model);

                if ($usage?->isResting()) {
                    continue;
                }

                $requests = $perAccount ? $this->usage->providerRequestsToday($provider) : (int) ($usage->requests ?? 0);

                if ($dailyRequests > 0 && $requests >= $dailyRequests) {
                    continue;
                }

                if ($dailyTokens > 0 && (int) ($usage->tokens ?? 0) + $estimate > $dailyTokens) {
                    continue;
                }

                if (in_array("{$provider}:{$model}", $preferNot, true)) {
                    $last[] = [$provider, $model];
                } else {
                    $first[] = [$provider, $model];
                }
            }
        }

        return [...$first, ...$last];
    }

    /**
     * The providers of the chain, in order, with their config.
     *
     * @return array<string, array<string, mixed>>
     */
    protected function providers(): array
    {
        $providers = [];

        foreach ((array) config('newsroom.order', []) as $name) {
            $config = $this->config((string) $name);

            if ($config !== []) {
                $providers[(string) $name] = $config;
            }
        }

        return $providers;
    }

    /** @return array<string, mixed> */
    protected function config(string $provider): array
    {
        return (array) config("newsroom.providers.{$provider}", []);
    }

    protected function restUntil(AiException $e): ?CarbonImmutable
    {
        $minutes = max(1, (int) config('newsroom.cooldown_minutes', 15));

        return match ($e->kind) {
            AiException::BAD_REQUEST => null,
            AiException::AUTH => CarbonImmutable::now()->addDay(),
            AiException::RATE_LIMIT => CarbonImmutable::now()->addSeconds($e->retryAfterSeconds ?? $minutes * 60),
            // A passing overload or empty answer comes with a short rest; anything else gets the full cool-down.
            default => $e->retryAfterSeconds !== null ? CarbonImmutable::now()->addSeconds($e->retryAfterSeconds) : CarbonImmutable::now()->addMinutes($minutes),
        };
    }

    /**
     * @param  array{story_id?: int|null, article_id?: int|null}  $context
     */
    protected function log(string $stage, string $provider, string $model, array $context, float $started, ?string $error, int $promptTokens = 0, int $completionTokens = 0): void
    {
        if (! tenancy()->initialized) {
            return;
        }

        $this->runs->create([
            'stage' => $stage,
            'provider' => $provider,
            'model' => $model,
            'story_id' => $context['story_id'] ?? null,
            'article_id' => $context['article_id'] ?? null,
            'status' => $error === null ? 'ok' : 'failed',
            'prompt_tokens' => $promptTokens,
            'completion_tokens' => $completionTokens,
            'duration_ms' => (int) round((microtime(true) - $started) * 1000),
            'error' => $error !== null ? mb_substr($error, 0, 1000) : null,
        ]);
    }
}
