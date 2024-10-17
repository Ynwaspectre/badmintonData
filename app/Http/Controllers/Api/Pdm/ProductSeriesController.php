<?php

namespace App\Http\Controllers\Api\PDM;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiFormatResponse;
use App\Models\ProductSeries;
use App\Support\TreeBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;


class ProductSeriesController extends Controller
{
    //
    public function index()
    {
        $query = ProductSeries::query();
        $query
            ->orderBy('order');
        $list = $query->get();
        Log::info(json_encode($list));

        $productSeries = TreeBuilder::buildTree($list);
        return ApiFormatResponse::success('获取成功', compact('productSeries', 'list'));

    }


    public function store(Request $request)
    {
        // 定义验证规则
        $rules = [
            'name' => 'required|max:255',
            'code' => 'required|unique:product_series|max:20',
            'parent_id' => 'nullable|integer',
            'description' => 'nullable|max:255',
            'enable' => 'boolean',
            'order' => 'nullable|integer',
        ];

        // 定义自定义验证错误消息
        $messages = [
            'name.required' => '名称是必填项。',
            'name.max' => '名称不能超过255个字符。',
            'code.required' => '代码是必填项。',
            'code.unique' => '代码已存在，请使用其他代码。',
            'code.max' => '代码不能超过20个字符。',
            'description.max' => '描述不能超过255个字符。',
            'enable.boolean' => '启用状态必须是布尔值。',
            'order.integer' => '排序必须是整数。',
        ];

        // 执行验证，并传入自定义错误消息
        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return ApiFormatResponse::error($validator->errors()->all());
        }

        $validatedData = $validator->validated();

        // 如果 parent_id 没有提供，设置为 0
        if (empty($validatedData['parent_id'])) {
            $validatedData['parent_id'] = 0;
        } else {
            $validatedData['code'] = $request->input('codePrefix') . '-' . $validatedData['code'];
        }
        // 创建新的产品系列
        $productSeries = new ProductSeries($validatedData);
        $productSeries->save();

        return ApiFormatResponse::success('创建成功', compact('productSeries'));
    }


    public function update(Request $request, $id)
    {
        // 定义验证规则
        $rules = [
            'name' => 'sometimes|required|max:255',
            'description' => 'sometimes|nullable|max:255',
            'enable' => 'sometimes|boolean',
            'order' => 'sometimes|nullable|integer',
        ];

        // 定义自定义验证错误消息
        $messages = [
            'name.required' => '名称是必填项。',
            'name.max' => '名称不能超过255个字符。',
            'description.max' => '描述不能超过255个字符。',
            'enable.boolean' => '启用状态必须是布尔值。',
            'order.integer' => '排序必须是整数。',
        ];

        // 执行验证，并传入自定义错误消息
        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return ApiFormatResponse::error($validator->errors()->all());
        }

        $validatedData = $validator->validated();


        // 查找产品系列并更新
        $productSeries = ProductSeries::find($id);
        if (!$productSeries) {
            return ApiFormatResponse::error('产品系列不存在');
        }

        // 只更新传递的字段
        $productSeries->update($validatedData);

        return ApiFormatResponse::success('更新成功', compact('productSeries'));
    }

    //获取系列
    public function getEnableSeriesList()
    {
        $query = ProductSeries::query();
        $query
            ->orderBy('order');
        $list = $query->where('enable', 1)->get();

        $productSeries = TreeBuilder::buildTree($list);
        return ApiFormatResponse::success('获取成功', compact('productSeries', 'list'));

    }
}
