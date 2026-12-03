<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class BlogPost extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'body',
        'published_at',
    ];

    protected $casts = [
        'published_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (BlogPost $post) {
            if (empty($post->slug) && !empty($post->title)) {
                $post->slug = Str::slug($post->title);
            }
        });
    }

    public function scopePublished($query)
    {
        return $query->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->published_at->lte(now());
    }

    /**
     * Body paragraphs, split on blank lines, for rendering.
     *
     * @return string[]
     */
    public function paragraphs(): array
    {
        $body = (string) ($this->body ?? '');

        return array_values(array_filter(
            array_map('trim', preg_split("/\r\n\r\n|\n\n|\r\r/", $body) ?: []),
            fn ($p) => $p !== ''
        ));
    }
}
