<?php
if (!defined('_GNUBOARD_')) exit;
// 기본환경설정·쇼핑몰설정·SMS 기본설정 화면의 알리고 계정 항목(sms_provider_rows.inc.php에서 포함)
include_once(G5_LIB_PATH.'/sms.lib.php');

$aligo_remain = null;
if (isset($config['cf_sms_use']) && $config['cf_sms_use'] === 'aligo' && aligo_is_configured()) {
    $aligo_remain = aligo_remain();
}
?>
<tr <?php echo $sms_provider_row['aligo']; ?>>
    <th scope="row"><label for="cf_aligo_user_id">알리고 아이디</label></th>
    <td>
        <?php echo help("알리고 사이트의 로그인 아이디입니다. 발신번호는 알리고에 미리 등록한 번호여야 합니다."); ?>
        <input type="text" name="cf_aligo_user_id" value="<?php echo isset($config['cf_aligo_user_id']) ? get_sanitize_input($config['cf_aligo_user_id']) : ''; ?>" id="cf_aligo_user_id" class="frm_input" size="20" maxlength="50" autocomplete="off"> <a href="https://smartsms.aligo.in/" target="_blank" rel="noopener" class="btn_frmline">알리고 사이트</a> <a href="https://smartsms.aligo.in/cert_step2.html" target="_blank" rel="noopener" class="btn_frmline">발신번호 등록</a>
    </td>
</tr>
<tr <?php echo $sms_provider_row['aligo']; ?>>
    <th scope="row"><label for="cf_aligo_api_key">알리고 API Key</label></th>
    <td>
        <?php echo help("알리고 [문자 API] &gt; [신청/인증]에서 받은 API Key입니다. 같은 화면에 이 서버의 IP를 발송 서버 IP로 등록해야 보낼 수 있습니다."); ?>
        <?php echo admin_secret_input('cf_aligo_api_key', '알리고 API Key', isset($config['cf_aligo_api_key']) ? $config['cf_aligo_api_key'] : '', 'size="40"'); ?> <a href="https://smartsms.aligo.in/admin/api/auth.html" target="_blank" rel="noopener" class="btn_frmline">API Key 받기</a>
    </td>
</tr>
<?php if ($aligo_remain !== null) { ?>
<tr <?php echo $sms_provider_row['aligo']; ?>>
    <th scope="row">알리고 발송 가능 건수</th>
    <td>
        <?php if ($aligo_remain['success']) { ?>
        <?php echo help("남은 충전금으로 한 유형만 보낼 때 가능한 건수입니다. 10분마다 다시 조회합니다."); ?>
        SMS <?php echo number_format($aligo_remain['sms']); ?>건, LMS <?php echo number_format($aligo_remain['lms']); ?>건
        <?php } else { ?>
        조회하지 못했습니다. <?php echo get_text($aligo_remain['message']); ?>
        <?php if (!empty($aligo_remain['ip_error'])) { ?>
        <br><a href="https://smartsms.aligo.in/admin/api/auth.html" target="_blank" rel="noopener" class="btn_frmline">IP 등록</a>
        <?php } ?>
        <?php } ?>
    </td>
</tr>
<?php } ?>
