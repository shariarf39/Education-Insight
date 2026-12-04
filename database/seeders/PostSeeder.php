<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Support\Bangla;
use Database\Seeders\Support\DemoAssets;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * 100+ realistic demo posts (fictional content for development/testing).
 */
class PostSeeder extends Seeder
{
    /** category slug => list of [headline, shoulder|null, english headline|null] */
    public const HEADLINES = [
        'national-education' => [
            ['নতুন শিক্ষাক্রম বাস্তবায়নে শিক্ষকদের প্রশিক্ষণ শুরু আগামী মাসে', 'মাধ্যমিক স্তরে পরিবর্তন', 'Teacher training for new curriculum to begin next month'],
            ['প্রাথমিক বিদ্যালয়ে মিড-ডে মিল চালুর পরিকল্পনা', null, null],
            ['শিক্ষা খাতে বাজেট বাড়ানোর দাবি শিক্ষাবিদদের', null, 'Educationists demand higher budget for education'],
            ['সারা দেশে শিক্ষাপ্রতিষ্ঠানে শীতকালীন ছুটি শুরু ১৫ ডিসেম্বর', 'শিক্ষা মন্ত্রণালয়ের প্রজ্ঞাপন', null],
            ['বছরের শুরুতেই শিক্ষার্থীদের হাতে নতুন বই তুলে দেওয়ার প্রস্তুতি', null, 'Preparations to hand out new textbooks on the first day of the year'],
            ['শ্রেণিকক্ষে মোবাইল ফোন ব্যবহারে নতুন নির্দেশনা', null, null],
            ['ঝরে পড়া কমাতে উপবৃত্তির আওতা বাড়ছে', null, null],
            ['শিক্ষক নিয়োগে স্বচ্ছতা নিশ্চিতে ডিজিটাল পদ্ধতি', null, null],
        ],
        'ssc' => [
            ['এসএসসি পরীক্ষার ফরম পূরণ শুরু, চলবে দুই সপ্তাহ', 'বোর্ডের বিজ্ঞপ্তি', 'SSC form fill-up begins, will run for two weeks'],
            ['এসএসসির সংশোধিত রুটিন প্রকাশ', null, 'Revised SSC routine published'],
            ['এসএসসির ফল পুনর্নিরীক্ষণের আবেদন যেভাবে করবেন', null, 'How to apply for SSC result re-scrutiny'],
            ['এসএসসি পরীক্ষার্থীদের জন্য শেষ মুহূর্তের প্রস্তুতি টিপস', null, null],
        ],
        'hsc' => [
            ['এইচএসসির ফল প্রকাশ আজ, যেভাবে জানা যাবে', 'লাইভ', 'HSC results today: how to check'],
            ['এইচএসসি পরীক্ষার কেন্দ্রে প্রবেশে নতুন নিয়ম', null, null],
            ['এইচএসসিতে জিপিএ-৫ পেয়েছে যেসব শিক্ষার্থী, তাদের অনুভূতি', null, null],
            ['এইচএসসির ব্যবহারিক পরীক্ষা শুরু আগামী সপ্তাহে', null, null],
        ],
        'jsc-jdc' => [
            ['জেএসসি-জেডিসি পরীক্ষা নিয়ে নতুন সিদ্ধান্ত', null, null],
            ['অষ্টম শ্রেণির মূল্যায়ন পদ্ধতিতে পরিবর্তন', null, null],
        ],
        'university-results' => [
            ['জাতীয় বিশ্ববিদ্যালয়ের অনার্স চতুর্থ বর্ষের ফল প্রকাশ', null, 'National University honours 4th year results published'],
            ['ডিগ্রি পাস কোর্সের ফলাফল প্রকাশিত', null, null],
        ],
        'university-admission' => [
            ['ঢাকা বিশ্ববিদ্যালয়ে ভর্তি আবেদন শুরু, জেনে নিন যোগ্যতা', 'ভর্তি নির্দেশিকা', 'Dhaka University admission applications open'],
            ['বিশ্ববিদ্যালয় ভর্তি পরীক্ষার আসনবিন্যাস প্রকাশ', null, null],
            ['ভর্তি পরীক্ষায় ভালো করতে যে পাঁচটি বিষয় মাথায় রাখবেন', null, null],
            ['রাজশাহী বিশ্ববিদ্যালয়ে ভর্তি পরীক্ষা শুরু শনিবার', null, null],
        ],
        'medical-admission' => [
            ['মেডিকেল ভর্তি পরীক্ষার ফল প্রকাশ, উত্তীর্ণ ৪৯ হাজার', null, 'Medical admission results out'],
            ['মেডিকেল ভর্তিতে আবেদনের যোগ্যতা নির্ধারণ', null, null],
            ['ডেন্টাল কলেজে ভর্তির মাইগ্রেশন তালিকা প্রকাশ', null, null],
        ],
        'engineering-admission' => [
            ['বুয়েটে ভর্তির প্রাক-নির্বাচনী তালিকা প্রকাশ', null, 'BUET pre-selection list published'],
            ['প্রকৌশল গুচ্ছের ভর্তি পরীক্ষার তারিখ ঘোষণা', null, null],
        ],
        'gst-admission' => [
            ['গুচ্ছ ভর্তি পরীক্ষার আবেদন শুরু, ফি অপরিবর্তিত', 'জিএসটি', 'GST cluster admission applications begin'],
            ['গুচ্ছের ‘এ’ ইউনিটের ফল প্রকাশ', null, null],
            ['গুচ্ছ থেকে বেরিয়ে যাওয়ার সিদ্ধান্ত নিয়ে আলোচনা', null, null],
        ],
        'college-admission' => [
            ['একাদশ শ্রেণিতে ভর্তির প্রথম ধাপের ফল প্রকাশ', null, 'First phase results of class XI admission'],
            ['কলেজে ভর্তির আবেদনে সময় বাড়ল', null, null],
        ],
        'scholarship' => [
            ['প্রধানমন্ত্রীর শিক্ষা সহায়তা ট্রাস্টের উপবৃত্তির আবেদন শুরু', null, null],
            ['মেধাবৃত্তির ফল প্রকাশ, বৃত্তি পেল ৮২ হাজার শিক্ষার্থী', null, 'Merit scholarship results published'],
            ['জাপান সরকারের ‘মেক্সট’ বৃত্তিতে আবেদনের সুযোগ', 'বিদেশে উচ্চশিক্ষা', 'Apply for Japan’s MEXT scholarship'],
            ['ট্যালেন্টপুলে বৃত্তির টাকা পাওয়ার নিয়মে পরিবর্তন', null, null],
            ['কমনওয়েলথ স্কলারশিপে আবেদনের শেষ সময় ঘনিয়ে এসেছে', null, null],
        ],
        'govt-jobs' => [
            ['সরকারি চাকরিতে ১২ হাজার পদে নিয়োগের উদ্যোগ', null, 'Initiative to recruit for 12,000 government posts'],
            ['প্রাথমিক বিদ্যালয়ে সহকারী শিক্ষক নিয়োগের লিখিত পরীক্ষা শুক্রবার', null, null],
            ['স্বাস্থ্য অধিদপ্তরে ৫০০ পদে নিয়োগ বিজ্ঞপ্তি', null, null],
        ],
        'bank-jobs' => [
            ['সমন্বিত পাঁচ ব্যাংকে সিনিয়র অফিসার নিয়োগের ফল প্রকাশ', null, 'Results of combined senior officer recruitment of five banks'],
            ['বাংলাদেশ ব্যাংকে সহকারী পরিচালক পদে আবেদন শুরু', null, null],
        ],
        'bcs' => [
            ['৪৭তম বিসিএসের প্রিলিমিনারি পরীক্ষার তারিখ ঘোষণা', 'পিএসসি', '47th BCS preliminary exam date announced'],
            ['বিসিএস লিখিত পরীক্ষার প্রস্তুতি: বিশেষজ্ঞদের পরামর্শ', null, null],
            ['বিসিএস মৌখিক পরীক্ষায় ভালো করার কৌশল', null, null],
        ],
        'ntrca' => [
            ['এনটিআরসিএর গণবিজ্ঞপ্তিতে ৯০ হাজার শিক্ষক নিয়োগ', 'শিক্ষক নিবন্ধন', 'NTRCA to recruit 90,000 teachers'],
            ['শিক্ষক নিবন্ধনের লিখিত পরীক্ষার ফল প্রকাশ', null, null],
        ],
        'ngo-jobs' => [
            ['ব্র্যাকে প্রোগ্রাম অর্গানাইজার পদে নিয়োগ', null, null],
        ],
        'public-university' => [
            ['ঢাকা বিশ্ববিদ্যালয়ে আবাসিক হলে নতুন আসন বরাদ্দ নীতিমালা', null, 'New hall seat allocation policy at Dhaka University'],
            ['জাহাঙ্গীরনগরে শীতের পাখি দেখতে শিক্ষার্থীদের ভিড়', null, null],
            ['চট্টগ্রাম বিশ্ববিদ্যালয়ে গবেষণা মেলা শুরু', null, null],
            ['খুলনা বিশ্ববিদ্যালয়ে আন্তর্জাতিক সম্মেলন', null, null],
            ['শাহজালাল বিজ্ঞান ও প্রযুক্তি বিশ্ববিদ্যালয়ের শিক্ষার্থীদের রোবট উদ্ভাবন', null, null],
        ],
        'private-university' => [
            ['বেসরকারি বিশ্ববিদ্যালয়ে স্থায়ী ক্যাম্পাসে যাওয়ার সময়সীমা বেঁধে দিল ইউজিসি', null, 'UGC sets deadline for private universities to move to permanent campuses'],
            ['প্রাইভেট বিশ্ববিদ্যালয়ে টিউশন ফি নিয়ে নতুন নির্দেশনা', null, null],
            ['আন্তবিশ্ববিদ্যালয় বিতর্ক প্রতিযোগিতায় চ্যাম্পিয়ন নর্থ সাউথ', null, null],
        ],
        'study-abroad' => [
            ['কানাডায় পড়তে যাওয়ার আগে যা জানা জরুরি', null, 'What to know before studying in Canada'],
            ['যুক্তরাজ্যের স্টুডেন্ট ভিসায় নতুন নিয়ম', null, null],
            ['জার্মানিতে বিনা টিউশন ফিতে উচ্চশিক্ষার সুযোগ', null, 'Tuition-free higher education in Germany'],
            ['আইইএলটিএস প্রস্তুতি: ব্যান্ড স্কোর বাড়ানোর কৌশল', null, null],
            ['অস্ট্রেলিয়ায় শিক্ষার্থী ভিসার আবেদন ফি বাড়ল', null, null],
            ['মালয়েশিয়ায় পড়াশোনা: খরচ ও সুযোগ', null, null],
        ],
        'opinion' => [
            ['শিক্ষায় বিনিয়োগ মানেই ভবিষ্যতে বিনিয়োগ', null, 'Investing in education is investing in the future'],
            ['মুখস্থনির্ভরতা থেকে বেরিয়ে আসার এখনই সময়', null, null],
            ['শিক্ষকের মর্যাদা ফেরাতে যা করা দরকার', null, null],
            ['কোচিং-বাণিজ্য বন্ধে চাই সমন্বিত উদ্যোগ', null, null],
            ['গ্রামের স্কুলে বিজ্ঞানশিক্ষা কেন পিছিয়ে', null, null],
        ],
        'interview' => [
            ['‘শিক্ষার্থীদের প্রশ্ন করতে শেখাতে হবে’ — শিক্ষাবিদ অধ্যাপক', 'সাক্ষাৎকার', null],
            ['জিপিএ-৫ নয়, দক্ষতাই আসল: একজন সফল উদ্যোক্তার কথা', null, null],
            ['বিসিএসে প্রথম হওয়ার গল্প শোনালেন তরুণ কর্মকর্তা', null, 'Story of a BCS topper'],
            ['গবেষণায় আগ্রহী তরুণদের জন্য পরামর্শ', null, null],
        ],
        'tech-education' => [
            ['স্কুলে প্রোগ্রামিং শেখানো হবে ষষ্ঠ শ্রেণি থেকে', null, 'Programming to be taught from class six'],
            ['কৃত্রিম বুদ্ধিমত্তা নিয়ে বিনা মূল্যে অনলাইন কোর্স', null, 'Free online course on artificial intelligence'],
            ['শিক্ষার্থীদের জন্য সেরা পাঁচটি শিক্ষামূলক অ্যাপ', null, null],
            ['জাতীয় হাইস্কুল প্রোগ্রামিং প্রতিযোগিতার নিবন্ধন শুরু', null, null],
            ['অনলাইন ক্লাসে মনোযোগ ধরে রাখার উপায়', null, null],
        ],
        'madrasa' => [
            ['দাখিল পরীক্ষার ফরম পূরণের সময়সূচি প্রকাশ', null, null],
            ['আলিম পরীক্ষার ফল প্রকাশ, পাসের হার বেড়েছে', null, 'Alim results published, pass rate rises'],
            ['মাদ্রাসায় বিজ্ঞান বিভাগে শিক্ষক সংকট', null, null],
            ['ইবতেদায়ি মাদ্রাসার শিক্ষকদের বেতন বৃদ্ধির দাবি', null, null],
        ],
        'technical-education' => [
            ['পলিটেকনিকে ভর্তির আবেদন শুরু', null, 'Polytechnic admission applications begin'],
            ['কারিগরি শিক্ষায় মেয়েদের অংশগ্রহণ বাড়ছে', null, null],
            ['দক্ষতা উন্নয়নে নতুন ২০টি ট্রেড কোর্স চালু', null, null],
            ['ডিপ্লোমা প্রকৌশলীদের জন্য উচ্চশিক্ষার সুযোগ বাড়ছে', null, null],
        ],
        'notice' => [
            ['মাউশির জরুরি বিজ্ঞপ্তি: শিক্ষকদের তথ্য হালনাগাদের নির্দেশ', null, null],
            ['শিক্ষা বোর্ডের বিজ্ঞপ্তি: রেজিস্ট্রেশন কার্ড সংশোধন', null, null],
            ['ইউজিসির নির্দেশনা: বিশ্ববিদ্যালয়ে র‌্যাগিং প্রতিরোধ কমিটি', null, null],
        ],
        'video' => [
            ['ভিডিও: ভর্তি পরীক্ষার দিন ক্যাম্পাসে যেমন ছিল চিত্র', null, null],
            ['ভিডিও: ফল প্রকাশের পর শিক্ষার্থীদের উচ্ছ্বাস', null, null],
            ['ভিডিও: বিসিএস প্রস্তুতি নিয়ে বিশেষজ্ঞের পরামর্শ', null, null],
        ],
        'photo' => [
            ['ছবিতে বার্ষিক ক্রীড়া প্রতিযোগিতা', null, null],
            ['ছবিতে বিশ্ববিদ্যালয়ের সমাবর্তন', null, null],
            ['ছবিতে বিজ্ঞান মেলা', null, null],
        ],
    ];

