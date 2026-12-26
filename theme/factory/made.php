<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 꺾쇠 테마의 셈: 만든 것의 꼴과 색, 일하는 날

// 분류에 맞는 꼴의 이름. js/model.js 의 전개도(PLANS)에 있다
function get_made_kind($cate)
{
    $kinds = array('함' => 'box', '선반' => 'shelf', '걸상' => 'stool', '타공판' => 'panel', '덮개' => 'cover');

    return isset($kinds[$cate]) ? $kinds[$cate] : 'box';
}

// 색 칸에 적은 말에서 색을 찾는다. #3d6cff 처럼 적어도 된다. 모르는 말이면 빈칸(칠하지 않은 쇠)
function get_made_color($text)
{
    if (preg_match('/#[0-9a-f]{6}/i', $text, $m)) return $m[0];
    foreach (array('주홍' => '#ff5c39', '빨강' => '#e8392b', '노랑' => '#ffb52e', '라임' => '#d4f032', '연두' => '#d4f032', '초록' => '#38b48b', '하늘' => '#7cc4f5', '파랑' => '#3d6cff', '보라' => '#8d6bff', '분홍' => '#ff9db0', '흰' => '#f3f4ee', '검' => '#2b3038', '먹' => '#2b3038') as $word => $color) if (strpos($text, $word) !== false) return $color;

    return '';
}

// 오늘부터 일하는 날로 $count 일 뒤. 토요일과 일요일, site.php 의 holidays 에 적은 날은 세지 않는다. 0 이면 오늘이나 다음 일하는 날이다
function get_work_day($count)
{
    $rest = (array) get_site('holidays');
    $time = strtotime(G5_TIME_YMD);
    for ($i = 0; $i < 400; $i++, $time = strtotime('+1 day', $time)) {
        if (date('N', $time) > 5 || in_array(date('m-d', $time), $rest) || in_array(date('Y-m-d', $time), $rest)) continue;
        if ($count-- <= 0) break;
    }

    return $time;
}
