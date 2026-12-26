<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));
include_once(get_theme_path('bowl.php'));

$home = get_site('home');
$news = get_site_posts('notice', 1);
$bowls = get_site_posts('bowl', 4, 560, 420, 90);
$short = function($name) { return preg_replace('/\s.*$/u', '', $name); }; // 벽에 붙은 차림표에는 이름의 첫 낱말만 적는다
?>

<!-- 스크롤한 만큼 밤이 지난다. 화면이 둘로 갈라져 한쪽은 국밥, 한쪽은 칼국수가 되고 점심에 한 상에서 만난다. 국밥, 칼국수, 곁들임은 쇼핑몰의 상품이고,
     옆자리의 그릇은 오늘 먹은 것 게시판의 새 글이다. 움직임은 js/home.js, 3D 는 js/kitchen.js -->
<section class="gk_two" data-scene style="--long:<?php echo 1 + (5.25 + max(1, count($bowls))) * 1.08; ?>">
    <div class="stage">
        <canvas aria-hidden="true"></canvas>
        <i class="seam" aria-hidden="true"></i>
        <svg class="tie" aria-hidden="true"><path/><circle r="6"/></svg>
        <div class="hello">
            <h2><span><?php echo $home['title'][0]; ?></span> <span><?php echo $home['title'][1]; ?></span></h2><p><?php echo $home['lead']; ?></p>
            <?php if ($news) { ?><a href="<?php echo $news[0]['href']; ?>" class="news"><b><?php echo $home['news']; ?></b><?php echo $news[0]['subject']; ?></a><?php } ?>
        </div>
        <p class="clock" aria-hidden="true"></p>
        <p class="cap is_l" aria-hidden="true"><b></b><span></span></p><p class="cap is_r" aria-hidden="true"><b></b><span></span></p>
        <?php foreach ($bowls as $post) { ?><a href="<?php echo $post['href']; ?>" class="log" data-kind="<?php echo get_bowl_kind($post['ca_name'], $post['wr_1']); ?>" data-left="<?php echo get_bowl_left($post['wr_3']); ?>"><?php if ($post['thumb']) { ?><img src="<?php echo $post['thumb']; ?>" alt=""><?php } ?><span><small><?php echo implode(', ', array_filter(array($post['wr_1'], $post['wr_2']), 'strlen')); ?></small><b><?php echo $post['subject']; ?></b><?php if ($post['wr_comment']) echo ' ('.$post['wr_comment'].')'; ?><em><?php echo $post['excerpt']; ?></em></span></a><?php } ?>
        <?php foreach ($home['gear'] as $key => $row) { ?>
        <div class="pick" data-part="<?php echo $key; ?>">
            <div class="say"><h3><?php echo $row[0]; ?></h3><p><?php echo $row[1]; ?></p></div>
            <ul><?php $no = 0; foreach (get_site_items(8, $row[2], 0, 200) as $item) { if (!$item['it_1'] || $no > 2) continue; ?>
                <li><button type="button" data-look="<?php echo get_text($item['it_1']); ?>" data-id="<?php echo $item['is_soldout'] ? '' : $item['it_id']; ?>" data-price="<?php echo (int) $item['it_price']; ?>" data-name="<?php echo $item['name']; ?>" data-sign="<?php echo $short($item['name']); ?>" aria-pressed="<?php echo $no++ ? 'false' : 'true'; ?>"><?php echo $item['photo']; ?><span><b><?php echo $item['name']; ?></b><?php echo $item['price']; ?></span></button></li>
            <?php } ?></ul>
        </div>
        <?php } ?>
        <div class="pick last" data-part="">
            <div class="say"><h3><?php echo $home['end'][0]; ?></h3><p><?php echo $home['end'][1]; ?></p></div>
            <p class="go"><a href="<?php echo get_site_write_url('bowl'); ?>"><?php echo $home['end'][2]; ?></a><a href="<?php echo get_pretty_url('bowl'); ?>"><?php echo $home['end'][3]; ?></a></p>
        </div>
        <div class="total" aria-live="polite"><p><b></b><span></span></p><button type="button" data-cart="" data-names="">이대로 담기</button></div>
    </div>
</section>
<script src="<?php echo get_versioned_asset_url(G5_THEME_URL.'/js/kitchen.js'); ?>"></script>

<!-- 차림표: 왼쪽은 국밥, 오른쪽은 칼국수. 이름과 값은 쇼핑몰의 상품이다 -->
<section class="gk_menu">
    <header><h2><?php echo $home['menu'][0]; ?></h2><p><?php echo $home['menu'][1]; ?></p></header>
    <div class="halves"><?php foreach (array('soup', 'noodle') as $key) { $row = $home['gear'][$key]; ?>
        <ul><?php foreach (get_site_items(6, $row[2], 0, 400) as $item) { ?><li><a href="<?php echo $item['href']; ?>"><?php echo $item['photo']; ?><span><b><?php echo $item['name']; ?></b><em><?php echo $item['price']; ?></em><small><?php echo get_text(preg_replace('/^(.+?\.)\s.*$/us', '$1', strip_tags($item['it_basic']))); ?></small></span></a></li><?php } ?></ul>
    <?php } ?></div>
    <ul class="sides"><?php foreach (get_site_items(3, $home['gear']['side'][2], 0, 200) as $item) { ?><li><a href="<?php echo $item['href']; ?>"><?php echo $item['photo']; ?><span><b><?php echo $item['name']; ?></b><em><?php echo $item['price']; ?></em></span></a></li><?php } ?></ul>
</section>

