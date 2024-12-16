<?php

use Illuminate\Support\Facades\DB;

function getGravatarUrl($username)
{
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

function formatBytes($bytes, $unit = "", $decimals = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB');

    // Determine the appropriate unit for the given number of bytes
    if (empty($unit) || !in_array($unit, $units)) {
        $unit = floor(log($bytes, 1024));
    }

    // Calculate the size in the chosen unit
    $size = $bytes / pow(1024, $unit);

    // Format the size with the specified number of decimals
    $formattedSize = number_format($size, $decimals);

    // Append the unit to the formatted size
    $formattedSize .= ' ' . $units[$unit];

    return $formattedSize;
}


//  //11.25M 从这里面分解出 数字和单位 

