<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
$list_count = (is_array($list) && $list) ? count($list) : 0;
?>

<section class="bx">
    <h2 class="bx_tit"><?php echo $bo_subject ?> <a href="<?php echo get_pretty_url($bo_table); ?>">더보기</a></h2>
    <?php if ($list_count) { ?>
    <ul class="bx_list">
        <?php for ($i=0; $i<$list_count; $i++) { ?>
        <li><a href="<?php echo get_pretty_url($bo_table, $list[$i]['wr_id']); ?>">
            <span class="t"><?php if ($list[$i]['icon_secret']) echo '<i class="fa fa-lock" aria-hidden="true"></i><span class="sound_only">비밀글</span> '; ?><?php echo $list[$i]['subject']; ?><?php if ($list[$i]['comment_cnt']) { ?> <span class="bx_cnt"><span class="sound_only">댓글 </span><?php echo $list[$i]['wr_comment']; ?></span><?php } ?></span>
            <span class="d"><?php echo $list[$i]['datetime2']; ?></span>
        </a></li>
        <?php } ?>
    </ul>
    <?php } else { ?>
    <p class="bx_empty">게시물이 없습니다.</p>
    <?php } ?>
</section>
