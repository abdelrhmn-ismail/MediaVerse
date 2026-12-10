<?php

declare(strict_types=1);

namespace Modules\Newsroom\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Nwidart\Modules\Support\ModuleServiceProvider;

class NewsroomServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Newsroom';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'newsroom';

    /**
     * Command classes to register.
     *
     * @var string[]
     */
    protected array $commands = [
        \Modules\Newsroom\Console\DiscoverCommand::class,
        \Modules\Newsroom\Console\PlanCommand::class,
        \Modules\Newsroom\Console\WriteCommand::class,
        \Modules\Newsroom\Console\FollowUpCommand::class,
        \Modules\Newsroom\Console\FastLaneCommand::class,
        \Modules\Newsroom\Console\TelegramCommand::class,
        \Modules\Newsroom\Console\DailyReportCommand::class,
        \Modules\Newsroom\Console\DataArticlesCommand::class,
        \Modules\Newsroom\Console\EventsCommand::class,
        \Modules\Newsroom\Console\LearnStyleCommand::class,
        \Modules\Newsroom\Console\EvalCommand::class,
        \Modules\Newsroom\Console\RefreshCommand::class,
        \Modules\Newsroom\Console\OpportunitiesCommand::class,
        \Modules\Newsroom\Console\HeadlineTestsCommand::class,
        \Modules\Newsroom\Console\RulesCommand::class,
        \Modules\Newsroom\Console\BriefCommand::class,
        \Modules\Newsroom\Console\AlertsCommand::class,
        \Modules\Newsroom\Console\SeoFixCommand::class,
    ];

    /**
     * Repository bindings: interface => implementation.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        \Modules\Newsroom\Repositories\Contracts\AiUsageRepositoryInterface::class => \Modules\Newsroom\Repositories\Eloquent\AiUsageRepository::class,
        \Modules\Newsroom\Repositories\Contracts\RunRepositoryInterface::class => \Modules\Newsroom\Repositories\Eloquent\RunRepository::class,
        \Modules\Newsroom\Repositories\Contracts\StoryRepositoryInterface::class => \Modules\Newsroom\Repositories\Eloquent\StoryRepository::class,
        \Modules\Newsroom\Repositories\Contracts\SourceRepositoryInterface::class => \Modules\Newsroom\Repositories\Eloquent\SourceRepository::class,
        \Modules\Newsroom\Repositories\Contracts\EventRepositoryInterface::class => \Modules\Newsroom\Repositories\Eloquent\EventRepository::class,
        \Modules\Newsroom\Repositories\Contracts\EvalRepositoryInterface::class => \Modules\Newsroom\Repositories\Eloquent\EvalRepository::class,
        \Modules\Newsroom\Repositories\Contracts\RefreshRepositoryInterface::class => \Modules\Newsroom\Repositories\Eloquent\RefreshRepository::class,
        \Modules\Newsroom\Repositories\Contracts\HeadlineTestRepositoryInterface::class => \Modules\Newsroom\Repositories\Eloquent\HeadlineTestRepository::class,
        \Modules\Newsroom\Repositories\Contracts\RuleRepositoryInterface::class => \Modules\Newsroom\Repositories\Eloquent\RuleRepository::class,
        \Modules\Newsroom\Repositories\Contracts\BriefRepositoryInterface::class => \Modules\Newsroom\Repositories\Eloquent\BriefRepository::class,
        \Modules\Newsroom\Repositories\Contracts\AlertRepositoryInterface::class => \Modules\Newsroom\Repositories\Eloquent\AlertRepository::class,
        \Modules\Newsroom\Repositories\Contracts\SeoFixRepositoryInterface::class => \Modules\Newsroom\Repositories\Eloquent\SeoFixRepository::class,
    ];

    protected function configureSchedules(Schedule $schedule): void
    {
        // Sites with the newsroom off are passed over inside the command.
        // Every 15 minutes, so the radar sees a story rise early (feeds and trends are light to read).
        $schedule->command('newsroom:discover')->everyFifteenMinutes()->withoutOverlapping(20)->runInBackground();
        // Fills the next round of today's plan; the first round runs before the publishing hours.
        $schedule->command('newsroom:plan')->hourlyAt(45)->withoutOverlapping(30)->runInBackground();
        // Writes the planned stories about an hour before their publish time.
        $schedule->command('newsroom:write')->everyFiveMinutes()->withoutOverlapping(60)->runInBackground();
        // Proposes updates to articles of the last two days whose story has new reporting.
        $schedule->command('newsroom:follow-up')->hourlyAt(15)->withoutOverlapping(30)->runInBackground();
        // Rising stories are written at once and "Developing" articles keep growing; never waits behind the plan.
        $schedule->command('newsroom:fast-lane')->everyFiveMinutes()->withoutOverlapping(30)->runInBackground();
        // Approve / Reject pressed on Telegram (does nothing until the bot is set up).
        $schedule->command('newsroom:telegram')->everyMinute()->withoutOverlapping(5)->runInBackground();
        $schedule->command('newsroom:daily-report')->dailyAt('21:00')->withoutOverlapping(30);
        // Market close (weekdays after 21:20 UTC) and crypto daily, built from the site's prices.
        $schedule->command('newsroom:data-articles')->cron('*/20 * * * *')->withoutOverlapping(30)->runInBackground();
        // The event calendar: read the free calendars once a day, plan previews and news pieces every 15 minutes.
        $schedule->command('newsroom:events --import')->dailyAt('05:20')->withoutOverlapping(30)->runInBackground();
        $schedule->command('newsroom:events')->everyFifteenMinutes()->withoutOverlapping(20)->runInBackground();
        // Refreshes of old articles that lost traffic or went out of date (yesterday's Search Console data is enough).
        $schedule->command('newsroom:refresh')->dailyAt('05:50')->withoutOverlapping(120)->runInBackground();
        // New articles and sections from the site's Google searches (after the Search Console sync at 06:10).
        $schedule->command('newsroom:opportunities')->dailyAt('06:40')->withoutOverlapping(120)->runInBackground();
        // Headline tests: the other headline goes up once a day, at night (fewest readers mid-switch).
        $schedule->command('newsroom:headline-tests')->dailyAt('03:05')->withoutOverlapping(30)->runInBackground();
        // The site's rules ("when this happens, do that"); sites without active rules are passed over quickly.
        $schedule->command('newsroom:rules')->everyFifteenMinutes()->withoutOverlapping(30)->runInBackground();
        // The morning brief about yesterday (after the refreshes and search opportunities of the morning).
        $schedule->command('newsroom:brief')->dailyAt('07:10')->withoutOverlapping(60)->runInBackground();
        // Smart alerts about unusual numbers (after the hourly analytics roll-up at :00).
        $schedule->command('newsroom:alerts')->hourlyAt(7)->withoutOverlapping(30)->runInBackground();
        // The automatic SEO fixer (weakest articles first), early, before the day's traffic.
        $schedule->command('newsroom:seo-fix')->dailyAt('04:30')->withoutOverlapping(120)->runInBackground();
        // What editors keep changing in AI drafts becomes suggested style rules (Settings › Newsroom).
        $schedule->command('newsroom:learn-style')->weeklyOn(1, '05:40')->withoutOverlapping(30)->runInBackground();
    }
}
