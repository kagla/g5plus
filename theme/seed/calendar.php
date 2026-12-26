<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 심는 때를 셈한다. 날짜는 1월 1일을 0 으로 하는 0~364 의 수로 다룬다(2월 29일은 28일로 본다). js/home.js 에도 같은 셈이 있다.

// 3.15 처럼 적은 날짜를 수로
function get_seed_day($month, $day)
{
    $starts = array(0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334);

    return $starts[$month - 1] + min((int) $day, array(31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31)[$month - 1]) - 1;
}

// '3.15-4.10,8.20-9.10' 을 array(array(73, 99), array(231, 252)) 로. 해를 넘기면 뒤의 수가 더 작다.
function get_seed_ranges($text)
{
    $list = array();
    foreach (explode(',', $text) as $part) if (preg_match('/^\s*(\d+)\.(\d+)\s*-\s*(\d+)\.(\d+)\s*$/', $part, $m) && $m[1] >= 1 && $m[1] <= 12 && $m[3] >= 1 && $m[3] <= 12) $list[] = array(get_seed_day((int) $m[1], $m[2]), get_seed_day((int) $m[3], $m[4]));

    return $list;
}

// 그날이 어느 기간에 드는지
function is_seed_day($ranges, $day)
{
    foreach ($ranges as $r) if (($day - $r[0] + 365) % 365 <= ($r[1] - $r[0] + 365) % 365) return true;

    return false;
}

// 그날의 자란 정도(0~1)와 열매가 달린 정도(0~1)
function get_seed_growth($sow, $pick, $day)
{
    $best = array(0, 0);
    foreach ($sow as $i => $s) {
        if (!isset($pick[$i])) continue;
        $grow = ($pick[$i][0] - $s[0] + 365) % 365;
        $keep = ($pick[$i][1] - $pick[$i][0] + 365) % 365;
        $t = ($day - $s[0] + 365) % 365;
        if ($t < $grow) { $k = $t / $grow; $now = array($k * $k * (3 - 2 * $k), max(0, ($k - 0.78) / 0.22)); }
        else if ($t <= $grow + $keep) $now = array(1, 1);
        else { $k = max(0, 1 - ($t - $grow - $keep) / 12); $now = array($k, $k); }
        if ($now[0] > $best[0]) $best = $now;
    }

    return array(round($best[0], 3), round($best[1], 3));
}

// 첫 화면에 서는 작물: 여분필드에 때를 적은 상품들
function get_seed_crops()
{
    $list = array();
    $plants = include(G5_THEME_PATH.'/plants.php');
    foreach (get_site_items(40) as $item) {
        if (empty($plants[$item['it_5']])) continue;
        $sow = get_seed_ranges($item['it_3']);
        if (!$sow) continue;
        $list[] = array('item' => $item, 'key' => $item['it_5'], 'name' => get_text($item['it_1']), 'places' => array_map('trim', explode(',', $item['it_2'])), 'sow' => $sow, 'pick' => get_seed_ranges($item['it_4']), 'always' => ($sow[0][1] - $sow[0][0]) > 330, 'art' => $plants[$item['it_5']]);
    }

    return $list;
}

// 올해의 24절기: array(이름, 날짜 수). 해의 황경이 15도를 지나는 날이다.
function get_seed_terms($year)
{
    $names = array('소한', '대한', '입춘', '우수', '경칩', '춘분', '청명', '곡우', '입하', '소만', '망종', '하지', '소서', '대서', '입추', '처서', '백로', '추분', '한로', '상강', '입동', '소설', '대설', '동지');
    $sun = function ($day) use ($year) { // 한국 시각 자정의 황경
        $n = (gmmktime(0, 0, 0, 1, 1 + $day, $year) - 32400 - gmmktime(12, 0, 0, 1, 1, 2000)) / 86400;
        $g = deg2rad(357.528 + 0.9856003 * $n);

        return fmod(280.460 + 0.9856474 * $n + 1.915 * sin($g) + 0.020 * sin(2 * $g) - 0.0057 + 3600, 360);
    };
    $list = array();
    $before = (int) floor($sun(0) / 15);
    for ($day = 1; $day <= 366 && count($list) < 24; $day++) {
        $now = (int) floor($sun($day) / 15);
        if ($now !== $before) $list[] = array($names[($now - 19 + 24) % 24], min(364, (int) get_seed_day((int) gmdate('n', gmmktime(0, 0, 0, 1, $day, $year)), gmdate('j', gmmktime(0, 0, 0, 1, $day, $year)))));
        $before = $now;
    }

    return $list;
}

// 해 뜨고 지는 시각 365일치. 업체 정보의 sun 에 적은 위도와 경도로 셈한다. 하루를 '0744-1718' 로 적는다.
function get_seed_suns($year, $place)
{
    $list = array();
    for ($i = 0; $i < 365; $i++) {
        $time = gmmktime(3, 0, 0, 1, 1 + $i, $year); // 한국 시각 정오
        $sun = date_sun_info($time, $place[0], $place[1]);
        $list[] = gmdate('Hi', $sun['sunrise'] + 32400).'-'.gmdate('Hi', $sun['sunset'] + 32400);
    }

    return $list;
}

// 작물 그림 한 그루. $grow 는 get_seed_growth 의 값, $box 는 보일 네모(svg 의 viewBox)나 fit, ground
function get_seed_plant($art, $grow, $class='', $box='-60 -186 120 284')
{
    if ($box === 'fit') { // 다 자란 그림이 꽉 차게
        $size = max(96, $art['h'] + $art['d'] + 6);
        $box = (-$size / 2).' '.(-$art['h'] - 3).' '.$size.' '.$size;
    }
    if ($box === 'ground') { // 자란 만큼 다가가서, 땅이 언제나 아래에서 3분의 1에 오게
        $size = round(max(64, $art['h'] * max($grow[0], $art['still'] ? 1 : 0) / 0.6, $art['d'] * $grow[0] / 0.3));
        $box = (-$size / 2).' '.round(-$size * 0.66, 1).' '.$size.' '.$size;
    }

    return '<svg viewBox="'.$box.'" class="plant'.($class ? ' '.$class : '').'" style="--g:'.$grow[0].';--f:'.$grow[1].'" aria-hidden="true">'.$art['still'].'<g class="down">'.$art['down'].'</g><g class="up">'.$art['up'].'</g><g class="fruit">'.$art['fruit'].'</g></svg>';
}
