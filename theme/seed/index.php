<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));
include_once(G5_THEME_PATH.'/calendar.php');

$home = get_site('home');
$year = (int) substr(G5_TIME_YMD, 0, 4);
$today = get_seed_day((int) substr(G5_TIME_YMD, 5, 2), substr(G5_TIME_YMD, 8, 2));
$crops = get_seed_crops();
if (!$crops) {
    print_site_starter();
    include_once(get_theme_path('tail.php'));
    return;
}
$terms = get_seed_terms($year);
$suns = get_seed_suns($year, get_site('sun'));
$tints = explode(',', $home['tints']);

// 오늘의 작물: 심는 것, 거두는 것, 자라는 것. 해마다 언제나 심는 것은 둘보다 적을 때만 앞에 낸다.
$now = array(array(), array(), array());
$always = array();
foreach ($crops as $i => $crop) {
    $crops[$i]['grow'] = $grow = get_seed_growth($crop['sow'], $crop['pick'], $today);
    $crops[$i]['is_sow'] = $is_sow = is_seed_day($crop['sow'], $today);
    $crops[$i]['is_pick'] = $is_pick = !$crop['always'] && is_seed_day($crop['pick'], $today);
    if ($crop['always']) $always[] = $crop;
    else if ($is_sow) $now[0][] = $crop;
    else if ($is_pick) $now[1][] = $crop;
    else if ($grow[0] > 0) $now[2][] = $crop;
}
if (count($now[0]) < 2) $now[0] = array_merge($now[0], $always);

// 지난 절기와 다음 절기
$term = $next = null;
foreach ($terms as $row) if ($row[1] <= $today) $term = $row;
foreach ($terms as $row) if (!$next && $row[1] > $today) $next = $row;
if (!$term) $term = array('동지', -10);
if (!$next) $next = array($terms[0][0], $terms[0][1] + 365);

// 해마다 이맘때의 글: 오늘과 날짜가 가까운 차례로 셋만 보이고, 날짜를 옮기면 js 가 바꾼다.
$diary = get_site_posts('diary', 60, 480, 0, 90);
foreach ($diary as $i => $post) {
    $time = strtotime($post['wr_datetime']);
    $diary[$i]['day'] = get_seed_day((int) date('n', $time), date('j', $time));
    $diary[$i]['year'] = date('Y', $time);
    $diary[$i]['far'] = min(($diary[$i]['day'] - $today + 365) % 365, ($today - $diary[$i]['day'] + 365) % 365);
}
$order = array_column($diary, 'far');
asort($order);
$order = array_keys($order);
$near = array_slice($order, 0, 3);
$by_name = array_column($crops, null, 'name');
$print_names = function ($list) { foreach (array_slice($list, 0, 5) as $i => $crop) echo ($i ? ', ' : '').'<a href="'.$crop['item']['href'].'">'.$crop['name'].'</a>'; if (count($list) > 5) echo ' <small>그리고 '.(count($list) - 5).'가지</small>'; };
?>

<!-- 오늘 심을 것. 날짜를 끌면 밭과 글과 상품이 함께 바뀐다. 셈은 calendar.php, 움직임은 js/home.js, 그림은 plants.php -->
<section class="sd_now" data-today="<?php echo $today; ?>" data-tints="<?php echo $home['tints']; ?>" style="--tint:<?php echo $tints[(int) substr(G5_TIME_YMD, 5, 2) - 1]; ?>;--at:<?php echo round($today / 364, 4); ?>;--high:<?php echo round(0.5 - 0.5 * cos(($today + 10) / 365 * 2 * M_PI), 4); ?>">
    <div class="says">
        <h2><span class="all<?php if (mb_strlen(implode(', ', array_column($now[0], 'name'))) > 14) echo ' is_long'; ?>"><span class="names"><?php if ($now[0]) $print_names($now[0]); else echo '밭은'; ?></span><br><span class="when"><?php echo $home['when'][$now[0] ? 0 : 3]; ?></span></span></h2>
        <dl>
            <?php foreach (array(1, 2) as $k) { ?><div data-now="<?php echo $k; ?>"<?php if (!$now[$k]) echo ' hidden'; ?>><dt><?php echo $home['when'][$k]; ?></dt><dd><?php $print_names($now[$k]); ?></dd></div><?php } ?>

            <?php if ($near) { ?><div class="note"><dt>밭 일기</dt><dd><a href="<?php echo $diary[$near[0]]['href']; ?>"><?php echo $diary[$near[0]]['subject']; ?></a></dd></div><?php } ?>
        </dl>
    </div>
    <div class="sky" aria-hidden="true"><i class="sun"></i></div>
    <div class="field"><ul><?php foreach ($crops as $i => $crop) { ?><li data-crop="<?php echo $i; ?>" class="<?php echo ($crop['is_sow'] ? 'is_sow' : '').($crop['is_pick'] ? ' is_pick' : ''); ?>"><a href="<?php echo $crop['item']['href']; ?>"><?php echo get_seed_plant($crop['art'], $crop['grow']); ?><span><?php echo $crop['name']; ?></span></a></li><?php } ?></ul></div>
    <div class="year">
        <p class="date"><b><?php echo (int) substr(G5_TIME_YMD, 5, 2).'월 '.(int) substr(G5_TIME_YMD, 8, 2).'일'; ?></b> <span class="term"><?php echo $term[0].($today > $term[1] ? ' 지나고 '.($today - $term[1]).'일' : ''); ?></span> <span class="light"></span> <button type="button" class="back" hidden>오늘로</button></p>
        <div class="rule">
            <input type="range" min="0" max="364" value="<?php echo $today; ?>" aria-label="날짜">
            <i class="knob"></i>
            <ol aria-hidden="true"><?php for ($m = 1; $m <= 12; $m++) echo '<li>'.$m.'<span>월</span></li>'; ?></ol>
        </div>
    </div>
