<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));

$home = get_site('home');
?>

<section class="dm_hero s_in">
    <figure class="a"><?php echo get_site_img('towel', '', '', true); ?></figure>
    <div class="txt">
        <h2><?php echo $home['title']; ?></h2>
        <p><?php echo $home['text']; ?></p>
        <a href="<?php echo get_site_url('reserve'); ?>" class="t_btn">상담 예약</a>
    </div>
    <figure class="b"><?php echo get_site_img('orchid', '', '', true); ?></figure>
</section>

<?php print_site_section('programs', array('title' => '어떤 점이 신경 쓰이세요?', 'lead' => '고르면 맞는 프로그램만 남습니다.')); ?>

<section class="dm_rule s_sec"><div class="s_in">
    <figure><?php echo get_site_img('serum'); ?></figure>
    <ol>
        <?php foreach ($home['rules'] as $row) echo '<li><h3>'.$row[0].'</h3><p>'.$row[1].'</p></li>'; ?>
        <li class="more"><a href="<?php echo get_site_url('about'); ?>">온결이 일하는 방식<?php echo get_site_icon('arrow-right'); ?></a></li>
    </ol>
</div></section>

<?php print_site_section('posts', array('title' => '피부 이야기', 'board' => 'journal', 'count' => 4, 'photo' => 1, 'class' => 'dm_story')); ?>

<section class="dm_last s_sec is_soft"><div class="s_in">
    <div>
        <h2><?php echo get_site('near'); ?></h2>
        <p><?php echo get_site('address'); ?></p>
        <p class="tel"><a href="<?php echo get_site_url('tel'); ?>"><?php echo get_site('tel'); ?></a></p>
        <p class="s_more"><a href="<?php echo get_site_url('location'); ?>">오시는 길<?php echo get_site_icon('arrow-right'); ?></a></p>
    </div>
    <div><?php list($is_open, $today) = get_site_today(); if ($today) echo '<p class="s_now'.($is_open ? ' is_open' : '').'">'.$today.'</p>'; print_site_hours(); ?></div>
</div></section>

<?php
include_once(get_theme_path('tail.php'));
