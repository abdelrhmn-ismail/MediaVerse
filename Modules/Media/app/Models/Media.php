<?php

declare(strict_types=1);

namespace Modules\Media\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Number;
use Modules\Core\Support\SiteMedia;
use Modules\Media\Enums\MediaType;

/**
 * A file in the current site's media library (site database). The file itself is on the
 * media disk at $path and is saved, read and deleted only through SiteMedia.
 *
 * @property int $id
 * @property string $path
 * @property string $disk
 * @property string $mime
 * @property int $size
 * @property int|null $width
 * @property int|null $height
 * @property string|null $title
 * @property string|null $alt
 * @property string|null $caption
 * @property string|null $credit
 * @property string|null $folder
 * @property int|null $uploaded_by
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
class Media extends Model
{
    protected $table = 'media';

    protected $fillable = ['path', 'disk', 'mime', 'size', 'width', 'height', 'title', 'alt', 'caption', 'credit', 'folder', 'uploaded_by'];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'uploaded_by' => 'integer',
        ];
    }

    public function type(): MediaType
    {
        return MediaType::fromMime($this->mime);
    }

    public function isImage(): bool
    {
        return $this->type() === MediaType::Image;
    }

    public function url(): ?string
    {
        return SiteMedia::url($this->path);
    }

    public function fileName(): string
    {
        return basename($this->path);
    }

    /** "1200 × 630", or null when the size is not known. */
    public function dimensions(): ?string
    {
        return $this->width && $this->height ? "{$this->width} × {$this->height}" : null;
    }

    /** "WEBP · 1200 × 630 · 84 KB" */
    public function summary(): string
    {
        $format = strtoupper(pathinfo($this->path, PATHINFO_EXTENSION) ?: $this->type()->value);

        return implode(' · ', array_filter([$format, $this->dimensions(), Number::fileSize($this->size, precision: 0)]));
    }
}
