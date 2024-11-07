<?php

namespace App\Services;


use App\Models\File;
use App\Models\ProductCategory;
use App\Models\ProductSeries;
use App\Models\ProductSku;
use App\Models\ProductSpecRel;
use App\Models\Spec;
use App\Models\SpecValue;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ProductService
{

    public function processItems($items)
    {
        $handleCoverIds = [];
        foreach ($items as $product) {
            if (!in_array($product->cover->id, $handleCoverIds)) {
                $product->cover->file_path = asset(Storage::url($product->cover->thumbnail_path_30));
                $handleCoverIds[] = $product->cover->id;
            }
        }
    }

    //处理规格信息
    public function processSpecData($productId, $spec_data)
    {
        //删除原来的sku
        ProductSku::where('product_id', $productId)->delete();
        //删除原来的spec_rel
        ProductSpecRel::where('product_id', $productId)->delete();
        foreach ($spec_data as $v) {
            $keyValue = $v['keyValue'];
            $productSkuIds = [];
            foreach ($keyValue as $item) {
                //如果specName不存在就创建 存在就返回id
                $specId = Spec::firstOrCreate(['name' => $item['spec_name']['name']])->id;
                //如果specValue不存在就创建 存在就返回id
                $specValueId = SpecValue::firstOrCreate(['name' => $item['spec_value']['name']])->id;
                //创建spec_rel表
                $productSpecRel = new ProductSpecRel();
                $productSpecRel->product_id = $productId;
                $productSpecRel->spec_id = $specId;
                $productSpecRel->spec_value_id = $specValueId;
                $productSpecRel->save();
                $productSkuIds[] = $productSpecRel->id;
            }
            $materialCode = $v['material_code'];
            $productsSku = new ProductSku();
            $productsSku->product_id = $productId;
            $productsSku->material_code = $materialCode;
            $productsSku->product_spec_rel_ids = implode(',', $productSkuIds);
            $productsSku->save();
        }

    }


    public function getSpecData($productId)
    {
        $spec_data = [];
        $skuData = ProductSku::where('product_id', $productId)->get();
        foreach ($skuData as $sd) {
            $productSpecRelIds = explode(',', $sd->product_spec_rel_ids);
            $specRelData = ProductSpecRel::whereIn('id', $productSpecRelIds)->get();
            $keyValue = [];
            foreach ($specRelData as $srd) {
                $keyValue[] = ["spec_name" => [
                    "spec_id" => $srd->spec->id,
                    "name" => $srd->spec->name,
                ], "spec_value" => [
                    "spec_value_id" => $srd->spec_value->id,
                    "name" => $srd->spec_value->name,
                ]
                ];
            }
            $spec_data[] = ['keyValue' => $keyValue, 'material_code' => $sd->material_code];
        }

        return $spec_data;
    }

    public function getSeriesFullName($series_id)
    {
        //获取系列的全名称   父类/子类/子子类  这种格式
        $arr = [];
        $series = ProductSeries::find($series_id);
        //只要有父类就一直找
        while ($series->parent_id != 0) {
            $arr[] = $series->name;
            $series = ProductSeries::find($series->parent_id);
        }
        $arr[] = $series->name;
        //反转数组
        $arr = array_reverse($arr);
        return implode('/', $arr);
    }

    public function getCategoryFullName($category_id)
    {
        //获取分类的全名称   父类/子类/子子类  这种格式
        $arr = [];
        $category = ProductCategory::find($category_id);
        //只要有父类就一直找
        while ($category->parent_id != 0) {
            $arr[] = $category->name;
            $category = ProductCategory::find($category->parent_id);
        }
        $arr[] = $category->name;
        //反转数组
        $arr = array_reverse($arr);
        return implode('/', $arr);

    }
}
