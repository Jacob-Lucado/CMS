<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $youtube_id
 * @property string $title
 * @property string $description
 * @property bool $enabled
 */
class TvPlaylistEntry extends Model
{
    public $timestamps = false;

    protected $table = 'items_youtube';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean'];
    }

    /** @param  Builder<static>  $query */
    public function scopeVisible(Builder $query): void
    {
        $query->where('enabled', true);
    }

    public function thumbnail(): string
    {
        return 'https://i.ytimg.com/vi/' . $this->youtube_id . '/mqdefault.jpg';
    }

    /** The 11 character video id of a YouTube link, or of a bare id. */
    public static function videoIdFrom(string $link): ?string
    {
        $link = trim($link);

        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $link) === 1) {
            return $link;
        }

        $parts = parse_url($link);

        if (! $parts || ! in_array($parts['scheme'] ?? '', ['http', 'https'], true) || empty($parts['host'])) {
            return null;
        }

        $host = strtolower((string) preg_replace('/^(www\.|m\.)/', '', $parts['host']));
        $path = $parts['path'] ?? '';
        parse_str($parts['query'] ?? '', $query);

        $id = match (true) {
            $host === 'youtu.be' => trim($path, '/'),
            in_array($host, ['youtube.com', 'music.youtube.com'], true) && $path === '/watch' => is_string($query['v'] ?? null) ? $query['v'] : '',
            $host === 'youtube.com' && preg_match('#^/(embed|shorts|live)/([^/]+)#', $path, $m) === 1 => $m[2],
            default => '',
        };

        return preg_match('/^[A-Za-z0-9_-]{11}$/', $id) === 1 ? $id : null;
    }
}
