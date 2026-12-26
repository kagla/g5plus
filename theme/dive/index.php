<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));

$home = get_site('home');
$news = get_site_posts('notice', 1);
$logs = get_site_posts('log', 4, 640, 0, 90);
foreach ($logs as $i => $post) { // 글에 적은 수심. 적지 않은 글은 차례대로 벌려 놓는다
    $depth = (float) preg_replace('/[^0-9.]/', '', $post['wr_1']);
    $logs[$i]['depth'] = max(2.4, min(16.6, $depth ? $depth : 4 + $i * 4));
}
usort($logs, function($a, $b) { return $a['depth'] < $b['depth'] ? -1 : ($a['depth'] > $b['depth'] ? 1 : 0); });
$month = (int) date('n', G5_SERVER_TIME);
?>

<!-- 스크롤한 만큼 바닷속으로 내려갔다가 올라온다. 물안경, 오리발, 라이트는 쇼핑몰의 상품이고, 줄에 매달린 사진은 물속 일지의 새 글이다. 글에 적은 수심에서 나타난다.
     움직임은 js/home.js, 3D 는 js/sea.js -->
<section class="dv_sea" data-scene data-name="<?php echo strip_tags(get_site('name')); ?>" data-fin="<?php echo (float) $home['fin_at']; ?>" style="--long:<?php echo 1 + (4.75 + count($logs)) * 1.05; ?>">
    <div class="stage">
        <canvas aria-hidden="true"></canvas>
        <svg class="mask" aria-hidden="true"><path class="skin"/><path class="rim"/></svg>
        <div class="hello">
            <h2><?php echo $home['title']; ?></h2><p><?php echo $home['lead']; ?></p>
            <?php if ($news) { ?><a href="<?php echo $news[0]['href']; ?>" class="news"><b><?php echo $home['news']; ?></b><?php echo $news[0]['subject']; ?></a><?php } ?>
        </div>
        <?php foreach ($logs as $post) { ?><a href="<?php echo $post['href']; ?>" class="log<?php if (!$post['thumb']) echo ' is_text'; ?>" data-depth="<?php echo $post['depth']; ?>"><?php if ($post['thumb']) { ?><img src="<?php echo $post['thumb']; ?>" alt=""><?php } ?><span><small><?php echo rtrim(rtrim(number_format($post['depth'], 1), '0'), '.'); ?>m</small><b><?php echo $post['subject']; ?></b><?php if ($post['wr_comment']) echo ' ('.$post['wr_comment'].')'; ?><?php if (!$post['thumb']) { ?><em><?php echo $post['excerpt']; ?></em><?php } ?></span></a><?php } ?>
        <?php foreach ($home['gear'] as $key => $row) { ?>
        <div class="pick" data-part="<?php echo $key; ?>">
            <h3><?php echo $row[0]; ?></h3>
            <p><?php echo $row[1]; ?></p>
            <ul><?php $no = 0; foreach (get_site_items(8, $row[2], 0, 200) as $item) { if (!$item['it_1'] || $no > 2) continue; ?>
                <li><button type="button" data-look="<?php echo get_text($item['it_1']); ?>" data-id="<?php echo $item['is_soldout'] ? '' : $item['it_id']; ?>" data-price="<?php echo (int) $item['it_price']; ?>" data-name="<?php echo $item['name']; ?>" aria-pressed="<?php echo $no++ ? 'false' : 'true'; ?>"><?php echo $item['photo']; ?><b><?php echo $item['name']; ?></b><span><?php echo $item['price']; ?></span></button></li>
            <?php } ?></ul>
        </div>
        <?php } ?>
        <div class="pick last" data-part="">
            <h3><?php echo $home['end'][0]; ?></h3>
            <p><?php echo $home['end'][1]; ?></p>
            <p class="go"><a href="<?php echo get_site_write_url('log'); ?>"><?php echo $home['end'][2]; ?></a><a href="<?php echo get_pretty_url('log'); ?>"><?php echo $home['end'][3]; ?></a></p>
        </div>
        <div class="total" aria-live="polite"><p><b></b><span></span></p><button type="button" data-cart="" data-names="">이대로 담기</button></div>
        <div class="meter"><p><b>0.0</b>m<span>수면</span></p><button type="button" aria-label="공기통 두드리기" title="공기통 두드리기"><?php echo get_site_icon('fish'); ?></button></div>
    </div>
</section>
<script src="<?php echo get_versioned_asset_url(G5_THEME_URL.'/js/sea.js'); ?>"></script>

<!-- 달마다의 물 온도: 달을 누르면 옷과 볼 것이 바뀐다 -->
<section class="dv_year">
    <div class="say" aria-live="polite">
        <h2><span data-out="month"><?php echo $month; ?></span>월 <?php echo $home['year'][0]; ?>은 <strong data-out="temp"></strong>도</h2>
        <p><b data-out="wear"></b><span data-out="note"></span></p>
    </div>
    <ul><?php foreach (get_site('year') as $i => $row) { ?><li><button type="button" data-temp="<?php echo $row[0]; ?>" data-wear="<?php echo $row[1]; ?>" data-note="<?php echo $row[2]; ?>" aria-pressed="<?php echo $i + 1 === $month ? 'true' : 'false'; ?>" style="--t:<?php echo $row[0]; ?>;--i:<?php echo $i; ?>"><i aria-hidden="true"></i><span><?php echo $i + 1; ?><em>월</em></span><b><?php echo $row[0]; ?></b></button></li><?php } ?></ul>
    <p class="note"><?php echo $home['year'][1]; ?></p>
