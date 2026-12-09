<?php

declare(strict_types=1);

namespace Modules\Comments\Filament\Resources\Comments\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

/** Edit form of a comment (opened as a modal from the list). */
class CommentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('author_name')->label(__('comments.comment_form.name'))->required()->maxLength(80),
            TextInput::make('author_email')->label(__('comments.comment_form.email'))->email()->maxLength(254),
            Textarea::make('body')
                ->label(__('comments.comment_form.comment'))
                ->required()
                ->rows(6)
                ->maxLength((int) config('comments.max_length', 5000))
                ->columnSpanFull(),
        ]);
    }
}