    public const PARAGRAPHS = [
        'শিক্ষা মন্ত্রণালয়ের সংশ্লিষ্ট কর্মকর্তারা জানিয়েছেন, বিষয়টি নিয়ে ইতিমধ্যে একাধিক বৈঠক অনুষ্ঠিত হয়েছে। মাঠপর্যায়ের শিক্ষক ও অভিভাবকদের মতামতও নেওয়া হয়েছে।',
        'সংশ্লিষ্টরা বলছেন, এই উদ্যোগ সফলভাবে বাস্তবায়িত হলে দেশের লাখো শিক্ষার্থী সরাসরি উপকৃত হবে। বিশেষ করে গ্রামাঞ্চলের শিক্ষার্থীদের জন্য এটি বড় সুযোগ তৈরি করবে।',
        'তবে শিক্ষাবিদদের একাংশ মনে করেন, পর্যাপ্ত প্রস্তুতি ছাড়া তাড়াহুড়া করে কোনো সিদ্ধান্ত নেওয়া ঠিক হবে না। তাঁরা শিক্ষকদের প্রশিক্ষণ ও অবকাঠামো উন্নয়নের ওপর জোর দিয়েছেন।',
        'শিক্ষার্থীদের অনেকে এ সিদ্ধান্তকে স্বাগত জানিয়েছে। ঢাকার একটি কলেজের শিক্ষার্থী বলেন, “আমরা দীর্ঘদিন ধরে এমন একটি পরিবর্তনের অপেক্ষায় ছিলাম।”',
        'অভিভাবক ঐক্য ফোরামের নেতারা বলেছেন, যেকোনো পরিবর্তনের আগে শিক্ষার্থীদের মানসিক চাপের বিষয়টি বিবেচনায় নিতে হবে। একই সঙ্গে সময়মতো তথ্য জানানোর দাবি জানিয়েছেন তাঁরা।',
        'বিস্তারিত তথ্য সংশ্লিষ্ট প্রতিষ্ঠানের ওয়েবসাইটে পাওয়া যাবে। এ ছাড়া প্রয়োজনে হেল্পলাইন নম্বরে যোগাযোগ করার পরামর্শ দেওয়া হয়েছে।',
        'উল্লেখ্য, গত বছরও একই ধরনের উদ্যোগ নেওয়া হয়েছিল। সেবার নানা জটিলতায় নির্ধারিত সময়ে কাজ শেষ করা সম্ভব হয়নি। এবার আগেভাগে প্রস্তুতি নেওয়া হচ্ছে বলে জানিয়েছেন কর্মকর্তারা।',
        'বিশেষজ্ঞরা বলছেন, শিক্ষার মানোন্নয়নে শুধু নীতিমালা নয়, তার যথাযথ বাস্তবায়ন ও নিয়মিত তদারকি জরুরি। শিক্ষক, শিক্ষার্থী ও অভিভাবক—সবার সমন্বিত অংশগ্রহণ ছাড়া কাঙ্ক্ষিত ফল পাওয়া কঠিন।',
        'সংশ্লিষ্ট দপ্তর জানিয়েছে, আবেদন প্রক্রিয়া সম্পূর্ণ অনলাইনে সম্পন্ন হবে। আবেদনের সময় প্রয়োজনীয় সব কাগজপত্রের স্ক্যান কপি সংযুক্ত করতে হবে।',
        'এ বিষয়ে জানতে চাইলে এক কর্মকর্তা বলেন, “আমরা শিক্ষার্থীদের সুবিধার কথা মাথায় রেখেই সিদ্ধান্ত নিয়েছি। কোনো অভিযোগ থাকলে তা খতিয়ে দেখা হবে।”',
    ];

