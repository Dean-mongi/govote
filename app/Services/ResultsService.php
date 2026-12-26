<?php
namespace App\Services;

use App\Models\Election;

class ResultsService
{
    /**
     * Build full results structure for an election.
     */
    public static function build(Election $election): array
    {
        $positions = $election->positions()->with('candidates')->get();
        $voteCounts = $election->votes()
            ->selectRaw('position_id, candidate_id, COUNT(*) as total')
            ->groupBy('position_id', 'candidate_id')
            ->get()
            ->groupBy('position_id');

        $out = [];
        foreach ($positions as $position) {
            $counts = $voteCounts->get($position->id, collect())->keyBy('candidate_id');
            $totalVotes = 0;
            $candidates = [];
            foreach ($position->candidates as $candidate) {
                $votes = (int) ($counts->get($candidate->id)->total ?? 0);
                $totalVotes += $votes;
                $candidates[] = [
                    'id' => $candidate->id,
                    'name' => $candidate->name,
                    'class_name' => $candidate->class_name,
                    'slogan' => $candidate->slogan,
                    'photo_url' => $candidate->photoUrl(),
                    'initials' => $candidate->initials(),
                    'votes' => $votes,
                ];
            }
            usort($candidates, fn($a, $b) => $b['votes'] <=> $a['votes']);
            $max = $candidates[0]['votes'] ?? 0;
            $winners = [];
            foreach ($candidates as $i => &$c) {
                $c['percent'] = $totalVotes > 0 ? round($c['votes'] / $totalVotes * 100, 1) : 0.0;
                $c['is_winner'] = $max > 0 && $c['votes'] === $max;
                if ($c['is_winner']) $winners[] = $c['name'];
            }
            unset($c);
            $out[] = [
                'position_id' => $position->id,
                'title' => $position->title,
                'description' => $position->description,
                'total_votes' => $totalVotes,
                'candidates' => $candidates,
                'winners' => $winners,
                'is_tie' => count($winners) > 1,
            ];
        }
        return $out;
    }
}
