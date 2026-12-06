<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdController;
use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\Auth\SocialAuthController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\EducationController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MediaGalleryController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PollController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PwaController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\TaxonomyController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Non-localised endpoints
|--------------------------------------------------------------------------
*/
// Uploaded images normally come straight from the public/storage symlink. Shared hosting often lacks
// that link (or blocks symlink()), so serve those files through Laravel as a fallback.
Route::get('storage/{path}', function (string $path) {
    $disk = \Illuminate\Support\Facades\Storage::disk('public');
    abort_if(str_contains($path, '..') || ! $disk->exists($path), 404);

    return response()->file($disk->path($path), ['Cache-Control' => 'public, max-age=31536000, immutable']);
})->where('path', '.*')->name('storage.fallback');

Route::get('robots.txt', [SeoController::class, 'robots']);
Route::get('sitemap.xml', [SeoController::class, 'sitemapIndex'])->name('sitemap');
Route::get('sitemap-news.xml', [SeoController::class, 'newsSitemap'])->name('sitemap.news');
Route::get('sitemap-pages.xml', [SeoController::class, 'pagesSitemap'])->name('sitemap.pages');
Route::get('sitemap-posts-{year}-{month}.xml', [SeoController::class, 'postsSitemap'])->whereNumber(['year', 'month'])->name('sitemap.posts');
Route::get('feed', [FeedController::class, 'index'])->name('feed');
Route::get('feed/{category}', [FeedController::class, 'category'])->name('feed.category');
Route::get('manifest.webmanifest', [PwaController::class, 'manifest'])->name('pwa.manifest');
Route::get('offline', [PwaController::class, 'offline'])->name('offline');
Route::get('share-card/{post}.jpg', [ArticleController::class, 'shareCard'])->whereNumber('post')->name('share-card');

Route::get('go/ad/{ad}', [AdController::class, 'click'])->whereNumber('ad')->name('ads.click');
Route::post('ajax/ad-impressions', [AdController::class, 'impressions'])->name('ads.impressions');
Route::get('ajax/search-suggest', [SearchController::class, 'suggest'])->middleware('throttle:search')->name('search.suggest');
Route::get('ajax/live/{post}', [ArticleController::class, 'liveUpdates'])->whereNumber('post')->name('live.updates');
Route::get('ajax/latest', [HomeController::class, 'latest'])->name('ajax.latest');
Route::get('ajax/category/{category}/posts', [CategoryController::class, 'more'])->name('ajax.category.more');
Route::post('ajax/view/{post}', [ArticleController::class, 'view'])->whereNumber('post')->middleware('throttle:60,1')->name('post.view');

Route::post('comments', [CommentController::class, 'store'])->middleware('throttle:comments')->name('comments.store');
Route::post('polls/{poll}/vote', [PollController::class, 'vote'])->middleware('throttle:votes')->name('polls.vote');
Route::post('newsletter', [NewsletterController::class, 'subscribe'])->middleware('throttle:forms')->name('newsletter.subscribe');
Route::get('newsletter/unsubscribe/{token}', [NewsletterController::class, 'unsubscribe'])->name('newsletter.unsubscribe');
Route::post('contact', [PageController::class, 'contact'])->middleware('throttle:forms')->name('contact.submit');

// Admin panel language switch (English / বাংলা)
Route::get(config('portal.admin_path').'/language/{locale}', function (string $locale) {
    abort_unless(in_array($locale, \App\Http\Middleware\SetAdminLocale::LOCALES, true), 404);
    session(['admin_locale' => $locale]);

    return redirect()->back(fallback: url(config('portal.admin_path')));
})->name('admin.locale');

// Reader accounts
Route::get('auth/google', [SocialAuthController::class, 'redirect'])->name('auth.google');
Route::get('auth/google/callback', [SocialAuthController::class, 'callback']);

Route::middleware('auth')->group(function () {
    Route::get('account', [AccountController::class, 'index'])->name('dashboard');
    Route::post('bookmarks/{post}', [AccountController::class, 'toggleBookmark'])->whereNumber('post')->name('bookmarks.toggle');
    Route::post('follow/{category}', [AccountController::class, 'toggleFollow'])->whereNumber('category')->name('follow.toggle');
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('two-factor/challenge', [TwoFactorController::class, 'show'])->name('two-factor.challenge');
    Route::post('two-factor/challenge', [TwoFactorController::class, 'verify'])->middleware('throttle:5,1')->name('two-factor.verify');
});

require __DIR__.'/auth.php';

/*
|--------------------------------------------------------------------------
| Localised public site: Bangla at "/", English at "/en"
|--------------------------------------------------------------------------
*/
$reserved = implode('|', array_map('preg_quote', [config('portal.admin_path'), 'en', 'livewire', 'filament', 'storage', 'build', 'vendor', 'ajax', 'api', 'account', 'login', 'register', 'logout', 'profile', 'up']));

$public = function () use ($reserved) {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('search', [SearchController::class, 'index'])->middleware('throttle:search')->name('search');
    Route::get('archive/{date?}', [ArchiveController::class, 'show'])->where('date', '\d{4}-\d{2}-\d{2}')->name('archive');
    Route::get('tag/{slug}', [TaxonomyController::class, 'tag'])->name('tag');
    Route::get('reporter/{slug}', [TaxonomyController::class, 'reporter'])->name('reporter');
    Route::get('videos', [MediaGalleryController::class, 'videos'])->name('videos.index');
    Route::get('videos/{slug}', [MediaGalleryController::class, 'video'])->name('videos.show');
    Route::get('photos', [MediaGalleryController::class, 'galleries'])->name('galleries.index');
    Route::get('photos/{slug}', [MediaGalleryController::class, 'gallery'])->name('galleries.show');
    Route::get('epaper/{date?}', [MediaGalleryController::class, 'epaper'])->where('date', '\d{4}-\d{2}-\d{2}')->name('epaper');
    Route::get('polls', [PollController::class, 'index'])->name('polls.index');
    Route::get('notices', [EducationController::class, 'notices'])->name('notices.index');
    Route::get('notices/{slug}', [EducationController::class, 'notice'])->name('notices.show');
    Route::get('results', [EducationController::class, 'results'])->name('results.index');
    Route::get('results/{slug}', [EducationController::class, 'result'])->name('results.show');
    Route::get('jobs', [EducationController::class, 'jobs'])->name('jobs.index');
    Route::get('jobs/{slug}', [EducationController::class, 'job'])->name('jobs.show');
    Route::get('routines', [EducationController::class, 'routines'])->name('routines.index');
    Route::get('education-calendar', [EducationController::class, 'calendar'])->name('calendar');
    Route::get('p/{slug}', [PageController::class, 'show'])->name('page');

    Route::get('{category}/{id}/{slug?}', [ArticleController::class, 'show'])
        ->where(['category' => "(?!(?:$reserved)(?![^/]))[^/]+", 'id' => '[0-9]+', 'slug' => '.*'])->name('article');
    Route::get('{category}/{subcategory}', [CategoryController::class, 'show'])
        ->where(['category' => "(?!(?:$reserved)(?![^/]))[^/]+", 'subcategory' => '[^/]+'])->name('subcategory');
    Route::get('{category}', [CategoryController::class, 'show'])
        ->where('category', "(?!(?:$reserved)(?![^/]))[^/]+")->name('category');
};

Route::prefix('en')->name('en.')->middleware(['locale:en', 'page.cache'])->group($public);
Route::middleware(['locale:bn', 'page.cache'])->group($public);
