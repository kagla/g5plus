<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));
include_once(get_theme_path('biz/tour.php'));
include_once(get_theme_path('made.php'));

$home = get_site('home');
$calc = get_site('calc');
$made = get_site_posts('made', 7, 800, 600, 90);
$first = array_slice($made, 0, 4);

// 스크롤한 만큼 철판 한 장이 오려지고 접히고 칠해진다. 철판과 만들 것과 색은 쇼핑몰의 상품이고, 줄에 걸린 것은 만든 것 게시판의 새 글이다.
// 움직임은 js/home.js, 3D 와 전개도는 js/model.js
print_site_tour(array(
    'class' => 'fc_line', 'board' => 'draw', 'posts' => $first, 'end' => 8.25 + max(count($first), 0.4), 'pace' => 0.98, 'scene' => array('model.js'),
    'data' => function($post) { return array('kind' => get_made_kind($post['ca_name']), 'color' => get_made_color($post['wr_3'])); },
    'note' => function($post) { return implode(', ', array_filter(array($post['wr_1'], $post['wr_3']), 'strlen')); },
));
?>

<!-- 바로 셈하기: 크기를 넣으면 전개도와 무게와 어림값이 나온다. 셈은 js/home.js, 단가는 site.php 의 calc -->
<section class="t_part fc_calc" data-calc="<?php echo htmlspecialchars(json_encode($calc), ENT_QUOTES, 'UTF-8'); ?>">
    <header><h2><?php echo $home['calc'][0]; ?></h2><p><?php echo $home['calc'][1]; ?></p></header>
    <div class="desk">
        <form>
            <fieldset><legend>모양</legend><div class="chips"><?php foreach (array('box' => '상자', 'channel' => 'ㄷ자 덮개', 'angle' => 'ㄱ자 꺾쇠') as $key => $name) { ?><label><input type="radio" name="kind" value="<?php echo $key; ?>"<?php if ($key === 'box') echo ' checked'; ?>><span><?php echo $name; ?></span></label><?php } ?></div></fieldset>
            <div class="size"><?php foreach (array('w' => array('가로', 420, 40, 2400), 'd' => array('세로', 260, 30, 2400), 'h' => array('높이', 120, 15, 600)) as $key => $row) { ?><label><span><i data-name="<?php echo array_search($key, array('w', 'd', 'h')); ?>"><?php echo $row[0]; ?></i></span><input type="number" name="<?php echo $key; ?>" value="<?php echo $row[1]; ?>" min="<?php echo $row[2]; ?>" max="<?php echo $row[3]; ?>" inputmode="numeric" class="frm_input"><em>밀리</em></label><?php } ?></div>
            <fieldset><legend>쇠</legend><div class="chips"><?php foreach ($calc['stuff'] as $key => $row) { ?><label><input type="radio" name="stuff" value="<?php echo $key; ?>"<?php if (!$key) echo ' checked'; ?>><span><?php echo $row[0]; ?></span></label><?php } ?></div></fieldset>
            <fieldset><legend>두께(밀리)</legend><div class="chips"><?php foreach (array('1', '1.2', '1.5', '2', '3') as $name) { ?><label><input type="radio" name="thick" value="<?php echo $name; ?>"<?php if ($name === '1.5') echo ' checked'; ?>><span><?php echo $name; ?></span></label><?php } ?></div></fieldset>
            <label class="many"><span>몇 개</span><input type="number" name="many" value="4" min="1" max="999" inputmode="numeric" class="frm_input"></label>
        </form>
        <div class="see">
            <svg viewBox="0 0 960 470" role="img" aria-label="접기 전의 전개도"></svg>
            <p class="key"><i class="cut"></i>자르는 줄<i class="bend"></i>접는 줄<span class="fit"></span></p>
        </div>
        <div class="cost" aria-live="polite">
            <p class="told"><b></b><span></span></p>
            <ul class="bill"></ul>
            <p class="more"><a class="b send" href="<?php echo get_site_url('order'); ?>" data-href="<?php $url = get_site_url('order'); echo $url.(strpos($url, '?') === false ? '?go=1' : ''); ?>">이대로 맡기기</a><button type="button" class="save">도면 받기 (DXF)</button></p>
        </div>
    </div>
</section>

