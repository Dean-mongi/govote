<?php
namespace App\Services;

use App\Models\Election;
use App\Models\Voter;
use App\Models\VoterCode;
use Illuminate\Support\Facades\DB;

class CodeService
{
    // Unambiguous alphabet (no 0/O, 1/I/L)
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public static function generatePlain(int $groups = 3, int $len = 4): string
    {
        $out = [];
        for ($g = 0; $g < $groups; $g++) {
            $s = '';
            for ($i = 0; $i < $len; $i++) {
                $s .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
            $out[] = $s;
        }
        return implode('-', $out);
    }

    public static function normalize(string $code): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));
    }

    public static function hash(string $plain, string $salt): string
    {
        return hash('sha256', $salt . '|' . self::normalize($plain));
    }

    /**
     * Issue a fresh active code for a voter. Returns the plaintext code (shown once).
     * Any previous active code for that voter is revoked first.
     */
    public static function issueForVoter(Voter $voter): string
    {
        return DB::transaction(function () use ($voter) {
            VoterCode::where('voter_id', $voter->id)
                ->where('status', 'active')
                ->update(['status' => 'revoked', 'revoked_at' => now()]);

            $plain = self::generatePlain();
            $salt = bin2hex(random_bytes(16));
            VoterCode::create([
                'voter_id' => $voter->id,
                'election_id' => $voter->election_id,
                'code_hash' => self::hash($plain, $salt),
                'code_salt' => $salt,
                'code_hint' => substr(self::normalize($plain), -2),
                'status' => 'active',
            ]);
            return $plain;
        });
    }

    /**
     * Generate codes for all eligible voters of an election that have no active code.
     * Returns array of ['voter' => Voter, 'code' => plaintext].
     */
    public static function issueMissing(Election $election): array
    {
        $issued = [];
        $voters = $election->voters()->where('is_eligible', true)->orderBy('id')->get();
        foreach ($voters as $voter) {
            $hasActive = VoterCode::where('voter_id', $voter->id)->where('status', 'active')->exists();
            if (!$hasActive) {
                $issued[] = ['voter' => $voter, 'code' => self::issueForVoter($voter)];
            }
        }
        return $issued;
    }

    public static function findActiveByPlain(string $plain): ?VoterCode
    {
        $norm = self::normalize($plain);
        if (strlen($norm) < 8) return null;
        // Look up candidates by hint to limit scan, then verify salted hash.
        $hint = substr($norm, -2);
        $candidates = VoterCode::where('status', 'active')->where('code_hint', $hint)->get();
        foreach ($candidates as $c) {
            if (hash_equals($c->code_hash, self::hash($plain, $c->code_salt))) return $c;
        }
        return null;
    }
}
