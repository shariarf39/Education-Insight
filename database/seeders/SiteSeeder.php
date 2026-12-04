<?php

namespace Database\Seeders;

use App\Models\Ad;
use App\Models\AdPosition;
use App\Models\BreakingNews;
use App\Models\CalendarEvent;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Epaper;
use App\Models\Gallery;
use App\Models\HomepageSection;
use App\Models\JobCircular;
use App\Models\Menu;
use App\Models\Notice;
use App\Models\Page;
use App\Models\Poll;
use App\Models\Post;
use App\Models\Result;
use App\Models\Routine;
use App\Models\Subscriber;
use App\Models\Video;
use Database\Seeders\Support\DemoAssets;
use Illuminate\Database\Seeder;

class SiteSeeder extends Seeder
{
    public function run(): void
    {
        $cat = Category::pluck('id', 'slug');

        $this->pages();
        $this->menus($cat);
        $this->homepage($cat);
        $this->ads();
        $this->education();
        $this->engagement();
        $this->media();

        BreakingNews::create(['title_bn' => 'এইচএসসির ফল প্রকাশ আজ দুপুর ১২টায়', 'title_en' => 'HSC results to be published at 12 noon today', 'url' => '/results', 'expires_at' => now()->addDay(), 'order' => 1]);
        BreakingNews::create(['title_bn' => 'গুচ্ছ ভর্তি পরীক্ষার আবেদন শুরু, চলবে ২০ দিন', 'url' => '/admission', 'expires_at' => now()->addDays(2), 'order' => 2]);
        BreakingNews::create(['title_bn' => 'শিক্ষাপ্রতিষ্ঠানে শীতকালীন ছুটি শুরু ১৫ ডিসেম্বর', 'expires_at' => now()->addDays(3), 'order' => 3]);
    }

    protected function pages(): void
    {
        $pages = [
            ['about', 'আমাদের সম্পর্কে', 'About Us', 'default', '<p>এডুকেশন ইনসাইট ২৪/৭ বাংলাদেশের শিক্ষাবিষয়ক একটি পূর্ণাঙ্গ অনলাইন সংবাদমাধ্যম। আমরা পরীক্ষা, ফলাফল, ভর্তি, বৃত্তি, চাকরি ও ক্যাম্পাসের নির্ভরযোগ্য খবর দ্রুততম সময়ে পাঠকের কাছে পৌঁছে দিই।</p><h2>আমাদের লক্ষ্য</h2><p>শিক্ষার্থী, অভিভাবক ও শিক্ষকদের জন্য সঠিক, যাচাইকৃত ও সময়োপযোগী তথ্য নিশ্চিত করা।</p>'],
            ['editorial-policy', 'সম্পাদকীয় নীতি', 'Editorial Policy', 'default', '<p>আমরা বস্তুনিষ্ঠতা, নিরপেক্ষতা ও সত্যনিষ্ঠার নীতিতে বিশ্বাসী। প্রতিটি সংবাদ প্রকাশের আগে একাধিক সূত্রে যাচাই করা হয়।</p>'],
            ['privacy-policy', 'গোপনীয়তা নীতি', 'Privacy Policy', 'default', '<p>আমরা পাঠকের ব্যক্তিগত তথ্যের গোপনীয়তা রক্ষায় প্রতিশ্রুতিবদ্ধ। নিউজলেটার বা অ্যাকাউন্টের জন্য দেওয়া তথ্য তৃতীয় পক্ষের সঙ্গে বিনিময় করা হয় না।</p>'],
            ['terms', 'ব্যবহারের শর্তাবলি', 'Terms of Use', 'default', '<p>এই ওয়েবসাইটের সব কনটেন্টের স্বত্ব এডুকেশন ইনসাইট ২৪/৭-এর। অনুমতি ছাড়া পুনঃপ্রকাশ নিষিদ্ধ।</p>'],
            ['corrections', 'সংশোধন নীতি', 'Corrections Policy', 'default', '<p>কোনো সংবাদে ভুল ধরা পড়লে আমরা দ্রুত সংশোধন করি এবং সংশোধনের বিষয়টি সংবাদের নিচে উল্লেখ করি।</p>'],
            ['contact', 'যোগাযোগ', 'Contact', 'contact', '<p>সংবাদ, পরামর্শ বা অভিযোগ জানাতে নিচের ফর্মটি পূরণ করুন।</p>'],
            ['advertise', 'বিজ্ঞাপন দিন', 'Advertise With Us', 'advertise', '<p>বাংলাদেশের লাখো শিক্ষার্থী ও অভিভাবকের কাছে পৌঁছাতে এডুকেশন ইনসাইটে বিজ্ঞাপন দিন।</p>'],
            ['team', 'সম্পাদকীয় পর্ষদ', 'Editorial Board', 'team', '<p>এডুকেশন ইনসাইট ২৪/৭-এর সম্পাদকীয় পর্ষদ ও প্রতিবেদক দল।</p>'],
        ];
        foreach ($pages as $i => [$slug, $bn, $en, $template, $body]) {
            Page::updateOrCreate(['slug' => $slug], ['title_bn' => $bn, 'title_en' => $en, 'template' => $template, 'body_bn' => $body, 'show_in_footer' => true, 'order' => $i]);
        }
    }

