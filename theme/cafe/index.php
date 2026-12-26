<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));

$home = get_site('home');
$cups = $home['cups'];
?>

<!-- 스크롤하면 온도가 올라가며 잔이 바뀐다. 움직임은 js/home.js -->
<section class="cf_heat" data-scene style="--long:<?php echo count($cups) + 0.6; ?>;--heat:<?php echo $cups[0][5]; ?>">
    <div class="stage">
        <h2><?php echo $home['title']; ?></h2>
        <div class="num" aria-hidden="true"><b><?php echo $cups[0][0]; ?></b><sup>°</sup></div>
        <div class="cups">
            <?php foreach ($cups as $i => $cup) { ?><figure data-heat="<?php echo $cup[0]; ?>" data-color="<?php echo $cup[5]; ?>"><?php echo get_site_img($cup[4], $cup[1], '', true); ?></figure><?php } ?>
        </div>
        <ol class="info">
            <?php foreach ($cups as $cup) { ?><li><h3><?php echo $cup[1]; ?><span class="sound_only"> <?php echo $cup[0]; ?>도</span></h3><p><?php echo $cup[2]; ?></p><b><?php echo $cup[3]; ?></b></li><?php } ?>
        </ol>
        <div class="scale" aria-hidden="true"><i></i></div>
    </div>
</section>

<section class="cf_words"><p data-words><?php echo $home['words']; ?></p></section>

<section class="cf_board s_in">
    <h2 data-rise>메뉴</h2>
    <?php include get_theme_path('biz/sections/drinks.php'); ?>
</section>

<?php $beans = get_site_items(count($home['beans']), '10', 0, 480); if ($beans) { ?>
<!-- 쇼핑몰의 원두 상품이 카드로 겹쳐 쌓인다 -->
<section class="cf_beans">
    <h2 data-rise>하루에 세 번,<br>다른 원두</h2>
    <?php foreach ($beans as $i => $item) {
        $color = $home['beans'][$i];
        $taste = array_map('intval', explode(',', $item['it_1']));
        if (count($taste) !== 6) $taste = array(7, 5, 7, 5, 6, 6);
    ?>
    <article style="--bg:<?php echo $color[0]; ?>;--fg:<?php echo $color[1]; ?>;--blob:<?php echo $color[2]; ?>;--no:<?php echo $i; ?>" data-pass>
        <div class="card">
            <div class="txt">
                <?php if ($item['it_origin']) { ?><p><?php echo get_text($item['it_origin']); ?></p><?php } ?>
                <h3><a href="<?php echo $item['href']; ?>"><?php echo $item['name']; ?></a></h3>
                <p><?php echo $item['basic']; ?></p>
                <div class="buy"><b><?php echo $item['price']; ?><?php if ($item['cust']) echo ' <del>'.$item['cust'].'</del>'; ?></b><?php print_site_cart_button($item, '장바구니에 담기', 'add'); ?></div>
            </div>
            <svg viewBox="-150 -150 300 300" role="img" aria-label="맛: 향 <?php echo vsprintf('%d, 신맛 %d, 단맛 %d, 쓴맛 %d, 무게 %d, 여운 %d', $taste); ?>" data-taste="<?php echo implode(',', $taste); ?>"><path/></svg>
        </div>
    </article>
    <?php } ?>
</section>
<?php } ?>

<?php $goods = array_merge(get_site_items(2, '20'), get_site_items(2, '30'), get_site_items(2, '40')); if ($goods) { ?>
<section class="cf_goods s_in">
    <h2 data-rise>집에서도 같은 온도로</h2>
    <ul class="s_items" style="--cols:<?php echo min(3, count($goods)); ?>"><?php foreach (array_slice($goods, 0, 3) as $item) { ?><li>
        <a href="<?php echo $item['href']; ?>" class="pic" tabindex="-1" aria-hidden="true"><?php echo $item['photo']; ?></a>
        <h3><a href="<?php echo $item['href']; ?>"><?php echo $item['name']; ?></a></h3>
        <p class="cost"><span><?php echo $item['rate'].$item['price']; ?></span><?php print_site_cart_button($item, '담기', 'add'); ?></p>
    </li><?php } ?></ul>
</section>
<?php } ?>

<?php $posts = get_site_posts('talk', 8, 0, 0, 60); if ($posts) { ?>
<!-- 손님 이야기 게시판의 새 글이 말풍선으로 흘러간다 -->
<section class="cf_talk">
    <header><h2 data-rise>손님 이야기</h2><a href="<?php echo get_site_write_url('talk'); ?>">이야기 남기기<?php echo get_site_icon('arrow-up-right'); ?></a></header>
    <?php foreach (array_chunk($posts, (int) ceil(count($posts) / 2)) as $i => $row) { ?>
    <div class="line" data-flow="<?php echo $i ? '-1' : '1'; ?>"><ul><?php foreach ($row as $post) { ?><li><a href="<?php echo $post['href']; ?>"><h3><?php echo $post['subject']; ?><?php if ($post['wr_comment']) echo ' <span>('.$post['wr_comment'].')</span>'; ?></h3><p><?php echo $post['excerpt']; ?></p><small><?php echo $post['name']; ?></small></a></li><?php } ?></ul></div>
    <?php } ?>
</section>
<?php } ?>

<section class="cf_place" data-scene style="--long:2.2">
    <div class="stage">
        <h2><span><?php echo $home['place'][0]; ?></span> <span><?php echo $home['place'][1]; ?></span></h2>
        <figure><?php echo get_site_img('hall', '창가 자리에 놓인 라떼'); ?></figure>
        <div class="txt"><p><?php echo get_site('address'); ?></p><p><?php list($is_open, $today) = get_site_today(); echo $today; ?></p><a href="<?php echo get_site_url('location'); ?>">오시는 길<?php echo get_site_icon('arrow-up-right'); ?></a></div>
    </div>
</section>

<?php $posts = get_site_posts('news', 5); if ($posts) { ?>
<section class="cf_news s_in">
    <h2 data-rise>소식</h2>
    <ul><?php foreach ($posts as $post) { ?><li><a href="<?php echo $post['href']; ?>"><span><?php echo $post['ca_name']; ?></span><h3><?php echo $post['subject']; ?></h3><time><?php echo $post['date']; ?></time></a></li><?php } ?></ul>
</section>
<?php } ?>

<a href="<?php echo get_site_url('order'); ?>" class="cf_flow"><span data-flow><span>회의에 스무 잔이 필요하세요?&nbsp; 식지 않게 가져다드립니다&nbsp; <i></i>&nbsp;</span></span></a>

<?php
include_once(get_theme_path('tail.php'));
