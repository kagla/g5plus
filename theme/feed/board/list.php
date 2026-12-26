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

$notices = $posts = array();
foreach ($list as $i => $row) {
    // 관리자 선택칸
    $row['check'] = $is_checkbox ? '<span class="chk_box"><input type="checkbox" name="chk_wr_id[]" value="'.$row['wr_id'].'" id="chk_wr_id_'.$i.'" class="selec_chk"><label for="chk_wr_id_'.$i.'"><span></span><b class="sound_only">'.$row['subject'].'</b></label></span>' : '';

    if ($row['is_notice']) $notices[] = $row;
    else $posts[] = $row;
}
?>

<!-- 게시판 목록 시작 { -->
<div id="bo_list" class="is_fd" style="max-width:<?php echo $width; ?>">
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

    <?php if ($notices) { ?>
    <ul id="bo_notice">
        <?php foreach ($notices as $row) { ?>
        <li>
            <?php echo $row['check']; ?>
            <strong>공지</strong>
            <a href="<?php echo $row['href'] ?>"><?php echo $row['subject'] ?></a>
            <?php if ($row['wr_comment']) { ?><a href="<?php echo $row['href'] ?>#bo_vc" class="cnt_cmt"><span class="sound_only">댓글 </span>(<?php echo number_format($row['wr_comment']) ?>)</a><?php } ?>
        </li>
        <?php } ?>
    </ul>
    <?php } ?>

    <div class="fd_sort">
        <?php echo subject_sort_link('wr_datetime', $qstr2, 1) ?>날짜순</a>
        <?php echo subject_sort_link('wr_hit', $qstr2, 1) ?>조회순</a>
        <?php if ($is_good) { echo subject_sort_link('wr_good', $qstr2, 1) ?>추천순</a><?php } ?>
    </div>

    <?php foreach ($posts as $row) {
        $row['is_secret'] = strpos($row['wr_option'], 'secret') !== false;
        $row['is_new'] = $row['icon_new'] ? true : false;
        $row['depth'] = strlen($row['wr_reply']);
        $row['bo_name'] = $is_category ? $row['ca_name'] : '';
        $row['bo_href'] = $is_category ? $row['ca_name_href'] : '';
        if (!$is_good) unset($row['wr_good']);

        if (!$row['is_secret'] && $can_read) {
            $row['excerpt'] = get_post_excerpt($row['wr_content'], 160);
            if (isset($photo_posts[$row['wr_id']])) {
                $thumb = get_list_thumbnail($bo_table, $row['wr_id'], 640, 320, false, true);
                $row['thumb'] = $thumb['src'];
            }
        }
        print_fd_card($row);
    } ?>
    <?php if (!$posts && !$notices) { ?><p class="fd_card bx_empty">게시물이 없습니다.</p><?php } ?>

    <?php include(get_theme_path('board/list_tail.php')); ?>
    </form>
</div>
<!-- } 게시판 목록 끝 -->
