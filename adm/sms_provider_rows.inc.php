<?php
if (!defined('_GNUBOARD_')) exit;
// 기본환경설정·쇼핑몰설정·SMS 기본설정에서 같이 쓰는 문자 업체 선택과 업체별 계정 항목.
// 선택한 업체의 항목만 보인다(data-when, admin.js). 숨긴 항목의 값도 함께 저장되므로 지워지지 않는다.
// 포함하는 쪽에서 $sms_provider_help_extra(SMS 사용 도움말 뒤에 붙일 HTML)를 정할 수 있다.
include_once(G5_LIB_PATH.'/sms.lib.php');

$sms_provider_selected = (isset($config['cf_sms_use']) && g5_sms_is_api_provider($config['cf_sms_use'])) ? $config['cf_sms_use'] : '';

// 업체를 골랐을 때 보이는 줄의 속성. 키가 any 이면 어느 업체든 고르면 보인다.
$sms_provider_row = array();
foreach (array_keys(g5_sms_api_providers()) as $sms_provider_key) {
    $sms_provider_row[$sms_provider_key] = 'class="pg_info_fld" data-pg="'.$sms_provider_key.'" data-when="cf_sms_use='.$sms_provider_key.'"'.($sms_provider_selected === $sms_provider_key ? '' : ' hidden');
}
$sms_provider_row['any'] = 'data-when="cf_sms_use='.implode(',', array_keys(g5_sms_api_providers())).'"'.($sms_provider_selected === '' ? ' hidden' : '');
?>
<tr>
    <th scope="row"><label for="cf_sms_use">SMS 사용</label></th>
    <td>
        <?php echo help("문자와 알림톡을 보낼 업체를 선택합니다. 선택한 업체는 회원 이름·휴대폰번호를 처리하므로 개인정보처리방침의 처리위탁 항목에 적어 주세요.".(isset($sms_provider_help_extra) ? $sms_provider_help_extra : '')); ?>
        <select id="cf_sms_use" name="cf_sms_use">
            <option value="" <?php echo get_selected($sms_provider_selected, ''); ?>>사용안함</option>
            <?php foreach (g5_sms_api_providers() as $sms_provider_key => $sms_provider_label) { ?>
            <option value="<?php echo $sms_provider_key; ?>" <?php echo get_selected($sms_provider_selected, $sms_provider_key); ?>><?php echo get_text($sms_provider_label); ?></option>
            <?php } ?>
        </select>
        <?php
        foreach (g5_sms_api_providers() as $sms_provider_key => $sms_provider_label) {
            $sms_provider_def = g5_sms_provider($sms_provider_key);
            $sms_provider_signup = isset($sms_provider_def['signup_url']) && is_string($sms_provider_def['signup_url']) ? $sms_provider_def['signup_url'] : '';
            if (!preg_match('#^https?://#i', $sms_provider_signup)) {
                continue;
            }
        ?>
        <a href="<?php echo get_sanitize_input($sms_provider_signup); ?>" target="_blank" rel="noopener" class="btn_frmline" data-when="cf_sms_use=<?php echo $sms_provider_key; ?>"<?php echo $sms_provider_selected === $sms_provider_key ? '' : ' hidden'; ?>><?php echo get_text($sms_provider_label); ?> 가입하기</a>
        <?php } ?>
    </td>
</tr>
<tr <?php echo $sms_provider_row['any']; ?>>
    <th scope="row"><label for="cf_sms_type">SMS 전송유형</label></th>
    <td>
        <?php echo help("전송유형을 SMS로 선택하시면 최대 90바이트까지 전송하실 수 있으며<br>LMS로 선택하시면 90바이트 이하는 SMS로, 그 이상은 2000바이트까지 LMS로 전송됩니다.<br>요금은 선택한 문자 업체의 계약 조건을 따릅니다."); ?>
        <select id="cf_sms_type" name="cf_sms_type">
            <option value="" <?php echo get_selected($config['cf_sms_type'], ''); ?>>SMS</option>
            <option value="LMS" <?php echo get_selected($config['cf_sms_type'], 'LMS'); ?>>LMS</option>
        </select>
    </td>
</tr>
<?php
// 등록된 업체마다 계정 행을 출력한다. config_rows가 있으면 그 파일을, 없으면 fields 정의로 입력란을 만든다.
foreach (g5_sms_api_providers() as $sms_provider_key => $sms_provider_label) {
    $sms_provider_def = g5_sms_provider($sms_provider_key);
    if (!empty($sms_provider_def['config_rows']) && is_string($sms_provider_def['config_rows'])) {
        $sms_provider_rows_file = strpos($sms_provider_def['config_rows'], '/') === false ? G5_ADMIN_PATH.'/'.$sms_provider_def['config_rows'] : $sms_provider_def['config_rows'];
        if (!empty($sms_provider_def['file'])) {
            include_once($sms_provider_def['file']);
        }
        include $sms_provider_rows_file;
        continue;
    }
    if (empty($sms_provider_def['fields']) || !is_array($sms_provider_def['fields'])) {
        continue;
    }
    $sms_provider_values = g5_sms_provider_config($sms_provider_key);
    foreach ($sms_provider_def['fields'] as $sms_field_name => $sms_field) {
        $sms_field_input = 'sms_provider_config['.$sms_provider_key.']['.$sms_field_name.']';
        $sms_field_label = get_text(isset($sms_field['label']) ? $sms_field['label'] : $sms_field_name);
        $sms_field_password = isset($sms_field['type']) && $sms_field['type'] === 'password';
        $sms_field_max = isset($sms_field['maxlength']) ? max(1, (int) $sms_field['maxlength']) : 255;
        $sms_field_saved = isset($sms_provider_values[$sms_field_name]) ? (string) $sms_provider_values[$sms_field_name] : '';
?>
<tr <?php echo $sms_provider_row[$sms_provider_key]; ?>>
    <th scope="row"><label for="<?php echo $sms_field_input; ?>"><?php echo $sms_field_label; ?></label></th>
    <td>
        <?php if (!empty($sms_field['help'])) echo help(get_text($sms_field['help'])); ?>
        <?php if ($sms_field_password) { ?>
        <?php echo admin_secret_input($sms_field_input, $sms_field_label, $sms_field_saved, 'size="40" maxlength="'.$sms_field_max.'"'); ?>
        <?php } else { ?>
        <input type="text" name="<?php echo $sms_field_input; ?>" value="<?php echo get_sanitize_input($sms_field_saved); ?>" id="<?php echo $sms_field_input; ?>" class="frm_input" size="40" maxlength="<?php echo $sms_field_max; ?>" autocomplete="off">
        <?php } ?>
    </td>
</tr>
<?php
    }
}
?>
