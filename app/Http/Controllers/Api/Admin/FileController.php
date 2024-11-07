<?php


// app/Http/Controllers/FileController.php
namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiFormatResponse;
use App\Models\File;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Intervention\Image\ImageManagerStatic as Image;


class FileController extends Controller
{
    public function upload(Request $request)
    {
        $messages = [
            'file.required' => '请上传文件',
            'file.file' => '上传的必须是文件',
            'file.mimes' => '只支持 jpeg, png, jpg, gif, pdf, docx, xlsx, txt 格式的文件',
        ];

        $validator = Validator::make($request->all(), [
            'file' => 'required|file|mimes:txt,jpeg,png,jpg,gif,pdf,docx,xlsx',
        ], $messages);

        if ($validator->fails()) {
            return ApiFormatResponse::error($validator->errors()->all());
        }

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            // 生成唯一的文件名
            $filename = date('YmdHis') . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            // 存储文件 加上日期
            $path = $file->storeAs('public/files/' . date('Ymd') . '/', $filename);
            // 获取文件的 MIME 类型
            $mime_type = $file->getMimeType();
            $fileModel = new File();
            $thumbnailPath = 'public/thumbnails/';

            //图片最大2MB  文件最大10MB
            if ($mime_type === 'image/jpeg' || $mime_type === 'image/png' || $mime_type === 'image/gif') {
                if ($file->getSize() > 10 * 1024 * 1024) {
                    return ApiFormatResponse::error('图片最大10MB');
                }
                $qualityArr = [
                    90,
                    70,
                    50,
                    30,
                ];
                foreach ($qualityArr as $quality) {
                    $thumbnail = Image::make($file)->encode('webp', $quality); // 调整尺寸并设置质量为75
                    $thumbnailFilename = pathinfo($filename, PATHINFO_FILENAME) . '_thumbnail_qa' . $quality . '.webp';
                    Storage::put($thumbnailPath . $thumbnailFilename, $thumbnail->__toString());
                    // 保存缩略图路径到数据库
                    $path_property='thumbnail_path_' . $quality;
                    $fileModel->$path_property = $thumbnailPath . $thumbnailFilename;
                }
            } elseif ($mime_type === 'application/pdf' || $mime_type === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' || $mime_type === 'application/vnd.ms-excel') {
                if ($file->getSize() > 20 * 1024 * 1024) {
                    return ApiFormatResponse::error('文件最大20MB');
                }
            }

            $fileModel->user_id = auth()->id(); // 假设用户已经登录
            $fileModel->original_name = $file->getClientOriginalName();
            $fileModel->stored_name = $filename;
            $fileModel->file_path = $path;
            $fileModel->mime_type = $mime_type;
            $fileModel->extension =strtolower($file->getClientOriginalExtension());
            $fileModel->size = $file->getSize();
            $fileModel->upload_time = now();
            $fileModel->status = 1;
            $fileModel->is_image = in_array($mime_type, ['image/jpeg', 'image/png', 'image/gif']) ? 1 : 0;
            $fileModel->save();


            $fileInfo = [
                'id' => $fileModel->id,
                'original_name' => $fileModel->original_name,
                'stored_name' => $fileModel->stored_name,
                'file_path' => asset(Storage::url($fileModel->file_path)),
                'extension' => strtolower($fileModel->extension)
            ];


            return ApiFormatResponse::success('上传成功', compact('fileInfo'));
        }

        return ApiFormatResponse::error('上传失败');
    }


    public function index(Request $request)
    {
        $pageSize = $request->input('pageSize', 10);
        $pageNo = $request->input('pageNo', 1);

        // 构建查询条件
        $query = File::query()->with('upload_user'); // 预加载关联的角色数据

        // 筛选条件
        if ($request->filled('original_name')) {
            $query->where('original_name', 'like', "%{$request->original_name}%");
        }
        if ($request->filled('status')) {
            $query->where('status', '=', $request->status);
        }

        // 分页查询
        $files = $query->orderBy('upload_time', 'desc')
            ->paginate($pageSize, ['*'], 'page', $pageNo);
        $pageData = $files->items();
        $total = $files->total();

        return ApiFormatResponse::success('获取成功', compact('pageData', 'total'));
    }


    //获取我上传的列表 带分页
    public function getUploadedImages(Request $request)
    {
        $user = auth()->user();
        $pageSize = $request->input('pageSize', 24);
        $pageNo = $request->input('pageNo', 1);

        // 构建查询条件
        $query = File::query();
        if ($request->filled('keyword')) {
            $query->where('original_name', 'like', "%{$request->keyword}%");
        }
        $files = $query->where('user_id', $user->id)
            ->where('is_image', 1)
            ->where('status', 1)
            ->orderBy('upload_time', 'desc')
            ->paginate($pageSize, ['*'], 'page', $pageNo);
        $pageData = $files->items();
        //对pageData里每个地址加上域名
        foreach ($pageData as $key => $value) {
            $pageData[$key]['thumbnail_path'] = asset(Storage::url($value['thumbnail_path_30']));
        }
        $total = $files->total();
        //计算页数
        $pageCount = ceil($total / $pageSize);
        return ApiFormatResponse::success('获取成功', compact('pageData', 'total', 'pageCount'));
    }

    public
    function getUploadedAttachments(Request $request)
    {
        $user = auth()->user();
        $pageSize = $request->input('pageSize', 24);
        $pageNo = $request->input('pageNo', 1);

        // 构建查询条件
        $query = File::query();
        if ($request->filled('keyword')) {
            $query->where('original_name', 'like', "%{$request->keyword}%");
        }
        $files = $query->where('user_id', $user->id)
            ->where('is_image', 0)
            ->where('status', 1)
            ->orderBy('upload_time', 'desc')
            ->paginate($pageSize, ['*'], 'page', $pageNo);
        $pageData = $files->items();
        //对pageData里每个地址加上域名
        foreach ($pageData as $key => $value) {
            $pageData[$key]['file_path'] = asset(Storage::url($value['file_path']));
        }
        $total = $files->total();
        //计算页数
        $pageCount = ceil($total / $pageSize);
        return ApiFormatResponse::success('获取成功', compact('pageData', 'total', 'pageCount'));
    }

}
