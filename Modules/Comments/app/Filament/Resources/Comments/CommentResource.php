<?php

declare(strict_types=1);

namespace Modules\Comments\Filament\Resources\Comments;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Modules\Comments\Filament\Resources\Comments\Pages\ListComments;
use Modules\Comments\Filament\Resources\Comments\Schemas\CommentForm;
use Modules\Comments\Filament\Resources\Comments\Tables\CommentsTable;
use Modules\Comments\Models\Comment;
use Modules\Comments\Services\CommentService;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use UnitEnum;
use Modules\Core\Filament\Concerns\TranslatedResource;

/**
 * Reader comments of the site: the moderation queue (Pending / Approved / Spam).
 * Readers write them under articles; the admin approves, marks spam, replies, edits, deletes.
 */
class CommentResource extends Resource
{
    use RequiresSelectedSite;
    use TranslatedResource;

    protected static string $lang = 'comments.comment';

    protected static ?string $model = Comment::class;

    protected static ?string $recordTitleAttribute = 'author_name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Community';

    protected static ?int $navigationSort = 5;

    public static function getNavigationBadge(): ?string
    {
        $pending = app(CommentService::class)->pendingCount();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return __('comments.comment.waiting_moderation');
    }

    public static function form(Schema $schema): Schema
    {
        return CommentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CommentsTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false; // readers write comments on the site; the admin replies from the list
    }

    public static function getPages(): array
    {
        return [
            'index' => ListComments::route('/'),
        ];
    }
}