</section>

<!-- 심는 때 표: 상품 한 가지가 한 줄 -->
<section class="sd_table">
    <header><h2><?php echo $home['table'][0]; ?></h2><p><?php echo $home['table'][1]; ?></p>
        <div class="place" role="group" aria-label="심는 곳"><?php foreach (array('' => '어디든', '창가' => '창가', '베란다' => '베란다', '밭' => '밭') as $key => $text) { ?><button type="button" data-place="<?php echo $key; ?>" aria-pressed="<?php echo $key === '' ? 'true' : 'false'; ?>"><?php echo $text; ?></button><?php } ?></div>
    </header>
    <div class="rows" style="--day:<?php echo $today; ?>">
        <div class="months" aria-hidden="true"><ol><?php for ($m = 1; $m <= 12; $m++) echo '<li>'.$m.'월</li>'; ?></ol></div>
        <ul><?php foreach ($crops as $i => $crop) { $item = $crop['item']; ?><li data-row="<?php echo $i; ?>" data-places="<?php echo implode(' ', $crop['places']); ?>"<?php if ($crop['is_sow']) echo ' class="is_sow"'; ?>>
            <a href="<?php echo $item['href']; ?>" class="name"><?php echo get_seed_plant($crop['art'], array(1, 1), '', 'fit'); ?><b><?php echo $crop['name']; ?></b><em><?php echo $item['price']; ?></em></a>
            <div class="track"><span class="sound_only"><?php echo $home['when'][0].' '.$item['it_3'].', '.$home['when'][1].' '.$item['it_4']; ?></span><?php
            foreach (array('sow', 'pick') as $kind) foreach ($crop[$kind] as $r) {
                if ($kind === 'pick' && $crop['always']) continue;
                foreach ($r[1] >= $r[0] ? array($r) : array(array($r[0], 364), array(0, $r[1])) as $s) echo '<i class="'.$kind.'" style="left:'.round($s[0] / 3.65, 2).'%;width:'.round(($s[1] - $s[0] + 1) / 3.65, 2).'%"></i>';
            }
            ?></div>
            <?php print_site_cart_button($item, '담기', 'add'); ?>
        </li><?php } ?></ul>
        <p class="key" aria-hidden="true"><i class="sow"></i><?php echo $home['when'][0]; ?> <i class="pick"></i><?php echo $home['when'][1]; ?> <i class="day"></i><span>오늘</span></p>
    </div>
</section>

<?php if ($diary) { ?>
<!-- 이맘때 밭 일기: 게시판의 글을 날짜로 고른다. 사진이 없으면 그 작물이 그날만큼 자란 그림을 붙인다 -->
<section class="sd_diary">
    <header><h2><?php echo $home['diary'][0]; ?></h2><p><?php echo $home['diary'][1]; ?></p><p class="go"><a href="<?php echo get_site_write_url('diary'); ?>" class="t_btn">일기 쓰기</a><a href="<?php echo get_pretty_url('diary'); ?>" class="t_btn line">모두 보기</a></p></header>
    <div class="posts"><?php foreach ($order as $at => $i) { $post = $diary[$i]; $crop = isset($by_name[$post['ca_name']]) ? $by_name[$post['ca_name']] : null; ?><a href="<?php echo $post['href']; ?>" data-day="<?php echo $post['day']; ?>"<?php if ($at > 2) echo ' hidden'; ?>>
        <span class="pic"><?php if ($post['thumb']) { ?><img src="<?php echo $post['thumb']; ?>" alt=""<?php echo get_img_loading_attr('lazy'); ?>><?php } else if ($crop) echo get_seed_plant($crop['art'], get_seed_growth($crop['sow'], $crop['pick'], $post['day']), '', 'ground'); ?></span>
        <time><?php echo date('n월 j일', strtotime($post['wr_datetime'])); ?> <small><?php echo $post['year']; ?></small></time>
        <b><span><?php echo $post['subject']; ?></span><?php if ($post['wr_comment']) echo ' <small>('.$post['wr_comment'].')</small>'; ?></b><em><?php echo $post['excerpt']; ?></em><i><?php echo $post['name']; ?></i>
    </a><?php } ?></div>
</section>
<?php } ?>

