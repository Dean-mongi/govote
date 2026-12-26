<?php
namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Election;
use App\Models\School;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminController extends Controller
{
    private function requireAdmin(): void
    {
        if (!Auth::user()->isAdmin()) abort(403, 'Administrator access required.');
    }

    public function index()
    {
        $this->requireAdmin();
        $stats = [
            'users' => User::count(),
            'schools' => School::count(),
            'elections' => Election::count(),
            'votes' => \App\Models\Vote::count(),
        ];
        $users = User::withCount('ownedSchools')->orderBy('id')->get();
        $schools = School::with('owner')->withCount('elections')->orderBy('name')->get();
        $audit = AuditLog::with(['user', 'school'])->latest('created_at')->limit(50)->get();
        return view('admin.index', compact('stats', 'users', 'schools', 'audit'));
    }

    public function toggleUser(User $user)
    {
        $this->requireAdmin();
        if ($user->id === Auth::id()) return back()->withErrors(['user' => 'You cannot deactivate your own account.']);
        $user->update(['is_active' => !$user->is_active]);
        return back()->with('success', 'User status updated.');
    }

    public function setRole(Request $request, User $user)
    {
        $this->requireAdmin();
        $data = $request->validate(['role' => ['required', 'in:officer,admin']]);
        if ($user->id === Auth::id() && $data['role'] !== 'admin') return back()->withErrors(['user' => 'You cannot remove your own admin role.']);
        $user->update(['role' => $data['role']]);
        return back()->with('success', 'User role updated.');
    }
}
