<?php
$sub_menu = '100000';
require_once './_common.php';

@require_once './safe_check.php';

if (function_exists('social_log_file_delete')) {
    //소셜로그인 디버그 파일 24시간 지난것은 삭제
    social_log_file_delete(86400);
}

$g5['title'] = '관리자메인';
require_once './admin.head.php';

$new_member_rows = 6;
$new_point_rows = 5;
$new_write_rows = 7;

$addtional_content_before = run_replace('adm_index_addtional_content_before', '', $is_admin, $auth, $member);
if ($addtional_content_before) {
    echo $addtional_content_before;
}

// 새 버전 알림. 최고관리자가 이 화면을 열 때만 12시간에 한 번 확인한다.
if ($is_admin == 'super') {
    require_once G5_LIB_PATH . '/update.lib.php';
    if (g5_update_enabled() && get_config_extra() !== false) {
        g5_update_check_if_old();
        $update_latest = g5_update_latest();
        $update_newer = $update_latest ? g5_update_newer($update_latest) : array();
        if ($update_newer) {
            $update_security = in_array(true, array_column($update_newer, 'security'), true);
            echo '<p class="upd_home' . ($update_security ? ' upd_fail' : '') . '"><a href="' . G5_ADMIN_URL . '/update.php">' . ($update_security ? '보안 문제를 고친 ' : '') . '새 버전이 나왔습니다 (' . key($update_newer) . ')</a></p>';
        }
    }
}

$can_order  = defined('G5_USE_SHOP') && G5_USE_SHOP && !auth_check_menu($auth, '400400', 'r', true);
$can_member = !auth_check_menu($auth, '200100', 'r', true);
$can_board  = !auth_check_menu($auth, '300100', 'r', true);
$can_point  = !auth_check_menu($auth, '200200', 'r', true);

/**
 * 처리할 일: 제목, 건수, 설명, 주소
 */
$todo = array();

if ($can_order) {
    foreach (array('주문' => array('입금 확인할 주문', '주문 → 입금'), '입금' => array('배송 준비할 주문', '입금 → 준비'), '준비' => array('보낼 주문', '준비 → 배송')) as $status => $text) {
        $row = sql_fetch(" select count(*) as cnt, sum(od_cart_price + od_send_cost + od_send_cost2 - od_cancel_price) as price from {$g5['g5_shop_order_table']} where od_status = '{$status}' ");
        $todo[] = array($text[0], $row['cnt'], $text[1] . ($row['cnt'] ? ', ' . number_format($row['price']) . '원' : ''), G5_ADMIN_URL . '/shop_admin/orderlist.php?od_status=' . urlencode($status));
    }
}

if (defined('G5_USE_SHOP') && G5_USE_SHOP) {
    if (!auth_check_menu($auth, '400660', 'r', true)) {
        $row = sql_fetch(" select count(*) as cnt, min(iq_time) as old from {$g5['g5_shop_item_qa_table']} where iq_answer = '' ");
        $todo[] = array('답변할 상품문의', $row['cnt'], $row['cnt'] ? '가장 오래된 문의 ' . substr($row['old'], 5, 11) : '모두 답변했습니다', G5_ADMIN_URL . '/shop_admin/itemqalist.php');
    }

    if (!auth_check_menu($auth, '400620', 'r', true)) {
        $row = sql_fetch(" select count(*) as cnt from {$g5['g5_shop_item_table']} where it_use = '1' and it_option_subject = '' and it_stock_qty <= it_noti_qty ");
        $todo[] = array('재고가 부족한 상품', $row['cnt'], '재고가 통보 수량 이하', G5_ADMIN_URL . '/shop_admin/itemstocklist.php');
    }
}

if ($is_admin == 'super') {
    $row = sql_fetch(" select count(*) as cnt, min(qa_datetime) as old from {$g5['qa_content_table']} where qa_type = '0' and qa_status = '0' ");
    $todo[] = array('답변할 1:1문의', $row['cnt'], $row['cnt'] ? '가장 오래된 문의 ' . substr($row['old'], 5, 11) : '모두 답변했습니다', G5_BBS_URL . '/qalist.php');
}
?>

<?php if ($todo) { ?>
<h2 class="sound_only">처리할 일</h2>
<ul class="hm_todo">
    <?php foreach ($todo as $row) { ?>
        <li><a href="<?php echo $row[3] ?>">
            <span class="hm_tit"><?php echo $row[0] ?></span>
            <b<?php echo $row[1] ? '' : ' class="zero"' ?>><?php echo number_format($row[1]) ?></b>
            <span class="hm_sub"><?php echo $row[2] ?></span>
        </a></li>
    <?php } ?>
</ul>
<?php } ?>

