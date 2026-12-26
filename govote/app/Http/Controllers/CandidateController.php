<?php
namespace App\Http\Controllers;

use App\Models\Candidate;
use App\Models\Position;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CandidateController extends Controller
{
    public function store(Request $request, Position $position)
    {
        $election = $position->election;
        ElectionController::authorizeElection($election, true);
        $data = $this->validateCandidate($request);
        $photoPath = $this->handlePhoto($request);
        $order = (int) $position->candidates()->max('sort_order') + 1;
        $position->candidates()->create([
            'name' => $data['name'],
            'class_name' => $data['class_name'] ?? null,
            'registration_no' => $data['registration_no'] ?? null,
            'slogan' => $data['slogan'] ?? null,
            'manifesto' => $data['manifesto'] ?? null,
            'photo_path' => $photoPath,
            'sort_order' => $order,
        ]);
        AuditService::log('candidate.created', 'Added candidate: ' . $data['name'], $election->school_id, $election->id);
        return back()->with('success', 'Candidate added.');
    }

    public function update(Request $request, Candidate $candidate)
    {
        $position = $candidate->position;
        $election = $position->election;
        ElectionController::authorizeElection($election, true);
        $data = $this->validateCandidate($request);
        $photoPath = $this->handlePhoto($request);
        $candidate->update([
            'name' => $data['name'],
            'class_name' => $data['class_name'] ?? null,
            'registration_no' => $data['registration_no'] ?? null,
            'slogan' => $data['slogan'] ?? null,
            'manifesto' => $data['manifesto'] ?? null,
            'photo_path' => $photoPath ?? $candidate->photo_path,
        ]);
        AuditService::log('candidate.updated', 'Updated candidate: ' . $candidate->name, $election->school_id, $election->id);
        return back()->with('success', 'Candidate updated.');
    }

    public function destroy(Candidate $candidate)
    {
        $election = $candidate->position->election;
        ElectionController::authorizeElection($election, true);
        if ($election->votes()->where('candidate_id', $candidate->id)->exists()) {
            return back()->withErrors(['candidate' => 'Cannot delete a candidate who already has votes.']);
        }
        $name = $candidate->name;
        if ($candidate->photo_path) Storage::disk('public')->delete($candidate->photo_path);
        $candidate->delete();
        AuditService::log('candidate.deleted', 'Deleted candidate: ' . $name, $election->school_id, $election->id);
        return back()->with('success', 'Candidate deleted.');
    }

    private function validateCandidate(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'class_name' => ['nullable', 'string', 'max:60'],
            'registration_no' => ['nullable', 'string', 'max:60'],
            'slogan' => ['nullable', 'string', 'max:160'],
            'manifesto' => ['nullable', 'string', 'max:3000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
    }

    private function handlePhoto(Request $request): ?string
    {
        if (!$request->hasFile('photo')) return null;
        $file = $request->file('photo');
        // Validate real image dimensions and type
        $info = @getimagesize($file->getRealPath());
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            abort(422, 'Invalid image file.');
        }
        $ext = match ($info[2]) {
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_WEBP => 'webp',
            default => 'jpg',
        };
        $filename = 'candidates/' . Str::uuid() . '.' . $ext;
        Storage::disk('public')->putFileAs('candidates', $file, basename($filename));
        return $filename;
    }
}
