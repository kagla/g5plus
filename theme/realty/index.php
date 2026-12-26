<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));
include_once(get_theme_path('biz/tour.php'));
include_once(get_theme_path('homes.php'));

$home = get_site('home');
$homes = get_site_posts('home', 8, 560, 420, 90);

// 스크롤한 만큼 오늘의 해가 지나간다. 흰 모형 동네에서 나온 집만 색이 있고, 그 앞을 지나 안이 보이는 집에 들어간다.
// 들고 갈 것과 재 볼 것과 창에 달 것은 쇼핑몰의 상품이고, 색이 있는 집은 나온 집 게시판의 새 글이다. 움직임은 js/home.js, 3D 는 js/model.js, 해의 자리는 js/sun.js
$first = array_slice($homes, 0, 4);
print_site_tour(array(
    'class' => 'ry_town is_side', 'board' => 'home', 'posts' => $first, 'end' => 4.7 + max(count($first), 0.4), 'pace' => 1.15, 'scene' => array('sun.js', 'model.js'),
    'data' => function($post) { return array('kind' => get_home_kind($post['ca_name']), 'dir' => get_home_side($post['wr_2'])); },
    'note' => function($post) { return implode(', ', array_filter(array($post['wr_1'], trim($post['wr_2'].' '.$post['wr_3'])), 'strlen')); },
));
?>

<!-- 볕이 몇 시간 들까요: 방향, 층, 앞 건물로 셈한다. 셈은 js/sun.js, 그림은 js/home.js -->
<section class="t_part ry_sun">
    <header><h2><?php echo $home['sun'][0]; ?></h2><p><?php echo $home['sun'][1]; ?></p></header>
    <div class="desk">
        <form id="ry_sun">
            <fieldset><legend>창이 보는 쪽</legend><div class="chips"><?php foreach (array('동향', '남동향', '남향', '남서향', '서향', '북향') as $name) { ?><label><input type="radio" name="dir" value="<?php echo $name; ?>"<?php if ($name === '남향') echo ' checked'; ?>><span><?php echo $name; ?></span></label><?php } ?></div></fieldset>
            <fieldset><legend>언제</legend><div class="chips"><?php foreach (array('today' => '오늘', 'winter' => '동지', 'spring' => '춘분', 'summer' => '하지') as $key => $name) { ?><label><input type="radio" name="day" value="<?php echo $key; ?>"<?php if ($key === 'today') echo ' checked'; ?>><span><?php echo $name; ?></span></label><?php } ?></div></fieldset>
            <label class="bar"><span>우리 집 <b data-for="floor">3층</b></span><input type="range" name="floor" min="1" max="15" value="3"></label>
            <label class="bar"><span>앞 건물 <b data-for="front">5층</b></span><input type="range" name="front" min="0" max="20" value="5"></label>
            <label class="bar"><span>앞 건물까지 <b data-for="far">18미터</b></span><input type="range" name="far" min="4" max="60" value="18"></label>
        </form>
        <div class="see">
            <p class="told" aria-live="polite"><b></b><span></span></p>
            <svg viewBox="0 0 960 372" role="img" aria-label="옆에서 본 우리 집과 앞 건물, 해의 자리">
                <rect class="front"/><rect class="ours"/><path class="floors"/><rect class="room"/><path class="beam"/><path class="ray"/><path class="glass"/><path class="land" d="M0 330h960"/>
                <g class="sun"><circle r="24"/></g>
            </svg>
            <div class="hour"><label class="bar"><span><b data-for="when">오후 12:30</b><em class="now"></em></span><input type="range" name="when" min="7" max="18" step="0.1667" value="12.5" form="ry_sun" aria-label="시각"></label></div>
            <div class="day" aria-hidden="true"></div>
            <p class="marks" aria-hidden="true"><?php foreach (array(6, 9, 12, 15, 18) as $h) echo '<span style="left:'.(($h - 4.5) / 16 * 100).'%">'.$h.'시</span>'; ?></p>
        </div>
    </div>
</section>

