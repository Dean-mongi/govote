<?php
namespace App\Http\Controllers;

use App\Models\Election;
use App\Models\Voter;
use App\Models\VoterCode;
use App\Services\AuditService;
use App\Services\CodeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VoterController extends Controller
{
    public function store(Request $request, Election $election)
    {
        ElectionController::authorizeElection($election, true);
        $data = $request->validate([
            'student_name' => ['required', 'string', 'max:120'],
            'class_name' => ['nullable', 'string', 'max:60'],
            'admission_no' => ['nullable', 'string', 'max:60'],
        ]);
        $voter = $election->voters()->create([
            'student_name' => $data['student_name'],
            'class_name' => $data['class_name'] ?? null,
            'admission_no' => $data['admission_no'] ?? null,
            'is_eligible' => true,
        ]);
        $plain = CodeService::issueForVoter($voter);
        AuditService::log('voter.created', 'Added voter: ' . $voter->student_name, $election->school_id, $election->id);
        return back()->with('success', 'Voter added.')->with('new_code', ['voter' => $voter->student_name, 'code' => $plain]);
    }

    public function import(Request $request, Election $election)
    {
        ElectionController::authorizeElection($election, true);
        $data = $request->validate([
            'csv' => ['required', 'string', 'max:200000'],
        ]);
        $lines = preg_split('/\r\n|\r|\n/', trim($data['csv']));
        $created = 0;
        $skipped = 0;
        DB::transaction(function () use ($lines, $election, &$created, &$skipped) {
            foreach ($lines as $i => $line) {
                if (trim($line) === '') continue;
                $cols = str_getcsv($line);
                // Skip header row
                if ($i === 0 && stripos($cols[0] ?? '', 'name') !== false) continue;
                $name = trim($cols[0] ?? '');
                if ($name === '') { $skipped++; continue; }
                $class = trim($cols[1] ?? '');
                $adm = trim($cols[2] ?? '');
                if ($adm !== '' && $election->voters()->where('admission_no', $adm)->exists()) { $skipped++; continue; }
                $voter = $election->voters()->create([
                    'student_name' => $name,
                    'class_name' => $class ?: null,
                    'admission_no' => $adm ?: null,
                    'is_eligible' => true,
                ]);
                CodeService::issueForVoter($voter);
                $created++;
            }
        });
        AuditService::log('voters.imported', "Imported {$created} voters, skipped {$skipped}", $election->school_id, $election->id);
        return back()->with('success', "Imported {$created} voters" . ($skipped ? " ({$skipped} skipped)" : '') . '.');
    }

    public function toggleEligibility(Voter $voter)
    {
        $election = $voter->election;
        ElectionController::authorizeElection($election, true);
        $voter->update(['is_eligible' => !$voter->is_eligible]);
        AuditService::log('voter.eligibility_changed', $voter->student_name . ' eligibility set to ' . ($voter->is_eligible ? 'eligible' : 'ineligible'), $election->school_id, $election->id);
        return back()->with('success', 'Voter eligibility updated.');
    }

    public function destroy(Voter $voter)
    {
        $election = $voter->election;
        ElectionController::authorizeElection($election, true);
        if ($voter->codes()->where('status', 'used')->exists()) {
            return back()->withErrors(['voter' => 'Cannot remove a voter who has already voted.']);
        }
        $name = $voter->student_name;
        $voter->delete();
        AuditService::log('voter.deleted', 'Removed voter: ' . $name, $election->school_id, $election->id);
        return back()->with('success', 'Voter removed.');
    }

    public function generateCodes(Election $election)
    {
        ElectionController::authorizeElection($election, true);
        $issued = CodeService::issueMissing($election);
        AuditService::log('codes.generated', 'Generated ' . count($issued) . ' voting codes', $election->school_id, $election->id);
        if (empty($issued)) return back()->with('success', 'All eligible voters already have active codes.');
        // Store plaintext codes in session once for display/download
        session()->flash('issued_codes', array_map(fn($i) => [
            'name' => $i['voter']->student_name,
            'class' => $i['voter']->class_name,
            'admission' => $i['voter']->admission_no,
            'code' => $i['code'],
        ], $issued));
        return back()->with('success', count($issued) . ' voting codes generated. Download or print them now — they will not be shown again.');
    }

    public function regenerateCode(Voter $voter)
    {
        $election = $voter->election;
        ElectionController::authorizeElection($election, true);
        if ($voter->codes()->where('status', 'used')->exists()) {
            return back()->withErrors(['voter' => 'This voter has already voted; their code cannot be regenerated.']);
        }
        $plain = CodeService::issueForVoter($voter);
        AuditService::log('code.regenerated', 'Regenerated code for ' . $voter->student_name, $election->school_id, $election->id);
        session()->flash('issued_codes', [[
            'name' => $voter->student_name,
            'class' => $voter->class_name,
            'admission' => $voter->admission_no,
            'code' => $plain,
        ]]);
        return back()->with('success', 'New code generated for ' . $voter->student_name . '. The old code is now invalid.');
    }

    public function revokeCode(Voter $voter)
    {
        $election = $voter->election;
        ElectionController::authorizeElection($election, true);
        $code = $voter->codes()->where('status', 'active')->first();
        if (!$code) return back()->withErrors(['voter' => 'No active code to revoke.']);
        $code->update(['status' => 'revoked', 'revoked_at' => now()]);
        AuditService::log('code.revoked', 'Revoked code for ' . $voter->student_name, $election->school_id, $election->id);
        return back()->with('success', 'Code revoked.');
    }

    public function slips(Election $election)
    {
        ElectionController::authorizeElection($election);
        $voters = $election->voters()->with('codes')->orderBy('id')->get();
        return view('elections.slips', compact('election', 'voters'));
    }

    public function exportCodesCsv(Election $election)
    {
        ElectionController::authorizeElection($election);
        $voters = $election->voters()->with('codes')->orderBy('id')->get();
        $rows = [['Student Name', 'Class', 'Admission No', 'Code Status', 'Code Hint', 'Used At']];
        foreach ($voters as $v) {
            $code = $v->codes->sortByDesc('id')->first();
            $rows[] = [
                $v->student_name,
                $v->class_name,
                $v->admission_no,
                $code?->status ?? 'none',
                $code?->code_hint ?? '',
                $code?->used_at?->toDateTimeString() ?? '',
            ];
        }
        $csv = '';
        foreach ($rows as $r) {
            $csv .= implode(',', array_map(fn($c) => '"' . str_replace('"', '""', (string) $c) . '"', $r)) . "\n";
        }
        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="voter-codes-' . $election->public_slug . '.csv"',
        ]);
    }
}
