<?php
namespace App\Services;


use App\Models\File;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

class NeedService {


    public function processItems($items)
    {
        foreach ($items as $need) {
            $need->status_name=$need->status_name;
            // 处理逻辑
            if (isset($need->item_data)) {
                foreach ($need->item_data as $index => $item) {
                    if (isset($item['target_date'])) {
                        $need->item_data[$index]['target_date'] = strtotime($item['target_date']) * 1000;
                    }
                    $item->price = [$item->estimated_price_low, $item->estimated_price_high];
                    //file_ids是逗号分割的
                    $file_ids = $item->file_ids ? explode(',', $item->file_ids) : [];
                    $itemFileList = [];
                    if ($file_ids){
                        $itemFileList = File::whereIn('id', $file_ids)
                            ->select(['id', 'original_name as name', 'file_path as url', 'extension'])
                            ->where('status', 1)
                            ->get();
                        // 对itemFileList的url都处理一下
                        foreach ($itemFileList as $file) {
                            $file->url = asset(Storage::url($file->url));
                        }
                    }
                    $item->itemFileList = $itemFileList;
                }
            }

            $confirmUserNames = User::whereIn('id', $need->needType->confirm_user_ids)->pluck('realname')->toArray();
            $need->confirmUserNames = implode(',',$confirmUserNames);


            $reviewUserNames = User::whereIn('id', $need->needType->review_user_ids)->pluck('realname')->toArray();
            $need->reviewUserNames = implode(',',$reviewUserNames);

            $reviewFileList = [];
            if ($need->review_file_ids) {
                $reviewFileIds = explode(',', $need->review_file_ids);
                $reviewFileList = File::whereIn('id', $reviewFileIds)
                    ->select(['id', 'original_name as name', 'file_path as url', 'extension'])
                    ->where('status', 1)
                    ->get();
                // 对reviewFileList的url都处理一下
                foreach ($reviewFileList as $file) {
                    $file->url = asset(Storage::url($file->url));
                }
            }
            $need->reviewFileList = $reviewFileList;
        }
    }


}
