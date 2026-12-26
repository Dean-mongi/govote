<?php
namespace App\Http\Controllers;

use App\Models\Election;
use App\Services\AuditService;
use App\Services\BackupService;
use App\Services\ResultsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class ResultsController extends Controller
{
    public function publicShow(string $slug)
    {
        $election = Election::where('public_slug', $slug)->with('school')->firstOrFail();
        if (!$election->results_published || $election->status !== 'closed') {
            abort(404);
        }
        $results = ResultsService::build($election);
        $turnout = $election->turnout();
        return view('results.public', compact('election', 'results', 'turnout'));
    }

    public function pdf(Election $election)
    {
        ElectionController::authorizeElection($election);
        $results = ResultsService::build($election);
        $turnout = $election->turnout();
        $election->load('school');
        $pdf = Pdf::loadView('pdf.report', compact('election', 'results', 'turnout'))
            ->setPaper('a4', 'portrait');
        AuditService::log('results.pdf_downloaded', 'Downloaded PDF election report', $election->school_id, $election->id);
        return $pdf->download('govote-report-' . $election->public_slug . '.pdf');
    }

    public function exportCsv(Election $election)
    {
        ElectionController::authorizeElection($election);
        $results = ResultsService::build($election);
        $rows = [['Position', 'Candidate', 'Class', 'Votes', 'Percent', 'Winner']];
        foreach ($results as $r) {
            foreach ($r['candidates'] as $c) {
                $rows[] = [$r['title'], $c['name'], $c['class_name'], $c['votes'], $c['percent'], $c['is_winner'] ? 'Yes' : 'No'];
            }
        }
        $csv = '';
        foreach ($rows as $row) {
            $csv .= implode(',', array_map(fn($c) => '"' . str_replace('"', '""', (string) $c) . '"', $row)) . "\n";
        }
        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="results-' . $election->public_slug . '.csv"',
        ]);
    }

    public function backup(Election $election)
    {
        ElectionController::authorizeElection($election, true);
        $backup = BackupService::create($election, auth()->id(), 'Manual backup');
        AuditService::log('election.backup_created', 'Created backup (' . $backup->size_bytes . ' bytes)', $election->school_id, $election->id);
        return back()->with('success', 'Backup created.');
    }

    public function downloadBackup(Election $election, $backupId)
    {
        ElectionController::authorizeElection($election, true);
        $backup = $election->backups()->findOrFail($backupId);
        return response($backup->payload, 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => 'attachment; filename="govote-backup-' . $election->public_slug . '-' . $backup->id . '.json"',
        ]);
    }

    public function restore(Request $request, Election $election)
    {
        ElectionController::authorizeElection($election, true);
        $request->validate(['backup_file' => ['required', 'file', 'max:10240']]);
        $json = file_get_contents($request->file('backup_file')->getRealPath());
        try {
            $counts = BackupService::restore($election, $json);
        } catch (\Throwable $e) {
            return back()->withErrors(['backup_file' => 'Restore failed: ' . $e->getMessage()]);
        }
        AuditService::log('election.backup_restored', "Restored backup: {$counts['positions']} positions, {$counts['voters']} voters, {$counts['votes']} votes", $election->school_id, $election->id);
        return back()->with('success', 'Backup restored.');
    }
}
