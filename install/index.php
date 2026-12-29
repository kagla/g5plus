<?php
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
        <li><span>필요한 PHP 기능</span><?php echo $missing ? '<b class="bad">꺼진 것 있음</b>' : '<b>모두 켜짐</b>'; ?></li>
        <li><span>파일을 저장할 <?php echo G5_DATA_DIR; ?> 폴더</span><?php echo $data_problem !== '' ? '<b class="bad">쓸 수 없음</b>' : '<b>쓸 수 있음</b>'; ?></li>
    </ul>
    <?php if ($data_problem !== '') { ?>
    <p class="ins_hint"><?php echo install_html_escape($data_problem); ?></p>
    <?php } ?>
    <?php if ($missing) { ?>
    <p class="ins_hint">호스팅 관리 화면에서 아래 PHP 확장을 켜거나, 호스팅 업체에 요청하세요.</p>
    <?php } ?>
    <?php foreach ($missing as $check) { ?>
    <p class="ins_hint"><strong><?php echo $check['name']; ?></strong> <?php echo $check['message']; ?></p>
    <?php } ?>
    <?php if ($recommended) { ?>
    <details>
        <summary>꺼져 있지만 설치할 수 있는 기능 <?php echo count($recommended); ?>개</summary>
        <?php foreach ($recommended as $check) { ?>
        <p class="ins_hint"><strong><?php echo $check['name']; ?></strong> <?php echo $check['message']; ?></p>
        <?php } ?>
    </details>
    <?php } ?>
</div>

<?php if ($ready) { ?>
<form action="./install_config.php" method="post">
<div class="ins_card">
    <h2 id="ins_license_title">MIT 라이선스</h2>
    <p class="ins_license_sum">저작권 표시를 남기면 누구나 쓰고, 고치고, 판매할 수 있습니다. 보증은 하지 않습니다.</p>
    <div class="ins_license" tabindex="0" role="region" aria-labelledby="ins_license_title"><?php echo htmlspecialchars((string) file_get_contents('../LICENSE.txt'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></div>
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
