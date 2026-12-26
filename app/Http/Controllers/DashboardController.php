<?php
namespace App\Http\Controllers;

use App\Models\Election;
use App\Models\School;
use App\Models\VoterCode;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $schools = $user->isAdmin()
            ? School::withCount('elections')->orderBy('name')->get()
            : $user->schools()->withCount('elections')->orderBy('name')->get();

        $schoolIds = $schools->pluck('id');
        $elections = Election::whereIn('school_id', $schoolIds)->with('school')->latest()->get();

        $stats = [
            'schools' => $schools->count(),
            'elections' => $elections->count(),
            'open' => $elections->filter(fn($e) => $e->effectiveStatus() === 'open')->count(),
            'voters' => \App\Models\Voter::whereIn('election_id', $elections->pluck('id'))->count(),
            'ballots' => VoterCode::whereIn('election_id', $elections->pluck('id'))->where('status', 'used')->count(),
        ];

        $recentActivity = \App\Models\AuditLog::whereIn('school_id', $schoolIds)
            ->with('user')->latest('created_at')->limit(8)->get();

        return view('dashboard', compact('schools', 'elections', 'stats', 'recentActivity'));
    }

    public function storeSchool(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'motto' => ['nullable', 'string', 'max:150'],
            'region' => ['nullable', 'string', 'max:100'],
            'logo_text' => ['nullable', 'string', 'max:8'],
        ]);
        $base = Str::slug($data['name']) ?: 'school';
        $slug = $base;
        $i = 2;
        while (School::where('slug', $slug)->exists()) { $slug = $base . '-' . $i++; }

        $school = School::create([
            'owner_id' => Auth::id(),
            'name' => $data['name'],
            'slug' => $slug,
            'motto' => $data['motto'] ?? null,
            'region' => $data['region'] ?? null,
            'logo_text' => $data['logo_text'] ?? null,
        ]);
        $school->members()->attach(Auth::id(), ['role' => 'owner']);
        AuditService::log('school.created', 'Created school: ' . $school->name, $school->id);
        return redirect()->route('schools.show', $school)->with('success', 'School created.');
    }
}
