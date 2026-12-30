<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\ApplicationStatusHistory;
use App\Models\JobListing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ApplicationController extends Controller
{
    private const STATUSES = [
        'interested',
        'applied',
        'interview',
        'offer',
        'rejected',
        'withdrawn',
    ];

    public function index(Request $request): View
    {
        $query = Application::query()
            ->whereBelongsTo(auth()->user())
            ->with(['jobListing.sourceListings.source', 'statusHistories']);

        if ($request->filled('status')) {
            $status = $request->string('status')->toString();
            abort_unless(in_array($status, self::STATUSES, true), 404);
            $query->where('status', $status);
        }

        $search = $request->string('search')->trim()->toString();
        if ($search !== '') {
            $query->whereHas('jobListing', function ($builder) use ($search): void {
                $builder->where('title', 'like', '%'.$search.'%')
                    ->orWhere('company', 'like', '%'.$search.'%');
            });
        }

        $applications = $query->latest('updated_at')->paginate(15)->withQueryString();

        return view('applications.index', [
            'applications' => $applications,
            'statuses' => self::STATUSES,
            'filters' => [
                'status' => $request->string('status')->toString(),
                'search' => $search,
            ],
        ]);
    }

    public function interested(JobListing $job): RedirectResponse
    {
        $application = Application::query()->firstOrCreate(
            [
                'user_id' => auth()->id(),
                'job_listing_id' => $job->id,
            ],
            [
                'status' => 'interested',
            ],
        );

        if ($application->wasRecentlyCreated) {
            ApplicationStatusHistory::create([
                'application_id' => $application->id,
                'old_status' => null,
                'new_status' => 'interested',
                'changed_at' => now(),
            ]);
        }

        return redirect()->back()->with('status', 'Lowongan ditandai Interested.');
    }

    public function applied(JobListing $job, Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'applied_at' => ['nullable', 'date'],
        ]);

        $application = Application::query()->firstOrNew([
            'user_id' => auth()->id(),
            'job_listing_id' => $job->id,
        ]);

        DB::transaction(function () use ($application, $validated): void {
            $oldStatus = $application->exists ? $application->status : null;

            $application->fill([
                'status' => 'applied',
                'applied_at' => $validated['applied_at'] ?? now(),
            ]);
            $application->save();

            if ($oldStatus !== 'applied') {
                ApplicationStatusHistory::create([
                    'application_id' => $application->id,
                    'old_status' => $oldStatus,
                    'new_status' => 'applied',
                    'changed_at' => now(),
                ]);
            }
        });

        return redirect()->back()->with('status', 'Status Applied dicatat. Pengguna bertanggung jawab atas proses lamaran manual.');
    }

    public function update(Request $request, Application $application): RedirectResponse
    {
        abort_unless(auth()->user()->can('update', $application), 404);

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:'.implode(',', self::STATUSES)],
            'applied_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        if ($validated['status'] === 'applied' && empty($validated['applied_at'])) {
            $validated['applied_at'] = $application->applied_at ?? now();
        }

        DB::transaction(function () use ($application, $validated): void {
            $oldStatus = $application->status;

            $application->update([
                'status' => $validated['status'],
                'applied_at' => $validated['applied_at'] ?? $application->applied_at,
                'notes' => $validated['notes'] ?? $application->notes,
            ]);

            if ($oldStatus !== $validated['status']) {
                ApplicationStatusHistory::create([
                    'application_id' => $application->id,
                    'old_status' => $oldStatus,
                    'new_status' => $validated['status'],
                    'changed_at' => now(),
                ]);
            }
        });

        return redirect()->back()->with('status', 'Application status updated.');
    }

    public function destroy(Application $application): RedirectResponse
    {
        abort_unless(auth()->user()->can('delete', $application), 404);
        $application->delete();

        return redirect()->back()->with('status', 'Application record removed.');
    }
}
