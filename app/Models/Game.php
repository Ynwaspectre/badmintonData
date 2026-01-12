<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Game extends Model
{
    use HasFactory;

    protected $table = 'md_matches';

    // Match Status Constants
    const STATUS_COMPLETED = 1; // 正常完赛
    const STATUS_RETIRED = 2;   // 中途退赛
    const STATUS_WALKOVER = 3;  // 赛前退赛 (Walkover)

    protected $fillable = [
        'tournament_id',
        'match_type', // MS, WS, MD, WD, XD
        'round_name',
        'round_depth',
        'duration_minutes',
        'status', // Added status
        'player_a_id',
        'team_a_id',
        'player_b_id',
        'team_b_id',
        'score_a_sets',
        'score_b_sets',
        'winner_side',
        'winner_id',
        'loser_id',
        'retired_side',
        'retired_id'
    ];

   

    public function tournament()
    {
        return $this->belongsTo(Tournament::class);
    }

    public function sets()
    {
        return $this->hasMany(MatchSet::class, 'match_id');
    }

    public function playerA()
    {
        return $this->belongsTo(Player::class, 'player_a_id');
    }

    public function playerB()
    {
        return $this->belongsTo(Player::class, 'player_b_id');
    }

    public function teamA()
    {
        return $this->belongsTo(Team::class, 'team_a_id');
    }

    public function teamB()
    {
        return $this->belongsTo(Team::class, 'team_b_id');
    }
}
