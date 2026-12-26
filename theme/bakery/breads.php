<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 빵 그림과 빵 나오는 시각. 그림은 위에서 내려다본 모양이고 가로세로 -100 – 100 안에 그린다.
// 구워진 정도는 css 의 --b(0 반죽 – 1 다 구움)로 정해진다. d 껍질, s 칼집과 결, w 하얀 속, t 구운 뒤에 보이는 것

function get_bread_dots($count, $seed, $draw)
{
    $html = '';
    for ($i = 0; $i < $count; $i++) {
        $rand = array();
        for ($j = 0; $j < 5; $j++) { $seed = ($seed * 16807) % 2147483647; $rand[] = $seed / 2147483647; }
        $html .= $draw($rand, $i);
    }
    return $html;
}

// 그림 이름 => array(껍질색, 진한색, 테두리 모양, 그 위에 그리는 것)
function get_bread_arts()
{
    static $arts = null;
    if ($arts !== null) return $arts;

    $arts = array();
    $gloss = function ($x, $y, $rx, $ry, $turn = 0) { return '<ellipse class="g" cx="'.$x.'" cy="'.$y.'" rx="'.$rx.'" ry="'.$ry.'" transform="rotate('.$turn.' '.$x.' '.$y.')"/>'; };

    // 식빵: 봉우리 셋
    $arts['loaf'] = array('#d98d3c', '#8a4715', 'M-84 28C-94 -8 -82 -44 -54 -45C-42 -46 -33 -42 -28 -36C-20 -46 -10 -49 0 -49C10 -49 20 -46 28 -36C33 -42 42 -46 54 -45C82 -44 94 -8 84 28C80 42 68 46 54 46H-54C-68 46 -80 42 -84 28Z',
        '<path class="s" d="M-28 -36C-22 -14 -23 14 -29 45M28 -36C22 -14 23 14 29 45" stroke-width="4"/>'.$gloss(-56, -18, 14, 9, -14).$gloss(0, -22, 15, 9).$gloss(55, -18, 14, 9, 14));

    // 소금빵: 말아 올린 결과 굵은 소금
    $arts['salt'] = array('#e09a45', '#9a5317', 'M-88 16C-80 -6 -62 -20 -44 -28C-30 -44 -14 -50 2 -49C20 -49 34 -42 46 -29C64 -20 80 -6 88 14C76 26 62 28 50 30C36 40 18 44 0 44C-18 44 -36 40 -48 30C-62 29 -76 28 -88 16Z',
        '<path class="s" d="M-44 -28C-34 -12 -36 14 -48 30M-22 -43C-8 -16 -10 18 -26 41M22 -43C12 -16 12 18 26 41M46 -29C38 -12 40 14 50 30" stroke-width="4"/>'.$gloss(1, -26, 9, 14).$gloss(-31, -14, 5, 11, 12).$gloss(33, -14, 5, 11, -12)
        .'<g class="t">'.get_bread_dots(15, 41, function ($r) { return '<rect x="'.round(-26 + $r[0] * 50).'" y="'.round(-22 + $r[1] * 40).'" width="'.round(4 + $r[2] * 4, 1).'" height="'.round(4 + $r[3] * 3, 1).'" fill="#fff" stroke="#c98c4a" stroke-width="0.7" transform="rotate('.round($r[4] * 80).' '.round(-26 + $r[0] * 50).' '.round(-22 + $r[1] * 40).')"/>'; }).'</g>');

    // 크루아상: 초승달로 이어진 일곱 마디
    $crescent = '';
    foreach (array(array(-78, 38, 15, 22, 52), array(78, 38, 15, 22, -52), array(-61, 8, 22, 31, 34), array(61, 8, 22, 31, -34), array(-34, -14, 25, 40, 16), array(34, -14, 25, 40, -16), array(0, -22, 27, 45, 0)) as $row) {
        list($x, $y, $rx, $ry, $turn) = $row;
        $crescent .= '<g transform="translate('.$x.' '.$y.') rotate('.$turn.')"><ellipse class="d" rx="'.$rx.'" ry="'.$ry.'"/><ellipse class="l" rx="'.$rx.'" ry="'.$ry.'"/><path class="s" d="M-'.round($rx * 0.5).' -'.round($ry * 0.7).'C-'.round($rx * 0.2).' -'.round($ry * 0.2).' -'.round($rx * 0.2).' '.round($ry * 0.3).' -'.round($rx * 0.5).' '.round($ry * 0.72).'M'.round($rx * 0.42).' -'.round($ry * 0.76).'C'.round($rx * 0.62).' -'.round($ry * 0.2).' '.round($rx * 0.62).' '.round($ry * 0.3).' '.round($rx * 0.4).' '.round($ry * 0.76).'" stroke-width="2"/><ellipse class="g" cx="1" cy="-'.round($ry * 0.42).'" rx="'.round($rx * 0.3).'" ry="'.round($ry * 0.26).'"/></g>';
    }
    $arts['croissant'] = array('#dd8f35', '#8d4712', 'M-92 48C-94 20 -80 -18 -56 -40C-36 -60 -18 -68 0 -68C18 -68 36 -60 56 -40C80 -18 94 20 92 48C88 60 72 58 64 48C52 32 34 24 0 23C-34 24 -52 32 -64 48C-72 58 -88 60 -92 48Z', $crescent, true);

    // 단팥빵: 반질반질한 둥근 빵과 검은깨
    $arts['redbean'] = array('#b9601f', '#6d2f0b', 'M-66 0A66 64 0 1 1 66 0A66 64 0 1 1 -66 0Z',
        '<ellipse class="s" rx="27" ry="25" stroke-width="2.5"/>'.$gloss(-24, -31, 23, 12, -32).'<g class="t">'.get_bread_dots(26, 97, function ($r) { $a = $r[0] * 6.283; $d = sqrt($r[1]) * 19; return '<ellipse cx="'.round(cos($a) * $d, 1).'" cy="'.round(sin($a) * $d, 1).'" rx="3.1" ry="1.7" fill="#221813" transform="rotate('.round($r[2] * 180).' '.round(cos($a) * $d, 1).' '.round(sin($a) * $d, 1).')"/>'; }).'</g>');

    // 바게트: 비스듬한 칼집 다섯
    $slash = '';
    for ($i = 0; $i < 5; $i++) { $x = -62 + $i * 31; $slash .= '<g transform="translate('.$x.' 0) rotate(-24)"><path class="s" d="M-22 3C-10 -12 12 -12 23 -3" stroke-width="4"/><path class="w" d="M-22 3C-10 -10 12 -10 23 -3C12 8 -10 9 -22 3Z"/></g>'; }
    $arts['baguette'] = array('#d2812f', '#7f3f10', 'M-101 0C-98 -15 -82 -22 -62 -24C-20 -28 20 -28 62 -24C82 -22 98 -15 101 0C98 15 82 22 62 24C20 28 -20 28 -62 24C-82 22 -98 15 -101 0Z', $slash);

    // 치아바타: 밀가루를 뒤집어쓴 네모난 빵
    $arts['ciabatta'] = array('#d6a262', '#95602a', 'M-74 -30C-66 -50 -40 -44 -14 -47C18 -50 56 -52 70 -36C82 -20 78 14 72 32C62 48 34 43 8 46C-24 49 -60 50 -72 34C-82 16 -82 -12 -74 -30Z',
        '<path class="s" d="M-50 -20C-20 -30 14 -14 48 -25M-56 14C-24 4 8 24 54 10" stroke-width="2.4"/><g class="f">'.get_bread_dots(38, 13, function ($r) { return '<ellipse cx="'.round(-62 + $r[0] * 124).'" cy="'.round(-34 + $r[1] * 68).'" rx="'.round(4 + $r[2] * 14).'" ry="'.round(2 + $r[3] * 5).'" transform="rotate('.round($r[4] * 40 - 20).' '.round(-62 + $r[0] * 124).' '.round(-34 + $r[1] * 68).')"/>'; }).'</g>');

    // 소보로: 오돌토돌한 껍질
    $arts['soboro'] = array('#d9a157', '#94601f', 'M-68 0A68 65 0 1 1 68 0A68 65 0 1 1 -68 0Z',
        get_bread_dots(84, 29, function ($r, $i) { $a = $r[0] * 6.283; $d = sqrt($r[1]) * 58; $x = round(cos($a) * $d, 1); $y = round(sin($a) * $d * 0.95, 1); $s = 5 + $r[2] * 7; return '<circle class="s2" cx="'.($x + 1.6).'" cy="'.($y + 2.4).'" r="'.round($s, 1).'"/><circle class="'.($i % 3 ? 'd2' : 'd3').'" cx="'.$x.'" cy="'.$y.'" r="'.round($s, 1).'"/>'; }));

    // 베이글: 고리와 참깨
    $arts['bagel'] = array('#c97a2c', '#7b3c0e', 'M-68 0A68 66 0 1 1 68 0A68 66 0 1 1 -68 0ZM-19 0A19 18 0 1 0 19 0A19 18 0 1 0 -19 0Z',
        '<path class="g is_line" d="M-40 -22C-28 -44 0 -52 24 -44"/><g class="t">'.get_bread_dots(58, 71, function ($r) { $a = $r[0] * 6.283; $d = 30 + $r[1] * 30; return '<ellipse cx="'.round(cos($a) * $d, 1).'" cy="'.round(sin($a) * $d, 1).'" rx="3.6" ry="2" fill="#fbe9c4" stroke="#b8803c" stroke-width="0.6" transform="rotate('.round($r[2] * 180).' '.round(cos($a) * $d, 1).' '.round(sin($a) * $d, 1).')"/>'; }).'</g>');

    // 시나몬롤: 소용돌이와 하얀 설탕물
    $spiral = '';
    for ($a = 0; $a <= 1080; $a += 12) { $d = 5 + $a / 1080 * 56; $spiral .= ($a ? 'L' : 'M').round(cos(deg2rad($a)) * $d, 1).' '.round(sin(deg2rad($a)) * $d * 0.96, 1); }
    $arts['cinnamon'] = array('#dfa054', '#8a4513', 'M-70 4C-72 -36 -40 -66 0 -67C40 -67 70 -38 69 2C70 38 42 66 4 66C-32 68 -66 44 -70 4Z',
        '<path class="s" d="'.$spiral.'" stroke-width="8"/>'.$gloss(-34, -36, 16, 7, -44).'<path class="t ice" d="M-58 -20C-30 -34 -34 6 -8 -8C14 -20 -4 -50 22 -46C44 -42 26 -10 50 -6M-46 34C-26 16 -12 50 8 32C26 16 32 40 52 26"/>');

    // 마들렌: 조개
    $ribs = '';
    for ($i = -4; $i <= 4; $i++) $ribs .= 'M0 62Q'.($i * 9).' 10 '.round($i * 14.5).' '.round(-58 + abs($i) * abs($i) * 2.7);
    $arts['madeleine'] = array('#e5a94f', '#a4611a', 'M0 74C-14 74 -20 60 -28 44C-42 22 -62 4 -62 -20C-62 -30 -54 -36 -48 -38C-46 -50 -36 -56 -28 -54C-22 -64 -8 -68 0 -62C8 -68 22 -64 28 -54C36 -56 46 -50 48 -38C54 -36 62 -30 62 -20C62 4 42 22 28 44C20 60 14 74 0 74Z',
        '<path class="s" d="'.$ribs.'" stroke-width="3"/>'.$gloss(-22, -26, 6, 18, 14));

    // 깜빠뉴: 밀가루 고리와 이삭 칼집
    $rings = '';
    foreach (array(66, 53, 40, 27) as $d) $rings .= '<ellipse rx="'.$d.'" ry="'.round($d * 0.97).'"/>';
    $ear = '<path class="w" d="M-4 62C-12 20 -12 -20 -3 -62C10 -20 10 20 -4 62Z"/>';
    foreach (array(-1, 1) as $side) for ($i = 0; $i < 3; $i++) $ear .= '<path class="w" d="M'.($side * 13).' '.(38 - $i * 30).'Q'.($side * 27).' '.(24 - $i * 30).' '.($side * 36).' '.(2 - $i * 28).'Q'.($side * 19).' '.(10 - $i * 28).' '.($side * 13).' '.(38 - $i * 30).'Z"/>';
    $arts['campagne'] = array('#b5692a', '#65300c', 'M-80 2A80 76 0 1 1 80 -2A80 78 0 1 1 -80 2Z', '<g class="ring">'.$rings.'</g>'.$ear);

    // 포카치아: 손가락 자국, 로즈마리, 방울토마토
    $holes = '';
    for ($i = 0; $i < 12; $i++) { $x = -60 + ($i % 4) * 39 + ($i % 3) * 3; $y = -36 + (int) ($i / 4) * 36 + ($i % 2) * 5; $holes .= '<ellipse class="s2" cx="'.$x.'" cy="'.$y.'" rx="9" ry="7"/><ellipse class="g" cx="'.($x + 2).'" cy="'.($y + 4).'" rx="5" ry="2.4"/>'; }
    $sprig = '';
    foreach (array(array(-34, -18, 24), array(26, 14, -38), array(48, -34, 70), array(-52, 34, -16)) as $row) { $sprig .= '<g transform="translate('.$row[0].' '.$row[1].') rotate('.$row[2].')"><path d="M-17 0H17" stroke="#3e5a2a" stroke-width="2"/>'; for ($i = -3; $i <= 3; $i++) $sprig .= '<path d="M'.($i * 5).' 0l5 -8M'.($i * 5).' 0l5 8" stroke="#567a37" stroke-width="2.6" stroke-linecap="round"/>'; $sprig .= '</g>'; }
    $tomato = '';
    foreach (array(array(-20, 24), array(20, -28), array(62, 22), array(-62, -4)) as $row) $tomato .= '<g transform="translate('.$row[0].' '.$row[1].')"><circle r="12" fill="#cf3a22"/><circle r="8.6" fill="#ea6440"/><path d="M0 -7V7M-7 0H7" stroke="#f6b06a" stroke-width="2.4"/></g>';
    $arts['focaccia'] = array('#e0a03f', '#97591a', 'M-78 -58C-50 -66 50 -66 78 -58C90 -40 90 40 78 58C50 66 -50 66 -78 58C-90 40 -90 -40 -78 -58Z', $holes.'<g class="t">'.$tomato.$sprig.'</g>');

    return $arts;
}

