<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));
include_once(get_theme_path('biz/tour.php'));
include_once(get_theme_path('days.php'));

$home = get_site('home');
$busy = get_site('busy');
$week = array('일', '월', '화', '수', '목', '금', '토');

// 스크롤한 만큼 하루가 간다. 아침 여덟 시에 옛집의 짐을 싸서 사다리차로 내리고, 트럭으로 길을 달려 저녁에 새집에 푼다.
// 트럭과 상자와 새집의 일은 쇼핑몰의 상품이고, 길가의 집은 이사 온 이야기 게시판의 새 글이다. 움직임은 js/home.js, 3D 는 js/town.js
$homes = get_site_posts('story', 4, 560, 420, 90);
print_site_tour(array(
    'class' => 'mv_day is_side', 'board' => 'story', 'posts' => $homes, 'end' => 7.2 + max(count($homes), 0.4), 'scene' => array('town.js'),
    'data' => function($post) { return array('kind' => get_home_kind($post['ca_name'])); },
    'note' => function($post) { return implode(', ', array_filter(array($post['wr_1'], $post['wr_3']), 'strlen')); },
));

$sizes = array_values(array_filter(get_site_items(8, '10', 0, 120), function($item) { return $item['it_1'] !== ''; }));
usort($sizes, function($a, $b) { return $a['it_price'] - $b['it_price']; });
$days = get_moving_days(6);
$first = 0;
foreach ($days as $i => $day) if (!$day['past'] && !$day['busy']) { $first = $i; break; }
?>

<!-- 언제 옮길까요: 음력으로 셈한 손 없는 날과 붐비는 날. 날을 누르면 그날의 값이 나온다. 음력은 days.php, 오르는 정도는 site.php 의 busy -->
<section class="t_part mv_when">
    <header><h2><?php echo $home['days'][0]; ?></h2><p><?php echo $home['days'][1]; ?></p></header>
    <div class="desk">
        <div class="cal">
            <p class="week" aria-hidden="true"><?php foreach ($week as $name) echo '<span>'.$name.'</span>'; ?></p>
            <ol><?php foreach ($days as $i => $day) { $j = (int) date('j', $day['time']); $why = array(); if ($day['free']) $why[] = '손 없는 날'; if (in_array(date('w', $day['time']), array('5', '6'))) $why[] = $week[date('w', $day['time'])].'요일'; if ($day['end']) $why[] = '달의 끝'; ?>
                <li><button type="button" class="is_<?php echo $day['busy']; ?><?php if ($day['free']) echo ' is_free'; ?>"<?php if ($day['past']) echo ' disabled'; ?> aria-pressed="<?php echo $i === $first ? 'true' : 'false'; ?>" data-date="<?php echo date('Y-m-d', $day['time']); ?>" data-day="<?php echo date('n월 j일 ', $day['time']).$week[date('w', $day['time'])]; ?>요일" data-why="음력 <?php echo get_lunar_name($day['lunar']).($why ? ', '.implode(', ', $why) : ', 붐비지 않는 날'); ?>" data-by="<?php echo $busy[$day['busy']]; ?>"><b><?php echo $i === 0 || $j === 1 ? date('n.j', $day['time']) : $j; ?></b><?php if ($day['free']) { ?><span>손 없는 날</span><?php } ?></button></li>
            <?php } ?></ol>
        </div>
        <div class="bill" aria-live="polite">
            <h3><?php echo date('n월 j일 ', $days[$first]['time']).$week[date('w', $days[$first]['time'])]; ?>요일</h3><p>음력 <?php echo get_lunar_name($days[$first]['lunar']); ?>, 붐비지 않는 날</p>
            <ul><?php foreach ($sizes as $item) { ?><li data-price="<?php echo (int) $item['it_price']; ?>"><?php echo $item['photo']; ?><span><?php echo $item['name']; ?></span><b><?php echo $item['price']; ?></b></li><?php } ?></ul>
            <a href="<?php echo get_site_url('book'); ?>?fill[1]=<?php echo date('Y-m-d', $days[$first]['time']); ?>" class="b">이날로 견적 받기</a>
        </div>
    </div>