    public const TAGS = ['এসএসসি', 'এইচএসসি', 'ভর্তি পরীক্ষা', 'বিসিএস', 'বৃত্তি', 'শিক্ষা মন্ত্রণালয়', 'ঢাকা বিশ্ববিদ্যালয়', 'নতুন শিক্ষাক্রম', 'ইউজিসি', 'মাউশি', 'চাকরির খবর', 'উচ্চশিক্ষা', 'শিক্ষক নিয়োগ', 'গুচ্ছ ভর্তি', 'ফলাফল'];

    /** category slug => photo topic (see FetchDemoPhotos::TOPICS) */
    public const PHOTO_TOPICS = [
        'national-education' => 'classroom', 'ssc' => 'exam', 'hsc' => 'exam', 'jsc-jdc' => 'students', 'university-results' => 'graduation',
        'university-admission' => 'campus', 'medical-admission' => 'library', 'engineering-admission' => 'technical', 'gst-admission' => 'campus',
        'college-admission' => 'students', 'scholarship' => 'library', 'govt-jobs' => 'office', 'bank-jobs' => 'office', 'bcs' => 'exam',
        'ntrca' => 'classroom', 'ngo-jobs' => 'office', 'public-university' => 'campus', 'private-university' => 'campus', 'study-abroad' => 'abroad',
        'opinion' => 'books', 'interview' => 'library', 'tech-education' => 'technical', 'madrasa' => 'madrasa', 'technical-education' => 'technical',
        'notice' => 'students', 'video' => 'festival', 'photo' => 'festival',
    ];

