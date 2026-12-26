<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));

// 모든 게시판의 새 글을 한 줄로 잇는다.
$posts = get_recent_post_details(array_slice(get_recent_posts(), 0, 20), 640, 320, 160);
?>

<h2 class="sound_only">최근 글</h2>

<a href="<?php echo $fd_write_href ?>" id="fd_write">
    <?php echo $is_member ? get_fd_avatar($member['mb_id'], $member['mb_nick']) : '<span class="fd_av"><i class="fa fa-user-o" aria-hidden="true"></i></span>'; ?>
    <span class="txt">어떤 이야기를 나눌까요?</span>
    <span class="fd_btn">글쓰기</span>
</a>

<?php foreach ($posts as $post) {
    $post['bo_name'] = $post['bo_subject'];
    $post['bo_href'] = get_pretty_url($post['bo_table']);
    print_fd_card($post);
} ?>
<?php if (!$posts) { ?><p class="fd_card bx_empty">게시물이 없습니다.</p><?php } ?>

<a href="<?php echo G5_BBS_URL ?>/new.php" class="idx_more">새글 모두 보기</a>

<?php
include_once(get_theme_path('tail.php'));
