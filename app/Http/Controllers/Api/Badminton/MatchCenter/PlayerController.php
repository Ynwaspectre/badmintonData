<?php

namespace App\Http\Controllers\Api\Badminton\MatchCenter;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiFormatResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use App\Models\Player;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Exception;

/**
 * 球员数据控制器
 * 处理羽毛球球员相关的业务逻辑
 */
class PlayerController extends Controller
{
    


    /**
     * 获取球员列表（后台管理接口）
     * 包含更多管理字段和高级筛选功能
     * 新增：出生日期数组 date_of_birth_range、身高 height_cm_min/height_cm_max、中文名 name_cn
     */
    public function index(Request $request)
    {
        try {
            $pageSize = $request->input('pageSize', 10);
            $pageNo = $request->input('pageNo', 1);
            $keyword = $request->input('keyword', ''); // 搜索关键词
            $nameCn = $request->input('name_cn',''); // 中文名搜索
            $gender = $request->input('gender', ''); // 性别筛选
            $countryCode = $request->input('country_code', ''); // 国家筛选
            $handedness = $request->input('handedness', ''); // 惯用手筛选
            $sortBy = $request->input('sort_by', 'id'); // 排序字段
            $sortOrder = $request->input('sort_order', 'desc'); // 排序方式
            $bwfId = $request->input('bwf_id', ''); // BWF ID筛选
            $sid = $request->input('sid', ''); // SID筛选

            // 新增筛选条件
            $dateOfBirthRange = $request->input('date_of_birth_range', []);
            $dateOfBirth = $request->input('date_of_birth','');
            $heightCmMin = $request->input('height_cm_min', '');
            $heightCmMax = $request->input('height_cm_max', '');

            $query = Player::query();

            // 关键词搜索（姓名、BWF ID）
            if (!empty($keyword)) {
                $query->where(function($q) use ($keyword) {
                    $q->where('name_en', 'like', "%{$keyword}%")
                      ->orWhere('name_cn', 'like', "%{$keyword}%")
                      ->orWhere('bwf_id', 'like', "%{$keyword}%")
                      ->orWhere('sid', 'like', "%{$keyword}%");
                });
            }

            // 中文名搜索
            if (!empty($nameCn)) {
                $query->where('name_cn', 'like', "%{$nameCn}%");
            }

            // 性别筛选
            if (!empty($gender)) {
                $query->where('gender', $gender);
            }

            // 国家筛选
            if (!empty($countryCode)) {
                $query->where('country_code', $countryCode);
            }

            // 惯用手筛选
            if (!empty($handedness)) {
                $query->where('handedness', $handedness);
            }

            // BWF ID筛选
            if (!empty($bwfId)) {
                $query->where('bwf_id', $bwfId);
            }

            // SID筛选
            if (!empty($sid)) {
                $query->where('sid', $sid);
            }

            // 出生日期范围筛选
            if (is_array($dateOfBirthRange) && count($dateOfBirthRange) === 2) {
                $start = $dateOfBirthRange[0];
                $end = $dateOfBirthRange[1];
                if ($start) {
                    $query->whereDate('date_of_birth', '>=', $start);
                }
                if ($end) {
                    $query->whereDate('date_of_birth', '<=', $end);
                }
            } elseif (!empty($dateOfBirth)) {
                $query->whereDate('date_of_birth', $dateOfBirth);
            }

            // 身高范围筛选
            if ($heightCmMin !== '' && $heightCmMin !== null) {
                $query->where('height_cm', '>=', $heightCmMin);
            }
            if ($heightCmMax !== '' && $heightCmMax !== null) {
                $query->where('height_cm', '<=', $heightCmMax);
            }

            // 排序
            $allowedSortFields = ['id', 'bwf_id', 'sid', 'name_en', 'name_cn', 'country_code', 'date_of_birth', 'height_cm', 'created_at', 'updated_at'];
            if (in_array($sortBy, $allowedSortFields)) {
                $query->orderBy($sortBy, $sortOrder === 'asc' ? 'asc' : 'desc');
            }

            // 统计总数
            $total = $query->count();

            // 分页查询
            $pageData = $query->forPage($pageNo, $pageSize)->get();

            return ApiFormatResponse::success('获取成功', compact('pageData', 'total'));
        } catch (Exception $e) {
            return ApiFormatResponse::error('获取球员列表失败：' . $e->getMessage());
        }
    }

