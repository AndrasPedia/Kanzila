<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\ArticleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property int|null $article_category_id
 * @property ArticleCategory $category
 * @property string $excerpt
 * @property string $body
 * @property string|null $image_path
 * @property bool $is_featured
 * @property bool $is_published
 * @property CarbonInterface|null $published_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[Fillable([
    'title', 'slug', 'article_category_id', 'excerpt', 'body',
    'image_path', 'is_featured', 'is_published', 'published_at',
])]
class Article extends Model
{
    /** @use HasFactory<ArticleFactory> */
    use HasFactory;

    /** Kecepatan baca rata-rata (kata per menit). */
    public const WORDS_PER_MINUTE = 200;

    /** Kategori selalu ikut dimuat supaya daftar artikel tidak boros query. */
    protected $with = ['category'];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    /**
     * Artikel tanpa kategori (data lama yang tidak cocok) tetap tampil sebagai "Tanpa kategori".
     *
     * @return BelongsTo<ArticleCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ArticleCategory::class, 'article_category_id')
            ->withDefault(['name' => 'Tanpa kategori', 'slug' => '']);
    }

    /**
     * Artikel yang sudah terbit dan waktunya sudah tiba.
     *
     * @param  Builder<Article>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function isLive(): bool
    {
        return $this->is_published
            && $this->published_at !== null
            && $this->published_at->lte(now());
    }

    public function imageUrl(): ?string
    {
        return $this->image_path
            ? Storage::disk('public')->url($this->image_path)
            : null;
    }

    public function readingMinutes(): int
    {
        $words = count(preg_split('/\s+/u', trim($this->body), -1, PREG_SPLIT_NO_EMPTY) ?: []);

        return max(1, (int) ceil($words / self::WORDS_PER_MINUTE));
    }

    /**
     * Slug unik dari judul. Artikel yang sedang diedit dikecualikan dari pengecekan.
     */
    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'artikel';
        $slug = $base;
        $counter = 2;

        while (self::query()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn (Builder $q) => $q->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }

    /**
     * Mengubah isi teks menjadi blok yang aman ditampilkan.
     * "## Judul" menjadi subjudul, baris "- ..." menjadi daftar, sisanya paragraf.
     *
     * @return list<array{type: string, text: string, items: list<string>}>
     */
    public function blocks(): array
    {
        $blocks = [];

        foreach (preg_split('/\R{2,}/', trim($this->body)) ?: [] as $chunk) {
            $chunk = trim($chunk);

            if ($chunk === '') {
                continue;
            }

            $lines = preg_split('/\R/', $chunk) ?: [];

            if (str_starts_with($lines[0], '## ')) {
                $blocks[] = ['type' => 'heading', 'text' => trim(substr($lines[0], 3)), 'items' => []];
                array_shift($lines);
            }

            $lines = array_values(array_filter(
                array_map('trim', $lines),
                fn (string $line) => $line !== '',
            ));

            if ($lines === []) {
                continue;
            }

            $isList = true;

            foreach ($lines as $line) {
                if (! str_starts_with($line, '- ')) {
                    $isList = false;
                    break;
                }
            }

            if ($isList) {
                $blocks[] = [
                    'type' => 'list',
                    'text' => '',
                    'items' => array_map(fn (string $line) => trim(substr($line, 2)), $lines),
                ];
            } else {
                $blocks[] = ['type' => 'paragraph', 'text' => implode("\n", $lines), 'items' => []];
            }
        }

        return $blocks;
    }
}
