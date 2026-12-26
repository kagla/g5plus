<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 밀원 테마의 셈: 꽃 이름 알아보기, 글에 적은 날, 꽃이 피는 날 어림하기, 벌통 무게

// 글에 적은 꽃 이름을 3D 와 그림에서 쓰는 이름으로. 모르는 꽃은 wild 이다
function get_flower_id($text)
{
    foreach (array('아까시' => 'acacia', '아카시아' => 'acacia', '유채' => 'rape', '메밀' => 'buckwheat', '밤' => 'chestnut') as $word => $id) if (strpos($text, $word) !== false) return $id;

    return 'wild';
}

// '5월 8일', '5/8', '05-08' 을 그해의 몇째 날인지로. 알 수 없으면 0
function get_year_day($text)
{
    if (!preg_match('/(\d{1,2})\s*(?:월|[-.\/])\s*(\d{1,2})\s*일?\s*$/u', trim($text), $m) || !checkdate((int) $m[1], (int) $m[2], 2025)) return 0;

    return (int) date('z', mktime(12, 0, 0, $m[1], $m[2], 2025)) + 1;
}

// 그해의 몇째 날을 '5월 8일'로
function get_day_name($day)
{
    return date('n월 j일', mktime(12, 0, 0, 1, max(1, (int) $day), 2025));
}

// 꽃이 피는 날을 위도로 어림한다. 산골은 $late 만큼 늦고, 북쪽부터 피는 꽃은 그만큼 이르다
function get_bloom_day($id, $lat, $late = 0)
{
    $all = get_site('flowers');
    if (!isset($all[$id])) return 0;
    $row = $all[$id];

    return (int) round(get_year_day($row[1]) + ($lat - 34.5) * $row[2] + $late * ($row[2] < 0 ? -1 : 1));
}

// 꽃 지도의 칸과 시군의 자리
function get_bloom_places()
{
    static $data = null;
    if ($data === null) $data = include(get_theme_path('places.php'));

    return $data;
}

// 글에 적은 동네 이름이 지도의 어느 칸인지. 모르는 이름이면 null
function get_place_cell($text)
{
    $data = get_bloom_places();
    $found = '';
    foreach ($data['places'] as $name => $cell) if (strlen($name) > strlen($found) && strpos($text, $name) !== false) $found = $name;

    return $found ? array($data['places'][$found][0], $data['places'][$found][1], $found) : null;
}

// 벌통 일지에서 무게와 잰 날이 적힌 글을 날짜 순서로
function get_hive_weights($posts)
{
    $rows = array();
    foreach ($posts as $post) {
        $post['kg'] = (float) preg_replace('/[^0-9.]/', '', $post['wr_1']);
        $post['day'] = get_year_day($post['wr_2']);
        if ($post['kg'] > 0 && $post['kg'] < 200 && $post['day']) $rows[$post['day']] = $post;
    }
    ksort($rows);

    return array_values($rows);
}
