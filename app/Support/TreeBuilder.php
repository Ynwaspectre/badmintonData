<?php

namespace App\Support;
use Illuminate\Support\Collection;

class TreeBuilder
{
    /**
     * 构建树结构（递归方式）。
     *
     * @param Collection $elements
     * @param string $idKey
     * @param string $parentIdKey
     * @param string $childrenKey
     * @return array
     */
    public static function buildTree(Collection $elements, $idKey = 'id', $parentIdKey = 'parent_id', $childrenKey = 'children', $parentIdVal = 0)
    {
        $branch = [];

        foreach ($elements as $element) {
            // 处理 parent_id 兼容 string/int，以及 parentId
            $elementParentId = $element[$parentIdKey] ?? 0;
            if ((string)$elementParentId === (string)$parentIdVal) {
                $children = self::buildTree($elements, $idKey, $parentIdKey, $childrenKey, $element[$idKey]);
                if ($children) {
                    $element[$childrenKey] = $children;
                }
                $branch[] = $element;
            }
        }

        return $branch;
    }
}
