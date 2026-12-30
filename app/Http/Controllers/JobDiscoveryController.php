<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSearchKeywordRequest;
use App\Http\Requests\StoreSearchLocationRequest;
use App\Jobs\RunScheduledJobDiscovery;
use App\Models\SearchKeyword;
use App\Models\SearchLocation;
use App\Models\SearchRun;
use App\Models\UserPreference;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JobDiscoveryController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $preference = UserPreference::query()->firstOrCreate(
            ['user_id' => $user->id],
            ['work_preferences' => ['Onsite', 'Hybrid', 'Remote'], 'default_interval_hours' => 6, 'locale' => 'id'],
        );

        $keywords = SearchKeyword::query()->whereBelongsTo($user)->latest()->get();
        $locations = SearchLocation::query()->whereBelongsTo($user)->latest()->get();
        $runs = SearchRun::query()->whereBelongsTo($user)->latest('started_at')->limit(20)->get();

        return view('discovery.index', [
            'preference' => $preference,
            'keywords' => $keywords,
            'locations' => $locations,
            'runs' => $runs,
        ]);
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'work_preferences' => ['required', 'array', 'min:1'],
            'work_preferences.*' => ['in:Onsite,Hybrid,Remote'],
            'default_interval_hours' => ['required', 'integer', 'between:1,168'],
            'locale' => ['required', 'string', 'in:id,en'],
        ]);

        UserPreference::query()->updateOrCreate(
            ['user_id' => $request->user()->id],
            $validated,
        );

        return redirect()->route('discovery.index')->with('status', 'Preferensi pencarian disimpan.');
    }

    public function storeKeyword(StoreSearchKeywordRequest $request): RedirectResponse
    {
        SearchKeyword::query()->firstOrCreate([
            'user_id' => $request->user()->id,
            'keyword' => $request->string('keyword')->trim()->toString(),
        ], ['is_active' => true]);

        return redirect()->route('discovery.index')->with('status', 'Keyword ditambahkan.');
    }

    public function destroyKeyword(SearchKeyword $keyword): RedirectResponse
    {
        abort_unless(auth()->user()->is($keyword->user), 404);
        $keyword->delete();

        return redirect()->route('discovery.index')->with('status', 'Keyword dihapus.');
    }

    public function storeLocation(StoreSearchLocationRequest $request): RedirectResponse
    {
        SearchLocation::query()->firstOrCreate([
            'user_id' => $request->user()->id,
            'location' => $request->string('location')->trim()->toString(),
        ], ['is_active' => true]);

        return redirect()->route('discovery.index')->with('status', 'Lokasi ditambahkan.');
    }

    public function destroyLocation(SearchLocation $location): RedirectResponse
    {
        abort_unless(auth()->user()->is($location->user), 404);
        $location->delete();

        return redirect()->route('discovery.index')->with('status', 'Lokasi dihapus.');
    }

    public function search(Request $request): RedirectResponse
    {
        $user = $request->user();
        $run = SearchRun::create([
            'user_id' => $user->id,
            'started_at' => now(),
            'status' => 'queued',
            'result_count' => 0,
        ]);

        RunScheduledJobDiscovery::dispatch($user->id, $run->id);

        return redirect()->route('discovery.index')->with('status', 'Pencarian ditambahkan ke antrean.');
    }
}
