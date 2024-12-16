<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    use HasFactory;

    protected $table = 'task'; // 如果你的表名不是复数形式的模型名，需要指定表名

    // 你可以在这里添加更多的属性和方法，比如fillable、guarded等
    protected $fillable = [
        'parent_id', 'project_id', 'stage_id', 'code', 'name', 'leader_id',
        'member_ids', 'priority', 'description', 'actual_start_time', 'actual_end_time',
        'content', 'status',
        'estimated_hours', 'created_at', 'updated_at'
    ];



    // 定义字段的中文名称对照
    public static function getFieldNames()
    {
        return [
            'parent_id' => '父任务ID',
            'project_id' => '项目ID',
            'stage_id' => '阶段ID',
            'code' => '任务编号',
            'name' => '任务名称',
            'leader_id' => '负责人ID',
            'member_ids' => '成员ID列表',
            'priority' => '优先级',
            'description' => '描述',
            'actual_start_time' => '实际开始时间',
            'actual_end_time' => '实际结束时间',
            'content' => '任务详情',
            'estimated_hours' => '预估工时',
            'status' => '状态',
            'created_at' => '创建时间',
            'updated_at' => '更新时间'
        ];
    }

    //定义一个priority的map
    protected static function getPriorityMap()
    {
        return [
            1 => '低',
            2 => '中',
            3 => '高',
            4 => '紧急',
        ];
    }

    protected static function getStatusMap(){
        return [
            0 => '未开始',
            1 => '进行中',
            2 => '已完成',
        ];
    }

    //获取生成任务编号的代码  开头是T 中间是时间 后面3位随机数  且与task表的code 不能重复
    public static function generateTaskCode(){
        $code='T'.date('Ym');
        $randomNumber=rand(100,999);
        $uniqueCode=$code.$randomNumber;
        while (self::where('code',$uniqueCode)->exists()){
            $randomNumber=rand(100,999);
            $uniqueCode=$code.$randomNumber;
        }
        return $uniqueCode;
    }

    public function leader()
    {
        return $this->belongsTo(User::class, 'leader_id'); // 假设 User 是用户模型

    }

    public function stage()
    {
        return $this->belongsTo(ProjectStage::class, 'stage_id');

    }

    public function project()
    {
        return $this->belongsTo(Project::class,'project_id');
    }

    public function subTasks()
    {
        return $this->hasMany(Task::class,'parent_id');

    }

    public static function getTaskDifficultyOption($tasks){
      
        // Initialize counters for each status based on Task model's status definitions
        $priorityCounts = [
            'low' => 0,      // 低 (1)
            'medium' => 0,   // 中 (2) 
            'high' => 0,     // 高 (3)
            'urgent' => 0    // 紧急 (4)
        ];

        // Count tasks by status using Task model's status definitions
        foreach ($tasks as $task) {
            switch ($task->priority) {
                case 1:
                    $priorityCounts['low']++;
                    break;
                case 2:
                    $priorityCounts['medium']++;
                    break;
                case 3:
                    $priorityCounts['high']++;
                    break;
                case 4:
                    $priorityCounts['urgent']++;
                    break;
            }
        }

        $statisticsData = [
            'title' => [
                'text' => '任务优先级分布',
                'left' => 'center'
            ],
            'tooltip' => [
                'trigger' => 'item'
            ],
            'legend' => [
                'orient' => 'vertical',
                'left' => 'left'
            ],
            'series' => [
                [
                    'type' => 'pie',
                    'radius' => '50%',
                    'data' => [
                        [
                            'value' => $priorityCounts['low'],
                            'name' => '低',
                            'itemStyle' => ['color' => '#91CC75']  // 柔和的绿色，表示低优先级
                        ],
                        [
                            'value' => $priorityCounts['medium'], 
                            'name' => '中',
                            'itemStyle' => ['color' => '#FAC858']  // 温和的橙黄色，表示中等优先级
                        ],
                        [
                            'value' => $priorityCounts['high'],
                            'name' => '高',
                            'itemStyle' => ['color' => '#EE6666']  // 鲜艳的红色，表示高优先级
                        ],
                        [
                            'value' => $priorityCounts['urgent'],
                            'name' => '紧急',
                            'itemStyle' => ['color' => '#73264d']  // 深紫红色，表示紧急优先级
                        ]
                    ],
                    'emphasis' => [
                        'itemStyle' => [
                            'shadowBlur' => 10,
                            'shadowOffsetX' => 0,
                            'shadowColor' => 'rgba(0, 0, 0, 0.5)'
                        ]
                    ]
                ]
            ]
        ];

        return $statisticsData;
    }

    public static function getTaskStatusOption($tasks){
        $statusCounts = [
            'not_started' => 0,
            'in_progress' => 0,
            'completed' => 0,
        ];

        foreach ($tasks as $task) {
            switch ($task->status) {
                case 0:
                    $statusCounts['not_started']++;
                    break;
                case 1:
                    $statusCounts['in_progress']++;
                    break;
                case 2:
                    $statusCounts['completed']++;
                    break;
            }
        }

        $statisticsData = [
            'title' => [
                'text' => '任务状态分布',
                'left' => 'center'
            ],
            'tooltip' => [
                'trigger' => 'axis'
            ],
            'xAxis' => [
                'type' => 'category',
                'data' => self::getStatusMap()
            ],
            'yAxis' => [
                'type' => 'value'
            ],
            'series' => [
                [
                    'data' => [
                        [
                            'value' => $statusCounts['not_started'],
                            'itemStyle' => ['color' => '#5470c6'] // 蓝色表示未开始
                        ],
                        [
                            'value' => $statusCounts['in_progress'],
                            'itemStyle' => ['color' => '#fac858'] // 黄色表示进行中
                        ],
                        [
                            'value' => $statusCounts['completed'],
                            'itemStyle' => ['color' => '#91cc75'] // 绿色表示已完成
                        ]
                    ],
                    'type' => 'bar',
                    'showBackground' => true,
                    'backgroundStyle' => [
                        'color' => 'rgba(180, 180, 180, 0.2)'
                    ]
                ]
            ]
        ];
        return $statisticsData;
    }
}
