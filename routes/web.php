<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CandidateController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ElectionController;
use App\Http\Controllers\PositionController;
use App\Http\Controllers\ResultsController;
use App\Http\Controllers\SchoolController;
use App\Http\Controllers\VoteController;
use App\Http\Controllers\VoterController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn() => view('home'))->name('home');

// Auth
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::get('/signup', [AuthController::class, 'showSignup'])->name('signup');
Route::post('/signup', [AuthController::class, 'signup'])->middleware('throttle:10,1');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Public voting
Route::get('/vote', [VoteController::class, 'entry'])->name('vote.entry');
Route::post('/vote/verify', [VoteController::class, 'verify'])->middleware('throttle:20,1')->name('vote.verify');
Route::get('/vote/ballot', [VoteController::class, 'ballot'])->name('vote.ballot');
Route::post('/vote/review', [VoteController::class, 'review'])->name('vote.review');
Route::post('/vote/submit', [VoteController::class, 'submit'])->name('vote.submit');
Route::get('/vote/receipt', [VoteController::class, 'receipt'])->name('vote.receipt');

// Public results
Route::get('/results/{slug}', [ResultsController::class, 'publicShow'])->name('results.public');

// Authenticated
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/schools', [DashboardController::class, 'storeSchool'])->name('schools.store');

    Route::get('/schools/{school}', [SchoolController::class, 'show'])->name('schools.show');
    Route::put('/schools/{school}', [SchoolController::class, 'update'])->name('schools.update');
    Route::post('/schools/{school}/elections', [SchoolController::class, 'storeElection'])->name('schools.elections.store');
    Route::post('/schools/{school}/members', [SchoolController::class, 'addMember'])->name('schools.members.store');
    Route::delete('/schools/{school}/members/{user}', [SchoolController::class, 'removeMember'])->name('schools.members.destroy');

    Route::get('/elections/{election}', [ElectionController::class, 'show'])->name('elections.show');
    Route::put('/elections/{election}', [ElectionController::class, 'update'])->name('elections.update');
    Route::post('/elections/{election}/open', [ElectionController::class, 'open'])->name('elections.open');
    Route::post('/elections/{election}/close', [ElectionController::class, 'close'])->name('elections.close');
    Route::post('/elections/{election}/publish', [ElectionController::class, 'publish'])->name('elections.publish');
    Route::post('/elections/{election}/unpublish', [ElectionController::class, 'unpublish'])->name('elections.unpublish');
    Route::get('/elections/{election}/preview', [ElectionController::class, 'preview'])->name('elections.preview');
    Route::delete('/elections/{election}', [ElectionController::class, 'destroy'])->name('elections.destroy');

    Route::post('/elections/{election}/positions', [PositionController::class, 'store'])->name('positions.store');
    Route::put('/positions/{position}', [PositionController::class, 'update'])->name('positions.update');
    Route::delete('/positions/{position}', [PositionController::class, 'destroy'])->name('positions.destroy');

    Route::post('/positions/{position}/candidates', [CandidateController::class, 'store'])->name('candidates.store');
    Route::put('/candidates/{candidate}', [CandidateController::class, 'update'])->name('candidates.update');
    Route::delete('/candidates/{candidate}', [CandidateController::class, 'destroy'])->name('candidates.destroy');

    Route::post('/elections/{election}/voters', [VoterController::class, 'store'])->name('voters.store');
    Route::post('/elections/{election}/voters/import', [VoterController::class, 'import'])->name('voters.import');
    Route::post('/elections/{election}/codes/generate', [VoterController::class, 'generateCodes'])->name('codes.generate');
    Route::get('/elections/{election}/slips', [VoterController::class, 'slips'])->name('elections.slips');
    Route::get('/elections/{election}/codes/export', [VoterController::class, 'exportCodesCsv'])->name('codes.export');
    Route::post('/voters/{voter}/toggle', [VoterController::class, 'toggleEligibility'])->name('voters.toggle');
    Route::delete('/voters/{voter}', [VoterController::class, 'destroy'])->name('voters.destroy');
    Route::post('/voters/{voter}/regenerate', [VoterController::class, 'regenerateCode'])->name('voters.regenerate');
    Route::post('/voters/{voter}/revoke', [VoterController::class, 'revokeCode'])->name('voters.revoke');

    Route::get('/elections/{election}/report.pdf', [ResultsController::class, 'pdf'])->name('results.pdf');
    Route::get('/elections/{election}/results.csv', [ResultsController::class, 'exportCsv'])->name('results.csv');
    Route::post('/elections/{election}/backup', [ResultsController::class, 'backup'])->name('elections.backup');
    Route::get('/elections/{election}/backup/{backup}', [ResultsController::class, 'downloadBackup'])->name('elections.backup.download');
    Route::post('/elections/{election}/restore', [ResultsController::class, 'restore'])->name('elections.restore');

    Route::get('/admin', [AdminController::class, 'index'])->name('admin.index');
    Route::post('/admin/users/{user}/toggle', [AdminController::class, 'toggleUser'])->name('admin.users.toggle');
    Route::post('/admin/users/{user}/role', [AdminController::class, 'setRole'])->name('admin.users.role');
});