</section>

<!-- 교육: 자격마다 내려갈 수 있는 깊이만큼 물기둥이 내려온다 -->
<section class="dv_go" data-pass>
    <header><h2><?php echo $home['go'][0]; ?></h2><p><?php echo $home['go'][1]; ?></p></header>
    <ul><?php foreach (get_site('courses') as $row) { ?><li style="--m:<?php echo $row[1]; ?>"><div><b><?php echo $row[0]; ?></b><p><?php echo $row[4]; ?></p><p class="cost"><?php echo $row[2]; ?> <strong><?php echo number_format($row[3]); ?>원</strong></p></div><i><span><?php echo $row[1]; ?><small>m</small></span></i></li><?php } ?></ul>
    <a href="<?php echo get_site_url('book'); ?>" class="b">배 예약</a>
</section>

<?php if ($seen = get_site_posts('seen', 8, 640, 0, 90)) { ?>
<!-- 본 것: 네 줄의 사진이 서로 다른 빠르기로 떠오른다 -->
<section class="dv_seen" data-pass>
    <header><h2><?php echo $home['seen'][0]; ?></h2><p><?php echo $home['seen'][1]; ?></p><p class="go"><a href="<?php echo get_site_write_url('seen'); ?>" class="b">사진 올리기</a><a href="<?php echo get_pretty_url('seen'); ?>">모두 보기<?php echo get_site_icon('arrow-right'); ?></a></p></header>
    <div class="cols"><?php for ($c = 0; $c < 4; $c++) { ?><ul style="--c:<?php echo $c; ?>"><?php foreach ($seen as $i => $post) { if ($i % 4 !== $c) continue; ?><li><a href="<?php echo $post['href']; ?>"><?php if ($post['thumb']) { ?><img src="<?php echo $post['thumb']; ?>" alt=""<?php echo get_img_loading_attr('lazy'); ?>><?php } ?><b><?php echo $post['subject']; ?><?php if ($post['wr_comment']) echo ' <i>('.$post['wr_comment'].')</i>'; ?></b><small><?php echo $post['name']; ?></small></a></li><?php } ?></ul><?php } ?></div>
</section>
<?php } ?>

<?php if ($mates = get_site_posts('mate', 5, 0, 0, 90)) { ?>
<!-- 짝 구해요: 여분필드 1 이 날, 2 가 남은 자리 -->
<section class="dv_mate">
    <header><h2 data-rise><?php echo $home['mate'][0]; ?></h2><p><?php echo $home['mate'][1]; ?></p><a href="<?php echo get_site_write_url('mate'); ?>" class="b">같이 갈 사람 찾기</a></header>
    <ul><?php foreach ($mates as $post) { $seat = min(8, (int) $post['wr_2']); ?><li><a href="<?php echo $post['href']; ?>"><em><?php echo $post['wr_1'] ? $post['wr_1'] : $post['date']; ?></em><span><b><?php echo $post['subject']; ?><?php if ($post['wr_comment']) echo ' <i>('.$post['wr_comment'].')</i>'; ?></b><small><?php echo $post['name']; ?></small></span><?php if ($seat) { ?><u aria-label="남은 자리 <?php echo $seat; ?>"><?php echo str_repeat('<s></s>', $seat); ?><strong><?php echo $seat; ?>자리</strong></u><?php } ?></a></li><?php } ?></ul>
    <p class="more"><a href="<?php echo get_pretty_url('mate'); ?>">모두 보기<?php echo get_site_icon('arrow-right'); ?></a></p>
</section>
<?php } ?>

<?php print_site_section('items', array('title' => get_site('shop_name'), 'lead' => get_site('shop_lead'), 'count' => 8, 'cols' => 4, 'more' => '모두 보기')); ?>

<?php if ($asks = get_site_posts('ask', 5, 0, 0, 120)) { ?>
<!-- 물어보기: 누르면 답이 펼쳐진다 -->
<section class="dv_ask">
    <header><h2 data-rise><?php echo $home['ask'][0]; ?></h2><p><?php echo $home['ask'][1]; ?></p><a href="<?php echo get_site_write_url('ask'); ?>" class="b">질문 쓰기</a></header>
    <div><?php foreach ($asks as $i => $post) { $reply = get_site_reply('ask', $post['wr_id'], 170); ?><details<?php if (!$i) echo ' open'; ?>><summary><?php echo $post['subject']; ?></summary><p><?php if ($reply) { ?><b><?php echo $reply['name']; ?></b><?php echo $reply['text']; ?><?php } else { ?>답을 쓰고 있습니다.<?php } ?> <a href="<?php echo $post['href']; ?>">글 보기</a></p></details><?php } ?></div>
</section>
<?php } ?>

<a href="<?php echo get_site_url('book'); ?>" class="dv_last" data-pass><canvas aria-hidden="true"></canvas><b><?php echo $home['last'][0]; ?></b><span><?php echo $home['last'][1]; ?></span></a>

<?php
include_once(get_theme_path('tail.php'));
