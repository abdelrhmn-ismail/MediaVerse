<?php

declare(strict_types=1);

namespace Modules\Newsletter\Http\Controllers\Front;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Modules\Analytics\Services\TrackingContext;
use Modules\Newsletter\Services\NewsletterService;
use Modules\Seo\Services\PageMetaService;

/**
 * The sign-up form (in every theme's footer and on /newsletter) and the unsubscribe link.
 * The page shows one of: the form, "subscribed", "unsubscribed", the unsubscribe
 * confirmation, or "link not valid" ($state).
 */
class NewsletterController
{
    public function show(Request $request, PageMetaService $meta, TrackingContext $tracking): View
    {
        $tracking->set('newsletter', null, 'Newsletter');

        return view('theme::pages.newsletter', [
            'state' => (string) $request->session()->get('newsletter', 'form'),
            'token' => null,
            'meta' => $meta->page('Newsletter', 'Get the top stories in your inbox.', '/newsletter'),
        ]);
    }

    public function subscribe(Request $request, NewsletterService $newsletter): RedirectResponse
    {
        // Honeypot: bots fill every field. Pretend it worked and keep nothing.
        if (filled($request->input('website'))) {
            return redirect()->route('newsletter.show')->with('newsletter', 'subscribed');
        }

        try {
            $newsletter->subscribe((string) $request->input('email', ''), $this->sourcePath($request));
        } catch (ValidationException $e) {
            return redirect()->route('newsletter.show')->withErrors($e->errors())->withInput($request->only('email'));
        }

        return redirect()->route('newsletter.show')->with('newsletter', 'subscribed');
    }

    public function confirmUnsubscribe(string $token, NewsletterService $newsletter, PageMetaService $meta): View
    {
        $subscriber = $newsletter->findByToken($token);

        return view('theme::pages.newsletter', [
            'state' => $subscriber === null ? 'invalid' : ($subscriber->isSubscribed() ? 'confirm' : 'unsubscribed'),
            'token' => $subscriber?->isSubscribed() ? $token : null,
            'meta' => $meta->page('Unsubscribe', null, '/newsletter', indexable: false),
        ]);
    }

    public function unsubscribe(string $token, NewsletterService $newsletter): RedirectResponse
    {
        $subscriber = $newsletter->findByToken($token) ?? abort(404);
        $newsletter->unsubscribe($subscriber);

        return redirect()->route('newsletter.show')->with('newsletter', 'unsubscribed');
    }

    /** The page the visitor signed up on (only when the form was sent from this site). */
    protected function sourcePath(Request $request): ?string
    {
        $referer = (string) $request->headers->get('referer', '');

        if ($referer === '' || parse_url($referer, PHP_URL_HOST) !== $request->getHost()) {
            return null;
        }

        return (string) (parse_url($referer, PHP_URL_PATH) ?: '/');
    }
}
