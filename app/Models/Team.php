<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Team extends Model
{
    use HasFactory;

    protected $table = 'md_teams';

    protected $fillable = [
        'name',
        'type', // MD, WD, XD
        'player_1_id',
        'player_2_id',
    ];

    public function player1()
    {
        return $this->belongsTo(Player::class, 'player_1_id');
    }

    public function player2()
    {
        return $this->belongsTo(Player::class, 'player_2_id');
    }
}
