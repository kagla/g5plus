<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 한 줌 테마의 셈: 유약 이름 알아보기, 그릇의 옆모습, 가마 날짜

// 글에 적은 유약 이름을 3D 와 그림에서 쓰는 이름으로
function get_glaze_id($text)
{
    foreach (array('없' => 'none', '무유' => 'none', '청자' => 'celadon', '비색' => 'celadon', '진사' => 'copper', '붉' => 'copper', '천목' => 'temmoku', '흑유' => 'temmoku', '검' => 'temmoku') as $word => $id) if (strpos($text, $word) !== false) return $id;

    return 'white';
}

// 글에 적은 온도. 없으면 0
function get_fire_heat($text)
{
    $heat = (int) preg_replace('/[^0-9]/', '', $text);

    return $heat >= 600 && $heat <= 1300 ? $heat : 0;
}

// 그릇의 옆모습을 키가 1 인 그림의 길로. 값은 [반지름, 높이]이고 가운데가 0 이다
function get_pot_path($kind)
{
    $list = array(
        '컵' => array(array(0.33, 0), array(0.34, 0.05), array(0.4, 0.12), array(0.485, 0.32), array(0.5, 0.62), array(0.5, 1)), '찻잔' => array(array(0.46, 0), array(0.48, 0.08), array(0.55, 0.19), array(0.71, 0.39), array(0.81, 0.68), array(0.87, 1)),
        '사발' => array(array(0.51, 0), array(0.52, 0.06), array(0.58, 0.16), array(0.9, 0.38), array(1.07, 0.68), array(1.15, 1)), '병' => array(array(0.2, 0), array(0.205, 0.025), array(0.23, 0.06), array(0.32, 0.19), array(0.33, 0.36), array(0.24, 0.53), array(0.115, 0.68), array(0.078, 0.83), array(0.092, 0.94), array(0.133, 1)),
        '접시' => array(array(1.7, 0), array(1.74, 0.14), array(1.82, 0.29), array(2.7, 0.47), array(3.35, 0.74), array(3.65, 1)), '항아리' => array(array(0.22, 0), array(0.225, 0.03), array(0.24, 0.07), array(0.43, 0.24), array(0.535, 0.5), array(0.44, 0.78), array(0.262, 0.93), array(0.25, 1)),
    );
    $p = isset($list[$kind]) ? $list[$kind] : $list['사발'];
    $n = count($p);
    $at = function($i, $side) use ($p) { return round($p[$i][0] * $side, 3).' '.round(1 - $p[$i][1], 3); };
    // 점 셋마다 부드럽게 잇는다
    $curve = function($from, $to, $side) use ($p, $n) {
        $step = $from < $to ? 1 : -1; $path = '';
        for ($i = $from; $i != $to; $i += $step) {
            $a = $p[max(0, min($n - 1, $i - $step))]; $b = $p[$i]; $c = $p[$i + $step]; $d = $p[max(0, min($n - 1, $i + 2 * $step))];
            $path .= sprintf('C%s %s %s %s %s %s', round(($b[0] + ($c[0] - $a[0]) / 6) * $side, 3), round(1 - $b[1] - ($c[1] - $a[1]) / 6, 3), round(($c[0] - ($d[0] - $b[0]) / 6) * $side, 3), round(1 - $c[1] + ($d[1] - $b[1]) / 6, 3), round($c[0] * $side, 3), round(1 - $c[1], 3));
        }
        return $path;
    };
    $wide = 0; foreach ($p as $row) $wide = max($wide, $row[0]);

    return array('path' => 'M'.$at(1, 1).$curve(1, $n - 1, 1).'L'.$at($n - 1, -1).$curve($n - 1, 1, -1).'Z', 'foot' => 'M'.$at(0, 1).'L'.$at(1, 1).'L'.$at(1, -1).'L'.$at(0, -1).'Z', 'wide' => round($wide, 3));
}

// 빚은 날에서 찾는 날까지: 이름 => 시각
function get_kiln_days($day)
{
    $k = get_site('kiln');
    $next = function($from, $week) { return $from + (($week - (int) date('w', $from) + 7) % 7) * 86400; };
    $dry = $day + $k['dry'] * 86400;
    $first = $next($dry, $k['first']);
    $glaze = $next($first, $k['glaze']);
    $second = $next($glaze, $k['second']);

    return array('빚는 날' => $day, '초벌' => $first, '유약' => $glaze, '재벌' => $second, '찾는 날' => $next($second, $k['open']));
}

// 쉬는 날을 빼고 앞으로 올 수 있는 날
function get_class_days($count)
{
    $rows = array();
    $open = array();
    foreach (get_site('hours') as $row) if ($row[2]) $open = array_merge($open, $row[1]);
    for ($day = strtotime(date('Y-m-d 12:00:00', G5_SERVER_TIME)); count($rows) < $count && $open; $day += 86400) if (in_array((int) date('w', $day), $open)) $rows[] = $day;

    return $rows;
}
