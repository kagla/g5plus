<?php
if (!defined("_GNUBOARD_")) exit; // 개별 페이지 접근 불가
?>
<ul class="jn_user is_member">
    <li class="me"><a href="<?php echo G5_BBS_URL ?>/member_confirm.php?url=<?php echo G5_BBS_URL ?>/register_form.php" title="정보수정"><?php echo $nick ?></a></li>
    <li><a href="<?php echo G5_BBS_URL ?>/memo.php" target="_blank" class="win_memo">쪽지<?php if ($memo_not_read) { ?> <b><?php echo $memo_not_read ?></b><?php } ?></a></li>
    <li class="more"><a href="<?php echo G5_BBS_URL ?>/point.php" target="_blank" class="win_point">포인트 <b><?php echo $point ?></b></a></li>
    <li class="more"><a href="<?php echo G5_BBS_URL ?>/scrap.php" target="_blank" class="win_scrap">스크랩 <b><?php echo $mb_scrap_cnt ?></b></a></li>
    <li><a href="<?php echo G5_BBS_URL ?>/logout.php">로그아웃</a></li>
    <?php if ($is_admin == 'super' || $is_auth) { ?><li><a href="<?php echo correct_goto_url(G5_ADMIN_URL); ?>" class="adm" title="관리자"><i class="fa fa-cog" aria-hidden="true"></i><span class="sound_only">관리자</span></a></li><?php } ?>
</ul>
