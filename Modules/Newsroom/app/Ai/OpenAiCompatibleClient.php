<?php

declare(strict_types=1);

namespace Modules\Newsroom\Ai;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * A provider with the OpenAI "chat completions" API: Groq, OpenRouter, Google Gemini
 * (its OpenAI-compatible endpoint), OpenAI and Anthropic Claude (its OpenAI-compatible endpoint). Only the URL, key and models differ.
 */
class OpenAiCompatibleClient implements AiClient
{
    /** Seconds a model rests after an overloaded or empty answer. */
    public const SHORT_REST = 120;

    public function __construct(
        protected string $url,
        protected string $key,
        protected int $timeout = 180,
        protected string $maxTokensField = 'max_tokens',
    ) {
    }

    public function chat(string $model, array $messages, int $maxTokens, bool $json): AiReply
    {
        $body = [
            'model' => $model,
            'messages' => $messages,
            $this->maxTokensField => $maxTokens,
        ];

        if ($json) {
            $body['response_format'] = ['type' => 'json_object'];
        }

        $response = $this->send($body);

        // Some free models do not support JSON mode: ask again without it (the prompt asks for JSON anyway).
        if ($json && in_array($response->status(), [400, 422], true)) {
            unset($body['response_format']);
            $response = $this->send($body);
        }

        $this->failIfError($response);

        $data = $response->json();
        $choice = $data['choices'][0] ?? null;
        $content = $choice['message']['content'] ?? null;

        if (! is_string($content) || trim($content) === '') {
            // Thinking models can spend every allowed token before they answer: not the model's fault, no rest.
            if (($choice['finish_reason'] ?? null) === 'length') {
                throw new AiException('The model used all its tokens thinking and gave no answer.', AiException::BAD_REQUEST);
            }

            // Otherwise usually a passing hiccup: a short rest, not the full cool-down.
            throw new AiException('Empty answer from the model.', AiException::UNAVAILABLE, self::SHORT_REST);
        }

        return new AiReply(
            content: $content,
            promptTokens: (int) ($data['usage']['prompt_tokens'] ?? 0),
            completionTokens: (int) ($data['usage']['completion_tokens'] ?? 0),
            finishReason: isset($choice['finish_reason']) ? (string) $choice['finish_reason'] : null,
            limits: self::limits($response),
        );
    }

    /**
     * The rate-limit headers of an answer, when the provider sends them: "x-ratelimit-*" (Groq,
     * OpenAI, OpenRouter) or "anthropic-ratelimit-*" (Claude). Google Gemini sends none.
     *
     * @return array<string, int|string>
     */
    public static function limits(Response $response): array
    {
        $limits = [];

        foreach (['requests', 'tokens'] as $kind) {
            foreach (['limit', 'remaining', 'reset'] as $field) {
                $value = $response->header("x-ratelimit-{$field}-{$kind}") ?: $response->header("anthropic-ratelimit-{$kind}-{$field}");

                if ($value !== '') {
                    $limits["{$kind}_{$field}"] = $field === 'reset' ? $value : (int) $value;
                }
            }
        }

        return $limits;
    }

    /**
     * @param  array<string, mixed>  $body
     */
    protected function send(array $body): Response
    {
        try {
            return Http::baseUrl(rtrim($this->url, '/'))
                ->withToken($this->key)
                ->acceptJson()
                ->timeout($this->timeout)
                ->post('/chat/completions', $body);
        } catch (ConnectionException $e) {
            throw new AiException('Cannot be reached: '.$e->getMessage(), AiException::UNAVAILABLE);
        }
    }

    protected function failIfError(Response $response): void
    {
        if ($response->successful()) {
            return;
        }

        $status = $response->status();
        $message = "HTTP {$status}: ".mb_substr((string) ($response->json('error.message') ?? $response->body()), 0, 300);

        throw match (true) {
            $status === 429 => new AiException($message, AiException::RATE_LIMIT, $this->retryAfter($response, $message)),
            in_array($status, [401, 402, 403], true) => new AiException($message, AiException::AUTH),
            in_array($status, [400, 413, 422], true) => new AiException($message, AiException::BAD_REQUEST),
            // "Overloaded" / "high demand" answers pass in a minute or two.
            in_array($status, [502, 503, 529], true) => new AiException($message, AiException::UNAVAILABLE, self::SHORT_REST),
            default => new AiException($message, AiException::UNAVAILABLE),   // 404 unknown model, 500, timeouts
        };
    }

    /** Seconds to wait: the Retry-After header, or "try again in 31.26s" / "in 1m5s" in the message. */
    protected function retryAfter(Response $response, string $message = ''): ?int
    {
        $value = $response->header('retry-after');

        if (is_numeric($value)) {
            return max(1, (int) ceil((float) $value));
        }

        if (preg_match('/try again in (?:(\d+)m)?([\d.]+)s/i', $message, $m) === 1) {
            return max(1, (int) ceil((int) $m[1] * 60 + (float) $m[2]));
        }

        return null;
    }
}
