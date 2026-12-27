<?php
$sub_menu = "100100";
require_once './_common.php';

auth_check_menu($auth, $sub_menu, 'r');

if ($is_admin != 'super') {
    alert('최고관리자만 접근 가능합니다.');
}

// https://github.com/gnuboard/gnuboard5/issues/296 이슈처리
$sql = " select * from {$g5['config_table']} limit 1";
$config = g5_remove_unsupported_cert_config(sql_fetch($sql));
// 새 설정은 g5_config_extra 에 있다. DB업그레이드 전이라 테이블이 없으면 false 이다.
$config_extra = get_config_extra();
if ($config_extra) $config += $config_extra;
$config += array('turnstile_site_key' => '', 'turnstile_secret_key' => '', 'smtp_host' => '', 'smtp_port' => '', 'smtp_secure' => 'ssl', 'smtp_user' => '', 'smtp_password' => '');
require_once G5_LIB_PATH.'/abuse_rate.lib.php';
$password_lost_policy = g5_password_lost_rate_policy();
if ($password_lost_policy === false) $password_lost_policy = g5_password_lost_rate_defaults();

if (!isset($config['cf_email_certify_minutes'])) {
    alert('DB 업그레이드가 필요합니다.', G5_ADMIN_URL . '/dbupgrade.php');
}

$g5['title'] = '환경설정';
require_once './admin.head.php';

$pg_anchor = '<ul class="anchor">
    <li><a href="#anc_cf_basic">기본환경</a></li>
    <li><a href="#anc_cf_board">게시판기본</a></li>
    <li><a href="#anc_cf_join">회원가입</a></li>
    <li><a href="#anc_cf_cert">본인확인</a></li>
    <li><a href="#anc_cf_url">짧은주소</a></li>
    <li><a href="#anc_cf_mail">기본메일환경</a></li>
    <li><a href="#anc_cf_article_mail">글작성메일</a></li>
    <li><a href="#anc_cf_join_mail">가입메일</a></li>
    <li><a href="#anc_cf_vote_mail">투표메일</a></li>
    <li><a href="#anc_cf_sns">SNS</a></li>
    <li><a href="#anc_cf_lay">레이아웃 추가설정</a></li>
    <li><a href="#anc_cf_sms">SMS</a></li>
</ul>';


if (!$config['cf_icode_server_ip']) {
    $config['cf_icode_server_ip'] = '211.172.232.124';
}
if (!$config['cf_icode_server_port']) {
    $config['cf_icode_server_port'] = '7295';
}

$userinfo = array('payment' => '');
if ($config['cf_sms_use'] && $config['cf_icode_id'] && $config['cf_icode_pw']) {
    $userinfo = get_icode_userinfo($config['cf_icode_id'], $config['cf_icode_pw']);
}
?>

