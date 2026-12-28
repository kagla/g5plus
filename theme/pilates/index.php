<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));

$home = get_site('home');
$classes = $home['classes'];
$names = array('일요일', '월요일', '화요일', '수요일', '목요일', '금요일', '토요일');
$today = (int) date('w', G5_SERVER_TIME);
$now = date('H:i', G5_SERVER_TIME);
$join = get_site_url('join');
$join .= strpos($join, '?') === false ? '?' : '&amp;';

// 오늘부터 이레 동안의 수업. 수업마다 가장 가까운 시간도 함께 찾는다.
$days = $next = array();
$first = null;
for ($i = 0; $i < 7; $i++) {
    $time = strtotime(G5_TIME_YMD) + 86400 * $i;
    $week = ($today + $i) % 7;
    $rows = array();
    foreach ($home['week'][$week] as $row) {
        list($start, $name, $teacher) = $row;
        if (!isset($classes[$name])) continue;
        $row = array('start' => $start, 'name' => $name, 'teacher' => $teacher, 'is_past' => !$i && $start <= $now, 'href' => $join.'fill[0]='.date('Y-m-d', $time).'&amp;fill[1]='.urlencode($name).'&amp;fill[2]='.urlencode($start));
        $row['when'] = ($i > 1 ? $names[$week] : ($i ? '내일' : '오늘')).' '.$start;
        if (!$row['is_past']) {
            if (!$first) $first = $row;
            if (!isset($next[$name])) $next[$name] = $row;
        }
        $rows[] = $row;
    }
    $days[$week] = array('date' => date('n월 j일', $time), 'rows' => $rows);
}
$day = isset($_GET['day']) && isset($days[(int) $_GET['day']]) ? (int) $_GET['day'] : $today; // 스크립트가 없을 때는 주소로 요일을 고른다
$board = get_board_db('breath', true);
$can_write = $is_member && $board['bo_table'] && $member['mb_level'] >= $board['bo_write_level'];
$login = G5_BBS_URL.'/login.php?url='.urlencode(G5_URL.'/');
?>

<!-- 누르고 있는 동안 글자가 굵어지고, 놓으면 가늘어진다. 세 번 재면 수업을 권한다. 움직임은 js/home.js -->
<section class="sm_now">
    <button type="button" class="word" aria-label="누르고 있는 동안 들이쉬기" aria-describedby="sm_how"><span aria-hidden="true"><?php echo $home['word']; ?></span></button>
    <div class="say">
        <div class="how" id="sm_how"><h2><?php echo $home['hold'][0]; ?></h2><p><?php echo $home['hold'][1]; ?></p></div>
        <div class="live" hidden><p><b>0.0</b>초</p><ol><li></li><li></li><li></li></ol><span></span></div>
        <div class="done" aria-live="polite" hidden></div>
        <?php if ($first) { ?><a href="<?php echo $first['href']; ?>" class="next"><span>다음 수업</span><b><?php echo $first['when'].' '.$first['name']; ?></b><?php echo get_site_icon('arrow-right'); ?></a><?php } ?>
    </div>
</section>

<!-- 시간표: 수업 이름이 저마다의 박자로 숨을 쉰다 -->
<section class="sm_day" id="day">
    <ul class="days" role="tablist" aria-label="요일"><?php foreach (array(1, 2, 3, 4, 5, 6, 0) as $week) { ?><li role="presentation"><a href="?day=<?php echo $week; ?>#day" role="tab" id="sm_t<?php echo $week; ?>" aria-controls="sm_d<?php echo $week; ?>" aria-selected="<?php echo $week === $day ? 'true' : 'false'; ?>"><b><?php echo mb_substr($names[$week], 0, 1, 'UTF-8'); ?></b><span><?php echo $week === $today ? '오늘' : $days[$week]['date']; ?></span></a></li><?php } ?></ul>
    <?php foreach ($days as $week => $row) { ?>
    <ol class="rows" id="sm_d<?php echo $week; ?>" role="tabpanel" aria-labelledby="sm_t<?php echo $week; ?>"<?php if ($week !== $day) echo ' hidden'; ?>>
        <?php foreach ($row['rows'] as $class) { list($who, $minutes, $seats, $in, $out) = $classes[$class['name']]; ?>
        <li class="<?php echo $class['is_past'] ? 'is_past' : ($in === $out ? 'is_even' : 'is_long'); ?>" style="--t:<?php echo $in + $out; ?>s"><<?php echo $class['is_past'] ? 'div' : 'a href="'.$class['href'].'"'; ?> class="row"><time><?php echo $class['start']; ?></time><b><?php echo $class['name']; ?></b><span><?php echo $who; ?><i><?php echo $class['teacher'].' 선생님, '.$minutes.'분, '.$seats.'명'; ?></i></span><em><?php echo $class['is_past'] ? '끝났습니다' : '자리 잡기'; ?></em></<?php echo $class['is_past'] ? 'div' : 'a'; ?>></li>
        <?php } if (!$row['rows']) { ?>
        <li class="is_rest is_long" style="--t:10s"><div class="row"><b><?php echo $home['rest'][0]; ?></b><span><?php echo $home['rest'][1]; ?></span></div></li>
        <?php } ?>
    </ol>
    <?php } ?>