// 빵 그림을 한 번만 적어 두는 곳. 화면에서는 get_bread_use 로 가져다 쓴다
function print_bread_defs($keys)
{
    $arts = get_bread_arts();
    echo '<svg width="0" height="0" class="bk_defs" aria-hidden="true"><defs><radialGradient id="bk_l" cx="0.4" cy="0.32" r="0.72"><stop offset="0" stop-color="#fff" stop-opacity="0.3"/><stop offset="0.5" stop-color="#fff" stop-opacity="0"/><stop offset="0.72" stop-color="#6b2d06" stop-opacity="0"/><stop offset="1" stop-color="#6b2d06" stop-opacity="0.62"/></radialGradient></defs>';
    foreach (array_unique($keys) as $key) {
        list($crust, $deep, $shape, $detail) = $arts[$key];
        $body = isset($arts[$key][4]) ? $detail : '<path class="d" fill-rule="evenodd" d="'.$shape.'"/>'.$detail.'<path class="l" fill-rule="evenodd" d="'.$shape.'"/>';
        echo '<symbol id="bk_'.$key.'" viewBox="-110 -110 220 220" overflow="visible"><g class="bread" style="--crust:'.$crust.';--deep:'.$deep.'"><g class="crumb">'.get_bread_dots(16, crc32($key) % 9000 + 3, function ($r) { $a = $r[0] * 6.283; $d = 8 + $r[1] * 52; return '<circle cx="'.round(cos($a) * $d).'" cy="'.round(sin($a) * $d).'" r="'.round(1.6 + $r[2] * 4, 1).'"/>'; }).'</g><g class="body"><path class="shade" fill-rule="evenodd" d="'.$shape.'"/>'.$body.'</g></g></symbol>';
    }
    echo '</svg>';
}

