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

<section class="pc_hero s_in">
    <div class="txt">
        <h2><?php echo $home['title']; ?></h2>
        <p><?php echo $home['text']; ?></p>
        <div class="btns"><a href="<?php echo get_site_url('reserve'); ?>" class="t_btn">진료 예약</a><a href="<?php echo get_site_url('emergency'); ?>" class="t_btn line">응급인지 확인하기</a></div>
    </div>
    <figure><?php echo get_site_img('golden', '', '', true); ?></figure>
</section>

<section class="pc_kind s_sec"><div class="s_in" data-tabs>
    <header>
        <h2>우리 아이는</h2>
        <div class="pick" role="group" aria-label="종류 고르기">
            <?php $i = 0; foreach ($home['kinds'] as $key => $kind) { ?><button type="button" data-tab="<?php echo $key; ?>" aria-pressed="<?php echo $i++ ? 'false' : 'true'; ?>"><?php echo get_site_icon($key).$kind[0]; ?></button><?php } ?>
        </div>
    </header>
    <?php $i = 0; foreach ($home['kinds'] as $key => $kind) { ?>
    <div class="body" data-panel="<?php echo $key; ?>"<?php if ($i++) echo ' hidden'; ?>>
        <?php echo get_site_img($kind[1]); ?>
        <div class="plan">
            <h3>언제 무엇을 하나요</h3>
            <ol><?php foreach ($kind[2] as $row) echo '<li><span>'.$row[0].'</span><b>'.$row[1].'</b><p>'.$row[2].'</p></li>'; ?></ol>
        </div>
        <div class="sign">
            <h3>이러면 데려오세요</h3>
            <ul><?php foreach ($kind[3] as $row) echo '<li>'.$row.'</li>'; ?></ul>
            <form data-age="<?php echo $key; ?>"><label>나이 <input type="number" min="0" max="30" value="3" inputmode="numeric"> 살</label><output></output></form>
        </div>
    </div>
    <?php } ?>
</div></section>

<section class="pc_care s_sec"><div class="s_in">
    <header class="s_h"><h2>이런 진료를 합니다</h2></header>
    <ul><?php foreach ($home['care'] as $row) { ?><li><a href="<?php echo get_site_url($row[3]); ?>"><?php echo get_site_icon($row[0]); ?><h3><?php echo $row[1]; ?></h3><p><?php echo $row[2]; ?></p></a></li><?php } ?></ul>
</div></section>

<?php $posts = get_site_posts('friends', 6, 480, 480); if ($posts) { ?>
<section class="pc_friends s_sec"><div class="s_in">
    <header class="s_h"><h2>다녀간 친구들</h2></header>
    <ul class="t_scroll"><?php foreach ($posts as $post) { ?><li><a href="<?php echo $post['href']; ?>"><?php echo $post['thumb'] ? '<img src="'.$post['thumb'].'" alt="" width="480" height="480"'.get_img_loading_attr('lazy').'>' : '<span class="no_img">'.get_site_icon('paw-print').'</span>'; ?><span><?php echo $post['subject']; ?></span></a></li><?php } ?></ul>
    <p class="s_more"><a href="<?php echo get_pretty_url('friends'); ?>">모두 보기<?php echo get_site_icon('arrow-right'); ?></a></p>
</div></section>
<?php } ?>

<section class="pc_news s_sec"><div class="s_in">
    <div><header class="s_h"><h2>돌보기 수첩</h2></header><?php $s = array('board' => 'tips', 'count' => 4); include get_theme_path('biz/sections/posts.php'); ?></div>
    <div><header class="s_h"><h2>진료 시간</h2></header><?php print_site_hours(); ?></div>
</div></section>

<?php print_site_section('map', array('title' => '오시는 길')); ?>

<script>
// 사람 나이로 바꾸기: 첫해 15살, 이듬해 24살, 그다음부터 강아지는 5살, 고양이는 4살씩 더한다.
jQuery("[data-age]").on("input submit", function(e) {
    e.preventDefault();
    var age = parseInt(this.querySelector("input").value, 10);
    this.querySelector("output").textContent = isNaN(age) || age < 0 ? "" : "사람으로 치면 " + (age < 1 ? "아기" : age === 1 ? "15살" : 24 + (age - 2) * (jQuery(this).data("age") === "dog" ? 5 : 4) + "살") + (age > 6 ? ". 해마다 검진이 필요합니다" : "");
}).trigger("input");
</script>

<?php
include_once(get_theme_path('tail.php'));
