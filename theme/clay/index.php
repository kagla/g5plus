<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));
include_once(get_theme_path('fire.php'));

$home = get_site('home');
$news = get_site_posts('notice', 1);
$week = array('일', '월', '화', '수', '목', '금', '토');

// 구운 그릇: 새 글 넷이 가마에 들어간다. 글에 적은 온도에 이르면 꼬리표가 나온다
$works = get_site_posts('work', 4, 560, 420, 90);
foreach ($works as $i => $post) {
    $heat = get_fire_heat($post['wr_1']);
    $works[$i]['heat'] = $heat ? $heat : 1240;
    $works[$i]['glaze'] = get_glaze_id($post['wr_2']);
}
usort($works, function($a, $b) { return $a['heat'] - $b['heat']; });
$clays = array('stone', 'white', 'black', 'white');
?>

<!-- 스크롤한 만큼 그릇이 된다. 물레에서 빚고, 말리고, 유약을 입히고, 가마에서 1,280도까지 굽는다. 흙, 모양(수업), 유약은 쇼핑몰의 상품이고,
     가마에 함께 든 그릇은 구운 그릇 게시판의 새 글이다. 움직임은 js/home.js, 3D 는 js/kiln.js -->
<section class="cl_make" data-scene style="--long:<?php echo 1 + (4.75 + max(1, count($works))) * 1.05; ?>">
    <div class="stage">
        <canvas aria-hidden="true"></canvas>
        <svg class="tie" aria-hidden="true"><path/><circle r="6"/></svg>
        <div class="hello">
            <h2><?php echo $home['title']; ?></h2><p><?php echo $home['lead']; ?></p>
            <?php if ($news) { ?><a href="<?php echo $news[0]['href']; ?>" class="news"><b><?php echo $home['news']; ?></b><?php echo $news[0]['subject']; ?></a><?php } ?>
        </div>
        <?php foreach ($works as $i => $post) { ?><a href="<?php echo $post['href']; ?>" class="log" data-heat="<?php echo $post['heat']; ?>" data-kind="<?php echo get_text($post['ca_name']); ?>" data-glaze="<?php echo $post['glaze']; ?>" data-clay="<?php echo $clays[$i % 4]; ?>"><?php if ($post['thumb']) { ?><img src="<?php echo $post['thumb']; ?>" alt=""><?php } ?><span><small><?php echo number_format($post['heat']); ?>도<?php if ($post['wr_2']) echo ', '.($post['glaze'] === 'none' ? '유약 없음' : get_text($post['wr_2'])); ?></small><b><?php echo $post['subject']; ?></b><?php if ($post['wr_comment']) echo ' ('.$post['wr_comment'].')'; ?><?php if (!$post['thumb']) { ?><em><?php echo $post['excerpt']; ?></em><?php } ?></span></a><?php } ?>
        <?php foreach ($home['gear'] as $key => $row) { ?>
        <div class="pick" data-part="<?php echo $key; ?>">
            <div class="say"><h3><?php echo $row[0]; ?></h3><p><?php echo $row[1]; ?></p></div>
            <ul><?php $no = 0; foreach (get_site_items(8, $row[2], 0, 200) as $item) { if (!$item['it_1'] || $no > 2) continue; ?>
                <li><button type="button" data-look="<?php echo get_text($item['it_1']); ?>" data-id="<?php echo $item['is_soldout'] ? '' : $item['it_id']; ?>" data-price="<?php echo (int) $item['it_price']; ?>" data-name="<?php echo $item['name']; ?>" aria-pressed="<?php echo $no++ ? 'false' : 'true'; ?>"><?php echo $item['photo']; ?><span><b><?php echo $item['name']; ?></b><?php echo $item['price']; ?></span></button></li>
            <?php } ?></ul>
        </div>
        <?php } ?>
        <div class="pick last" data-part="">
            <div class="say"><h3><?php echo $home['end'][0]; ?></h3><p><?php echo $home['end'][1]; ?></p></div>
            <p class="go"><a href="<?php echo get_site_write_url('work'); ?>"><?php echo $home['end'][2]; ?></a><a href="<?php echo get_pretty_url('work'); ?>"><?php echo $home['end'][3]; ?></a></p>
        </div>
        <div class="total" aria-live="polite"><p><b></b><span></span></p><button type="button" data-cart="" data-names="">이대로 담기</button></div>
        <div class="meter"><p><b></b><span></span></p><button type="button" aria-pressed="false"><i aria-hidden="true"></i><span>공기 넣기</span></button></div>
    </div>
</section>
<script src="<?php echo get_versioned_asset_url(G5_THEME_URL.'/js/kiln.js'); ?>"></script>

