<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));

$home = get_site('home');
$problems = $home['problems'];
$keys = array_keys($problems);
$count = count($keys);
$turn = (int) (strtotime(G5_TIME_YMD.' UTC') / 86400); // 날마다 하나씩 넘어간다
$week = array();
for ($i = 0; $i < $count; $i++) $week[$keys[(($turn - $i) % $count + $count) % $count]] = date('n월 j일', strtotime(G5_TIME_YMD) - 86400 * $i);
$now = isset($_GET['p']) && is_string($_GET['p']) && isset($week[$_GET['p']]) ? $_GET['p'] : key($week);

$write = get_site_write_url('solve');
$write .= (strpos($write, '?') === false ? '?' : '&amp;').'sca=';
$by_name = array();
foreach ($problems as $key => $row) $by_name[$row[0]] = $key;
?>

<!-- 오늘의 문제: 파란 점을 끌어서 푼다. 맞으면 날짜에 빨간 동그라미를 친다. 도형과 채점은 js/home.js -->
<section class="mt_now" data-now="<?php echo $now; ?>">
    <svg class="paper" aria-hidden="true"><g class="fig"></g></svg>
    <div class="ask">
        <p class="no"><b><?php echo $week[$now]; ?></b><span class="level"><?php echo $problems[$now][1]; ?></span><svg class="ring" viewBox="0 0 200 80" preserveAspectRatio="none" aria-hidden="true"><path pathLength="1" d="M150 9C96 -3 14 8 8 42C3 74 96 80 148 71C196 62 206 28 166 13C142 5 104 5 78 11"/></svg></p>
        <h2><?php echo $problems[$now][2]; ?></h2>
        <dl class="read" aria-live="polite"></dl>
        <div class="room"></div>
        <div class="why" hidden><p></p><p class="then"></p></div>
        <p class="go"><button type="button" class="peek" hidden>답 보기</button><a href="<?php echo $write.urlencode($problems[$now][0]); ?>" class="t_btn write">풀이 쓰기</a><button type="button" class="t_btn is_line other" hidden>다른 문제</button></p>
    </div>
    <button type="button" class="hand" hidden><i>P</i></button>
</section>

<!-- 지난 한 주: 누르면 위의 문제가 바뀐다 -->
<section class="mt_week">
    <header><h2><?php echo $home['week'][0]; ?></h2><p><?php echo $home['week'][1]; ?></p></header>
    <ol><?php foreach ($week as $key => $date) { ?><li><a href="?p=<?php echo $key; ?>" data-key="<?php echo $key; ?>"<?php if ($key === $now) echo ' aria-current="true"'; ?>><svg data-fig="<?php echo $key; ?>" viewBox="0 0 390 270" aria-hidden="true"></svg><span class="no"><b><?php echo $date; ?></b><svg class="ring" viewBox="0 0 200 80" preserveAspectRatio="none" aria-hidden="true"><path pathLength="1" d="M150 9C96 -3 14 8 8 42C3 74 96 80 148 71C196 62 206 28 166 13C142 5 104 5 78 11"/></svg></span><em><?php echo $problems[$key][0]; ?></em></a></li><?php } ?></ol>
</section>

<?php if ($posts = get_site_posts('solve', 6, 640, 0, 110)) { ?>
<section class="mt_solve">
    <header><h2><?php echo $home['solve'][0]; ?></h2><p><?php echo $home['solve'][1]; ?></p></header>
    <ul><?php foreach ($posts as $post) { ?><li><a href="<?php echo $post['href']; ?>"><?php if (isset($by_name[$post['ca_name']])) { ?><svg data-fig="<?php echo $by_name[$post['ca_name']]; ?>" data-answer viewBox="0 0 390 270" aria-hidden="true"></svg><?php } ?><div><b><?php echo $post['subject']; ?><?php if ($post['wr_comment']) echo ' <small>('.$post['wr_comment'].')</small>'; ?></b><span><?php echo $post['excerpt']; ?></span><i><?php echo $post['name'].', '.$post['ca_name']; ?></i></div></a></li><?php } ?></ul>
    <a href="<?php echo get_pretty_url('solve'); ?>" class="more">풀이 모두 보기<?php echo get_site_icon('arrow-right'); ?></a>
</section>
<?php } ?>

<section class="mt_class">
    <header><h2><?php echo $home['class'][0]; ?></h2><p><?php echo $home['class'][1]; ?></p><a href="<?php echo get_site_url('visit'); ?>" class="t_btn"><?php echo get_site('form')['button']; ?></a></header>
    <ul><?php foreach ($home['classes'] as $row) { ?><li><b><?php echo $row[0]; ?></b><span><?php echo $row[1]; ?></span><span><?php echo $row[2]; ?></span><em><?php echo number_format($row[3]); ?>원</em></li><?php } ?></ul>
</section>

<?php if ($items = get_site_items(6, '', 0, 640)) { ?>
<section class="mt_shop">
    <header><h2><?php echo $home['shop'][0]; ?></h2><p><?php echo $home['shop'][1]; ?></p></header>
    <ul><?php foreach ($items as $item) { ?><li><a href="<?php echo $item['href']; ?>"><?php echo $item['photo']; ?><b><?php echo $item['name']; ?></b></a><p><em><?php echo $item['price']; ?></em><?php print_site_cart_button($item, '담기', 'add'); ?></p></li><?php } ?></ul>
</section>
<?php } ?>
<script type="application/json" id="mt_data"><?php
$list = array();
foreach ($week as $key => $date) { list($name, $level, $ask, $why, $then) = $problems[$key]; $list[] = array('key' => $key, 'date' => $date, 'name' => $name, 'level' => $level, 'ask' => $ask, 'why' => $why, 'then' => $then, 'write' => html_entity_decode($write).urlencode($name)); }
echo json_encode($list, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
?></script>

<?php
include_once(get_theme_path('tail.php'));
