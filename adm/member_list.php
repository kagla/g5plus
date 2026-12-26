<?php
$sub_menu = "200100";
require_once './_common.php';

auth_check_menu($auth, $sub_menu, 'r');

$sql_common = " from {$g5['member_table']} ";

$allowed_sfl = array('mb_id', 'mb_nick', 'mb_name', 'mb_level', 'mb_email', 'mb_tel', 'mb_hp', 'mb_point', 'mb_datetime', 'mb_ip', 'mb_recommend');
if (!in_array($sfl, $allowed_sfl)) {
    $sfl = 'mb_id';
}

$sql_search = " where (1) ";
if ($stx) {
    $sql_search .= " and ( ";
    switch ($sfl) {
        case 'mb_point':
            $sql_search .= " ({$sfl} >= '{$stx}') ";
            break;
        case 'mb_level':
            $sql_search .= " ({$sfl} = '{$stx}') ";
            break;
        case 'mb_tel':
        case 'mb_hp':
            $sql_search .= " ({$sfl} like '%{$stx}') ";
            break;
        default:
            $sql_search .= " ({$sfl} like '{$stx}%') ";
            break;
    }
    $sql_search .= " ) ";
}

if ($is_admin != 'super') {
    $sql_search .= " and mb_level <= '{$member['mb_level']}' ";
}

if (!$sst) {
    $sst = "mb_datetime";
    $sod = "desc";
}

$allowed_sst = array('mb_datetime', 'mb_id', 'mb_name', 'mb_nick', 'mb_level', 'mb_point', 'mb_today_login', 'mb_open', 'mb_mailling', 'mb_sms', 'mb_adult', 'mb_certify', 'mb_email_certify', 'mb_intercept_date', 'mb_leave_date');
if ($sst && !in_array($sst, $allowed_sst)) $sst = 'mb_datetime';
if ($sod && !in_array(strtolower($sod), array('asc', 'desc'))) $sod = '';

$sql_order = " order by {$sst} {$sod} ";

$sql = " select count(*) as cnt {$sql_common} {$sql_search} {$sql_order} ";
$row = sql_fetch($sql);
$total_count = $row['cnt'];

$rows = $config['cf_page_rows'];
$total_page  = ceil($total_count / $rows);  // 전체 페이지 계산
if ($page < 1) {
    $page = 1; // 페이지가 없으면 첫 페이지 (1 페이지)
}
$from_record = ($page - 1) * $rows; // 시작 열을 구함

// 탈퇴회원수
$sql = " select count(*) as cnt {$sql_common} {$sql_search} and mb_leave_date <> '' {$sql_order} ";
$row = sql_fetch($sql);
$leave_count = $row['cnt'];

// 차단회원수
$sql = " select count(*) as cnt {$sql_common} {$sql_search} and mb_intercept_date <> '' {$sql_order} ";
$row = sql_fetch($sql);
$intercept_count = $row['cnt'];

$listall = '<a href="' . $_SERVER['SCRIPT_NAME'] . '" class="ov_listall">전체목록</a>';

$g5['title'] = '회원관리';
require_once './admin.head.php';

$sql = " select * {$sql_common} {$sql_search} {$sql_order} limit {$from_record}, {$rows} ";
$result = sql_query($sql);

$colspan = 12;
?>

<?php if ($is_admin == 'super') { ?>
<div class="btn_fixed_top">
    <a href="./member_form.php" id="member_add" class="btn btn_01">회원추가</a>
</div>
<?php } ?>

