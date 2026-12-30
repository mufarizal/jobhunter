<?php

namespace App\Http\Controllers;

use App\Models\AiDocument;
use App\Models\CvProfile;
use App\Models\CvVersion;
use App\Models\JobListing;
use App\Services\ApplicationDraftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Throwable;

class ApplicationAssistantController extends Controller
{
    public function index(): View
    {
        $documents = AiDocument::query()
            ->whereBelongsTo(auth()->user())
            ->with(['jobListing', 'cvVersion.profile'])
            ->latest()
            ->get();

        return view('ai-assistant.index', ['documents' => $documents]);
    }

    public function create(JobListing $job): View
    {
        $cvProfiles = CvProfile::query()
            ->whereBelongsTo(auth()->user())
            ->where('is_active', true)
            ->with(['versions' => fn ($query) => $query->latest('version')])
            ->latest()
            ->get();

        return view('ai-assistant.create', [
            'job' => $job,
            'cvProfiles' => $cvProfiles,
        ]);
    }

    public function store(Request $request, JobListing $job, ApplicationDraftService $draftService): RedirectResponse
    {
        $validated = $request->validate([
            'cv_version_id' => ['required', 'integer', 'exists:cv_versions,id'],
            'type' => ['required', 'in:cv_tailoring,cover_letter,application_email'],
            'language' => ['required', 'in:id,en'],
        ]);

        $cvVersion = CvVersion::query()
            ->whereKey($validated['cv_version_id'])
            ->with('profile')
            ->firstOrFail();

        abort_unless(auth()->user()->can('view', $cvVersion->profile), 404);

        try {
            $document = $draftService->generate(
                $job,
                $cvVersion,
                $validated['type'],
                $validated['language'],
            );
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->back()->withErrors([
                'draft' => 'Draft could not be generated safely. Review the CV and job evidence, then try again.',
            ]);
        }

        return redirect()->route('ai.documents.edit', $document)
            ->with('status', 'Draft generated. Review and edit before using it.');
    }

    public function edit(AiDocument $document): View
    {
        abort_unless(auth()->user()->is($document->user), 404);
        $document->load(['jobListing', 'cvVersion.profile']);

        return view('ai-assistant.edit', ['document' => $document]);
    }

    public function update(Request $request, AiDocument $document): RedirectResponse
    {
        abort_unless(auth()->user()->is($document->user), 404);

        $validated = $request->validate([
            'content' => ['required', 'string', 'min:10', 'max:50000'],
        ]);

        $document->update(['content' => $validated['content']]);

        return redirect()->route('ai.documents.edit', $document)
            ->with('status', 'Draft changes saved.');
    }

    public function destroy(AiDocument $document): RedirectResponse
    {
        abort_unless(auth()->user()->is($document->user), 404);
        $document->delete();

        return redirect()->route('ai.documents.index')
            ->with('status', 'Draft deleted.');
    }

    public function download(AiDocument $document): SymfonyResponse
    {
        abort_unless(auth()->user()->is($document->user), 404);

        $filename = str($document->type.'-'.$document->id)->slug().'.txt';

        return Response::make($document->content, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
