<?php

namespace App\Http\Controllers\API\PDM;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiFormatResponse;
use App\Models\Product;
use App\Models\ProductAttachment;
use App\Models\ProductImage;
use App\Services\ProductService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class ProductController extends Controller
{
    /**
     * 显示产品列表
     */
    public function index(Request $request)
    {
        $pageSize = $request->input('pageSize', 10);
        $pageNo = $request->input('pageNo', 1);

        $user = auth()->user();
        $user_id = $user->id;
        $query = Product::query();

        $query->with(['createUser', 'category', 'series', 'cover' => function ($query) {
            $query->select('id', 'file_path', 'thumbnail_path_30');
        }]);

        // is_public=1 都可以看 is_public=0 只有user_id 等于$user->id才可以看 根据query筛选

        // 处理查询条件
        $query->where(function ($query1) use ($user_id) {
            $query1->orWhere(function ($query2) use ($user_id) {
                $query2->where('is_public', 0)
                    ->where('user_id', $user_id);
            })
                ->orWhere(function ($query2) {
                    $query2->where('is_public', 1);
                });
        });

        $query->where('enable', 1);

        if ($request->filled('code')) {
            $query->where('code', 'like', "{$request->code}%");
        }
        if ($request->filled('name')) {
            $query->where('name', 'like', "{$request->name}%");
        }

        $list = $query->orderBy('created_at', 'desc')->paginate($pageSize, ['*'], 'page', $pageNo);
        // 遍历分页结果，添加 status_name 字段
        //创建个service 把这里面的封装下
        $pageData = $list->items();
        (new ProductService())->processItems($pageData);
        $total = $list->total();

        return ApiFormatResponse::success('获取成功', compact('pageData', 'total'));
    }


    /**
     * 存储新创建的产品
     */
    public function store(Request $request)
    {
        $user = auth()->user();
        // 定义验证规则
        // image_id 在files表要存在
        $rules = [
            'name' => 'required|max:255',
            'code' => 'required|unique:product_series|max:20',
            'description' => 'nullable|max:255',
            'content' => 'nullable',
            'is_public' => 'boolean',
            'category_id' => 'required',
            'series_id' => 'required'
        ];

        // 定义自定义验证错误消息
        $messages = [
            'name.required' => '名称是必填项。',
            'name.max' => '名称不能超过255个字符。',
            'code.required' => '代码是必填项。',
            'code.unique' => '代码已存在，请使用其他代码。',
            'is_public.boolean' => '公开状态必须是布尔值。',
        ];

        // 执行验证，并传入自定义错误消息
        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return ApiFormatResponse::error($validator->errors()->all());
        }

        //下面代码加到事务里
        try {
            DB::beginTransaction();
            $validatedData = $validator->validated();
            //处理image_list 和 cover_list
            $image_list = $request->input('image_list', []);//产品图片
            $cover_list = $request->input('cover_list', []);//产品主图
            $attachment_list = $request->input('attachment_list', []);
            if (empty($cover_list)) {
                return ApiFormatResponse::error('请上传产品主图');
            }
            $validatedData['image_id'] = $cover_list[0]['id'];
            $validatedData['user_id'] = $user->id;
            // 创建新的产品
            $product = new Product($validatedData);
            $product->save();
            if ($image_list) {
                foreach ($image_list as $image) {
                    //添加到product_im
                    $productImage = new ProductImage;
                    $productImage->product_id = $product->id;
                    $productImage->image_id = $image['id'];
                    $productImage->save();
                }
            }
            if ($attachment_list) {
                foreach ($attachment_list as $attachment) {
                    $productAttachment = new ProductAttachment;
                    $productAttachment->product_id = $product->id;
                    $productAttachment->attachment_id = $attachment['id'];
                    $productAttachment->save();
                }
            }
            //处理规格
            (new ProductService())->processSpecData($product->id, $request->input('spec_data', []));
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return ApiFormatResponse::error($e->getMessage());
        }
        return ApiFormatResponse::success('创建成功', compact('product'));
    }


    /**
     * 更新指定的产品
     */
    public function update(Request $request, $id)
    {
        $user = auth()->user();

        // 定义验证规则
        $rules = [
            'name' => 'sometimes|required|max:255',
            'code' => 'sometimes|required|unique:product_series,code,' . $id . '|max:20',
            'description' => 'sometimes|nullable|max:255',
            'content' => 'sometimes|nullable',
            'is_public' => 'sometimes|boolean',
            'category_id' => 'sometimes|required',
            'series_id' => 'sometimes|required'
        ];

        // 定义自定义验证错误消息
        $messages = [
            'name.required' => '名称是必填项。',
            'name.max' => '名称不能超过255个字符。',
            'code.required' => '代码是必填项。',
            'code.unique' => '代码已存在，请使用其他代码。',
            'is_public.boolean' => '公开状态必须是布尔值。',
        ];

        // 执行验证，并传入自定义错误消息
        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return ApiFormatResponse::error($validator->errors()->all());
        }

        try {
            DB::beginTransaction();
            $product = Product::findOrFail($id); // 确保产品存在

            // 如果当前用户不是产品的所有者，则不允许更新
            if ($product->user_id !== $user->id) {
                return ApiFormatResponse::error('你没有权限更新这个产品');
            }

            $validatedData = $validator->validated();

            // 处理image_list 和 cover_list
            $image_list = $request->input('image_list', []); // 产品图片
            $cover_list = $request->input('cover_list', []); // 产品主图
            $attachment_list = $request->input('attachment_list', []);//附件
            if (empty($cover_list)) {
                return ApiFormatResponse::error('请上传产品主图');
            }
            $validatedData['image_id'] = $cover_list[0]['id'];
            $validatedData['user_id'] = $user->id;

            // 更新产品
            $product->update($validatedData);

            // 删除旧的图片关联
            ProductImage::where('product_id', $product->id)->delete();

            if ($image_list) {
                foreach ($image_list as $image) {
                    // 添加新的图片关联
                    $productImage = new ProductImage;
                    $productImage->product_id = $product->id;
                    $productImage->image_id = $image['id'];
                    $productImage->save();
                }
            }
            ProductAttachment::where('product_id', $product->id)->delete();
            if ($attachment_list) {
                //删除旧的附件
                foreach ($attachment_list as $attachment) {
                    $productAttachment = new ProductAttachment;
                    $productAttachment->product_id = $product->id;
                    $productAttachment->attachment_id = $attachment['id'];
                    $productAttachment->save();
                }
            }

            // 处理规格
            (new ProductService())->processSpecData($product->id, $request->input('spec_data', []));

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return ApiFormatResponse::error($e->getMessage());
        }

        return ApiFormatResponse::success('更新成功', compact('product'));
    }

    /**
     * 删除指定的产品
     */
    public function destroy($id)
    {
        $product = Product::findOrFail($id);
        $product->delete();

        return redirect()->route('products.index')->with('success', 'Product deleted successfully.');
    }


    //获取产品详情
    public function getProductDetail($id)
    {
        $user = auth()->user();
        //只能查看自己创建的 或者 是公开的 不然返回没权限
        try {
            $product = Product::with(['cover', 'createUser'])->where('enable', 1)->findOrFail($id);
        } catch (\Exception $e) {
            return ApiFormatResponse::error('产品不存在');

        }
        if ($user->id != $product->user_id && $product->is_public == 0) {
            return ApiFormatResponse::error('您没有权限修改此产品');
        }
        $product->cover_list = [[
            'id' => $product->cover->id,
            'file_path' => asset(Storage::url($product->cover->file_path)),
            'thumbnail_path' => asset(Storage::url($product->cover->thumbnail_path_30)),
            'original_name' => $product->cover->original_name
        ]];

        //获取产品图片列表
        $productImages = ProductImage::with(['image'])->where('product_id', $product->id)->get();
        $product->image_list = $productImages->map(function ($productImage) {
            return [
                'id' => $productImage->image_id,
                'file_path' => asset(Storage::url($productImage->image->file_path)),
                'thumbnail_path' => asset(Storage::url($productImage->image->thumbnail_path_30)),
                'original_name' => $productImage->image->original_name
            ];
        })->toArray();

        //获取产品附件
        $productAttachments = ProductAttachment::with(['attachment'])->where('product_id', $product->id)->get();
        $product->attachment_list = $productAttachments->map(function ($productAttachment) {
            return [
                'id' => $productAttachment->attachment_id,
                'file_path' => asset(Storage::url($productAttachment->attachment->file_path)),
                'original_name' => $productAttachment->attachment->original_name,
                'extension' => $productAttachment->attachment->extension
            ];
        })->toArray();

        $spec_data = (new ProductService())->getSpecData($product->id);
        $product->spec_data = $spec_data;

        //获取系列的全名称
        $product->series_full_name = (new ProductService())->getSeriesFullName($product->series_id);

        //获取分类的全名称
        $product->category_full_name = (new ProductService())->getCategoryFullName($product->category_id);

        return ApiFormatResponse::success('获取成功', compact('product'));
    }
}
