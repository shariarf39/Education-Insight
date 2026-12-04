<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class PwaController extends Controller
{
    public function manifest(): JsonResponse
    {
        return response()->json([
            'name' => setting('site_name_en'),
            'short_name' => 'EI 24/7',
            'description' => setting('tagline_bn'),
            'start_url' => url('/').'/?source=pwa',
            'scope' => url('/').'/',
            'display' => 'standalone',
            'background_color' => '#F8FAFC',
            'theme_color' => setting('color_primary', '#0B3C7D'),
            'lang' => 'bn',
            'id' => url('/').'/',
            'icons' => [
                ['src' => asset('images/icons/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png'],
                ['src' => asset('images/icons/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png'],
                ['src' => asset('images/icons/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function offline(): View
    {
        return view('public.offline');
    }
}