<!-- 나눔과 물어보기 -->
<section class="sd_talk">
    <?php if ($posts = get_site_posts('share', 5)) { ?>
    <div class="share"><h2><?php echo $home['share'][0]; ?></h2><p><?php echo $home['share'][1]; ?></p>
        <ul><?php foreach ($posts as $post) { ?><li><a href="<?php echo $post['href']; ?>"><i><?php echo $post['ca_name']; ?></i><b><?php echo $post['subject']; ?><?php if ($post['wr_comment']) echo ' <small>('.$post['wr_comment'].')</small>'; ?></b><em><?php echo $post['name']; ?></em></a></li><?php } ?></ul>
        <a href="<?php echo get_pretty_url('share'); ?>" class="more">나눔 모두 보기<?php echo get_site_icon('arrow-right'); ?></a></div>
    <?php } if ($posts = get_site_posts('ask', 3, 640, 0, 100)) { ?>
    <div class="ask"><h2><?php echo $home['ask'][0]; ?></h2><p><?php echo $home['ask'][1]; ?></p>
        <?php foreach ($posts as $post) { $reply = get_site_reply('ask', $post['wr_id'], 110); ?><a href="<?php echo $post['href']; ?>" class="qa"><b><?php echo $post['subject']; ?></b><?php if ($reply) { ?><span><i><?php echo $reply['name']; ?></i> <?php echo $reply['text']; ?></span><?php } ?></a><?php } ?>
        <a href="<?php echo get_site_write_url('ask'); ?>" class="more">나도 물어보기<?php echo get_site_icon('arrow-right'); ?></a></div>
    <?php } ?>
</section>

<?php if ($sets = get_site_items(4, '20')) { ?>
<!-- 묶음 -->
<section class="sd_sets">
    <header><h2><?php echo $home['sets'][0]; ?></h2><p><?php echo $home['sets'][1]; ?></p></header>
    <ul><?php foreach ($sets as $item) { ?><li><a href="<?php echo $item['href']; ?>" class="pic" tabindex="-1" aria-hidden="true"><?php echo $item['photo']; ?></a><h3><a href="<?php echo $item['href']; ?>"><?php echo $item['name']; ?></a></h3><p><?php echo $item['basic']; ?></p><p class="buy"><b><?php echo $item['price']; ?></b><?php print_site_cart_button($item, '담기', 'add'); ?></p></li><?php } ?></ul>
</section>
<?php } ?>

<?php
// 다음 절기에 심을 것
$then = array();
foreach ($crops as $crop) if (!$crop['always'] && is_seed_day($crop['sow'], $next[1] % 365)) $then[] = $crop;
$next_time = mktime(0, 0, 0, 1, 1 + ($next[1] % 365), $year + ($next[1] > 364 ? 1 : 0));
?>
<section class="sd_next" style="--tint:<?php echo $tints[(int) date('n', $next_time) - 1]; ?>">
    <p><?php echo date('n월 j일', $next_time).', '.($next[1] - $today).'일 뒤'; ?></p>
    <h2><?php echo $next[0].$home['next']; ?></h2>
    <p><?php if ($then) { echo '그때 심을 것은 '; $print_names($then); echo '입니다.'; } else echo '밭은 아직 쉽니다. 무엇을 심을지 고르기 좋은 때입니다.'; ?></p>
</section>
<script type="application/json" id="sd_data"><?php
echo json_encode(array('when' => $home['when'], 'suns' => $suns, 'terms' => $terms, 'crops' => array_map(function ($c) { return array('name' => $c['name'], 'href' => $c['item']['href'], 'sow' => $c['sow'], 'pick' => $c['pick'], 'always' => $c['always']); }, $crops)), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
?></script>

<?php
include_once(get_theme_path('tail.php'));