function get_bread_use($key, $style='')
{
    return '<svg class="loaf" viewBox="-110 -110 220 220" aria-hidden="true"'.($style ? ' style="'.$style.'"' : '').'><use href="#bk_'.$key.'" x="-110" y="-110" width="220" height="220"/></svg>';
}

// '09:30' 을 9.5 로, 9.5 를 '9:30' 으로
function get_bread_hour($time)
{
    $time = explode(':', trim($time).':0');
    return (int) $time[0] + (int) $time[1] / 60;
}
function get_bread_clock($hour)
{
    $min = (int) round($hour * 60);
    return (int) ($min / 60).':'.sprintf('%02d', $min % 60);
}

// 빵으로 쓰는 상품. 여분필드 1 그림 이름, 2 나오는 시각(하루 두 번이면 9:00,16:30), 3 보통 다 나가는 시각(같은 차례)
function get_bread_list($ca_id, $now)
{
    $list = array();
    $arts = get_bread_arts();
    foreach (get_site_items(12, $ca_id) as $item) {
        if (!preg_match('/^[\d:, ]+$/', $item['it_2'])) continue;
        $times = array();
        $gones = explode(',', $item['it_3']);
        foreach (explode(',', $item['it_2']) as $k => $out) {
            $out = get_bread_hour($out);
            $gone = empty($gones[$k]) ? 20 : max($out + 0.25, get_bread_hour($gones[$k]));
            if ($item['is_soldout'] && $out <= $now) $gone = min($gone, max($out, $now)); // 쇼핑몰에서 품절이면 지금부터 없다
            $times[] = array(round($out, 4), round($gone, 4));
        }
        $list[] = array('art' => isset($arts[$item['it_1']]) ? $item['it_1'] : 'redbean', 'name' => $item['name'], 'times' => $times, 'item' => $item);
    }
    usort($list, function ($a, $b) { return $a['times'][0][0] < $b['times'][0][0] ? -1 : (int) ($a['times'][0][0] > $b['times'][0][0]); });
    return $list;
}