<form name="fconfigform" id="fconfigform" method="post" onsubmit="return fconfigform_submit(this);">
    <input type="hidden" name="token" value="" id="token">

    <input type="search" class="cf_find" placeholder="설정 이름 찾기" aria-label="설정 이름 찾기">
    <?php echo $pg_anchor; ?>

    <section id="anc_cf_basic">
        <h2 class="h2_frm">홈페이지 기본환경 설정</h2>
        <div class="tbl_frm01 tbl_wrap">
            <table>
                <caption>홈페이지 기본환경 설정</caption>
                <colgroup>
                    <col class="grid_4">
                    <col>
                    <col class="grid_4">
                    <col>
                </colgroup>
                <tbody>
                    <tr>
                        <th scope="row"><label for="cf_title">홈페이지 제목<strong class="sound_only">필수</strong></label></th>
                        <td colspan="3"><input type="text" name="cf_title" value="<?php echo get_sanitize_input($config['cf_title']); ?>" id="cf_title" required class="required frm_input" size="40"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_admin">최고관리자<strong class="sound_only">필수</strong></label></th>
                        <td colspan="3"><?php echo get_member_id_select('cf_admin', 10, $config['cf_admin'], 'required') ?></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_admin_email">관리자 메일 주소<strong class="sound_only">필수</strong></label></th>
                        <td colspan="3">
                            <?php echo help('관리자가 보내고 받는 용도로 사용하는 메일 주소를 입력합니다. (회원가입, 인증메일, 테스트, 회원메일발송 등에서 사용)') ?>
                            <input type="text" name="cf_admin_email" value="<?php echo get_sanitize_input($config['cf_admin_email']); ?>" id="cf_admin_email" required class="required email frm_input" size="40">
                            <?php if (function_exists('domain_mail_host') && $config['cf_admin_email'] && stripos($config['cf_admin_email'], domain_mail_host()) === false) { ?>
                            <?php echo help('외부메일설정이나 기타 설정을 하지 않았다면, 도메인과 다른 헤더로 여겨 스팸이나 차단될 가능성이 있습니다.<br>name'.domain_mail_host().' 과 같은 도메인 형식으로 설정할것을 권장합니다.') ?>
                            <?php } ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_admin_email_name">관리자 메일 발송이름<strong class="sound_only">필수</strong></label></th>
                        <td colspan="3">
                            <input type="text" name="cf_admin_email_name" value="<?php echo get_sanitize_input($config['cf_admin_email_name']); ?>" id="cf_admin_email_name" required class="required frm_input" size="40">
                            <?php echo help('관리자가 보내고 받는 용도로 사용하는 메일의 발송이름을 입력합니다. (회원가입, 인증메일, 테스트, 회원메일발송 등에서 사용)') ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_use_point">포인트 사용</label></th>
                        <td colspan="3"><input type="checkbox" name="cf_use_point" value="1" id="cf_use_point" <?php echo $config['cf_use_point'] ? 'checked' : ''; ?>> 사용</td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_login_point">로그인시 포인트<strong class="sound_only">필수</strong></label></th>
                        <td>
                            <input type="text" name="cf_login_point" value="<?php echo (int) $config['cf_login_point'] ?>" id="cf_login_point" required class="required frm_input" size="5"> 점
                            <?php echo help('회원이 로그인시 하루에 한번만 적립') ?>
                        </td>
                        <th scope="row"><label for="cf_memo_send_point">쪽지보낼시 차감 포인트<strong class="sound_only">필수</strong></label></th>
                        <td>
                            <input type="text" name="cf_memo_send_point" value="<?php echo (int) $config['cf_memo_send_point']; ?>" id="cf_memo_send_point" required class="required frm_input" size="5"> 점
                            <?php echo help('양수로 입력하십시오. 0점은 쪽지 보낼시 포인트를 차감하지 않습니다.') ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_cut_name">이름(닉네임) 표시</label></th>
                        <td colspan="3">
                            <input type="text" name="cf_cut_name" value="<?php echo (int) $config['cf_cut_name'] ?>" id="cf_cut_name" class="frm_input" size="5"> 자리만 표시
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_nick_modify">닉네임 수정</label></th>
                        <td>수정하면 <input type="text" name="cf_nick_modify" value="<?php echo (int) $config['cf_nick_modify'] ?>" id="cf_nick_modify" class="frm_input" size="3"> 일 동안 바꿀 수 없음</td>
                        <th scope="row"><label for="cf_open_modify">정보공개 수정</label></th>
                        <td>수정하면 <input type="text" name="cf_open_modify" value="<?php echo (int) $config['cf_open_modify'] ?>" id="cf_open_modify" class="frm_input" size="3"> 일 동안 바꿀 수 없음</td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_new_del">최근게시물 삭제</label></th>
                        <td>
                            <input type="text" name="cf_new_del" value="<?php echo (int) $config['cf_new_del'] ?>" id="cf_new_del" class="frm_input" size="5"> 일
                            <?php echo help('설정일이 지난 최근게시물 자동 삭제') ?>
                        </td>
                        <th scope="row"><label for="cf_memo_del">쪽지 삭제</label></th>
                        <td>
                            <input type="text" name="cf_memo_del" value="<?php echo (int) $config['cf_memo_del'] ?>" id="cf_memo_del" class="frm_input" size="5"> 일
                            <?php echo help('설정일이 지난 쪽지 자동 삭제') ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_visit_del">접속자로그 삭제</label></th>
                        <td>
                            <input type="text" name="cf_visit_del" value="<?php echo (int) $config['cf_visit_del'] ?>" id="cf_visit_del" class="frm_input" size="5"> 일
                            <?php echo help('설정일이 지난 접속자 로그 자동 삭제') ?>
                        </td>
                        <th scope="row"><label for="cf_popular_del">인기검색어 삭제</label></th>
                        <td>
                            <input type="text" name="cf_popular_del" value="<?php echo (int) $config['cf_popular_del'] ?>" id="cf_popular_del" class="frm_input" size="5"> 일
                            <?php echo help('설정일이 지난 인기검색어 자동 삭제') ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_login_minutes">현재 접속자</label></th>
                        <td>
                            <input type="text" name="cf_login_minutes" value="<?php echo (int) $config['cf_login_minutes'] ?>" id="cf_login_minutes" class="frm_input" size="3"> 분
                            <?php echo help('설정값 이내의 접속자를 접속자 수에 포함') ?>
                        </td>
                        <th scope="row"><label for="cf_new_rows">최근게시물 라인수</label></th>
                        <td>
                            <input type="text" name="cf_new_rows" value="<?php echo (int) $config['cf_new_rows'] ?>" id="cf_new_rows" class="frm_input" size="3"> 라인
                            <?php echo help('목록 한페이지당 라인수') ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_page_rows">한페이지당 라인수</label></th>
                        <td>
                            <input type="text" name="cf_page_rows" value="<?php echo (int) $config['cf_page_rows'] ?>" id="cf_page_rows" class="frm_input" size="3"> 라인
                            <?php echo help('목록(리스트) 한페이지당 라인수') ?>
                        </td>
                        <th scope="row"><label for="cf_write_pages">페이지 표시 수<strong class="sound_only">필수</strong></label></th>
                        <td><input type="text" name="cf_write_pages" value="<?php echo (int) $config['cf_write_pages'] ?>" id="cf_write_pages" required class="required numeric frm_input" size="3"> 페이지씩 표시</td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_editor">에디터 선택</label></th>
                        <td colspan="3">
                            <select name="cf_editor" id="cf_editor">
                                <?php
                                $arr = get_sub_dir_names('', G5_EDITOR_PATH);
                                for ($i = 0; $i < count($arr); $i++) {
                                    if ($i == 0) {
                                        echo "<option value=\"\">사용안함</option>";
                                    }
                                    echo "<option value=\"" . $arr[$i] . "\"" . get_selected($config['cf_editor'], $arr[$i]) . ">" . $arr[$i] . "</option>\n";
                                }
                                ?>
                            </select>
                            <?php echo help(G5_EDITOR_URL . ' 밑의 DHTML 에디터 폴더를 선택합니다.') ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_captcha">캡챠 선택<strong class="sound_only">필수</strong></label></th>
                        <td colspan="3">
                            <select name="cf_captcha" id="cf_captcha" required class="required">
                                <option value="kcaptcha" data-help="그림에 보이는 숫자를 적습니다. 음성 정답이 자동으로 풀릴 수 있어 다른 캡챠를 권합니다." <?php echo get_selected($config['cf_captcha'], 'kcaptcha'); ?>>Kcaptcha</option>
                                <option value="recaptcha" data-help="구글에서 서비스합니다. 네모 칸을 한 번 누르면 확인됩니다." <?php echo get_selected($config['cf_captcha'], 'recaptcha'); ?>>reCAPTCHA V2</option>
                                <option value="recaptcha_inv" data-help="구글에서 서비스합니다. 보이지 않게 확인하고, 간혹 퀴즈가 나옵니다." <?php echo get_selected($config['cf_captcha'], 'recaptcha_inv'); ?>>Invisible reCAPTCHA</option>
                                <?php if ($config_extra !== false) { ?><option value="turnstile" data-help="Cloudflare에서 서비스합니다. 대부분 저절로 확인되고, 간혹 한 번 눌러야 합니다." <?php echo get_selected($config['cf_captcha'], 'turnstile'); ?>>Cloudflare Turnstile</option><?php } ?>
                            </select>
                            <?php if ($config['cf_captcha'] && G5_CAPTCHA_DIR !== $config['cf_captcha']) echo help('<strong>고른 캡챠의 키가 비어 있어 지금은 Kcaptcha가 나옵니다.</strong>'); ?>
                            <span class="frm_info" id="captcha_help"></span>
                        </td>
                    </tr>
                    <tr data-when="cf_captcha=kcaptcha"<?php echo $config['cf_captcha'] === 'kcaptcha' ? '' : ' hidden'; ?>>
                        <th scope="row"><label for="cf_captcha_mp3">음성캡챠 선택</label></th>
                        <td colspan="3">
                            <select name="cf_captcha_mp3" id="cf_captcha_mp3">
                                <?php
                                $arr = get_sub_dir_names('mp3', G5_PLUGIN_PATH . '/kcaptcha');
                                for ($i = 0; $i < count($arr); $i++) {
                                    echo "<option value=\"" . $arr[$i] . "\"" . get_selected($config['cf_captcha_mp3'], $arr[$i]) . ">" . $arr[$i] . "</option>\n";
                                }
                                ?>
                            </select>
                            <?php echo help('kcaptcha 사용시 ' . G5_PLUGIN_URL . '/kcaptcha/mp3 밑의 음성 폴더를 선택합니다.') ?>
                        </td>
                    </tr>
                    <tr data-when="cf_captcha=recaptcha,recaptcha_inv"<?php echo in_array($config['cf_captcha'], array('recaptcha', 'recaptcha_inv')) ? '' : ' hidden'; ?>>
                        <th scope="row"><label for="cf_recaptcha_site_key">구글 reCAPTCHA Site key</label></th>
                        <td colspan="3">
                            <input type="text" name="cf_recaptcha_site_key" value="<?php echo get_sanitize_input($config['cf_recaptcha_site_key']); ?>" id="cf_recaptcha_site_key" class="frm_input" size="52"> <a href="https://www.google.com/recaptcha/admin" target="_blank" class="btn_frmline">reCAPTCHA 등록하기</a>
                            <?php echo help('reCAPTCHA V2와 Invisible reCAPTCHA 캡챠의 sitekey 와 secret 키는 동일하지 않고, 서로 발급받는 키가 다릅니다.') ?>
                        </td>
                    </tr>
                    <tr data-when="cf_captcha=recaptcha,recaptcha_inv"<?php echo in_array($config['cf_captcha'], array('recaptcha', 'recaptcha_inv')) ? '' : ' hidden'; ?>>
                        <th scope="row"><label for="cf_recaptcha_secret_key">구글 reCAPTCHA Secret key</label></th>
                        <td colspan="3">
                            <input type="text" name="cf_recaptcha_secret_key" value="<?php echo get_sanitize_input($config['cf_recaptcha_secret_key']); ?>" id="cf_recaptcha_secret_key" class="frm_input" size="52">
                        </td>
                    </tr>
                    <?php if ($config_extra !== false) { ?>
                    <tr data-when="cf_captcha=turnstile"<?php echo $config['cf_captcha'] === 'turnstile' ? '' : ' hidden'; ?>>
                        <th scope="row"><label for="turnstile_site_key">Cloudflare Turnstile Site key</label></th>
                        <td colspan="3">
                            <input type="text" name="turnstile_site_key" value="<?php echo get_sanitize_input($config['turnstile_site_key']); ?>" id="turnstile_site_key" class="frm_input" size="52" maxlength="100"> <a href="https://dash.cloudflare.com/?to=/:account/turnstile" target="_blank" rel="noopener" class="btn_frmline">Turnstile 등록하기</a>
                            <?php if (preg_match('/^[1-3]x0/m', $config['turnstile_site_key'] . "\n" . $config['turnstile_secret_key'])) echo help('<strong>지금 키는 Cloudflare의 시험용 키라서 자동 등록을 막지 못합니다. 운영하기 전에 발급받은 키로 바꾸십시오.</strong>'); ?>
                            <?php echo help('Cloudflare의 Turnstile 화면에서 위젯을 만들 때 이 사이트의 도메인을 넣고, 발급된 키를 적습니다. 구글 reCAPTCHA 키와는 다릅니다.') ?>
                        </td>
                    </tr>
                    <tr data-when="cf_captcha=turnstile"<?php echo $config['cf_captcha'] === 'turnstile' ? '' : ' hidden'; ?>>
                        <th scope="row"><label for="turnstile_secret_key">Cloudflare Turnstile Secret key</label></th>
                        <td colspan="3">
                            <span class="pw_box">
                                <input type="password" name="turnstile_secret_key" value="<?php echo get_sanitize_input($config['turnstile_secret_key']); ?>" id="turnstile_secret_key" class="frm_input" size="48" maxlength="100" autocomplete="new-password">
                                <button type="button" class="btn_eye" aria-label="Secret key 보기" aria-pressed="false"><?php echo admin_icon('eye') . admin_icon('eye_off'); ?></button>
                            </span>
                        </td>
                    </tr>
                    <?php } ?>
                    <tr>
                        <th scope="row"><label for="cf_use_copy_log">복사, 이동시 로그</label></th>
                        <td colspan="3">
                            <input type="checkbox" name="cf_use_copy_log" value="1" id="cf_use_copy_log" <?php echo $config['cf_use_copy_log'] ? 'checked' : ''; ?>> 남김
                            <?php echo help('게시물 아래에 누구로 부터 복사, 이동됨 표시') ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_point_term">포인트 유효기간</label></th>
                        <td colspan="3">
                            <input type="text" name="cf_point_term" value="<?php echo (int) $config['cf_point_term']; ?>" id="cf_point_term" required class="required frm_input" size="5"> 일
                            <?php echo help('기간을 0으로 설정시 포인트 유효기간이 적용되지 않습니다.') ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_possible_ip">접근가능 IP</label></th>
                        <td>
                            <textarea name="cf_possible_ip" id="cf_possible_ip"><?php echo get_sanitize_input($config['cf_possible_ip']); ?></textarea>
                            <?php echo help('입력된 IP의 컴퓨터만 접근할 수 있습니다.<br>123.123.+ 도 입력 가능. (엔터로 구분)') ?>
                        </td>
                        <th scope="row"><label for="cf_intercept_ip">접근차단 IP</label></th>
                        <td>
                            <textarea name="cf_intercept_ip" id="cf_intercept_ip"><?php echo get_sanitize_input($config['cf_intercept_ip']); ?></textarea>
                            <?php echo help('입력된 IP의 컴퓨터는 접근할 수 없음.<br>123.123.+ 도 입력 가능. (엔터로 구분)') ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_analytics">방문자분석 스크립트</label></th>
                        <td colspan="3">
                            <textarea name="cf_analytics" id="cf_analytics"><?php echo get_text($config['cf_analytics']); ?></textarea>
                            <?php echo help('방문자분석 스크립트 코드를 입력합니다. 예) 구글 애널리틱스<br>관리자 페이지에서는 이 코드를 사용하지 않습니다.'); ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_add_meta">추가 메타태그</label></th>
                        <td colspan="3">
                            <textarea name="cf_add_meta" id="cf_add_meta"><?php echo get_text($config['cf_add_meta']); ?></textarea>
                            <?php echo help('추가로 사용하실 meta 태그를 입력합니다.<br>관리자 페이지에서는 이 코드를 사용하지 않습니다.'); ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <section id="anc_cf_board">
        <h2 class="h2_frm">게시판 기본 설정</h2>
        <div class="local_desc02 local_desc">
            <p>각 게시판 관리에서 개별적으로 설정 가능합니다.</p>
        </div>

        <div class="tbl_frm01 tbl_wrap">
            <table>
                <caption>게시판 기본 설정</caption>
                <colgroup>
                    <col class="grid_4">
                    <col>
                    <col class="grid_4">
                    <col>
                </colgroup>
                <tbody>
                    <tr>
                        <th scope="row"><label for="cf_delay_sec">글쓰기 간격<strong class="sound_only">필수</strong></label></th>
                        <td><input type="text" name="cf_delay_sec" value="<?php echo (int) $config['cf_delay_sec'] ?>" id="cf_delay_sec" required class="required numeric frm_input" size="3"> 초 지난후 가능</td>
                        <th scope="row"><label for="cf_link_target">새창 링크</label></th>
                        <td>
                            <select name="cf_link_target" id="cf_link_target">
                                <option value="_blank" <?php echo get_selected($config['cf_link_target'], '_blank') ?>>_blank</option>
                                <option value="_self" <?php echo get_selected($config['cf_link_target'], '_self') ?>>_self</option>
                                <option value="_top" <?php echo get_selected($config['cf_link_target'], '_top') ?>>_top</option>
                                <option value="_new" <?php echo get_selected($config['cf_link_target'], '_new') ?>>_new</option>
                            </select>
                            <?php echo help('글내용중 자동 링크되는 타켓을 지정합니다.') ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_read_point">글읽기 포인트<strong class="sound_only">필수</strong></label></th>
                        <td><input type="text" name="cf_read_point" value="<?php echo (int) $config['cf_read_point'] ?>" id="cf_read_point" required class="required frm_input" size="3"> 점</td>
                        <th scope="row"><label for="cf_write_point">글쓰기 포인트</label></th>
                        <td><input type="text" name="cf_write_point" value="<?php echo (int) $config['cf_write_point'] ?>" id="cf_write_point" required class="required frm_input" size="3"> 점</td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_comment_point">댓글쓰기 포인트</label></th>
                        <td><input type="text" name="cf_comment_point" value="<?php echo (int) $config['cf_comment_point'] ?>" id="cf_comment_point" required class="required frm_input" size="3"> 점</td>
                        <th scope="row"><label for="cf_download_point">다운로드 포인트</label></th>
                        <td><input type="text" name="cf_download_point" value="<?php echo (int) $config['cf_download_point'] ?>" id="cf_download_point" required class="required frm_input" size="3"> 점</td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_search_part">검색 단위</label></th>
                        <td colspan="3"><input type="text" name="cf_search_part" value="<?php echo (int) $config['cf_search_part'] ?>" id="cf_search_part" class="frm_input" size="4"> 건 단위로 검색</td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_image_extension">이미지 업로드 확장자</label></th>
                        <td colspan="3">
                            <input type="text" name="cf_image_extension" value="<?php echo get_sanitize_input($config['cf_image_extension']); ?>" id="cf_image_extension" class="frm_input" size="70">
                            <?php echo help('게시판 글작성시 이미지 파일 업로드 가능 확장자. | 로 구분') ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_filter">단어 필터링</label></th>
                        <td colspan="3">
                            <textarea name="cf_filter" id="cf_filter" rows="7"><?php echo get_sanitize_input($config['cf_filter']); ?></textarea>
                            <?php echo help('입력된 단어가 포함된 내용은 게시할 수 없습니다. 단어와 단어 사이는 ,로 구분합니다.') ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <section id="anc_cf_join">
        <h2 class="h2_frm">회원가입 설정</h2>
        <div class="local_desc02 local_desc">
            <p>회원가입 시 사용할 스킨과 입력 받을 정보 등을 설정할 수 있습니다.</p>
        </div>

        <div class="tbl_frm01 tbl_wrap">
            <table>
                <caption>회원가입 설정</caption>
                <colgroup>
                    <col class="grid_4">
                    <col>
                    <col class="grid_4">
                    <col>
                </colgroup>
                <tbody>
                    <tr>
                        <th scope="row">홈페이지 입력</th>
                        <td>
                            <input type="checkbox" name="cf_use_homepage" value="1" id="cf_use_homepage" <?php echo $config['cf_use_homepage'] ? 'checked' : ''; ?>> <label for="cf_use_homepage">보이기</label>
                            <input type="checkbox" name="cf_req_homepage" value="1" id="cf_req_homepage" <?php echo $config['cf_req_homepage'] ? 'checked' : ''; ?>> <label for="cf_req_homepage">필수입력</label>
                        </td>
                        <th scope="row">주소 입력</th>
                        <td>
                            <input type="checkbox" name="cf_use_addr" value="1" id="cf_use_addr" <?php echo $config['cf_use_addr'] ? 'checked' : ''; ?>> <label for="cf_use_addr">보이기</label>
                            <input type="checkbox" name="cf_req_addr" value="1" id="cf_req_addr" <?php echo $config['cf_req_addr'] ? 'checked' : ''; ?>> <label for="cf_req_addr">필수입력</label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">전화번호 입력</th>
                        <td>
                            <input type="checkbox" name="cf_use_tel" value="1" id="cf_use_tel" <?php echo $config['cf_use_tel'] ? 'checked' : ''; ?>> <label for="cf_use_tel">보이기</label>
                            <input type="checkbox" name="cf_req_tel" value="1" id="cf_req_tel" <?php echo $config['cf_req_tel'] ? 'checked' : ''; ?>> <label for="cf_req_tel">필수입력</label>
                        </td>
                        <th scope="row">휴대폰번호 입력</th>
                        <td>
                            <input type="checkbox" name="cf_use_hp" value="1" id="cf_use_hp" <?php echo $config['cf_use_hp'] ? 'checked' : ''; ?>> <label for="cf_use_hp">보이기</label>
                            <input type="checkbox" name="cf_req_hp" value="1" id="cf_req_hp" <?php echo $config['cf_req_hp'] ? 'checked' : ''; ?>> <label for="cf_req_hp">필수입력</label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">서명 입력</th>
                        <td>
                            <input type="checkbox" name="cf_use_signature" value="1" id="cf_use_signature" <?php echo $config['cf_use_signature'] ? 'checked' : ''; ?>> <label for="cf_use_signature">보이기</label>
                            <input type="checkbox" name="cf_req_signature" value="1" id="cf_req_signature" <?php echo $config['cf_req_signature'] ? 'checked' : ''; ?>> <label for="cf_req_signature">필수입력</label>
                        </td>
                        <th scope="row">자기소개 입력</th>
                        <td>
                            <input type="checkbox" name="cf_use_profile" value="1" id="cf_use_profile" <?php echo $config['cf_use_profile'] ? 'checked' : ''; ?>> <label for="cf_use_profile">보이기</label>
                            <input type="checkbox" name="cf_req_profile" value="1" id="cf_req_profile" <?php echo $config['cf_req_profile'] ? 'checked' : ''; ?>> <label for="cf_req_profile">필수입력</label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_register_level">회원가입시 권한</label></th>
                        <td><?php echo get_member_level_select('cf_register_level', 1, 9, $config['cf_register_level']) ?></td>
                        <th scope="row"><label for="cf_register_point">회원가입시 포인트</label></th>
                        <td><input type="text" name="cf_register_point" value="<?php echo (int) $config['cf_register_point'] ?>" id="cf_register_point" class="frm_input" size="5"> 점</td>
                    </tr>
                    <tr>
                        <th scope="row" id="th310"><label for="cf_leave_day">회원탈퇴후 삭제일</label></th>
                        <td colspan="3"><input type="text" name="cf_leave_day" value="<?php echo (int) $config['cf_leave_day'] ?>" id="cf_leave_day" class="frm_input" size="2"> 일 후 자동 삭제</td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_use_member_icon">회원아이콘 사용</label></th>
                        <td>
                            <select name="cf_use_member_icon" id="cf_use_member_icon">
                                <option value="0" <?php echo get_selected($config['cf_use_member_icon'], '0') ?>>미사용
                                <option value="1" <?php echo get_selected($config['cf_use_member_icon'], '1') ?>>아이콘만 표시
                                <option value="2" <?php echo get_selected($config['cf_use_member_icon'], '2') ?>>아이콘+이름 표시
                            </select>
                            <?php echo help('게시물에 게시자 닉네임 대신 아이콘 사용') ?>
                        </td>
                        <th scope="row"><label for="cf_icon_level">회원 아이콘, 이미지 업로드 권한</label></th>
                        <td><?php echo get_member_level_select('cf_icon_level', 1, 9, $config['cf_icon_level']) ?> 이상</td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_member_icon_size">회원아이콘 용량</label></th>
                        <td><input type="text" name="cf_member_icon_size" value="<?php echo (int) $config['cf_member_icon_size'] ?>" id="cf_member_icon_size" class="frm_input" size="10"> 바이트 이하</td>
                        <th scope="row">회원아이콘 사이즈</th>
                        <td>
                            <label for="cf_member_icon_width">가로</label>
                            <input type="text" name="cf_member_icon_width" value="<?php echo (int) $config['cf_member_icon_width'] ?>" id="cf_member_icon_width" class="frm_input" size="2">
                            <label for="cf_member_icon_height">세로</label>
                            <input type="text" name="cf_member_icon_height" value="<?php echo (int) $config['cf_member_icon_height'] ?>" id="cf_member_icon_height" class="frm_input" size="2">
                            픽셀 이하
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_member_img_size">회원이미지 용량</label></th>
                        <td><input type="text" name="cf_member_img_size" value="<?php echo (int) $config['cf_member_img_size'] ?>" id="cf_member_img_size" class="frm_input" size="10"> 바이트 이하</td>
                        <th scope="row">회원이미지 사이즈</th>
                        <td>
                            <label for="cf_member_img_width">가로</label>
                            <input type="text" name="cf_member_img_width" value="<?php echo (int) $config['cf_member_img_width'] ?>" id="cf_member_img_width" class="frm_input" size="2">
                            <label for="cf_member_img_height">세로</label>
                            <input type="text" name="cf_member_img_height" value="<?php echo (int) $config['cf_member_img_height'] ?>" id="cf_member_img_height" class="frm_input" size="2">
                            픽셀 이하
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_use_recommend">추천인제도 사용</label></th>
                        <td><input type="checkbox" name="cf_use_recommend" value="1" id="cf_use_recommend" <?php echo $config['cf_use_recommend'] ? 'checked' : ''; ?>> 사용</td>
                        <th scope="row"><label for="cf_recommend_point">추천인 포인트</label></th>
                        <td><input type="text" name="cf_recommend_point" value="<?php echo (int) $config['cf_recommend_point'] ?>" id="cf_recommend_point" class="frm_input"> 점</td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_prohibit_id">아이디,닉네임 금지단어</label></th>
                        <td>
                            <textarea name="cf_prohibit_id" id="cf_prohibit_id" rows="5"><?php echo get_sanitize_input($config['cf_prohibit_id']); ?></textarea>
                            <?php echo help('회원아이디, 닉네임으로 사용할 수 없는 단어를 정합니다. 쉼표 (,) 로 구분') ?>
                        </td>
                        <th scope="row"><label for="cf_prohibit_email">입력 금지 메일</label></th>
                        <td>
                            <textarea name="cf_prohibit_email" id="cf_prohibit_email" rows="5"><?php echo get_sanitize_input($config['cf_prohibit_email']); ?></textarea>
                            <?php echo help('입력 받지 않을 도메인을 지정합니다. 엔터로 구분 ex) hotmail.com') ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_stipulation">회원가입약관</label></th>
                        <td colspan="3"><textarea name="cf_stipulation" id="cf_stipulation" rows="10"><?php echo html_purifier($config['cf_stipulation']); ?></textarea></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_privacy">개인정보처리방침</label></th>
                        <td colspan="3"><textarea id="cf_privacy" name="cf_privacy" rows="10"><?php echo html_purifier($config['cf_privacy']); ?></textarea></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_use_promotion">회원가입 약관 동의에<br>광고성 정보 수신 동의 표시 여부</label></th>
                        <td colspan="3">
                            <?php echo help('<b>광고성 정보 수신 · 마케팅 목적의 개인정보 수집 및 이용 · 개인정보 제 3자 제공</b> 여부를 설정합니다. <b>SMS 또는 카카오톡</b> 사용 시 <b>개인정보 제3자 제공</b>이 활성화됩니다.'); ?>
                            <?php echo help('동의한 회원에게 <b>카카오톡(친구톡)·문자</b>로 광고성 메시지를 발송할 수 있습니다.'); ?>
                            <?php echo help('<b>휴대전화번호</b> 사용을 위해서는 <b>기본환경설정 > 회원가입 > 휴대전화번호 입력</b>을 <b>[보이기]</b> 또는 <b>[필수입력]</b>으로 설정해야 하며, 미설정 시 수집이 불가합니다.'); ?>
                            <?php echo help('* 「정보통신망이용촉진및정보보호등에관한법률」에 따라 <b>광고성 정보 수신 동의</b>를 매 2년마다 반드시 확인해야 합니다.'); ?>
                            <input type="checkbox" name="cf_use_promotion" value="1" id="cf_use_promotion" <?php echo $config['cf_use_promotion'] ? 'checked' : ''; ?>> 
                            <label for="cf_use_promotion">사용</label>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>


    <section id="anc_cf_cert">
        <h2 class="h2_frm">본인확인 설정</h2>
        <div class="local_desc02 local_desc">
            <p>
                회원가입 시 본인확인 수단을 설정합니다.<br>
                실명과 휴대폰 번호 그리고 본인확인 당시에 성인인지의 여부를 저장합니다.<br>
                게시판의 경우 본인확인 또는 성인여부를 따져 게시물 조회 및 쓰기 권한을 줄 수 있습니다.
            </p>
        </div>

        <div class="tbl_frm01 tbl_wrap">
            <table>
                <caption>본인확인 설정</caption>
                <colgroup>
                    <col class="grid_4">
                    <col>
                </colgroup>
                <tbody>
                    <tr>
                        <th scope="row"><label for="cf_cert_use">본인확인</label></th>
                        <td>
                            <select name="cf_cert_use" id="cf_cert_use">
                                <?php echo option_selected("0", $config['cf_cert_use'], "사용안함"); ?>
                                <?php echo option_selected("1", $config['cf_cert_use'], "테스트"); ?>
                                <?php echo option_selected("2", $config['cf_cert_use'], "실서비스"); ?>
                            </select>
                            <?php if ($config['cf_cert_use'] && !$config['cf_cert_hp'] && !$config['cf_cert_simple']) { ?>
                            <div style="margin-top:8px; padding:10px 12px; background:var(--danger-soft); border:1px solid var(--danger);">
                                <strong>사용할 수 있는 본인확인 서비스가 없습니다.</strong> 코리아크레딧뷰로(KCB) 휴대폰·아이핀 본인확인은 지원을 종료하여 제거되었습니다.<br>
                                KG이니시스 통합인증(간편인증) 또는 NHN KCP 휴대폰 본인확인(api_v2)을 설정하거나 본인확인을 사용안함으로 바꿔 주십시오. 본인확인 필수를 켠 상태에서는 회원가입과 본인확인이 필요한 화면을 이용할 수 없습니다.
                            </div>
                            <?php } ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row" class="cf_cert_service"><label for="cf_cert_find">회원정보찾기</label></th>
                        <td class="cf_cert_service">
                            <input type="checkbox" name="cf_cert_find" id="cf_cert_find" value="1" <?php if (isset($config['cf_cert_find']) && $config['cf_cert_find'] == 1) { echo "checked"; } ?>><label for="cf_cert_find"> 아이디/비밀번호 찾기에 사용하기</label>
                            <?php echo help('휴대폰 본인확인을 이용하시다가 간편인증을 이용하시는 경우, 기존 회원은 아이디/비밀번호 찾기에 사용할 수 없을 수 있습니다.') ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row" class="cf_cert_service"><label for="cf_cert_simple">통합인증(간편인증)</label></th>
                        <td class="cf_cert_service">
                            <select name="cf_cert_simple" id="cf_cert_simple">
                                <?php echo option_selected("", $config['cf_cert_simple'], "사용안함"); ?>
                                <?php echo option_selected("inicis", $config['cf_cert_simple'], "KG이니시스 통합인증(간편인증)"); ?>
                            </select>
                            <?php echo help('KG이니시스의 통합인증(간편인증+전자서명) 서비스에서 전자서명을 제외한 간편인증 서비스 입니다. <a href="https://www.inicis.com/all-auth-service" target="_blank"><u>KG이니시스 통합인증 안내</u></a>') ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row" class="cf_cert_service"><label for="cf_cert_use_seed">통합인증 암호화 적용</label></th>
                        <td class="cf_cert_service">
                            <select name="cf_cert_use_seed" id="cf_cert_use_seed">
                                <?php echo option_selected("0", $config['cf_cert_use_seed'], "사용안함"); ?>
                                <?php echo option_selected("1", $config['cf_cert_use_seed'], "사용함"); ?>
                            </select>
                            <?php echo help('KG이니시스 통합인증서비스에 암호화를 적용합니다. 만일 글자가 깨지는 문제가 발생하면 사용안함으로 적용해 주세요.') ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row" class="cf_cert_service"><label for="cf_cert_hp">휴대폰 본인확인</label></th>
                        <td class="cf_cert_service">
                            <select name="cf_cert_hp" id="cf_cert_hp">
                                <?php echo option_selected("", $config['cf_cert_hp'], "사용안함"); ?>
                                <?php echo option_selected("kcp", $config['cf_cert_hp'], "NHN KCP 휴대폰 본인확인"); ?>
                                <?php echo option_selected("kcp_v2", $config['cf_cert_hp'], "NHN KCP 휴대폰 본인확인(api_v2)"); ?>
                            </select>
                            <div id="cf_cert_hp_kcp_v2_notice" style="display:<?php echo ($config['cf_cert_hp'] == 'kcp_v2') ? 'block' : 'none'; ?>; margin-top:8px; padding:10px 12px; background:var(--warn-soft); border:1px solid var(--warn); border-radius:4px; line-height:1.5;">
                                <strong>NHN KCP 휴대폰 본인확인(api_v2)</strong> 사용 시,<br>
                                NHN KCP 상점관리자 &gt; 부가서비스 &gt; 휴대폰본인확인 &gt; 연동방식 설정 에서 <strong>신규 연동방식(V2) 사용여부를 &lsquo;사용&rsquo;</strong> 으로 변경해야 정상 동작합니다.<br>
                                PHP 7.0 이상 환경에서만 동작하며, PHP 7.0 미만에서는 사용할 수 없습니다.
                            </div>
                            <div id="cf_cert_hp_kcp_v1_notice" style="display:<?php echo ($config['cf_cert_hp'] == 'kcp') ? 'block' : 'none'; ?>; margin-top:8px; padding:10px 12px; background:var(--danger-soft); border:1px solid var(--danger); border-radius:4px; line-height:1.5;">
                                <strong>기존 NHN KCP 휴대폰 본인확인</strong>은 결과를 브라우저가 전달한 값으로만 확인하는 구형 방식입니다. 서버 간 결과 조회를 하는 <strong>NHN KCP 휴대폰 본인확인(api_v2)</strong>으로 전환할 것을 권장합니다.
                                <span id="cf_cert_hp_kcp_test_notice" style="display:<?php echo ((int)$config['cf_cert_use'] === 1) ? 'inline' : 'none'; ?>;"><br><strong>테스트 모드</strong>는 모든 설치가 같은 사이트코드·키를 쓰므로 다른 테스트 사이트의 인증 결과도 통과할 수 있습니다. 운영 중인 사이트에서는 테스트 모드를 쓰지 마십시오.</span>
                            </div>
                            <script>
                            jQuery(function($){
                                function toggle_kcp_v2_notice() {
                                    var is_kcp_v2 = $('#cf_cert_hp').val() === 'kcp_v2';
                                    $('#cf_cert_hp_kcp_v2_notice').toggle(is_kcp_v2);
                                    $('#cf_cert_hp_kcp_v1_notice').toggle($('#cf_cert_hp').val() === 'kcp');
                                    $('#cf_cert_hp_kcp_test_notice').toggle($('#cf_cert_use').val() === '1');
                                }

                                $('#cf_cert_hp, #cf_cert_use').on('change', toggle_kcp_v2_notice);
                                toggle_kcp_v2_notice();
                            });
                            </script>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row" class="cf_cert_service"><label for="cf_cert_kg_cd">KG이니시스 간편인증 MID</label></th>
                        <td class="cf_cert_service">
                            <span class="sitecode">SRA</span>
                            <input type="text" name="cf_cert_kg_mid" value="<?php echo get_sanitize_input($config['cf_cert_kg_mid']); ?>" id="cf_cert_kg_mid" class="frm_input" size="10" minlength="7" maxlength="7">
                            <a href="http://sir.kr/main/service/inicis_cert_form.php" target="_blank" class="btn_frmline">KG이니시스 통합인증(간편인증) 신청페이지</a>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row" class="cf_cert_service"><label for="cf_cert_kg_cd">KG이니시스 간편인증 API KEY</label></th>
                        <td class="cf_cert_service">
                            <input type="text" name="cf_cert_kg_cd" value="<?php echo get_sanitize_input($config['cf_cert_kg_cd']); ?>" id="cf_cert_kg_cd" class="frm_input" size="40" minlength="32" maxlength="32">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row" class="cf_cert_service"><label for="cf_cert_kcp_cd">NHN KCP 사이트코드</label></th>
                        <td class="cf_cert_service">
                            <?php
                            $cf_cert_kcp_cd = get_sanitize_input($config['cf_cert_kcp_cd']);
                            if (preg_match('/^SM([A-Z0-9]{3})$/i', $cf_cert_kcp_cd, $matches)) {
                                $cf_cert_kcp_cd = $matches[1];
                            }
                            ?>
                            <?php echo help('SM으로 시작하는 5자리 사이트 코드중 뒤의 3자리만 입력해 주십시오.<br>서비스에 가입되어 있지 않다면, 본인확인 서비스 신청페이지에서 서비스 신청 후 사이트코드를 발급 받으실 수 있습니다.') ?>
                            <span class="sitecode" id="cf_cert_kcp_cd_prefix">SM</span>
                            <input type="text" name="cf_cert_kcp_cd" value="<?php echo $cf_cert_kcp_cd; ?>" id="cf_cert_kcp_cd" class="frm_input" size="3" maxlength="3"> <a href="http://sir.kr/main/service/p_cert.php" target="_blank" class="btn_frmline">NHN KCP 휴대폰 본인확인 서비스 신청페이지</a>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row" class="cf_cert_service"><label for="cf_cert_kcp_enckey">NHN KCP 가맹점 인증키</label></th>
                        <td class="cf_cert_service">
                            <input type="text" name="cf_cert_kcp_enckey" value="<?php echo get_sanitize_input($config['cf_cert_kcp_enckey']); ?>" id="cf_cert_kcp_enckey" class="frm_input" maxlength="100" size="70"> <a href="https://partner.kcp.co.kr" target="_blank" class="btn_frmline">NHN KCP 상점관리자</a>
                            <?php echo help('NHN KCP 상점관리자 > 기술관리센터 > 인증센터 > 가맹점 인증키관리 에서 인증키를 발급받아 입력해 주십시오.<br>NHN KCP 휴대폰 본인확인(api_v2)도 이 인증키 값을 사용합니다.') ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row" class="cf_cert_service"><label for="cf_cert_limit">본인확인 이용제한</label></th>
                        <td class="cf_cert_service">
                            <input type="text" name="cf_cert_limit" value="<?php echo (int) $config['cf_cert_limit']; ?>" id="cf_cert_limit" class="frm_input" size="3"> 회
                            <?php echo help('1일 단위 본인인증을 시도할 수 있는 최대횟수를 지정합니다. (0으로 설정 시 무한으로 인증시도 가능)<br>휴대폰/간편인증에서 개별 적용됩니다.)'); ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row" class="cf_cert_service"><label for="cf_cert_req">본인확인 필수</label></th>
                        <td class="cf_cert_service">
                            <input type="checkbox" name="cf_cert_req" value="1" id="cf_cert_req" <?php echo get_checked($config['cf_cert_req'], 1); ?>> 예
                            <?php echo help('회원가입 때 본인확인을 필수로 할지 설정합니다. 필수로 설정하시면 본인확인을 하지 않은 경우 회원가입이 안됩니다.'); ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <?php
    require_once '_rewrite_config_form.php';
    ?>

    <section id="anc_cf_mail">
        <h2 class="h2_frm">기본 메일 환경 설정</h2>
        <div class="tbl_frm01 tbl_wrap">
            <table>
                <caption>기본 메일 환경 설정</caption>
                <colgroup>
                    <col class="grid_4">
                    <col>
                </colgroup>
                <tbody>
                    <tr>
                        <th scope="row"><label for="cf_email_use">메일발송 사용</label></th>
                        <td>
                            <input type="checkbox" name="cf_email_use" value="1" id="cf_email_use" <?php echo $config['cf_email_use'] ? 'checked' : ''; ?>> 사용
                            <?php echo help('체크하지 않으면 메일발송을 아예 사용하지 않습니다. 메일 테스트도 불가합니다.') ?>
                        </td>
                    </tr>
                    <?php if ($config_extra !== false) {
                        $smtp_services = get_smtp_services();
                        $smtp_service = $config['smtp_host'] === '' ? '' : 'etc';
                        foreach ($smtp_services as $key => $row) {
                            if ($config['smtp_host'] === $row['host']) $smtp_service = $key;
                        }
                    ?>
                    <tr>
                        <th scope="row"><label for="smtp_service">SMTP 서버</label></th>
                        <td class="td_smtp">
                            <select name="smtp_service" id="smtp_service">
                                <option value="">config.php 에 정한 서버<?php echo defined('G5_SMTP') && G5_SMTP ? ' (' . get_text(G5_SMTP) . ')' : ''; ?></option>
                                <?php foreach ($smtp_services as $key => $row) { ?>
                                <option value="<?php echo $key; ?>" <?php echo get_selected($smtp_service, $key); ?>><?php echo $row['name']; ?></option>
                                <?php } ?>
                                <option value="etc" <?php echo get_selected($smtp_service, 'etc'); ?>>기타 (직접 입력)</option>
                            </select>
                            <span id="smtp_server"<?php echo $smtp_service === '' ? ' hidden' : ''; ?>>
                                <strong id="smtp_host_name"></strong>
                                <span id="smtp_etc"<?php echo $smtp_service === 'etc' ? '' : ' hidden'; ?>>
                                    <label for="smtp_host" class="sound_only">SMTP 서버 주소</label>
                                    <input type="text" name="smtp_host" value="<?php echo $smtp_service === 'etc' ? get_sanitize_input($config['smtp_host']) : ''; ?>" id="smtp_host" class="frm_input" maxlength="255" placeholder="예) smtp.example.com" autocomplete="off">
                                </span>
                                <span class="nowrap"><label for="smtp_secure">보안 연결</label>
                                <select name="smtp_secure" id="smtp_secure">
                                    <?php foreach (array('ssl' => 'SSL', 'tls' => 'TLS', '' => '사용 안 함') as $value => $text) { ?>
                                    <option value="<?php echo $value; ?>" <?php echo get_selected($smtp_service === '' ? 'ssl' : $config['smtp_secure'], $value); ?>><?php echo $text; ?></option>
                                    <?php } ?>
                                </select></span>
                                <span class="nowrap"><label for="smtp_port">포트</label>
                                <input type="number" name="smtp_port" value="<?php echo $smtp_service === '' ? 465 : (int) $config['smtp_port']; ?>" id="smtp_port" class="frm_input" min="1" max="65535"></span>
                            </span>
                        </td>
                    </tr>
                    <tr class="smtp_account"<?php echo $smtp_service === '' ? ' hidden' : ''; ?>>
                        <th scope="row"><label for="smtp_user">SMTP 아이디</label></th>
                        <td>
                            <input type="text" name="smtp_user" value="<?php echo get_sanitize_input($config['smtp_user']); ?>" id="smtp_user" class="frm_input" size="30" maxlength="255" autocomplete="off">
                            <?php echo help('메일 주소 전체를 적습니다. 사이트의 메일은 이 주소로 나가고, 답장은 원래 보낸 사람에게 갑니다.') ?>
                        </td>
                    </tr>
                    <tr class="smtp_account"<?php echo $smtp_service === '' ? ' hidden' : ''; ?>>
                        <th scope="row"><label for="smtp_password">SMTP 비밀번호</label></th>
                        <td>
                            <span class="pw_box">
                                <input type="password" name="smtp_password" value="<?php echo get_sanitize_input($config['smtp_password']); ?>" id="smtp_password" class="frm_input" size="30" maxlength="255" autocomplete="new-password">
                                <button type="button" class="btn_eye" aria-label="비밀번호 보기" aria-pressed="false"><?php echo admin_icon('eye') . admin_icon('eye_off'); ?></button>
                            </span>
                            <input type="hidden" name="smtp_test" value="" id="smtp_test">
                            <button type="button" class="btn_frmline" id="btn_smtp_test">저장하고 메일 테스트</button>
                            <span class="frm_info" id="smtp_help"></span>
                        </td>
                    </tr>
                    <?php } ?>
                    <tr>
                        <th scope="row">비밀번호 찾기 요청 제한</th>
                        <td>
                            <?php if (!isset($config['cf_password_lost_policy'])) { ?>
                            정책을 변경하려면 <a href="./dbupgrade.php">DB업그레이드</a>를 실행해 주세요. 업그레이드 전에는 기본값을 사용합니다.
                            <?php } else { ?>
                            <?php echo help('기본값으로 바로 사용할 수 있으며 외부 서비스나 이용 통계 수집이 필요하지 않습니다. IP 제한은 오답을 포함한 요청에, 수신자·전체 제한은 비밀번호 찾기 메일 발송 시도에 적용됩니다.<br>연속 허용량을 사용한 뒤에는 회복 간격마다 1회분이 회복됩니다. 공유 IP 사용자는 IP 한도를 함께 사용합니다. 다른 기능의 메일에는 적용되지 않습니다.') ?>
                            <?php foreach (array('ip'=>'IP별 요청', 'recipient'=>'수신자별 발송', 'global'=>'전체 발송') as $kind=>$label) { ?>
                            <div style="margin-bottom:8px">
                                <strong><?php echo $label; ?></strong>
                                <label for="password_lost_<?php echo $kind; ?>_interval">회복 간격</label>
                                <input type="number" class="frm_input" id="password_lost_<?php echo $kind; ?>_interval" name="password_lost_policy[<?php echo $kind; ?>][interval]" min="1" max="86400" required value="<?php echo (int)$password_lost_policy[$kind]['interval']; ?>"> 초
                                <?php if ($kind === 'recipient') { ?>
                                <input type="hidden" name="password_lost_policy[recipient][burst]" value="1"> 연속 허용량 1회
                                <?php } else { ?>
                                <label for="password_lost_<?php echo $kind; ?>_burst">연속 허용량</label>
                                <input type="number" class="frm_input" id="password_lost_<?php echo $kind; ?>_burst" name="password_lost_policy[<?php echo $kind; ?>][burst]" min="1" max="10000" required value="<?php echo (int)$password_lost_policy[$kind]['burst']; ?>"> 회
                                <?php } ?>
                            </div>
                            <?php } ?>
                            <label><input type="checkbox" name="password_lost_policy_reset" value="1"> 저장 시 기본값 복원 (IP 6초·10회 / 수신자 300초·1회 / 전체 1초·30회)</label>
                            <?php echo help('값은 0으로 끌 수 없습니다. 메일 전송 실패가 확인되면 기존 링크를 복원하고, 해당 수신자의 재시도 대기를 최대 60초로 줄입니다. IP·전체 시도 한도는 유지합니다.<br>정책 변경 직후에는 이전 사용량의 대기가 남을 수 있습니다. 확장 파일의 password_lost_rate_policy 훅이 있으면 설정을 재정의할 수 있습니다.') ?>
                            <?php } ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_use_email_certify">메일인증 사용</label></th>
                        <td>
                            <?php $tmp = !(defined('G5_SOCIAL_CERTIFY_MAIL') && G5_SOCIAL_CERTIFY_MAIL) ? '<br>( SNS를 이용한 소셜로그인 한 회원은 회원메일인증을 하지 않습니다. 일반회원에게만 해당됩니다. )' : ''; ?>
                            <?php echo help('메일에 배달된 인증 주소를 클릭하여야 회원으로 인정합니다.' . $tmp); ?>
                            <input type="checkbox" name="cf_use_email_certify" value="1" id="cf_use_email_certify" <?php echo $config['cf_use_email_certify'] ? 'checked' : ''; ?>> 사용
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_email_certify_minutes">메일인증 유효시간</label></th>
                        <td>
                            <input type="number" name="cf_email_certify_minutes" value="<?php echo isset($config['cf_email_certify_minutes']) ? (int) $config['cf_email_certify_minutes'] : 60; ?>" id="cf_email_certify_minutes" class="frm_input" min="0"> 분
                            <?php echo help('인증메일 발송 후 링크를 사용할 수 있는 시간을 분 단위로 설정합니다. 0은 만료시간과 미인증 만료 정리를 적용하지 않습니다.<br>만료된 미인증 회원은 최고관리자 접속 시 하루 한 번 실행되는 정리에서 탈퇴 처리하며, 본인확인 정보와 소셜 연결을 해제합니다. 나머지 회원자료는 회원탈퇴후 삭제일 설정에 따라 정리합니다.') ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_formmail_is_member">폼메일 사용 여부</label></th>
                        <td>
                            <input type="checkbox" name="cf_formmail_is_member" value="1" id="cf_formmail_is_member" <?php echo $config['cf_formmail_is_member'] ? 'checked' : ''; ?>> 회원만 사용
                            <?php echo help('체크하지 않으면 비회원도 사용 할 수 있습니다.') ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>


    <section id="anc_cf_article_mail">
        <h2 class="h2_frm">게시판 글 작성 시 메일 설정</h2>
        <div class="tbl_frm01 tbl_wrap">
            <table>
                <caption>게시판 글 작성 시 메일 설정</caption>
                <colgroup>
                    <col class="grid_4">
                    <col>
                </colgroup>
                <tbody>
                    <tr>
                        <th scope="row"><label for="cf_email_wr_super_admin">최고관리자</label></th>
                        <td>
                            <input type="checkbox" name="cf_email_wr_super_admin" value="1" id="cf_email_wr_super_admin" <?php echo $config['cf_email_wr_super_admin'] ? 'checked' : ''; ?>> 사용
                            <?php echo help('최고관리자에게 메일을 발송합니다.') ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_email_wr_group_admin">그룹관리자</label></th>
                        <td>
                            <input type="checkbox" name="cf_email_wr_group_admin" value="1" id="cf_email_wr_group_admin" <?php echo $config['cf_email_wr_group_admin'] ? 'checked' : ''; ?>> 사용
                            <?php echo help('그룹관리자에게 메일을 발송합니다.') ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_email_wr_board_admin">게시판관리자</label></th>
                        <td>
                            <input type="checkbox" name="cf_email_wr_board_admin" value="1" id="cf_email_wr_board_admin" <?php echo $config['cf_email_wr_board_admin'] ? 'checked' : ''; ?>> 사용
                            <?php echo help('게시판관리자에게 메일을 발송합니다.') ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_email_wr_write">원글작성자</label></th>
                        <td>
                            <input type="checkbox" name="cf_email_wr_write" value="1" id="cf_email_wr_write" <?php echo $config['cf_email_wr_write'] ? 'checked' : ''; ?>> 사용
                            <?php echo help('게시자님께 메일을 발송합니다.') ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_email_wr_comment_all">댓글작성자</label></th>
                        <td>
                            <input type="checkbox" name="cf_email_wr_comment_all" value="1" id="cf_email_wr_comment_all" <?php echo $config['cf_email_wr_comment_all'] ? 'checked' : ''; ?>> 사용
                            <?php echo help('원글에 댓글이 올라오는 경우 댓글 쓴 모든 분들께 메일을 발송합니다.') ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>


    <section id="anc_cf_join_mail">
        <h2 class="h2_frm">회원가입 시 메일 설정</h2>
        <div class="tbl_frm01 tbl_wrap">
            <table>
                <caption>회원가입 시 메일 설정</caption>
                <colgroup>
                    <col class="grid_4">
                    <col>
                </colgroup>
                <tbody>
                    <tr>
                        <th scope="row"><label for="cf_email_mb_super_admin">최고관리자 메일발송</label></th>
                        <td>
                            <input type="checkbox" name="cf_email_mb_super_admin" value="1" id="cf_email_mb_super_admin" <?php echo $config['cf_email_mb_super_admin'] ? 'checked' : ''; ?>> 사용
                            <?php echo help('최고관리자에게 메일을 발송합니다.') ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_email_mb_member">회원님께 메일발송</label></th>
                        <td>
                            <input type="checkbox" name="cf_email_mb_member" value="1" id="cf_email_mb_member" <?php echo $config['cf_email_mb_member'] ? 'checked' : ''; ?>> 사용
                            <?php echo help('회원가입한 회원님께 메일을 발송합니다.') ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>


    <section id="anc_cf_vote_mail">
        <h2 class="h2_frm">투표 기타의견 작성 시 메일 설정</h2>
        <div class="tbl_frm01 tbl_wrap">
            <table>
                <caption>투표 기타의견 작성 시 메일 설정</caption>
                <colgroup>
                    <col class="grid_4">
                    <col>
                </colgroup>
                <tbody>
                    <tr>
                        <th scope="row"><label for="cf_email_po_super_admin">최고관리자 메일발송</label></th>
                        <td>
                            <input type="checkbox" name="cf_email_po_super_admin" value="1" id="cf_email_po_super_admin" <?php echo $config['cf_email_po_super_admin'] ? 'checked' : ''; ?>> 사용
                            <?php echo help('최고관리자에게 메일을 발송합니다.') ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>


    <section id="anc_cf_sns">
        <h2 class="h2_frm">소셜네트워크서비스(SNS : Social Network Service)</h2>
        <div class="tbl_frm01 tbl_wrap">
            <table>
                <caption>소셜네트워크서비스 설정</caption>
                <colgroup>
                    <col class="grid_4">
                    <col>
                    <col class="grid_4">
                    <col>
                </colgroup>
                <tbody>
                    <tr>
                        <th scope="row"><label for="cf_social_login_use">소셜로그인 사용</label></th>
                        <td colspan="3">
                            <input type="checkbox" name="cf_social_login_use" value="1" id="cf_social_login_use" <?php echo (!empty($config['cf_social_login_use'])) ? 'checked' : ''; ?>> 사용
                            <?php echo help('소셜로그인을 사용합니다. <a href="https://sir.kr/manual/g5/276" class="btn btn_03" target="_blank" style="margin-left:10px" >설정 관련 메뉴얼 보기</a> ') ?>
                        </td>
                    </tr>
                    <tr data-when="cf_social_login_use"<?php echo $config['cf_social_login_use'] ? '' : ' hidden'; ?>>
                        <th scope="row">로그인 서비스</th>
                        <td colspan="3" class="social_config_explain">
                            <div class="explain_box">
                                <input type="checkbox" name="cf_social_servicelist[]" id="check_social_naver" value="naver" <?php echo option_array_checked('naver', $config['cf_social_servicelist']); ?>>
                                <label for="check_social_naver">네이버 로그인을 사용합니다</label>
                                <div data-when="check_social_naver"<?php echo option_array_checked('naver', $config['cf_social_servicelist']) ? '' : ' hidden'; ?>>
                                    <h3>네이버 CallbackURL</h3>
                                    <p><?php echo get_social_callbackurl('naver'); ?></p>
                                </div>
                            </div>
                            <div class="explain_box">
                                <input type="checkbox" name="cf_social_servicelist[]" id="check_social_kakao" value="kakao" <?php echo option_array_checked('kakao', $config['cf_social_servicelist']); ?>>
                                <label for="check_social_kakao">카카오 로그인을 사용합니다</label>
                                <div data-when="check_social_kakao"<?php echo option_array_checked('kakao', $config['cf_social_servicelist']) ? '' : ' hidden'; ?>>
                                    <h3>카카오 로그인 Redirect URI</h3>
                                    <p><?php echo get_social_callbackurl('kakao', true); ?></p>
                                </div>
                            </div>
                            <div class="explain_box">
                                <input type="checkbox" name="cf_social_servicelist[]" id="check_social_facebook" value="facebook" <?php echo option_array_checked('facebook', $config['cf_social_servicelist']); ?>>
                                <label for="check_social_facebook">페이스북 로그인을 사용합니다</label>
                                <div data-when="check_social_facebook"<?php echo option_array_checked('facebook', $config['cf_social_servicelist']) ? '' : ' hidden'; ?>>
                                    <h3>페이스북 유효한 OAuth 리디렉션 URI</h3>
                                    <p><?php echo get_social_callbackurl('facebook'); ?></p>
                                </div>
                            </div>
                            <div class="explain_box">
                                <input type="checkbox" name="cf_social_servicelist[]" id="check_social_google" value="google" <?php echo option_array_checked('google', $config['cf_social_servicelist']); ?>>
                                <label for="check_social_google">구글 로그인을 사용합니다</label>
                                <div data-when="check_social_google"<?php echo option_array_checked('google', $config['cf_social_servicelist']) ? '' : ' hidden'; ?>>
                                    <h3>구글 승인된 리디렉션 URI</h3>
                                    <p><?php echo get_social_callbackurl('google'); ?></p>
                                </div>
                            </div>
                            <div class="explain_box">
                                <input type="checkbox" name="cf_social_servicelist[]" id="check_social_twitter" value="twitter" <?php echo option_array_checked('twitter', $config['cf_social_servicelist']); ?>>
                                <label for="check_social_twitter">트위터 로그인을 사용합니다</label>
                                <div data-when="check_social_twitter"<?php echo option_array_checked('twitter', $config['cf_social_servicelist']) ? '' : ' hidden'; ?>>
                                    <h3>트위터 CallbackURL</h3>
                                    <p><?php echo get_social_callbackurl('twitter'); ?></p>
                                </div>
                            </div>
                            <div class="explain_box">
                                <input type="checkbox" name="cf_social_servicelist[]" id="check_social_payco" value="payco" <?php echo option_array_checked('payco', $config['cf_social_servicelist']); ?>>
                                <label for="check_social_payco">페이코 로그인을 사용합니다</label>
                                <div data-when="check_social_payco"<?php echo option_array_checked('payco', $config['cf_social_servicelist']) ? '' : ' hidden'; ?>>
                                    <h3>페이코 CallbackURL</h3>
                                    <p><?php echo get_social_callbackurl('payco', false, true); ?></p>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <tr data-when="cf_social_login_use check_social_naver"<?php echo $config['cf_social_login_use'] && option_array_checked('naver', $config['cf_social_servicelist']) ? '' : ' hidden'; ?>>
                        <th scope="row"><label for="cf_naver_clientid">네이버 Client ID</label></th>
                        <td>
                            <input type="text" name="cf_naver_clientid" value="<?php echo get_sanitize_input($config['cf_naver_clientid']); ?>" id="cf_naver_clientid" class="frm_input" size="40"> <a href="https://developers.naver.com/apps/#/register" target="_blank" class="btn_frmline">앱 등록하기</a>
                        </td>
                        <th scope="row"><label for="cf_naver_secret">네이버 Client Secret</label></th>
                        <td>
                            <input type="text" name="cf_naver_secret" value="<?php echo get_sanitize_input($config['cf_naver_secret']); ?>" id="cf_naver_secret" class="frm_input" size="45">
                        </td>
                    </tr>
                    <tr data-when="cf_social_login_use check_social_facebook"<?php echo $config['cf_social_login_use'] && option_array_checked('facebook', $config['cf_social_servicelist']) ? '' : ' hidden'; ?>>
                        <th scope="row"><label for="cf_facebook_appid">페이스북 앱 ID</label></th>
                        <td>
                            <input type="text" name="cf_facebook_appid" value="<?php echo get_sanitize_input($config['cf_facebook_appid']); ?>" id="cf_facebook_appid" class="frm_input" size="40"> <a href="https://developers.facebook.com/apps" target="_blank" class="btn_frmline">앱 등록하기</a>
                        </td>
                        <th scope="row"><label for="cf_facebook_secret">페이스북 앱 Secret</label></th>
                        <td>
                            <input type="text" name="cf_facebook_secret" value="<?php echo get_sanitize_input($config['cf_facebook_secret']); ?>" id="cf_facebook_secret" class="frm_input" size="45">
                        </td>
                    </tr>
                    <tr data-when="cf_social_login_use check_social_twitter"<?php echo $config['cf_social_login_use'] && option_array_checked('twitter', $config['cf_social_servicelist']) ? '' : ' hidden'; ?>>
                        <th scope="row"><label for="cf_twitter_key">트위터 컨슈머 Key</label></th>
                        <td>
                            <input type="text" name="cf_twitter_key" value="<?php echo get_sanitize_input($config['cf_twitter_key']); ?>" id="cf_twitter_key" class="frm_input" size="40"> <a href="https://console.x.com/" target="_blank" class="btn_frmline">앱 등록하기</a>
                        </td>
                        <th scope="row"><label for="cf_twitter_secret">트위터 컨슈머 Secret</label></th>
                        <td>
                            <input type="text" name="cf_twitter_secret" value="<?php echo get_sanitize_input($config['cf_twitter_secret']); ?>" id="cf_twitter_secret" class="frm_input" size="45">
                        </td>
                    </tr>
                    <tr data-when="cf_social_login_use check_social_google"<?php echo $config['cf_social_login_use'] && option_array_checked('google', $config['cf_social_servicelist']) ? '' : ' hidden'; ?>>
                        <th scope="row"><label for="cf_google_clientid">구글 Client ID</label></th>
                        <td>
                            <input type="text" name="cf_google_clientid" value="<?php echo get_sanitize_input($config['cf_google_clientid']); ?>" id="cf_google_clientid" class="frm_input" size="40"> <a href="https://console.cloud.google.com/auth/clients" target="_blank" class="btn_frmline">앱 등록하기</a>
                        </td>
                        <th scope="row"><label for="cf_google_secret">구글 Client Secret</label></th>
                        <td>
                            <input type="text" name="cf_google_secret" value="<?php echo get_sanitize_input($config['cf_google_secret']); ?>" id="cf_google_secret" class="frm_input" size="45">
                        </td>
                    </tr>
                    <tr data-when="cf_social_login_use check_social_kakao"<?php echo $config['cf_social_login_use'] && option_array_checked('kakao', $config['cf_social_servicelist']) ? '' : ' hidden'; ?>>
                        <th scope="row"><label for="cf_kakao_rest_key">카카오 REST API 키</label></th>
                        <td>
                            <input type="text" name="cf_kakao_rest_key" value="<?php echo get_sanitize_input($config['cf_kakao_rest_key']); ?>" id="cf_kakao_rest_key" class="frm_input" size="40"> <a href="https://developers.kakao.com/console/app" target="_blank" class="btn_frmline">앱 등록하기</a>
                        </td>
                        <th scope="row"><label for="cf_kakao_client_secret">카카오 Client Secret</label></th>
                        <td>
                            <input type="text" name="cf_kakao_client_secret" value="<?php echo get_sanitize_input($config['cf_kakao_client_secret']); ?>" id="cf_kakao_client_secret" class="frm_input" size="45">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cf_kakao_js_apikey">카카오 JavaScript 키</label></th>
                        <td colspan="3">
                            <input type="text" name="cf_kakao_js_apikey" value="<?php echo get_sanitize_input($config['cf_kakao_js_apikey']); ?>" id="cf_kakao_js_apikey" class="frm_input" size="45">
                            <?php echo help('게시물과 상품을 카카오톡으로 공유할 때 씁니다. 소셜로그인과는 상관없습니다.') ?>
                        </td>
                    </tr>
                    <tr data-when="cf_social_login_use check_social_payco"<?php echo $config['cf_social_login_use'] && option_array_checked('payco', $config['cf_social_servicelist']) ? '' : ' hidden'; ?>>
                        <th scope="row"><label for="cf_payco_clientid">페이코 Client ID</label></th>
                        <td>
                            <input type="text" name="cf_payco_clientid" value="<?php echo get_sanitize_input($config['cf_payco_clientid']); ?>" id="cf_payco_clientid" class="frm_input" size="40"> <a href="https://developers.payco.com/application/registView" target="_blank" class="btn_frmline">앱 등록하기</a>
                        </td>
                        <th scope="row"><label for="cf_payco_secret">페이코 Secret</label></th>
                        <td>
                            <input type="text" name="cf_payco_secret" value="<?php echo get_sanitize_input($config['cf_payco_secret']); ?>" id="cf_payco_secret" class="frm_input" size="45">
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>


    <section id="anc_cf_lay">
        <h2 class="h2_frm">레이아웃 추가설정</h2>
        <div class="local_desc02 local_desc">
            <p>기본 설정된 파일 경로 및 script, css 를 추가하거나 변경할 수 있습니다.</p>
        </div>

        <div class="tbl_frm01 tbl_wrap">
            <table>
                <caption>레이아웃 추가설정</caption>
                <colgroup>
                    <col class="grid_4">
                    <col>
                </colgroup>
                <tbody>
                    <tr>
                        <th scope="row"><label for="cf_add_script">추가 script, css</label></th>
                        <td>
                            <textarea name="cf_add_script" id="cf_add_script"><?php echo get_text($config['cf_add_script']); ?></textarea>
                            <?php echo help('HTML의 &lt;/HEAD&gt; 태그위로 추가될 JavaScript와 css 코드를 설정합니다.<br>관리자 페이지에서는 이 코드를 사용하지 않습니다.') ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>


    <section id="anc_cf_sms">
        <h2 class="h2_frm">SMS</h2>
        <div class="tbl_frm01 tbl_wrap">
            <table>
                <caption>SMS 설정</caption>
                <colgroup>
                    <col class="grid_4">
                    <col>
                </colgroup>
                <tbody>
                    <tr>
                        <th scope="row"><label for="cf_sms_use">SMS 사용</label></th>
                        <td>
                            <select id="cf_sms_use" name="cf_sms_use">
                                <option value="" <?php echo get_selected($config['cf_sms_use'], ''); ?>>사용안함</option>
                                <option value="icode" <?php echo get_selected($config['cf_sms_use'], 'icode'); ?>>아이코드</option>
                            </select>
                        </td>
                    </tr>
                    <tr data-when="cf_sms_use=icode"<?php echo $config['cf_sms_use'] ? '' : ' hidden'; ?>>
                        <th scope="row"><label for="cf_sms_type">SMS 전송유형</label></th>
                        <td>
                            <select id="cf_sms_type" name="cf_sms_type">
                                <option value="" <?php echo get_selected($config['cf_sms_type'], ''); ?>>SMS</option>
                                <option value="LMS" <?php echo get_selected($config['cf_sms_type'], 'LMS'); ?>>LMS</option>
                            </select>
                            <?php echo help("전송유형을 SMS로 선택하시면 최대 80바이트까지 전송하실 수 있으며<br>LMS로 선택하시면 90바이트 이하는 SMS로, 그 이상은 " . G5_ICODE_LMS_MAX_LENGTH . "바이트까지 LMS로 전송됩니다.<br>요금은 건당 SMS는 16원, LMS는 48원입니다."); ?>
                        </td>
                    </tr>
                    <tr data-when="cf_sms_use=icode"<?php echo $config['cf_sms_use'] ? '' : ' hidden'; ?> class="icode_old_version">
                        <th scope="row"><label for="cf_icode_id">아이코드 회원아이디<br>(구버전)</label></th>
                        <td>
                            <input type="text" name="cf_icode_id" value="<?php echo get_sanitize_input($config['cf_icode_id']); ?>" id="cf_icode_id" class="frm_input" size="20" autocomplete="off">
                            <?php echo help("아이코드에서 사용하시는 회원아이디를 입력합니다."); ?>
                        </td>
                    </tr>
                    <tr data-when="cf_sms_use=icode"<?php echo $config['cf_sms_use'] ? '' : ' hidden'; ?> class="icode_old_version">
                        <th scope="row"><label for="cf_icode_pw">아이코드 비밀번호<br>(구버전)</label></th>
                        <td>
                            <input type="password" name="cf_icode_pw" value="<?php echo get_sanitize_input($config['cf_icode_pw']); ?>" id="cf_icode_pw" class="frm_input" autocomplete="new-password">
                            <?php echo help("아이코드에서 사용하시는 비밀번호를 입력합니다."); ?>
                        </td>
                    </tr>
                    <tr data-when="cf_sms_use=icode"<?php echo $config['cf_sms_use'] ? '' : ' hidden'; ?> class="icode_old_version <?php if (!(isset($userinfo['payment']) && $userinfo['payment'])) { echo 'cf_tr_hide'; } ?>">
                        <th scope="row">요금제<br>(구버전)</th>
                        <td>
                            <input type="hidden" name="cf_icode_server_ip" value="<?php echo get_sanitize_input($config['cf_icode_server_ip']); ?>">
                            <?php
                            if ($userinfo['payment'] == 'A') {
                                echo '충전제';
                                echo '<input type="hidden" name="cf_icode_server_port" value="7295">';
                            } elseif ($userinfo['payment'] == 'C') {
                                echo '정액제';
                                echo '<input type="hidden" name="cf_icode_server_port" value="7296">';
                            } else {
                                echo '가입해주세요.';
                                echo '<input type="hidden" name="cf_icode_server_port" value="7295">';
                            }
                            ?>
                        </td>
                    </tr>
                    <?php if ($userinfo['payment'] == 'A') { ?>
                        <tr data-when="cf_sms_use=icode"<?php echo $config['cf_sms_use'] ? '' : ' hidden'; ?> class="icode_old_version">
                            <th scope="row">충전 잔액<br>(구버전)</th>
                            <td>
                                <?php echo number_format($userinfo['coin']); ?> 원.
                                <a href="http://www.icodekorea.com/smsbiz/credit_card_amt.php?icode_id=<?php echo urlencode($config['cf_icode_id']); ?>&amp;icode_passwd=<?php echo urlencode($config['cf_icode_pw']); ?>" target="_blank" class="btn_frmline">충전하기</a>
                            </td>
                        </tr>
                    <?php } ?>
                    <tr data-when="cf_sms_use=icode"<?php echo $config['cf_sms_use'] ? '' : ' hidden'; ?> class="icode_json_version">
                        <th scope="row"><label for="cf_icode_token_key">아이코드 토큰키<br>(JSON버전)</label></th>
                        <td>
                            <?php echo help("아이코드 JSON 버전의 경우 아이코드 토큰키를 입력시 실행됩니다.<br>SMS 전송유형을 LMS로 설정시 90바이트 이내는 SMS, 90 ~ 2000 바이트는 LMS 그 이상은 절삭 되어 LMS로 발송됩니다."); ?>
                            <input type="text" name="cf_icode_token_key" value="<?php echo isset($config['cf_icode_token_key']) ? get_sanitize_input($config['cf_icode_token_key']) : ''; ?>" id="cf_icode_token_key" class="frm_input" size="40">
                            <?php echo help("아이코드 사이트 -> 토큰키관리 메뉴에서 생성한 토큰키를 입력합니다."); ?>
                            <br>
                            서버아이피 : <?php echo $_SERVER['SERVER_ADDR']; ?>
                        </td>
                    </tr>
                    <tr data-when="cf_sms_use=icode"<?php echo $config['cf_sms_use'] ? '' : ' hidden'; ?>>
                        <th scope="row">아이코드 SMS 신청<br>회원가입</th>
                        <td>
                            <a href="http://icodekorea.com/res/join_company_fix_a.php?sellid=sir2" target="_blank" class="btn_frmline">아이코드 회원가입</a>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <div class="btn_save">
        <div id="config_captcha_wrap" style="display:none">
            <h2>캡챠입력</h2>
            <?php
            require_once G5_CAPTCHA_PATH . '/captcha.lib.php';
            $captcha_html = captcha_html();
            $captcha_js   = chk_captcha_js();
            echo $captcha_html;
            ?>
        </div>

        <span class="btn_save_msg" aria-live="polite"></span>
        <button type="button" class="btn btn_save_undo" hidden>되돌리기</button>
        <input type="submit" value="확인" class="btn_submit btn" accesskey="s">
    </div>

