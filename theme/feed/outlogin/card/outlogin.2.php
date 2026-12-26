<?php
if (!defined("_GNUBOARD_")) exit; // 개별 페이지 접근 불가
?>
<div class="fd_user is_member">
    <div class="me">
        <?php echo get_fd_avatar($member['mb_id'], $member['mb_nick'], 48); ?>
        <a href="<?php echo G5_BBS_URL ?>/member_confirm.php?url=<?php echo G5_BBS_URL ?>/register_form.php" title="정보수정"><b><?php echo $nick ?></b><span>정보수정</span></a>
        <?php if ($is_admin == 'super' || $is_auth) { ?><a href="<?php echo correct_goto_url(G5_ADMIN_URL); ?>" class="hd_icon" title="관리자"><i class="fa fa-cog" aria-hidden="true"></i><span class="sound_only">관리자</span></a><?php } ?>
        <a href="<?php echo G5_BBS_URL ?>/logout.php" class="hd_icon" title="로그아웃"><i class="fa fa-sign-out" aria-hidden="true"></i><span class="sound_only">로그아웃</span></a>
    </div>
    <ul>
        <li><a href="<?php echo G5_BBS_URL ?>/memo.php" target="_blank" class="win_memo"><b><?php echo $memo_not_read ?></b>쪽지</a></li>
        <li><a href="<?php echo G5_BBS_URL ?>/point.php" target="_blank" class="win_point"><b><?php echo $point ?></b>포인트</a></li>
        <li><a href="<?php echo G5_BBS_URL ?>/scrap.php" target="_blank" class="win_scrap"><b><?php echo $mb_scrap_cnt ?></b>스크랩</a></li>
    </ul>
</div>
