<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 게시판 목록의 앞부분: 제목 줄, 폼, 공지, 정렬. 테마의 board/list.php 에서 $notices 를 만든 다음 부르고, 끝에 parts/board_close.php 를 부른다.
?>

<!-- 게시판 목록 시작 { -->
<div id="bo_list" class="is_parts" style="max-width:<?php echo $width; ?>">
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
        <li><?php echo $row['check']; ?> <strong>공지</strong> <a href="<?php echo $row['href'] ?>"><?php echo $row['subject'] ?></a><?php echo get_theme_marks($row); ?></li>
        <?php } ?>
    </ul>
    <?php } ?>

    <?php if (!$wr_id) { ?>
    <div class="t_sort">
        <?php echo subject_sort_link('wr_datetime', $qstr2, 1) ?>날짜순</a>
        <?php echo subject_sort_link('wr_hit', $qstr2, 1) ?>조회순</a>
        <?php if ($is_good) { echo subject_sort_link('wr_good', $qstr2, 1) ?>추천순</a><?php } ?>
    </div>
    <?php } ?>