</form>

<script>
    // data-when="칸 다른칸=값,값": 모두 체크했거나 그 값을 골랐으면 null, 아니면 맞지 않는 첫 칸을 돌려준다.
    function when_unmet(el) {
        var rules = el.getAttribute("data-when").split(" ");

        for (var i = 0; i < rules.length; i++) {
            var rule = rules[i].split("="), field = document.getElementById(rule[0]);
            if (!(rule[1] ? $.inArray(field.value, rule[1].split(",")) > -1 : field.checked)) return field;
        }
        return null;
    }

    $(function() {
        <?php
        if (!$config['cf_cert_use']) {
            echo '$(".cf_cert_service").addClass("cf_cert_hide");';
        }
        ?>
        $("#cf_cert_use").change(function() {
            switch ($(this).val()) {
                case "0":
                    $(".cf_cert_service").addClass("cf_cert_hide");
                    break;
                default:
                    $(".cf_cert_service").removeClass("cf_cert_hide");
                    break;
            }
        });

        <?php if ($config_extra !== false) { ?>
        // 메일 서비스를 고르면 서버 주소를 옆에 보여주고, 기타이면 적는다. 보안 연결과 포트는 어느 쪽이든 바꿀 수 있다.
        var smtp_services = <?php echo json_encode($smtp_services); ?>;

        function smtp_service_change() {
            var key = $("#smtp_service").val(),
                service = smtp_services[key] || {host: "", id: "shop@example.com", help: "메일 서비스에서 앱 비밀번호를 따로 만들게 되어 있으면 그것을 적습니다."};

            $("#smtp_host_name").text(service.host);
            $("#smtp_etc").prop("hidden", key !== "etc");
            $("#smtp_server, .smtp_account").prop("hidden", key === "");
            $("#smtp_user").attr("placeholder", "예) " + service.id);
            $("#smtp_help").text(service.help);
        }

        function smtp_port_fill() {
            $("#smtp_port").val({ssl: 465, tls: 587}[$("#smtp_secure").val()] || 25);
        }

        // 되돌리기는 화면만 맞추면 되므로, 사람이 고른 때에만 값을 채운다.
        $("#smtp_service").on("change", function(e) {
            smtp_service_change();
            if (!e.originalEvent) return;
            $("#smtp_secure").val((smtp_services[this.value] || {secure: "ssl"}).secure);
            smtp_port_fill();
            if (this.value === "etc") $("#smtp_host").focus();
        });
        smtp_service_change();

        $("#smtp_secure").on("change", function(e) {
            if (e.originalEvent) smtp_port_fill();
        });
        <?php } ?>

        // 적은 값으로 시험하도록 확인을 누른 것과 같이 저장하고, 저장한 뒤에 메일 테스트로 간다.
        $("#btn_smtp_test").on("click", function() {
            $("#smtp_test").val("1");
            $(".btn_save .btn_submit")[0].click();
            $("#smtp_test").val("");
        });

        // data-when 에 적은 칸을 고르거나 체크했을 때만 보인다. 감춘 칸의 값도 함께 저장되므로 지워지지 않는다.
        function show_when() {
            $("[data-when]").each(function() {
                this.hidden = !!when_unmet(this);
            });
            $("#captcha_help").text($("#cf_captcha option:selected").data("help") || "");
        }
        $("#cf_captcha, #cf_sms_use, #cf_social_login_use, .social_config_explain input").on("change", show_when);
        show_when();

    });

    // 각 요소의 초기값 저장
    var initialValues = {
        cf_admin: $('#cf_admin').val(),
        cf_analytics: $('#cf_analytics').val(),
        cf_add_meta: $('#cf_add_meta').val(),
        cf_add_script: $('#cf_add_script').val()
    };

    function check_config_captcha_open() {
        var isChanged = false;

        // 현재 값이 있는 경우에만 변경 여부 체크
        if ($('#cf_admin').val()) {
            isChanged = isChanged || $('#cf_admin').val() !== initialValues.cf_admin;
        }
        if ($('#cf_analytics').val()) {
            isChanged = isChanged || $('#cf_analytics').val() !== initialValues.cf_analytics;
        }
        if ($('#cf_add_meta').val()) {
            isChanged = isChanged || $('#cf_add_meta').val() !== initialValues.cf_add_meta;
        }
        if ($('#cf_add_script').val()) {
            isChanged = isChanged || $('#cf_add_script').val() !== initialValues.cf_add_script;
        }
        
        var $wrap = $("#config_captcha_wrap"),
            tooptipid = "mp_captcha_tooltip",
            $p_text = $("<p>", {id:tooptipid, style:"font-size:0.95em;letter-spacing:-0.1em"}).html("중요정보를 수정할 경우 캡챠를 입력해야 합니다."),
            $children = $wrap.children(':first'),
            is_invisible_recaptcha = $("#captcha").hasClass("invisible_recaptcha");

        if(isChanged){
            $wrap.show();
            if(! is_invisible_recaptcha) {
                if(! $("#"+tooptipid).length){ $children.after($p_text) }
            }
        } else {
            $wrap.hide();
            if($("#"+tooptipid).length && ! is_invisible_recaptcha){ $children.next("#"+tooptipid).remove(); }
        }
        
        return isChanged;
    }
        
    function fconfigform_submit(f) {
        var current_user_ip = "<?php echo $_SERVER['REMOTE_ADDR']; ?>";
        var cf_intercept_ip_val = f.cf_intercept_ip.value;
        
        if (check_config_captcha_open()){
            // 캡챠는 확인 버튼 옆에 고정 노출되므로 별도 이동 없이 입력란으로 포커스만 옮긴다.
            if (jQuery("#captcha_key").is(":visible")) {
                jQuery("#captcha_key").focus();
            }

            <?php echo $captcha_js; // 캡챠 사용시 자바스크립트에서 입력된 캡챠를 검사함 ?>
        }
        
        if (cf_intercept_ip_val && current_user_ip) {
            var cf_intercept_ips = cf_intercept_ip_val.split("\n");

            for (var i = 0; i < cf_intercept_ips.length; i++) {
                if (cf_intercept_ips[i].trim()) {
                    cf_intercept_ips[i] = cf_intercept_ips[i].replace(".", "\.");
                    cf_intercept_ips[i] = cf_intercept_ips[i].replace("+", "[0-9\.]+");

                    var re = new RegExp(cf_intercept_ips[i]);
                    if (re.test(current_user_ip)) {
                        alert("현재 접속 IP : " + current_user_ip + " 가 차단될수 있기 때문에, 다른 IP를 입력해 주세요.");
                        return false;
                    }
                }
            }
        }

        // 저장하고 돌아오면 보던 항목으로 온다. 돌아온 주소에 #이 없으면 브라우저가 여기에 붙인 #을 이어서 쓴다.
        f.action = "./config_form_update.php" + ($("#smtp_test").val() ? "" : $(".anchor .on a").attr("href") || "");
        return true;
    }
    
    jQuery(function($){
        $("#captcha_key").prop('required', false).removeAttr("required").removeClass("required");
        
        // 최고관리자 변경시
        $(document).on('change', '#cf_admin', check_config_captcha_open);

        // 방문자분석 스크립트 변경시
        $(document).on('input', '#cf_analytics', check_config_captcha_open);
        
        // 추가 메타태그 변경시
        $(document).on('input', '#cf_add_meta', check_config_captcha_open);
        
        // 추가 script, css 변경시
        $(document).on('input', '#cf_add_script', check_config_captcha_open);
    });
