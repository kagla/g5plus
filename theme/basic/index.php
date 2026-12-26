<?php
if (!defined('_INDEX_')) define('_INDEX_', true);
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

if(G5_COMMUNITY_USE === false) {
    include_once(get_theme_path('shop/index.php'));
    return;
}

include_once(get_theme_path('head.php'));

$posts = get_recent_posts();

// 인기글: 최근 글 가운데 조회수가 많은 글. 비밀글은 뺀다.
$popular_posts = array_slice(sort_recent_posts(array_filter($posts, function($post) { return !$post['is_secret']; }), 'wr_hit'), 0, 10);

$tabs = array(
    '최신글' => $posts,
    '댓글 많은 글' => sort_recent_posts(array_filter($posts, function($post) { return $post['wr_comment'] > 0; }), 'wr_comment'),
);

// 답변 대기: 질문답변게시판(qa)에서 댓글도 답변글도 없는 질문
$qa_posts = array_filter($posts, function($post) { return $post['bo_table'] === 'qa'; });
if ($qa_posts) {
    $answers = array_count_values(array_column($qa_posts, 'wr_num'));
    $tabs['답변 대기'] = array_filter($qa_posts, function($post) use ($answers) {
        return !$post['wr_comment'] && $post['wr_reply'] === '' && $answers[$post['wr_num']] == 1;
    });
}
?>

<div class="idx_side">
    <section class="bx">
        <h2 class="bx_tit">인기글</h2>
        <?php if ($popular_posts) { ?>
        <ol class="bx_rank">
            <?php foreach ($popular_posts as $i => $post) { ?>
            <li><a href="<?php echo $post['href']; ?>"><b><?php echo $i + 1; ?></b><span class="t"><?php echo $post['subject']; ?></span><?php if ($post['wr_comment']) { ?><span class="bx_cnt"><span class="sound_only">댓글 </span><?php echo $post['wr_comment']; ?></span><?php } ?></a></li>
            <?php } ?>
        </ol>
        <?php } else { ?>
        <p class="bx_empty">게시물이 없습니다.</p>
        <?php } ?>
    </section>

    <?php echo poll(); // 설문조사 ?>
</div>

<div class="idx_main">
    <?php
    // 최신글을 추출하는 함수입니다.
    // 사용방법 : latest(모양, 게시판아이디, 출력라인, 글자수);
    echo latest('pic_block', 'gallery', 4, 23);		// 최소설치시 자동생성되는 갤러리게시판
    ?>

    <section class="bx">
        <h2 class="sound_only">글 목록</h2>
        <div class="idx_tabs" role="tablist" aria-label="글 목록">
            <?php foreach (array_keys($tabs) as $i => $name) { ?>
            <button type="button" role="tab" id="idx_tab_<?php echo $i; ?>" aria-controls="idx_posts_<?php echo $i; ?>" aria-selected="<?php echo $i ? 'false' : 'true'; ?>"><?php echo $name; ?></button>
            <?php } ?>
        </div>
        <?php foreach (array_values($tabs) as $i => $list) { ?>
        <div id="idx_posts_<?php echo $i; ?>" role="tabpanel" aria-labelledby="idx_tab_<?php echo $i; ?>"<?php if ($i) echo ' hidden'; ?>>
            <?php if ($list) { ?>
            <table class="idx_posts">
            <tbody>
            <?php foreach (array_slice($list, 0, 15) as $post) { ?>
            <tr>
                <td class="td_bo"><?php echo $post['bo_subject']; ?></td>
                <td class="td_tit"><div>
                    <?php if ($post['is_secret']) { ?><i class="fa fa-lock" aria-hidden="true"></i><span class="sound_only">비밀글</span><?php } ?>
                    <a href="<?php echo $post['href']; ?>"><?php echo $post['subject']; ?></a>
                    <?php if ($post['wr_comment']) { ?><span class="bx_cnt"><span class="sound_only">댓글 </span>(<?php echo number_format($post['wr_comment']); ?>)</span><?php } ?>
                </div></td>
                <td class="td_who"><?php echo $post['name']; ?></td>
                <td class="td_when"><?php echo $post['date']; ?></td>
            </tr>
            <?php } ?>
            </tbody>
            </table>
            <?php } else { ?>
            <p class="bx_empty"><?php echo $i === 2 ? '답변을 기다리는 질문이 없습니다.' : '게시물이 없습니다.'; ?></p>
            <?php } ?>
        </div>
        <?php } ?>
        <a href="<?php echo G5_BBS_URL ?>/new.php" class="idx_more">새글 모두 보기</a>
    </section>
</div>

<script>
jQuery(function($){
    var $tabs = $(".idx_tabs [role=tab]");

    $tabs.on("click", function() {
        $tabs.attr("aria-selected", "false").each(function() {
            $("#" + $(this).attr("aria-controls")).prop("hidden", true);
        });
        $("#" + $(this).attr("aria-selected", "true").attr("aria-controls")).prop("hidden", false);
    });
});
</script>

<?php
include_once(get_theme_path('tail.php'));
