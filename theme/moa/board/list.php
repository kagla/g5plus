<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

// 글 타일. 갤러리(list.gallery.php)와 글 아래에 이어지는 목록도 같은 모양을 쓴다.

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
<div id="bo_list" class="is_moa" style="max-width:<?php echo $width; ?>">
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

    <?php if (!$wr_id) { ?>
    <div class="moa_sort">
        <?php echo subject_sort_link('wr_datetime', $qstr2, 1) ?>날짜순</a>
        <?php echo subject_sort_link('wr_hit', $qstr2, 1) ?>조회순</a>
        <?php if ($is_good) { echo subject_sort_link('wr_good', $qstr2, 1) ?>추천순</a><?php } ?>
    </div>
    <?php } ?>

    <?php if ($posts) { ?>
    <ul class="moa_tiles">
    <?php foreach ($posts as $row) {
        $row['is_secret'] = strpos($row['wr_option'], 'secret') !== false;
        $row['is_new'] = $row['icon_new'] ? true : false;
        $row['is_now'] = $wr_id && $wr_id == $row['wr_id'];
        $row['bo_name'] = $is_category ? $row['ca_name'] : '';
        $row['bo_href'] = $is_category ? $row['ca_name_href'] : '';
        $row['date'] = $row['datetime2'];
        if ($row['wr_reply']) $row['subject'] = '<span class="re">답변</span> '.$row['subject'];
        if (!$is_good) unset($row['wr_good']);

        if (!$row['is_secret'] && $can_read) {
            if (isset($photo_posts[$row['wr_id']])) {
                $thumb = get_list_thumbnail($bo_table, $row['wr_id'], 400, 300, false, true);
                $row['thumb'] = $thumb['src'];
            }
            if (empty($row['thumb'])) $row['excerpt'] = get_post_excerpt($row['wr_content'], 160);
        }
        print_moa_tile($row);
    } ?>
    </ul>
    <?php } else if (!$notices) { ?><p class="bx_empty">게시물이 없습니다.</p><?php } ?>

    <?php include(get_theme_path('board/list_tail.php')); ?>
    </form>
</div>
<!-- } 게시판 목록 끝 -->
