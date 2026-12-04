<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /** slug => [name_bn, name_en, color, children[slug => [bn, en]]] */
    public const TREE = [
        'national-education' => ['জাতীয় শিক্ষা', 'National Education', '#0B3C7D', []],
        'exam-results' => ['পরীক্ষা ও ফলাফল', 'Exams & Results', '#0F9D8A', [
            'ssc' => ['এসএসসি', 'SSC'], 'hsc' => ['এইচএসসি', 'HSC'], 'jsc-jdc' => ['জেএসসি/জেডিসি', 'JSC/JDC'], 'university-results' => ['বিশ্ববিদ্যালয় ফলাফল', 'University results'],
        ]],
        'admission' => ['ভর্তি', 'Admission', '#7C3AED', [
            'university-admission' => ['বিশ্ববিদ্যালয় ভর্তি', 'University admission'], 'medical-admission' => ['মেডিকেল ভর্তি', 'Medical admission'],
            'engineering-admission' => ['প্রকৌশল ভর্তি', 'Engineering admission'], 'gst-admission' => ['গুচ্ছ ভর্তি (জিএসটি)', 'GST cluster admission'],
            'college-admission' => ['কলেজ ভর্তি', 'College admission'],
        ]],
        'scholarship' => ['বৃত্তি', 'Scholarship', '#CA8A04', []],
        'job-news' => ['চাকরির খবর', 'Jobs', '#E11D2E', [
            'govt-jobs' => ['সরকারি চাকরি', 'Government jobs'], 'bank-jobs' => ['ব্যাংক', 'Bank jobs'], 'bcs' => ['বিসিএস', 'BCS'],
            'ntrca' => ['শিক্ষক নিয়োগ', 'Teacher recruitment'], 'ngo-jobs' => ['এনজিও', 'NGO jobs'],
        ]],
        'campus' => ['ক্যাম্পাস', 'Campus', '#2563EB', [
            'public-university' => ['পাবলিক বিশ্ববিদ্যালয়', 'Public universities'], 'private-university' => ['প্রাইভেট বিশ্ববিদ্যালয়', 'Private universities'],
        ]],
        'study-abroad' => ['বিদেশে পড়াশোনা', 'Study Abroad', '#0891B2', []],
        'opinion' => ['মতামত', 'Opinion', '#475569', []],
        'interview' => ['সাক্ষাৎকার', 'Interview', '#9333EA', []],
        'tech-education' => ['প্রযুক্তি শিক্ষা', 'Tech Education', '#0D9488', []],
        'madrasa' => ['মাদ্রাসা শিক্ষা', 'Madrasa Education', '#15803D', []],
        'technical-education' => ['কারিগরি শিক্ষা', 'Technical Education', '#B45309', []],
        'notice' => ['নোটিশ', 'Notices', '#DC2626', []],
        'video' => ['ভিডিও', 'Video', '#BE123C', []],
        'photo' => ['ফটো', 'Photo', '#4338CA', []],
    ];

    public function run(): void
    {
        $order = 0;
        foreach (self::TREE as $slug => [$bn, $en, $color, $children]) {
            $parent = Category::updateOrCreate(['slug' => $slug], [
                'name_bn' => $bn, 'name_en' => $en, 'color' => $color, 'order' => $order++, 'is_active' => true,
                'show_in_menu' => true, 'show_on_homepage' => true,
                'description_bn' => "{$bn} বিষয়ক সর্বশেষ খবর, বিশ্লেষণ ও গুরুত্বপূর্ণ তথ্য।",
                'description_en' => "Latest news and updates on {$en}.",
            ]);
            $childOrder = 0;
            foreach ($children as $childSlug => [$cbn, $cen]) {
                Category::updateOrCreate(['slug' => $childSlug], [
                    'parent_id' => $parent->id, 'name_bn' => $cbn, 'name_en' => $cen, 'color' => $color,
                    'order' => $childOrder++, 'is_active' => true,
                    'description_bn' => "{$cbn} সংক্রান্ত সব খবর।",
                ]);
            }
        }
    }
}
