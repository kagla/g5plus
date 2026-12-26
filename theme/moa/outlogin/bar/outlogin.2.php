<?php
if (!defined("_GNUBOARD_")) exit; // 개별 페이지 접근 불가
?>
<div class="moa_user is_member">
    <button type="button" id="moa_me" aria-expanded="false" aria-controls="moa_my"><b><?php echo $nick ?></b><?php if ($memo_not_read) { ?> <span class="count"><span class="sound_only">안 읽은 쪽지 </span><?php echo $memo_not_read ?></span><?php } ?> <i class="fa fa-angle-down" aria-hidden="true"></i></button>
    <?php if ($is_admin == 'super' || $is_auth) { ?><a href="<?php echo correct_goto_url(G5_ADMIN_URL); ?>" class="hd_icon" title="관리자"><i class="fa fa-cog" aria-hidden="true"></i><span class="sound_only">관리자</span></a><?php } ?>
    <ul id="moa_my" hidden>
        <li><a href="<?php echo G5_BBS_URL ?>/memo.php" target="_blank" class="win_memo">쪽지 <b><?php echo $memo_not_read ?></b></a></li>
        <li><a href="<?php echo G5_BBS_URL ?>/point.php" target="_blank" class="win_point">포인트 <b><?php echo $point ?></b></a></li>
        <li><a href="<?php echo G5_BBS_URL ?>/scrap.php" target="_blank" class="win_scrap">스크랩 <b><?php echo $mb_scrap_cnt ?></b></a></li>
        <?php if (defined('G5_USE_SHOP') && G5_USE_SHOP) { ?>
        <li class="gap"><a href="<?php echo G5_SHOP_URL ?>/mypage.php">마이페이지</a></li>
        <li><a href="<?php echo G5_SHOP_URL ?>/orderinquiry.php">주문내역</a></li>
        <?php } ?>
        <?php if ($is_admin == 'super' || $is_auth) { ?><li class="adm"><a href="<?php echo correct_goto_url(G5_ADMIN_URL); ?>">관리자 <i class="fa fa-cog" aria-hidden="true"></i></a></li><?php } // 좁은 화면에서만 보인다 ?>
        <li class="gap"><a href="<?php echo G5_BBS_URL ?>/member_confirm.php?url=<?php echo G5_BBS_URL ?>/register_form.php">정보수정</a></li>
        <li><a href="<?php echo G5_BBS_URL ?>/logout.php">로그아웃</a></li>
    </ul>
</div>