</script>

<?php
// 본인확인 모듈 실행권한 체크
if ($config['cf_cert_use']) {
    // kcp일 때
    if ($config['cf_cert_hp'] == 'kcp') {
        
        $bin_path = ((int)$config['cf_cert_use'] === 2 && !$config['cf_cert_kcp_enckey']) ? 'bin_old' : 'bin';
        
        if (strtoupper(substr(PHP_OS, 0, 3)) !== 'WIN') {
            if (PHP_INT_MAX == 2147483647) { // 32-bit
                $exe = G5_KCPCERT_PATH . '/'.$bin_path.'/ct_cli';
            } else {
                $exe = G5_KCPCERT_PATH . '/'.$bin_path.'/ct_cli_x64';
            }
        } else {
            $exe = G5_KCPCERT_PATH . '/'.$bin_path.'/ct_cli_exe.exe';
        }
        
        echo module_exec_check($exe, 'ct_cli');
    }

    // LG의 경우 log 디렉토리 체크
    if ($config['cf_cert_hp'] == 'lg') {
        $log_path = G5_LGXPAY_PATH . '/lgdacom/log';

        if (!is_dir($log_path)) {
            if (is_writable(G5_LGXPAY_PATH . '/lgdacom/')) {
                // 디렉토리가 없다면 생성합니다. (퍼미션도 변경하구요.)
                @mkdir($log_path, G5_DIR_PERMISSION);
                @chmod($log_path, G5_DIR_PERMISSION);
            }

            if (!is_dir($log_path)) {
                echo '<script>' . PHP_EOL;
                echo 'alert("' . str_replace(G5_PATH . '/', '', G5_LGXPAY_PATH) . '/lgdacom 폴더 안에 log 폴더를 생성하신 후 쓰기권한을 부여해 주십시오.\n> mkdir log\n> chmod 707 log");' . PHP_EOL;
                echo '</script>' . PHP_EOL;
            }
        }

        if (is_dir($log_path) && is_writable($log_path)) {
            if (function_exists('check_log_folder')) {
                check_log_folder($log_path);
            }
        } elseif (is_dir($log_path)) {
            echo '<script>' . PHP_EOL;
            echo 'alert("' . str_replace(G5_PATH . '/', '', $log_path) . ' 폴더에 쓰기권한을 부여해 주십시오.\n> chmod 707 log");' . PHP_EOL;
            echo '</script>' . PHP_EOL;
        }
    }
}

if (stripos($config['cf_image_extension'], "webp") !== false) {
    if (!function_exists("imagewebp")) {
        echo '<script>' . PHP_EOL;
        echo 'alert("이 서버는 webp 이미지를 지원하고 있지 않습니다.\n이미지 업로드 확장자에서 webp 확장자를 제거해 주십시오.\n제거하지 않으면 이미지와 관련된 오류가 발생할 수 있습니다.");' . PHP_EOL;
        echo 'document.getElementById("cf_image_extension").focus();' . PHP_EOL;
        echo '</script>' . PHP_EOL;
    }
}

require_once './admin.tail.php';
