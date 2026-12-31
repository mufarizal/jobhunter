<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\CvProfile;
use App\Models\JobListing;
use App\Models\JobMatch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class JobController extends Controller
{
    public function index(Request $request): View
    {
        $query = JobListing::query()
            ->with(['sourceListings.source', 'matches.cvVersion.profile']);

        $search = $request->string('search')->trim()->toString();
        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search): void {
                $builder->where('title', 'like', '%'.$search.'%')
                    ->orWhere('company', 'like', '%'.$search.'%')
                    ->orWhere('location', 'like', '%'.$search.'%');
            });
        }

        if ($request->filled('work_type')) {
            $query->where('work_type', $request->string('work_type')->toString());
        }

        if ($request->filled('location')) {
            $query->where('location', 'like', '%'.$request->string('location')->toString().'%');
        }

        $minScore = $request->integer('min_score');
        if ($minScore > 0) {
            $query->whereHas('matches', fn (Builder $builder) => $builder->where('score', '>=', $minScore));
        }

        $query->with(['matches' => fn ($builder) => $builder->latest('analyzed_at')]);

        $sort = $request->string('sort')->toString();
        match ($sort) {
            'company' => $query->orderBy('company')->orderByRaw('published_at IS NULL')->orderByDesc('published_at'),
            'score' => $query->orderByDesc(DB::raw(
                '(SELECT COALESCE(MAX(job_matches.score), -1) FROM job_matches WHERE job_matches.job_listing_id = job_listings.id)'
            ))->orderByRaw('published_at IS NULL')->orderByDesc('published_at'),
            'oldest' => $query->orderByRaw('published_at IS NULL')->oldest('published_at'),
            default => $query->orderByRaw('published_at IS NULL')->latest('published_at'),
        };

        $jobs = $query->paginate(15)->withQueryString();

        return view('jobs.index', [
            'jobs' => $jobs,
            'filters' => [
                'search' => $search,
                'work_type' => $request->string('work_type')->toString(),
                'location' => $request->string('location')->toString(),
                'min_score' => $minScore,
                'sort' => $sort,
            ],
        ]);
    }

    public function show(JobListing $job): View
    {
        $job->load([
            'sourceListings.source',
            'matches' => fn ($query) => $query->with('cvVersion.profile')->latest('score'),
        ]);

        $application = Application::query()
            ->where('user_id', auth()->id())
            ->where('job_listing_id', $job->id)
            ->first();

        $userCvIds = CvProfile::query()
            ->whereBelongsTo(auth()->user())
            ->whereHas('versions')
            ->with('versions')
            ->get()
            ->flatMap(fn (CvProfile $profile) => $profile->versions->pluck('id'));

        $matches = $job->matches->filter(
            fn (JobMatch $match) => $userCvIds->contains($match->cv_version_id),
        );

        return view('jobs.show', [
            'job' => $job,
            'matches' => $matches,
            'application' => $application,
        ]);
    }
}