<div class="mb_bar">
    <form id="fsearch" name="fsearch" class="local_sch01 local_sch" method="get">

        <label for="sfl" class="sound_only">검색대상</label>
        <select name="sfl" id="sfl">
            <option value="mb_id" <?php echo get_selected($sfl, "mb_id"); ?>>회원아이디</option>
            <option value="mb_nick" <?php echo get_selected($sfl, "mb_nick"); ?>>닉네임</option>
            <option value="mb_name" <?php echo get_selected($sfl, "mb_name"); ?>>이름</option>
            <option value="mb_level" <?php echo get_selected($sfl, "mb_level"); ?>>권한</option>
            <option value="mb_email" <?php echo get_selected($sfl, "mb_email"); ?>>E-MAIL</option>
            <option value="mb_tel" <?php echo get_selected($sfl, "mb_tel"); ?>>전화번호</option>
            <option value="mb_hp" <?php echo get_selected($sfl, "mb_hp"); ?>>휴대폰번호</option>
            <option value="mb_point" <?php echo get_selected($sfl, "mb_point"); ?>>포인트</option>
            <option value="mb_datetime" <?php echo get_selected($sfl, "mb_datetime"); ?>>가입일시</option>
            <option value="mb_ip" <?php echo get_selected($sfl, "mb_ip"); ?>>IP</option>
            <option value="mb_recommend" <?php echo get_selected($sfl, "mb_recommend"); ?>>추천인</option>
        </select>
        <label for="stx" class="sound_only">검색어<strong class="sound_only"> 필수</strong></label>
        <input type="text" name="stx" value="<?php echo $stx ?>" id="stx" required class="required frm_input">
        <input type="submit" class="btn_submit" value="검색">

    </form>

    <?php
    // 목록에 보이지 않는 항목으로도 정렬할 수 있다.
    $sort_list = array(
        'mb_datetime' => '최근 가입한 순',
        'mb_today_login' => '최근 접속한 순',
        'mb_point' => '포인트가 많은 순',
        'mb_level' => '권한이 높은 순',
        'mb_id' => '아이디 순',
        'mb_nick' => '닉네임 순',
        'mb_name' => '이름 순',
        'mb_certify' => '본인확인',
        'mb_email_certify' => '메일인증',
        'mb_open' => '정보공개',
        'mb_mailling' => '광고성이메일 수신',
        'mb_sms' => '광고성SMS 수신',
        'mb_adult' => '성인인증',
        'mb_intercept_date' => '차단',
        'mb_leave_date' => '탈퇴',
    );
    ?>
    <div class="mb_sort">
        <label for="mb_sort" class="sound_only">정렬</label>
        <select id="mb_sort" onchange="location.href=this.value">
            <?php foreach ($sort_list as $key => $text) {
                $sort_sod = in_array($key, array('mb_id', 'mb_nick', 'mb_name')) ? 'asc' : 'desc';
            ?>
                <option value="?sst=<?php echo $key ?>&amp;sod=<?php echo $sort_sod ?>&amp;sfl=<?php echo $sfl ?>&amp;stx=<?php echo urlencode($stx) ?>" <?php echo get_selected($sst, $key); ?>><?php echo $text ?></option>
            <?php } ?>
        </select>
    </div>
</div>

<nav class="mb_tab" aria-label="회원 구분">
    <a href="<?php echo $_SERVER['SCRIPT_NAME'] ?>"<?php echo in_array($sst, array('mb_intercept_date', 'mb_leave_date')) ? '' : ' class="on" aria-current="page"'; ?>>전체 <?php echo number_format($total_count) ?></a>
    <a href="?sst=mb_intercept_date&amp;sod=desc&amp;sfl=<?php echo $sfl ?>&amp;stx=<?php echo $stx ?>"<?php echo $sst == 'mb_intercept_date' ? ' class="on" aria-current="page"' : ''; ?> title="차단된 회원을 먼저 보입니다.">차단 <?php echo number_format($intercept_count) ?></a>
    <a href="?sst=mb_leave_date&amp;sod=desc&amp;sfl=<?php echo $sfl ?>&amp;stx=<?php echo $stx ?>"<?php echo $sst == 'mb_leave_date' ? ' class="on" aria-current="page"' : ''; ?> title="탈퇴한 회원을 먼저 보입니다.">탈퇴 <?php echo number_format($leave_count) ?></a>
</nav>

