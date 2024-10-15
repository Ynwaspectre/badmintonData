<?php

namespace App\Support;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class TreeBuilder
{
    /**
     * 构建树结构。
     *
     * @param Collection $elements
     * @param string $idKey
     * @param string $parentIdKey
     * @param string $childrenKey
     * @return array
     */
    public static function buildTree(Collection $elements, $idKey = 'id', $parentIdKey = 'parent_id', $childrenKey = 'children')
    {
        $tree = []; // 存储构建好的树

        // 遍历所有元素
        foreach ($elements as $element) {
            // 如果是父节点，将其添加到树中
            if (empty($element[$parentIdKey])) {
                $tree[$element[$idKey]] = $element;
            } else {
                // 否则，将其添加到父节点的 children 数组中
                $elements->each(function ($item) use ($element, &$tree, $idKey, $parentIdKey, $childrenKey) {
                    if ($item[$idKey] == $element[$parentIdKey]) {
                        // 确保父节点有一个 children 数组
                        if (!isset($item[$childrenKey])) {
                            $item[$childrenKey] = new Collection();
                        }
                        // 添加子节点
                        $item[$childrenKey]->push($element);
                    }
                });
            }
        }



        // 递归构建子树
        self::buildChildren($tree, $childrenKey);

        return array_values($tree);
    }

    /**
     * 递归构建子树。
     *
     * @param array $node
     * @param string $childrenKey
     */
    private static function buildChildren(&$node, $childrenKey)
    {
        foreach ($node as &$element) {
            // 先检查是否存在 children 属性，且不为空
            if (isset($element[$childrenKey]) && $element[$childrenKey] instanceof Collection && $element[$childrenKey]->isNotEmpty()) {
                // 创建一个变量来存储 children 集合转换为数组的结果
                $childrenArray = $element[$childrenKey]->toArray();
                // 递归调用 buildChildren 方法
                self::buildChildren($childrenArray, $childrenKey);
                // 将处理后的数组赋值回 element 对象的 children 属性
                $element[$childrenKey] = collect($childrenArray);
            }
        }
    }
}
