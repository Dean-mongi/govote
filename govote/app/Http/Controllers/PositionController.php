<?php
namespace App\Http\Controllers;

use App\Models\Election;
use App\Models\Position;
use App\Services\AuditService;
use Illuminate\Http\Request;

class PositionController extends Controller
{
    public function store(Request $request, Election $election)
    {
        ElectionController::authorizeElection($election, true);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);
        $order = (int) $election->positions()->max('sort_order') + 1;
        $election->positions()->create([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'sort_order' => $order,
            'max_choices' => 1,
        ]);
        AuditService::log('position.created', 'Added position: ' . $data['title'], $election->school_id, $election->id);
        return back()->with('success', 'Position added.');
    }

    public function update(Request $request, Position $position)
    {
        $election = $position->election;
        ElectionController::authorizeElection($election, true);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);
        $position->update($data);
        AuditService::log('position.updated', 'Updated position: ' . $position->title, $election->school_id, $election->id);
        return back()->with('success', 'Position updated.');
    }

    public function destroy(Position $position)
    {
        $election = $position->election;
        ElectionController::authorizeElection($election, true);
        if ($election->votes()->where('position_id', $position->id)->exists()) {
            return back()->withErrors(['position' => 'Cannot delete a position that already has votes.']);
        }
        $title = $position->title;
        $position->delete();
        AuditService::log('position.deleted', 'Deleted position: ' . $title, $election->school_id, $election->id);
        return back()->with('success', 'Position deleted.');
    }
}
