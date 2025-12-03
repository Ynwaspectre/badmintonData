<?php

namespace App\Console\Commands;

use App\Models\Tournament;
use App\Services\Spider\TournamentSpiderService;
use Illuminate\Console\Command;

class SpiderFetchMatches extends Command
{
    protected $signature = 'spider:fetch-matches {tid?} {--cookie=}';
    protected $description = 'Fetch match data for tournaments';

    protected $spider;

    public function __construct(TournamentSpiderService $spider)
    {
        parent::__construct();
        $this->spider = $spider;
    }

    public function handle()
    {
        $tid = $this->argument('tid');
        $cookie = $this->option('cookie');

        if ($cookie) {
            $this->spider->setCookie($cookie);
        }

        if ($tid) {
            $tournaments = Tournament::where('tid', $tid)->get();
        } else {
            // Fetch all tournaments that have start/end dates
            $tournaments = Tournament::whereNotNull('start_date')
                ->whereNotNull('end_date')
                ->orderBy('start_date', 'desc')
                ->get();
        }

        $this->info("Found " . $tournaments->count() . " tournaments to process.");

        foreach ($tournaments as $tournament) {
            $this->info("Processing Tournament: {$tournament->name}");
            try {
                $this->spider->fetchMatches($tournament);
            } catch (\Exception $e) {
                $this->error("Error processing tournament {$tournament->id}: " . $e->getMessage());
                $this->error($e->getTraceAsString());
            }
        }

        return 0;
    }
}
