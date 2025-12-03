<?php

namespace App\Services\Spider;

use App\Models\Tournament;
use App\Services\FileService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Models\Match;
use App\Models\MatchSet;
use App\Models\Player;
use App\Models\Team;

class TournamentSpiderService
{
    protected $baseUrl = 'https://www.badmintoncn.com/tournament.php';
    protected $cookie = '';
    protected $fileService;
    protected $cookieFile;

    public function __construct(FileService $fileService)
    {
        $this->fileService = $fileService;
        $this->cookieFile = storage_path('app/spider_cookies.txt');
        $this->loadCookieFromFile();
    }

    protected function loadCookieFromFile()
    {
        if (file_exists($this->cookieFile)) {
            $this->cookie = trim(file_get_contents($this->cookieFile));
        }
    }

    public function setCookie(string $cookie)
    {
        $this->cookie = $cookie;
    }

    public function fetchUntilNoData(int $startTid = 0, int $maxFails = 5)
    {
        $tid = $startTid ?: (Tournament::getMaxTid() + 1);
        $failCount = 0;

        while ($failCount < $maxFails) {
            Log::info("Fetching Tournament TID: {$tid}");
            $success = $this->fetchTournament($tid);

            if ($success) {
                $failCount = 0;
            } else {
                $failCount++;
                Log::warning("Failed to fetch TID: {$tid}. Fail count: {$failCount}");
            }
            
            $tid++;
            sleep(1); // Avoid rate limiting
        }
    }

    public function fetchTournament(int $tid): bool
    {
        $url = $this->baseUrl . '?tid=' . $tid;
        
        try {
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Cookie' => $this->cookie,
                'Referer' => 'https://www.badmintoncn.com/',
            ])->timeout(30)->get($url);

            if (!$response->successful()) {
                return false;
            }

            $html = mb_convert_encoding($response->body(), 'UTF-8', 'GBK');
            
            if (strpos($html, '没有找到相关赛事') !== false || strpos($html, '赛事不存在') !== false) {
                return false;
            }

            $data = $this->parseTournamentHtml($html);
            if (!$data) {
                return false;
            }
            
            $data['tid'] = $tid;

            if (!empty($data['logo_url'])) {
                $localPath = $this->fileService->downloadImage($data['logo_url'], 'uploads/tournaments');
                if ($localPath) {
                    $data['logo_url'] = $localPath;
                }
            }

