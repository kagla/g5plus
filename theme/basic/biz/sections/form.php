<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 예약·문의 신청서. site.php 의 form 을 쓴다. 보내면 form['board'] 게시판에 비밀글로 등록되어 관리자와 신청한 사람만 본다.
// 묻는 칸은 form['fields'] 에 적는다. array(이름, 종류, 고르는 값이나 안내글, 필수인지) 종류 : pick(하나 고르기), date, time, text, number, area
// 주소에 ?fill[0]=값 처럼 적으면 그 차례의 칸이 미리 채워진다. ?pick=값 은 같은 값이 있는 칸을 고른다.
$form = get_site('form');
$board = $form ? get_board_db($form['board'], true) : array();
if (empty($board['bo_table']) || $GLOBALS['member']['mb_level'] < $board['bo_write_level']) {
    echo '<p class="s_note">지금은 전화로만 신청을 받습니다. <a href="'.get_site_url('tel').'">'.get_site('tel').'</a></p>';
    return;
}
include_once(G5_CAPTCHA_PATH.'/captcha.lib.php');
$is_guest_form = !$GLOBALS['is_member'];
$need_captcha = $is_guest_form || ($board['bo_use_captcha'] && !$GLOBALS['is_admin']);
$my_name = $GLOBALS['is_member'] ? get_text($GLOBALS['member']['mb_name']) : '';
$my_tel = $GLOBALS['is_member'] ? get_text($GLOBALS['member']['mb_hp']) : '';
?>
<form name="fsite" class="s_fm" action="<?php echo G5_HTTPS_BBS_URL; ?>/write_update.php" method="post" autocomplete="on" data-subject="<?php echo $form['subject']; ?>">
    <input type="hidden" name="uid" value="<?php echo get_uniqid(); ?>">
    <input type="hidden" name="w" value="">
    <input type="hidden" name="bo_table" value="<?php echo $form['board']; ?>">
    <input type="hidden" name="secret" value="secret">
    <input type="hidden" name="wr_subject" value="">
    <input type="hidden" name="wr_content" value="">
    <input type="hidden" name="wr_name" value="">

    <?php foreach ($form['fields'] as $i => $field) {
        list($label, $kind, $option, $required) = $field + array('', 'text', '', false);
        $id = 's_f'.$i;
        $fill = isset($_GET['fill'][$i]) && is_string($_GET['fill'][$i]) ? get_text(cut_str(clean_xss_tags($_GET['fill'][$i], 1, 1), 300)) : '';
        $attr = 'id="'.$id.'" data-label="'.$label.'"'.($required ? ' required' : '');
        if ($kind === 'pick') {
            $picked = $fill !== '' ? $fill : (isset($_GET['pick']) ? clean_xss_tags($_GET['pick'], 1, 1) : '');
    ?>
    <fieldset class="row is_pick" data-label="<?php echo $label; ?>">
        <span class="lb" id="<?php echo $id; ?>l"><?php echo $label; ?></span>
        <div class="picks" role="radiogroup" aria-labelledby="<?php echo $id; ?>l">
            <?php foreach ($option as $j => $value) { ?><label><input type="radio" name="s_p<?php echo $i; ?>" value="<?php echo $value; ?>"<?php if ($picked === $value) echo ' checked'; ?><?php if ($required) echo ' required'; ?>><span><?php echo $value; ?></span></label><?php } ?>
        </div>
    </fieldset>
    <?php } else { ?>
    <div class="row is_<?php echo $kind; ?>">
        <label for="<?php echo $id; ?>" class="lb"><?php echo $label; ?><?php if ($required) echo '<em> 필수</em>'; ?></label>
        <?php if ($kind === 'area') { ?><textarea <?php echo $attr; ?> rows="5" placeholder="<?php echo $option; ?>"><?php echo $fill; ?></textarea>
        <?php } else if ($kind === 'date') { ?><input type="date" <?php echo $attr; ?> min="<?php echo G5_TIME_YMD; ?>" value="<?php echo $fill; ?>" class="frm_input">
        <?php } else if ($kind === 'time') { ?><select <?php echo $attr; ?>><option value="">상관없음</option><?php foreach ($option as $value) echo '<option>'.$value.'</option>'; ?></select>
        <?php } else { ?><input type="<?php echo $kind === 'number' ? 'number' : 'text'; ?>" <?php echo $attr; ?><?php if ($kind === 'number') echo ' min="1" inputmode="numeric"'; ?> value="<?php echo $fill; ?>" placeholder="<?php echo $option; ?>" class="frm_input"><?php } ?>
    </div>
    <?php } } ?>

    <div class="row"><label for="s_name" class="lb">이름<em> 필수</em></label><input type="text" id="s_name" data-label="이름" required maxlength="20" value="<?php echo $my_name; ?>" autocomplete="name" class="frm_input"></div>
    <div class="row"><label for="s_tel" class="lb">연락처<em> 필수</em></label><input type="tel" id="s_tel" data-label="연락처" required maxlength="20" value="<?php echo $my_tel; ?>" placeholder="010-0000-0000" autocomplete="tel" class="frm_input"></div>
    <?php if ($is_guest_form) { ?>
    <div class="row"><label for="wr_password" class="lb">비밀번호<em> 필수</em></label><input type="password" name="wr_password" id="wr_password" required maxlength="20" autocomplete="new-password" class="frm_input"><p class="s_note">보낸 내용을 다시 볼 때 씁니다.</p></div>
    <?php } ?>
    <?php if ($need_captcha) { ?><div class="row is_cap"><span class="lb">자동등록방지</span><?php echo captcha_html(); ?></div><?php } ?>

    <label class="agree"><input type="checkbox" required> <span>상담과 예약 확인을 위해 이름과 연락처를 받는 데 동의합니다. <a href="<?php echo get_pretty_url('content', 'privacy'); ?>" target="_blank">개인정보처리방침</a></span></label>
    <button type="submit" class="t_btn"><?php echo $form['send']; ?></button>
    <?php if (!empty($form['note'])) { ?><p class="s_note"><?php echo $form['note']; ?></p><?php } ?>
</form>
<script>
function site_form_check(f) { // biz.js 가 보내기 직전에 부른다
    <?php if ($need_captcha) echo chk_captcha_js(); ?>
    return true;
}
</script>
