<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

$g5['title'] = $group['gr_subject'];
include_once(get_theme_path('head.php'));
include_once(G5_LIB_PATH.'/latest.lib.php');
?>

<div class="latest_wr latest_list">

<!-- 메인화면 최신글 시작 -->
<?php
//  최신글
$sql = " select bo_table, bo_subject
            from {$g5['board_table']}
            where gr_id = '{$gr_id}'
              and bo_list_level <= '{$member['mb_level']}' ";
if(!$is_admin)
    $sql .= " and bo_use_cert = '' ";
$sql .= " order by bo_order ";
$result = sql_query($sql);
for ($i=0; $row=sql_fetch_array($result); $i++) {
?>
    <div class="lt_wr">
    <?php
    // 이 함수가 바로 최신글을 추출하는 역할을 합니다.
    // 사용방법 : latest(모양, 게시판아이디, 출력라인, 글자수);
    echo latest('basic', $row['bo_table'], 6, 25);
    ?>
    </div>
<?php
}
?>
<!-- 메인화면 최신글 끝 -->
</div>
<?php
include_once(get_theme_path('tail.php'));