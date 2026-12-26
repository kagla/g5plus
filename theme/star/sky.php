<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 달과 행성, 뜨고 지는 시각을 셈한다. 바깥에서 받아 오는 자료 없이 날짜만으로 구한다. 자리는 site.php 의 place 다.

// 삭(달이 없는 때)의 시각. $k 는 2000년 1월의 삭부터 센 차례
function get_new_moon($k)
{
    $T = $k / 1236.85;
    $r = M_PI / 180;
    $m = (2.5534 + 29.1053567 * $k) * $r;
    $n = (201.5643 + 385.81693528 * $k) * $r;
    $f = (160.7108 + 390.67050284 * $k) * $r;
    $day = 2451550.09766 + 29.530588861 * $k + 0.00015437 * $T * $T
        - 0.4072 * sin($n) + 0.17241 * sin($m) + 0.01608 * sin(2 * $n) + 0.01039 * sin(2 * $f) + 0.00739 * sin($n - $m) - 0.00514 * sin($n + $m) + 0.00208 * sin(2 * $m) - 0.00111 * sin($n - 2 * $f);

    return (int) round(($day - 2440587.5) * 86400) - 70;
}

// 그때의 달: 0 과 1 은 그믐, 0.5 는 보름. array(달의 차례, 다음 삭)
function get_moon_phase($time)
{
    $k = floor(($time - 947182440) / 2551442.9) - 1;
    while (get_new_moon($k + 1) <= $time) $k++;
    $a = get_new_moon($k);
    $b = get_new_moon($k + 1);

    return array(($time - $a) / ($b - $a), $b);
}

// 달 그림. 밝은 쪽만 그린다
function get_moon_path($phase)
{
    $x = round(abs(cos($phase * 2 * M_PI)), 3);
    if ($phase < 0.5) return 'M0-1A1 1 0 0 1 0 1A'.$x.' 1 0 0 '.($phase < 0.25 ? 0 : 1).' 0-1Z';

    return 'M0-1A1 1 0 0 0 0 1A'.$x.' 1 0 0 '.($phase > 0.75 ? 1 : 0).' 0-1Z';
}

// 달이 없는 밤인지: 삭의 엿새 전부터 나흘 뒤까지 문을 연다
function is_dark_night($time)
{
    list($phase, $next) = get_moon_phase($time);

    return ($next - $time) < 6.2 * 86400 || $phase * 29.53 < 4.2;
}

// 다음 그믐밤: 해 지는 시각과 이튿날 해 뜨는 시각
function get_dark_night($time)
{
    $place = get_site('place');
    list($phase, $next) = get_moon_phase($time - 86400);
    $day = strtotime(date('Y-m-d', $next - 12 * 3600).' 12:00:00'); // 삭에 가장 가까운 밤의 낮 열두 시
    if ($day + 64800 < $time) { list($phase, $next) = get_moon_phase($time + 86400 * 2); $day = strtotime(date('Y-m-d', $next - 12 * 3600).' 12:00:00'); }
    $a = date_sun_info($day, $place[0], $place[1]);
    $b = date_sun_info($day + 86400, $place[0], $place[1]);

    return array('day' => $day, 'set' => $a['sunset'], 'rise' => $b['sunrise'], 'dark' => $a['astronomical_twilight_end'], 'light' => $b['astronomical_twilight_begin']);
}

// 항성시(라디안)
function get_star_time($time)
{
    $place = get_site('place');

    return deg2rad(fmod(280.46061837 + 360.98564736629 * ($time / 86400 - 10957.5) + $place[1], 360));
}

// 별이 땅에서 얼마나 높이 있는지(도). 적경은 시, 적위는 도
function get_star_height($ra, $dec, $time)
{
    $place = get_site('place');
    $h = get_star_time($time) - $ra * M_PI / 12;
    $lat = deg2rad($place[0]);

    return rad2deg(asin(sin($lat) * sin(deg2rad($dec)) + cos($lat) * cos(deg2rad($dec)) * cos($h)));
}

