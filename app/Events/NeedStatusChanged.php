<?php
// NeedStatusChanged.php
namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

class NeedStatusChanged
{
    use Dispatchable;

    public $needId;
    public $userId;
    public $status;

    public function __construct($needId, $userId, $status)
    {
        $this->needId = $needId;
        $this->userId = $userId;
        $this->status = $status;
    }
}



