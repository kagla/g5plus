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

<section class="lw_hero s_in">
    <h2><?php echo $home['title']; ?></h2>
    <?php $s = array(); include get_theme_path('biz/sections/works.php'); ?>
</section>

<section class="lw_same s_sec"><div class="s_in">
    <figure><?php echo get_site_img('talk'); ?></figure>
    <div class="txt">
        <h2>상담한 변호사가<br>법정에도 섭니다</h2>
        <p>한 변호사가 동시에 맡는 사건을 서른 건으로 정해 두었습니다. 서면은 법원에 내기 전에 먼저 보여 드립니다.</p>
        <dl><?php foreach ($home['facts'] as $row) echo '<div><dt>'.$row[0].'</dt><dd>'.$row[1].'</dd></div>'; ?></dl>
    </div>
</div></section>

<?php $cases = get_site_posts('cases', 5); if ($cases) { ?>
<section class="s_sec"><div class="s_in">
    <header class="s_h"><h2>사례</h2></header>
    <div class="s_scroll" tabindex="0"><table class="s_tbl lw_cases">
        <thead><tr><th scope="col">분야</th><th scope="col">어떤 일</th><th scope="col">결과</th><th scope="col">걸린 시간</th></tr></thead>
        <tbody><?php foreach ($cases as $row) { ?><tr><td><?php echo $row['ca_name']; ?></td><th scope="row"><a href="<?php echo $row['href']; ?>"><?php echo $row['subject']; ?></a></th><td><?php echo $row['wr_1']; ?></td><td><?php echo $row['wr_2']; ?></td></tr><?php } ?></tbody>
    </table></div>
    <p class="s_more"><a href="<?php echo get_pretty_url('cases'); ?>">사례 모두 보기<?php echo get_site_icon('arrow-right'); ?></a></p>
</div></section>
<?php } ?>

<?php $posts = get_site_posts('column', 4, 480, 360, 90); if ($posts) { ?>
<section class="lw_col s_sec is_soft"><div class="s_in">
    <header class="s_h"><h2>칼럼</h2></header>
    <ul><?php foreach ($posts as $i => $post) { ?><li><a href="<?php echo $post['href']; ?>"><?php if (!$i && $post['thumb']) echo '<img src="'.$post['thumb'].'" alt="" width="480" height="360"'.get_img_loading_attr('lazy').'>'; ?><h3><?php echo $post['subject']; ?></h3><p><?php echo isset($post['content']) ? $post['content'] : ''; ?></p><span><?php echo $post['date']; ?></span></a></li><?php } ?></ul>
</div></section>
<?php } ?>

<?php
print_site_section('map', array('title' => '오시는 길'));
print_site_section('cta', array('text' => '받은 서류가 있다면 그대로 가져오세요', 'sub' => '첫 상담은 50분, 5만 5천원입니다. 맡기시면 착수금에서 뺍니다.'));

include_once(get_theme_path('tail.php'));
