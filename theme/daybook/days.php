<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

// 한 장씩 떼는 달력 모양의 날짜. 일요일은 빨강, 토요일은 파랑으로 나온다.
function get_daybook_leaf($datetime, $tag='p')
{
    $time = strtotime($datetime);
    $class = array(0 => ' sun', 6 => ' sat');
    $w = (int) date('w', $time);

    return '<'.$tag.' class="dy_leaf'.(isset($class[$w]) ? $class[$w] : '').'"><span>'.date('n월', $time).'</span> <b>'.date('j', $time).'<span class="sound_only">일</span></b> <span>'.get_yoil($datetime).'<span class="sound_only">요일</span></span></'.$tag.'>';
}

// 주소의 day 값. 2026-12-25 처럼 하루이거나 2026-12 처럼 한 달이다. 날짜가 아니면 빈 값
function get_daybook_day()
{
    $day = isset($_GET['day']) && is_string($_GET['day']) ? $_GET['day'] : '';
    if (!preg_match('/^(20\d\d)-(\d\d)(?:-(\d\d))?$/', $day, $m)) return '';

    return checkdate((int) $m[2], isset($m[3]) ? (int) $m[3] : 1, (int) $m[1]) ? $day : '';
}