    protected function menus($cat): void
    {
        $header = Menu::updateOrCreate(['location' => 'header'], ['name' => 'Main menu']);
        $header->items()->delete();
        $order = 0;
        foreach (['national-education', 'exam-results', 'admission', 'job-news', 'campus', 'scholarship', 'study-abroad', 'opinion', 'tech-education'] as $slug) {
            $category = Category::with('children')->find($cat[$slug]);
            $item = $header->items()->create([
                'title_bn' => $category->name_bn, 'title_en' => $category->name_en, 'type' => 'category', 'category_id' => $category->id,
                'mega' => in_array($slug, ['admission', 'exam-results'], true), 'order' => $order++,
            ]);
            foreach ($category->children as $k => $child) {
                $header->items()->create(['parent_id' => $item->id, 'title_bn' => $child->name_bn, 'title_en' => $child->name_en, 'type' => 'category', 'category_id' => $child->id, 'order' => $k]);
            }
        }
        $more = $header->items()->create(['title_bn' => 'আরও', 'title_en' => 'More', 'type' => 'url', 'url' => '#', 'order' => $order++]);
        foreach ([['মাদ্রাসা শিক্ষা', 'Madrasa', 'category', 'madrasa'], ['কারিগরি শিক্ষা', 'Technical', 'category', 'technical-education'], ['সাক্ষাৎকার', 'Interview', 'category', 'interview'],
            ['নোটিশ বোর্ড', 'Notices', 'url', '/notices'], ['রুটিন', 'Routines', 'url', '/routines'], ['শিক্ষা ক্যালেন্ডার', 'Calendar', 'url', '/education-calendar'],
            ['ভিডিও', 'Videos', 'url', '/videos'], ['ফটো গ্যালারি', 'Photos', 'url', '/photos'], ['জরিপ', 'Polls', 'url', '/polls']] as $k => [$bn, $en, $type, $target]) {
            $header->items()->create(['parent_id' => $more->id, 'title_bn' => $bn, 'title_en' => $en, 'type' => $type,
                'category_id' => $type === 'category' ? $cat[$target] : null, 'url' => $type === 'url' ? $target : null, 'order' => $k]);
        }

        $footer = Menu::updateOrCreate(['location' => 'footer'], ['name' => 'Footer']);
        $footer->items()->delete();
        $col1 = $footer->items()->create(['title_bn' => 'বিভাগ', 'title_en' => 'Sections', 'type' => 'url', 'url' => '#', 'order' => 0]);
        foreach (['national-education', 'exam-results', 'admission', 'job-news', 'campus', 'scholarship'] as $k => $slug) {
            $c = Category::find($cat[$slug]);
            $footer->items()->create(['parent_id' => $col1->id, 'title_bn' => $c->name_bn, 'title_en' => $c->name_en, 'type' => 'category', 'category_id' => $c->id, 'order' => $k]);
        }
        $col2 = $footer->items()->create(['title_bn' => 'সেবা', 'title_en' => 'Services', 'type' => 'url', 'url' => '#', 'order' => 1]);
        foreach ([['ফলাফল', 'Results', '/results'], ['চাকরির খবর', 'Jobs', '/jobs'], ['নোটিশ বোর্ড', 'Notices', '/notices'], ['রুটিন', 'Routines', '/routines'], ['ই-পেপার', 'E-paper', '/epaper'], ['আর্কাইভ', 'Archive', '/archive']] as $k => [$bn, $en, $url]) {
            $footer->items()->create(['parent_id' => $col2->id, 'title_bn' => $bn, 'title_en' => $en, 'type' => 'url', 'url' => $url, 'order' => $k]);
        }
    }