<?php if ($homes) { $most = 0; foreach ($homes as $post) $most = max($most, get_home_rent($post['wr_1'])); $most = max(50, (int) ceil($most / 10) * 10); ?>
<!-- 나온 집: 게시판의 새 글 여덟 개. 볕의 띠와 고르기는 js/home.js -->
<section class="t_part ry_list">
    <header><h2><?php echo $home['list'][0]; ?></h2><p><?php echo $home['list'][1]; ?></p></header>
    <div class="sift">
        <p><button type="button" data-kind-of="" aria-pressed="true">모두</button><?php foreach (array('원룸', '투룸', '주택', '상가') as $name) { ?><button type="button" data-kind-of="<?php echo $name; ?>" aria-pressed="false"><?php echo $name; ?></button><?php } ?></p>
        <label class="bar"><span>한 달에 <output>상관없음</output></span><input type="range" min="40" max="<?php echo $most; ?>" step="5" value="<?php echo $most; ?>"></label>
    </div>
    <ul><?php foreach ($homes as $post) { ?><li data-kind="<?php echo $post['ca_name']; ?>" data-dir="<?php echo get_home_side($post['wr_2']); ?>" data-floor="<?php echo get_home_floor($post['wr_3']); ?>" data-rent="<?php echo get_home_rent($post['wr_1']); ?>"><a href="<?php echo $post['href']; ?>"><?php if ($post['thumb']) { ?><img src="<?php echo $post['thumb']; ?>" alt="" loading="lazy"><?php } ?>
        <span class="name"><em><?php echo $post['ca_name']; ?></em><b><?php echo $post['subject']; ?><?php if ($post['wr_comment']) echo ' <u>('.$post['wr_comment'].')</u>'; ?></b><small><?php echo implode(', ', array_filter(array($post['wr_2'], $post['wr_3'], $post['wr_4']), 'strlen')); ?></small></span>
        <strong><?php echo $post['wr_1']; ?></strong><span class="light"><small class="hours"></small><span class="day" aria-hidden="true"></span></span></a></li><?php } ?></ul>
    <p class="none" hidden>이 값으로 나온 집이 아직 없습니다. 찾는 집에 적어 두시면 나올 때 알려 드리겠습니다.</p>
    <p class="more"><a href="<?php echo get_site_write_url('home'); ?>" class="b"><?php echo $home['list'][2]; ?></a><a href="<?php echo get_pretty_url('home'); ?>"><?php echo $home['list'][3]; ?><?php echo get_site_icon('arrow-right'); ?></a></p>
</section>
<?php } ?>

<?php if ($wants = get_site_posts('want', 4, 0, 0, 80)) { ?>
<section class="t_part ry_want">
    <header><h2><?php echo $home['want'][0]; ?></h2><p><?php echo $home['want'][1]; ?></p></header>
    <ul><?php foreach ($wants as $post) { $reply = get_site_reply('want', $post['wr_id'], 60); ?><li><a href="<?php echo $post['href']; ?>"><em><?php echo $post['ca_name']; ?></em><b><?php echo $post['subject']; ?></b><span><?php echo implode(', ', array_filter(array($post['wr_1'], $post['wr_2'], $post['wr_3']), 'strlen')); ?></span><small><?php echo $reply ? '<i>'.$reply['name'].'</i>'.$reply['text'] : '아직 답이 없습니다'; ?></small></a></li><?php } ?></ul>
    <p class="more"><a href="<?php echo get_site_write_url('want'); ?>" class="b"><?php echo $home['want'][2]; ?></a><a href="<?php echo get_pretty_url('want'); ?>"><?php echo $home['want'][3]; ?><?php echo get_site_icon('arrow-right'); ?></a></p>
</section>
<?php } ?>

<?php print_site_section('items', array('title' => $home['shop'][0], 'lead' => $home['shop'][1], 'cate' => '40', 'count' => 4, 'cols' => 4, 'more' => '모두 보기')); ?>

<?php print_site_asks($home['ask'], '문 여는 날에 답을 드리겠습니다.'); ?>

<a href="<?php echo get_site_url('book'); ?>" class="ry_last"><span><b><?php echo $home['last'][0]; ?></b><?php echo $home['last'][1]; ?></span><?php echo get_site_img('dusk'); ?></a>

<?php
include_once(get_theme_path('tail.php'));
