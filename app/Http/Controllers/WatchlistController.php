<?php

namespace App\Http\Controllers;

use App\Jobs\FetchProfileJob;
use App\Models\Profile;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WatchlistController extends Controller
{
    public function index(Request $request): Response
    {
        $query = Profile::query()
            ->when($request->q, fn ($q, $search) =>
                $q->whereRaw('lower(username) LIKE ?', ['%' . strtolower($search) . '%'])
            )
            ->when($request->status, fn ($q, $status) =>
                $q->where('status', $status)
            )
            ->orderByDesc('created_at');

        $profiles = $query->paginate(20)->withQueryString();

        return Inertia::render('Watchlist/Index', [
            'profiles' => $profiles,
            'filters'  => $request->only(['q', 'status']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Watchlist/Create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:100', 'regex:/^@?[\w.]{1,30}$/'],
        ]);

        // Normalize: lowercase, trim, strip @
        $username = strtolower(ltrim(trim($validated['username']), '@'));

        $profile = Profile::firstOrCreate(
            ['username' => $username, 'platform' => 'instagram'],
            ['status' => 'pending']
        );

        FetchProfileJob::dispatch($profile->id);

        return redirect()->route('watchlist.show', $profile)
            ->with('success', "Added @{$username} — fetch queued.");
    }

    public function show(Profile $profile): Response
    {
        $profile->load('snapshots');

        $snapshots30Days = $profile->snapshots()
            ->where('fetched_at', '>=', now()->subDays(30))
            ->orderByDesc('fetched_at')
            ->get();

        return Inertia::render('Watchlist/Show', [
            'profile'   => $profile,
            'snapshots' => $snapshots30Days,
        ]);
    }

    public function refetch(Profile $profile)
    {
        $profile->update(['status' => 'pending']);
        FetchProfileJob::dispatch($profile->id);

        return back()->with('success', 'Re-fetch queued.');
    }
}