    protected function homepage($cat): void
    {
        HomepageSection::query()->delete();
        $sections = [
            ['lead', null, null, 5, 'grid', []],
            ['latest_popular', 'সর্বশেষ', null, 10, 'list', []],
            ['ad', null, null, 1, 'grid', ['position' => 'between_sections']],
            ['results', 'পরীক্ষা ও ফলাফল কর্নার', 'exam-results', 6, 'grid', []],
            ['category', 'ভর্তি', 'admission', 5, 'feature', []],
            ['category', 'বৃত্তি ও বিদেশে পড়াশোনা', 'scholarship', 4, 'grid', []],
            ['jobs', 'চাকরির খবর', 'job-news', 6, 'grid', ['ad_after' => 'between_sections']],
            ['category', 'ক্যাম্পাস', 'campus', 8, 'carousel', []],
            ['notices', 'নোটিশ বোর্ড', null, 6, 'list', []],
            ['routines', 'ক্লাস ও পরীক্ষার রুটিন', null, 4, 'grid', []],
            ['videos', 'ভিডিও', null, 8, 'carousel', []],
            ['category', 'প্রযুক্তি শিক্ষা', 'tech-education', 4, 'grid', []],
            ['gallery', 'ফটো গ্যালারি', null, 5, 'grid', []],
            ['opinion', 'মতামত ও সাক্ষাৎকার', null, 4, 'grid', ['category_slugs' => ['opinion', 'interview']]],
            ['category', 'বিদেশে পড়াশোনা', 'study-abroad', 4, 'list', []],
            ['poll_calendar', null, null, 5, 'grid', []],
            ['newsletter', null, null, 1, 'grid', []],
        ];
        foreach ($sections as $i => [$type, $title, $slug, $limit, $layout, $settings]) {
            HomepageSection::create(['type' => $type, 'title_bn' => $title, 'category_id' => $slug ? $cat[$slug] : null, 'limit' => $limit, 'layout' => $layout, 'settings' => $settings, 'order' => $i]);
        }
    }

    protected function ads(): void
    {
        $positions = [
            ['header_leaderboard', 'Header leaderboard (desktop)', '728x90', [728, 90]],
            ['header_mobile', 'Header banner (mobile)', '320x50', [320, 50]],
            ['sidebar', 'Sidebar rectangle', '300x250', [300, 250]],
            ['sidebar_2', 'Sidebar half page', '300x600', [300, 600]],
            ['in_article', 'In-article', '728x90', [728, 90]],
            ['between_sections', 'Between homepage sections', '970x90', [970, 90]],
            ['sticky_mobile', 'Sticky mobile footer', '320x50', [320, 50]],
            ['popup', 'Popup', '600x400', [600, 400]],
        ];
        $colors = [[27, 122, 58], [184, 145, 58], [215, 38, 61], [28, 120, 200]];
        foreach ($positions as $i => [$key, $name, $size, [$w, $h]]) {
            $position = AdPosition::updateOrCreate(['key' => $key], ['name' => $name, 'size' => $size]);
            if ($key === 'popup') {
                continue;
            }
            $ad = Ad::create([
                'ad_position_id' => $position->id, 'title' => 'Demo: '.$name, 'type' => 'image', 'url' => 'https://example.com/?utm_source=ei247',
                'device' => match ($key) { 'header_mobile', 'sticky_mobile' => 'mobile', 'header_leaderboard' => 'desktop', default => 'all' },
                'starts_at' => now()->subDay(), 'ends_at' => now()->addMonths(3), 'impressions' => mt_rand(1000, 50000), 'clicks' => mt_rand(10, 500),
            ]);
            $ad->addMedia(DemoAssets::banner($key, $w, $h, $colors[$i % 4]))->preservingOriginal()->toMediaCollection('image');
        }
    }

