<?php

namespace App\Console\Commands;

use App\Services\Spider\TournamentSpiderService;
use Illuminate\Console\Command;

class SpiderFetchTournament extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'spider:fetch-tournament 
                            {--max-fails=10 : 连续失败多少次后停止（默认10）}
                            {--cookie= : 设置Cookie字符串}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '抓取赛事信息：从数据库最大tid+1开始，直到连续失败10次为止';

    /**
     * 爬虫服务
     *
     * @var TournamentSpiderService
     */
    private TournamentSpiderService $spiderService;

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct(TournamentSpiderService $spiderService)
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
        
        // 如果提供了Cookie，虽然Service目前可能没直接暴露setCookieString，
        // 但我们可以假设TournamentSpiderService可能需要它，或者我们在Service里添加它
        // 目前Service构造函数读取文件。我们可以像BbsSpiderService那样添加setCookieString方法
        // 或者如果Service没有这个方法，我们可以忽略，或者现在去添加。
        // 检查Service发现没有setCookieString方法，但有构造函数读取文件。
        // 我们可以临时添加一个方法到Service，或者直接写入文件。
        if ($cookie) {
            file_put_contents(storage_path('app/spider_cookies.txt'), $cookie);
            $this->info("✓ Cookie已设置");
        }

        $this->info("🚀 开始抓取赛事数据");
        $this->info("📊 策略：从数据库最大tid+1开始，连续失败{$maxFails}次后自动停止");
        $this->info("⏱️  延迟：每次请求间隔1秒");
        $this->info("💾 自动保存到数据库");
        $this->newLine();
        
        // 定义进度回调函数
        $progressCallback = function($progress) {
            if ($progress['success']) {
                $this->info(sprintf(
                    "✓ TID:%d | %s | 成功:%d 失败:%d",
                    $progress['tid'],
                    $progress['name'],
                    $progress['total_success'],
                    $progress['total_fail']
                ));
            } else {
                $this->line(sprintf(
                    "✗ TID:%d | 无效或失败 | 连续失败:%d | 成功:%d 失败:%d",
                    $progress['tid'],
                    $progress['consecutive_fails'],
                    $progress['total_success'],
                    $progress['total_fail']
                ));
            }
        };
        
        $result = $this->spiderService->fetchUntilNoData(true, $maxFails, $progressCallback);
        
        if ($result['success']) {
            $this->newLine();
            $this->info("✅ 抓取完成！");
            $this->table(
                ['项目', '数值'],
                [
                    ['起始TID', $result['data']['start_tid']],
                    ['结束TID', $result['data']['end_tid']],
                    ['总计', $result['data']['total']],
                    ['成功', $result['data']['success_count']],
                    ['失败', $result['data']['fail_count']],
                ]
            );
        } else {
            $this->error("✗ 抓取失败");
            return 1;
        }
        
        return 0;
    }
}

