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
            throw new AiException('Empty answer from the model.', AiException::UNAVAILABLE);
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
            $status === 429 => new AiException($message, AiException::RATE_LIMIT, $this->retryAfter($response)),
            in_array($status, [401, 402, 403], true) => new AiException($message, AiException::AUTH),
            in_array($status, [400, 413, 422], true) => new AiException($message, AiException::BAD_REQUEST),
            default => new AiException($message, AiException::UNAVAILABLE),   // 404 unknown model, 5xx
        };
    }

    protected function retryAfter(Response $response): ?int
    {
        $value = $response->header('retry-after');

        return is_numeric($value) ? max(1, (int) ceil((float) $value)) : null;
    }
}
