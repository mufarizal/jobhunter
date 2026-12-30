<?php

namespace App\Http\Controllers;

use App\Models\ConnectedBrowserSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ConnectedBrowserController extends Controller
{
    public function index(): View
    {
        $sessions = ConnectedBrowserSession::query()
            ->whereBelongsTo(auth()->user())
            ->latest()
            ->get();

        return view('settings.connected-browser', [
            'sessions' => $sessions,
            'supportedPortals' => [],
        ]);
    }

    public function revoke(ConnectedBrowserSession $session): RedirectResponse
    {
        abort_unless(auth()->user()->can('delete', $session), 404);

        if ($session->storage_path) {
            Storage::disk('local')->deleteDirectory($session->storage_path);
        }

        $session->delete();

        return redirect()->route('connected-browser.index')
            ->with('status', 'Browser session removed securely.');
    }
}
