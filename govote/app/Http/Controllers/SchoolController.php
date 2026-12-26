<?php
namespace App\Http\Controllers;

use App\Models\Election;
use App\Models\School;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class SchoolController extends Controller
{
    private function authorizeSchool(School $school, bool $manage = false): void
    {
        $user = Auth::user();
        $role = $school->roleFor($user);
        if (!$role) abort(403, 'You do not have access to this school.');
        if ($manage && !in_array($role, ['owner', 'admin', 'officer'], true)) {
            abort(403, 'You do not have permission to manage this school.');
        }
    }

    public function show(School $school)
    {
        $this->authorizeSchool($school);
        $elections = $school->elections()->withCount(['voters', 'positions'])->latest()->get();
        $members = $school->members()->get();
        $role = $school->roleFor(Auth::user());
        $audit = $school->auditLogs()->with('user')->latest('created_at')->limit(20)->get();
        return view('schools.show', compact('school', 'elections', 'members', 'role', 'audit'));
    }

    public function update(Request $request, School $school)
    {
        $this->authorizeSchool($school, true);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'motto' => ['nullable', 'string', 'max:150'],
            'region' => ['nullable', 'string', 'max:100'],
            'logo_text' => ['nullable', 'string', 'max:8'],
        ]);
        $school->update($data);
        AuditService::log('school.updated', 'Updated school details', $school->id);
        return back()->with('success', 'School updated.');
    }

    public function storeElection(Request $request, School $school)
    {
        $this->authorizeSchool($school, true);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);
        $election = Election::create([
            'school_id' => $school->id,
            'created_by' => Auth::id(),
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'status' => 'draft',
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
            'public_slug' => Str::random(12),
            'allow_abstain' => true,
        ]);
        AuditService::log('election.created', 'Created election: ' . $election->title, $school->id, $election->id);
        return redirect()->route('elections.show', $election)->with('success', 'Election created. Add positions and candidates next.');
    }

    public function addMember(Request $request, School $school)
    {
        $this->authorizeSchool($school, true);
        $data = $request->validate([
            'email' => ['required', 'email'],
            'role' => ['required', 'in:officer,viewer'],
        ]);
        $user = User::where('email', strtolower($data['email']))->first();
        if (!$user) return back()->withErrors(['email' => 'No GoVote account found with that email. Ask them to sign up first.']);
        if ($school->members()->where('user_id', $user->id)->exists()) {
            return back()->withErrors(['email' => 'That user is already a member of this school.']);
        }
        $school->members()->attach($user->id, ['role' => $data['role']]);
        AuditService::log('school.member_added', "Added {$user->email} as {$data['role']}", $school->id);
        return back()->with('success', 'Team member added.');
    }

    public function removeMember(School $school, User $user)
    {
        $this->authorizeSchool($school, true);
        if ($user->id === $school->owner_id) return back()->withErrors(['member' => 'The school owner cannot be removed.']);
        $school->members()->detach($user->id);
        AuditService::log('school.member_removed', "Removed {$user->email}", $school->id);
        return back()->with('success', 'Team member removed.');
    }
}
