<?php

namespace App\Http\Controllers;

use App\Models\Poll;
use App\Models\PollVote;
use App\Services\ContentCache;
use App\Support\Seo;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PollController extends Controller
{
    public function index(): View
    {
        return view('public.polls', [
            'polls' => Poll::where('is_active', true)->with('options')->latest()->paginate(10),
            'seo' => Seo::make(['title' => t('অনলাইন জরিপ', 'Online polls')]),
        ]);
    }

    public function vote(Request $request, Poll $poll): JsonResponse
    {
        $data = $request->validate(['option' => ['required', 'integer']]);
        abort_unless($poll->isOpen(), 422, 'Poll closed');
        $option = $poll->options()->whereKey($data['option'])->firstOrFail();

        try {
            DB::transaction(function () use ($poll, $option, $request) {
                PollVote::create(['poll_id' => $poll->id, 'poll_option_id' => $option->id, 'user_id' => $request->user()?->id, 'ip' => $request->ip()]);
                $option->increment('votes');
                $poll->increment('total_votes');
            });
            $message = t('আপনার ভোট গ্রহণ করা হয়েছে।', 'Your vote has been counted.');
        } catch (UniqueConstraintViolationException) {
            $message = t('আপনি ইতিমধ্যে ভোট দিয়েছেন।', 'You have already voted.');
        }
        ContentCache::bump();
        $poll->refresh()->load('options');

        return response()->json([
            'message' => $message,
            'total' => $poll->total_votes,
            'options' => $poll->options->map(fn ($o) => ['id' => $o->id, 'votes' => $o->votes, 'percent' => $o->percent($poll->total_votes)]),
        ])->withCookie(cookie('poll_'.$poll->id, '1', 60 * 24 * 365));
    }
}