<?php $week = array('일', '월', '화', '수', '목', '금', '토'); $day = 0; ?>
<!-- 오늘 맡기면: 일하는 날만 세어서 언제 받는지 적는다. 걸리는 날은 site.php 의 steps, 쉬는 날은 holidays -->
<section class="t_part fc_when">
    <header><h2><?php $last = 0; foreach (get_site('steps') as $row) $last += $row[2]; $time = get_work_day($last); echo $home['when'][0]; ?> <mark><?php echo date('n월 j일 ', $time).$week[date('w', $time)]; ?>요일</mark><?php echo $home['when'][1]; ?></h2><p><?php echo $home['when'][2]; ?></p></header>
    <ol><?php foreach (get_site('steps') as $row) { $from = get_work_day($day); $day += $row[2]; $time = get_work_day($day); ?><li style="--n:<?php echo max(1, $row[2]); ?>"><b><?php echo date('n.j', $time); ?></b><i><?php echo $week[date('w', $time)]; ?></i><strong><?php echo $row[0]; ?></strong><span><?php echo $row[1]; ?></span></li><?php } ?></ol>
</section>

<?php if ($made) { ?>
<section class="t_part fc_made">
    <header><h2><?php echo $home['made'][0]; ?></h2><p><?php echo $home['made'][1]; ?></p></header>
    <ul><?php foreach ($made as $post) { $color = get_made_color($post['wr_3']); ?><li><a href="<?php echo $post['href']; ?>"><?php if ($post['thumb']) { ?><img src="<?php echo $post['thumb']; ?>" alt="" loading="lazy"><?php } ?><b><?php echo $post['subject']; ?><?php if ($post['wr_comment']) echo ' <u>('.$post['wr_comment'].')</u>'; ?></b><small><?php echo implode(', ', array_filter(array($post['wr_1'], $post['wr_2']), 'strlen')); ?><?php if ($post['wr_3']) { ?><span><i style="background:<?php echo $color ? $color : 'linear-gradient(120deg, #aab1b6, #e7ebee 45%, #a3abb1)'; ?>"></i><?php echo $post['wr_3']; ?></span><?php } ?></small></a></li><?php } ?>
        <li class="all"><a href="<?php echo get_pretty_url('made'); ?>"><b><?php echo $home['made'][2]; ?></b><?php echo get_site_icon('arrow-right'); ?></a></li></ul>
</section>
<?php } ?>

<?php if ($draws = get_site_posts('draw', 5, 0, 0, 90)) { ?>
<section class="t_part fc_draw">
    <header><h2><?php echo $home['draw'][0]; ?></h2><p><?php echo $home['draw'][1]; ?></p></header>
    <ul><?php foreach ($draws as $post) { $reply = get_site_reply('draw', $post['wr_id'], 90); ?><li><a href="<?php echo $post['href']; ?>"><em><?php echo $post['ca_name']; ?></em><span class="name"><b><?php echo $post['subject']; ?></b><small><?php echo implode(', ', array_filter(array($post['wr_1'], $post['wr_2'], $post['wr_3']), 'strlen')); ?></small></span><span class="say<?php if (!$reply) echo ' is_wait'; ?>"><?php echo $reply ? '<i>'.$reply['name'].'</i>'.$reply['text'] : '도면을 보고 있습니다'; ?></span></a></li><?php } ?></ul>
    <p class="more"><a href="<?php echo get_site_write_url('draw'); ?>" class="b"><?php echo $home['draw'][2]; ?></a><a href="<?php echo get_pretty_url('draw'); ?>"><?php echo $home['draw'][3]; ?><?php echo get_site_icon('arrow-right'); ?></a></p>
</section>
<?php } ?>

<?php print_site_section('items', array('title' => $home['shop'][0], 'lead' => $home['shop'][1], 'cate' => '40', 'count' => 4, 'cols' => 4, 'more' => '모두 보기')); ?>

<?php print_site_asks($home['ask'], '기계가 멈추는 시간에 답을 드리겠습니다.'); ?>

<a href="<?php echo get_site_url('order'); ?>" class="fc_last"><?php echo get_site_img('hall'); ?><span><b><?php echo $home['last'][0]; ?></b><?php echo $home['last'][1]; ?></span></a>

<?php
include_once(get_theme_path('tail.php'));