// 그 시각에 얼마나 부풀고(r) 구워졌는지(b), 얼마나 없어졌는지(gone), 몇 번째 굽는 것인지(k). 저녁에는 내일 구울 반죽이 놓인다. js/home.js 의 셈과 같다
function get_bread_state($times, $t, $order=0)
{
    $in = function ($v) { return max(0, min(1, $v)); };
    foreach ($times as $k => $row) {
        list($out, $gone) = $row;
        if ($t >= $gone) continue;
        if ($k && $t < $out - 1.6) return array('r' => 1, 'b' => 1, 'gone' => 1, 'k' => $k - 1);
        return array('r' => round(max(0.62, min(1, 1 + ($t - $out + 0.5) * 0.152)), 3), 'b' => round($in(1 + ($t - $out) / 0.7), 3), 'gone' => round(max($in(($t - $gone) / 0.12 + 1), $k ? $in(1 - ($t - $out + 1.6) / 0.1) : 0), 3), 'k' => $k);
    }
    $next = $in(($t - 20.4 - $order * 0.05) / 0.15);
    return $next > 0 ? array('r' => 0.62, 'b' => 0, 'gone' => round(1 - $next, 3), 'k' => 0) : array('r' => 1, 'b' => 1, 'gone' => 1, 'k' => count($times) - 1);
}

