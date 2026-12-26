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

<?php
// 사진 게시판의 새 글이 공간에 떠다닌다. 글이 모자라면 site.php 에 적은 사진으로 채운다.
$posts = array_values(array_filter(get_site_posts('works', 16, 640, 0), function($post) { return $post['thumb']; }));
$fill = array_slice($home['photos'], 0, max(0, 14 - count($posts)));
?>
<!-- 사진 사이를 지나가면 사진들이 고리로 모인다. 움직임은 js/home.js -->
<section class="st_space" data-scene style="--long:6">
    <div class="stage">
        <div class="world" aria-hidden="true">
            <?php foreach ($posts as $post) { ?><a href="<?php echo $post['href']; ?>" tabindex="-1" title="<?php echo $post['subject']; ?>"><img src="<?php echo $post['thumb']; ?>" alt=""></a><?php } ?>
            <?php foreach ($fill as $name) echo '<span>'.get_site_img($name, '', '', true).'</span>'; ?>
        </div>
        <?php foreach ($home['titles'] as $i => $title) echo '<h2 class="t'.$i.'">'.$title.'</h2>'; ?>
        <p class="go"><a href="<?php echo get_site_url('reserve'); ?>">촬영 예약</a><a href="<?php echo get_pretty_url('works'); ?>" class="line">사진 모두 보기</a></p>
    </div>
</section>

<section class="st_words"><p data-words><?php echo $home['words']; ?></p></section>

<!-- 아래로 내리면 옆으로 간다 -->
<section class="st_row" data-scene style="--long:<?php echo count($home['shoots']) * 0.75 + 1; ?>">
    <div class="stage"><div class="track">
        <h2>어떤 날을<br>담을까요</h2>
        <?php foreach ($home['shoots'] as $row) { ?>
        <a href="<?php echo get_site_url('reserve'); ?>">
            <figure><?php echo get_site_img($row[4]); ?></figure>
            <h3><?php echo $row[0]; ?></h3>
            <p><?php echo $row[1]; ?></p>
            <ul><?php foreach ($row[5] as $text) echo '<li>'.$text.'</li>'; ?></ul>
            <span><?php echo $row[3]; ?><b><?php echo $row[2]; ?></b></span>
        </a>
        <?php } ?>
    </div></div>
</section>

<!-- 마우스가 등불이 된다 -->
<section class="st_light">
    <div class="dim" aria-hidden="true"><?php foreach (array('couple', 'step', 'lace', 'old', 'kid', 'walk') as $name) echo get_site_img($name); ?></div>
    <div class="lit" aria-hidden="true"><?php foreach (array('couple', 'step', 'lace', 'old', 'kid', 'walk') as $name) echo get_site_img($name); ?></div>
    <div class="txt"><h2><?php echo $home['light'][0]; ?></h2><p><?php echo $home['light'][1]; ?></p></div>
</section>

<?php $frames = get_site_items(4, '10', 0, 480); if ($frames) { ?>
<!-- 쇼핑몰의 액자 상품을 실제 크기로 벽에 걸어 본다 -->
<section class="st_wall" data-scene style="--long:<?php echo count($frames) + 0.6; ?>">
    <div class="stage">
        <div class="txt">
            <h2><?php echo $home['wall'][0]; ?></h2>
            <p><?php echo $home['wall'][1]; ?></p>
            <ul><?php foreach ($frames as $i => $item) { ?><li data-size="<?php echo get_text($item['it_1']); ?>">
                <h3><a href="<?php echo $item['href']; ?>"><?php echo $item['name']; ?></a> <small><?php echo str_replace('x', ' × ', get_text($item['it_1'])); ?>cm</small></h3>
                <span><?php echo $item['price']; ?></span><?php print_site_cart_button($item, '담기', 'add'); ?>
            </li><?php } ?></ul>
            <a href="<?php echo G5_SHOP_URL; ?>/" class="more">앨범과 인화도 보기<?php echo get_site_icon('arrow-right'); ?></a>
        </div>
        <div class="wall" aria-hidden="true">
            <div class="frame"><?php foreach (array_slice($posts, 1, count($frames)) as $post) echo '<img src="'.$post['thumb'].'" alt="">'; ?></div>
            <svg viewBox="0 0 360 150"><path d="M30 142v-14h14v14zM316 142v-14h14v14z" fill="#6b5641"/><rect x="24" y="22" width="312" height="92" rx="18" class="b"/><rect x="38" y="70" width="142" height="50" rx="10" class="c"/><rect x="180" y="70" width="142" height="50" rx="10" class="c"/><rect x="4" y="52" width="40" height="78" rx="16" class="a"/><rect x="316" y="52" width="40" height="78" rx="16" class="a"/><rect x="62" y="38" width="46" height="46" rx="9" class="p" transform="rotate(-10 85 61)"/></svg>
        </div>
    </div>
</section>
<?php } ?>

<?php $posts = get_site_posts('review', 5, 0, 0, 80); if ($posts) { ?>
<section class="st_review">
    <header><h2 data-rise>다녀가신 분들</h2><a href="<?php echo get_site_write_url('review'); ?>" class="t_btn">후기 쓰기</a></header>
    <ul><?php foreach ($posts as $post) { ?><li data-rise><a href="<?php echo $post['href']; ?>"><h3><?php echo $post['subject']; ?><?php if ($post['wr_comment']) echo ' <span>('.$post['wr_comment'].')</span>'; ?></h3><p><?php echo $post['excerpt']; ?></p><small><?php echo $post['name']; ?></small></a></li><?php } ?></ul>
</section>
<?php } ?>

<?php
print_site_section('map', array('title' => '연남동 2층, 큰 창이 있는 집'));

include_once(get_theme_path('tail.php'));
