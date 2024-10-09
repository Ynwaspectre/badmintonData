<?php
namespace App\Listeners;

use App\Models\NeedLog;
use Illuminate\Contracts\Queue\ShouldQueue;

class LogNeedStatusChange implements ShouldQueue
{
    public function handle($event)
    {
        NeedLog::create([
            'need_id' => $event->needId,
            'user_id' => $event->userId,
            'status' => $event->status
        ]);
    }
}
