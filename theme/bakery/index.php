<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));
include_once(G5_THEME_PATH.'/breads.php');

$home = get_site('home');
$now = date('G', G5_SERVER_TIME) + date('i', G5_SERVER_TIME) / 60;
$at = max(4, min(22, $now));
$breads = get_bread_list('10', $now);
if (!$breads) {
    print_site_starter();
    include_once(get_theme_path('tail.php'));
    return;
}
$sun = get_bread_sun(get_site('sun'));
$tints = get_bread_tints($home['tints'], $sun);
$light = get_bread_light($tints, $sun, $at);

// 다음에 문 여는 날. 오늘 쉬면 하루 종일 그날의 첫 빵을 말한다
$opens = array();
foreach (get_site('hours') as $row) foreach ($row[1] as $day) $opens[$day] = $row[2] !== '';
$today = (int) date('w', G5_SERVER_TIME);
$is_closed = empty($opens[$today]);
$skip = 1;
while ($skip < 7 && empty($opens[($today + $skip) % 7])) $skip++;
$week = array('일요일', '월요일', '화요일', '수요일', '목요일', '금요일', '토요일');
$day_name = $skip === 1 ? '내일' : $week[($today + $skip) % 7];
$first_at = $breads ? $breads[0]['times'][0][0] : 7;
$first = $day_name.' '.(int) $first_at.'시'.($first_at - (int) $first_at > 0.01 ? ' '.round(($first_at - (int) $first_at) * 60).'분' : '');

list($big, $when) = get_bread_say($breads, $is_closed ? 99 : $now, $home['close'], $first);
$in_stock = $rows = array();
$next = null;
foreach ($breads as $i => $bread) foreach ($bread['times'] as $k => $time) {
    $rows[] = array($time[0], $i, $k);
    if ($time[0] <= $now && $now < $time[1] && !$is_closed && !in_array($i, $big)) $in_stock[$i] = '<a href="'.$bread['item']['href'].'">'.$bread['name'].'</a>';
    if ($time[0] > $now && !$is_closed && !in_array($i, $big) && (!$next || $time[0] < $next[0])) $next = array($time[0], $i);
}
sort($rows);

// 이 시각에 온 사람들의 글: 날짜와 상관없이 쓴 시각이 가까운 차례로 셋
$posts = get_site_posts('story', 60, 720, 0, 90);
foreach ($posts as $i => $post) {
    $posts[$i]['hour'] = round(date('G', strtotime($post['wr_datetime'])) + date('i', strtotime($post['wr_datetime'])) / 60, 3);
    $far = abs($posts[$i]['hour'] - $now);
    $posts[$i]['far'] = min($far, 24 - $far);
}
usort($posts, function ($a, $b) { return $a['far'] < $b['far'] ? -1 : (int) ($a['far'] > $b['far']); });
$art_of = array_column($breads, 'art', 'name');
$visit = get_site_url(get_site('form')['page']);

print_bread_defs(array_merge(array_column($breads, 'art'), array('redbean')));
?>