// 65분을 '1시간 5분' 으로
function get_bread_span($hours)
{
    $min = max(1, (int) ceil(round($hours * 60, 2)));
    return trim(($min >= 60 ? (int) ($min / 60).'시간 ' : '').($min % 60 ? ($min % 60).'분' : ''));
}

// 시간표 한 줄의 말과 모양
function get_bread_status($row, $t)
{
    list($out, $gone) = $row;
    if ($t >= $gone) return array('다 나갔습니다', 'is_gone');
    if ($t >= $out) return $t - $out < 0.25 ? array('방금 나왔습니다', 'is_hot') : array('있습니다', 'is_in');
    return $t > $out - 0.7 ? array('굽는 중, '.get_bread_span($out - $t).' 뒤', 'is_oven') : array(get_bread_span($out - $t).' 뒤', '');
}

// 그 시각에 가장 크게 할 말. 빵 번호들과 그 뒤에 붙는 말
function get_bread_say($breads, $t, $close, $first)
{
    $hot = $next = null;
    $left = array();
    foreach ($breads as $i => $bread) foreach ($bread['times'] as $row) {
        if ($row[0] <= $t && $t < $row[1]) { $left[$i] = $i; if ($t - $row[0] < 0.25 && (!$hot || $row[0] > $hot[0])) $hot = array($row[0], $i); }
        if ($row[0] > $t && (!$next || $row[0] < $next[0])) $next = array($row[0], $i);
    }
    if ($t < $close) {
        if ($hot) return array(array($hot[1]), $t - $hot[0] < 0.05 ? '방금 나왔습니다' : '나온 지 '.(int) floor(round(($t - $hot[0]) * 60, 2)).'분');
        if ($next) return array(array($next[1]), get_bread_span($next[0] - $t).' 뒤');
        if ($left) return array(array_slice(array_values($left), 0, 3), '남았습니다');
    }
    return array($breads ? array(0) : array(), $first);
}