    /**
     * 获取指定球员详情（后台管理接口）
     */
    public function show($id)
    {
        try {
            $player = Player::findOrFail($id);
            return ApiFormatResponse::success('获取成功', ['player' => $player]);
        } catch (ModelNotFoundException $e) {
            return ApiFormatResponse::error('球员不存在', 404);
        } catch (Exception $e) {
            return ApiFormatResponse::error('获取球员详情失败：' . $e->getMessage());
        }
    }

    /**
     * 创建球员（后台管理接口）
     */
    public function store(Request $request)
    {
        $rules = [
            'bwf_id' => 'nullable|integer|unique:md_players,bwf_id',
            'sid' => 'nullable|integer|unique:md_players,sid',
            'name_en' => 'required|string|max:100',
            'name_cn' => 'nullable|string|max:50',
            'gender' => 'required|in:M,F',
            'date_of_birth' => 'nullable|date',
            'country_code' => 'required|string|max:3',
            'handedness' => 'required|in:LEFT,RIGHT',
            'height_cm' => 'nullable|integer|min:0|max:32767',
            'playing_style' => 'nullable|string',
            'avatar_url' => 'nullable|string|max:255',
        ];

        $messages = [
            'name_en.required' => '球员英文名称为必填项',
            'name_en.max' => '球员英文名称不能超过100个字符',
            'name_cn.max' => '球员中文名称不能超过50个字符',
            'gender.required' => '性别为必填项',
            'gender.in' => '性别必须是 M 或 F',
            'date_of_birth.date' => '出生日期格式不正确',
            'country_code.required' => '国家代码为必填项',
            'country_code.max' => '国家代码不能超过3个字符',
            'handedness.required' => '惯用手为必填项',
            'handedness.in' => '惯用手必须是 LEFT 或 RIGHT',
            'height_cm.integer' => '身高必须是整数',
            'height_cm.min' => '身高不能小于0',
            'height_cm.max' => '身高不能超过32767',
            'avatar_url.max' => '头像URL不能超过255个字符',
            'bwf_id.unique' => 'BWF ID已存在',
            'sid.unique' => 'SID已存在',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return ApiFormatResponse::error($validator->errors()->first());
        }

        try {
            $validatedData = $validator->validated();
            
            // 如果没有提供sid，自动生成
            if (empty($validatedData['sid'])) {
                $validatedData['sid'] = Player::getMaxSid() + 1;
            }

            $player = Player::create($validatedData);

            return ApiFormatResponse::success('创建成功', ['player' => $player]);
        } catch (Exception $e) {
            return ApiFormatResponse::error('创建球员失败：' . $e->getMessage());
        }
    }

    /**
     * 更新球员（后台管理接口）
     */
    public function update(Request $request, $id)
    {
        try {
            $player = Player::findOrFail($id);

            $rules = [
                'bwf_id' => 'nullable|integer|unique:md_players,bwf_id,' . $id,
                'sid' => 'nullable|integer|unique:md_players,sid,' . $id,
                'name_en' => 'sometimes|string|max:100',
                'name_cn' => 'nullable|string|max:50',
                'gender' => 'sometimes|in:M,F',
                'date_of_birth' => 'nullable|date',
                'country_code' => 'sometimes|string|max:3',
                'handedness' => 'sometimes|in:LEFT,RIGHT',
                'height_cm' => 'nullable|integer|min:0|max:32767',
                'playing_style' => 'nullable|string',
                'avatar_url' => 'nullable|string|max:255',
            ];

            $messages = [
                'name_en.max' => '球员英文名称不能超过100个字符',
                'name_cn.max' => '球员中文名称不能超过50个字符',
                'gender.in' => '性别必须是 M 或 F',
                'date_of_birth.date' => '出生日期格式不正确',
                'country_code.max' => '国家代码不能超过3个字符',
                'handedness.in' => '惯用手必须是 LEFT 或 RIGHT',
                'height_cm.integer' => '身高必须是整数',
                'height_cm.min' => '身高不能小于0',
                'height_cm.max' => '身高不能超过32767',
                'avatar_url.max' => '头像URL不能超过255个字符',
                'bwf_id.unique' => 'BWF ID已存在',
                'sid.unique' => 'SID已存在',
            ];

            $validator = Validator::make($request->all(), $rules, $messages);

            if ($validator->fails()) {
                return ApiFormatResponse::error($validator->errors()->first());
            }

            $player->update($validator->validated());

            return ApiFormatResponse::success('更新成功', ['player' => $player->fresh()]);
        } catch (ModelNotFoundException $e) {
            return ApiFormatResponse::error('球员不存在', 404);
        } catch (Exception $e) {
            return ApiFormatResponse::error('更新球员失败：' . $e->getMessage());
        }
    }

