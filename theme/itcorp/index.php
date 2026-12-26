<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));

$home = get_site('home');
?>

<!-- 도형 칸. 스크롤하면 도형이 모여 글자가 되고, 화면을 파랗게 채운다. 움직임은 js/home.js -->
<section class="it_tiles" data-scene style="--long:4.4" data-word="<?php echo implode('|', $home['word']); ?>">
    <div class="stage">
        <canvas aria-hidden="true"></canvas>
        <h2><?php echo $home['title']; ?></h2>
        <p class="under"><?php echo $home['under']; ?></p>
        <p class="go"><a href="<?php echo get_site_url('contact'); ?>">문의하기</a><a href="#it_plan" class="line">요금 보기</a></p>
    </div>
</section>

<!-- 하는 일: 스크롤하면 사진을 담은 모양이 바뀐다 -->
<section class="it_works" data-scene style="--long:<?php echo count($home['works']) + 0.7; ?>">
    <div class="stage">
        <svg viewBox="-120 -120 240 240" aria-hidden="true">
            <defs><clipPath id="it_clip"><path/></clipPath></defs>
            <path class="back"/>
            <g clip-path="url(#it_clip)"><?php foreach ($home['works'] as $row) { ?><image href="<?php echo get_theme_url('img/'.$row[2].'.webp'); ?>" x="-112" y="-112" width="224" height="224" preserveAspectRatio="xMidYMid slice"/><?php } ?></g>
        </svg>
        <ol><?php foreach ($home['works'] as $row) { ?><li><h3><?php echo $row[0]; ?></h3><p><?php echo $row[1]; ?></p></li><?php } ?></ol>
        <a href="<?php echo get_site_url('service'); ?>">하는 일 자세히<?php echo get_site_icon('arrow-right'); ?></a>
    </div>
</section>

<?php
$asks = get_site_posts('ask', 6); $notes = get_site_posts('note', 2, 640, 420, 60); $news = get_site_posts('notice', 1, 0, 0, 60); $works = get_site_posts('works', 1, 640, 640, 60);
$counts = array();
foreach (array('ask', 'note', 'works') as $bo) { $board = get_board_db($bo, true); if (!empty($board['bo_table'])) $counts[$board['bo_subject']] = array((int) $board['bo_count_write'], $bo); }
?>
<!-- 게시판의 새 글이 크기가 다른 칸에 담긴다 -->
<section class="it_board">
    <header><h2 data-rise><?php echo $home['board'][0]; ?></h2><p data-rise style="--d:0.1s"><?php echo $home['board'][1]; ?></p></header>
    <div class="grid">
        <?php if ($asks) { ?><div class="cell ask" data-rise>
            <h3><a href="<?php echo get_pretty_url('ask'); ?>"><?php echo $asks[0]['bo_subject']; ?></a></h3>
            <ul><?php foreach ($asks as $post) { ?><li><a href="<?php echo $post['href']; ?>"><span class="t"><?php echo $post['subject']; ?></span><span class="n<?php if (!$post['wr_comment']) echo ' is_wait'; ?>"><?php echo $post['wr_comment'] ? '답변 '.$post['wr_comment'] : '기다리는 중'; ?></span></a></li><?php } ?></ul>
            <a href="<?php echo get_site_write_url('ask'); ?>" class="write">질문하기</a>
        </div><?php } ?>
        <?php if (!empty($works[0]['thumb'])) { ?><a href="<?php echo $works[0]['href']; ?>" class="cell photo" data-rise style="--d:0.08s"><img src="<?php echo $works[0]['thumb']; ?>" alt="" width="640" height="640"<?php echo get_img_loading_attr('lazy'); ?>><span><small><?php echo $works[0]['bo_subject']; ?></small><b><?php echo $works[0]['subject']; ?></b></span></a><?php } ?>
        <?php foreach (array_slice($counts, 0, 2) as $name => $row) { ?><a href="<?php echo get_pretty_url($row[1]); ?>" class="cell count" data-rise style="--d:0.14s"><b data-count="<?php echo $row[0]; ?>"><?php echo number_format($row[0]); ?></b><span><?php echo $name; ?></span></a><?php } ?>
        <?php foreach ($notes as $post) { ?><a href="<?php echo $post['href']; ?>" class="cell note" data-rise style="--d:0.06s"><span><small><?php echo $post['bo_subject']; ?></small><b><?php echo $post['subject']; ?></b><em><?php echo $post['excerpt']; ?></em></span><?php if ($post['thumb']) { ?><img src="<?php echo $post['thumb']; ?>" alt="" width="640" height="420"<?php echo get_img_loading_attr('lazy'); ?>><?php } ?></a><?php } ?>
        <?php if ($news) { ?><a href="<?php echo $news[0]['href']; ?>" class="cell news" data-rise style="--d:0.1s"><small><?php echo $news[0]['bo_subject']; ?></small><b><?php echo $news[0]['subject']; ?></b><em><?php echo $news[0]['excerpt']; ?></em></a><?php } ?>
    </div>
</section>

<?php $plans = array('달마다' => get_site_items(3, '10'), '해마다' => get_site_items(3, '20')); if ($plans['달마다']) { ?>
<!-- 쇼핑몰의 요금제 상품(분류 10 은 달마다, 20 은 해마다). 상품 기본설명의 줄마다 한 가지씩 적는다 -->
<section class="it_plan" id="it_plan" data-tabs>
    <header><h2 data-rise><?php echo $home['plan'][0]; ?></h2><p><?php echo $home['plan'][1]; ?></p>
        <?php if ($plans['해마다']) { ?><div class="pick" role="group" aria-label="내는 방법"><?php $n = 0; foreach ($plans as $name => $list) { ?><button type="button" data-tab="<?php echo $name; ?>" aria-pressed="<?php echo $n++ ? 'false' : 'true'; ?>"><?php echo $name; ?><?php if ($n == 2 && $list[0]['rate']) echo ' <small>'.$list[0]['rate'].' 싸게</small>'; ?></button><?php } ?></div><?php } ?></header>
    <?php $n = 0; foreach ($plans as $name => $list) { if (!$list) continue; ?><ul data-panel="<?php echo $name; ?>"<?php if ($n++) echo ' hidden'; ?>>
        <?php foreach ($list as $item) { ?><li>
            <?php echo $item['photo']; ?>
            <h3><a href="<?php echo $item['href']; ?>"><?php echo $item['name']; ?></a></h3>
            <p class="cost"><b><?php echo $item['price']; ?></b><?php if ($item['cust']) echo ' <del>'.$item['cust'].'</del>'; ?></p>
            <ul><?php foreach (array_filter(array_map('trim', explode("\n", $item['it_basic']))) as $line) echo '<li>'.get_site_icon('check').get_text(strip_tags($line)).'</li>'; ?></ul>
            <?php print_site_cart_button($item, '이 요금제로 시작', 'add'); ?>
        </li><?php } ?>
    </ul><?php } ?>
</section>
<?php } ?>

<?php print_site_section('items', array('title' => '바로 쓰는 양식', 'count' => 4, 'cate' => '30', 'cols' => 4, 'more' => '상점 모두 보기')); ?>

<a href="<?php echo get_site_url('contact'); ?>" class="it_last"><h2 data-rise="clip"><?php echo $home['last']; ?></h2><span><?php echo get_site_icon('arrow-right'); ?><span class="sound_only">문의하기</span></span></a>

<?php
include_once(get_theme_path('tail.php'));
