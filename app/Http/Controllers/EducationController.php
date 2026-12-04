<?php

namespace App\Http\Controllers;

use App\Models\CalendarEvent;
use App\Models\JobCircular;
use App\Models\Notice;
use App\Models\Result;
use App\Models\Routine;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EducationController extends Controller
{
    public function notices(Request $request): View
    {
        return view('public.education.notices', [
            'notices' => Notice::visible()->with('media')
                ->when($request->query('type'), fn ($q, $t) => $q->where('notice_type', $t))
                ->latest('notice_date')->paginate(20)->withQueryString(),
            'seo' => Seo::make(['title' => t('নোটিশ বোর্ড', 'Notice board')]),
        ]);
    }

    public function notice(string $slug): View
    {
        $item = Notice::visible()->with('media')->where('slug', $slug)->firstOrFail();

        return view('public.education.show', [
            'item' => $item,
            'kind' => 'notice',
            'more' => Notice::visible()->whereKeyNot($item->id)->latest('notice_date')->limit(6)->get(),
            'seo' => Seo::make(['title' => $item->title, 'description' => $item->organisation]),
        ]);
    }

    public function results(Request $request): View
    {
        return view('public.education.results', [
            'results' => Result::visible()->with('media')
                ->when($request->query('exam'), fn ($q, $e) => $q->where('exam', $e))
                ->latest('result_date')->paginate(20)->withQueryString(),
            'links' => json_decode((string) setting('result_quick_links'), true) ?: [],
            'seo' => Seo::make(['title' => t('পরীক্ষা ও ফলাফল', 'Exams & Results')]),
        ]);
    }

    public function result(string $slug): View
    {
        $item = Result::visible()->with('media')->where('slug', $slug)->firstOrFail();

        return view('public.education.show', [
            'item' => $item,
            'kind' => 'result',
            'more' => Result::visible()->whereKeyNot($item->id)->latest('result_date')->limit(6)->get(),
            'seo' => Seo::make(['title' => $item->title]),
        ]);
    }

    public function jobs(Request $request): View
    {
        return view('public.education.jobs', [
            'jobs' => JobCircular::visible()->with('media')
                ->when($request->query('type'), fn ($q, $t) => $q->where('job_type', $t))
                ->when(! $request->boolean('expired'), fn ($q) => $q->open())
                ->orderByRaw('deadline IS NULL, deadline ASC')->paginate(20)->withQueryString(),
            'seo' => Seo::make(['title' => t('চাকরির খবর', 'Job circulars')]),
        ]);
    }

    public function job(string $slug): View
    {
        $item = JobCircular::visible()->with('media')->where('slug', $slug)->firstOrFail();
        $seo = Seo::make(['title' => $item->title, 'description' => $item->organisation]);
        $seo->jsonLd[] = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'JobPosting',
            'title' => $item->title_en ?: $item->title_bn,
            'description' => $item->body ?: $item->title_bn,
            'datePosted' => ($item->application_start ?? $item->created_at)->toDateString(),
            'validThrough' => $item->deadline?->endOfDay()->toIso8601String(),
            'hiringOrganization' => ['@type' => 'Organization', 'name' => $item->organisation],
            'jobLocation' => ['@type' => 'Place', 'address' => ['@type' => 'PostalAddress', 'addressCountry' => 'BD']],
            'totalJobOpenings' => $item->vacancies,
        ]);

        return view('public.education.show', [
            'item' => $item,
            'kind' => 'job',
            'more' => JobCircular::visible()->open()->whereKeyNot($item->id)->orderBy('deadline')->limit(6)->get(),
            'seo' => $seo,
        ]);
    }

    public function routines(): View
    {
        return view('public.education.routines', [
            'routines' => Routine::visible()->with('media')->latest('published_date')->paginate(20),
            'seo' => Seo::make(['title' => t('ক্লাস ও পরীক্ষার রুটিন', 'Class & exam routines')]),
        ]);
    }

    public function calendar(): View
    {
        $events = CalendarEvent::where('is_active', true)
            ->whereDate('starts_on', '>=', today()->subMonth())
            ->orderBy('starts_on')->get()
            ->groupBy(fn ($e) => $e->starts_on->format('Y-m'));

        return view('public.education.calendar', [
            'events' => $events,
            'seo' => Seo::make(['title' => t('শিক্ষা ক্যালেন্ডার', 'Education calendar')]),
        ]);
    }
}
