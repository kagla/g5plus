<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 커뮤니티 화면의 오른쪽 칸. 베이직 테마의 parts/tail.php 가 불러온다.

$fr_boards = get_theme_boards();
$fr_members = sql_fetch(" select count(*) as cnt from {$g5['member_table']} where mb_leave_date = '' ");
?>
<aside id="side">
    <a href="<?php echo $t_write_href; ?>" class="t_btn"><i class="fa fa-pencil" aria-hidden="true"></i> 새 주제 쓰기</a>

    <?php if ($popular = get_theme_popular_posts(7)) { ?>
    <section class="fr_box">
        <h2>많이 읽은 글</h2>
        <ol>
            <?php foreach ($popular as $post) { ?>
            <li><a href="<?php echo $post['href']; ?>"><?php echo $post['subject']; ?></a> <small>조회 <?php echo number_format($post['wr_hit']); ?></small></li>
            <?php } ?>
        </ol>
    </section>
    <?php } ?>

    <section class="fr_box">
        <h2>광장 현황</h2>
        <dl>
            <div><dt>게시판</dt><dd><?php echo number_format(count($fr_boards)); ?></dd></div>
            <div><dt>주제</dt><dd><?php echo number_format(array_sum(array_column($fr_boards, 'bo_count_write'))); ?></dd></div>
            <div><dt>댓글</dt><dd><?php echo number_format(array_sum(array_column($fr_boards, 'bo_count_comment'))); ?></dd></div>
            <div><dt>회원</dt><dd><?php echo number_format($fr_members['cnt']); ?></dd></div>
        </dl>
    </section>

    <?php echo poll(); // 설문조사 ?>
</aside>
