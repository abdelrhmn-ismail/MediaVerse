<?php

declare(strict_types=1);

use App\Models\Tenant;
use App\Models\User;
use Livewire\Livewire;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Articles\Services\ArticleService;
use Modules\Comments\Enums\CommentStatus;
use Modules\Comments\Filament\Resources\Comments\CommentResource;
use Modules\Comments\Filament\Resources\Comments\Pages\ListComments;
use Modules\Comments\Models\Comment;
use Modules\Comments\Services\CommentService;
use Modules\Core\Enums\SiteNiche;
use Modules\Sites\Filament\Pages\SiteSettings;
use Modules\Sites\Services\SiteSettingsService;

/** Phase 11 step 8: reader comments under articles, moderation, per-site and per-article switches. */
beforeEach(function () {
    $this->withoutVite();
    $this->finance = $this->createSite('finance', ['niche' => SiteNiche::Business, 'theme' => 'finance']);
    [$this->article, $this->path] = publishArticle($this->finance, 'Bitcoin tops 100K');
    $this->url = 'http://finance.mediaverse.localhost'.$this->path;
});

/**
 * A live article on the site, and its URL path.
 *
 * @return array{0: Article, 1: string}
 */
function publishArticle(Tenant $site, string $title, array $attributes = []): array
{
    return $site->run(function () use ($title, $attributes) {
        $article = app(ArticleService::class)->create($attributes + [
            'title' => $title,
            'body' => '<p>Story text.</p>',
            'category_id' => Category::query()->orderBy('id')->value('id'),
            'status' => ArticleStatus::Published,
        ]);

        return [$article, Article::with('category')->find($article->id)->url()];
    });
}

function commentInput(array $overrides = []): array
{
    return $overrides + ['author_name' => 'Mona', 'author_email' => 'Mona@Example.com', 'body' => 'Great analysis, thanks!'];
}

it('holds a new comment for moderation and shows it once approved', function () {
    $this->get($this->url)->assertOk()
        ->assertSee('id="comments"', false)
        ->assertSee('name="author_name"', false)
        ->assertSee('name="website"', false)
        ->assertSee('No comments yet');
    tenancy()->end();

    $this->from($this->url)
        ->post('http://finance.mediaverse.localhost/comments', commentInput(['article_id' => $this->article->id]))
        ->assertRedirect($this->url.'#comments');
    $this->get($this->url)->assertSee(CommentService::NOTICE_PENDING)->assertDontSee('Great analysis, thanks!');
    tenancy()->end();

    $comment = $this->finance->run(fn () => Comment::sole());
    expect($comment->status)->toBe(CommentStatus::Pending)
        ->and($comment->author_email)->toBe('mona@example.com')
        ->and($comment->approved_at)->toBeNull()
        // The IP is never stored, only a keyed hash.
        ->and($comment->ip_hash)->toBe(hash_hmac('sha256', '127.0.0.1', (string) config('app.key')))
        ->and($comment->getAttributes())->not->toContain('127.0.0.1');

    $this->finance->run(fn () => app(CommentService::class)->approve($comment));
    $this->get($this->url)->assertSee('Great analysis, thanks!')->assertSee('id="comment-'.$comment->id.'"', false)->assertSee('(1)');
    tenancy()->end();

    // A reply to the comment, and a reply to that reply: both go under the top-level comment.
    $this->post('http://finance.mediaverse.localhost/comments', commentInput(['article_id' => $this->article->id, 'parent_id' => $comment->id, 'author_name' => 'Omar', 'body' => 'Agreed with Mona.']))->assertRedirect();
    tenancy()->end();
    $reply = $this->finance->run(fn () => app(CommentService::class)->approve(Comment::where('author_name', 'Omar')->sole()));
    $this->post('http://finance.mediaverse.localhost/comments', commentInput(['article_id' => $this->article->id, 'parent_id' => $reply->id, 'body' => 'Thanks Omar.']))->assertRedirect();
    tenancy()->end();

    $this->finance->run(function () use ($comment) {
        expect(Comment::where('body', 'Agreed with Mona.')->value('parent_id'))->toBe($comment->id)
            ->and(Comment::where('body', 'Thanks Omar.')->value('parent_id'))->toBe($comment->id);
    });

    $this->get($this->url)->assertSee('Agreed with Mona.')->assertDontSee('Thanks Omar.')->assertSee('(2)');
});

