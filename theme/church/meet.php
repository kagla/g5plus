<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 볕드는교회 테마의 셈: 모임이 다음에 열리는 날, 날마다 바뀌는 구절

// site.php 의 meets 를 다음에 열리는 차례로 돌려준다. 끝난 지 얼마 안 된 모임은 다음 주로 넘어간다
function get_meet_list()
{
    $list = array();
    foreach (get_site('meets') as $row) {
        $time = strtotime(G5_TIME_YMD.' '.$row[1]) + (($row[0] - date('w', G5_SERVER_TIME) + 7) % 7) * 86400;
        if ($time + 1800 < G5_SERVER_TIME) $time += 7 * 86400;
        $list[] = array('time' => $time, 'name' => $row[2], 'place' => $row[3], 'who' => $row[4], 'is_worship' => !empty($row[5]));
    }
    usort($list, function($a, $b) { return $a['time'] - $b['time']; });

    return $list;
}

// 다음 주일(일요일). 오늘이 일요일이고 마지막 예배가 지나지 않았으면 오늘이다
function get_next_sunday($last = '11:00')
{
    $time = strtotime(G5_TIME_YMD.' '.$last) + (7 - date('w', G5_SERVER_TIME)) % 7 * 86400;
    if ($time < G5_SERVER_TIME) $time += 7 * 86400;

    return $time;
}

function get_meet_time($time)
{
    return (date('G', $time) < 12 ? '오전 ' : '오후 ').date('g:i', $time);
}

function get_verse()
{
    $list = get_site('verses');

    return $list[(int) floor((strtotime(G5_TIME_YMD) + 43200) / 86400) % count($list)];
}
