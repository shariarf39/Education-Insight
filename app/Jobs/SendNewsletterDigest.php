<?php

namespace App\Jobs;

use App\Mail\NewsletterDigest;
use App\Models\Post;
use App\Models\Subscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

/** Queued newsletter digest: one mail job per subscriber chunk. */
class SendNewsletterDigest implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 600;

    public function __construct(public string $subject, public int $days = 1, public int $limit = 10) {}

    public function handle(): void
    {
        $posts = Post::published()->with(['primaryCategory', 'media'])
            ->where('published_at', '>=', now()->subDays($this->days))
            ->orderByDesc('views_count')->limit($this->limit)->get();

        if ($posts->isEmpty()) {
            return;
        }

        Subscriber::where('is_active', true)->chunkById(200, function ($subscribers) use ($posts) {
            foreach ($subscribers as $subscriber) {
                Mail::to($subscriber->email)->queue(new NewsletterDigest($this->subject, $posts, $subscriber));
            }
        });
    }
}
