<?php

namespace App\Http\Controllers\Api\Badminton\MatchCenter;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiFormatResponse;
use App\Models\Tournament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Exception;

/**
 * 赛事数据控制器
 */
class TournamentController extends Controller
{
    /**
     * 获取赛事列表
     */
    public function index(Request $request)
    {
        try {
            $pageSize = $request->input('pageSize', 10);
            $pageNo = $request->input('pageNo', 1);
            $name = $request->input('name', '');
            $grade = $request->input('grade', '');
            $year = $request->input('year', '');
            
            // 当有year参数时，默认按时间正序；否则倒序
            $defaultSortOrder = !empty($year) ? 'asc' : 'desc';
            $sortBy = $request->input('sort_by', 'start_date'); // 默认按开始时间排序
            $sortOrder = $request->input('sort_order', $defaultSortOrder);

            $query = Tournament::query();

            // 搜索
            if (!empty($name)) {
                $query->where('name', 'like', "%{$name}%");
            }

            // 筛选级别
            if (!empty($grade)) {
                $query->where('grade', $grade);
            }

            // 筛选年份
            if (!empty($year)) {
                $query->whereYear('start_date', $year);
            }

            // 排序
            $allowedSortFields = ['id', 'tid', 'name', 'grade', 'start_date', 'end_date', 'created_at'];
            if (in_array($sortBy, $allowedSortFields)) {
                $query->orderBy($sortBy, $sortOrder === 'asc' ? 'asc' : 'desc');
            }

            $total = $query->count();
            $pageData = $query->forPage($pageNo, $pageSize)->get();

            return ApiFormatResponse::success('获取成功', compact('pageData', 'total'));
        } catch (Exception $e) {
            return ApiFormatResponse::error('获取赛事列表失败：' . $e->getMessage());
        }
    }

    /**
     * 获取赛事详情
     */
    public function show($id)
    {
        try {
            $tournament = Tournament::findOrFail($id);
            return ApiFormatResponse::success('获取成功', ['tournament' => $tournament]);
        } catch (ModelNotFoundException $e) {
            return ApiFormatResponse::error('赛事不存在', 404);
        } catch (Exception $e) {
            return ApiFormatResponse::error('获取赛事详情失败：' . $e->getMessage());
        }
    }

    /**
     * 创建赛事
     */
    public function store(Request $request)
    {
        $rules = [
            'tid' => 'required|integer|unique:md_tournaments,tid',
            'name' => 'required|string|max:255',
            'grade' => 'nullable|string|max:100',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'location' => 'nullable|string|max:255',
            'prize_money' => 'nullable|string|max:100',
            'logo_url' => 'nullable|string|max:255',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return ApiFormatResponse::error($validator->errors()->first());
        }

        try {
            $tournament = Tournament::create($validator->validated());
            return ApiFormatResponse::success('创建成功', ['tournament' => $tournament]);
        } catch (Exception $e) {
            return ApiFormatResponse::error('创建赛事失败：' . $e->getMessage());
        }
    }

    /**
     * 更新赛事
     */
    public function update(Request $request, $id)
    {
        try {
            $tournament = Tournament::findOrFail($id);

            $rules = [
                'tid' => 'integer|unique:md_tournaments,tid,' . $id,
                'name' => 'string|max:255',
                'grade' => 'nullable|string|max:100',
                'start_date' => 'nullable|date',
                'end_date' => 'nullable|date',
                'location' => 'nullable|string|max:255',
                'prize_money' => 'nullable|string|max:100',
                'logo_url' => 'nullable|string|max:255',
            ];

            $validator = Validator::make($request->all(), $rules);

            if ($validator->fails()) {
                return ApiFormatResponse::error($validator->errors()->first());
            }

            $tournament->update($validator->validated());

            return ApiFormatResponse::success('更新成功', ['tournament' => $tournament->fresh()]);
        } catch (ModelNotFoundException $e) {
            return ApiFormatResponse::error('赛事不存在', 404);
        } catch (Exception $e) {
            return ApiFormatResponse::error('更新赛事失败：' . $e->getMessage());
        }
    }

    /**
     * 删除赛事
     */
    public function destroy($id)
    {
        try {
            $tournament = Tournament::findOrFail($id);
            $tournament->delete();
            return ApiFormatResponse::success('删除成功');
        } catch (ModelNotFoundException $e) {
            return ApiFormatResponse::error('赛事不存在', 404);
        } catch (Exception $e) {
            return ApiFormatResponse::error('删除赛事失败：' . $e->getMessage());
        }
    }
}