// 행성의 자리: 이름 => array(적경, 적위, 밝기 등급, 빛깔)
function get_planets($time)
{
    $T = ($time / 86400 - 10957.5) / 36525;
    $orbit = array( // 긴반지름, 이심률, 기울기, 평균 황경, 근일점 황경, 승교점, 뒤의 넷은 100년마다의 변화
        '지구' => array(1.00000261, 0.01671123, -0.00001531, 100.46457166, 102.93768193, 0, 35999.37244981, 0.32327364, 0, 0),
        '금성' => array(0.72333566, 0.00677672, 3.39467605, 181.9790995, 131.60246718, 76.67984255, 58517.81538729, 0.00268329, -0.27769418, 0),
        '화성' => array(1.52371034, 0.0933941, 1.84969142, -4.55343205, -23.94362959, 49.55953891, 19140.30268499, 0.44441088, -0.29257343, 0),
        '목성' => array(5.202887, 0.04838624, 1.30439695, 34.39644051, 14.72847983, 100.47390909, 3034.74612775, 0.21252668, 0.20469106, 0),
        '토성' => array(9.53667594, 0.05386179, 2.48599187, 49.95424423, 92.59887831, 113.66242448, 1222.49362201, -0.41897216, -0.28867794, 0),
    );
    $look = array('금성' => array(-4.3, 0.1), '화성' => array(-0.6, 1.6), '목성' => array(-2.4, 0.4), '토성' => array(0.7, 0.7));
    $at = array();
    foreach ($orbit as $name => $o) {
        $node = deg2rad($o[5] + $o[8] * $T);
        $peri = deg2rad($o[4] + $o[7] * $T);
        $mean = deg2rad(fmod($o[3] + $o[6] * $T, 360)) - $peri;
        for ($i = 0, $e = $mean; $i < 8; $i++) $e = $mean + $o[1] * sin($e);
        $x = $o[0] * (cos($e) - $o[1]);
        $y = $o[0] * sqrt(1 - $o[1] * $o[1]) * sin($e);
        $r = sqrt($x * $x + $y * $y);
        $u = atan2($y, $x) + $peri - $node;
        $tilt = deg2rad($o[2]);
        $at[$name] = array($r * (cos($node) * cos($u) - sin($node) * sin($u) * cos($tilt)), $r * (sin($node) * cos($u) + cos($node) * sin($u) * cos($tilt)), $r * sin($u) * sin($tilt));
    }
    $list = array();
    $lean = deg2rad(23.4393);
    foreach ($look as $name => $row) {
        $x = $at[$name][0] - $at['지구'][0];
        $y = $at[$name][1] - $at['지구'][1];
        $z = $at[$name][2] - $at['지구'][2];
        $b = $y * cos($lean) - $z * sin($lean);
        $c = $y * sin($lean) + $z * cos($lean);
        $list[$name] = array(round(fmod(atan2($b, $x) * 12 / M_PI + 24, 24), 3), round(rad2deg(atan2($c, sqrt($x * $x + $b * $b))), 2), $row[0], $row[1]);
    }

    return $list;
}

// 글에 적은 '본 것'에서 하늘의 자리를 찾는다. 모르는 이름이면 빈 배열
function get_sky_spot($name, $planets)
{
    $name = str_replace(' ', '', $name);
    if (mb_strlen($name, 'UTF-8') < 2) return array();
    foreach (array($planets, get_site('sky')) as $list) foreach ($list as $key => $row) if (strpos($name, str_replace(' ', '', $key)) !== false || strpos(str_replace(' ', '', $key), $name) !== false) return array($row[0], $row[1]);

    return array();
}

// 그날 밤 보이는 것: 어두운 동안 15도보다 높이 있는 때. 자정이 24 인 시각으로 돌려준다
function get_night_list($night, $planets, $count)
{
    $rows = array();
    $zero = $night['day'] - 43200;
    foreach (get_site('sky') as $name => $row) {
        if (empty($row[4])) continue;
        $spot = isset($planets[$name]) ? $planets[$name] : $row;
        $from = $to = $top = 0;
        for ($t = $night['set'] + 2400; $t <= $night['rise'] - 2400; $t += 600) {
            $h = get_star_height($spot[0], $spot[1], $t);
            if ($h < 15) { if ($from) break; continue; }
            if (!$from) $from = $t;
            $to = $t;
            if ($h > $top) { $top = $h; $best = $t; }
        }
        if ($from && $to - $from > 3600) $rows[] = array('name' => $name, 'kind' => $row[2], 'gear' => $row[3], 'text' => $row[4], 'from' => ($from - $zero) / 3600, 'to' => ($to - $zero) / 3600, 'best' => ($best - $zero) / 3600, 'top' => $top);
    }
    usort($rows, function($a, $b) { return $a['from'] + $a['to'] < $b['from'] + $b['to'] ? -1 : 1; });

    return array_slice($rows, 0, $count);
}
