<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));

$home = get_site('home');
$goods = get_site_items(12);
?>

<!-- 스크롤하면 아침부터 밤까지 하루가 흐른다. 움직임은 js/home.js -->
<section class="ps_day" data-scene style="--long:<?php echo count($home['day']) * 1.15; ?>">
    <div class="stage">
        <div class="sky" aria-hidden="true"><canvas></canvas><i class="sun"></i><i class="moon"></i></div>
        <svg class="land" viewBox="0 0 1440 420" preserveAspectRatio="none" aria-hidden="true">
            <path class="h1" d="M0 190 130 120 250 175 400 70 560 180 700 110 860 40 1010 150 1130 95 1290 170 1440 90V420H0z"/>
            <path class="h2" d="M0 260Q160 170 330 235T690 215T1010 250T1290 190T1440 225V420H0z"/>
            <path class="h3" d="M0 330 20 285 40 328 58 276 78 326 100 292 118 332 150 336 172 270 196 330 214 296 234 336 300 342 420 350 560 352 700 350 840 346 980 344 1040 338 1060 290 1080 336 1100 262 1126 334 1146 288 1168 332 1190 270 1214 330 1236 296 1256 332 1284 254 1312 330 1332 286 1354 330 1376 272 1400 328 1420 290 1440 326V420H0z"/>
            <path class="h4" d="M0 372Q360 352 720 366T1440 358V420H0z"/>
        </svg>
        <div class="fog" aria-hidden="true"><i></i><i></i><i></i></div>
        <h2><?php echo $home['title']; ?></h2>
        <time aria-hidden="true"><?php echo $home['day'][0][0]; ?></time>
        <div class="win" aria-hidden="true"><?php foreach ($home['day'] as $i => $row) echo get_site_img($row[3], '', '', $i < 2); ?></div>
        <ol class="say">
            <?php foreach ($home['day'] as $row) { ?><li data-time="<?php echo $row[0]; ?>">
                <h3><span class="sound_only"><?php echo $row[0]; ?> </span><?php echo $row[1]; ?></h3><p><?php echo $row[2]; ?></p>
                <?php foreach ($goods as $item) { if ($item['it_1'] !== $row[0]) continue; ?><div class="buy"><a href="<?php echo $item['href']; ?>"><?php echo $item['name']; ?></a><b><?php echo $item['price']; ?></b><?php print_site_cart_button($item, '미리 담기', 'add'); ?></div><?php } ?>
            </li><?php } ?>
        </ol>
    </div>
</section>

<?php $posts = get_site_posts('stay', 8, 0, 0, 46); if ($posts) { ?>
<!-- 머문 이야기 게시판의 새 글이 풍등으로 떠오른다 -->
<section class="ps_night" data-scene style="--long:3.7">
    <div class="stage">
        <canvas aria-hidden="true"></canvas>
        <header><h2><?php echo $home['night'][0]; ?></h2><p><?php echo $home['night'][1]; ?></p><a href="<?php echo get_site_write_url('stay'); ?>">이야기 남기기</a></header>
        <ul><?php foreach ($posts as $i => $post) { ?><li style="--i:<?php echo $i; ?>"><a href="<?php echo $post['href']; ?>"><h3><?php echo $post['subject']; ?><?php if ($post['wr_comment']) echo ' <span>('.$post['wr_comment'].')</span>'; ?></h3><p><?php echo $post['excerpt']; ?></p><small><?php echo $post['name']; ?></small></a></li><?php } ?></ul>
    </div>
</section>
<?php } ?>

<!-- 다시 아침. 방 -->
<section class="ps_rooms">
    <h2 data-rise>하루에 세 팀만 묵습니다</h2>
    <?php foreach ($home['rooms'] as $i => $room) { ?>
    <article>
        <figure data-pass><?php echo get_site_img($room[6], $room[0]); ?></figure>
        <div data-rise><h3><?php echo $room[0]; ?></h3><p><?php echo $room[1]; ?></p>
            <dl><div><dt>크기</dt><dd><?php echo $room[2]; ?></dd></div><div><dt>인원</dt><dd><?php echo $room[3]; ?></dd></div><div><dt>주중</dt><dd><?php echo $room[4]; ?></dd></div><div><dt>주말</dt><dd><?php echo $room[5]; ?></dd></div></dl>
            <a href="<?php echo get_site_url('reserve'); ?>">이 방 예약하기</a></div>
    </article>
    <?php } ?>
</section>

<?php
print_site_section('items', array('title' => '미리 주문하면<br>방에 놓아둡니다', 'class' => 'is_soft', 'count' => 5, 'cols' => 5));
print_site_section('posts', array('title' => '소식', 'board' => 'notice', 'count' => 3));
print_site_section('map', array('title' => '인제 나들목에서 25분'));

include_once(get_theme_path('tail.php'));
