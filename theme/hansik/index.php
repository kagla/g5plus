<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));

$home = get_site('home');

// 그릇마다 붙는 상품: 상품의 여분필드1에 그릇 이름을 적는다.
$dishes = array();
foreach (get_site_items(30, '', 0, 200) as $item) if ($item['it_1'] && !isset($dishes[$item['it_1']])) $dishes[$item['it_1']] = $item;
?>

<!-- 보자기를 풀면 한 상. 그릇은 쇼핑몰의 상품이고, 빈 그릇의 글은 남긴 말 게시판의 새 글이다. 움직임은 js/home.js, 3D 는 js/table.js -->
<section class="hs_table" data-scene data-cloth="<?php echo $home['cloth']; ?>" style="--long:<?php echo count($home['tour']) + 5.2; ?>">
    <div class="stage">
        <canvas aria-hidden="true"></canvas>
        <div class="hello"><h2><?php echo $home['title']; ?></h2><p><?php echo $home['lead']; ?></p></div>
        <?php foreach ($home['tour'] as $row) { ?>
        <div class="slip" data-look="<?php echo implode(',', $row[2]); ?>">
            <h3><?php echo $row[0]; ?></h3>
            <p><?php echo $row[1]; ?></p>
            <ul><?php foreach ($row[2] as $key) { if (empty($dishes[$key])) continue; $item = $dishes[$key]; ?><li><a href="<?php echo $item['href']; ?>"><?php echo $item['name']; ?></a><span><?php echo $item['price']; ?></span><?php print_site_cart_button($item, '담기', 'add'); ?></li><?php } ?></ul>
        </div>
        <?php } ?>
        <div class="slip all">
            <h3><?php echo $home['all'][0]; ?></h3>
            <p><?php echo $home['all'][1]; ?></p>
            <div class="sum"><strong aria-live="polite"></strong><button type="button" class="t_btn" data-cart="" data-names="">남은 것 담기</button></div>
        </div>
        <?php foreach ($dishes as $key => $item) { ?><button type="button" class="dish" data-dish="<?php echo $key; ?>" data-id="<?php echo $item['is_soldout'] ? '' : $item['it_id']; ?>" data-price="<?php echo (int) $item['it_price']; ?>" aria-pressed="true"><span><b><?php echo $item['name']; ?></b> <i><?php echo $item['price']; ?></i></span></button><?php } ?>
        <div class="slip after">
            <h3><?php echo $home['after'][0]; ?></h3>
            <p><?php echo $home['after'][1]; ?></p>
            <p class="go"><a href="<?php echo get_site_write_url('review'); ?>" class="t_btn">나도 남기기</a><a href="<?php echo get_pretty_url('review'); ?>" class="t_btn line">모두 보기</a></p>
        </div>
        <?php foreach (get_site_posts('review', 4) as $post) { ?><a href="<?php echo $post['href']; ?>" class="word"><span><b><?php echo $post['subject']; ?><?php if ($post['wr_comment']) echo ' <small>('.$post['wr_comment'].')</small>'; ?></b><i><?php echo $post['name']; ?></i></span></a><?php } ?>
    </div>
</section>
<script src="<?php echo get_versioned_asset_url(G5_THEME_URL.'/js/table.js'); ?>"></script>

<!-- 차림표: 세로로 쓴다. 이름에 마우스를 올리면 사진이 바뀐다 -->
<section class="hs_menu">
    <h2>차림표</h2>
    <ul><?php foreach ($home['menu'] as $i => $row) { ?><li data-img="<?php echo $i; ?>" data-rise style="--d:<?php echo $i * 0.07; ?>s"><b><?php echo $row[0]; ?></b><small><?php echo $row[2]; ?></small><span><?php echo number_format($row[1]); ?></span></li><?php } ?></ul>
    <div class="pics" aria-hidden="true"><?php foreach ($home['menu'] as $i => $row) echo get_site_img($row[3], '', $i ? '' : 'is_on'); ?></div>
</section>

<?php if ($posts = get_site_posts('market', 3, 900, 0, 120)) { ?>
<!-- 장 보기 기록: 오늘 장 게시판의 새 글 -->
<section class="hs_market">
    <header><h2 data-rise><?php echo $home['market'][0]; ?></h2><p><?php echo $home['market'][1]; ?></p><a href="<?php echo get_pretty_url('market'); ?>">모두 보기<?php echo get_site_icon('arrow-right'); ?></a></header>
    <?php foreach ($posts as $post) { ?><a href="<?php echo $post['href']; ?>" class="card" data-rise><?php if ($post['thumb']) { ?><span class="pic"><img src="<?php echo $post['thumb']; ?>" alt=""<?php echo get_img_loading_attr('lazy'); ?>></span><?php } ?><time><?php echo $post['date']; ?></time><b><?php echo $post['subject']; ?><?php if ($post['wr_comment']) echo ' <small>('.$post['wr_comment'].')</small>'; ?></b><em><?php echo $post['excerpt']; ?></em></a><?php } ?>
</section>
<?php } ?>

<?php if ($gifts = get_site_items(2, '30')) { ?>
<!-- 선물 보자기 -->
<section class="hs_gift">
    <h2 data-rise><?php echo $home['gift']; ?></h2>
    <div><?php foreach ($gifts as $item) { ?><article data-pass><a href="<?php echo $item['href']; ?>" class="pic" tabindex="-1" aria-hidden="true"><?php echo $item['photo']; ?></a><h3><a href="<?php echo $item['href']; ?>"><?php echo $item['name']; ?></a></h3><p><?php echo $item['basic']; ?></p><p class="buy"><b><?php echo $item['price']; ?></b><?php print_site_cart_button($item, '담기', 'add'); ?></p></article><?php } ?></div>
</section>
<?php } ?>

<?php print_site_section('items', array('title' => get_site('shop_name'), 'lead' => get_site('shop_lead'), 'count' => 8, 'cols' => 4, 'more' => '모두 보기')); ?>

<!-- 자리 -->
<section class="hs_seat">
    <h2 data-rise><?php echo $home['seat']; ?></h2>
    <ul><?php foreach ($home['seats'] as $row) { ?><li><a href="<?php echo get_site_url('reserve'); ?>"><b><?php echo $row[0]; ?></b><span><?php echo $row[1]; ?></span><em><?php echo $row[2]; ?></em><?php echo get_site_icon('arrow-right'); ?></a></li><?php } ?></ul>
</section>

<?php
include_once(get_theme_path('tail.php'));
