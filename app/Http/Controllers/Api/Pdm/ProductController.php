<?php

namespace App\Http\Controllers\API\PDM;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiFormatResponse;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductSeries;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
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

        $query->with(['createUser','category','series']);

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
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return ApiFormatResponse::error($e->getMessage());
        }
        return ApiFormatResponse::success('创建成功', compact('product'));
    }

    /**
     * 显示指定的产品
     */
    public function show($id)
    {
        $product = Product::findOrFail($id); // 获取指定的产品
        return view('products.show', compact('product')); // 渲染产品详情视图
    }

    /**
     * 显示编辑产品表单
     */
    public function edit($id)
    {
        $product = Product::findOrFail($id); // 获取指定的产品
        return view('products.edit', compact('product')); // 渲染编辑产品视图
    }

    /**
     * 更新指定的产品
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|max:255',
            'code' => 'required|unique:products,code,' . $id,
            // 其他字段验证...
        ]);

        $product = Product::findOrFail($id);
        $product->update($request->all());

        return redirect()->route('products.index')->with('success', 'Product updated successfully.');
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
}
