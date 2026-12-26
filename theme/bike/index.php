<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));

$home = get_site('home');
$roads = get_site_posts('road', 4, 640, 0, 90);
$fixes = get_site_posts('fix', 8, 720, 0, 110);
$no = 0;
?>

<!-- 흩어진 부품이 자전거가 되고, 그 자전거로 강변을 달린다. 뼈대, 바퀴, 손잡이, 등은 쇼핑몰의 상품이고 길가의 표지판은 달린 길 게시판의 새 글이다.
     움직임은 js/home.js, 3D 는 js/ride.js -->
<section class="bk_ride" data-scene data-name="<?php echo strip_tags(get_site('name')); ?>" style="--long:<?php echo 1 + (6.35 + count($roads)) * 1.05; ?>">
    <div class="stage">
        <canvas aria-hidden="true"></canvas>
        <div class="hello"><h2><?php echo $home['title']; ?></h2><p><?php echo $home['lead']; ?></p></div>
        <?php foreach ($home['parts'] as $key => $row) { ?>
        <div class="pick" data-part="<?php echo $key; ?>">
            <h3><?php echo $row[0]; ?></h3>
            <p><?php echo $row[1]; ?></p>
            <ul><?php $no = 0; foreach (get_site_items(8, $row[2], 0, 200) as $item) { if (!$item['it_1'] || $no > 2) continue; ?>
                <li><button type="button" data-look="<?php echo get_text($item['it_1']); ?>" data-back="<?php echo get_text($item['it_2']); ?>" data-id="<?php echo $item['is_soldout'] ? '' : $item['it_id']; ?>" data-price="<?php echo (int) $item['it_price']; ?>" data-name="<?php echo $item['name']; ?>" aria-pressed="<?php echo $no++ ? 'false' : 'true'; ?>"><?php echo $item['photo']; ?><b><?php echo $item['name']; ?></b><span><?php echo $item['price']; ?></span></button></li>
            <?php } ?></ul>
        </div>
        <?php } ?>
        <?php foreach ($roads as $post) { ?><a href="<?php echo $post['href']; ?>" class="sign"><?php if ($post['thumb']) { ?><img src="<?php echo $post['thumb']; ?>" alt=""><?php } ?><span><small><?php echo $post['ca_name']; ?></small><b><?php echo $post['subject']; ?></b><?php if ($post['wr_comment']) echo ' ('.$post['wr_comment'].')'; ?></span></a><?php } ?>
        <div class="pick last" data-part="">
            <h3><?php echo $home['end'][0]; ?></h3>
            <p><?php echo $home['end'][1]; ?></p>
            <p class="go"><a href="<?php echo get_site_write_url('road'); ?>"><?php echo $home['road'][0]; ?></a><a href="<?php echo get_pretty_url('road'); ?>">달린 길 모두 보기</a></p>
        </div>
        <div class="total" aria-live="polite"><p><b></b><span></span></p><button type="button" data-cart="" data-names="">이대로 담기</button></div>
        <div class="meter"><button type="button" aria-label="종 울리기"><?php echo get_site_icon('bell'); ?></button><p><b>0</b>m</p></div>
    </div>
</section>
<script src="<?php echo get_versioned_asset_url(G5_THEME_URL.'/js/ride.js'); ?>"></script>

<!-- 내 키에 맞는 크기: 밀면 그림과 숫자가 바뀐다 -->
<section class="bk_fit">
    <div class="say">
        <p>내 키는 <label><output><?php echo $home['fit']['height']; ?></output>cm<span class="sound_only">키</span><input type="range" min="145" max="195" value="<?php echo $home['fit']['height']; ?>"></label></p>
        <p>뼈대는 <strong data-out="size">54</strong>,<br>안장은 <strong data-out="seat">70</strong>cm</p>
        <p class="note"><?php echo $home['fit']['note']; ?></p>
    </div>
    <svg viewBox="0 0 640 430" aria-hidden="true"><g class="ground"><path d="M20 400H620"/></g><g class="wheels"><circle cx="178" cy="284" r="114"/><circle cx="478" cy="284" r="114"/><circle cx="178" cy="284" r="5"/><circle cx="478" cy="284" r="5"/></g><path class="tube"/><path class="metal"/><path class="seat"/><g class="size"><path/><text></text></g></svg>
</section>

