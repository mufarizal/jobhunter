<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCvRequest;
use App\Http\Requests\StoreCvVersionRequest;
use App\Http\Requests\UpdateCvRequest;
use App\Models\CvProfile;
use App\Models\CvVersion;
use App\Services\CvTextExtractor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CvController extends Controller
{
    public function index(): View
    {
        $profiles = CvProfile::query()
            ->whereBelongsTo(auth()->user())
            ->with(['versions' => fn ($query) => $query->latest('version')])
            ->latest()
            ->get();

        return view('cvs.index', ['profiles' => $profiles]);
    }

    public function create(): View
    {
        return view('cvs.create');
    }

    public function store(StoreCvRequest $request, CvTextExtractor $extractor): RedirectResponse
    {
        $file = $request->file('file');

        $profile = DB::transaction(function () use ($request, $file, $extractor): CvProfile {
            $profile = CvProfile::create([
                'user_id' => $request->user()->id,
                'name' => $request->string('name')->toString(),
                'category' => $request->input('category'),
                'is_active' => true,
            ]);

            $path = $file->store('profiles', 'cvs');
            $absolutePath = Storage::disk('cvs')->path($path);

            CvVersion::create([
                'cv_profile_id' => $profile->id,
                'original_filename' => $file->getClientOriginalName(),
                'disk' => 'cvs',
                'file_path' => $path,
                'mime_type' => $file->getMimeType() ?: $file->getClientMimeType(),
                'file_size' => (int) $file->getSize(),
                'extracted_text' => $extractor->extract($absolutePath, $file->getMimeType() ?: $file->getClientMimeType()),
                'version' => 1,
            ]);

            return $profile;
        });

        return redirect()->route('cvs.show', $profile)->with('status', 'CV berhasil diunggah.');
    }

    public function show(CvProfile $cv): View
    {
        abort_unless(auth()->user()->can('view', $cv), 404);

        $cv->load(['versions' => fn ($query) => $query->latest('version')]);

        return view('cvs.show', ['profile' => $cv]);
    }

    public function edit(CvProfile $cv): View
    {
        abort_unless(auth()->user()->can('update', $cv), 404);

        return view('cvs.edit', ['profile' => $cv]);
    }

    public function update(UpdateCvRequest $request, CvProfile $cv): RedirectResponse
    {
        $cv->update([
            'name' => $request->string('name')->toString(),
            'category' => $request->input('category'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('cvs.show', $cv)->with('status', 'CV berhasil diperbarui.');
    }

    public function destroy(CvProfile $cv): RedirectResponse
    {
        abort_unless(auth()->user()->can('delete', $cv), 404);

        foreach ($cv->versions as $version) {
            Storage::disk($version->disk)->delete($version->file_path);
        }

        $cv->forceDelete();

        return redirect()->route('cvs.index')->with('status', 'CV berhasil dihapus.');
    }

    public function storeVersion(StoreCvVersionRequest $request, CvProfile $cv, CvTextExtractor $extractor): RedirectResponse
    {
        $file = $request->file('file');
        $nextVersion = (int) $cv->versions()->max('version') + 1;
        $path = $file->store('profiles', 'cvs');
        $absolutePath = Storage::disk('cvs')->path($path);
        $mimeType = $file->getMimeType() ?: $file->getClientMimeType();

        CvVersion::create([
            'cv_profile_id' => $cv->id,
            'original_filename' => $file->getClientOriginalName(),
            'disk' => 'cvs',
            'file_path' => $path,
            'mime_type' => $mimeType,
            'file_size' => (int) $file->getSize(),
            'extracted_text' => $extractor->extract($absolutePath, $mimeType),
            'version' => $nextVersion,
        ]);

        return redirect()->route('cvs.show', $cv)->with('status', "Versi CV $nextVersion berhasil ditambahkan.");
    }

    public function download(CvProfile $cv, CvVersion $version): BinaryFileResponse
    {
        abort_unless(auth()->user()->can('view', $cv), 404);
        abort_unless($version->cv_profile_id === $cv->id, 404);

        $absolutePath = Storage::disk($version->disk)->path($version->file_path);
        abort_unless(is_file($absolutePath), 404);

        return response()->download($absolutePath, $version->original_filename, [
            'Content-Type' => $version->mime_type,
        ]);
    }
}