it('drops honeypot posts, rejects invalid ones and limits comments per visitor', function () {
    // Honeypot filled: looks like success, nothing stored.
    $this->post('http://finance.mediaverse.localhost/comments', commentInput(['article_id' => $this->article->id, 'website' => 'http://spam.example']))
        ->assertRedirect($this->url.'#comments')
        ->assertSessionHas('comment_notice', CommentService::NOTICE_PENDING);
    tenancy()->end();

    // Missing email (required by default) and too short: back to the form with the errors.
    $this->post('http://finance.mediaverse.localhost/comments', commentInput(['article_id' => $this->article->id, 'author_email' => '', 'body' => 'x']))
        ->assertRedirect($this->url.'#comment-form')
        ->assertSessionHasErrors(['author_email', 'body'], null, 'comment');
    tenancy()->end();

    // Unknown or unpublished article.
    $this->post('http://finance.mediaverse.localhost/comments', commentInput(['article_id' => 999]))->assertNotFound();
    tenancy()->end();

    // Five posts a minute per visitor (counting the ones above).
    $this->post('http://finance.mediaverse.localhost/comments', commentInput(['article_id' => $this->article->id, 'body' => 'Second try']))->assertRedirect();
    tenancy()->end();
    $this->post('http://finance.mediaverse.localhost/comments', commentInput(['article_id' => $this->article->id, 'body' => 'Third try']))->assertRedirect();
    tenancy()->end();
    $this->post('http://finance.mediaverse.localhost/comments', commentInput(['article_id' => $this->article->id, 'body' => 'Fourth try']))->assertStatus(429);
    tenancy()->end();

    $this->finance->run(fn () => expect(Comment::orderBy('id')->pluck('body')->all())->toBe(['Second try', 'Third try']));
});

it('publishes at once with auto-approve and closes comments per site and per article', function () {
    $this->finance->run(fn () => app(SiteSettingsService::class)->save(['comments' => ['enabled' => true, 'auto_approve' => true, 'require_email' => false]]));

    $this->post('http://finance.mediaverse.localhost/comments', commentInput(['article_id' => $this->article->id, 'author_email' => '']))->assertRedirect();
    $this->get($this->url)->assertSee(CommentService::NOTICE_PUBLISHED)->assertSee('Great analysis, thanks!')->assertSee('(optional)');
    tenancy()->end();

    // The article's "Comments" switch off: existing comments stay, the form goes.
    [$closed, $closedPath] = publishArticle($this->finance, 'No comments here', ['allow_comments' => false]);
    $this->get('http://finance.mediaverse.localhost'.$closedPath)->assertOk()->assertDontSee('id="comments"', false);
    tenancy()->end();
    $this->finance->run(fn () => app(ArticleService::class)->update(Article::find($this->article->id), ['allow_comments' => false]));
    $this->get($this->url)->assertSee('Great analysis, thanks!')->assertSee('Comments are closed.')->assertDontSee('name="author_name"', false);
    tenancy()->end();
    $this->post('http://finance.mediaverse.localhost/comments', commentInput(['article_id' => $closed->id]))->assertSessionHasErrors('body', null, 'comment');
    tenancy()->end();

    // Comments off for the whole site: nothing shown, nothing accepted.
    $this->finance->run(function () {
        app(ArticleService::class)->update(Article::find($this->article->id), ['allow_comments' => true]);
        app(SiteSettingsService::class)->save(['comments' => ['enabled' => false, 'auto_approve' => true, 'require_email' => false]]);
    });
    $this->get($this->url)->assertOk()->assertDontSee('id="comments"', false)->assertDontSee('Great analysis, thanks!');
    tenancy()->end();
    $this->post('http://finance.mediaverse.localhost/comments', commentInput(['article_id' => $this->article->id, 'body' => 'Should not land']))->assertSessionHasErrors('body', null, 'comment');
    tenancy()->end();

    $this->finance->run(fn () => expect(Comment::count())->toBe(1));
});

