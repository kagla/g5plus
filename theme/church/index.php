<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));
include_once(get_theme_path('biz/tour.php'));
include_once(get_theme_path('meet.php'));

$home = get_site('home');
$week = array('일', '월', '화', '수', '목', '금', '토');
$prays = get_site_posts('pray', 4, 0, 0, 90);

// 스크롤한 만큼 일요일 하루가 간다. 창과 꽃과 초는 쇼핑몰의 상품이고, 초 놓는 상의 촛불은 기도 나눔 게시판의 새 글이다. 글에 달린 댓글 수만큼 작은 초가 곁에 켜진다.
// 움직임은 js/home.js, 3D 는 js/model.js, 색유리 그림은 js/glass.js
print_site_tour(array(
    'class' => 'ch_day', 'board' => 'pray', 'posts' => $prays, 'end' => 5.3 + max(count($prays), 0.4), 'pace' => 0.98, 'scene' => array('glass.js', 'model.js'),
    'attr' => array('sign' => get_site('name'), 'next' => $home['next'], 'hymn' => implode(',', get_site('hymns'))),
    'data' => function($post) { return array('kind' => $post['ca_name'], 'count' => (int) $post['wr_comment']); },
    'note' => function($post) { return $post['ca_name']; },
));

$verse = get_verse();
$meets = get_meet_list();
$first = get_site('first');
$sunday = get_next_sunday();
?>

<section class="t_part ch_verse">
    <blockquote><p><?php echo $verse[0]; ?></p><cite><?php echo $verse[1]; ?></cite></blockquote>
</section>

<!-- 이번 주 모임: 다음에 열리는 차례로 놓는다. 모임은 site.php 의 meets -->
<section class="t_part ch_week">
    <header><h2><?php echo $home['week'][0]; ?></h2><p><?php echo $home['week'][1]; ?></p></header>
    <ol><?php foreach ($meets as $i => $meet) { $far = (int) round((strtotime(date('Y-m-d', $meet['time'])) - strtotime(G5_TIME_YMD)) / 86400); ?><li class="<?php if (!$i) echo 'is_next'; if ($meet['is_worship']) echo ' is_worship'; ?>"><time datetime="<?php echo date('c', $meet['time']); ?>"><b><?php echo $week[date('w', $meet['time'])]; ?></b><i><?php echo date('n.j', $meet['time']); ?></i></time><strong><?php echo $meet['name']; ?></strong><span class="when"><?php echo get_meet_time($meet['time']); ?></span><span class="who"><?php echo $meet['place'].', '.$meet['who']; ?></span><em><?php echo $far === 0 ? '오늘' : ($far === 1 ? '내일' : $far.'일 뒤'); ?></em></li><?php } ?></ol>
</section>

<!-- 처음 오시는 날: 누구와 어느 예배에 오는지 고르면 차례가 바뀐다. 차례는 site.php 의 first -->
<section class="t_part ch_first" data-first="<?php echo htmlspecialchars(json_encode($first), ENT_QUOTES, 'UTF-8'); ?>">
    <div class="ask say_h">
        <h2><?php echo $home['first'][0]; ?></h2><p><?php echo $home['first'][1]; ?></p>
        <form>
            <fieldset><legend>누구와 오세요</legend><div class="chips"><?php $i = 0; foreach ($first as $name => $row) { ?><label><input type="radio" name="who" value="<?php echo $name; ?>"<?php if (!$i++) echo ' checked'; ?>><span><?php echo $name; ?></span></label><?php } ?></div></fieldset>
            <fieldset><legend>몇 시 예배</legend><div class="chips"><?php foreach (get_site('services') as $i => $time) { ?><label><input type="radio" name="when" value="<?php echo $time; ?>"<?php if ($i === count(get_site('services')) - 1) echo ' checked'; ?>><span><?php echo get_meet_time(strtotime(G5_TIME_YMD.' '.$time)); ?></span></label><?php } ?></div></fieldset>
        </form>
        <?php $url = get_site_url('come'); ?><a href="<?php echo $url; ?>" data-href="<?php echo $url.(strpos($url, '?') === false ? '?go=1' : ''); ?>" data-date="<?php echo date('Y-m-d', $sunday); ?>" class="b"><?php echo $home['first'][2]; ?></a>
    </div>
    <div class="plan" aria-live="polite">
        <p><?php echo date('n월 j일', $sunday); ?> 일요일</p>
        <ol><?php $time = strtotime(G5_TIME_YMD.' 11:00'); foreach (reset($first) as $row) { ?><li<?php if (!$row[0]) echo ' class="is_now"'; ?>><b><?php echo get_meet_time($time + $row[0] * 60); ?></b><strong><?php echo $row[1]; ?></strong><span><?php echo $row[2]; ?></span></li><?php } ?></ol>
    </div>
