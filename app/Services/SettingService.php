<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Key-value site settings, cached forever and flushed on save.
 */
class SettingService
{
    public const CACHE_KEY = 'site_settings';

    protected ?array $settings = null;

    public static function defaults(): array
    {
        return [
            'site_name_bn' => 'এডুকেশন ইনসাইট ২৪/৭',
            'site_name_en' => 'Education Insight 24/7',
            'tagline_bn' => 'শিক্ষার সব খবর, সবার আগে',
            'tagline_en' => 'Illuminating Minds Through Research & Truth',
            'about_bn' => 'এডুকেশন ইনসাইট ২৪/৭ বাংলাদেশের শিক্ষাবিষয়ক একটি পূর্ণাঙ্গ অনলাইন সংবাদমাধ্যম। পরীক্ষা, ফলাফল, ভর্তি, বৃত্তি, চাকরি ও ক্যাম্পাসের সর্বশেষ খবর সবার আগে।',
            'about_en' => 'Education Insight 24/7 is a complete education news portal for Bangladesh.',
            'logo' => null,
            'logo_dark' => null,
            'favicon' => null,
            'color_primary' => '#0E2A5C',
            'color_accent' => '#D7263D',
            'color_secondary' => '#1B7A3A',
            'color_gold' => '#B8913A',
            'editor_name' => 'সম্পাদক: মোহাম্মদ রফিকুল ইসলাম',
            'publisher_name' => 'প্রকাশক: এডুকেশন ইনসাইট মিডিয়া লিমিটেড',
            'address' => 'বাড়ি ১২, সড়ক ৫, ধানমন্ডি, ঢাকা-১২০৫',
            'phone' => '+880 1700-000000',
            'email' => 'info@educationinsight247.com',
            'ads_email' => 'ads@educationinsight247.com',
            'social_facebook' => 'https://facebook.com/',
            'social_youtube' => 'https://youtube.com/',
            'social_twitter' => 'https://x.com/',
            'social_linkedin' => 'https://linkedin.com/',
            'social_instagram' => '',
            'social_telegram' => '',
            'app_android' => '',
            'app_ios' => '',
            'epaper_enabled' => '1',
            'default_seo_title' => 'এডুকেশন ইনসাইট ২৪/৭ | শিক্ষার সব খবর, সবার আগে',
            'default_seo_description' => 'পরীক্ষা, ফলাফল, ভর্তি, বৃত্তি, চাকরির খবর ও ক্যাম্পাসের সর্বশেষ সংবাদ।',
            'default_seo_keywords' => 'শিক্ষা, ফলাফল, ভর্তি, এসএসসি, এইচএসসি, চাকরির খবর',
            'google_analytics_id' => '',
            'gtm_id' => '',
            'adsense_publisher_id' => '',
            'facebook_app_id' => '',
            'comments_mode' => 'native',
            'comments_auto_approve' => '0',
            'comment_blocked_words' => '',
            'pagination_style' => 'numbered',
            'posts_per_page' => '12',
            'in_article_ad_after' => '3',
            'hijri_adjust' => '-1',
            'weather_enabled' => '0',
            'robots_txt' => "User-agent: *\nDisallow: /ei-panel\nAllow: /\n\nSitemap: {APP_URL}/sitemap.xml",
            'maintenance_mode' => '0',
            'result_quick_links' => json_encode([
                ['label' => 'শিক্ষা বোর্ড ফলাফল', 'url' => 'http://www.educationboardresults.gov.bd'],
                ['label' => 'জাতীয় বিশ্ববিদ্যালয়', 'url' => 'http://www.nu.ac.bd/results'],
                ['label' => 'কারিগরি শিক্ষা বোর্ড', 'url' => 'http://www.bteb.gov.bd'],
                ['label' => 'মাদ্রাসা শিক্ষা বোর্ড', 'url' => 'http://www.bmeb.gov.bd'],
                ['label' => 'এনটিআরসিএ', 'url' => 'http://www.ntrca.gov.bd'],
                ['label' => 'বিপিএসসি', 'url' => 'http://www.bpsc.gov.bd'],
            ], JSON_UNESCAPED_UNICODE),
            'advertise_rate_card' => '',
            'push_enabled' => '0',
        ];
    }

    public function all(): array
    {
        if ($this->settings !== null) {
            return $this->settings;
        }

        $stored = Cache::rememberForever(self::CACHE_KEY, function () {
            try {
                if (! Schema::hasTable('settings')) {
                    return [];
                }

                return Setting::query()->pluck('value', 'key')->all();
            } catch (\Throwable) {
                return [];
            }
        });

        return $this->settings = array_merge(self::defaults(), array_filter($stored, fn ($v) => $v !== null));
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    public function set(array $values): void
    {
        foreach ($values as $key => $value) {
            if (is_array($value)) {
                $value = json_encode($value, JSON_UNESCAPED_UNICODE);
            } elseif (is_bool($value)) {
                $value = $value ? '1' : '0';
            }
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->settings = null;
    }
}