    protected function education(): void
    {
        $notices = [
            ['শীতকালীন ছুটি সংক্রান্ত বিজ্ঞপ্তি', 'ministry', 'শিক্ষা মন্ত্রণালয়'],
            ['এসএসসি পরীক্ষার ফরম পূরণের সময় বৃদ্ধি', 'board', 'ঢাকা শিক্ষা বোর্ড'],
            ['বিশ্ববিদ্যালয়ে র‌্যাগিং প্রতিরোধে নির্দেশনা', 'ugc', 'বিশ্ববিদ্যালয় মঞ্জুরি কমিশন'],
            ['শিক্ষকদের বদলির আবেদন অনলাইনে', 'dshe', 'মাধ্যমিক ও উচ্চশিক্ষা অধিদপ্তর'],
            ['সপ্তম গণবিজ্ঞপ্তির ফলাফল', 'ntrca', 'এনটিআরসিএ'],
            ['স্নাতক ভর্তির মেধাতালিকা প্রকাশ', 'university', 'জাতীয় বিশ্ববিদ্যালয়'],
            ['রেজিস্ট্রেশন কার্ড বিতরণ সংক্রান্ত নোটিশ', 'board', 'রাজশাহী শিক্ষা বোর্ড'],
            ['মাদ্রাসা শিক্ষকদের প্রশিক্ষণ কর্মসূচি', 'other', 'মাদ্রাসা শিক্ষা অধিদপ্তর'],
        ];
        foreach ($notices as $i => [$title, $type, $org]) {
            $n = Notice::create(['title_bn' => $title, 'slug' => 'notice-'.($i + 1).'-'.now()->format('ymd'), 'notice_type' => $type, 'organisation' => $org,
                'notice_date' => today()->subDays($i * 2), 'official_link' => 'https://moedu.gov.bd', 'body' => '<p>'.$title.' বিষয়ে বিস্তারিত সংযুক্ত পিডিএফে দেখুন।</p>']);
            $n->addMedia(DemoAssets::pdf('notice-'.($i + 1), 'Notice #'.($i + 1)))->preservingOriginal()->toMediaCollection('attachments');
        }

        $jobs = [
            ['বাংলাদেশ ব্যাংকে সহকারী পরিচালক নিয়োগ', 'বাংলাদেশ ব্যাংক', 'bank', 120, 12],
            ['প্রাথমিক বিদ্যালয়ে সহকারী শিক্ষক নিয়োগ', 'প্রাথমিক শিক্ষা অধিদপ্তর', 'govt', 6531, 2],
            ['৪৭তম বিসিএস বিজ্ঞপ্তি', 'বাংলাদেশ সরকারি কর্ম কমিশন', 'bcs', 3688, 20],
            ['এনটিআরসিএ সপ্তম গণবিজ্ঞপ্তি', 'এনটিআরসিএ', 'ntrca', 96736, 6],
            ['ব্র্যাকে প্রোগ্রাম অর্গানাইজার', 'ব্র্যাক', 'ngo', 50, 9],
            ['সোনালী ব্যাংকে অফিসার (ক্যাশ)', 'সোনালী ব্যাংক পিএলসি', 'bank', 1200, 1],
            ['সেনাবাহিনীতে সৈনিক পদে ভর্তি', 'বাংলাদেশ সেনাবাহিনী', 'defence', null, 15],
            ['খাদ্য অধিদপ্তরে নিয়োগ', 'খাদ্য অধিদপ্তর', 'govt', 1200, -3],
        ];
        foreach ($jobs as $i => [$title, $org, $type, $vac, $days]) {
            $j = JobCircular::create(['title_bn' => $title, 'slug' => 'job-'.($i + 1).'-'.now()->format('ymd'), 'organisation' => $org, 'job_type' => $type, 'vacancies' => $vac,
                'application_start' => today()->subDays(10), 'deadline' => today()->addDays($days), 'official_link' => 'https://example.com', 'apply_link' => 'https://example.com/apply',
                'body' => '<p>আবেদনের যোগ্যতা, বয়সসীমা ও বিস্তারিত তথ্য বিজ্ঞপ্তিতে দেখুন।</p>']);
            $j->addMedia(DemoAssets::pdf('job-'.($i + 1), 'Job circular #'.($i + 1)))->preservingOriginal()->toMediaCollection('attachments');
        }

        $results = [
            ['এইচএসসি ও সমমানের পরীক্ষার ফল', 'hsc', 77.78, 145911],
            ['এসএসসি ও সমমানের পরীক্ষার ফল', 'ssc', 83.04, 182129],
            ['দাখিল পরীক্ষার ফল', 'dakhil', 79.66, 10216],
            ['আলিম পরীক্ষার ফল', 'alim', 93.40, 4321],
            ['জাতীয় বিশ্ববিদ্যালয় অনার্স চতুর্থ বর্ষ', 'nu', 81.2, null],
            ['৪৫তম বিসিএস লিখিত পরীক্ষার ফল', 'bcs', null, null],
        ];
        foreach ($results as $i => [$title, $exam, $rate, $gpa]) {
            Result::create(['title_bn' => $title, 'slug' => 'result-'.$exam.'-'.now()->year, 'exam' => $exam, 'year' => now()->year, 'result_date' => today()->subDays($i * 9),
                'pass_rate' => $rate, 'gpa5_count' => $gpa, 'official_link' => 'http://www.educationboardresults.gov.bd', 'body' => '<p>ফলাফল জানতে অফিশিয়াল ওয়েবসাইট অথবা এসএমএস ব্যবহার করুন।</p>']);
        }

        foreach ([['এসএসসি পরীক্ষার রুটিন', 'exam', 'SSC'], ['এইচএসসি পরীক্ষার রুটিন', 'exam', 'HSC'], ['নবম শ্রেণির বার্ষিক ক্লাস রুটিন', 'class', 'Class 9'], ['দাখিল পরীক্ষার রুটিন', 'exam', 'Dakhil']] as $i => [$title, $type, $exam]) {
            $r = Routine::create(['title_bn' => $title, 'slug' => 'routine-'.($i + 1).'-'.now()->format('ymd'), 'routine_type' => $type, 'exam' => $exam, 'year' => now()->year + 1, 'published_date' => today()->subDays($i * 3)]);
            $r->addMedia(DemoAssets::pdf('routine-'.($i + 1), $exam.' routine'))->preservingOriginal()->toMediaCollection('file');
        }

        foreach ([['এসএসসি পরীক্ষা শুরু', 'exam', 45], ['গুচ্ছ ভর্তি আবেদনের শেষ দিন', 'admission', 6], ['এইচএসসির ফল প্রকাশ', 'result', 1], ['শীতকালীন ছুটি', 'holiday', 11],
            ['মেডিকেল ভর্তি পরীক্ষা', 'admission', 30], ['বিসিএস প্রিলিমিনারি', 'exam', 60], ['বিজয় দিবসের ছুটি', 'holiday', 12]] as [$title, $type, $days]) {
            CalendarEvent::create(['title_bn' => $title, 'event_type' => $type, 'starts_on' => today()->addDays($days), 'ends_on' => $type === 'holiday' ? today()->addDays($days + 15) : null]);
        }
    }

