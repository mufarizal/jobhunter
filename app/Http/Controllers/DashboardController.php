<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\CvProfile;
use App\Models\JobListing;
use App\Models\SearchRun;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $user = auth()->user();

        $newJobsCount = JobListing::query()
            ->where('created_at', '>=', now()->subDay())
            ->count();
        $activeApplicationsCount = Application::query()
            ->whereBelongsTo($user)
            ->whereNotIn('status', ['withdrawn', 'rejected'])
            ->count();
        $cvCount = CvProfile::query()->whereBelongsTo($user)->count();
        $newJobs = JobListing::query()
            ->latest('created_at')
            ->limit(5)
            ->with('sourceListings.source')
            ->get();
        $latestRuns = SearchRun::query()
            ->whereBelongsTo($user)
            ->latest('started_at')
            ->limit(5)
            ->get();

        return view('dashboard', [
            'newJobsCount' => $newJobsCount,
            'activeApplicationsCount' => $activeApplicationsCount,
            'cvCount' => $cvCount,
            'newJobs' => $newJobs,
            'latestRuns' => $latestRuns,
        ]);
    }
}
