<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 차곡 테마의 셈: 음력 날짜와 손 없는 날, 붐비는 날, 게시판 분류에 맞는 집 모양

// 어느 날(그날의 시각) 바로 앞의 삭(달이 해와 겹치는 때). 천문 계산(Meeus)의 큰 항만 써서 몇 분 안쪽으로 맞는다
function get_new_moon($time)
{
    $k = floor(($time - 947182440) / 86400 / 29.530588861) + 2; // 947182440 은 2000년 1월 6일의 삭

    for (;; $k--) {
        $t = $k / 1236.85;
        $sun = deg2rad(fmod(2.5534 + 29.1053567 * $k, 360));
        $moon = deg2rad(fmod(201.5643 + 385.81693528 * $k, 360));
        $lat = deg2rad(fmod(160.7108 + 390.67050284 * $k, 360));
        $node = deg2rad(fmod(124.7746 - 1.56375588 * $k, 360));
        $day = 2451550.09766 + 29.530588861 * $k + 0.00015437 * $t * $t
            - 0.4072 * sin($moon) + 0.17241 * sin($sun) + 0.01608 * sin(2 * $moon) + 0.01039 * sin(2 * $lat) + 0.00739 * sin($moon - $sun)
            - 0.00514 * sin($moon + $sun) + 0.00208 * sin(2 * $sun) - 0.00111 * sin($moon - 2 * $lat) - 0.00057 * sin($moon + 2 * $lat) + 0.00056 * sin(2 * $moon + $sun)
            - 0.00042 * sin(3 * $moon) + 0.00042 * sin($sun + 2 * $lat) - 0.00017 * sin($node);
        $new = (int) round(($day - 2440587.5) * 86400) - 70; // 1970년부터의 초. 지구가 조금씩 늦게 도는 만큼(70초) 뺀다
        if (date('Y-m-d', $new) <= date('Y-m-d', $time)) return $new;
    }
}

// 음력 며칠인지. 삭이 든 날이 초하루다
function get_lunar_day($time)
{
    return 1 + (int) round((strtotime(date('Y-m-d', $time)) - strtotime(date('Y-m-d', get_new_moon($time)))) / 86400);
}

// 음력 날짜의 이름
function get_lunar_name($day)
{
    $ones = array('', '하루', '이틀', '사흘', '나흘', '닷새', '엿새', '이레', '여드레', '아흐레');
    if ($day === 10) return '열흘';
    if ($day === 20) return '스무날';
    if ($day === 30) return '그믐';
    if ($day < 10) return '초'.$ones[$day];

    return ($day < 20 ? '열' : '스무').$ones[$day % 10];
}

// 이번 주 일요일부터 $weeks 주의 날들. free 는 손 없는 날(음력 끝자리 9와 0), busy 는 붐비는 정도 0~3
function get_moving_days($weeks)
{
    $list = array();
    $today = strtotime(G5_TIME_YMD);
    $time = strtotime('-'.date('w', $today).' day', $today);

    for ($i = 0; $i < $weeks * 7; $i++, $time = strtotime('+1 day', $time)) {
        $lunar = get_lunar_day($time);
        $week = (int) date('w', $time);
        $free = in_array($lunar % 10, array(9, 0), true);
        $end = (int) date('j', $time) >= (int) date('t', $time) - 2; // 달의 마지막 사흘
        $list[] = array('time' => $time, 'lunar' => $lunar, 'free' => $free, 'end' => $end, 'busy' => min(3, ($free ? 1 : 0) + ($week === 6 || $week === 5 ? 1 : 0) + ($end ? 1 : 0)), 'past' => $time <= $today);
    }

    return $list;
}

// 이사 온 이야기의 분류에 맞는 길가의 집
function get_home_kind($cate)
{
    $no = array_search($cate, array('원룸', '아파트', '주택', '사무실'), true);

    return $no === false ? 0 : $no;
}
