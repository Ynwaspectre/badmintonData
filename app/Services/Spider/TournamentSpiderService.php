<?php

namespace App\Services\Spider;

use App\Models\Tournament;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Services\FileService;

/**
 * 赛事爬虫服务
 */
class TournamentSpiderService
{
    /**
     * 赛事页面URL模板
     */
    private string $tournamentUrlTemplate = 'https://www.badmintoncn.com/tournament.php?tid=';

    /**
     * Cookie存储文件路径
     */
    private string $cookieFile;

    /**
     * 文件服务
     */
    private FileService $fileService;

    /**
     * User-Agent 列表
     */
    private array $userAgents = [
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
    ];

    public function __construct(FileService $fileService)
    {
        $this->cookieFile = storage_path('app/spider_cookies.txt');
        $this->fileService = $fileService;
    }

    /**
     * 获取随机User-Agent
     */
    private function getRandomUserAgent(): string
    {
        return $this->userAgents[array_rand($this->userAgents)];
    }

    /**
     * 抓取单个赛事
     * 
     * @param int $tid 赛事ID
     * @param bool $saveToDb 是否保存到数据库
     * @return array
     */
    public function fetchTournament(int $tid, bool $saveToDb = false): array
    {
        try {
            $url = $this->tournamentUrlTemplate . $tid;
            Log::info('开始抓取赛事信息', ['tid' => $tid, 'url' => $url]);

            // 1. 获取页面内容 (复用BbsSpiderService的逻辑，这里简化为直接Http调用，实际建议提取公共Fetcher)
            $response = Http::withHeaders([
                'User-Agent' => $this->getRandomUserAgent(),
                'Referer' => 'https://www.badmintoncn.com/',
                'Cookie' => file_exists($this->cookieFile) ? trim(file_get_contents($this->cookieFile)) : '',
            ])->timeout(30)->get($url);

            if (!$response->successful()) {
                throw new \Exception("HTTP请求失败，状态码: {$response->status()}");
            }

            $html = $response->body();
            
            // 转换编码
            $html = mb_convert_encoding($html, 'UTF-8', 'GBK');

            if (empty($html)) {
                throw new \Exception('页面内容为空');
            }

            // 2. 解析数据
            $data = $this->parseTournamentHtml($html, $tid);

            // 3. 验证有效性 (比如必须有名字)
            if (empty($data['name'])) {
                // 有些ID可能不存在，或者页面结构不对
                // 如果页面提示"不存在"或类似，返回失败
                if (strpos($html, '没有找到') !== false || strpos($html, '不存在') !== false) {
                    return ['success' => false, 'message' => '赛事不存在'];
                }
                throw new \Exception('解析失败，未找到赛事名称');
            }

            // 4. 下载图片
            if (!empty($data['logo_url']) && $saveToDb) {
                try {
                    $localPath = $this->fileService->downloadImage(
                        $data['logo_url'], 
                        'uploads/tournaments', 
                        (string)$tid
                    );
                    
                    if ($localPath) {
                        $data['logo_url'] = $localPath;
                    }
                } catch (\Exception $e) {
                    Log::warning('赛事图片下载失败', ['tid' => $tid, 'error' => $e->getMessage()]);
                }
            }

            // 5. 保存
            $tournament = null;
            if ($saveToDb) {
                $tournament = Tournament::createOrUpdateByTid($data);
                Log::info('赛事保存成功', ['tid' => $tid, 'id' => $tournament->id]);
            }

            return [
                'success' => true,
                'message' => '抓取成功',
                'data' => $data,
                'tournament' => $tournament
            ];

        } catch (\Exception $e) {
            Log::error('抓取赛事失败', ['tid' => $tid, 'error' => $e->getMessage()]);
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * 解析HTML
     */
    private function parseTournamentHtml(string $html, int $tid): array
    {
        $data = [
            'tid' => $tid,
            'name' => null,
            'logo_url' => null,
            'grade' => null, // 注意：Model里是 grade，之前代码可能是 level
            'start_date' => null,
            'end_date' => null,
            'location' => null,
            'prize_money' => null,
        ];

        // 1. 提取名称
        if (preg_match('/<strong style="font-size:22px;line-height:28px">(.*?)<\/strong>/is', $html, $matches)) {
            $data['name'] = trim($matches[1]);
        } elseif (preg_match('/<title>(.*?) - /is', $html, $matches)) {
            $data['name'] = trim($matches[1]);
        }

        // 2. 提取图片
        if (preg_match('/<img src=\'([^\']+)\' hspace="5" width="100"\/>/is', $html, $matches)) {
            $url = $matches[1];
            if (!str_starts_with($url, 'http')) {
                $url = 'https://www.badmintoncn.com' . $url;
            }
            $data['logo_url'] = $url;
        }

        // 3. 提取级别
        if (preg_match('/赛事级别：([^（<"]+)/u', $html, $matches)) {
            $data['grade'] = trim($matches[1]);
        }

        // 4. 提取奖金
        if (preg_match('/赛事奖金：([^）<"]+)/u', $html, $matches)) {
            // 只保留数字
            $data['prize_money'] = preg_replace('/[^\d]/', '', $matches[1]);
        }

        // 5. 提取时间
        // 格式：2022年 03月08日-03月13日
        if (preg_match('/比赛时间：(\d{4}年\s*\d{1,2}月\d{1,2}日)-(\d{1,2}月\d{1,2}日)/u', $html, $matches)) {
            // Start
            $startStr = str_replace(['年', '月', '日', ' '], ['-', '-', '', ''], $matches[1]);
            // 处理可能的格式问题，如 2022-03-08
            $startDate = date('Y-m-d', strtotime($startStr));
            $data['start_date'] = $startDate;

            // End
            $year = date('Y', strtotime($startDate));
            $endPart = str_replace(['月', '日', ' '], ['-', '', ''], $matches[2]);
            $data['end_date'] = date('Y-m-d', strtotime($year . '-' . $endPart));
        } elseif (preg_match('/比赛时间：(\d{4}年\s*\d{1,2}月\d{1,2}日)/u', $html, $matches)) {
            // 只有开始时间的情况
            $startStr = str_replace(['年', '月', '日', ' '], ['-', '-', '', ''], $matches[1]);
            $data['start_date'] = date('Y-m-d', strtotime($startStr));
            $data['end_date'] = $data['start_date'];
        }

        // 6. 提取地点 (尝试从标题或内容中提取，但HTML中没有明确字段)
        // 可以尝试从名称中提取，或者留空
        if (preg_match('/(德国|全英|中国|马来西亚|印尼|印度|泰国|新加坡|日本|韩国|丹麦|法国)/u', $data['name'] ?? '', $matches)) {
            $data['location'] = $matches[1];
        }

        return $data;
    }

    /**
     * 批量抓取直到没有新数据
     */
    public function fetchUntilNoData(bool $saveToDb = true, int $maxFails = 10, ?callable $callback = null): array
    {
        // 获取数据库最大TID
        $startTid = Tournament::getMaxTid() + 1;
      

        $currentTid = $startTid;
        $consecutiveFails = 0;
        $totalSuccess = 0;
        $totalFail = 0;

        while ($consecutiveFails < $maxFails) {
            $result = $this->fetchTournament($currentTid, $saveToDb);

            if ($result['success']) {
                $totalSuccess++;
                $consecutiveFails = 0; // 重置失败计数
            } else {
                $totalFail++;
                $consecutiveFails++;
            }

            if ($callback) {
                $callback([
                    'tid' => $currentTid,
                    'success' => $result['success'],
                    'name' => $result['data']['name'] ?? 'Unknown',
                    'total_success' => $totalSuccess,
                    'total_fail' => $totalFail,
                    'consecutive_fails' => $consecutiveFails
                ]);
            }

            $currentTid++;
            sleep(1); // 礼貌爬取
        }

        return [
            'success' => true,
            'data' => [
                'start_tid' => $startTid,
                'end_tid' => $currentTid - 1,
                'total' => $totalSuccess + $totalFail,
                'success_count' => $totalSuccess,
                'fail_count' => $totalFail
            ]
        ];
    }
}