</section>

<!-- 몇 톤이면 될까요: 누른 물건을 js/home.js 가 트럭의 짐칸에 쌓는다. 크기는 site.php 의 goods, 트럭은 trucks -->
<section class="t_part mv_load">
    <header><h2><?php echo $home['load'][0]; ?></h2><p><?php echo $home['load'][1]; ?></p></header>
    <div class="yard">
        <div class="goods"><?php foreach (get_site('goods') as $name => $o) { ?><button type="button" data-size="<?php echo $o[0].','.$o[1].','.$o[2]; ?>" data-color="<?php echo $o[3]; ?>"><i style="--c:<?php echo $o[3]; ?>;--w:<?php echo $o[0]; ?>;--h:<?php echo $o[1]; ?>" aria-hidden="true"></i><?php echo $name; ?><span></span></button><?php } ?></div>
        <div class="lorry"><div class="cargo" aria-hidden="true"></div><svg viewBox="0 0 190 256" aria-hidden="true"><path d="M4 18h132q12 0 17 12l27 72q6 14 6 26v68H4z" fill="#ff6a2b"/><path d="M52 40h76q8 0 11 8l20 56H52z" fill="#33566e"/><path d="M60 118h20v8H60zM172 132h14v26h-14z" fill="#fff"/><path d="M0 196h190v18H0z" fill="#2a2c38"/><circle cx="112" cy="214" r="40" fill="#2a2c38"/><circle cx="112" cy="214" r="18" fill="#fff"/></svg></div>
        <?php foreach (get_site('trucks') as $name => $o) { $id = ''; foreach ($sizes as $item) if ($item['it_1'] === $o[2]) $id = $item['it_id']; ?><i class="truck" hidden data-name="<?php echo $name; ?>" data-long="<?php echo $o[0]; ?>" data-for="<?php echo $o[1]; ?>" data-id="<?php echo $id; ?>"></i><?php } ?>
        <p class="told" aria-live="polite"><b></b><span></span></p>
        <p class="more"><button type="button" class="b" data-cart="" data-names="">이 트럭 담기</button><button type="button" class="empty">다 내리기</button></p>
    </div>
</section>

<?php if ($gives = get_site_posts('give', 4, 480, 480, 60)) { ?>
<section class="t_part mv_give">
    <header><h2><?php echo $home['give'][0]; ?></h2><p><?php echo $home['give'][1]; ?></p></header>
    <ul><?php foreach ($gives as $post) { ?><li<?php if ($post['ca_name'] === '주인 생김') echo ' class="is_gone"'; ?>><a href="<?php echo $post['href']; ?>"><?php if ($post['thumb']) { ?><img src="<?php echo $post['thumb']; ?>" alt="" loading="lazy"><?php } ?><em><?php echo $post['ca_name']; ?></em><b><?php echo $post['subject']; ?><?php if ($post['wr_comment']) echo ' <u>('.$post['wr_comment'].')</u>'; ?></b><small><?php echo implode(', ', array_filter(array($post['wr_1'], $post['wr_2']), 'strlen')); ?></small></a></li><?php } ?></ul>
    <p class="more"><a href="<?php echo get_site_write_url('give'); ?>" class="b"><?php echo $home['give'][2]; ?></a><a href="<?php echo get_pretty_url('give'); ?>"><?php echo $home['give'][3]; ?><?php echo get_site_icon('arrow-right'); ?></a></p>
</section>
<?php } ?>

<?php print_site_section('items', array('title' => $home['shop'][0], 'lead' => $home['shop'][1], 'cate' => '40', 'count' => 4, 'cols' => 4, 'more' => '모두 보기')); ?>

<?php print_site_asks($home['ask'], '저녁에 답을 드리겠습니다.'); ?>

<a href="<?php echo get_site_url('book'); ?>" class="mv_last"><span><b><?php echo $home['last'][0]; ?></b><?php echo $home['last'][1]; ?></span><?php echo get_site_img('night'); ?></a>

<?php
include_once(get_theme_path('tail.php'));
