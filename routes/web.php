<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Models\Tournament;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function (Request $request) {
    $query = Tournament::whereHas('matches');

    if ($request->has('tid')) {
        $query->where('tid', $request->tid);
    }

    $tournament = $query->orderBy('start_date', 'asc')->first();

    if (!$tournament) {
        return view('welcome', ['tournament' => null, 'matchesGrouped' => collect([])]);
    }
    
    // 获取比赛数据，按轮次深度排序（决赛在前）
    $matches = $tournament->matches()
        ->with(['playerA', 'playerB', 'teamA.player1', 'teamA.player2', 'teamB.player1', 'teamB.player2', 'sets'])
        ->orderBy('round_depth', 'asc') // 1=Finals
        ->orderBy('match_type', 'asc')
        ->orderBy('id', 'desc')
        ->get()
        ->groupBy('round_name'); // 按轮次分组

    return view('welcome', [
        'tournament' => $tournament,
        'matchesGrouped' => $matches
    ]);
});
