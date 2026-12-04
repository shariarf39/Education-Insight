<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommentRequest;
use App\Models\BlockedIp;
use App\Models\Comment;
use App\Models\Post;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class CommentController extends Controller
{
    public function store(StoreCommentRequest $request): RedirectResponse
    {
        $post = Post::published()->findOrFail($request->integer('post_id'));
        abort_unless($post->allow_comments, 403);

        if (BlockedIp::where('ip', $request->ip())->exists()) {
            return back()->with('comment_status', t('দুঃখিত, আপনার মন্তব্য গ্রহণ করা যাচ্ছে না।', 'Sorry, your comment cannot be accepted.'));
        }

        $body = strip_tags($request->string('body'));
        $blocked = array_filter(array_map('trim', explode(',', (string) setting('comment_blocked_words'))));
        $hasBlockedWord = collect($blocked)->contains(fn ($w) => $w !== '' && Str::contains(mb_strtolower($body), mb_strtolower($w)));

        Comment::create([
            'post_id' => $post->id,
            'parent_id' => $request->input('parent_id'),
            'user_id' => $request->user()?->id,
            'name' => $request->user()?->name ?? strip_tags($request->string('name')),
            'email' => $request->user()?->email ?? $request->input('email'),
            'body' => $body,
            'status' => $hasBlockedWord ? 'spam' : (setting('comments_auto_approve') === '1' ? 'approved' : 'pending'),
            'ip' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
        ]);

        return redirect($post->url().'#comments')->with('comment_status', t('ধন্যবাদ! আপনার মন্তব্যটি মডারেশনের পর প্রকাশিত হবে।', 'Thank you! Your comment will appear after moderation.'));
    }
}
