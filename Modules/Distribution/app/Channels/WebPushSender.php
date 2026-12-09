<?php

declare(strict_types=1);

namespace Modules\Distribution\Channels;

use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Modules\Distribution\Contracts\PushSender;
use RuntimeException;

/**
 * Web push with VAPID, self-hosted (minishlink/web-push): the message is encrypted for each
 * browser and handed to its push service (Google, Mozilla, Apple). Keys come from
 * Integrations › Channels › Web push (config('distribution.push')).
 */
class WebPushSender implements PushSender
{
    public function send(array $subscriptions, string $payload): array
    {
        $result = ['sent' => [], 'expired' => [], 'failed' => 0, 'error' => null];

        if ($subscriptions === []) {
            return $result;
        }

        $webPush = new WebPush(
            ['VAPID' => [
                'subject' => self::subject(),
                'publicKey' => (string) config('distribution.push.public_key'),
                'privateKey' => (string) config('distribution.push.private_key'),
            ]],
            ['TTL' => (int) config('distribution.push.ttl', 3600), 'urgency' => 'high'],
            logger: Log::channel(),
        );
        $webPush->setReuseVAPIDHeaders(true);

        $ids = [];

        foreach ($subscriptions as $subscription) {
            $ids[$subscription->endpoint] = $subscription->id;
            $webPush->queueNotification(Subscription::create([
                'endpoint' => $subscription->endpoint,
                'publicKey' => $subscription->public_key,
                'authToken' => $subscription->auth_token,
                'contentEncoding' => $subscription->content_encoding,
            ]), $payload);
        }

        foreach ($webPush->flush() as $report) {
            $id = $ids[$report->getEndpoint()] ?? null;

            if ($id === null) {
                continue;
            }

            if ($report->isSuccess()) {
                $result['sent'][] = $id;
            } elseif ($report->isSubscriptionExpired()) {
                $result['expired'][] = $id;
            } else {
                $result['failed']++;
                $result['error'] = $report->getReason();
            }
        }

        return $result;
    }

    /** The VAPID contact: the saved one, else the platform's address. Must be a mailto: or https URL. */
    public static function subject(): string
    {
        $subject = trim((string) config('distribution.push.subject'));

        if ($subject === '') {
            $subject = (string) config('app.url');
        }

        if ($subject === '') {
            throw new RuntimeException('No VAPID subject.');
        }

        return $subject;
    }
}
