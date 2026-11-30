<?php

namespace App\Http\Controllers\Community;

use App\Emulator\Emulator;
use App\Http\Controllers\Controller;
use App\Models\TvPlaylistEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TvPlaylistController extends Controller
{
    public function index(): View
    {
        $this->ensureAvailable();

        return view('community.tv', [
            'entries' => TvPlaylistEntry::query()->visible()->orderByDesc('id')->paginate(24),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureAvailable();

        $request->validate(['link' => ['required', 'string', 'max:300']]);

        $videoId = TvPlaylistEntry::videoIdFrom((string) $request->input('link'));

        if ($videoId === null) {
            return back()->withErrors(['link' => __('That is not a YouTube link.')])->withInput();
        }

        $existing = TvPlaylistEntry::query()->where('youtube_id', $videoId)->first();

        if ($existing !== null) {
            return back()->with('message', $existing->enabled
                ? __('That video is already on the playlist.')
                : __('That video is not allowed on the playlist.'));
        }

        TvPlaylistEntry::query()->create([
            'youtube_id' => $videoId,
            'title' => $this->titleOf($videoId),
            'description' => Str::limit(__('Added by :name', ['name' => $this->player($request)->username]), 150, ''),
            'enabled' => true,
        ]);

        return back()->with('success', __('Added to the playlist. It shows up on the Video Screens right away.'));
    }

    public function destroy(Request $request, int $entry): RedirectResponse
    {
        $this->ensureAvailable();
        abort_unless($request->user()?->isHotelAdmin() === true, 403);

        TvPlaylistEntry::query()->whereKey($entry)->delete();

        return back()->with('success', __('Removed from the playlist.'));
    }

    private function ensureAvailable(): void
    {
        abort_unless(Emulator::driver() === 'plus' && Schema::hasTable('items_youtube'), 404);
    }

    private function titleOf(string $videoId): string
    {
        try {
            $response = Http::timeout(4)->get('https://www.youtube.com/oembed', [
                'url' => 'https://www.youtube.com/watch?v=' . $videoId,
                'format' => 'json',
            ]);

            $title = $response->successful() ? trim((string) $response->json('title')) : '';
        } catch (\Throwable) {
            $title = '';
        }

        return Str::limit($title !== '' ? $title : __('YouTube video'), 100, '');
    }
}
