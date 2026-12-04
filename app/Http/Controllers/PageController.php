<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\Page;
use App\Models\User;
use App\Rules\Turnstile;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    public function show(string $slug): View
    {
        $page = Page::where('slug', $slug)->where('is_active', true)->firstOrFail();

        $team = $page->template === 'team'
            ? User::role(['Editor', 'Sub-editor', 'Admin', 'Reporter'])->where('type', 'staff')->where('is_active', true)->with(['media', 'roles'])->orderBy('id')->get()
            : collect();

        return view('public.page', [
            'page' => $page,
            'team' => $team,
            'seo' => Seo::make(['title' => $page->seo_title ?: $page->title, 'description' => $page->seo_description, 'canonical' => $page->url()]),
        ]);
    }

    public function contact(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['nullable', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:5000'],
            'website' => ['prohibited'],
            'cf-turnstile-response' => [Turnstile::enabled() ? 'required' : 'nullable', new Turnstile],
        ]);

        ContactMessage::create([
            ...collect($data)->only(['name', 'email', 'phone', 'subject'])->map(fn ($v) => $v ? strip_tags($v) : $v)->all(),
            'message' => strip_tags($data['message']),
            'ip' => $request->ip(),
        ]);

        return back()->with('contact_status', t('আপনার বার্তা পাঠানো হয়েছে। ধন্যবাদ!', 'Your message has been sent. Thank you!'));
    }
}
