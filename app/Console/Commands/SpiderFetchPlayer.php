<?php

namespace App\Console\Commands;

use App\Services\Spider\BbsSpiderService;
use Illuminate\Console\Command;

class SpiderFetchPlayer extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'spider:fetch-player 
                            {--max-fails=10 : 连续失败多少次后停止（默认10）}
                            {--cookie= : 设置Cookie字符串}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '智能抓取球员信息：从数据库最大sid+1开始，直到连续失败10次为止';

    /**
     * 爬虫服务
     *
     * @var BbsSpiderService
     */
    private BbsSpiderService $spiderService;

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct(BbsSpiderService $spiderService)
    {
        parent::__construct();
        $this->spiderService = $spiderService;
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $maxFails = (int)$this->option('max-fails');
        $cookie = $this->option('cookie');
        
        // 如果提供了Cookie，先设置
        if ($cookie) {
            $this->spiderService->setCookieString($cookie);
            $this->info("✓ Cookie已设置");
        }

        $this->info("🚀 开始智能抓取球员数据");
        $this->info("📊 策略：从数据库最大sid+1开始，连续失败{$maxFails}次后自动停止");
        $this->info("⏱️  延迟：每次请求间隔1秒");
        $this->info("💾 自动保存到数据库");
        $this->newLine();
        
        // 定义进度回调函数
        $progressCallback = function($progress) {
            if ($progress['success']) {
                $this->line(sprintf(
                    "✓ SID:%d | %s (%s) | 成功:%d 失败:%d",
                    $progress['sid'],
                    $progress['name'],
                    $progress['country'],
                    $progress['total_success'],
                    $progress['total_fail']
                ));
            } else {
                $this->line(sprintf(
                    "✗ SID:%d | 无效或失败 | 连续失败:%d | 成功:%d 失败:%d",
                    $progress['sid'],
                    $progress['consecutive_fails'],
                    $progress['total_success'],
                    $progress['total_fail']
                ));
            }
        };
        
        $result = $this->spiderService->fetchUntilNoPlayer(true, $maxFails, $progressCallback);
        
        if ($result['success']) {
            $this->newLine();
            $this->info("✅ 抓取完成！");
            $this->table(
                ['项目', '数值'],
                [
                    ['起始SID', $result['data']['start_sid']],
                    ['结束SID', $result['data']['end_sid']],
                    ['总计', $result['data']['total']],
                    ['成功', $result['data']['success_count']],
                    ['失败', $result['data']['fail_count']],
                ]
            );
            $this->info("✓ 所有数据已保存到数据库");
        } else {
            $this->error("✗ 抓取失败: " . $result['message']);
            return 1;
        }
        
        return 0;
    }
}
