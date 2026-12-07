<?php

declare(strict_types=1);

namespace Modules\Newsletter\Services;

use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Core\Events\GoalReached;
use Modules\Core\Support\CsvExport;
use Modules\Newsletter\Enums\SubscriberStatus;
use Modules\Newsletter\Models\Subscriber;
use Modules\Newsletter\Repositories\Contracts\SubscriberRepositoryInterface;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Newsletter sign-ups of the current site: subscribe, unsubscribe, the admin list and
 * CSV export. Single opt-in: the platform sends no email itself; the list is exported
 * to the mailing tool the site uses.
 */
class NewsletterService
{
    public const EXPORT_HEADERS = ['Email', 'Status', 'Signed up on', 'Subscribed at', 'Unsubscribed at', 'Unsubscribe link'];

    public function __construct(protected SubscriberRepositoryInterface $subscribers)
    {
    }

    /**
     * Signs an email up. Signing up again with an address that unsubscribed earlier
     * subscribes it again; an address that is already subscribed is left as it is.
     *
     * @throws ValidationException when the email is not valid
     */
    public function subscribe(string $email, ?string $source = null): Subscriber
    {
        $email = Str::lower(trim($email));

        Validator::make(['email' => $email], ['email' => ['required', 'email:rfc', 'max:254']])->validate();

        $subscriber = $this->subscribers->findByEmail($email);

        if ($subscriber === null) {
            GoalReached::dispatch(GoalReached::NEWSLETTER_SIGNUP);

            /** @var Subscriber */
            return $this->subscribers->create([
                'email' => $email,
                'status' => SubscriberStatus::Subscribed,
                'token' => Str::random(48),
                'source' => $source !== null ? Str::limit($source, 250, '') : null,
                'subscribed_at' => now(),
            ]);
        }

        if (! $subscriber->isSubscribed()) {
            GoalReached::dispatch(GoalReached::NEWSLETTER_SIGNUP);

            /** @var Subscriber */
            return $this->subscribers->update($subscriber, [
                'status' => SubscriberStatus::Subscribed,
                'subscribed_at' => now(),
                'unsubscribed_at' => null,
            ]);
        }

        return $subscriber;
    }

    /** The subscriber an unsubscribe link belongs to, or null for an unknown token. */
    public function findByToken(string $token): ?Subscriber
    {
        return strlen($token) === 48 ? $this->subscribers->findByToken($token) : null;
    }

    public function unsubscribe(Subscriber $subscriber): Subscriber
    {
        if (! $subscriber->isSubscribed()) {
            return $subscriber;
        }

        /** @var Subscriber */
        return $this->subscribers->update($subscriber, [
            'status' => SubscriberStatus::Unsubscribed,
            'unsubscribed_at' => now(),
        ]);
    }

    public function delete(Subscriber $subscriber): void
    {
        $this->subscribers->delete($subscriber);
    }

    /** Link that unsubscribes this reader (to put in the emails sent from the mailing tool). */
    public function unsubscribeUrl(Subscriber $subscriber): string
    {
        $path = '/newsletter/unsubscribe/'.$subscriber->token;

        return tenant()?->url($path) ?? url($path);
    }

    /** @return array{subscribed: int, unsubscribed: int} */
    public function counts(): array
    {
        return [
            'subscribed' => $this->subscribers->countByStatus(SubscriberStatus::Subscribed),
            'unsubscribed' => $this->subscribers->countByStatus(SubscriberStatus::Unsubscribed),
        ];
    }

    /** CSV of the site's subscribers (only the active ones unless $all). */
    public function csv(bool $all = false): StreamedResponse
    {
        $rows = (function () use ($all): \Generator {
            foreach ($this->subscribers->allForExport($all ? null : SubscriberStatus::Subscribed) as $subscriber) {
                /** @var Subscriber $subscriber */
                yield [
                    $subscriber->email,
                    $subscriber->status,
                    $subscriber->source,
                    $subscriber->subscribed_at,
                    $subscriber->unsubscribed_at,
                    $this->unsubscribeUrl($subscriber),
                ];
            }
        })();

        $site = tenant()?->getTenantKey() ?? 'site';

        return CsvExport::stream("newsletter-{$site}-".now()->format('Y-m-d').'.csv', $rows, self::EXPORT_HEADERS);
    }
}
