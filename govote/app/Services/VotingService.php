<?php
namespace App\Services;

use App\Models\Election;
use App\Models\Position;
use App\Models\Vote;
use App\Models\VoterCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VotingService
{
    /**
     * Cast an anonymous ballot. The credential is redeemed and the ballot is
     * written in ONE transaction; the ballot carries no link to the voter.
     *
     * @param array<int,int|null> $selections position_id => candidate_id|null
     * @return array{ok:bool, ballot_id?:string, error?:string}
     */
    public static function cast(VoterCode $code, Election $election, array $selections): array
    {
        return DB::transaction(function () use ($code, $election, $selections) {
            // Lock the credential row so two concurrent submissions cannot both redeem it.
            $locked = VoterCode::where('id', $code->id)->lockForUpdate()->first();
            if (!$locked || $locked->status !== 'active') {
                return ['ok' => false, 'error' => 'This voting code has already been used or revoked.'];
            }
            if ($election->effectiveStatus() !== 'open') {
                return ['ok' => false, 'error' => 'This election is not currently open for voting.'];
            }

            $positions = $election->positions()->with('candidates')->get();
            if ($positions->isEmpty()) {
                return ['ok' => false, 'error' => 'This election has no positions configured.'];
            }

            $ballotId = (string) Str::uuid();
            $now = now();
            $rows = [];

            foreach ($positions as $position) {
                $candidateId = $selections[$position->id] ?? null;
                if ($candidateId === null || $candidateId === '') {
                    if (!$election->allow_abstain) {
                        return ['ok' => false, 'error' => 'Please select a candidate for ' . $position->title . '.'];
                    }
                    continue;
                }
                $candidateId = (int) $candidateId;
                $valid = $position->candidates->contains('id', $candidateId);
                if (!$valid) {
                    return ['ok' => false, 'error' => 'Invalid selection for ' . $position->title . '.'];
                }
                $rows[] = [
                    'election_id' => $election->id,
                    'position_id' => $position->id,
                    'candidate_id' => $candidateId,
                    'ballot_id' => $ballotId,
                    'created_at' => $now,
                ];
            }

            if (empty($rows)) {
                return ['ok' => false, 'error' => 'Your ballot is empty. Select at least one candidate.'];
            }

            Vote::insert($rows);

            $locked->status = 'used';
            $locked->used_at = $now;
            $locked->save();

            return ['ok' => true, 'ballot_id' => $ballotId];
        });
    }
}
