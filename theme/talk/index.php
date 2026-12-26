<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));

$posts = get_recent_post_details(array_slice(get_recent_posts(), 0, 20), 480, 300, 120);
?>

<div id="tk_title">
    <h2>모든 이야기</h2>
    <a href="<?php echo $t_write_href; ?>" class="t_btn"><i class="fa fa-pencil" aria-hidden="true"></i> 글쓰기</a>
</div>

<?php print_talk_messages($posts, 'bo_subject'); ?>
<?php if (!$posts) { ?><p class="bx_empty">게시물이 없습니다.</p><?php } ?>

<a href="<?php echo G5_BBS_URL ?>/new.php" class="tk_more">지난 이야기 더 보기</a>

<?php echo poll(); // 설문조사 ?>

<?php
include_once(get_theme_path('tail.php'));
