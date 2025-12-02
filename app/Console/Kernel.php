<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Log;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // 每周日凌晨2点执行球员数据爬取任务
        $schedule->command('spider:fetch-player --new --save')
            ->weekly()
            ->sundays()
            ->at('02:00')
            ->timezone('Asia/Shanghai')
            ->withoutOverlapping()
            ->onSuccess(function () {
                Log::info('定时任务：球员数据爬取成功');
            })
            ->onFailure(function () {
                Log::error('定时任务：球员数据爬取失败');
            });

        // 每周一凌晨3点抓取赛事
        $schedule->command('spider:fetch-tournament')
            ->weekly()
            ->mondays()
            ->at('03:00')
            ->timezone('Asia/Shanghai')
            ->withoutOverlapping()
            ->onSuccess(function () {
                Log::info('定时任务：赛事数据爬取成功');
            })
            ->onFailure(function () {
                Log::error('定时任务：赛事数据爬取失败');
            });
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
