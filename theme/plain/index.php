<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));

$posts = array_slice(get_recent_posts(), 0, 20);
?>

<h2 class="sound_only">새 글</h2>
<?php print_plain_posts($posts, 'bo_subject'); ?>
<?php if (!$posts) { ?><p class="bx_empty">게시물이 없습니다.</p><?php } ?>
<p class="pl_more"><a href="<?php echo G5_BBS_URL ?>/new.php">지난 글 더 보기</a> <a href="<?php echo $t_write_href; ?>">글쓰기</a></p>

<?php if ($popular = get_theme_popular_posts(8)) { ?>
<section class="pl_sec">
    <h2>많이 읽은 글</h2>
    <ul class="pl_dots">
        <?php foreach ($popular as $post) { ?>
        <li><a href="<?php echo $post['href']; ?>"><span class="t"><?php echo $post['subject']; ?></span><span class="p"><?php echo number_format($post['wr_hit']); ?></span></a></li>
        <?php } ?>
    </ul>
</section>
<?php } ?>

<?php if ($html = get_theme_items(4, 6, 220, 'main.text.php')) { // 많이 팔린 상품 ?>
<section class="pl_sec">
    <h2>많이 찾는 상품</h2>
    <?php echo $html; ?>
</section>
<?php } ?>

<?php echo poll(); // 설문조사 ?>

<?php
include_once(get_theme_path('tail.php'));