<!-- 지금 나오는 빵. 시각을 끌면 빛과 빵과 글이 함께 바뀐다. 셈은 breads.php, 움직임은 js/home.js -->
<section class="bk_now<?php if ($light['dim']) echo ' is_dim'; ?>" style="<?php echo $light['style']; ?>">
    <div class="light" aria-hidden="true"><i class="pane"></i><i class="lamp"></i></div>
    <div class="says">
        <h2><span class="names<?php if (count($big) > 1) echo ' is_many'; ?>"><?php foreach ($big as $n => $i) echo ($n ? ', ' : '').'<a href="'.$breads[$i]['item']['href'].'">'.$breads[$i]['name'].'</a>'; ?></span> <span class="when<?php if (mb_strlen($when) > 6) echo ' is_long'; ?>"><?php echo $when; ?></span></h2>
        <p class="go"><a href="<?php echo $visit.($big ? (strpos($visit, '?') === false ? '?' : '&amp;').'fill%5B0%5D='.urlencode($breads[$big[0]]['name']) : ''); ?>" class="t_btn hold"><?php echo get_site('form')['button']; ?></a></p>
        <dl>
            <div data-line="in"<?php if (!$in_stock) echo ' hidden'; ?>><dt><?php echo $home['words'][0]; ?></dt><dd><?php echo implode(', ', array_slice($in_stock, 0, 4)).(count($in_stock) > 4 ? ' <small>밖에 '.(count($in_stock) - 4).'가지</small>' : ''); ?></dd></div>
            <div data-line="next"<?php if (!$next) echo ' hidden'; ?>><dt><?php echo $home['words'][1]; ?></dt><dd><?php if ($next) echo '<a href="'.$breads[$next[1]]['item']['href'].'">'.$breads[$next[1]]['name'].'</a> '.get_bread_clock($next[0]); ?></dd></div>
        </dl>
    </div>
    <ul class="table"><?php foreach ($breads as $i => $bread) { $state = get_bread_state($bread['times'], $is_closed ? 4 : $at, $i); ?><li class="<?php echo ($state['gone'] >= 1 ? 'is_gone' : '').(in_array($i, $big) ? ' is_big' : ''); ?>"><a href="<?php echo $bread['item']['href']; ?>" draggable="false">
        <?php echo get_bread_use($bread['art'], '--r:'.$state['r'].';--b:'.$state['b'].';--gone:'.$state['gone']); ?><svg class="steam" viewBox="0 0 60 60" aria-hidden="true"><path d="M14 56C4 42 24 34 14 18M30 58C20 42 40 32 30 10M46 56C36 42 56 34 46 18"/></svg><span><b><?php echo $bread['name']; ?></b> <time><?php echo get_bread_clock($bread['times'][$state['k']][0]); ?></time></span></a></li><?php } ?></ul>
    <div class="day">
        <p class="date"><b><?php echo ($now < 12 ? '오전 ' : '오후 ').(($h = (int) $now % 12) ? $h : 12).'시'.(($m = (int) date('i', G5_SERVER_TIME)) ? ' '.$m.'분' : ''); ?></b> <span><?php echo date('n월 j일 ', G5_SERVER_TIME).$week[$today].($is_closed ? ', 쉬는 날' : ''); ?></span> <button type="button" class="back" hidden>지금으로</button> <span class="sun">해 <?php echo get_bread_clock($sun[0]).'–'.get_bread_clock($sun[1]); ?></span></p>
        <div class="rule">
            <div class="outs" aria-hidden="true"><?php foreach ($rows as $row) { ?><i style="--x:<?php echo round(($row[0] - 4) / 18, 4); ?>"><?php echo get_bread_use($breads[$row[1]]['art']); ?></i><?php } ?></div>
            <input type="range" min="240" max="1320" step="5" value="<?php echo round($at * 60); ?>" aria-label="시각">
            <i class="knob"></i>
            <ol aria-hidden="true"><?php for ($h = 4; $h <= 22; $h++) echo '<li style="--x:'.round(($h - 4) / 18, 4).'"'.($h % 3 === 1 ? '' : ' class="is_minor"').'>'.$h.'<span>시</span></li>'; ?></ol>
        </div>
    </div>
</section>

<!-- 빵 나오는 때: 한 줄이 한 번 굽는 것이다 -->
<section class="bk_times">
    <header><h2><?php echo $home['times'][0]; ?></h2><p><?php echo $home['times'][1]; ?></p></header>
    <?php foreach (array(array(0, 12), array(12, 24)) as $half) { ?><ol><?php foreach ($rows as $row) { if ($row[0] < $half[0] || $row[0] >= $half[1]) continue; $bread = $breads[$row[1]]; $time = $bread['times'][$row[2]]; $status = $is_closed ? array($day_name, '') : get_bread_status($time, $now); ?>
        <li data-i="<?php echo $row[1]; ?>" data-k="<?php echo $row[2]; ?>" class="<?php echo $status[1]; ?>"><time><?php echo get_bread_clock($time[0]); ?></time><a href="<?php echo $bread['item']['href']; ?>"><?php echo get_bread_use($bread['art']); ?><span><b><?php echo $bread['name'].($row[2] ? ' <small>두 번째</small>' : ''); ?></b><em class="state"><?php echo $status[0]; ?></em></span></a><i class="price"><?php echo $bread['item']['price']; ?></i><?php print_site_cart_button($bread['item'], '담기', 'add'); ?></li><?php } ?></ol><?php } ?>
</section>

<?php if ($posts) { ?>
<!-- 이 시각에 온 사람들: 게시판의 글을 쓴 시각으로 고른다 -->
<section class="bk_story">
    <header><h2><?php echo $home['story'][0]; ?></h2><p><?php echo $home['story'][1]; ?></p><p class="go"><a href="<?php echo get_site_write_url('story'); ?>" class="t_btn">글쓰기</a><a href="<?php echo get_pretty_url('story'); ?>" class="t_btn line">모두 보기</a></p></header>
    <div class="posts"><?php foreach ($posts as $n => $post) { ?><a href="<?php echo $post['href']; ?>" data-hour="<?php echo $post['hour']; ?>"<?php if ($n > 2) echo ' hidden'; ?>>
        <time><?php echo date('G:i', strtotime($post['wr_datetime'])); ?></time>
        <span class="pic"><?php if ($post['thumb']) { ?><img src="<?php echo $post['thumb']; ?>" alt=""<?php echo get_img_loading_attr('lazy'); ?>><?php } else echo get_bread_use(isset($art_of[$post['ca_name']]) ? $art_of[$post['ca_name']] : 'redbean'); ?></span>
        <b><?php echo $post['subject']; ?><?php if ($post['wr_comment']) echo ' <small>('.$post['wr_comment'].')</small>'; ?></b><em><?php echo $post['excerpt']; ?></em><i><?php echo $post['name'].', '.date('n월 j일', strtotime($post['wr_datetime'])); ?></i>
    </a><?php } ?></div>
</section>
<?php } ?>