<?php $tiles = get_site('tiles'); $goods = array(); foreach (get_site_items(8, '30', 0, 80) as $item) $goods[$item['it_1']] = $item; ?>
<!-- 흙과 유약이 만난 색: 그림은 img/fire_0.webp(공기를 막은 불), fire_1.webp(넣은 불) 한 장에 열두 칸 -->
<section class="cl_tile">
    <header><h2><?php echo $home['tile'][0]; ?></h2><p><?php echo $home['tile'][1]; ?></p><button type="button" class="b" aria-pressed="false">가마에 공기 넣기</button></header>
    <div class="table" role="table" style="--rows:<?php echo count($tiles['clays']); ?>;--cols:<?php echo count($tiles['glazes']); ?>">
        <div role="row" class="top"><span role="columnheader"><i class="sound_only">흙</i></span><?php foreach ($tiles['glazes'] as $id => $name) { $item = isset($goods[$id]) ? $goods[$id] : null; ?><span role="columnheader"><?php if ($item) { ?><a href="<?php echo $item['href']; ?>"><b><?php echo $name; ?></b><?php echo $item['price']; ?></a><?php } else { ?><b><?php echo $name; ?></b><?php } ?></span><?php } ?></div>
        <?php $y = 0; foreach ($tiles['clays'] as $clay) { ?><div role="row"><span role="rowheader"><?php echo $clay; ?></span><?php $x = 0; foreach ($tiles['glazes'] as $glaze) { ?><span role="cell" style="--x:<?php echo $x++; ?>;--y:<?php echo $y; ?>"><i style="background-image:url(<?php echo G5_THEME_URL; ?>/img/fire_0.webp)"></i><i style="background-image:url(<?php echo G5_THEME_URL; ?>/img/fire_1.webp)"></i><em class="sound_only"><?php echo $clay; ?>에 <?php echo $glaze; ?></em></span><?php } ?></div><?php $y++; } ?>
    </div>
</section>

<?php print_site_section('items', array('title' => get_site('shop_name'), 'lead' => get_site('shop_lead'), 'count' => 8, 'cols' => 4, 'more' => '모두 보기')); ?>

<?php
// 키 재기: 글에 적은 키(여분필드 3)와 분류로 그릇을 그려 키 순서로 세운다
$rows = array();
foreach (get_site_posts('work', 12, 240, 240, 60) as $post) {
    $post['cm'] = (float) preg_replace('/[^0-9.]/', '', $post['wr_3']);
    if ($post['cm'] > 0 && $post['cm'] <= 60) $rows[] = $post;
}
usort($rows, function($a, $b) { return $a['cm'] > $b['cm'] ? -1 : ($a['cm'] < $b['cm'] ? 1 : 0); });
if ($rows) {
    $top = max(12, ceil(($rows[0]['cm'] + 1) / 5) * 5);
?>
<section class="cl_tall" data-pass>
    <header><h2><?php echo $home['tall'][0]; ?></h2><p><?php echo $home['tall'][1]; ?></p><p class="go"><a href="<?php echo get_site_write_url('work'); ?>" class="b">내 그릇 세우기</a><a href="<?php echo get_pretty_url('work'); ?>">모두 보기<?php echo get_site_icon('arrow-right'); ?></a></p></header>
    <div class="ruler" style="--top:<?php echo $top; ?>">
        <ol aria-hidden="true"><?php for ($cm = 5; $cm <= $top; $cm += 5) { ?><li style="--cm:<?php echo $cm; ?>"><?php echo $cm; ?><i>센티</i></li><?php } ?></ol>
        <ul><?php foreach ($rows as $i => $post) { $pot = get_pot_path($post['ca_name']); $glaze = get_glaze_id($post['wr_2']); ?><li style="--cm:<?php echo $post['cm']; ?>;--wide:<?php echo round($pot['wide'] * 2, 3); ?>;--n:<?php echo $i; ?>"><a href="<?php echo $post['href']; ?>">
            <svg viewBox="<?php echo -$pot['wide'].' 0 '.($pot['wide'] * 2).' 1'; ?>" preserveAspectRatio="none" class="is_<?php echo $glaze; ?>" aria-hidden="true"><path class="foot" d="<?php echo $pot['foot']; ?>"/><path d="<?php echo $pot['path']; ?>"/><path class="light" d="<?php echo $pot['path']; ?>"/></svg>
            <span><b><?php echo $post['subject']; ?><?php if ($post['wr_comment']) echo ' <u>('.$post['wr_comment'].')</u>'; ?></b><small><?php echo rtrim(rtrim(number_format($post['cm'], 1), '0'), '.'); ?>센티, <?php echo $post['name']; ?></small></span>
        </a></li><?php } ?></ul>
        <svg width="0" height="0" aria-hidden="true"><defs><linearGradient id="cl_light"><stop offset="0" stop-color="#000" stop-opacity="0.16"/><stop offset="0.22" stop-color="#fff" stop-opacity="0.34"/><stop offset="0.36" stop-color="#fff" stop-opacity="0.05"/><stop offset="0.7" stop-color="#000" stop-opacity="0.05"/><stop offset="1" stop-color="#000" stop-opacity="0.34"/></linearGradient></defs></svg>
    </div>
</section>
<?php } ?>

