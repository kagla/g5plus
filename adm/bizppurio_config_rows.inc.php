<?php
if (!defined('_GNUBOARD_')) exit;
// 기본환경설정·쇼핑몰설정·SMS 기본설정 화면의 비즈뿌리오 계정 항목(sms_provider_rows.inc.php에서 포함)
?>
<tr <?php echo $sms_provider_row['bizppurio']; ?>>
    <th scope="row"><label for="cf_bizppurio_account">비즈뿌리오 계정</label></th>
    <td>
        <?php echo help("비즈뿌리오 아이디입니다. 발신번호는 비즈뿌리오에 미리 등록한 번호여야 합니다."); ?>
        <input type="text" name="cf_bizppurio_account" value="<?php echo isset($config['cf_bizppurio_account']) ? get_sanitize_input($config['cf_bizppurio_account']) : ''; ?>" id="cf_bizppurio_account" class="frm_input" size="20" maxlength="20" autocomplete="off"> <a href="https://www.bizppurio.com/" target="_blank" rel="noopener" class="btn_frmline">비즈뿌리오 사이트</a> <a href="https://www.bizppurio.com/sendnumber/sms/list" target="_blank" rel="noopener" class="btn_frmline">발신번호 등록</a>
    </td>
</tr>
<tr <?php echo $sms_provider_row['bizppurio']; ?>>
    <th scope="row"><label for="cf_bizppurio_password">비즈뿌리오 비밀번호</label></th>
    <td>
        <?php echo help("비즈뿌리오 [비즈라운지] &gt; [모듈연동 환경설정]에서 정한 모듈 비밀번호입니다. 사이트 로그인 비밀번호와 다릅니다. 같은 화면에 이 서버의 IP를 접속 허용 IP로 등록해야 보낼 수 있습니다."); ?>
        <?php echo admin_secret_input('cf_bizppurio_password', '비즈뿌리오 비밀번호', isset($config['cf_bizppurio_password']) ? $config['cf_bizppurio_password'] : '', 'size="30"'); ?>
    </td>
</tr>