<?php $now = get_open_dishes(); ?>
<!-- 솥의 하루: 밤 아홉 시부터 다음 밤 아홉 시까지. 시각은 site.php 의 day 에 있다 -->
<section class="gk_day">
    <header><h2><?php echo $home['day'][0]; ?></h2><p><b><?php echo $now ? '지금은 '.add_subject_josa(implode('과 ', $now)).' 됩니다.' : '지금은 솥을 닦고 있습니다.'; ?></b> <?php echo $home['day'][1]; ?></p></header>
    <div class="line">
        <ol class="hours" aria-hidden="true"><?php foreach (array(21, 0, 3, 6, 9, 12, 15, 18) as $hour) { ?><li style="--at:<?php echo get_day_spot($hour); ?>"><?php echo $hour ? $hour.'시' : '자정'; ?></li><?php } ?></ol>
        <?php foreach (get_site('day') as $name => $list) { ?><div class="lane"><h3><?php echo $name; ?></h3><ol><?php foreach ($list as $row) { $from = get_day_spot($row[0]); $size = round(fmod($row[1] - $row[0] + 24, 24) / 24, 4); $clock = function($h) { return floor($h).'시'.($h - floor($h) ? ' 반' : ''); }; ?><li<?php if ($row[3]) echo ' class="is_on"'; ?> style="--at:<?php echo $from; ?>;--size:<?php echo $size; ?>"><b><?php echo $row[2]; ?></b><span><?php echo $clock($row[0]).' ~ '.$clock($row[1]); ?></span></li><?php } ?></ol></div><?php } ?>
        <i class="needle" aria-hidden="true"><b>지금</b></i>
    </div>
</section>

<?php $mixes = get_site_posts('mix', 6, 0, 0, 80); $jars = get_site('jars'); ?>
<!-- 간 맞추기: 넣은 숟갈만큼 국물의 색이 바뀐다. 아래의 그릇은 회원의 글에 적힌 숟갈 수로 그린다 -->
<section class="gk_mix">
    <header><h2><?php echo $home['mix'][0]; ?></h2><p><?php echo $home['mix'][1]; ?></p></header>
    <div class="desk">
        <div class="pot"><div class="soup mine" data-salt="0"><i></i><i></i><i></i></div></div>
        <div class="jar"><?php foreach ($jars as $key => $row) { ?><button type="button" data-add="<?php echo $key; ?>" data-name="<?php echo $row[0]; ?>" aria-pressed="false" class="is_<?php echo $key; ?>"><span aria-hidden="true"></span><b><?php echo $row[0]; ?></b><small><?php echo $row[1]; ?></small><i>안 넣음</i></button><?php } ?>
            <p class="mine_say" aria-live="polite">아무것도 넣지 않은 국물</p>
            <a href="<?php echo get_site_write_url('mix'); ?>" class="b mine_go" hidden><?php echo $home['mix'][2]; ?></a>
        </div>
    </div>
    <?php if ($mixes) { ?><ul class="mixes"><?php foreach ($mixes as $post) { $n = array(get_spoon_count($post['wr_1']), get_spoon_count($post['wr_2']), get_spoon_count($post['wr_3'])); $said = array(); foreach (array_values($jars) as $i => $row) if ($n[$i]) $said[] = $row[0].' '.get_text($post['wr_'.($i + 1)]); ?><li><a href="<?php echo $post['href']; ?>">
        <span class="soup<?php if ($post['ca_name'] === '칼국수') echo ' is_white'; ?>" style="--red:<?php echo round($n[1] / 3, 2); ?>;--seed:<?php echo round($n[2] / 3, 2); ?>" data-salt="<?php echo $n[0]; ?>" aria-hidden="true"><i></i><i></i><i></i></span>
        <span class="t"><b><?php echo $post['subject']; ?><?php if ($post['wr_comment']) echo ' <u>('.$post['wr_comment'].')</u>'; ?></b><small><?php echo $said ? implode(', ', $said) : '넣지 않음'; ?></small><em><?php echo $post['excerpt']; ?></em></span>
    </a></li><?php } ?></ul>
    <p class="more"><a href="<?php echo get_pretty_url('mix'); ?>"><?php echo $home['mix'][3]; ?><?php echo get_site_icon('arrow-right'); ?></a></p><?php } ?>
</section>

<?php print_site_section('items', array('title' => get_site('shop_name'), 'lead' => get_site('shop_lead'), 'cate' => '40', 'count' => 8, 'cols' => 4, 'more' => '모두 보기')); ?>

<?php if ($asks = get_site_posts('ask', 4, 0, 0, 120)) { ?>
<!-- 물어보기: 질문과 답을 나란히 -->
<section class="gk_ask">
    <header><h2><?php echo $home['ask'][0]; ?></h2><p><?php echo $home['ask'][1]; ?></p><a href="<?php echo get_site_write_url('ask'); ?>" class="b">질문 쓰기</a></header>
    <dl><?php foreach ($asks as $post) { $reply = get_site_reply('ask', $post['wr_id'], 170); ?><div><dt><a href="<?php echo $post['href']; ?>"><?php echo $post['subject']; ?></a></dt><dd><?php if ($reply) { ?><b><?php echo $reply['name']; ?></b><?php echo $reply['text']; ?><?php } else { ?>점심이 지나면 답을 쓰겠습니다.<?php } ?></dd></div><?php } ?></dl>
</section>
<?php } ?>

<!-- 마지막: 국물에 뜬 기름방울. 손을 대면 밀려나고 서로 닿으면 하나가 된다 -->
<a href="<?php echo get_site_url('location'); ?>" class="gk_last"><canvas aria-hidden="true"></canvas><b><?php echo $home['last'][0]; ?></b><span><?php echo $home['last'][1]; ?></span></a>

<?php
include_once(get_theme_path('tail.php'));
