<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 두 솥 테마의 셈: 먹은 것과 남긴 것 알아보기, 숟갈 수, 지금 되는 것

// 글에 적은 이름을 3D 에서 쓰는 이름으로. 이름에 없으면 분류를 따른다
function get_bowl_kind($cate, $text)
{
    foreach (array('돼지' => 'pork', '소고기' => 'beef', '쇠고기' => 'beef', '콩나물' => 'sprout', '바지락' => 'clam', '들깨' => 'sesame', '장칼' => 'jang') as $word => $id) if (strpos($text, $word) !== false) return $id;

    return $cate === '칼국수' ? 'clam' : 'pork';
}

// 남긴 것을 0(빈 그릇)에서 1(그대로)로
function get_bowl_left($text)
{
    foreach (array('없' => 0.03, '다 먹' => 0.03, '조금' => 0.2, '반' => 0.48, '국물' => 0.36) as $word => $left) if (strpos($text, $word) !== false) return $left;

    return $text === '' ? 0.03 : 1;
}

// 글에 적은 숟갈 수를 0에서 3으로
function get_spoon_count($text)
{
    foreach (array('반' => 1, '한' => 1, '두' => 2, '세' => 3, '네' => 3) as $word => $count) if (strpos($text, $word) === 0) return $count;

    return max(0, min(3, (int) $text));
}

// 지금 되는 것. site.php 의 day 에서 팔고 있는 때를 본다
function get_open_dishes()
{
    $hours = get_site('hours');
    $now = (int) date('G', G5_SERVER_TIME) + (int) date('i', G5_SERVER_TIME) / 60;
    $week = (int) date('w', G5_SERVER_TIME);
    $open = false;
    foreach ($hours as $row) if ($row[2] && in_array($week, $row[1])) $open = true;
    $rows = array();
    foreach (get_site('day') as $name => $list) foreach ($list as $row) if ($open && $row[3] && $now >= $row[0] && $now < $row[1]) $rows[] = $name;

    return $rows;
}

// 받침이 있으면 '이', 없으면 '가'
function add_subject_josa($word)
{
    $code = function_exists('mb_ord') ? mb_ord(mb_substr($word, -1, 1, 'UTF-8'), 'UTF-8') : 0;

    return $word.($code >= 0xAC00 && $code <= 0xD7A3 && ($code - 0xAC00) % 28 ? '이' : '가');
}

// 하루 띠의 자리. 밤 아홉 시를 0, 다음 날 밤 아홉 시를 1 로
function get_day_spot($hour)
{
    return round(fmod($hour - 21 + 24, 24) / 24, 4);
}
