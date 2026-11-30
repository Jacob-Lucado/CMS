<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * A small crest for a group, in the colors of its badge, with the group's first letter. The client draws real group
 * badges from its own sprite sheet, which the website cannot use.
 */
final class GroupCrest
{
    public static function dataUri(string $badge, string $name): string
    {
        $colors = self::colors();
        preg_match_all('/([bst])(\d{2})(\d{2})(\d)?/', $badge, $parts, PREG_SET_ORDER);

        $base = '#7a8a99';
        $accent = '#2f3a45';

        foreach ($parts as $index => $part) {
            $hex = $colors[(int) $part[3]] ?? null;

            if ($hex === null) {
                continue;
            }
            if ($index === 0) {
                $base = $hex;
            } elseif ($accent === '#2f3a45') {
                $accent = $hex;
            }
        }

        $letter = htmlspecialchars(mb_strtoupper(mb_substr(trim($name) ?: '?', 0, 1)), ENT_XML1);
        $ink = self::light($base) ? '#1d2b36' : '#ffffff';
        $svg = <<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40"><path d="M20 2 36 7v12c0 10-7 16-16 19C11 35 4 29 4 19V7z" fill="{$base}" stroke="#14202a" stroke-width="2"/><path d="M20 6 32 10v9c0 7-5 12-12 15V6z" fill="{$accent}" opacity=".35"/><text x="20" y="26" text-anchor="middle" font-family="Ubuntu,Arial,sans-serif" font-size="16" font-weight="700" fill="{$ink}">{$letter}</text></svg>
            SVG;

        return 'data:image/svg+xml;base64,' . base64_encode(trim($svg));
    }

    /** @return array<int, string> */
    private static function colors(): array
    {
        return Cache::remember('group_crest_colors', now()->addHour(), fn (): array => DB::table('groups_items')->where('type', 'color')->pluck('firstvalue', 'id')
            ->filter(fn ($hex) => is_string($hex) && preg_match('/^[0-9a-f]{6}$/i', $hex) === 1)
            ->map(fn (string $hex) => '#' . strtolower($hex))->all());
    }

    private static function light(string $hex): bool
    {
        $channels = sscanf($hex, '#%02x%02x%02x');

        if (! is_array($channels)) {
            return false;
        }

        [$r, $g, $b] = $channels;

        return (0.299 * $r + 0.587 * $g + 0.114 * $b) > 160;
    }
}
