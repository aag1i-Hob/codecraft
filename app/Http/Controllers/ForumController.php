<?php

namespace App\Http\Controllers;

use App\Models\ForumPost;
use App\Models\ForumReply;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ForumController extends Controller
{
    public function index(Request $request)
    {
        $subjects = Subject::orderBy('name_mn')->get();
        $posts    = ForumPost::with('user', 'subject', 'replies')
            ->when($request->q, fn($q) => $q->where('title', 'like', "%{$request->q}%")
                ->orWhere('body', 'like', "%{$request->q}%"))
            ->when($request->subject, fn($q) => $q->where('subject_id', $request->subject))
            ->orderByDesc('is_pinned')
            ->latest()
            ->paginate(15);

        return view('forum.index', compact('posts', 'subjects'));
    }

    public function create()
    {
        $subjects = Subject::orderBy('name_mn')->get();
        return view('forum.create', compact('subjects'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:200',
            'body'  => 'required|string|min:10',
        ]);

        $post = ForumPost::create([
            'user_id'    => Auth::id(),
            'title'      => $request->title,
            'body'       => $request->body,
            'subject_id' => $request->subject_id ?: null,
        ]);

        Auth::user()->addXp(10, 'forum_post', $post);

        return redirect()->route('forum.show', $post)
            ->with('success', 'Хэлэлцүүлэг нийтлэгдлээ!');
    }

    public function show(ForumPost $post)
    {
        $post->increment('views');
        $post->load('user', 'subject', 'replies.user');
        return view('forum.show', compact('post'));
    }

    // ── Edit post ─────────────────────────────────────────────
    public function edit(ForumPost $post)
    {
        abort_unless(Auth::id() === $post->user_id || Auth::user()->isAdmin(), 403);
        $subjects = Subject::orderBy('name_mn')->get();
        return view('forum.edit', compact('post', 'subjects'));
    }

    public function update(Request $request, ForumPost $post)
    {
        abort_unless(Auth::id() === $post->user_id || Auth::user()->isAdmin(), 403);

        $request->validate([
            'title' => 'required|string|max:200',
            'body'  => 'required|string|min:10',
        ]);

        $post->update([
            'title'      => $request->title,
            'body'       => $request->body,
            'subject_id' => $request->subject_id ?: null,
        ]);

        return redirect()->route('forum.show', $post)
            ->with('success', 'Хэлэлцүүлэг шинэчлэгдлээ!');
    }

    public function destroy(ForumPost $post)
    {
        abort_unless(Auth::id() === $post->user_id || Auth::user()->isAdmin(), 403);
        $post->replies()->delete();
        $post->delete();
        return redirect()->route('forum.index')
            ->with('success', 'Хэлэлцүүлэг устгагдлаа.');
    }

    // ── Reply ─────────────────────────────────────────────────
    public function reply(Request $request, ForumPost $post)
    {
        $request->validate(['body' => 'required|string|min:3']);

        if ($post->is_locked) {
            return back()->with('error', 'Энэ хэлэлцүүлэг хаагдсан байна.');
        }

        $reply = $post->replies()->create([
            'user_id' => Auth::id(),
            'body'    => $request->body,
        ]);

        Auth::user()->addXp(5, 'forum_reply', $post);

        return back()->with('success', 'Хариулт нэмэгдлээ!');
    }

    // ── Delete reply ──────────────────────────────────────────
    public function destroyReply(ForumReply $reply)
    {
        abort_unless(Auth::id() === $reply->user_id || Auth::user()->isAdmin(), 403);
        $reply->delete();
        return back()->with('success', 'Хариулт устгагдлаа.');
    }
}
