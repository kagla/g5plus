<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

$photo_posts = get_photo_posts($bo_table, $list);

// 공지는 표 위에 따로 보여 준다.
$notices = $posts = array();
foreach ($list as $i => $row) {
    if ($row['is_notice']) $notices[$i] = $row;
    else $posts[$i] = $row;
}

$colspan = 4 + ($is_checkbox ? 1 : 0) + ($is_good ? 1 : 0);
?>

<!-- 게시판 목록 시작 { -->
<div id="bo_list" style="max-width:<?php echo $width; ?>">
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
        <?php foreach ($notices as $i => $row) { ?>
        <li<?php if ($wr_id == $row['wr_id']) echo ' class="bo_now"'; ?>>
            <?php if ($is_checkbox) { ?>
            <span class="chk_box">
                <input type="checkbox" name="chk_wr_id[]" value="<?php echo $row['wr_id'] ?>" id="chk_wr_id_<?php echo $i ?>" class="selec_chk">
                <label for="chk_wr_id_<?php echo $i ?>"><span></span><b class="sound_only"><?php echo $row['subject'] ?></b></label>
            </span>
            <?php } ?>
            <strong>공지</strong>
            <a href="<?php echo $row['href'] ?>"<?php if ($wr_id == $row['wr_id']) echo ' aria-current="page"'; ?>><?php echo $row['subject'] ?></a>
            <?php if ($row['wr_comment']) { ?><a href="<?php echo $row['href'] ?>#bo_vc" class="cnt_cmt"><span class="sound_only">댓글 </span>(<?php echo number_format($row['wr_comment']) ?>)</a><?php } ?>
            <span class="date"><?php echo $row['datetime2'] ?></span>
        </li>
        <?php } ?>
    </ul>
    <?php } ?>

    <?php if ($posts || !$notices) { // 공지만 있으면 빈 표를 보이지 않는다 ?>
    <table class="bo_tbl">
    <caption class="sound_only"><?php echo $board['bo_subject'] ?> 목록</caption>
    <thead>
    <tr>
        <?php if ($is_checkbox) { ?><th scope="col" class="td_chk"><span class="sound_only">선택</span></th><?php } ?>
        <th scope="col" class="td_subject">제목</th>
        <th scope="col" class="td_name">글쓴이</th>
        <?php if ($is_good) { ?><th scope="col" class="td_good"><?php echo subject_sort_link('wr_good', $qstr2, 1) ?>추천</a></th><?php } ?>
        <th scope="col" class="td_hit"><?php echo subject_sort_link('wr_hit', $qstr2, 1) ?>조회</a></th>
        <th scope="col" class="td_date"><?php echo subject_sort_link('wr_datetime', $qstr2, 1) ?>날짜</a></th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($posts as $i => $row) {
        $is_now = ($wr_id == $row['wr_id']);
    ?>
    <tr<?php if ($is_now) echo ' class="bo_now"'; ?>>
        <?php if ($is_checkbox) { ?>
        <td class="td_chk"><span class="chk_box">
            <input type="checkbox" name="chk_wr_id[]" value="<?php echo $row['wr_id'] ?>" id="chk_wr_id_<?php echo $i ?>" class="selec_chk">
            <label for="chk_wr_id_<?php echo $i ?>"><span></span><b class="sound_only"><?php echo $row['subject'] ?></b></label>
        </span></td>
        <?php } ?>
        <td class="td_subject"><div<?php if ($row['reply']) echo ' style="padding-left:'.(strlen($row['wr_reply']) * 10).'px"'; ?>>
            <?php if ($is_category && $row['ca_name']) { ?>
            <a href="<?php echo $row['ca_name_href'] ?>" class="bo_cate_link"><?php echo $row['ca_name'] ?></a>
            <?php } ?>
            <a href="<?php echo $row['href'] ?>" class="bo_tit"<?php if ($is_now) echo ' aria-current="page"'; ?>><?php echo $row['icon_reply'].$row['icon_secret'].$row['subject'] ?></a><span class="bo_mark">
            <?php if ($row['wr_comment']) { ?><a href="<?php echo $row['href'] ?>#bo_vc" class="cnt_cmt"><span class="sound_only">댓글 </span>(<?php echo number_format($row['wr_comment']) ?>)</a><?php } ?>
            <?php if (isset($photo_posts[$row['wr_id']])) { ?>
            <i class="fa fa-picture-o" aria-hidden="true"></i><span class="sound_only">사진 있음</span>
            <?php } else if ($row['file']['count']) { ?>
            <i class="fa fa-paperclip" aria-hidden="true"></i><span class="sound_only">첨부파일 있음</span>
            <?php } ?>
            <?php if ($row['icon_link']) { ?><i class="fa fa-link" aria-hidden="true"></i><span class="sound_only">링크 있음</span><?php } ?>
            <?php if ($row['icon_hot']) { ?><i class="fa fa-heart" aria-hidden="true"></i><span class="sound_only">인기글</span><?php } ?>
            <?php if ($row['icon_new']) { ?><span class="new_icon">N<span class="sound_only">새글</span></span><?php } ?>
            </span>
        </div></td>
        <td class="td_name sv_use"><?php echo $row['name'] ?></td>
        <?php if ($is_good) { ?><td class="td_good"><?php if ($row['wr_good']) echo number_format($row['wr_good']); ?></td><?php } ?>
        <td class="td_hit"><?php echo number_format($row['wr_hit']) ?></td>
        <td class="td_date"><?php echo $row['datetime2'] ?></td>
    </tr>
    <?php } ?>
    <?php if (!$posts) { ?><tr><td colspan="<?php echo $colspan ?>" class="empty_table">게시물이 없습니다.</td></tr><?php } ?>
    </tbody>
    </table>
    <?php } ?>

    <?php include(get_theme_path('board/list_tail.php')); ?>
    </form>
</div>
<!-- } 게시판 목록 끝 -->