    protected function engagement(): void
    {
        $poll = Poll::create(['question_bn' => 'নতুন শিক্ষাক্রম কি শিক্ষার্থীদের জন্য উপযোগী বলে মনে করেন?', 'question_en' => 'Is the new curriculum suitable for students?', 'total_votes' => 0]);
        foreach ([['হ্যাঁ', 'Yes', 412], ['না', 'No', 268], ['মন্তব্য নেই', 'No comment', 90]] as $i => [$bn, $en, $votes]) {
            $poll->options()->create(['label_bn' => $bn, 'label_en' => $en, 'votes' => $votes, 'order' => $i]);
        }
        $poll->update(['total_votes' => 770]);
        $old = Poll::create(['question_bn' => 'গুচ্ছ পদ্ধতিতে ভর্তি পরীক্ষা কি চালু থাকা উচিত?', 'is_closed' => true, 'ends_at' => now()->subWeek(), 'total_votes' => 1500, 'created_at' => now()->subMonth()]);
        foreach ([['হ্যাঁ', 980], ['না', 520]] as $i => [$bn, $votes]) {
            $old->options()->create(['label_bn' => $bn, 'votes' => $votes, 'order' => $i]);
        }

        $posts = Post::published()->latest('published_at')->limit(10)->pluck('id');
        $names = ['রাফি', 'সুমাইয়া', 'তানভীর', 'মিম', 'আরিফ', 'নাদিয়া'];
        $bodies = ['খুবই গুরুত্বপূর্ণ তথ্য, ধন্যবাদ।', 'আবেদনের শেষ তারিখ কবে জানালে ভালো হতো।', 'এমন উদ্যোগ আরও আগে নেওয়া উচিত ছিল।', 'শিক্ষার্থীদের কথা ভেবে সিদ্ধান্ত নেওয়ার অনুরোধ।'];
        foreach ($posts as $k => $postId) {
            foreach (range(0, 2) as $j) {
                Comment::create(['post_id' => $postId, 'name' => $names[($k + $j) % 6], 'email' => 'reader'.$j.'@example.com', 'body' => $bodies[($k + $j) % 4],
                    'status' => $j === 2 ? 'pending' : 'approved', 'ip' => '103.4.'.$k.'.'.$j]);
            }
        }

        foreach (range(1, 25) as $i) {
            Subscriber::create(['email' => "subscriber{$i}@example.com", 'name' => 'Subscriber '.$i]);
        }
    }

