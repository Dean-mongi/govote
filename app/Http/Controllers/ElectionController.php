<?php
namespace App\Http\Controllers;

use App\Models\Election;
use App\Models\Position;
use App\Models\Voter;
use App\Models\VoterCode;
use App\Services\AuditService;
use App\Services\CodeService;
use App\Services\ResultsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ElectionController extends Controller
{
    public static function authorizeElection(Election $election, bool $manage = false): void
    {
        $user = Auth::user();
        $role = $election->school->roleFor($user);
        if (!$role) abort(403, 'You do not have access to this election.');
        if ($manage && !in_array($role, ['owner', 'admin', 'officer'], true)) {
            abort(403, 'You do not have permission to manage this election.');
        }
    }

    public function show(Request $request, Election $election)
    {
        self::authorizeElection($election);
        $tab = $request->query('tab', 'overview');
        $election->load(['school', 'positions.candidates']);
        $turnout = $election->turnout();
        $results = in_array($tab, ['results', 'overview']) ? ResultsService::build($election) : [];
        $voters = $tab === 'voters' ? $election->voters()->with('codes')->orderBy('id')->get() : collect();
        $audit = $election->school->auditLogs()->where('election_id', $election->id)->with('user')->latest('created_at')->limit(30)->get();
        $backups = $election->backups()->latest('created_at')->get();
        return view('elections.show', compact('election', 'tab', 'turnout', 'results', 'voters', 'audit', 'backups'));
    }

    public function update(Request $request, Election $election)
    {
        self::authorizeElection($election, true);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'allow_abstain' => ['nullable', 'boolean'],
        ]);
        $election->update([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
            'allow_abstain' => $request->boolean('allow_abstain'),
        ]);
        AuditService::log('election.updated', 'Updated election settings', $election->school_id, $election->id);
        return back()->with('success', 'Election settings saved.');
    }

    public function open(Election $election)
    {
        self::authorizeElection($election, true);
        if ($election->status !== 'draft') return back()->withErrors(['status' => 'Only draft elections can be opened.']);
        if ($election->positions()->count() === 0) return back()->withErrors(['status' => 'Add at least one position before opening.']);
        if ($election->voters()->where('is_eligible', true)->count() === 0) return back()->withErrors(['status' => 'Add eligible voters before opening.']);
        $election->update(['status' => 'open']);
        AuditService::log('election.opened', 'Election opened for voting', $election->school_id, $election->id);
        return back()->with('success', 'Election is now open for voting.');
    }

    public function close(Election $election)
    {
        self::authorizeElection($election, true);
        if ($election->status !== 'open') return back()->withErrors(['status' => 'Only open elections can be closed.']);
        $election->update(['status' => 'closed']);
        AuditService::log('election.closed', 'Election closed', $election->school_id, $election->id);
        return back()->with('success', 'Election closed. You can now review and publish results.');
    }

    public function publish(Election $election)
    {
        self::authorizeElection($election, true);
        if ($election->status !== 'closed') return back()->withErrors(['status' => 'Close the election before publishing results.']);
        $election->update(['results_published' => true]);
        AuditService::log('election.results_published', 'Results published publicly', $election->school_id, $election->id);
        return back()->with('success', 'Results published. The public results page is now live.');
    }

    public function unpublish(Election $election)
    {
        self::authorizeElection($election, true);
        $election->update(['results_published' => false]);
        AuditService::log('election.results_unpublished', 'Results hidden from public', $election->school_id, $election->id);
        return back()->with('success', 'Results hidden from the public page.');
    }

    public function preview(Election $election)
    {
        self::authorizeElection($election);
        $election->load(['school', 'positions.candidates']);
        return view('elections.preview', compact('election'));
    }

    public function destroy(Election $election)
    {
        self::authorizeElection($election, true);
        if ($election->status === 'open') return back()->withErrors(['status' => 'Close the election before deleting it.']);
        $schoolId = $election->school_id;
        $title = $election->title;
        $election->delete();
        AuditService::log('election.deleted', 'Deleted election: ' . $title, $schoolId);
        return redirect()->route('schools.show', $schoolId)->with('success', 'Election deleted.');
    }
}
