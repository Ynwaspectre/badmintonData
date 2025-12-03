<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MatchSet extends Model
{
    use HasFactory;

    protected $table = 'md_match_sets';
    public $timestamps = false;

    protected $fillable = [
        'match_id',
        'set_order',
        'score_a',
        'score_b',
        'duration_minutes',
        'winner_side',
    ];

    public function match()
    {
        return $this->belongsTo(Match::class);
    }
}
