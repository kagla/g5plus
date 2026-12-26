<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));

$home = get_site('home');
list($is_open, $today) = get_site_today();
?>

<section class="dt_hero s_in">
    <div class="txt">
        <?php if ($today) { ?><p class="s_now<?php if ($is_open) echo ' is_open'; ?>"><?php echo $today; ?></p><?php } ?>
        <h2><?php echo $home['title']; ?></h2>
        <p class="sub"><?php echo $home['text']; ?></p>
        <div class="btns">
            <a href="<?php echo get_site_url('reserve'); ?>" class="t_btn">진료 예약</a>
            <a href="<?php echo get_site_url('price'); ?>" class="t_btn line">비용 먼저 보기</a>
        </div>
    </div>
    <div class="arch"><?php echo get_site_img('smile', '', '', true); ?></div>
    <div class="side"><?php echo get_site_img('chair', '', '', true); ?><p><?php echo get_site('near'); ?></p></div>
</section>

<section class="dt_sign s_sec is_soft"><div class="s_in" data-tabs>
    <header class="s_h"><h2>어디가 불편하세요?</h2><p>증상을 고르면 하게 될 치료와 비용을 미리 볼 수 있습니다.</p></header>
    <div class="cols">
        <div class="list">
            <?php foreach ($home['signs'] as $i => $row) { ?>
            <button type="button" data-tab="<?php echo $i; ?>" aria-pressed="<?php echo $i ? 'false' : 'true'; ?>"><?php echo $row[0]; ?><?php echo get_site_icon('arrow-right'); ?></button>
            <?php } ?>
        </div>
        <?php foreach ($home['signs'] as $i => $row) { ?>
        <div class="card" data-panel="<?php echo $i; ?>"<?php if ($i) echo ' hidden'; ?>>
            <p><?php echo $row[1]; ?></p>
            <dl><div><dt>하는 치료</dt><dd><?php echo $row[2]; ?></dd></div><div><dt>걸리는 시간</dt><dd><?php echo $row[3]; ?></dd></div><div><dt>비용</dt><dd><?php echo $row[4]; ?></dd></div></dl>
            <a href="<?php echo get_site_url('reserve'); ?>" class="t_btn">이 증상으로 예약하기</a>
        </div>
        <?php } ?>
    </div>
</div></section>

<section class="dt_care s_sec"><div class="s_in">
    <header class="s_h"><h2>진료 과목</h2></header>
    <ul>
        <?php foreach ($home['care'] as $row) { ?>
        <li><a href="<?php echo get_site_url($row[1] === '임플란트' ? 'implant' : 'care'); ?>"><?php echo get_site_icon($row[0]); ?><h3><?php echo $row[1]; ?></h3><p><?php echo $row[2]; ?></p></a></li>
        <?php } ?>
    </ul>
</div></section>

<section class="dt_tour s_sec"><div class="s_in">
    <?php echo get_site_img('room'); ?>
    <div class="txt">
        <h2>방마다 문이 있습니다</h2>
        <p>옆자리의 기계 소리가 들리면 더 긴장됩니다. 진료실을 모두 1인실로 나누고 기구는 앞에서 뜯어 씁니다.</p>
        <p class="s_more"><a href="<?php echo get_site_url('tour'); ?>">둘러보기<?php echo get_site_icon('arrow-right'); ?></a></p>
    </div>
    <?php echo get_site_img('top'); ?>
</div></section>

<section class="dt_news s_sec"><div class="s_in">
    <div><header class="s_h"><h2>공지사항</h2></header><?php $s = array('board' => 'notice', 'count' => 5); include get_theme_path('biz/sections/posts.php'); ?></div>
    <div class="time"><header class="s_h"><h2>진료 시간</h2></header><?php print_site_hours(); ?></div>
</div></section>

<?php
print_site_section('posts', array('title' => '치아 상식', 'board' => 'story', 'count' => 4, 'photo' => 1));
print_site_section('faq', array('title' => '자주 묻는 질문', 'count' => 4));
print_site_section('map', array('title' => '오시는 길', 'class' => 'is_soft'));

include_once(get_theme_path('tail.php'));