</section>

<?php if ($words = get_site_posts('word', 5, 0, 0, 130)) { ?>
<section class="t_part ch_word">
    <header><h2><?php echo $home['word'][0]; ?></h2><p><?php echo $home['word'][1]; ?></p></header>
    <ul><?php foreach ($words as $i => $post) { ?><li><a href="<?php echo $post['href']; ?>"><em><?php echo date('n.j', strtotime($post['wr_datetime'])); ?></em><span class="name"><b><?php echo $post['subject']; ?></b><small><?php echo implode(', ', array_filter(array($post['wr_1'], $post['wr_2']), 'strlen')); ?></small></span><?php if (!$i) { ?><span class="say"><?php echo $post['excerpt']; ?></span><?php } ?><?php if ($post['wr_3']) { ?><i><?php echo $post['wr_3']; ?></i><?php } ?></a></li><?php } ?></ul>
    <p class="more"><a href="<?php echo get_pretty_url('word'); ?>"><?php echo $home['word'][2]; ?><?php echo get_site_icon('arrow-right'); ?></a></p>
</section>
<?php } ?>

<!-- 창 칠하기: 고른 빛깔로 유리를 채운다. 그림은 js/glass.js, 움직임은 js/home.js -->
<section class="t_part ch_paint">
    <svg viewBox="-8 -8 456 576" role="img" aria-label="칠할 수 있는 색유리 창"></svg>
    <div class="tools say_h">
        <h2><?php echo $home['paint'][0]; ?></h2><p><?php echo $home['paint'][1]; ?></p>
        <div class="kinds"><?php foreach (get_site('windows') as $key => $name) { ?><button type="button" data-kind="<?php echo $key; ?>" aria-pressed="<?php echo $key === 'dove' ? 'true' : 'false'; ?>"><?php echo $name; ?></button><?php } ?></div>
        <div class="colors"><?php $i = 0; foreach (get_site('glass') as $name => $color) { ?><button type="button" data-color="<?php echo $color; ?>" aria-pressed="<?php echo $i++ ? 'false' : 'true'; ?>" style="--c:<?php echo $color; ?>" aria-label="<?php echo $name; ?>"></button><?php } ?></div>
        <p class="state"><span class="left" aria-live="polite"></span><button type="button" class="undo" disabled>되돌리기</button><button type="button" class="rest">나머지 채우기</button><button type="button" class="clear">모두 빼기</button></p>
        <p class="more"><button type="button" class="b hang">예배당에 달기</button><button type="button" class="save">그림으로 저장</button></p>
    </div>
</section>

<?php if ($album = get_site_posts('album', 5, 900, 675, 60)) { ?>
<section class="t_part ch_album">
    <header><h2><?php echo $home['album'][0]; ?></h2><p><a href="<?php echo get_pretty_url('album'); ?>"><?php echo $home['album'][1]; ?><?php echo get_site_icon('arrow-right'); ?></a></p></header>
    <ul><?php foreach ($album as $post) { ?><li><a href="<?php echo $post['href']; ?>"><?php if ($post['thumb']) { ?><img src="<?php echo $post['thumb']; ?>" alt="" loading="lazy"><?php } ?><b><?php echo $post['subject']; ?><?php if ($post['wr_comment']) echo ' <u>('.$post['wr_comment'].')</u>'; ?></b><small><?php echo date('n월 j일', strtotime($post['wr_datetime'])); ?></small></a></li><?php } ?></ul>
</section>
<?php } ?>

<?php print_site_section('items', array('title' => $home['shop'][0], 'lead' => $home['shop'][1], 'cate' => '40', 'count' => 4, 'cols' => 4, 'more' => '모두 보기')); ?>

<?php print_site_asks($home['ask'], '주일이 지나기 전에 답을 드리겠습니다.'); ?>

<a href="<?php echo get_site_url('come'); ?>" class="ch_last"><?php echo get_site_img('hall_day'); ?><span><b><?php echo $home['last'][0]; ?></b><?php echo $home['last'][1]; ?></span></a>

<?php
include_once(get_theme_path('tail.php'));