    /**
     * 删除球员（后台管理接口）
     */
    public function destroy($id)
    {
        try {
            $player = Player::findOrFail($id);
            $playerName = $player->name_cn ?: $player->name_en;
            $player->delete();

            return ApiFormatResponse::success("球员 {$playerName} 删除成功");
        } catch (ModelNotFoundException $e) {
            return ApiFormatResponse::error('球员不存在', 404);
        } catch (Exception $e) {
            return ApiFormatResponse::error('删除球员失败：' . $e->getMessage());
        }
    }

    /**
     * 批量删除球员（后台管理接口）
     */
    public function batchDestroy(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:md_players,id',
        ], [
            'ids.required' => '请选择要删除的球员',
            'ids.array' => 'IDs必须是数组格式',
            'ids.min' => '至少选择一个球员',
            'ids.*.exists' => '选中的球员不存在',
        ]);

        if ($validator->fails()) {
            return ApiFormatResponse::error($validator->errors()->first());
        }

        try {
            $ids = $request->input('ids');
            $count = Player::whereIn('id', $ids)->delete();

            return ApiFormatResponse::success("成功删除 {$count} 个球员");
        } catch (Exception $e) {
            return ApiFormatResponse::error('批量删除失败：' . $e->getMessage());
        }
    }

    /**
     * 获取所有国家列表（用于筛选下拉框）
     */
    public function getCountries()
    {
        try {
            $countries = Player::select('country_code')
                ->distinct()
                ->whereNotNull('country_code')
                ->where('country_code', '!=', '')
                ->orderBy('country_code')
                ->pluck('country_code');

            return ApiFormatResponse::success('获取成功', ['countries' => $countries]);
        } catch (Exception $e) {
            return ApiFormatResponse::error('获取国家列表失败：' . $e->getMessage());
        }
    }

    /**
     * 根据SID查询球员
     */
    public function getBySid($sid)
    {
        try {
            $player = Player::findBySid($sid);
            
            if (!$player) {
                return ApiFormatResponse::error('球员不存在', 404);
            }

            return ApiFormatResponse::success('获取成功', ['player' => $player]);
        } catch (Exception $e) {
            return ApiFormatResponse::error('查询失败：' . $e->getMessage());
        }
    }

    /**
     * 获取球员统计信息
     */
    public function statistics()
    {
        try {
            $total = Player::count();
            $maleCount = Player::where('gender', 'M')->count();
            $femaleCount = Player::where('gender', 'F')->count();
            $countryCount = Player::distinct('country_code')->whereNotNull('country_code')->count('country_code');
            $leftHandedCount = Player::where('handedness', 'LEFT')->count();
            $rightHandedCount = Player::where('handedness', 'RIGHT')->count();
            
            // 最近添加的球员
            $recentPlayers = Player::orderBy('created_at', 'desc')->limit(5)->get();
            
            // 按国家统计球员数量（前10）
            $topCountries = Player::select('country_code', DB::raw('count(*) as player_count'))
                ->groupBy('country_code')
                ->orderBy('player_count', 'desc')
                ->limit(10)
                ->get();

            $statistics = [
                'total' => $total,
                'male_count' => $maleCount,
                'female_count' => $femaleCount,
                'left_handed_count' => $leftHandedCount,
                'right_handed_count' => $rightHandedCount,
                'country_count' => $countryCount,
                'recent_players' => $recentPlayers,
                'top_countries' => $topCountries,
            ];

            return ApiFormatResponse::success('获取成功', $statistics);
        } catch (Exception $e) {
            return ApiFormatResponse::error('获取统计信息失败：' . $e->getMessage());
        }
    }
}
