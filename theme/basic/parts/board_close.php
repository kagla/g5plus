<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 게시판 목록의 뒷부분: 글이 없을 때의 안내, 관리자 단추, 쪽 번호. parts/board_open.php 와 함께 쓴다.
?>
    <?php if (!$posts && !$notices) { ?><p class="bx_empty">게시물이 없습니다.</p><?php } ?>

    <?php include(get_theme_path('board/list_tail.php')); ?>
    </form>
</div>
<!-- } 게시판 목록 끝 -->