<form name="fmemberlist" id="fmemberlist" action="./member_list_update.php" onsubmit="return fmemberlist_submit(this);" method="post">
    <input type="hidden" name="sst" value="<?php echo $sst ?>">
    <input type="hidden" name="sod" value="<?php echo $sod ?>">
    <input type="hidden" name="sfl" value="<?php echo $sfl ?>">
    <input type="hidden" name="stx" value="<?php echo $stx ?>">
    <input type="hidden" name="page" value="<?php echo $page ?>">
    <input type="hidden" name="token" value="">

    <div class="btn_sel">
        <span class="btn_sel_num" aria-live="polite">0건 선택</span>
        <label for="mb_level_all">권한</label>
        <?php echo get_member_level_select('mb_level_all', 1, $member['mb_level']) ?>
        <input type="submit" name="act_button" value="선택수정" onclick="document.pressed=this.value" class="btn btn_02">
        <?php if (!auth_check_menu($auth, $sub_menu, 'd', true)) { ?>
            <input type="submit" name="act_button" value="선택삭제" onclick="document.pressed=this.value" class="btn btn_02">
        <?php } ?>
    </div>

    <div class="tbl_head01 tbl_wrap mb_table">
        <table>
            <caption><?php echo $g5['title']; ?> 목록</caption>
            <thead>
                <tr>
                    <th scope="col" class="td_chk">
                        <label for="chkall" class="sound_only">회원 전체</label>
                        <input type="checkbox" name="chkall" value="1" id="chkall" onclick="check_all(this.form)">
                    </th>
                    <th scope="col" class="td_left"><?php echo subject_sort_link('mb_nick') ?>닉네임</a></th>
                    <th scope="col" class="td_left"><?php echo subject_sort_link('mb_id') ?>아이디</a></th>
                    <th scope="col" class="td_left"><?php echo subject_sort_link('mb_name') ?>이름</a></th>
                    <th scope="col"><?php echo subject_sort_link('mb_level', '', 'desc') ?>권한</a></th>
                    <th scope="col"><?php echo subject_sort_link('mb_intercept_date', '', 'desc') ?>상태</a></th>
                    <th scope="col" class="td_left">휴대폰</th>
                    <th scope="col"><?php echo subject_sort_link('mb_email_certify', '', 'desc') ?>메일인증</a></th>
                    <th scope="col"><?php echo subject_sort_link('mb_today_login', '', 'desc') ?>최종접속</a></th>
                    <th scope="col"><?php echo subject_sort_link('mb_datetime', '', 'desc') ?>가입일</a></th>
                    <th scope="col" class="td_num_right"><?php echo subject_sort_link('mb_point', '', 'desc') ?>포인트</a></th>
                    <th scope="col">관리</th>
                </tr>
            </thead>
            <tbody>
                <?php
                for ($i = 0; $row = sql_fetch_array($result); $i++) {
                    // 접근가능한 그룹수
                    $sql2 = " select count(*) as cnt from {$g5['group_member_table']} where mb_id = '{$row['mb_id']}' ";
                    $row2 = sql_fetch($sql2);
                    $group = '';
                    if ($row2['cnt']) {
                        $group = '<a href="./boardgroupmember_form.php?mb_id=' . $row['mb_id'] . '">' . $row2['cnt'] . '</a>';
                    }

                    if ($is_admin == 'group') {
                        $s_mod = '';
                    } else {
                        $s_mod = '<a href="./member_form.php?' . $qstr . '&amp;w=u&amp;mb_id=' . $row['mb_id'] . '" class="btn btn_03 m_link">수정</a>';
                    }
                    $s_grp = '<a href="./boardgroupmember_form.php?mb_id=' . $row['mb_id'] . '" class="btn btn_02">그룹</a>';

                    $leave_date = $row['mb_leave_date'] ? $row['mb_leave_date'] : date('Ymd', G5_SERVER_TIME);
                    $intercept_date = $row['mb_intercept_date'] ? $row['mb_intercept_date'] : date('Ymd', G5_SERVER_TIME);

                    $mb_nick = get_sideview($row['mb_id'], get_text($row['mb_nick']), $row['mb_email'], $row['mb_homepage']);

                    $mb_id = $row['mb_id'];
                    $leave_msg = '';
                    $intercept_msg = '';
                    $intercept_title = '';
                    if ($row['mb_leave_date']) {
                        $mb_id = $mb_id;
                        $leave_msg = '<span class="mb_leave_msg">탈퇴함</span>';
                    } elseif ($row['mb_intercept_date']) {
                        $mb_id = $mb_id;
                        $intercept_msg = '<span class="mb_intercept_msg">차단됨</span>';
                        $intercept_title = '차단해제';
                    }
                    if ($intercept_title == '') {
                        $intercept_title = '차단하기';
                    }

                ?>

                    <tr>
                        <td class="td_chk">
                            <input type="hidden" name="mb_id[<?php echo $i ?>]" value="<?php echo $row['mb_id'] ?>" id="mb_id_<?php echo $i ?>">
                            <label for="chk_<?php echo $i; ?>" class="sound_only"><?php echo get_text($row['mb_name']); ?> <?php echo get_text($row['mb_nick']); ?>님</label>
                            <input type="checkbox" name="chk[]" value="<?php echo $i ?>" id="chk_<?php echo $i ?>">
                        </td>
                        <td class="m_nick td_left sv_use"><?php echo $mb_nick ?></td>
                        <td class="mb_id td_left">
                            <?php echo $mb_id ?>
                            <?php
                            //소셜계정이 있다면
                            if (function_exists('social_login_link_account')) {
                                if ($my_social_accounts = social_login_link_account($row['mb_id'], false, 'get_data')) {
                                    echo '<div class="member_social_provider sns-wrap-over sns-wrap-32">';
                                    foreach ((array) $my_social_accounts as $account) {     //반복문
                                        if (empty($account) || empty($account['provider'])) {
                                            continue;
                                        }

                                        $provider = strtolower($account['provider']);
                                        $provider_name = social_get_provider_service_name($provider);

                                        echo '<span class="sns-icon sns-' . $provider . '" title="' . $provider_name . '">';
                                        echo '<span class="ico"></span>';
                                        echo '<span class="txt">' . $provider_name . '</span>';
                                        echo '</span>';
                                    }
                                    echo '</div>';
                                }
                            }
                            ?>
                        </td>
                        <td class="td_left"><?php echo get_text($row['mb_name']); ?></td>
                        <td class="m_level"><?php echo $row['mb_level'] ?></td>
                        <td>
                            <?php
                            if ($leave_msg || $intercept_msg) {
                                echo $leave_msg . ' ' . $intercept_msg;
                            } else if ($config['cf_use_email_certify'] && !preg_match('/[1-9]/', $row['mb_email_certify'])) {
                                echo '<span class="txt_false">메일 미인증</span>';
                            } else {
                                echo '<span class="mb_sub">정상</span>';
                            }
                            ?>
                        </td>
                        <td class="mb_sub td_left"><?php echo get_text($row['mb_hp']); ?></td>
                        <td class="mb_sub"><?php echo preg_match('/[1-9]/', $row['mb_email_certify']) ? '완료' : '안 함'; ?></td>
                        <td class="mb_sub m_last"><?php echo substr($row['mb_today_login'], 5, 11); ?></td>
                        <td class="mb_sub"><?php echo substr($row['mb_datetime'], 2, 8); ?></td>
                        <td class="td_num_right"><a href="point_list.php?sfl=mb_id&amp;stx=<?php echo $row['mb_id'] ?>"><?php echo number_format($row['mb_point']) ?></a></td>
                        <td class="td_mng m_mng">
                            <?php echo $s_mod ?>
                            <button type="button" class="mb_btn_more" aria-expanded="false" aria-controls="mb_more_<?php echo $i ?>" title="더 보기" aria-label="<?php echo get_text($row['mb_nick']); ?>님 더 보기"><?php echo admin_icon('down', 16) ?></button>
                        </td>
                    </tr>
                    <tr class="mb_more" id="mb_more_<?php echo $i ?>" hidden>
                        <td colspan="<?php echo $colspan ?>">
                            <dl>
                                <div>
                                    <dt><label for="mb_level[<?php echo $i ?>]">권한</label></dt>
                                    <dd><?php echo get_member_level_select("mb_level[$i]", 1, $member['mb_level'], $row['mb_level']) ?></dd>
                                </div>
                                <div class="wide">
                                    <dt>본인확인</dt>
                                    <dd>
                                        <input type="radio" name="mb_certify[<?php echo $i; ?>]" value="simple" id="mb_certify_sa_<?php echo $i; ?>" <?php echo $row['mb_certify'] == 'simple' ? 'checked' : ''; ?>>
                                        <label for="mb_certify_sa_<?php echo $i; ?>">간편인증</label>
                                        <input type="radio" name="mb_certify[<?php echo $i; ?>]" value="hp" id="mb_certify_hp_<?php echo $i; ?>" <?php echo $row['mb_certify'] == 'hp' ? 'checked' : ''; ?>>
                                        <label for="mb_certify_hp_<?php echo $i; ?>">휴대폰</label>
                                        <input type="radio" name="mb_certify[<?php echo $i; ?>]" value="ipin" id="mb_certify_ipin_<?php echo $i; ?>" <?php echo $row['mb_certify'] == 'ipin' ? 'checked' : ''; ?>>
                                        <label for="mb_certify_ipin_<?php echo $i; ?>">아이핀</label>
                                    </dd>
                                </div>
                                <div>
                                    <dt><label for="mb_open_<?php echo $i; ?>">정보공개</label></dt>
                                    <dd><input type="checkbox" name="mb_open[<?php echo $i; ?>]" <?php echo $row['mb_open'] ? 'checked' : ''; ?> value="1" id="mb_open_<?php echo $i; ?>"></dd>
                                </div>
                                <div>
                                    <dt><label for="mb_mailling_<?php echo $i; ?>">광고성이메일</label></dt>
                                    <dd>
                                        <input type="checkbox" name="mb_mailling[<?php echo $i; ?>]" <?php echo $row['mb_mailling'] ? 'checked' : ''; ?> value="1" id="mb_mailling_<?php echo $i; ?>">
                                        <input type="hidden" name="mb_mailling_default[<?php echo $i; ?>]" value="<?php echo isset($row['mb_mailling']) ? $row['mb_mailling'] : '0'; ?> " id="mb_mailling_default_<?php echo $i; ?>">
                                    </dd>
                                </div>
                                <div>
                                    <dt><label for="mb_sms_<?php echo $i; ?>">광고성SMS</label></dt>
                                    <dd>
                                        <input type="checkbox" name="mb_sms[<?php echo $i; ?>]" <?php echo $row['mb_sms'] ? 'checked' : ''; ?> value="1" id="mb_sms_<?php echo $i; ?>">
                                        <input type="hidden" name="mb_sms_default[<?php echo $i; ?>]" value="<?php echo isset($row['mb_sms']) ? $row['mb_sms'] : '0'; ?> " id="mb_sms_default_<?php echo $i; ?>">
                                    </dd>
                                </div>
                                <div>
                                    <dt><label for="mb_adult_<?php echo $i; ?>">성인인증</label></dt>
                                    <dd><input type="checkbox" name="mb_adult[<?php echo $i; ?>]" <?php echo $row['mb_adult'] ? 'checked' : ''; ?> value="1" id="mb_adult_<?php echo $i; ?>"></dd>
                                </div>
                                <?php if (empty($row['mb_leave_date'])) { ?>
                                <div>
                                    <dt><label for="mb_intercept_date_<?php echo $i; ?>">접근차단</label></dt>
                                    <dd><input type="checkbox" name="mb_intercept_date[<?php echo $i; ?>]" <?php echo $row['mb_intercept_date'] ? 'checked' : ''; ?> value="<?php echo $intercept_date ?>" id="mb_intercept_date_<?php echo $i ?>" title="<?php echo $intercept_title ?>"></dd>
                                </div>
                                <?php } ?>
                                <div>
                                    <dt>전화번호</dt>
                                    <dd><?php echo get_text($row['mb_tel']); ?></dd>
                                </div>
                                <div class="m_only m_hp">
                                    <dt>휴대폰</dt>
                                    <dd><?php echo get_text($row['mb_hp']); ?></dd>
                                </div>
                                <div class="m_only">
                                    <dt>가입일</dt>
                                    <dd><?php echo substr($row['mb_datetime'], 2, 8); ?></dd>
                                </div>
                                <div class="m_only">
                                    <dt>포인트</dt>
                                    <dd><a href="point_list.php?sfl=mb_id&amp;stx=<?php echo $row['mb_id'] ?>"><?php echo number_format($row['mb_point']) ?></a></dd>
                                </div>
                                <div>
                                    <dt>접근그룹</dt>
                                    <dd class="td_mng"><?php echo $group ?> <?php echo $s_grp ?></dd>
                                </div>
                                <?php if ($s_mod) { ?>
                                <div class="m_only">
                                    <dt>회원정보</dt>
                                    <dd class="td_mng"><?php echo str_replace(' m_link', '', $s_mod) ?></dd>
                                </div>
                                <?php } ?>
                            </dl>
                        </td>
                    </tr>

                <?php
                }
                if ($i == 0) {
                    echo "<tr><td colspan=\"" . $colspan . "\" class=\"empty_table\">자료가 없습니다.</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>

</form>

<?php echo get_paging($config['cf_write_pages'], $page, $total_page, '?' . $qstr . '&amp;page='); ?>

<div class="local_desc01 local_desc">
    <p>
        회원자료 삭제 시 다른 회원이 기존 회원아이디를 사용하지 못하도록 회원아이디, 이름, 닉네임은 삭제하지 않고 영구 보관합니다.
    </p>
</div>

<script>
    $(function() {
        // 한 사람의 나머지 항목 펼치기
        $(".mb_btn_more").on("click", function() {
            var open = $(this).attr("aria-expanded") !== "true";

            $(this).attr("aria-expanded", open).closest("tr").toggleClass("is_more", open).next(".mb_more").prop("hidden", !open);
        });

        // 위의 권한을 바꾸면 고른 회원의 권한이 함께 바뀐다. 저장은 선택수정을 눌러야 한다.
        var $all = $("#mb_level_all").prepend('<option value="">그대로</option>').val("");

        function set_level(chk, level) {
            var select = document.getElementById("mb_level[" + chk.value + "]");

            $(select).val(level || $(select).children("option[selected]").val()).trigger("change");
        }

        $all.on("change", function() {
            $("input[name='chk[]']:checked").each(function() {
                set_level(this, $all.val());
            });
        });
        $("#fmemberlist").on("change", "input[type=checkbox]", function() {
            if (!$all.val() || (this.name !== "chk[]" && this.name !== "chkall")) return;
            $("input[name='chk[]']").each(function() {
                set_level(this, this.checked ? $all.val() : "");
            });
        }).on("change", ".mb_more select", function() {
            $(this).closest("tr").prev().children(".m_level").text(this.value);
        });
    });

    function fmemberlist_submit(f) {
        if (!is_checked("chk[]")) {
            alert(document.pressed + " 하실 항목을 하나 이상 선택하세요.");
            return false;
        }

        if (document.pressed == "선택삭제") {
            if (!confirm("선택한 자료를 정말 삭제하시겠습니까?")) {
                return false;
            }
        }

        return true;
    }
</script>

<?php
require_once './admin.tail.php';
