<?php
namespace Database\Seeders;

use App\Models\Candidate;
use App\Models\Election;
use App\Models\Position;
use App\Models\School;
use App\Models\User;
use App\Models\Voter;
use App\Models\VoterCode;
use App\Services\CodeService;
use App\Services\VotingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $officer = User::firstOrCreate(['email' => 'officer@mwanza.ac.tz'], [
            'name' => 'Amina Juma', 'password' => Hash::make('Govote2026'), 'role' => 'officer', 'is_active' => true,
        ]);
        $admin = User::firstOrCreate(['email' => 'admin@govote.app'], [
            'name' => 'GoVote Admin', 'password' => Hash::make('Govote2026'), 'role' => 'admin', 'is_active' => true,
        ]);

        $school = School::firstOrCreate(['slug' => 'mwanza-secondary'], [
            'owner_id' => $officer->id, 'name' => 'Mwanza Secondary School', 'motto' => 'Knowledge is power',
            'region' => 'Mwanza', 'logo_text' => 'MSS',
        ]);
        $school->members()->syncWithoutDetaching([$officer->id => ['role' => 'owner']]);

        $election = Election::firstOrCreate(['public_slug' => 'mwanza-2026'], [
            'school_id' => $school->id, 'created_by' => $officer->id,
            'title' => '2026 Student Council Election',
            'description' => 'Annual election for student leadership positions for the 2026 academic year.',
            'status' => 'open', 'starts_at' => now()->subDay(), 'ends_at' => now()->addDays(3),
            'allow_abstain' => true,
        ]);

        if ($election->positions()->count() === 0) {
            $positions = [
                ['Head Prefect', 'Leads the student council and represents students to the school administration.', [
                    ['Amina Juma', 'Form 4A', 'S001', 'Every voice counts', 'I will create a student suggestion box in every block and hold monthly open forums with the head teacher.'],
                    ['Baraka Mwita', 'Form 4B', 'S002', 'Service with integrity', 'My focus is transparent use of student funds and a cleaner, greener campus.'],
                    ['Neema Joseph', 'Form 4C', 'S003', 'Unity in action', 'I will strengthen the debate club and organise inter-class sports every term.'],
                ]],
                ['Vice President', 'Supports the Head Prefect and chairs the discipline committee.', [
                    ['Daniel Mushi', 'Form 3A', 'S010', 'Forward together', 'I will make sure every class has a representative who reports back weekly.'],
                    ['Grace Mwangi', 'Form 3B', 'S011', 'Listen, then lead', 'I will run a peer mentoring programme for new students.'],
                ]],
                ['Sports Captain', 'Organises school teams, tournaments and sports equipment.', [
                    ['Peter Nyerere', 'Form 4A', 'S020', 'Play hard, play fair', 'I will introduce girls\' football and a weekend athletics club.'],
                    ['Zainab Hassan', 'Form 3C', 'S021', 'Sport for all', 'I will ensure every student gets a chance to join at least one team.'],
                ]],
                ['Academic Leader', 'Coordinates study groups and academic competitions.', [
                    ['Samuel Kipara', 'Form 4B', 'S030', 'Excellence is a habit', 'I will set up subject clinics every Wednesday afternoon.'],
                    ['Rehema Said', 'Form 3A', 'S031', 'Learn together, grow together', 'I will organise a science fair and a school quiz league.'],
                ]],
            ];
            foreach ($positions as $i => [$title, $desc, $cands]) {
                $pos = $election->positions()->create(['title' => $title, 'description' => $desc, 'sort_order' => $i + 1, 'max_choices' => 1]);
                foreach ($cands as $j => [$name, $class, $reg, $slogan, $manifesto]) {
                    $pos->candidates()->create([
                        'name' => $name, 'class_name' => $class, 'registration_no' => $reg,
                        'slogan' => $slogan, 'manifesto' => $manifesto, 'sort_order' => $j + 1,
                    ]);
                }
            }
        }

        if ($election->voters()->count() === 0) {
            $names = ['Amina Juma','Baraka Mwita','Neema Joseph','Daniel Mushi','Grace Mwangi','Peter Nyerere','Zainab Hassan','Samuel Kipara','Rehema Said','John Mwita','Fatuma Ally','David Kimaro','Esther Mwita','Hassan Omar','Lucy Mwangi','Michael John','Sarah Mushi','Emmanuel Nyerere','Halima Said','Joseph Kimaro','Mariam Ally','Peter Mwita','Ruth Joseph','Simon Mwangi','Tatu Hassan','Victor Mushi','Winnie Nyerere','Yusuf Said','Zawadi Kimaro','Abel Mwita','Beatrice Joseph','Charles Mwangi','Diana Hassan','Elias Mushi','Flora Nyerere','George Said','Hawa Kimaro','Ibrahim Mwita','Joyce Joseph','Kelvin Mwangi'];
            $classes = ['Form 3A','Form 3B','Form 3C','Form 4A','Form 4B','Form 4C'];
            foreach ($names as $i => $name) {
                $voter = $election->voters()->create([
                    'student_name' => $name, 'class_name' => $classes[$i % count($classes)],
                    'admission_no' => 'S' . str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT), 'is_eligible' => true,
                ]);
                CodeService::issueForVoter($voter);
            }
        }

        // Cast some demo ballots so results are populated
        if ($election->votes()->count() === 0) {
            $positions = $election->positions()->with('candidates')->get();
            $codes = VoterCode::where('election_id', $election->id)->where('status', 'active')->limit(26)->get();
            foreach ($codes as $idx => $code) {
                $selections = [];
                foreach ($positions as $p) {
                    $cands = $p->candidates->values();
                    // Weighted so there are clear winners
                    $pick = $cands[min($idx % 3, $cands->count() - 1)];
                    $selections[$p->id] = $pick->id;
                }
                VotingService::cast($code, $election, $selections);
            }
        }
    }
}