</section>

<!-- 누가 오는지: 사진을 누르면 그 수업의 가장 가까운 시간으로 신청한다 -->
<section class="sm_who">
    <h2><?php echo $home['who'][0]; ?></h2>
    <ul><?php foreach ($home['who'][1] as $row) { if (empty($next[$row[1]])) continue; ?><li><a href="<?php echo $next[$row[1]]['href']; ?>"><?php echo get_site_img($row[0], '', 'photo'); ?><b><?php echo $classes[$row[1]][0]; ?></b><span><?php echo $row[1].', '.$next[$row[1]]['when']; ?></span></a></li><?php } ?></ul>
</section>

<?php if ($board['bo_table']) { ?>
<!-- 숨 일기: 분류로 적은 들숨 길이만큼 제목이 굵어진다 -->
<section class="sm_diary" id="diary">
    <header><h2><?php echo $home['diary'][0]; ?></h2><p><?php echo $home['diary'][1]; ?></p></header>
    <?php if ($can_write) { ?>
    <form name="fbreath" action="<?php echo G5_HTTPS_BBS_URL; ?>/write_update.php" method="post" autocomplete="off">
        <input type="hidden" name="uid" value="<?php echo get_uniqid(); ?>"><input type="hidden" name="w" value=""><input type="hidden" name="bo_table" value="breath"><input type="hidden" name="wr_content" value="">
        <label>들숨 <select name="ca_name"><?php foreach (explode('|', $board['bo_category_list']) as $sec) echo '<option'.($sec === '4초' ? ' selected' : '').'>'.get_text($sec).'</option>'; ?></select></label>
        <input type="text" name="wr_subject" required maxlength="60" aria-label="오늘의 한 줄" placeholder="오늘 몸은 어땠나요"><button type="submit" class="t_btn">적기</button>
    </form>
    <?php } else { ?>
    <a href="<?php echo $login; ?>" class="is_guest"><span>오늘 몸은 어땠나요</span><i class="t_btn">로그인하고 적기</i></a>
    <?php } ?>
    <ol><?php foreach (get_site_posts('breath', 7) as $post) { $sec = max(2, min(8, (int) $post['ca_name'])); ?><li style="--w:<?php echo 100 + ($sec - 2) * 105; ?>"><a href="<?php echo $post['href']; ?>"><i><?php echo $post['ca_name']; ?></i><b><?php echo $post['subject']; ?><?php if ($post['wr_comment']) echo ' <small>('.$post['wr_comment'].')</small>'; ?></b><span><?php echo $post['name']; ?></span></a></li><?php } ?></ol>
    <a href="<?php echo get_pretty_url('breath'); ?>" class="more">숨 일기 모두 보기<?php echo get_site_icon('arrow-right'); ?></a>
</section>

<?php } if ($passes = get_site_items(4, '10')) { ?>
<!-- 회원권: 여분필드1 에 적은 횟수가 큰 글자로 나온다 -->
<section class="sm_pass">
    <header><h2><?php echo $home['pass'][0]; ?></h2><p><?php echo $home['pass'][1]; ?></p></header>
    <ul><?php foreach ($passes as $i => $item) { ?><li style="--w:<?php echo 80 + $i * 270; ?>"><a href="<?php echo $item['href']; ?>"><strong><?php echo get_text($item['it_1']); ?></strong><b><?php echo $item['name']; ?></b><span><?php echo $item['basic']; ?></span></a><p><em><?php echo $item['price']; ?></em><?php print_site_cart_button($item, '담기', 'add'); ?></p></li><?php } ?></ul>
</section>
<?php } if ($goods = get_site_items(6, '20', 0, 640)) { ?>
<section class="sm_goods">
    <h2><?php echo $home['goods']; ?></h2>
    <ul><?php foreach ($goods as $item) { ?><li><a href="<?php echo $item['href']; ?>"><?php echo $item['photo']; ?><b><?php echo $item['name']; ?></b></a><p><em><?php echo $item['price']; ?></em><?php print_site_cart_button($item, '담기', 'add'); ?></p></li><?php } ?></ul>
</section>
<?php } ?>
<script type="application/json" id="sm_data"><?php
$fits = array();
foreach ($home['fit'] as $row) if (isset($next[$row[1]])) $fits[] = array('from' => $row[0], 'name' => $row[1], 'who' => $classes[$row[1]][0], 'when' => $next[$row[1]]['when'], 'href' => html_entity_decode($next[$row[1]]['href']));
echo json_encode(array('fits' => $fits, 'login' => $can_write ? '' : $login), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
?></script>

<?php
include_once(get_theme_path('tail.php'));
