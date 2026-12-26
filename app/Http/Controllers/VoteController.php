<?php
namespace App\Http\Controllers;

use App\Models\Election;
use App\Models\VoterCode;
use App\Services\CodeService;
use App\Services\VotingService;
use Illuminate\Http\Request;

class VoteController extends Controller
{
    public function entry()
    {
        return view('vote.entry');
    }

    public function verify(Request $request)
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:40']]);
        $code = CodeService::findActiveByPlain($data['code']);
        if (!$code) {
            return back()->withInput()->withErrors(['code' => 'That voting code is invalid, already used, or revoked.']);
        }
        $election = $code->election;
        if ($election->effectiveStatus() !== 'open') {
            return back()->withInput()->withErrors(['code' => 'This election is not currently open for voting.']);
        }
        // Store only the code id in session — never the plaintext
        $request->session()->put('vote_code_id', $code->id);
        $request->session()->put('vote_election_id', $election->id);
        return redirect()->route('vote.ballot');
    }

    public function ballot(Request $request)
    {
        $codeId = $request->session()->get('vote_code_id');
        if (!$codeId) return redirect()->route('vote.entry')->withErrors(['code' => 'Enter your voting code to begin.']);
        $code = VoterCode::find($codeId);
        if (!$code || $code->status !== 'active') {
            $request->session()->forget(['vote_code_id', 'vote_election_id']);
            return redirect()->route('vote.entry')->withErrors(['code' => 'Your voting code is no longer valid.']);
        }
        $election = $code->election()->with(['school', 'positions.candidates'])->first();
        if ($election->effectiveStatus() !== 'open') {
            return redirect()->route('vote.entry')->withErrors(['code' => 'This election is not currently open.']);
        }
        return view('vote.ballot', compact('election'));
    }

    public function review(Request $request)
    {
        $codeId = $request->session()->get('vote_code_id');
        if (!$codeId) return redirect()->route('vote.entry');
        $code = VoterCode::find($codeId);
        if (!$code || $code->status !== 'active') return redirect()->route('vote.entry')->withErrors(['code' => 'Your voting code is no longer valid.']);
        $election = $code->election()->with(['school', 'positions.candidates'])->first();
        $selections = $request->input('selections', []);
        // Validate selections
        $validated = [];
        foreach ($election->positions as $position) {
            $cid = $selections[$position->id] ?? null;
            if ($cid !== null && $cid !== '') {
                if (!$position->candidates->contains('id', (int) $cid)) {
                    return back()->withErrors(['selections' => 'Invalid selection for ' . $position->title . '.']);
                }
                $validated[$position->id] = (int) $cid;
            } elseif (!$election->allow_abstain) {
                return back()->withErrors(['selections' => 'Please select a candidate for ' . $position->title . '.']);
            }
        }
        if (empty($validated)) return back()->withErrors(['selections' => 'Select at least one candidate before continuing.']);
        $request->session()->put('vote_selections', $validated);
        return view('vote.review', compact('election', 'validated'));
    }

    public function submit(Request $request)
    {
        $codeId = $request->session()->get('vote_code_id');
        $selections = $request->session()->get('vote_selections', []);
        if (!$codeId || empty($selections)) return redirect()->route('vote.entry')->withErrors(['code' => 'Your session expired. Please start again.']);
        $code = VoterCode::find($codeId);
        if (!$code) return redirect()->route('vote.entry');
        $election = $code->election;
        $result = VotingService::cast($code, $election, $selections);
        if (!$result['ok']) {
            return redirect()->route('vote.entry')->withErrors(['code' => $result['error']]);
        }
        $request->session()->forget(['vote_code_id', 'vote_election_id', 'vote_selections']);
        $request->session()->put('vote_receipt', [
            'ballot_id' => $result['ballot_id'],
            'election' => $election->title,
            'school' => $election->school->name,
            'time' => now()->toDateTimeString(),
        ]);
        return redirect()->route('vote.receipt');
    }

    public function receipt(Request $request)
    {
        $receipt = $request->session()->get('vote_receipt');
        if (!$receipt) return redirect()->route('vote.entry');
        return view('vote.receipt', compact('receipt'));
    }
}
