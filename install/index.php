<?php
// 설치하는 동안 주소가 /install/ 로만 보이도록 다음 단계도 이 파일에서 연다.
$install_steps = array('config' => './install_config.php', 'install' => './install_db.php');
if (isset($_POST['step']) && is_string($_POST['step']) && isset($install_steps[$_POST['step']])) {
    include $install_steps[$_POST['step']];
    exit;
}

@header('Content-Type: text/html; charset=utf-8');
@header('X-Robots-Tag: noindex');
$g5_path['path'] = '..';
include_once('install_common.php');
include_once ('../config.php');
include_once ('./install.inc.php');
require_once('./library.check.php');

$missing = array();
$recommended = array();
foreach ($install_library_checks as $check) {
    if ($check['ok']) continue;
    if ($check['required']) $missing[] = $check;
    else $recommended[] = $check;
}
$ready = !$missing && $data_problem === '';

install_page_head($ready ? '확인' : '서버 설정이 필요합니다', 0);
?>
<h1><?php echo $ready ? '설치할 준비가 됐습니다' : '서버 설정이 필요합니다'; ?></h1>
<p class="ins_lead"><?php echo $ready ? '설치에 필요한 것이 모두 있습니다.' : '아래를 고친 뒤 다시 확인해 주세요.'; ?></p>

<div class="ins_card">
    <h2>서버 확인</h2>
    <ul class="ins_rows">
        <li><span>PHP <?php echo install_html_escape(PHP_VERSION); ?></span><b>사용 가능</b></li>
        <li class="ins_more"><details<?php echo $missing ? ' open' : ''; ?>>
            <summary><span>PHP 기능 <?php echo count($install_library_checks); ?>개</span><?php if ($missing) { ?><b class="bad"><?php echo count($missing); ?>개 켜야 함</b><?php } elseif ($recommended) { ?><b class="warn"><?php echo count($recommended); ?>개 꺼짐</b><?php } else { ?><b>모두 켜짐</b><?php } ?></summary>
            <ul>
                <?php foreach ($install_library_checks as $check) { ?>
                <li><span><strong><?php echo $check['name']; ?></strong> <em><?php echo $check['required'] ? '필수' : '권장'; ?></em><small><?php echo $check['message']; ?></small></span><?php echo $check['ok'] ? '<b>켜짐</b>' : '<b class="'.($check['required'] ? 'bad' : 'warn').'">꺼짐</b>'; ?></li>
                <?php } ?>
            </ul>
        </details></li>
        <li><span><?php echo G5_DATA_DIR; ?> 폴더<small>common.php와 같은 위치에 둡니다. 올린 파일과 DB 접속 정보가 저장됩니다.</small></span><?php echo $data_problem !== '' ? '<b class="bad">쓸 수 없음</b>' : '<b>쓸 수 있음</b>'; ?></li>
    </ul>
    <?php if ($data_problem !== '') { ?>
    <p class="ins_hint"><?php echo install_html_escape($data_problem); ?></p>
    <?php } ?>
    <?php if ($missing || $recommended) { ?>
    <p class="ins_hint">꺼진 기능은 호스팅 관리 화면에서 켜거나 호스팅 업체에 요청하세요.<?php echo $missing ? '' : ' 권장 기능은 꺼져 있어도 설치할 수 있습니다.'; ?></p>
    <?php } ?>
</div>

<?php if ($ready) { ?>
<form action="./" method="post">
<input type="hidden" name="step" value="config">
<div class="ins_card">
    <h2 id="ins_license_title">MIT 라이선스</h2>
    <p class="ins_license_sum">저작권 표시를 남기면 누구나 쓰고, 고치고, 판매할 수 있습니다. 보증은 하지 않습니다.</p>
    <div class="ins_license" tabindex="0" role="region" aria-labelledby="ins_license_title"><?php echo htmlspecialchars(preg_replace('/(?<!\n)\n(?!\n)/', ' ', str_replace("\r", '', (string) file_get_contents('../LICENSE.txt'))), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></div>
    <label class="ins_chk"><input type="checkbox" name="agree" value="동의함" id="agree" required><span>라이선스에 동의합니다</span></label>
    <p class="ins_hint">함께 들어 있는 외부 프로그램은 각자의 라이선스를 따릅니다. 목록은 THIRD-PARTY-LICENSES.md 파일에 있습니다.</p>
</div>
<button type="submit" class="ins_btn">다음</button>
</form>
<?php } else { ?>
<a class="ins_btn" href="./">다시 확인</a>
<?php } ?>
<?php
install_page_tail();