<div class="hm<?php echo ($can_board || $can_order) && ($can_member || $can_point) ? '' : ' one'; ?>">

<?php if ($can_board || $can_order) { ?>
<div>
    <?php
    if ($can_board) {
        $sql_common = " from {$g5['board_new_table']} a, {$g5['board_table']} b, {$g5['group_table']} c where a.bo_table = b.bo_table and b.gr_id = c.gr_id ";

        if ($gr_id) {
            $sql_common .= " and b.gr_id = '{$gr_id}' ";
        }
        if (isset($view) && $view) {
            if ($view == 'w') {
                $sql_common .= " and a.wr_id = a.wr_parent ";
            } elseif ($view == 'c') {
                $sql_common .= " and a.wr_id <> a.wr_parent ";
            }
        }
        ?>

    <section>
        <h2 class="hm_h">최근게시물 <a href="<?php echo G5_BBS_URL ?>/new.php">더보기</a></h2>
        <ul class="hm_list hm_post">
            <?php
            $result = sql_query(" SELECT a.*, b.bo_subject, c.gr_subject, c.gr_id {$sql_common} order by a.bn_id desc limit {$new_write_rows} ");
            for ($i = 0; $row = sql_fetch_array($result); $i++) {
                $tmp_write_table = $g5['write_prefix'] . $row['bo_table'];

                $row2 = $row3 = sql_fetch(" SELECT * from {$tmp_write_table} where wr_id = '{$row['wr_parent']}' ");
                $comment = $comment_link = '';

                // 댓글은 원글의 제목과 댓글을 쓴 사람을 보인다.
                if ($row['wr_id'] != $row['wr_parent']) {
                    $comment = '<span class="hm_sub">댓글</span> ';
                    $comment_link = '#c_' . $row['wr_id'];
                    $row3 = sql_fetch(" SELECT mb_id, wr_name, wr_email, wr_homepage, wr_datetime from {$tmp_write_table} where wr_id = '{$row['wr_id']}' ");
                }

                $name = get_sideview($row3['mb_id'], get_text(cut_str($row3['wr_name'], $config['cf_cut_name'])), $row3['wr_email'], $row3['wr_homepage']);
                // 당일인 경우 시간으로 표시함
                $datetime = substr($row3['wr_datetime'], 0, 10) == G5_TIME_YMD ? substr($row3['wr_datetime'], 11, 5) : substr($row3['wr_datetime'], 5, 5);
                ?>
                <li>
                    <a href="<?php echo get_pretty_url($row['bo_table']) ?>" class="hm_sub"><?php echo cut_str($row['bo_subject'], 20) ?></a>
                    <a href="<?php echo get_pretty_url($row['bo_table'], $row2['wr_id']); ?><?php echo $comment_link ?>" class="hm_tit"><?php echo $comment ?><?php echo conv_subject($row2['wr_subject'], 100) ?></a>
                    <span class="hm_sub"><?php echo $name ?></span>
                    <span class="hm_sub r"><?php echo $datetime ?></span>
                </li>
                <?php
            }
            if ($i == 0) {
                echo '<li class="empty_list">자료가 없습니다.</li>';
            }
            ?>
        </ul>
    </section>

        <?php
    } //endif 최근게시물

    if ($can_order) {
        $from_date = date('Y-m-d', strtotime('-6 days', G5_SERVER_TIME));
        $orders = array();
        $result = sql_query(" select SUBSTRING(od_time, 1, 10) as od_date,
                                     count(*) as cnt,
                                     sum(if(od_status = '취소', 1, 0)) as cancel,
                                     sum(od_cart_price + od_send_cost + od_send_cost2 - od_cancel_price) as price
                                from {$g5['g5_shop_order_table']}
                                where od_time >= '{$from_date} 00:00:00'
                                group by od_date ");
        while ($row = sql_fetch_array($result)) {
            $orders[$row['od_date']] = $row;
        }
        ?>

    <section>
        <h2 class="hm_h">최근 7일 주문 <a href="<?php echo G5_ADMIN_URL ?>/shop_admin/orderlist.php">주문내역</a></h2>
        <table class="hm_order">
            <caption>최근 7일 주문</caption>
            <thead>
                <tr>
                    <th scope="col">날짜</th>
                    <th scope="col">주문</th>
                    <th scope="col">취소</th>
                    <th scope="col">주문 금액</th>
                </tr>
            </thead>
            <tbody>
                <?php
                for ($i = 0; $i < 7; $i++) {
                    $date = date('Y-m-d', strtotime('-' . $i . ' days', G5_SERVER_TIME));
                    $row = isset($orders[$date]) ? $orders[$date] : array('cnt' => 0, 'cancel' => 0, 'price' => 0);
                    ?>
                    <tr>
                        <td><?php echo substr($date, 5) . ' ' . get_yoil($date); ?><?php echo $i ? '' : '<span class="today">오늘</span>'; ?></td>
                        <td><?php echo $row['cnt'] ? '<a href="' . G5_ADMIN_URL . '/shop_admin/orderlist.php?fr_date=' . $date . '&amp;to_date=' . $date . '">' . number_format($row['cnt']) . '</a>' : '<span class="hm_sub">0</span>'; ?></td>
                        <td><?php echo $row['cancel'] ? number_format($row['cancel']) : '<span class="hm_sub">0</span>'; ?></td>
                        <td><?php echo number_format($row['price']) ?>원</td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </section>

        <?php
    } //endif 최근 7일 주문
    ?>
</div>
<?php } ?>

<?php if ($can_member || $can_point) { ?>
<div>
    <?php
    if ($can_member) {
        $sql_common = " from {$g5['member_table']} where (1) ";

        if ($is_admin != 'super') {
            $sql_common .= " and mb_level <= '{$member['mb_level']}' ";
        }

        $count = sql_fetch(" SELECT count(*) as total, sum(mb_leave_date <> '') as leaved, sum(mb_intercept_date <> '') as intercept {$sql_common} ");
        $result = sql_query(" SELECT * {$sql_common} order by mb_datetime desc limit {$new_member_rows} ");
        ?>

    <section>
        <h2 class="hm_h">신규가입회원 <a href="./member_list.php">더보기</a></h2>
        <ul class="hm_list hm_mb">
            <?php for ($i = 0; $row = sql_fetch_array($result); $i++) { ?>
                <li>
                    <span><?php echo get_sideview($row['mb_id'], get_text($row['mb_nick']), $row['mb_email'], $row['mb_homepage']) ?> <span class="hm_sub"><?php echo $row['mb_id'] ?></span></span>
                    <span><?php echo $row['mb_intercept_date'] ? '<span class="mb_intercept_msg">차단</span>' : ($row['mb_leave_date'] ? '<span class="mb_leave_msg">탈퇴</span>' : ''); ?></span>
                    <span class="hm_sub r"><?php echo substr($row['mb_datetime'], 2, 8) ?></span>
                </li>
            <?php }
            if ($i == 0) {
                echo '<li class="empty_list">자료가 없습니다.</li>';
            }
            ?>
        </ul>
        <p class="hm_sub hm_foot">전체 <?php echo number_format($count['total']) ?>명, 차단 <?php echo number_format($count['intercept']) ?>명, 탈퇴 <?php echo number_format($count['leaved']) ?>명</p>
    </section>

        <?php
    } //endif 신규가입회원

    if ($can_point) {
        $result = sql_query(" SELECT * from {$g5['point_table']} order by po_id desc limit {$new_point_rows} ");
        ?>

    <section>
        <h2 class="hm_h">최근 포인트 <a href="./point_list.php">더보기</a></h2>
        <ul class="hm_list hm_po">
            <?php
            for ($i = 0; $row = sql_fetch_array($result); $i++) {
                $row2 = sql_fetch(" SELECT mb_nick, mb_email, mb_homepage from {$g5['member_table']} where mb_id = '{$row['mb_id']}' ");
                $mb_nick = get_sideview($row['mb_id'], isset($row2['mb_nick']) ? get_text($row2['mb_nick']) : $row['mb_id'], isset($row2['mb_email']) ? $row2['mb_email'] : '', isset($row2['mb_homepage']) ? $row2['mb_homepage'] : '');

                $link1 = $link2 = '';
                if (!preg_match("/^\@/", $row['po_rel_table']) && $row['po_rel_table']) {
                    $link1 = '<a href="' . get_pretty_url($row['po_rel_table'], $row['po_rel_id']) . '" target="_blank">';
                    $link2 = '</a>';
                }
                ?>
                <li>
                    <span><?php echo $mb_nick ?></span>
                    <span class="hm_sub hm_tit"><?php echo $link1 . $row['po_content'] . $link2 ?></span>
                    <a href="./point_list.php?sfl=mb_id&amp;stx=<?php echo $row['mb_id'] ?>" class="r"><?php echo ($row['po_point'] > 0 ? '+' : '') . number_format($row['po_point']) ?></a>
                </li>
                <?php
            }
            if ($i == 0) {
                echo '<li class="empty_list">자료가 없습니다.</li>';
            }
            ?>
        </ul>
    </section>

        <?php
    } //endif 최근 포인트
    ?>
</div>
<?php } ?>

</div>

<?php
$addtional_content_after = run_replace('adm_index_addtional_content_after', '', $is_admin, $auth, $member);
if ($addtional_content_after) {
    echo $addtional_content_after;
}
require_once './admin.tail.php';
