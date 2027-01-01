<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 목록 위쪽: 제목, 검색, 글쓰기, 분류. list.php 와 list.gallery.php 가 함께 쓴다.

// add_stylesheet('css 구문', 출력순서); 숫자가 작을 수록 먼저 출력됨
add_stylesheet('<link rel="stylesheet" href="'.get_theme_url('board/style.css').'">', 0);
?>

<?php if ($wr_id) { // 글 아래에 이어지는 목록 ?>
<h2 class="bo_h"><?php echo $board['bo_subject'] ?> 글 이어 보기 <a href="<?php echo get_pretty_url($bo_table, '', $qstr); ?>">목록으로</a></h2>
<?php } else { ?>
<div id="bo_top">
    <h2 id="container_title"><span><a href="<?php echo get_pretty_url($bo_table); ?>"><?php echo $board['bo_subject'] ?></a></span></h2>

    <?php if ($admin_href) { ?><a href="<?php echo $admin_href ?>" id="btn_bo_admin" class="bo_btn line" title="게시판 설정"><i class="fa fa-cog" aria-hidden="true"></i><span class="sound_only">게시판 설정</span></a><?php } ?>

    <button type="button" id="btn_bo_sch" class="bo_btn line" aria-expanded="<?php echo $stx !== '' ? 'true' : 'false'; ?>" aria-controls="bo_sch"><i class="fa fa-search" aria-hidden="true"></i><span class="sound_only">게시판 검색 열기</span></button>

    <form name="fsearch" id="bo_sch" method="get" role="search"<?php if ($stx !== '') echo ' class="is_open"'; ?>>
        <input type="hidden" name="bo_table" value="<?php echo $bo_table ?>">
        <input type="hidden" name="sca" value="<?php echo $sca ?>">
        <input type="hidden" name="sop" value="and">
        <label for="sfl" class="sound_only">검색대상</label>
        <select name="sfl" id="sfl">
            <?php echo get_board_sfl_select_options($sfl); ?>
        </select>
        <label for="stx" class="sound_only">검색어<strong class="sound_only"> 필수</strong></label>
        <input type="text" name="stx" value="<?php echo stripslashes($stx) ?>" required id="stx" maxlength="20" placeholder="이 게시판에서 찾기">
        <button type="submit"><i class="fa fa-search" aria-hidden="true"></i><span class="sound_only">검색</span></button>
    </form>

    <?php if ($write_href) { ?><a href="<?php echo $write_href ?>" class="bo_btn"><i class="fa fa-pencil" aria-hidden="true"></i> 글쓰기</a><?php } ?>
</div>

<?php if ($is_category) { ?>
<nav id="bo_cate">
    <h2 class="sound_only"><?php echo $board['bo_subject'] ?> 분류</h2>
    <ul>
        <?php echo $category_option ?>
    </ul>
</nav>
<?php } ?>

<?php if ($stx !== '') { ?>
<p id="bo_found"><b><?php echo $stx ?></b> 검색 결과 <?php echo number_format($total_count) ?>개 <a href="<?php echo get_pretty_url($bo_table); ?>">전체 글 보기</a></p>
<?php } ?>

<script>
jQuery(function($){
    // 좁은 화면에서는 돋보기를 눌러 검색칸을 연다.
    $("#btn_bo_sch").on("click", function() {
        var is_open = $("#bo_sch").toggleClass("is_open").hasClass("is_open");

        $(this).attr("aria-expanded", is_open);
        if (is_open) $("#stx").focus();
    });
});
</script>
<?php } ?>