<?php if ($days = get_class_days(7)) { ?>
<!-- 언제 쓰나요: 빚은 날을 고르면 가마 날짜를 셈해 찾는 날까지 보여 준다. 가마를 때는 요일은 site.php 의 kiln -->
<section class="cl_when">
    <header><h2><?php echo $home['when'][0]; ?></h2><p><?php echo $home['when'][1]; ?></p></header>
    <div class="days" role="group" aria-label="빚는 날"><?php foreach ($days as $i => $day) { ?><button type="button" aria-pressed="<?php echo $i ? 'false' : 'true'; ?>"><?php echo date('Y-m-d', $day) === G5_TIME_YMD ? '오늘' : date('n.j', $day); ?><i><?php echo $week[date('w', $day)]; ?></i></button><?php } ?></div>
    <?php foreach ($days as $i => $day) { $steps = get_kiln_days($day); $times = array_values($steps); $no = 0; ?><ol<?php if ($i) echo ' hidden'; ?>><?php foreach ($steps as $name => $time) { ?><?php $gap = isset($times[$no + 1]) ? (int) round(($times[$no + 1] - $times[$no]) / 86400) : 0; $no++; ?><li<?php if ($gap) echo ' style="--d:'.$gap.';--dots:'.max(1, $gap - 1).'"'.($gap > 1 ? '' : ' class="is_next"'); ?>><b><?php echo date('n월 j일', $time); ?></b><span><?php echo $name; ?><i><?php echo $week[date('w', $time)]; ?>요일</i></span></li><?php } ?></ol><?php } ?>
    <p class="go"><a href="<?php echo get_site_url('book'); ?>" class="b">수업 예약</a></p>
</section>
<?php } ?>

<?php if ($mends = get_site_posts('mend', 4, 0, 0, 90)) { ?>
<!-- 깨진 그릇: 네 조각을 금으로 이은 접시 -->
<section class="cl_mend">
    <header><h2 data-rise><?php echo $home['mend'][0]; ?></h2><p><?php echo $home['mend'][1]; ?></p></header>
    <div class="<?php echo count($mends) === 4 ? 'plate' : 'few'; ?>"><ul><?php foreach ($mends as $post) { ?><li><a href="<?php echo $post['href']; ?>"><span><em><?php echo get_text($post['ca_name']); ?></em><b><?php echo $post['subject']; ?><?php if ($post['wr_comment']) echo ' <i>('.$post['wr_comment'].')</i>'; ?></b><p><?php echo $post['excerpt']; ?></p><small><?php echo $post['name']; ?></small></span></a></li><?php } ?></ul><?php if (count($mends) === 4) { ?><svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true"><?php for ($i = 0; $i < 2; $i++) { ?><path d="M46 .2L44 14L48 27L46.5 40L49 51L51.5 64L49 77L53 88L52 99.8M.1 50L12 48L24 52L36 47L49 51L63 50L76 44L87 49L99.7 45"/><?php } ?></svg><?php } ?></div>
    <p class="go"><a href="<?php echo get_site_write_url('mend'); ?>" class="b">깨진 그릇 올리기</a><a href="<?php echo get_pretty_url('mend'); ?>">모두 보기<?php echo get_site_icon('arrow-right'); ?></a></p>
</section>
<?php } ?>

<?php if ($asks = get_site_posts('ask', 4, 0, 0, 120)) { ?>
<!-- 물어보기: 질문과 답을 나란히 -->
<section class="cl_ask">
    <header><h2 data-rise><?php echo $home['ask'][0]; ?></h2><p><?php echo $home['ask'][1]; ?></p><a href="<?php echo get_site_write_url('ask'); ?>" class="b">질문 쓰기</a></header>
    <dl><?php foreach ($asks as $post) { $reply = get_site_reply('ask', $post['wr_id'], 170); ?><div><dt><a href="<?php echo $post['href']; ?>"><?php echo $post['subject']; ?></a></dt><dd><?php if ($reply) { ?><b><?php echo $reply['name']; ?></b><?php echo $reply['text']; ?><?php } else { ?>저녁에 답을 쓰겠습니다.<?php } ?></dd></div><?php } ?></dl>
</section>
<?php } ?>

<!-- 마지막: 보고 있는 동안 유약에 금이 간다 -->
<a href="<?php echo get_site_url('book'); ?>" class="cl_last"><canvas aria-hidden="true"></canvas><b><?php echo $home['last'][0]; ?></b><span><?php echo $home['last'][1]; ?></span></a>

<?php
include_once(get_theme_path('tail.php'));