<?php if ($fixes) { ?>
<!-- 고친 자전거: 큰 바퀴가 스크롤한 만큼 돌고, 바퀴 위에 게시판의 사진이 서 있다 -->
<section class="bk_fix" data-scene style="--long:<?php echo 1.4 + count($fixes) * 0.42; ?>;--n:<?php echo count($fixes); ?>">
    <div class="stage">
        <header><h2><?php echo $home['fix'][0]; ?></h2><p><?php echo $home['fix'][1]; ?></p></header>
        <div class="wheel"><i aria-hidden="true"></i><?php foreach ($fixes as $i => $post) { ?><a href="<?php echo $post['href']; ?>" style="--i:<?php echo $i; ?>"<?php if (!$i) echo ' class="is_on"'; ?>><?php if ($post['thumb']) { ?><img src="<?php echo $post['thumb']; ?>" alt=""<?php echo get_img_loading_attr('lazy'); ?>><?php } ?><span class="sound_only"><?php echo $post['subject']; ?></span></a><?php } ?></div>
        <div class="now"><?php foreach ($fixes as $i => $post) { ?><a href="<?php echo $post['href']; ?>"<?php echo $i ? ' tabindex="-1"' : ' class="is_on"'; ?>><small><?php echo $post['ca_name']; ?></small><b><?php echo $post['subject']; ?><?php if ($post['wr_comment']) echo ' <i>('.$post['wr_comment'].')</i>'; ?></b><em><?php echo $post['excerpt']; ?></em></a><?php } ?></div>
        <p class="more"><a href="<?php echo get_pretty_url('fix'); ?>">모두 보기<?php echo get_site_icon('arrow-right'); ?></a></p>
    </div>
</section>
<?php } ?>

<section class="bk_price">
    <header><h2 data-rise><?php echo $home['price'][0]; ?></h2><p><?php echo $home['price'][1]; ?></p><a href="<?php echo get_site_url('repair'); ?>" class="b">정비 예약</a></header>
    <ul><?php foreach (get_site('prices') as $row) { ?><li><b><?php echo $row[0]; ?></b><small><?php echo $row[2]; ?></small><span><?php echo $row[1] ? number_format($row[1]).'원' : '받지 않습니다'; ?></span></li><?php } ?></ul>
</section>

<?php print_site_section('items', array('title' => get_site('shop_name'), 'lead' => get_site('shop_lead'), 'count' => 8, 'cols' => 4, 'more' => '모두 보기')); ?>

<?php if ($asks = get_site_posts('ask', 5, 640, 0, 120)) { ?>
<!-- 물어보기: 왼쪽은 손님, 오른쪽은 답 -->
<section class="bk_ask">
    <header><h2 data-rise><?php echo $home['ask'][0]; ?></h2><p><?php echo $home['ask'][1]; ?></p><a href="<?php echo get_site_write_url('ask'); ?>" class="b">질문 쓰기</a></header>
    <ul><?php foreach ($asks as $post) { $reply = get_site_reply('ask', $post['wr_id'], 170); ?><li><a href="<?php echo $post['href']; ?>"><b><?php echo $post['subject']; ?><?php if ($post['wr_comment']) echo ' <i>('.$post['wr_comment'].')</i>'; ?></b><small><?php echo $post['ca_name'].' · '.$post['name']; ?></small></a><p><?php if ($reply) { ?><b><?php echo $reply['name']; ?></b><?php echo $reply['text']; ?><?php } else { ?>답을 쓰고 있습니다.<?php } ?></p></li><?php } ?></ul>
    <p class="more"><a href="<?php echo get_pretty_url('ask'); ?>">모두 보기<?php echo get_site_icon('arrow-right'); ?></a></p>
</section>
<?php } ?>

<a href="<?php echo get_site_url('repair'); ?>" class="bk_last" data-pass><b><?php echo $home['last'][0]; ?></b><span><?php echo $home['last'][1]; ?></span><i aria-hidden="true"><svg viewBox="-50 -50 100 100"><circle r="46"/><circle r="38"/><circle r="5"/><?php for ($i = 0; $i < 14; $i++) { ?><path d="M0 5V38" transform="rotate(<?php echo round($i * 360 / 14, 1); ?>)"/><?php } ?></svg></i></a>

<?php
include_once(get_theme_path('tail.php'));
