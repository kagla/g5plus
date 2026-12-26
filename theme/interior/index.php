<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));

$home = get_site('home');
$cost = $home['cost'];
$stories = get_site_posts('story', 6, 900, 0, 110);

$sum = 0;
foreach ($cost['items'] as $row) if ($row[3]) $sum += $row[2] * ($row[1] === '평' ? $cost['now'] : 1);
?>

<!-- 도면이 방이 된다. 바닥, 벽, 가구, 조명은 쇼핑몰의 상품이고, 액자는 고친 집 게시판의 새 글이다. 움직임은 js/home.js, 3D 는 js/room.js -->
<section class="in_room" data-scene style="--long:<?php echo count($home['rooms']) * 1.35 + 3.4; ?>">
    <div class="stage">
        <canvas aria-hidden="true"></canvas>
        <div class="hello"><h2><?php echo $home['title']; ?></h2><p><?php echo $home['lead']; ?></p></div>
        <?php foreach ($home['rooms'] as $key => $row) { ?>
        <div class="pick" data-room="<?php echo $key; ?>">
            <h3><?php echo $row[0]; ?></h3>
            <p><?php echo $row[1]; ?></p>
            <ul><?php $no = 0; foreach (get_site_items(8, $row[2], 0, 200) as $item) { if (!$item['it_1'] || $no > 2) continue; ?>
                <li><button type="button" data-look="<?php echo get_text($item['it_1']); ?>" data-id="<?php echo $item['is_soldout'] ? '' : $item['it_id']; ?>" data-price="<?php echo (int) $item['it_price']; ?>" data-name="<?php echo $item['name']; ?>" aria-pressed="<?php echo $no++ ? 'false' : 'true'; ?>"><?php echo $item['photo']; ?><b><?php echo $item['name']; ?></b><span><?php echo $item['price']; ?></span></button><?php print_site_cart_button($item, '담기', 'add'); ?></li>
            <?php } ?></ul>
        </div>
        <?php } ?>
        <div class="pick last">
            <h3><?php echo $home['wall'][0]; ?></h3>
            <p><?php echo $home['wall'][1]; ?></p>
            <p class="go"><a href="<?php echo get_site_write_url('story'); ?>">우리 집도 걸기</a><a href="<?php echo get_pretty_url('story'); ?>">모두 보기</a></p>
        </div>
        <?php foreach (array_slice($stories, 0, 3) as $i => $post) { ?><a href="<?php echo $post['href']; ?>" class="hook" data-pic="<?php echo $i; ?>"<?php if ($post['thumb']) echo ' data-src="'.$post['thumb'].'"'; ?>><span><b><?php echo $post['subject']; ?></b><?php if ($post['wr_comment']) echo ' ('.$post['wr_comment'].')'; ?></span></a><?php } ?>
        <div class="total" aria-live="polite"><p><b></b><span></span></p><button type="button" data-cart="" data-names="">이 방 그대로 담기</button></div>
    </div>
</section>
<script src="<?php echo get_versioned_asset_url(G5_THEME_URL.'/js/room.js'); ?>"></script>

<!-- 비용 어림: 넓이를 밀고 고칠 곳을 누르면 값이 바뀐다 -->
<section class="in_cost" data-from="<?php echo $cost['from']; ?>">
    <p class="say">우리 집은 <label><output><?php echo $cost['now']; ?></output>평<span class="sound_only">집 넓이</span><input type="range" min="<?php echo $cost['from']; ?>" max="<?php echo $cost['to']; ?>" value="<?php echo $cost['now']; ?>"></label><br>
        <?php foreach ($cost['items'] as $row) { ?><button type="button" data-by="<?php echo $row[1]; ?>" data-cost="<?php echo $row[2]; ?>" aria-pressed="<?php echo $row[3] ? 'true' : 'false'; ?>"><?php echo $row[0]; ?></button> <?php } ?><br>
        고치면 약 <strong><?php echo number_format($sum); ?></strong>만 원</p>
    <p class="note"><?php echo $cost['note']; ?> <a href="<?php echo get_site_url('estimate'); ?>">정확한 견적 받기</a></p>
</section>

<!-- 공사 날짜: 내리는 만큼 날짜가 간다 -->
<section class="in_days" data-pass>
    <h2 data-rise>스물여덟 날의 순서</h2>
    <ol>
        <?php foreach ($home['days'] as $row) { ?><li style="--a:<?php echo $row[1]; ?>;--n:<?php echo $row[2] - $row[1] + 1; ?>"><b><?php echo $row[0]; ?></b><span class="bar"><i></i><em><?php echo $row[1].'–'.$row[2]; ?>일 <span><?php echo $row[3]; ?></span></em></span></li><?php } ?>
        <li class="now" aria-hidden="true"><i></i></li>
    </ol>
</section>

<?php if ($stories) { ?>
<!-- 고친 집: 사진 게시판의 새 글이 한 장씩 겹쳐 쌓인다 -->
<section class="in_story">
    <header><h2 data-rise><?php echo $home['story'][0]; ?></h2><p><?php echo $home['story'][1]; ?></p></header>
    <?php foreach ($stories as $i => $post) { ?><a href="<?php echo $post['href']; ?>" class="card" style="--i:<?php echo $i; ?>">
        <span class="text"><small><?php echo $post['ca_name']; ?></small><b><?php echo $post['subject']; ?></b><em><?php echo $post['excerpt']; ?></em><span><?php echo $post['name']; ?><?php if ($post['wr_comment']) echo ' · 댓글 '.$post['wr_comment']; ?></span></span>
        <?php if ($post['thumb']) { ?><span class="pic"><img src="<?php echo $post['thumb']; ?>" alt=""<?php echo get_img_loading_attr('lazy'); ?>></span><?php } ?>
    </a><?php } ?>
    <p class="more"><a href="<?php echo get_pretty_url('story'); ?>">모두 보기<?php echo get_site_icon('arrow-right'); ?></a></p>
</section>
<?php } ?>

<?php print_site_section('items', array('title' => get_site('shop_name'), 'lead' => get_site('shop_lead'), 'count' => 8, 'cols' => 4, 'more' => '모두 보기')); ?>

<?php if ($asks = get_site_posts('ask', 5, 640, 0, 130)) { ?>
<section class="in_ask">
    <header><h2 data-rise><?php echo $home['ask']; ?></h2><a href="<?php echo get_site_write_url('ask'); ?>">질문 쓰기</a></header>
    <div class="list"><?php foreach ($asks as $i => $post) { $reply = get_site_reply('ask', $post['wr_id'], 160); ?><details<?php echo $i ? '' : ' open'; ?>><summary><small><?php echo $post['ca_name']; ?></small><b><?php echo $post['subject']; ?></b></summary><p><?php echo $post['excerpt']; ?></p><?php if ($reply) { ?><p class="re"><b><?php echo $reply['name']; ?></b><?php echo $reply['text']; ?></p><?php } ?><a href="<?php echo $post['href']; ?>">이어서 읽기</a></details><?php } ?>
        <a href="<?php echo get_pretty_url('ask'); ?>" class="more">모두 보기<?php echo get_site_icon('arrow-right'); ?></a></div>
</section>
<?php } ?>

<a href="<?php echo get_site_url('estimate'); ?>" class="in_last" data-pass><span class="tape" aria-hidden="true"></span><b><?php echo $home['last'][0]; ?></b><span><?php echo $home['last'][1]; ?></span><?php echo get_site_icon('arrow-right'); ?></a>

<?php
include_once(get_theme_path('tail.php'));