it('shows approved comments and the form in every theme', function () {
    foreach (['gaming' => SiteNiche::Gaming, 'news' => SiteNiche::GeneralNews] as $theme => $niche) {
        $site = $this->createSite($theme, ['niche' => $niche, 'theme' => $theme]);
        [$article, $path] = publishArticle($site, 'Big story on '.$theme);
        $site->run(fn () => app(CommentService::class)->approve(app(CommentService::class)->submit($article, commentInput(['body' => "Hello from {$theme}"]))));

        $this->get("http://{$theme}.mediaverse.localhost{$path}")->assertOk()
            ->assertSee("Hello from {$theme}")
            ->assertSee('Leave a comment')
            ->assertSee('action="http://'.$theme.'.mediaverse.localhost/comments"', false);
        tenancy()->end();
    }

    $this->finance->run(fn () => app(CommentService::class)->approve(app(CommentService::class)->submit($this->article, commentInput(['body' => 'Hello from finance']))));
    $this->get($this->url)->assertOk()->assertSee('Hello from finance')->assertSee('Leave a comment');
});

it('moderates comments in the site dashboard', function () {
    $this->finance->run(function () {
        $service = app(CommentService::class);
        $service->submit($this->article, commentInput(['body' => 'Waiting comment']));
        $service->approve($service->submit($this->article, commentInput(['body' => 'Approved comment'])));
    });

    $this->actingAs(User::factory()->superAdmin()->create());

    $this->get('http://admin.mediaverse.localhost/admin/comments')->assertNotFound(); // a site screen
    $this->get('http://admin.mediaverse.localhost/admin/site/finance/comments')->assertOk()
        ->assertSee('Waiting comment')
        ->assertDontSee('Approved comment'); // the list opens on "Pending"
    tenancy()->end();

    $this->openSiteDashboard($this->finance);

    expect(CommentResource::getNavigationBadge())->toBe('1');

    $waiting = Comment::where('body', 'Waiting comment')->sole();
    $approved = Comment::where('body', 'Approved comment')->sole();

    Livewire::test(ListComments::class)
        ->assertCanSeeTableRecords([$waiting])
        ->assertCanNotSeeTableRecords([$approved])
        ->callTableAction('approve', $waiting)
        ->assertHasNoTableActionErrors();

    expect($waiting->fresh()->status)->toBe(CommentStatus::Approved)
        ->and($waiting->fresh()->approved_at)->not->toBeNull()
        ->and(CommentResource::getNavigationBadge())->toBeNull();

    Livewire::test(ListComments::class, ['activeTab' => 'approved'])
        ->assertCanSeeTableRecords([$waiting, $approved])
        ->callTableAction('reply', $approved, ['body' => 'Thanks for reading.'])
        ->assertHasNoTableActionErrors()
        ->callTableAction('edit', $waiting, ['author_name' => 'Mona A.', 'author_email' => '', 'body' => 'Edited comment'])
        ->assertHasNoTableActionErrors()
        ->callTableBulkAction('spam', [$waiting, $approved]);

    $reply = Comment::where('body', 'Thanks for reading.')->sole();
    expect($reply->parent_id)->toBe($approved->id)
        ->and($reply->status)->toBe(CommentStatus::Approved)
        ->and($waiting->fresh()->body)->toBe('Edited comment')
        ->and($waiting->fresh()->author_email)->toBeNull()
        ->and($waiting->fresh()->status)->toBe(CommentStatus::Spam)
        ->and($approved->fresh()->status)->toBe(CommentStatus::Spam);

    Livewire::test(ListComments::class, ['activeTab' => 'spam'])
        ->callTableAction('delete', $approved);

    expect(Comment::pluck('body')->all())->toBe(['Edited comment']); // the reply went with its comment

    // Site settings: the "Comments" tab of General settings.
    Livewire::test(SiteSettings::class)
        ->assertSet('data.comments.enabled', true)
        ->set('data.comments.auto_approve', true)
        ->set('data.comments.require_email', false)
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(CommentService::class)->settings())->toBe(['enabled' => true, 'auto_approve' => true, 'require_email' => false]);
});