<!-- 맡아 주세요와 다음에 구울 빵 -->
<section class="bk_talk">
    <?php if ($list = get_site_posts('keep', 5)) { ?>
    <div class="keep"><h2><?php echo $home['keep'][0]; ?></h2><p><?php echo $home['keep'][1]; ?></p>
        <ul><?php foreach ($list as $post) { $reply = get_site_reply('keep', $post['wr_id'], 60); ?><li><a href="<?php echo $post['href']; ?>"><b><?php echo $post['subject']; ?></b><em><?php echo $post['name']; ?></em><?php if ($reply) { ?><span><?php echo $reply['text']; ?></span><?php } ?></a></li><?php } ?></ul>
        <a href="<?php echo get_site_write_url('keep'); ?>" class="more">나도 부탁하기<?php echo get_site_icon('arrow-right'); ?></a></div>
    <?php } if ($list = get_site_posts('wish', 40)) {
        usort($list, function ($a, $b) { return (int) $b['wr_good'] - (int) $a['wr_good']; });
        $list = array_slice($list, 0, 6);
        $most = max(1, (int) $list[0]['wr_good']); ?>
    <div class="wish"><h2><?php echo $home['wish'][0]; ?></h2><p><?php echo $home['wish'][1]; ?></p>
        <ol><?php foreach ($list as $post) { ?><li style="--w:<?php echo round($post['wr_good'] / $most, 3); ?>"><a href="<?php echo $post['href']; ?>"><b><?php echo $post['subject']; ?><?php if ($post['wr_comment']) echo ' <small>('.$post['wr_comment'].')</small>'; ?></b><em><?php echo number_format($post['wr_good']); ?><span class="sound_only">표</span></em></a></li><?php } ?></ol>
        <a href="<?php echo get_pretty_url('wish'); ?>" class="more">모두 보고 추천하기<?php echo get_site_icon('arrow-right'); ?></a></div>
    <?php } ?>
</section>

<?php if ($sets = get_site_items(4, '20')) { ?>
<!-- 가져가는 것 -->
<section class="bk_sets">
    <header><h2><?php echo $home['sets'][0]; ?></h2><p><?php echo $home['sets'][1]; ?></p></header>
    <ul><?php foreach ($sets as $item) { ?><li><a href="<?php echo $item['href']; ?>" class="pic" tabindex="-1" aria-hidden="true"><?php echo $item['photo']; ?></a><h3><a href="<?php echo $item['href']; ?>"><?php echo $item['name']; ?></a></h3><p><?php echo $item['basic']; ?></p><p class="buy"><b><?php echo $item['price']; ?></b><?php print_site_cart_button($item, '담기', 'add'); ?></p></li><?php } ?></ul>
</section>
<?php } ?>

<?php if ($breads) { ?>
<!-- 내일 첫 빵 -->
<section class="bk_first">
    <h2><?php echo $first; ?><br><a href="<?php echo $breads[0]['item']['href']; ?>"><?php echo $breads[0]['name']; ?></a></h2>
    <div class="pair" aria-hidden="true"><?php echo get_bread_use($breads[0]['art'], '--b:0;--r:0.7;--sx:9;--sy:10').get_bread_use($breads[0]['art'], '--b:0.5;--r:0.92;--sx:9;--sy:10').get_bread_use($breads[0]['art'], '--sx:9;--sy:10'); ?></div>
    <p><?php echo $home['first']; ?></p>
</section>
<?php } ?>
<script type="application/json" id="bk_data"><?php
echo json_encode(array('now' => round($now + date('s', G5_SERVER_TIME) / 3600, 4), 'closed' => $is_closed, 'day' => $day_name, 'close' => $home['close'], 'first' => $first, 'sun' => $sun, 'tints' => $tints, 'visit' => html_entity_decode($visit), 'breads' => array_map(function ($b) { return array('name' => $b['name'], 'href' => html_entity_decode($b['item']['href']), 'times' => $b['times']); }, $breads)), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
?></script>

<?php
include_once(get_theme_path('tail.php'));