// 오늘 해가 뜨고 지는 시각
function get_bread_sun($place)
{
    $sun = date_sun_info(strtotime(G5_TIME_YMD.' 12:00:00'), $place[0], $place[1]);
    $list = array();
    foreach (array('sunrise', 'sunset') as $key) $list[] = round(date('G', $sun[$key]) + date('i', $sun[$key]) / 60, 3);
    return $list;
}

// 4시부터 22시까지 반 시간마다의 하늘빛. $colors 는 밤, 새벽, 해 뜰 때, 아침, 한낮, 늦은 오후, 해 질 때, 어스름, 밤
function get_bread_tints($colors, $sun)
{
    list($rise, $set) = $sun;
    $stops = array($rise - 1.7, $rise - 0.6, $rise, $rise + 1.2, ($rise + $set) / 2, $set - 1.8, $set - 0.2, $set + 0.7, $set + 1.6);
    $list = array();
    for ($t = 4; $t <= 22; $t += 0.5) {
        $k = 0;
        while ($k < 7 && $t > $stops[$k + 1]) $k++;
        $at = max(0, min(1, ($t - $stops[$k]) / ($stops[$k + 1] - $stops[$k])));
        $rgb = array();
        for ($c = 0; $c < 3; $c++) { $a = hexdec(substr($colors[$k], 1 + $c * 2, 2)); $b = hexdec(substr($colors[$k + 1], 1 + $c * 2, 2)); $rgb[] = (int) round($a + ($b - $a) * $at); }
        $list[] = $rgb;
    }
    return $list;
}

// 그 시각의 빛: 하늘빛, 글자를 밝게 할지, 해의 자리와 높이, 그림자
function get_bread_light($tints, $sun, $t)
{
    $at = ($t - 4) * 2;
    $k = min(count($tints) - 2, (int) $at);
    $rgb = array();
    $lum = 0;
    foreach (array(0.2126, 0.7152, 0.0722) as $c => $weight) {
        $rgb[$c] = (int) round($tints[$k][$c] + ($tints[$k + 1][$c] - $tints[$k][$c]) * ($at - $k));
        $v = $rgb[$c] / 255;
        $lum += $weight * ($v <= 0.03928 ? $v / 12.92 : pow(($v + 0.055) / 1.055, 2.4));
    }
    $p = ($t - $sun[0]) / ($sun[1] - $sun[0]);
    $high = $p > 0 && $p < 1 ? sin($p * M_PI) : 0;
    return array('dim' => $lum < 0.19, 'style' => '--tint:rgb('.implode(',', $rgb).');--at:'.round(($t - 4) / 18, 4).';--p:'.round(max(0, min(1, $p)), 4).';--high:'.round($high, 3).';--lamp:'.($t < 20.3 ? round(max(0, 1 - $high * 5), 3) : 0).';--sx:'.round($high ? (0.5 - $p) * 34 : 0, 1).';--sy:'.round(8 + ($high ? (1 - $high) * 8 : 0), 1));
}
