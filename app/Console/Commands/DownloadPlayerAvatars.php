<?php

namespace App\Console\Commands;

use App\Models\Player;
use App\Services\FileService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class DownloadPlayerAvatars extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'player:download-avatars 
                            {--force : 是否强制重新下载已存在的本地图片 (仅当数据库中仍是远程链接时有效)}
                            {--limit= : 限制处理数量}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '下载球员头像到本地存储，并更新数据库中的链接';

    /**
     * 文件服务
     *
     * @var FileService
     */
    protected $fileService;

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct(FileService $fileService)
    {
        parent::__construct();
        $this->fileService = $fileService;
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('🚀 开始下载球员头像...');

        // 查询所有头像为远程链接的球员
        $query = Player::where('avatar_url', 'like', 'http%');

        $total = $query->count();
        $this->info("📊 共发现 {$total} 个远程头像需要处理");

        if ($limit = $this->option('limit')) {
            $query->limit($limit);
            $this->info("ℹ️ 限制处理 {$limit} 条");
        }

        $players = $query->get();
        
        // 移除进度条，改用逐行输出以便查看详细信息
        // $bar = $this->output->createProgressBar($players->count());
        // $bar->start();

        $success = 0;
        $fail = 0;

        foreach ($players as $index => $player) {
            try {
                $remoteUrl = $player->getRawOriginal('avatar_url'); // 获取原始值，避开访问器

                // 再次确认是远程链接
                if (!str_starts_with($remoteUrl, 'http')) {
                    $this->line("Skip: SID:{$player->sid} (已经是本地路径)");
                    continue;
                }

                $this->line("[" . ($index + 1) . "/{$players->count()}] 处理 SID:{$player->sid} {$player->name_cn}...");

                // 使用 SID 作为文件名
                $filename = (string)$player->sid;
                
                // 下载图片
                $localPath = $this->fileService->downloadImage(
                    $remoteUrl, 
                    'uploads/players', 
                    $filename
                );

                if ($localPath) {
                    Player::where('id', $player->id)->update(['avatar_url' => $localPath]);
                    $success++;
                    $this->info("  ✓ 成功: {$localPath}");
                } else {
                    $fail++;
                    $this->error("  ✗ 失败: 无法下载 {$remoteUrl}");
                    Log::warning("下载头像失败 SID:{$player->sid} URL:{$remoteUrl}");
                }

            } catch (\Exception $e) {
                $fail++;
                $this->error("  ✗ 异常: " . $e->getMessage());
                Log::error("处理球员头像异常 SID:{$player->sid} - " . $e->getMessage());
            }

            // 稍微暂停一下，避免请求过快
            usleep(100000); // 0.1秒
        }

        $this->newLine();
        $this->info("✅ 处理完成！成功: {$success}, 失败: {$fail}");

        return 0;
    }
}

