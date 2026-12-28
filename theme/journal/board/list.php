<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

// 글 아래에 이어지는 목록은 짧게 볼 수 있는 베이직 테마의 표를 쓴다.
if ($wr_id) {
    include(G5_PATH.'/'.G5_THEME_DIR.'/'.G5_DEFAULT_THEME.'/board/list.php');
    return;
}

include_once(G5_LIB_PATH.'/thumbnail.lib.php');

$photo_posts = get_photo_posts($bo_table, $list);
$can_read = $member['mb_level'] >= $board['bo_read_level']; // 읽을 수 없는 회원에게는 본문을 보이지 않는다
?>

<!-- 게시판 목록 시작 { -->
<div id="bo_list" class="is_jn" style="max-width:<?php echo $width; ?>">
    <?php include(get_theme_path('board/list_head.php')); ?>

    <form name="fboardlist" id="fboardlist" action="<?php echo G5_BBS_URL; ?>/board_list_update.php" onsubmit="return fboardlist_submit(this);" method="post">
    <input type="hidden" name="bo_table" value="<?php echo $bo_table ?>">
    <input type="hidden" name="sfl" value="<?php echo $sfl ?>">
    <input type="hidden" name="stx" value="<?php echo $stx ?>">
    <input type="hidden" name="spt" value="<?php echo $spt ?>">
    <input type="hidden" name="sca" value="<?php echo $sca ?>">
    <input type="hidden" name="sst" value="<?php echo $sst ?>">
    <input type="hidden" name="sod" value="<?php echo $sod ?>">
    <input type="hidden" name="page" value="<?php echo $page ?>">
    <input type="hidden" name="sw" value="">

    <div class="jn_sort">
        <span>전체 <?php echo number_format($total_count) ?>개</span>
        <?php echo subject_sort_link('wr_datetime', $qstr2, 1) ?>날짜순</a>
        <?php echo subject_sort_link('wr_hit', $qstr2, 1) ?>조회순</a>
        <?php if ($is_good) { echo subject_sort_link('wr_good', $qstr2, 1) ?>추천순</a><?php } ?>
    </div>

    <ul class="jn_rows">
        <?php foreach ($list as $i => $row) {
            $is_secret = strpos($row['wr_option'], 'secret') !== false;
            $excerpt = !$row['is_notice'] && !$is_secret && $can_read ? get_post_excerpt($row['wr_content'], 150) : '';
            $thumb = !$row['is_notice'] && !$is_secret && $can_read && isset($photo_posts[$row['wr_id']]) ? get_list_thumbnail($bo_table, $row['wr_id'], 360, 240, false, true) : array('src' => '');
            $class = array();
            if ($row['is_notice']) $class[] = 'is_notice';
            if ($row['reply']) $class[] = 'is_reply';
        ?>
        <li class="<?php echo implode(' ', $class); ?>"<?php if ($row['reply']) echo ' style="--depth:'.strlen($row['wr_reply']).'"'; ?>>
            <?php if ($is_checkbox) { ?>
            <span class="chk_box">
                <input type="checkbox" name="chk_wr_id[]" value="<?php echo $row['wr_id'] ?>" id="chk_wr_id_<?php echo $i ?>" class="selec_chk">
                <label for="chk_wr_id_<?php echo $i ?>"><span></span><b class="sound_only"><?php echo $row['subject'] ?></b></label>
            </span>
            <?php } ?>
            <div class="txt">
                <?php if ($row['is_notice']) { ?>
                <span class="jn_bo">공지</span>
                <?php } else if ($is_category && $row['ca_name']) { ?>
                <a href="<?php echo $row['ca_name_href'] ?>" class="jn_bo"><?php echo $row['ca_name'] ?></a>
                <?php } ?>
                <h3><a href="<?php echo $row['href'] ?>" class="bo_tit"><?php echo $row['icon_reply'].$row['icon_secret'].$row['subject'] ?></a><?php if ($row['wr_comment']) { ?>&nbsp;<a href="<?php echo $row['href'] ?>#bo_vc" class="cnt"><span class="sound_only">댓글 </span>(<?php echo number_format($row['wr_comment']) ?>)</a><?php } ?><?php if ($row['icon_new']) { ?> <span class="new_icon">NEW<span class="sound_only">새글</span></span><?php } ?></h3>
                <?php if ($excerpt) { ?><p class="jn_ex"><?php echo $excerpt ?></p><?php } ?>
                <p class="jn_by">
                    <span class="sv_use"><?php echo $row['name'] ?></span>
                    <span><?php echo $row['datetime2'] ?></span>
                    <span>조회 <?php echo number_format($row['wr_hit']) ?></span>
                    <?php if ($is_good && $row['wr_good']) { ?><span>추천 <?php echo number_format($row['wr_good']) ?></span><?php } ?>
                    <?php if ($row['icon_link']) { ?><span>링크</span><?php } ?>
                    <?php if ($row['file']['count'] && !isset($photo_posts[$row['wr_id']])) { ?><span>첨부파일</span><?php } ?>
                </p>
            </div>
            <?php if ($thumb['src']) { ?><a href="<?php echo $row['href'] ?>" class="pic" tabindex="-1" aria-hidden="true"><img src="<?php echo $thumb['src']; ?>" alt="" width="360" height="240"<?php echo get_img_loading_attr($i < 5 ? 'eager' : 'lazy'); ?>></a><?php } ?>
        </li>
        <?php } ?>
        <?php if (!$list) { ?><li class="empty_list">게시물이 없습니다.</li><?php } ?>
    </ul>

    <?php include(get_theme_path('board/list_tail.php')); ?>
    </form>
</div>
<!-- } 게시판 목록 끝 -->
