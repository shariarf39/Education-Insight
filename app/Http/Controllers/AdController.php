<?php

namespace App\Http\Controllers;

use App\Models\Ad;
use App\Services\AdService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AdController extends Controller
{
    public function click(Ad $ad, AdService $ads): RedirectResponse
    {
        abort_unless($ad->url, 404);
        $ads->click($ad);

        return redirect()->away($ad->url);
    }

    /** Batched impression beacon from the browser (only ads actually rendered/visible). */
    public function impressions(Request $request, AdService $ads): Response
    {
        $ids = collect(explode(',', (string) $request->input('ids')))->map(fn ($id) => (int) $id)->filter()->unique()->take(20);
        $ids->each(fn ($id) => $ads->impression($id));

        return response()->noContent();
    }
}