    public function run(): void
    {
        $tags = collect(self::TAGS)->map(fn ($t) => Tag::firstOrCreate(['slug' => Bangla::slug($t)], ['name_bn' => $t]));
        $reporters = User::where('is_reporter', true)->pluck('id');
        $editor = User::where('email', 'editor@educationinsight.test')->first();
        $categories = Category::pluck('id', 'slug');
        $parents = Category::whereNotNull('parent_id')->pluck('parent_id', 'id');

        // Build the flat list and pad to at least 100 posts.
        $items = [];
        foreach (self::HEADLINES as $slug => $list) {
            foreach ($list as $h) {
                $items[] = [$slug, ...$h];
            }
        }
        $i = 0;
        while (count($items) < 105) {
            $items[] = ['national-education', 'শিক্ষা সংবাদ: জেলা পর্যায়ের শিক্ষা অফিসের নতুন উদ্যোগ — পর্ব '.Bangla::digits(++$i), null, null];
        }

        mt_srand(2026);
        $videoIds = ['M7lc1UVf-VE'];
        $total = count($items);
        foreach ($items as $n => [$slug, $title, $shoulder, $titleEn]) {
            $catId = $categories[$slug];
            $paras = collect(self::PARAGRAPHS)->shuffle()->take(mt_rand(5, 7))->values();
            $body = '<p><strong>'.e($title).'</strong> — '.$paras[0].'</p>';
            foreach ($paras->slice(1) as $k => $p) {
                $body .= $k === 3 ? '<blockquote><p>'.$p.'</p></blockquote>' : '<p>'.$p.'</p>';
                if ($k === 2) {
                    $body .= '<h2>যা জানা জরুরি</h2><ul><li>আবেদন ও সময়সূচি অফিশিয়াল ওয়েবসাইটে প্রকাশ করা হবে।</li><li>গুজবে কান না দিয়ে নির্ভরযোগ্য সূত্র থেকে তথ্য যাচাই করুন।</li><li>প্রয়োজনীয় কাগজপত্র আগেই প্রস্তুত রাখুন।</li></ul>';
                }
            }

            // Spread publication over the last ~20 days, newest first.
            $publishedAt = now()->subMinutes((int) (($n / $total) * 60 * 24 * 20) + mt_rand(5, 50));
            $isVideo = $slug === 'video';

            $post = Post::create([
                'title_bn' => $title,
                'title_en' => $titleEn,
                'shoulder_bn' => $shoulder,
                'excerpt_bn' => mb_substr(strip_tags($paras[0]), 0, 160),
                'body_bn' => $body,
                'body_en' => $titleEn ? '<p>'.e($titleEn).'. This is the English version of the story, provided for demonstration. Officials said the decision was taken after consultation with teachers and guardians.</p><p>Details are available on the official website.</p>' : null,
                'excerpt_en' => $titleEn ? 'Officials said the decision was taken after consultation with teachers and guardians.' : null,
                'primary_category_id' => $catId,
                'location' => ['ঢাকা', 'চট্টগ্রাম', 'রাজশাহী', 'খুলনা', 'সিলেট', 'বরিশাল'][mt_rand(0, 5)],
                'status' => Post::STATUS_PUBLISHED,
                'published_at' => $publishedAt,
                'author_id' => $reporters->random(),
                'approved_by' => $editor?->id,
                'is_lead' => $n === 0,
                'is_featured' => $n > 0 && $n < 9,
                'is_breaking' => in_array($n, [1, 4], true),
                'is_trending' => $n % 7 === 0,
                'is_live' => $slug === 'hsc' && str_contains($title, 'লাইভ') === false && str_contains($title, 'আজ'),
                'allow_comments' => true,
                'featured_video_url' => $isVideo ? 'https://www.youtube.com/watch?v='.$videoIds[0] : null,
                'image_caption' => 'প্রতীকী ছবি',
            ]);
            $post->timestamps = false;
            $post->forceFill(['created_at' => $publishedAt, 'updated_at' => $publishedAt, 'views_count' => mt_rand(150, 25000)])->saveQuietly();

            $cats = [$catId];
            if (isset($parents[$catId])) {
                $cats[] = $parents[$catId];
            }
            $post->categories()->sync($cats);
            $post->tags()->sync($tags->random(mt_rand(1, 3))->pluck('id'));
            $post->reporters()->sync([$reporters->random() => ['order' => 0]]);

            if (! $isVideo) {
                $photo = DemoAssets::photo(self::PHOTO_TOPICS[$slug] ?? 'students', $n);
                $post->addMedia($photo['path'])->preservingOriginal()->usingFileName("post-{$post->id}.jpg")
                    ->withCustomProperties(['alt' => $title])->toMediaCollection('featured');
                $post->forceFill(['image_credit' => $photo['credit'] ?? 'এডুকেশন ইনসাইট'])->saveQuietly();
            }

            if ($post->is_live) {
                foreach (['ফল প্রকাশ অনুষ্ঠান শুরু হয়েছে।', 'পাসের হার গতবারের তুলনায় বেড়েছে।', 'শিক্ষা বোর্ডের ওয়েবসাইট ও এসএমএসে ফল পাওয়া যাচ্ছে।'] as $k => $text) {
                    $post->liveUpdates()->create(['title' => 'আপডেট '.Bangla::digits($k + 1), 'body' => '<p>'.$text.'</p>', 'user_id' => $editor?->id, 'created_at' => now()->subMinutes(60 - $k * 20)]);
                }
            }

            // 30 days of daily views for charts/most-read.
            $rows = [];
            for ($d = 0; $d < 30; $d++) {
                $date = today()->subDays($d);
                if ($date->lt($publishedAt->copy()->startOfDay())) {
                    break;
                }
                $rows[] = ['post_id' => $post->id, 'date' => $date->toDateString(), 'views' => max(1, (int) (mt_rand(20, 900) / ($d + 1)))];
            }
            DB::table('post_views')->insert($rows);
        }

        // A couple of non-published posts to demo the workflow.
        foreach ([Post::STATUS_DRAFT => 'খসড়া: শিক্ষক প্রশিক্ষণ কর্মসূচির নতুন রূপরেখা', Post::STATUS_PENDING => 'রিভিউয়ের অপেক্ষায়: উপজেলা পর্যায়ে নতুন কলেজ জাতীয়করণ'] as $status => $title) {
            $post = Post::create([
                'title_bn' => $title, 'body_bn' => '<p>'.self::PARAGRAPHS[0].'</p><p>'.self::PARAGRAPHS[1].'</p>',
                'primary_category_id' => $categories['national-education'], 'status' => $status,
                'author_id' => User::where('email', 'reporter@educationinsight.test')->value('id'),
            ]);
            $post->categories()->sync([$categories['national-education']]);
        }
    }
}
