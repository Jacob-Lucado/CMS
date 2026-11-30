<?php

namespace App\Http\Controllers\Community;

use App\Emulator\Emulator;
use App\Exceptions\ForumException;
use App\Http\Controllers\Controller;
use App\Rules\WebsiteWordfilterRule;
use App\Services\Community\GroupForum;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use stdClass;

class GroupsController extends Controller
{
    public function __construct(private readonly GroupForum $forums)
    {
        $this->middleware(function (Request $request, Closure $next): mixed {
            abort_unless(Emulator::driver() === 'plus', 404);

            return $next($request);
        });
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $groups = DB::table('groups as g')
            ->leftJoin('users as owner', 'owner.id', '=', 'g.owner_id')
            ->when($search !== '', fn ($query) => $query->where('g.name', 'like', '%' . addcslashes($search, '%_\\') . '%'))
            ->select(['g.id', 'g.name', 'g.desc', 'g.badge', 'g.forum_enabled', 'owner.username as owner_name'])
            ->selectSub(DB::table('group_memberships')->whereColumn('group_id', 'g.id')->selectRaw('COUNT(*)'), 'members')
            ->orderByDesc('members')->orderBy('g.name')
            ->paginate(24)->withQueryString();

        return view('community.groups', ['groups' => $groups, 'search' => $search]);
    }

    public function show(Request $request, int $group): View
    {
        $viewer = $request->user();
        $row = DB::table('groups as g')->leftJoin('users as owner', 'owner.id', '=', 'g.owner_id')->leftJoin('rooms as r', 'r.id', '=', 'g.room_id')
            ->where('g.id', $group)->first(['g.*', 'owner.username as owner_name', 'owner.look as owner_look', 'r.caption as room_name']);
        abort_if($row === null, 404);

        $members = DB::table('group_memberships as m')->join('users as u', 'u.id', '=', 'm.user_id')->where('m.group_id', $group)
            ->orderByRaw('u.id = ? DESC', [$row->owner_id])->orderByDesc('m.rank')->orderByDesc('u.online')->orderBy('u.username')
            ->paginate(30, ['u.id', 'u.username', 'u.look', 'u.online', 'm.rank'], 'members');

        $forum = $row->forum_enabled ? $this->forums->forum($group, $viewer) : null;
        $readable = $forum !== null && $this->forums->can($forum, $viewer, (int) $forum->read_permission);

        $threads = $readable ? DB::table('group_forum_threads as t')->leftJoin('users as a', 'a.id', '=', 't.author_id')
            ->leftJoin('group_forum_messages as last', fn ($join) => $join->on('last.group_id', '=', 't.group_id')->on('last.id', '=', 't.last_message_id'))
            ->leftJoin('users as l', 'l.id', '=', 'last.author_id')
            ->where('t.group_id', $group)
            ->orderByDesc('t.pinned')->orderByDesc('t.updated_at')->orderByDesc('t.id')
            ->paginate(20, ['t.*', 'a.username as author_name', 'l.username as last_author', 'last.created_at as last_posted'], 'threads')
            ->through(function (stdClass $thread) use ($forum, $viewer): stdClass {
                $thread->visible = $this->forums->visible((int) $thread->state, $forum, $viewer);

                return $thread;
            }) : null;

        return view('community.group', [
            'group' => $row,
            'members' => $members,
            'forum' => $forum,
            'readable' => $readable,
            'threads' => $threads,
            'canStart' => $forum !== null && $viewer !== null && $this->forums->can($forum, $viewer, (int) $forum->thread_permission),
            'moderates' => $forum !== null && $this->forums->moderates($forum, $viewer),
        ]);
    }

    public function thread(Request $request, int $group, int $thread): View
    {
        $viewer = $request->user();
        $forum = $this->forums->forum($group, $viewer);
        abort_if($forum === null || ! $this->forums->can($forum, $viewer, (int) $forum->read_permission), 404);

        $row = DB::table('group_forum_threads as t')->join('groups as g', 'g.id', '=', 't.group_id')
            ->where('t.group_id', $group)->where('t.id', $thread)->first(['t.*', 'g.name as group_name', 'g.badge as group_badge']);
        abort_if($row === null || ! $this->forums->visible((int) $row->state, $forum, $viewer), 404);

        $messages = DB::table('group_forum_messages as m')->leftJoin('users as u', 'u.id', '=', 'm.author_id')
            ->where('m.group_id', $group)->where('m.thread_id', $thread)->orderBy('m.message_index')
            ->paginate(20, ['m.*', 'u.username as author_name', 'u.look as author_look'])
            ->through(function (stdClass $message) use ($forum, $viewer): stdClass {
                $message->visible = $this->forums->visible((int) $message->state, $forum, $viewer);

                return $message;
            });

        return view('community.group-thread', [
            'thread' => $row,
            'messages' => $messages,
            'canReply' => $viewer !== null && $this->forums->can($forum, $viewer, (int) $forum->post_permission) && (! $row->locked || $this->forums->moderates($forum, $viewer)),
            'moderates' => $this->forums->moderates($forum, $viewer),
        ]);
    }

    public function storeThread(Request $request, int $group): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'min:' . GroupForum::TITLE_MIN, 'max:' . GroupForum::TITLE_MAX, new WebsiteWordfilterRule],
            'body' => ['required', 'string', 'min:' . GroupForum::MESSAGE_MIN, 'max:' . GroupForum::MESSAGE_MAX, new WebsiteWordfilterRule],
        ]);

        try {
            $thread = $this->forums->post($this->player($request), $group, null, $data['title'], $data['body']);
        } catch (ForumException $exception) {
            return back()->withErrors(['forum' => $exception->getMessage()])->withInput();
        }

        return redirect()->route('groups.thread', [$group, $thread])->with('success', __('Thread started.'));
    }

    public function reply(Request $request, int $group, int $thread): RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'min:' . GroupForum::MESSAGE_MIN, 'max:' . GroupForum::MESSAGE_MAX, new WebsiteWordfilterRule]]);

        try {
            $this->forums->post($this->player($request), $group, $thread, null, $data['body']);
        } catch (ForumException $exception) {
            return back()->withErrors(['forum' => $exception->getMessage()])->withInput();
        }

        $last = (int) ceil(DB::table('group_forum_messages')->where('group_id', $group)->where('thread_id', $thread)->count() / 20);

        return redirect()->route('groups.thread', [$group, $thread, 'page' => max(1, $last)])->with('success', __('Reply posted.'));
    }

    public function moderate(Request $request, int $group, int $thread): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:pin,unpin,lock,unlock,hide,show'],
            'message' => ['nullable', 'integer'],
        ]);

        try {
            if (in_array($data['action'], ['hide', 'show'], true)) {
                $this->forums->moderate($this->player($request), $group, $thread, isset($data['message']) ? (int) $data['message'] : null, $data['action'] === 'hide');
            } else {
                $row = DB::table('group_forum_threads')->where('group_id', $group)->where('id', $thread)->first() ?? abort(404);
                $this->forums->updateThread($this->player($request), $group, $thread,
                    match ($data['action']) {
                        'pin' => true, 'unpin' => false, default => (bool) $row->pinned
                    },
                    match ($data['action']) {
                        'lock' => true, 'unlock' => false, default => (bool) $row->locked
                    });
            }
        } catch (ForumException $exception) {
            return back()->withErrors(['forum' => $exception->getMessage()]);
        }

        return back()->with('success', __('Done.'));
    }
}