    protected function media(): void
    {
        foreach ([['বার্ষিক ক্রীড়া প্রতিযোগিতা', 'Annual sports', 'sports'], ['বিশ্ববিদ্যালয়ের সমাবর্তন', 'Convocation', 'graduation'], ['জাতীয় বিজ্ঞান মেলা', 'Science fair', 'science'], ['বইমেলায় শিক্ষার্থীরা', 'Students at the book fair', 'books'], ['ক্যাম্পাসে বৈশাখী উৎসব', 'Pohela Boishakh on campus', 'festival']] as $i => [$bn, $en, $topic]) {
            $g = Gallery::create(['title_bn' => $bn, 'title_en' => $en, 'slug' => 'gallery-'.($i + 1), 'photographer' => 'এডুকেশন ইনসাইট', 'published_at' => now()->subDays($i * 3),
                'description' => $bn.' উপলক্ষে তোলা কিছু ছবি।']);
            foreach (range(0, 5) as $p) {
                $photo = DemoAssets::photo($topic, $p);
                $g->addMedia($photo['path'])->preservingOriginal()->usingFileName("gallery-{$g->id}-{$p}.jpg")
                    ->withCustomProperties(['caption' => $bn.' — ছবি '.($p + 1).($photo['credit'] ? ' · '.$photo['credit'] : '')])->toMediaCollection('photos');
            }
        }

        foreach (['ভর্তি পরীক্ষার প্রস্তুতি: বিশেষজ্ঞের পরামর্শ', 'ফল প্রকাশের দিন ক্যাম্পাসের চিত্র', 'বিসিএস প্রস্তুতির সেরা কৌশল', 'বিদেশে উচ্চশিক্ষা: কোথা থেকে শুরু করবেন', 'নতুন শিক্ষাক্রম নিয়ে শিক্ষকদের ভাবনা', 'আইইএলটিএসে ভালো স্কোর করার উপায়'] as $i => $title) {
            Video::create(['title_bn' => $title, 'slug' => 'video-'.($i + 1), 'youtube_url' => 'https://www.youtube.com/watch?v=M7lc1UVf-VE', 'published_at' => now()->subDays($i), 'description' => 'ডেমো ভিডিও — অ্যাডমিন প্যানেল থেকে আসল ইউটিউব লিংক দিন।']);
        }

        $epaper = Epaper::create(['date' => today(), 'title' => 'দৈনিক সংস্করণ']);
        $pool = array_merge(DemoAssets::photos('campus'), DemoAssets::photos('classroom'), DemoAssets::photos('exam'), DemoAssets::photos('graduation'));
        foreach (range(1, 4) as $p) {
            $epaper->addMedia(DemoAssets::epaperPage($p, array_slice($pool, ($p - 1) * 4, 4)))->preservingOriginal()->toMediaCollection('pages');
        }
    }
}
