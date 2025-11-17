<?php

namespace App\Models;





use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Permission extends Model
{

    protected $table = 'sys_permissions';
    // 权限表结构对应的模型属性等...

    /**
     * 构建权限树形结构。
     *
     * @param  Collection  $permissions  所有权限数据集合
     * @return array
     */
    public static function buildTree(Collection $permissions)
    {
        $tree = []; // 存储构建好的树

        // 遍历所有权限
        foreach ($permissions as $permission) {
            // 如果是父节点，将其添加到树中
            if (is_null($permission->parentId)) {
                $tree[$permission->id] = $permission;
            } else {
                // 否则，将其添加到父节点的 children 数组中
                $permissions->each(function ($item) use ($permission, &$tree) {
                    if ($item->id == $permission->parentId) {
                        // 确保父节点有一个 children 数组
                        if (!isset($item->children)) {
                            $item->children = new Collection();
                        }
                        // 添加子节点
                        $item->children->push($permission);
                    }
                });
            }
        }

        // 递归构建子树
        self::buildChildren($tree);

        return array_values($tree);
    }


    private static function buildChildren(&$node)
    {
        foreach ($node as &$permission) {
            // 先检查是否存在 children 属性，且不为空
            if (isset($permission->children) && $permission->children->isNotEmpty()) {
                // 创建一个变量来存储 children 集合转换为数组的结果
                $childrenArray = $permission->children->toArray();
                // 递归调用 buildChildren 方法
                self::buildChildren($childrenArray);
                // 将处理后的数组赋值回 permission 对象的 children 属性
                $permission->children = collect($childrenArray);
            }
        }
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'sys_permission_role', 'permission_id', 'role_id');
    }

    public function getEnableAttribute($value)
    {
        return $value == 1;
    }

    public function setEnableAttribute($value)
    {
        $this->attributes['enable'] = $value ? 1 : 0;
    }


    public function getShowAttribute($value)
    {
        return $value == 1;
    }

    public function setShowAttribute($value)
    {
        $this->attributes['show'] = $value ? 1 : 0;
    }
}
