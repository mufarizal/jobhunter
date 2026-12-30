<?php

namespace App\Http\Controllers;

use App\Models\CvProfile;
use App\Models\CvVersion;
use App\Models\JobListing;
use App\Models\JobMatch;
use App\Services\JobMatching\JobAnalysisService;
use Illuminate\Http\JsonResponse;
use Throwable;

class JobAnalysisController extends Controller
{
    public function store(JobListing $job, CvVersion $cv, JobAnalysisService $service): JsonResponse
    {
        abort_unless(auth()->user()->can('view', $cv->profile), 404);

        try {
            $result = $service->analyze($job, $cv);

            return response()->json($result);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'status' => 'failed',
                'message' => 'AI analysis could not be completed safely.',
            ], 503);
        }
    }

    public function recommended(JobListing $job): JsonResponse
    {
        $user = auth()->user();
        $profileIds = CvProfile::query()->whereBelongsTo($user)->pluck('id');

        $match = JobMatch::query()
            ->where('job_listing_id', $job->id)
            ->whereHas('cvVersion.profile', fn ($query) => $query->whereIn('id', $profileIds))
            ->orderByDesc('score')
            ->orderBy('analyzed_at')
            ->with('cvVersion.profile')
            ->first();

        if (! $match) {
            return response()->json([
                'recommended_cv_version_id' => null,
                'status' => 'not_evaluated',
            ]);
        }

        return response()->json([
            'recommended_cv_version_id' => $match->cv_version_id,
            'cv_profile_id' => $match->cvVersion->profile->id,
            'score' => $match->score,
            'estimated_match' => true,
            'disclaimer' => 'Estimated match only; not a probability of getting hired.',
        ]);
    }
}
