<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));

// 사진이 있는 글은 사진과 함께 셋, 나머지는 제목만
$photos = $texts = array();
foreach (get_recent_post_details(array_slice(get_recent_posts(), 0, 24), 640, 480, 90) as $post) {
    if ($post['thumb'] && count($photos) < 3) $photos[] = $post;
    else if (count($texts) < 12) $texts[] = $post;
}
$news = get_theme_items(3, 7, 480);
$best = get_theme_items(4, 7, 480);
?>

<?php if ($news) { // 최신상품: 크게 셋, 작게 넷 ?>
<section class="lk_sec lk_big">
    <h2>새로 들어온 상품 <a href="<?php echo shop_type_url(3); ?>">모두 보기</a></h2>
    <?php echo $news; ?>
</section>
<?php } ?>

<section class="lk_sec">
    <h2>읽을거리 <a href="<?php echo G5_BBS_URL ?>/new.php">모두 보기</a></h2>
    <?php if ($photos) { ?>
    <div class="lk_posts">
        <?php foreach ($photos as $post) { ?>
        <article>
            <a href="<?php echo $post['href']; ?>" tabindex="-1" aria-hidden="true"><img src="<?php echo $post['thumb']; ?>" alt="" width="640" height="480"<?php echo get_img_loading_attr('lazy'); ?>></a>
            <p class="bo"><?php echo $post['bo_subject']; ?></p>
            <h3><a href="<?php echo $post['href']; ?>"><?php echo $post['subject']; ?></a><?php echo get_theme_marks($post); ?></h3>
            <?php if ($post['excerpt']) { ?><p class="ex"><?php echo $post['excerpt']; ?></p><?php } ?>
        </article>
        <?php } ?>
    </div>
    <?php } ?>
    <ul class="lk_titles">
        <?php foreach ($texts as $post) { ?>
        <li><span class="bo"><?php echo $post['bo_subject']; ?></span> <span class="t"><a href="<?php echo $post['href']; ?>"><?php echo $post['subject']; ?></a><?php echo get_theme_marks($post); ?></span> <span class="d"><?php echo $post['date']; ?></span></li>
        <?php } ?>
    </ul>
    <?php if (!$photos && !$texts) { ?><p class="bx_empty">게시물이 없습니다.</p><?php } ?>
</section>

<?php if ($best) { ?>
<section class="lk_sec lk_strip">
    <h2>많이 찾는 상품 <a href="<?php echo shop_type_url(4); ?>">모두 보기</a></h2>
    <?php echo $best; ?>
</section>
<?php } ?>

<?php echo poll(); // 설문조사 ?>

<?php
include_once(get_theme_path('tail.php'));
