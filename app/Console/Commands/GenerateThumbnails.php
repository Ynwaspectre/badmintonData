<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image;

class GenerateThumbnails extends Command
{
    protected $signature = 'thumbnails:generate';
    protected $description = 'Generate thumbnails for images in the files table';

    public function handle()
    {
        $files = DB::table('files')
            ->where('is_image', 1)
            ->get();

        foreach ($files as $file) {
            $this->generateThumbnail($file);
        }

        $this->info('Thumbnails generated successfully!');
    }

    protected function generateThumbnail($file)
    {
        $path = Storage::path($file->file_path);
        if (!file_exists($path)) {
            $this->error("File not found: {$path}");
            return;
        }

        try {
            $image = Image::make($path);

            $qualityArr=[
                90,
                70,
                50,
                30,
            ];
            foreach ($qualityArr as  $qa){
                // 不改变尺寸，直接转换为 WebP 格式
                $thumbnailPath = 'thumbnails/' . pathinfo($file->stored_name, PATHINFO_FILENAME).'_thumbnail_qa'.$qa . '.webp';
                //设置4几个质量类别 90 70 50 30
                $thumb = $image->encode('webp', $qa); // 设置质量为 80
                // 保存缩略图到存储
                Storage::put($thumbnailPath, $thumb->__toString());
                DB::table('files')
                    ->where('id', $file->id)
                    ->update(['thumbnail_path_'.$qa => $thumbnailPath]);
            }

        } catch (\Exception $e) {
            $this->error("Failed to generate thumbnail for file {$file->id}: " . $e->getMessage());
        }
    }
}
