<?php

use Illuminate\Support\Facades\DB;

function getGravatarUrl($username) {
    $hash = md5(strtolower(trim($username)));
    return "https://www.gravatar.com/avatar/$hash?s=200&d=identicon";
}


function getNeddNumber($need_type_id)
{
    $needCode = DB::table('need_type')
        ->where('id', $need_type_id)
        ->value('code');
    $currentYear = date('y'); // 只获取两位的年份
    $currentDay = date('z'); // 获取一年中的第几天
    $prefix = $currentYear . $currentDay;
    $count = DB::table('need')
        ->where('number', 'like', $needCode . $prefix . '%')
        ->count();
    $count++;
    $count = strval($count);
    $suffix = str_pad($count, 3, '0', STR_PAD_LEFT);
    return $needCode . $prefix . $suffix;
}


