<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));

$home = get_site('home');
$picks = get_site_items(4, '', 1);
// 쉬는 요일
$off = array();
foreach (get_site('hours') as $row) if (!$row[2]) $off = array_merge($off, $row[1]);
?>

<!-- 스크롤하면 꽃봉오리가 피고, 꽃 색이 상품을 따라 바뀐다. 상품은 쇼핑몰의 히트상품, 색은 상품의 여분필드1. 움직임은 js/home.js -->
<section class="fl_bloom" data-scene style="--long:<?php echo count($picks) + 2.2; ?>">
    <div class="stage">
        <canvas aria-hidden="true"></canvas>
        <div class="hello">
            <h2><?php echo $home['title']; ?></h2>
            <p data-until="<?php echo $home['until']; ?>" data-off="<?php echo implode(',', $off); ?>">매일 새벽에 고른 꽃을 그날 묶습니다.</p>
        </div>
        <?php if ($picks) { ?><ol class="picks">
            <?php foreach ($picks as $item) { ?><li data-color="<?php echo get_text($item['it_1']); ?>">
                <a href="<?php echo $item['href']; ?>" class="pic" tabindex="-1" aria-hidden="true"><?php echo $item['photo']; ?></a>
                <h3><a href="<?php echo $item['href']; ?>"><?php echo $item['name']; ?></a></h3>
                <p><?php echo $item['basic']; ?></p>
                <p class="cost"><b><?php echo $item['price']; ?></b><?php if ($item['cust']) echo '<del>'.$item['cust'].'</del>'; ?><?php print_site_cart_button($item, '담기', 'add'); ?></p>
            </li><?php } ?>
        </ol><?php } ?>
    </div>
</section>

<?php if ($goods = get_site_items(9)) { ?>
<!-- 쇼핑몰 상품 -->
<section class="fl_goods">
    <h2 data-rise><?php echo $home['goods']; ?></h2>
    <ul>
        <?php foreach ($goods as $item) { ?><li data-rise>
            <a href="<?php echo $item['href']; ?>" class="pic" tabindex="-1" aria-hidden="true"><?php echo $item['photo']; ?></a>
            <div><h3><a href="<?php echo $item['href']; ?>"><?php echo $item['name']; ?></a></h3><p><?php echo $item['rate'].$item['price']; ?></p></div>
            <?php print_site_cart_button($item, '담기', 'add'); ?>
        </li><?php } ?>
    </ul>
    <a href="<?php echo G5_SHOP_URL; ?>/" class="more">모두 보기<?php echo get_site_icon('arrow-right'); ?></a>
</section>
<?php } ?>

<!-- 어떤 날: 줄이 지나가는 동안 글 사이에서 사진이 벌어진다. 누르면 그 분류의 상품으로 간다 -->
<section class="fl_days">
    <?php foreach ($home['days'] as $row) { ?><a href="<?php echo shop_category_url($row[3]); ?>" data-pass><span><?php echo $row[0]; ?></span><i><?php echo get_site_img($row[1], ''); ?></i><span><?php echo $row[2]; ?></span></a><?php } ?>
</section>

<?php if ($gifts = get_site_posts('gift', 9, 640, 0, 60)) { $cols = array(array(), array(), array()); foreach ($gifts as $i => $post) $cols[$i % 3][] = $post; ?>
<!-- 사진 게시판의 새 글. 세 줄이 서로 다른 빠르기로 올라간다 -->
<section class="fl_gift" data-pass>
    <header><h2 data-rise><?php echo $home['photos'][0]; ?></h2><div><p><?php echo $home['photos'][1]; ?></p><a href="<?php echo get_site_write_url('gift'); ?>">사진 올리기</a></div></header>
    <div class="cols">
        <?php foreach ($cols as $list) { ?><ul><?php foreach ($list as $post) { ?><li><a href="<?php echo $post['href']; ?>"><?php if ($post['thumb']) { ?><span class="pic"><img src="<?php echo $post['thumb']; ?>" alt=""<?php echo get_img_loading_attr('lazy'); ?>></span><?php } ?><b><?php echo $post['subject']; ?><?php if ($post['wr_comment']) echo ' <small>('.$post['wr_comment'].')</small>'; ?></b><em><?php echo $post['excerpt']; ?></em><span class="by"><?php echo $post['name']; ?></span></a></li><?php } ?></ul><?php } ?>
    </div>
    <a href="<?php echo get_pretty_url('gift'); ?>" class="more">모두 보기<?php echo get_site_icon('arrow-right'); ?></a>
</section>
<?php } ?>

<?php if ($week = get_site_items(1, '50')) { $week = $week[0]; ?>
<!-- 꽃 구독 상품(분류 50). 기본설명의 줄마다 한 주씩 적는다 -->
<section class="fl_week" data-pass>
    <div class="petal"><?php echo get_site_img($home['week'][1], ''); ?></div>
    <div class="txt">
        <h2 data-rise><?php echo $home['week'][0]; ?></h2>
        <ol><?php foreach (array_filter(array_map('trim', explode("\n", $week['it_basic']))) as $line) { $line = explode(' ', get_text(strip_tags($line)), 2); ?><li><span><?php echo $line[0]; ?></span><?php echo isset($line[1]) ? $line[1] : ''; ?></li><?php } ?></ol>
        <p class="cost"><b><?php echo $week['price']; ?></b><?php if ($week['cust']) echo '<del>'.$week['cust'].'</del>'; ?><?php print_site_cart_button($week, '구독 시작', 'add'); ?></p>
    </div>
</section>
<?php } ?>

<?php if ($notes = get_site_posts('note', 3, 0, 0, 80)) { ?>
<section class="fl_note">
    <h2><a href="<?php echo get_pretty_url('note'); ?>"><?php echo $home['note']; ?></a></h2>
    <ul><?php foreach ($notes as $post) { ?><li><a href="<?php echo $post['href']; ?>"><b><?php echo $post['subject']; ?></b><em><?php echo $post['excerpt']; ?></em></a></li><?php } ?></ul>
</section>
<?php } ?>

<?php
print_site_section('map', array('title' => '가게에 들르셔도 됩니다'));
include_once(get_theme_path('tail.php'));
