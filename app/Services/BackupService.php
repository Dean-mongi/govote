<?php
namespace App\Services;

use App\Models\Election;
use App\Models\ElectionBackup;
use Illuminate\Support\Facades\DB;

class BackupService
{
    /**
     * Snapshot an election's configuration, voter roll and ballots into a JSON payload.
     * Codes are stored hashed only — plaintext codes are never recoverable.
     */
    public static function create(Election $election, ?int $userId, ?string $label = null): ElectionBackup
    {
        $payload = [
            'version' => 1,
            'created_at' => now()->toIso8601String(),
            'election' => $election->only(['title', 'description', 'status', 'starts_at', 'ends_at', 'results_published', 'public_slug', 'allow_abstain']),
            'positions' => $election->positions()->with('candidates')->get()->map(fn($p) => [
                'title' => $p->title,
                'description' => $p->description,
                'sort_order' => $p->sort_order,
                'max_choices' => $p->max_choices,
                'candidates' => $p->candidates->map(fn($c) => $c->only(['name', 'class_name', 'registration_no', 'photo_path', 'slogan', 'manifesto', 'sort_order']))->all(),
            ])->all(),
            'voters' => $election->voters()->with('codes')->get()->map(fn($v) => [
                'student_name' => $v->student_name,
                'class_name' => $v->class_name,
                'admission_no' => $v->admission_no,
                'is_eligible' => $v->is_eligible,
                'codes' => $v->codes->map(fn($c) => $c->only(['code_hash', 'code_salt', 'code_hint', 'status', 'used_at', 'revoked_at']))->all(),
            ])->all(),
            'votes' => $election->votes()->get()->map(fn($v) => $v->only(['position_id', 'candidate_id', 'ballot_id', 'created_at']))->all(),
        ];
        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        return ElectionBackup::create([
            'election_id' => $election->id,
            'created_by' => $userId,
            'label' => $label,
            'payload' => $json,
            'size_bytes' => strlen($json),
            'created_at' => now(),
        ]);
    }

    /**
     * Restore an election from a backup payload. Replaces positions, candidates,
     * voters, codes and votes for the election. Returns counts restored.
     */
    public static function restore(Election $election, string $json): array
    {
        $data = json_decode($json, true);
        if (!is_array($data) || ($data['version'] ?? null) !== 1) {
            throw new \RuntimeException('Invalid backup file.');
        }
        return DB::transaction(function () use ($election, $data) {
            // Clear existing structure
            $election->votes()->delete();
            $election->voterCodes()->delete();
            $election->voters()->delete();
            foreach ($election->positions as $p) {
                $p->candidates()->delete();
                $p->delete();
            }

            $positionMap = [];
            foreach ($data['positions'] ?? [] as $p) {
                $pos = $election->positions()->create([
                    'title' => $p['title'],
                    'description' => $p['description'] ?? null,
                    'sort_order' => $p['sort_order'] ?? 0,
                    'max_choices' => $p['max_choices'] ?? 1,
                ]);
                $candidateMap = [];
                foreach ($p['candidates'] ?? [] as $c) {
                    $cand = $pos->candidates()->create([
                        'name' => $c['name'],
                        'class_name' => $c['class_name'] ?? null,
                        'registration_no' => $c['registration_no'] ?? null,
                        'photo_path' => $c['photo_path'] ?? null,
                        'slogan' => $c['slogan'] ?? null,
                        'manifesto' => $c['manifesto'] ?? null,
                        'sort_order' => $c['sort_order'] ?? 0,
                    ]);
                    $candidateMap[$c['name']] = $cand->id;
                }
                $positionMap[$p['title']] = ['id' => $pos->id, 'candidates' => $candidateMap];
            }

            $voterCount = 0;
            foreach ($data['voters'] ?? [] as $v) {
                $voter = $election->voters()->create([
                    'student_name' => $v['student_name'],
                    'class_name' => $v['class_name'] ?? null,
                    'admission_no' => $v['admission_no'] ?? null,
                    'is_eligible' => $v['is_eligible'] ?? true,
                ]);
                foreach ($v['codes'] ?? [] as $c) {
                    $voter->codes()->create([
                        'election_id' => $election->id,
                        'code_hash' => $c['code_hash'],
                        'code_salt' => $c['code_salt'],
                        'code_hint' => $c['code_hint'],
                        'status' => $c['status'],
                        'used_at' => $c['used_at'] ?? null,
                        'revoked_at' => $c['revoked_at'] ?? null,
                    ]);
                }
                $voterCount++;
            }

            $voteCount = 0;
            foreach ($data['votes'] ?? [] as $v) {
                // Map by position/candidate id if still valid, else skip
                if (DB::table('positions')->where('id', $v['position_id'])->where('election_id', $election->id)->exists()
                    && DB::table('candidates')->where('id', $v['candidate_id'])->exists()) {
                    DB::table('votes')->insert([
                        'election_id' => $election->id,
                        'position_id' => $v['position_id'],
                        'candidate_id' => $v['candidate_id'],
                        'ballot_id' => $v['ballot_id'],
                        'created_at' => $v['created_at'],
                    ]);
                    $voteCount++;
                }
            }

            return ['positions' => count($positionMap), 'voters' => $voterCount, 'votes' => $voteCount];
        });
    }
}
