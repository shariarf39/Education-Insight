<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

/**
 * Downloads freely-licensed (Creative Commons) demo photos from Wikimedia Commons,
 * grouped by topic, with author + licence saved for photo credits.
 * Used only by the demo seeders — replace with your own photos in production.
 */
class FetchDemoPhotos extends Command
{
    protected $signature = 'portal:fetch-demo-photos {--per-topic=6} {--fresh}';

    protected $description = 'Download CC-licensed demo photos (Wikimedia Commons) for the demo seeders';

    /** topic => Commons search queries */
    public const TOPICS = [
        'campus' => ['University of Dhaka campus', 'Jahangirnagar University', 'Rajshahi University campus', 'Curzon Hall Dhaka'],
        'students' => ['Bangladeshi students classroom', 'school students Bangladesh', 'students Bangladesh school uniform'],
        'classroom' => ['classroom Bangladesh school', 'primary school Bangladesh', 'students classroom teacher'],
        'exam' => ['students writing examination hall', 'examination hall students'],
        'graduation' => ['convocation university Bangladesh', 'graduation ceremony university'],
        'library' => ['library students reading', 'Dhaka University library'],
        'books' => ['Ekushey Book Fair', 'textbooks school children'],
        'madrasa' => ['madrasa building Bangladesh', 'mosque Bangladesh architecture', 'Quran reading students'],
        'technical' => ['computer lab students', 'polytechnic institute students workshop'],
        'abroad' => ['Oxford Radcliffe Camera', 'Cambridge Kings College Chapel', 'Harvard Yard', 'University of Toronto University College', 'Heidelberg University old building'],
        'office' => ['Bangladesh Bank building Motijheel', 'Motijheel Dhaka skyline', 'Bangladesh Secretariat building', 'office desk laptop'],
        'science' => ['science fair students', 'school science fair'],
        'sports' => ['children playing football Bangladesh', 'children playing cricket Bangladesh', 'school playground Bangladesh'],
        'festival' => ['Pohela Boishakh Dhaka University', 'Mangal Shobhajatra'],
    ];

    public function handle(): int
    {
        $dir = storage_path('app/demo-assets/photos');
        File::ensureDirectoryExists($dir);
        $creditsFile = $dir.'/credits.json';
        $credits = is_file($creditsFile) && ! $this->option('fresh') ? json_decode(file_get_contents($creditsFile), true) : [];
        $per = (int) $this->option('per-topic');

        $http = Http::withHeaders(['User-Agent' => 'EducationPortalDemoSeeder/1.0 (Laravel; demo content)'])->timeout(40)->retry(2, 1000);

        foreach (self::TOPICS as $topic => $queries) {
            $have = count(glob("$dir/$topic-*.jpg"));
            if ($have >= $per && ! $this->option('fresh')) {
                $this->line("✓ $topic ($have cached)");

                continue;
            }
            $n = 0;
            $seen = [];
            foreach ($queries as $query) {
                if ($n >= $per) {
                    break;
                }
                $res = rescue(fn () => $http->get('https://commons.wikimedia.org/w/api.php', [
                    'action' => 'query', 'format' => 'json', 'generator' => 'search',
                    'gsrsearch' => $query.' filetype:bitmap', 'gsrnamespace' => 6, 'gsrlimit' => 20,
                    'prop' => 'imageinfo', 'iiprop' => 'url|size|mime|extmetadata', 'iiurlwidth' => 1280,
                    'iiextmetadatafilter' => 'LicenseShortName|Artist',
                ])->json('query.pages', []), [], false);

                foreach ($res as $page) {
                    $info = $page['imageinfo'][0] ?? null;
                    if (! $info || $n >= $per || isset($seen[$info['url']])) {
                        continue;
                    }
                    // landscape JPEGs that are big enough for 16:9 crops
                    if (($info['mime'] ?? '') !== 'image/jpeg' || $info['width'] < 1000 || $info['width'] < $info['height'] * 1.2) {
                        continue;
                    }
                    $license = $info['extmetadata']['LicenseShortName']['value'] ?? '';
                    if (! preg_match('/^(CC|Public domain|PD)/i', $license)) {
                        continue;
                    }
                    $bytes = rescue(fn () => $http->get($info['thumburl'] ?? $info['url'])->body(), null, false);
                    if (! $bytes || ! @imagecreatefromstring($bytes)) {
                        continue;
                    }
                    $seen[$info['url']] = true;
                    $file = sprintf('%s-%02d.jpg', $topic, ++$n);
                    file_put_contents("$dir/$file", $bytes);
                    $credits[$file] = [
                        'artist' => trim(html_entity_decode(strip_tags($info['extmetadata']['Artist']['value'] ?? 'Wikimedia Commons'))),
                        'license' => $license,
                        'source' => $info['descriptionurl'] ?? $info['url'],
                    ];
                }
            }
            $this->line(($n ? '✓' : '✗')." $topic: $n photo(s)");
        }

        file_put_contents($creditsFile, json_encode($credits, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $this->info('Photos saved in storage/app/demo-assets/photos (credits.json lists author & licence).');

        return self::SUCCESS;
    }
}