            Tournament::createOrUpdateByTid($data);
            return true;

        } catch (\Exception $e) {
            Log::error("Spider Exception (TID: $tid): " . $e->getMessage());
            return false;
        }
    }

    public function fetchMatches(Tournament $tournament)
    {
        if (!$tournament->start_date || !$tournament->end_date) {
            Log::warning("Tournament {$tournament->id} missing dates, skipping matches.");
            return;
        }

        $startDate = Carbon::parse($tournament->start_date);
        $endDate = Carbon::parse($tournament->end_date);
        $currentDate = $endDate->copy();
        $depth = 1; // Assuming last day is finals (depth 1)

        Log::info("Starting match fetch for Tournament {$tournament->name} (ID: {$tournament->id})");

        while ($currentDate->gte($startDate)) {
            $dateStr = $currentDate->format('Y-m-d');
            $this->fetchMatchDay($tournament, $dateStr, $depth);

            $currentDate->subDay();
            $depth++;
        }
    }

    protected function fetchMatchDay(Tournament $tournament, string $date, int $depth)
    {
        $url = "https://www.badmintoncn.com/tournament_match.php?tid={$tournament->tid}&date={$date}";
        
        try {
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Cookie' => $this->cookie,
                'Referer' => "https://www.badmintoncn.com/tournament.php?tid={$tournament->tid}",
            ])->timeout(30)->get($url);

            if ($response->successful()) {
                $html = mb_convert_encoding($response->body(), 'UTF-8', 'GBK');
                $this->parseMatchHtml($html, $tournament, $date, $depth);
            } else {
                Log::warning("Failed to fetch matches for {$date}: Status {$response->status()}");
            }
        } catch (\Exception $e) {
            Log::error("Exception fetching matches for {$date}: " . $e->getMessage());
        }
    }

    protected function parseMatchHtml(string $html, Tournament $tournament, string $date, int $depth)
    {
        preg_match_all('/<tr[^>]*id="m(\d+)"[^>]*>(.*?)<\/tr>/s', $html, $matches);
        
        if (empty($matches[0])) {
            return;
        }

        foreach ($matches[2] as $index => $rowHtml) {
            try {
                $this->processMatchRow($rowHtml, $tournament, $date, $depth);
            } catch (\Exception $e) {
                Log::error("Error processing match row: " . $e->getMessage());
            }
        }
    }

    protected function processMatchRow(string $html, Tournament $tournament, string $date, int $depth)
    {
        // 1. Parse Type and Round
        preg_match('/<strong>(.*?)<\/strong>/', $html, $typeMatch);
        preg_match('/<span[^>]*>\s*(.*?)\s*<\/span>/s', $html, $roundMatch);
        
        $typeCn = $typeMatch[1] ?? '';
        $roundName = trim(strip_tags($roundMatch[1] ?? ''));
        
        $typeMap = [
            '男单' => 'MS', '女单' => 'WS', 
            '男双' => 'MD', '女双' => 'WD', '混双' => 'XD'
        ];
        $matchType = $typeMap[$typeCn] ?? null;
        
        if (!$matchType) {
            return;
        }

        // 2. Parse Players
        $parts = explode('player_all_div_l', $html);
        if (count($parts) < 2) {
            return;
        }
        
        $subParts = explode('player_all_div_r', $parts[1]);
        $leftHtml = $subParts[0]; // 左边 (A)
        $rightHtml = isset($subParts[1]) ? $subParts[1] : ''; // 右边 (B)

        $playersA = $this->extractPlayersFromDiv($leftHtml);
        $playersB = $this->extractPlayersFromDiv($rightHtml);

        if (empty($playersA) || empty($playersB)) {
            return;
        }

        // 3. Parse Score & Duration
        preg_match('/<strong style="font-size:20px">\s*(\d+)\s*-\s*(\d+)\s*<\/strong>/', $html, $scoreMatch);
        if (empty($scoreMatch)) {
            $scoreASets = 0;
            $scoreBSets = 0;
        } else {
            $scoreASets = (int)$scoreMatch[1];
            $scoreBSets = (int)$scoreMatch[2];
        }

        preg_match('/<img[^>]*time4.png[^>]*>(\d+)m/', $html, $durationMatch);
        $durationMinutes = isset($durationMatch[1]) ? (int)$durationMatch[1] : null;

        // 4. Retired / Walkover
        preg_match('/Retired/i', $html, $retiredMatch);
        $isRetired = !empty($retiredMatch);
        
        preg_match('/Walkover/i', $html, $walkoverMatch);
        $isWalkover = !empty($walkoverMatch);

        // 5. Resolve Entrants
        $entrantA = $this->resolveEntrant($playersA, $matchType);
        $entrantB = $this->resolveEntrant($playersB, $matchType);

        if (!$entrantA || !$entrantB) {
            return;
        }

        // 6. Determine Winner
        $winnerSide = null;
        $winnerId = null;
        $loserId = null;
        $retiredSide = null;
        $retiredId = null;

        if ($scoreASets > $scoreBSets) {
            $winnerSide = 'A';
            $winnerId = $entrantA['id'];
            $loserId = $entrantB['id'];
            if ($isRetired) {
                $retiredSide = 'B';
                $retiredId = $entrantB['id'];
            }
        } elseif ($scoreBSets > $scoreASets) {
            $winnerSide = 'B';
            $winnerId = $entrantB['id'];
            $loserId = $entrantA['id'];
            if ($isRetired) {
                $retiredSide = 'A';
                $retiredId = $entrantA['id'];
            }
        } elseif ($isWalkover) {
            if (strpos($leftHtml, 'green.png') !== false) {
                $winnerSide = 'A';
                $winnerId = $entrantA['id'];
                $loserId = $entrantB['id'];
                $retiredSide = 'B'; 
                $retiredId = $entrantB['id'];
            } elseif (strpos($rightHtml, 'green.png') !== false) {
                $winnerSide = 'B';
                $winnerId = $entrantB['id'];
                $loserId = $entrantA['id'];
                $retiredSide = 'A';
                $retiredId = $entrantA['id'];
            }
        }

        // 7. Save Match
        $attributes = [
            'tournament_id' => $tournament->id,
            'match_type' => $matchType,
            'round_name' => $roundName,
        ];

        if ($matchType == 'MS' || $matchType == 'WS') {
            $attributes['player_a_id'] = $entrantA['id'];
            $attributes['player_b_id'] = $entrantB['id'];
        } else {
            $attributes['team_a_id'] = $entrantA['id'];
            $attributes['team_b_id'] = $entrantB['id'];
        }

        $values = [
            'round_depth' => $depth,
            'duration_minutes' => $durationMinutes,
            'score_a_sets' => $scoreASets,
            'score_b_sets' => $scoreBSets,
            'winner_side' => $winnerSide,
            'winner_id' => $winnerId,
            'loser_id' => $loserId,
            'retired_side' => $retiredSide,
            'retired_id' => $retiredId,
            'start_date' => $date,
            'end_date' => $date,
        ];

        $match = Match::updateOrCreate($attributes, $values);
        Log::info("Saved Match: {$matchType} - {$roundName} - ID: {$match->id}");

        // 8. Parse and Save Sets
        preg_match('/<div style="color:#999;margin-top:5px">\s*([\d\-\,\s]+)\s*(?:Retired|Walkover)?<\/div>/', $html, $setsMatch);
        if (!empty($setsMatch[1])) {
            $setsStr = $setsMatch[1];
            $sets = explode(',', $setsStr);
            
            $match->sets()->delete();

            foreach ($sets as $index => $setScore) {
                $setScore = trim($setScore);
                if (strpos($setScore, '-') !== false) {
                    [$scoreA, $scoreB] = explode('-', $setScore);
                    $scoreA = (int)$scoreA;
                    $scoreB = (int)$scoreB;
                    
                    $setWinner = null;
                    if ($scoreA > $scoreB) $setWinner = 'A';
                    if ($scoreB > $scoreA) $setWinner = 'B';

                    MatchSet::create([
                        'match_id' => $match->id,
                        'set_order' => $index + 1,
                        'score_a' => $scoreA,
                        'score_b' => $scoreB,
                        'winner_side' => $setWinner,
                    ]);
                }
            }
        }
    }

    private function extractPlayersFromDiv(string $html)
    {
        preg_match_all('/sid=(\d+)/i', $html, $matches);
        
        $sids = array_unique($matches[1] ?? []);
        $players = [];
        
        foreach ($sids as $sid) {
            $name = "Player {$sid}";
            
            if (preg_match("/sid={$sid}[^>]*>(?:<[^>]+>)*\s*([^<]+?)\s*<\/a>/iu", $html, $nameMatch)) {
                $rawName = trim($nameMatch[1]);
                $cleanName = preg_replace('/^[\(\[]\d+[\)\]]\s*/', '', $rawName);
                if (!empty($cleanName)) {
                    $name = $cleanName;
                }
            }
            
            $players[] = [
                'sid' => $sid,
                'name' => $name
            ];
        }
        
        return $players;
    }

    private function resolveEntrant(array $playerDataList, string $matchType)
    {
        if (empty($playerDataList)) return null;

        // 1. Ensure Players Exist
        $playerIds = [];
        foreach ($playerDataList as $pData) {
            $player = Player::firstOrCreate(
                ['sid' => $pData['sid']],
                [
                    'name_cn' => $pData['name'],
                    'name_en' => $pData['name'], 
                    'gender' => 'M', 
                    'country_code' => 'CHN', 
                    'handedness' => 'RIGHT'
                ]
            );
            $playerIds[] = $player->id;
        }

        // Single Match
        if ($matchType == 'MS' || $matchType == 'WS') {
            return ['id' => $playerIds[0]];
        }

        // Double Match
        if (count($playerIds) < 2) return null;
        
        $id1 = $playerIds[0];
        $id2 = $playerIds[1];
        
        $p1Id = $id1 < $id2 ? $id1 : $id2;
        $p2Id = $id1 < $id2 ? $id2 : $id1;

        $team = Team::firstOrCreate(
            [
                'player_1_id' => $p1Id,
                'player_2_id' => $p2Id,
            ],
            [
                'type' => $matchType,
                'country_code' => 'UNK',
                'name' => null
            ]
        );

        return ['id' => $team->id];
    }

    protected function parseTournamentHtml(string $html)
    {
        $data = [];
        
        if (preg_match('/<strong style="font-size:22px;line-height:28px">(.*?)<\/strong>/is', $html, $matches)) {
            $data['name'] = trim($matches[1]);
        }

        if (preg_match('/<img src=\'([^\']+)\' hspace="5" width="100"\/>/is', $html, $matches)) {
            $url = $matches[1];
            if (!str_starts_with($url, 'http')) {
                $url = 'https://www.badmintoncn.com' . $url;
            }
            $data['logo_url'] = $url;
        }

        if (preg_match('/赛事级别：([^（<"]+)/u', $html, $matches)) {
            $data['grade'] = trim($matches[1]);
        }

        if (preg_match('/赛事奖金：([^）<"]+)/u', $html, $matches)) {
            $data['prize_money'] = preg_replace('/[^\d]/', '', $matches[1]);
        }

        if (preg_match('/比赛时间：(\d{4}年\s*\d{1,2}月\d{1,2}日)-(\d{1,2}月\d{1,2}日)/u', $html, $matches)) {
            $startStr = str_replace(['年', '月', '日', ' '], ['-', '-', '', ''], $matches[1]);
            $data['start_date'] = date('Y-m-d', strtotime($startStr));
            $year = date('Y', strtotime($data['start_date']));
            $endPart = str_replace(['月', '日', ' '], ['-', '', ''], $matches[2]);
            $data['end_date'] = date('Y-m-d', strtotime($year . '-' . $endPart));
        } elseif (preg_match('/比赛时间：(\d{4}年\s*\d{1,2}月\d{1,2}日)/u', $html, $matches)) {
            $startStr = str_replace(['年', '月', '日', ' '], ['-', '-', '', ''], $matches[1]);
            $data['start_date'] = date('Y-m-d', strtotime($startStr));
            $data['end_date'] = $data['start_date'];
        }

        if (preg_match('/(德国|全英|中国|马来西亚|印尼|印度|泰国|新加坡|日本|韩国|丹麦|法国)/u', $data['name'] ?? '', $matches)) {
            $data['location'] = $matches[1];
        }

        return $data;
    }
    
    private function parseDate(string $dateStr): ?string
    {
        return null;
    }
}
