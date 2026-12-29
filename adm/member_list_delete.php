<?php
$sub_menu = "200100";
require_once "./_common.php";

check_demo();

auth_check_menu($auth, $sub_menu, "d");

check_admin_token();

$msg = "";
$chk = isset($_POST['chk']) && is_array($_POST['chk']) ? array_values($_POST['chk']) : array();
if (!$chk || !isset($_POST['mb_id']) || !is_array($_POST['mb_id'])) {
    alert('삭제할 회원을 하나 이상 선택해 주십시오.');
}
for ($i = 0; $i < count($chk); $i++) {
    // 실제 번호를 넘김
    $k = is_scalar($chk[$i]) ? (int) $chk[$i] : -1;

    $mb = isset($_POST['mb_id'][$k]) && is_string($_POST['mb_id'][$k]) ? get_member($_POST['mb_id'][$k]) : array();
    if (!isset($mb['mb_id'])) $mb['mb_id'] = '';

    if (!$mb['mb_id']) {
        $msg .= "{$mb['mb_id']} : 회원자료가 존재하지 않습니다.\\n";
    } elseif ((string)$member['mb_id'] === (string)$mb['mb_id']) {
        $msg .= "{$mb['mb_id']} : 로그인 중인 관리자는 삭제 할 수 없습니다.\\n";
    } elseif (is_admin($mb['mb_id']) == "super") {
        $msg .= "{$mb['mb_id']} : 최고 관리자는 삭제할 수 없습니다.\\n";
    } elseif ($is_admin != "super" && $mb['mb_level'] >= $member['mb_level']) {
        $msg .= "{$mb['mb_id']} : 자신보다 권한이 높거나 같은 회원은 삭제할 수 없습니다.\\n";
    } else {
        // 회원자료 삭제
        member_delete($mb['mb_id']);
    }
}

if ($msg) {
    echo "<script type='text/javascript'> alert('$msg'); </script>";
}

goto_url("./member_list.php?$qstr");
