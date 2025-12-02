<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class FileService
{
    /**
     * 下载远程图片到本地存储
     *
     * @param string $url 远程图片URL
     * @param string $folder 存储目录 (相对于 public 磁盘)
     * @param string|null $filename 自定义文件名 (不含后缀)，如果为空则自动生成
     * @return string|null 返回相对路径 (例如: /uploads/players/123.jpg)，失败返回 null
     */
    public function downloadImage(string $url, string $folder = 'uploads/images', ?string $filename = null): ?string
    {
        try {
            if (empty($url)) {
                return null;
            }

            // 如果已经是本地路径，直接返回
            if (str_starts_with($url, '/') || str_starts_with($url, 'uploads/')) {
                return $url;
            }

            // 获取文件内容，添加 User-Agent 模拟浏览器
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Referer' => 'https://www.badmintoncn.com/',
            ])->timeout(30)->get($url);

            if (!$response->successful()) {
                Log::warning("图片下载失败: {$url}, 状态码: {$response->status()}");
                return null;
            }

            $fileContent = $response->body();

            // 获取扩展名
            $extension = pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION);
            if (empty($extension)) {
                // 尝试从 Content-Type猜测
                $contentType = $response->header('Content-Type');
                $extension = $this->getExtensionFromMimeType($contentType) ?? 'jpg';
            }

            // 生成文件名
            if ($filename) {
                $name = $filename . '.' . $extension;
            } else {
                $name = Str::random(40) . '.' . $extension;
            }

            // 确保目录存在 (Storage facade 会自动处理，但如果是 public path 需要注意)
            $path = $folder . '/' . $name;

            // 保存文件到 public 磁盘
            Storage::disk('public')->put($path, $fileContent);

            // 返回可访问的相对路径
            return '/storage/' . $path;

        } catch (\Exception $e) {
            Log::error("图片下载异常: {$url} - " . $e->getMessage());
            return null;
        }
    }

    /**
     * 根据 MimeType 获取扩展名
     */
    private function getExtensionFromMimeType($mimeType)
    {
        $map = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
        ];

        return $map[$mimeType] ?? null;
    }
}

