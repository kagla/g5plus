<?php
$sub_menu = '100420';
require_once './_common.php';
require_once G5_LIB_PATH . '/update_run.lib.php';
// 올리다가 멈추어 이 파일만 새것일 때도 화면이 열리게 한다.
if (!defined('G5_PRO_VER')) define('G5_PRO_VER', G5_RESPONSIVE_VER);

auth_check_menu($auth, $sub_menu, 'r');

if ($is_admin != 'super') {
    alert('최고관리자만 접근 가능합니다.');
}
if (!g5_update_enabled()) {
    alert('이 사이트에서는 버전 업데이트를 쓰지 않도록 설정되어 있습니다.', G5_ADMIN_URL);
}

function update_h($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$page_url = G5_ADMIN_URL . '/update.php';
$readme_url = 'https://github.com/' . G5_UPDATE_REPO . '#이-버전의-업데이트';
$can_save = get_config_extra() !== false;

// 끝나지 않은 업데이트가 있으면 진행 화면으로 보낸다.
if (g5_update_run_load()) {
    goto_url(G5_ADMIN_URL . '/update_run.php');
}

$result = isset($_GET['result']) ? g5_update_run_load('result.php') : null;

// 바꾸기 전 파일 내려받기
if (isset($_GET['backup'])) {
    $result = g5_update_run_load('result.php');
    $file = $result ? G5_DATA_PATH . '/update/' . basename($result['backup']) : '';
    if ($file === '' || !is_file($file)) alert('남아 있는 백업이 없습니다.', $page_url);
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: application/zip');
    header('Content-Length: ' . filesize($file));
    header('Content-Disposition: attachment; filename="before-' . $result['to'] . '.zip"');
    header('Cache-Control: no-store');
    readfile($file);
    exit;
}

/**
 * 업데이트를 시작한다. 확인 화면에서 본 것과 지금이 같은지 다시 확인하고, 상태와 임시 키를 만든다.
 */
function update_start($version, $latest)
{
    $pass = update_password();

    $review = g5_update_review($version, $latest);
    foreach ($review['checks'] as $check) {
        if ($check[0] === 'fail') throw new Exception($check[1] . ' ' . $check[2]);
    }
    if (!isset($_POST['plan']) || $_POST['plan'] !== update_plan_hash($review)) throw new Exception('확인한 뒤에 파일이나 DB가 바뀌었습니다. 다시 확인해 주세요.');
    if ($review['migrations'] === null) throw new Exception('DB 변경 상태를 확인하지 못했습니다. DB업그레이드 화면을 확인해 주세요.');
    if ($review['migrations'] && empty($_POST['db_backup'])) throw new Exception('DB 백업을 확인해 주세요.');

    $choices = update_choices($review['plan']);

    $lock = g5_update_lock();
    if (!$lock || g5_update_run_load()) throw new Exception('다른 업데이트가 진행 중입니다.');
    update_open(g5_update_run_begin($review, $choices, $review['json'], $review['migrations'], update_info($pass)));
}

// 바로 전 버전으로 되돌리기를 시작한다.
function update_revert_start()
{
    $pass = update_password();
    $previous = g5_update_previous();
    if (!$previous || $previous['problem'] !== '') throw new Exception('되돌릴 수 있는 이전 버전이 없습니다.');
    $plan = g5_update_revert_plan($previous);
    $problems = g5_update_revert_problems($previous, $plan);
    if ($problems) throw new Exception($problems[0]);
    if (!isset($_POST['plan']) || $_POST['plan'] !== update_revert_hash($previous, $plan)) throw new Exception('확인한 뒤에 파일이 바뀌었습니다. 다시 확인해 주세요.');

    $lock = g5_update_lock();
    if (!$lock || g5_update_run_load()) throw new Exception('다른 업데이트가 진행 중입니다.');
    update_open(g5_update_revert_begin($previous, $plan, update_choices($plan), update_info($pass)));
}

// 최고관리자 비밀번호를 확인한다. 다섯 번 틀리면 10분 동안 막는다.
function update_password()
{
    global $member;

    $extra = get_config_extra();
    $tries = isset($extra['update_tries']) ? json_decode($extra['update_tries'], true) : null;
    $tries = is_array($tries) ? $tries : array('count' => 0, 'until' => 0);
    if ($tries['until'] > time()) throw new Exception('비밀번호를 여러 번 틀려 잠시 막았습니다. ' . ceil(($tries['until'] - time()) / 60) . '분 뒤에 다시 해 주세요.');
    $pass = isset($_POST['pass']) && is_string($_POST['pass']) ? trim($_POST['pass']) : '';
    if ($pass === '' || !login_password_check($member, $pass, $member['mb_password'])) {
        $tries['count']++;
        if ($tries['count'] >= 5) $tries = array('count' => 0, 'until' => time() + 600);
        set_config_extra(array('update_tries' => json_encode($tries)));
        throw new Exception('최고관리자 비밀번호가 맞지 않습니다.');
    }
    set_config_extra(array('update_tries' => json_encode(array('count' => 0, 'until' => 0))));
    return $pass;
}

// 직접 고친 파일마다 고른 것
function update_choices($plan)
{
    $choices = array();
    foreach ($plan['choose'] as $path) {
        $name = 'c' . md5($path);
        if (isset($_POST[$name]) && is_string($_POST[$name])) $choices[$path] = $_POST[$name];
    }
    return $choices;
}

function update_info($pass)
{
    global $member, $config;

    $base = (string) parse_url(G5_URL, PHP_URL_PATH);
    return array(
        'admin' => $member['mb_id'], 'base' => rtrim($base, '/') . '/', 'theme' => (string) $config['cf_theme'], 'color' => (string) get_color_mode(),
        'recover_hash' => password_hash(stripslashes($pass), PASSWORD_DEFAULT) // 진행 화면은 common.php 를 읽지 않아 POST 값에 역슬래시가 붙지 않는다.
    );
}

// 임시 키를 주고 상태를 저장한다. 진행은 adm/update_run.php 가 맡는다.
function update_open($state)
{
    end_theme_preview(); // 교체 뒤 화면 확인을 방문자가 보는 테마로 한다.
    g5_update_new_key($state);
    g5_update_run_save($state);
    @unlink(G5_DATA_PATH . '/update/result.php');
}

// 되돌리기 확인 화면에서 본 내용의 지문
function update_revert_hash($previous, $plan)
{
    $files = array();
    foreach ($plan['choose'] as $path) $files[$path] = g5_update_hash_now($path);
    return hash('sha256', json_encode(array($previous['from'], $previous['to'], $previous['backup'], $plan, $files)));
}

// 두 버전 사이에 나온 보안 수정. $old 로 내려가면 빠진다.
function update_lost_security($latest, $old, $new)
{
    $lost = array();
    foreach ($latest ? $latest['history'] : array() as $row) {
        if ($row['security'] && version_compare($row['version'], $old, '>') && version_compare($row['version'], $new, '<=')) $lost[] = $row['version'];
    }
    return array_reverse($lost);
}

function update_revert_counts($counts, $words)
{
    $parts = array();
    foreach (array_combine(array('replace', 'add', 'delete'), $words) as $do => $word) if ($counts[$do]) $parts[] = number_format($counts[$do]) . '개를 ' . $word;
    return implode(', ', $parts);
}

// 고친 파일의 차이
function update_diffs($diffs)
{
    foreach ($diffs as $title => $rows) {
        echo '<h3>' . $title . '</h3>';
        if ($rows === null) {
            echo '<p>바뀐 곳이 많아 여기에서는 보여줄 수 없습니다.</p>';
            continue;
        }
        if (!$rows) {
            echo '<p>줄바꿈 말고는 바뀐 곳이 없습니다.</p>';
            continue;
        }
        echo '<div class="upd_diff" tabindex="0">';
        foreach ($rows as $row) {
            $class = $row[0] === '+' ? 'add' : ($row[0] === '-' ? 'del' : '');
            echo '<div class="' . $class . '"><i>' . ($row[1] ? $row[1] : '') . '</i><b>' . $row[0] . '</b>' . update_h($row[2]) . '</div>';
        }
        echo '</div>';
    }
}

// 확인 화면에서 본 내용의 지문
function update_plan_hash($review)
{
    $files = array();
    foreach (array('choose', 'keep') as $do) {
        foreach ($review['plan'][$do] as $path) $files[$path] = (string) @hash_file('sha256', G5_PATH . '/' . $path);
    }
    return hash('sha256', json_encode(array($review['version'], $review['plan'], $review['migrations'], $review['configs'], $files)));
}

if (admin_is_post_request()) {
    check_demo();
    check_admin_token();
    if (isset($_POST['action']) && $_POST['action'] === 'start') {
        @set_time_limit(90);
        $latest = g5_update_latest();
        $newer = $latest ? g5_update_newer($latest) : array();
        $version = isset($_POST['version']) && is_string($_POST['version']) ? $_POST['version'] : '';
        if (!isset($newer[$version])) alert('고를 수 없는 버전입니다.', $page_url);
        try {
            update_start($version, $latest);
        } catch (Exception $e) {
            alert($e->getMessage(), $page_url . '?version=' . $version);
        }
        goto_url(G5_ADMIN_URL . '/update_run.php');
    }
    if (isset($_POST['action']) && $_POST['action'] === 'revert') {
        @set_time_limit(90);
        try {
            update_revert_start();
        } catch (Exception $e) {
            alert($e->getMessage(), $page_url . '?revert=1');
        }
        goto_url(G5_ADMIN_URL . '/update_run.php');
    }
    if ($can_save) g5_update_check(10);
    goto_url($page_url);
}

// 버전 목록은 새 버전을 보려고 여는 화면이라 5분만 지나도 다시 확인한다. 확인 화면과 결과 화면은 보던 내용이 바뀌지 않게 둔다.
$is_list = !isset($_GET['version']) && !isset($_GET['result']) && !isset($_GET['revert']);
$state = $can_save ? g5_update_check_if_old($is_list ? 300 : 43200) : g5_update_state();
$latest = g5_update_latest();
$newer = $latest ? g5_update_newer($latest) : array();

$version = isset($_GET['version']) && is_string($_GET['version']) ? $_GET['version'] : '';
if ($version !== '' && !isset($newer[$version])) {
    alert('고를 수 없는 버전입니다.', $page_url);
}

$previous = g5_update_previous();
$revert = null;
if (isset($_GET['revert'])) {
    if (!$previous || $previous['problem'] !== '') alert('되돌릴 수 있는 이전 버전이 없습니다.', $page_url);
    @set_time_limit(90);
    $revert = g5_update_revert_plan($previous);
    if (isset($_GET['diff'])) {
        $path = is_string($_GET['diff']) ? $_GET['diff'] : '';
        if (!in_array($path, $revert['choose'], true)) die('<p>볼 수 없는 파일입니다.</p>');
        try {
            $mine = (string) @file_get_contents(G5_PATH . '/' . $path);
            $body = '';
            if (isset($revert['after'][$path])) {
                $zip = g5_update_open_zip(basename($previous['backup']));
                $body = g5_update_revert_body($zip, $path, $revert['after'][$path]);
                $zip->close();
            }
            if (strpos($mine . $body, "\0") !== false) throw new Exception('글자 파일이 아니어서 차이를 보여줄 수 없습니다.');
            update_diffs(array('내 파일에서 이전 파일로 바뀌는 곳' => g5_update_diff($mine, $body)));
        } catch (Exception $e) {
            echo '<p>차이를 보여줄 수 없습니다. ' . update_h($e->getMessage()) . '</p>';
        }
        exit;
    }
}

// 차이 보기: 확인 화면에 나온 파일만 보여준다.
if ($version !== '' && isset($_GET['diff'])) {
    $path = is_string($_GET['diff']) && $_GET['diff'] !== '' ? $_GET['diff'] : '-';
    $review = g5_update_review($version, $latest, $path);
    if (!$review['plan'] || !in_array($path, $review['plan']['choose'], true)) {
        die('<p>볼 수 없는 파일입니다.</p>');
    }
    try {
        update_diffs(g5_update_file_diffs($review, $path));
    } catch (Exception $e) {
        echo '<p>차이를 보여줄 수 없습니다. ' . update_h($e->getMessage()) . '</p>';
    }
    exit;
}

$review = null;
if ($version !== '') {
    @set_time_limit(90);
    $review = g5_update_review($version, $latest);
}

// 점검하는 동안 결제사의 입금 통보를 받지 못한 시간. 쇼핑몰을 쓸 때만 안내한다.
$deposit_check = '';
if ($result && in_array($result['step'], array('done', 'reverted'), true) && defined('G5_USE_SHOP') && G5_USE_SHOP) {
    $from = strtotime($result['started_at']);
    $to = strtotime($result['ended_at']) + 59; // 분까지만 보이므로 올려서 적는다.
    $deposit_check = date('Y-m-d H:i', $from) . '부터 ' . date(date('Ymd', $from) === date('Ymd', $to) ? 'H:i' : 'Y-m-d H:i', $to) . '까지 들어온 가상계좌 입금이 주문에 반영됐는지 결제사 관리자 화면과 비교해 주세요. 결제사가 통보를 다시 보내므로 늦게 반영될 수 있습니다.';
}

$g5['title'] = '버전 업데이트';
require_once './admin.head.php';
?>

<div class="upd">
<ol class="upd_step">
    <li<?php echo $review || $revert || $result ? '' : ' class="on" aria-current="step"'; ?>>1 버전 고르기</li>
    <li<?php echo $review || $revert ? ' class="on" aria-current="step"' : ''; ?>>2 확인</li>
    <li<?php echo $result ? ' class="on" aria-current="step"' : ''; ?>><?php echo $revert || !empty($result['revert']) ? '3 되돌리기' : '3 업데이트'; ?></li>
</ol>

<?php if (g5_update_source() !== '') { ?>
<p class="upd_note">시험용 폴더의 배포본을 보고 있습니다. GitHub에는 접속하지 않습니다.</p>
<?php } ?>

<?php if ($result) { // 결과 ?>
<div class="upd_result" role="status">
    <?php if ($result['step'] === 'done' && !empty($result['revert'])) { ?>
    <h2 class="upd_title upd_ok"><?php echo update_h($result['to']); ?> 버전으로 되돌렸습니다</h2>
    <div class="upd_list">
        <div class="upd_row"><b>파일</b><div><?php echo update_revert_counts($result['counts'], array('되돌렸습니다', '다시 만들었습니다', '지웠습니다')); ?></div></div>
        <div class="upd_row"><b>DB</b><div>바꾸지 않았습니다</div></div>
        <?php if ($result['kept']) { ?><div class="upd_row"><b>그대로</b><div><details><summary>내가 고친 파일 <?php echo number_format(count($result['kept'])); ?>개를 그대로 두었습니다</summary><ul class="upd_names"><?php foreach ($result['kept'] as $path) { ?><li><?php echo update_h($path); ?></li><?php } ?></ul></details></div></div><?php } ?>
        <?php if ($lost = update_lost_security($latest, $result['to'], $result['from'])) { ?><div class="upd_row"><b class="upd_warn">할 일</b><div><?php echo implode(', ', $lost); ?>의 보안 수정이 빠져 있습니다. 문제를 해결한 뒤 다시 업데이트해 주세요</div></div><?php } ?>
    </div>
    <p class="upd_note">회원가입, 글쓰기, 주문 화면이 잘 열리는지 확인해 주세요.</p>
    <?php if ($deposit_check !== '') { ?><p class="upd_note"><?php echo update_h($deposit_check); ?></p><?php } ?>
    <?php } elseif ($result['step'] === 'reverted' && !empty($result['revert'])) { ?>
    <h2 class="upd_title upd_fail">되돌리지 못해 원래 파일로 돌려놓았습니다</h2>
    <p class="upd_note">사이트는 <?php echo update_h($result['from']); ?> 버전으로 열려 있습니다.<?php if ($result['error'] !== '') { ?><br>이유: <?php echo update_h($result['error']); ?><?php } ?></p>
    <?php if ($deposit_check !== '') { ?><p class="upd_note"><?php echo update_h($deposit_check); ?></p><?php } ?>
    <?php } elseif ($result['step'] === 'done') { ?>
    <h2 class="upd_title upd_ok"><?php echo update_h($result['to']); ?> 버전으로 업데이트했습니다</h2>
    <div class="upd_list">
        <div class="upd_row"><b>파일</b><div><?php echo number_format($result['counts']['replace']); ?>개를 바꾸고 <?php echo number_format($result['counts']['add']); ?>개를 새로 만들고 <?php echo number_format($result['counts']['delete']); ?>개를 지웠습니다</div></div>
        <div class="upd_row"><b>DB</b><div><?php echo $result['pending'] ? count($result['pending']) . '개를 바꿨습니다' : '바꾸지 않았습니다'; ?></div></div>
        <?php if ($result['kept']) { ?><div class="upd_row"><b>그대로</b><div><details><summary>내가 고친 파일 <?php echo number_format(count($result['kept'])); ?>개를 그대로 두었습니다</summary><ul class="upd_names"><?php foreach ($result['kept'] as $path) { ?><li><?php echo update_h($path); ?></li><?php } ?></ul></details></div></div><?php } ?>
        <?php if ($result['error'] !== '') { ?><div class="upd_row"><b class="upd_warn">확인</b><div><?php echo update_h($result['error']); ?></div></div><?php } ?>
        <?php foreach ($latest && $latest['version'] === $result['to'] ? $latest['notices'] : array() as $notice) { ?><div class="upd_row"><b>할 일</b><div><?php echo update_h($notice); ?></div></div><?php } ?>
    </div>
    <p class="upd_note">회원가입, 글쓰기, 주문 화면이 잘 열리는지 확인해 주세요.<?php if ($result['theme'] !== '' && $result['theme'] !== 'basic') { ?> 쓰는 테마(<?php echo update_h($result['theme']); ?>)의 화면도 확인해 주세요.<?php } ?><?php if ($previous && $previous['problem'] === '') { ?> 문제가 있으면 아래에서 이전 버전으로 되돌릴 수 있습니다.<?php } ?></p>
    <?php if ($deposit_check !== '') { ?><p class="upd_note"><?php echo update_h($deposit_check); ?></p><?php } ?>
    <?php } elseif ($result['step'] === 'reverted') { ?>
    <h2 class="upd_title upd_fail">업데이트하지 못해 이전 파일로 되돌렸습니다</h2>
    <p class="upd_note">사이트는 <?php echo update_h($result['from']); ?> 버전으로 열려 있습니다.<?php if ($result['migrate_started'] && $result['pending']) { ?> DB에는 새 버전의 변경이 남아 있을 수 있지만 이전 버전이 그대로 동작합니다.<?php } ?><?php if ($result['error'] !== '') { ?><br>이유: <?php echo update_h($result['error']); ?><?php } ?></p>
    <?php if ($deposit_check !== '') { ?><p class="upd_note"><?php echo update_h($deposit_check); ?></p><?php } ?>
    <?php } else { ?>
    <h2 class="upd_title upd_fail"><?php echo empty($result['revert']) ? '업데이트를' : '되돌리기를'; ?> 시작하지 못했습니다</h2>
    <p class="upd_note">사이트는 바뀌지 않았습니다.<br>이유: <?php echo update_h($result['error']); ?></p>
    <?php } ?>
    <?php if (is_file(G5_DATA_PATH . '/update/' . basename($result['backup']))) { ?><p><a href="<?php echo $page_url; ?>?backup=1" class="btn">바꾸기 전 파일 내려받기</a></p><?php } ?>
</div>
<?php } ?>

<?php if ($revert) { // 2. 되돌리기 확인 ?>

<?php
$problems = g5_update_revert_problems($previous, $revert);
$lost = update_lost_security($latest, $previous['from'], $previous['to']);
$withdrawn = false;
foreach ($latest ? $latest['history'] : array() as $row) if ($row['version'] === $previous['from'] && $row['withdrawn']) $withdrawn = true;
?>
<h2 class="upd_title"><?php echo update_h($previous['to']); ?>에서 <?php echo update_h($previous['from']); ?> 버전으로 되돌릴 때 바뀌는 것</h2>
<div class="upd_list">
    <?php foreach ($problems as $problem) { ?>
    <div class="upd_row"><b class="upd_fail">안 됨</b><div><?php echo update_h($problem); ?></div></div>
    <?php } ?>
    <?php if (!$problems) { ?>
    <?php if ($lost) { ?><div class="upd_row"><b class="upd_fail">보안</b><div><?php echo implode(', ', $lost); ?>의 보안 수정이 빠집니다<div class="upd_sub">문제를 해결할 때까지만 쓰고 다시 업데이트해 주세요</div></div></div><?php } ?>
    <?php if ($withdrawn) { ?><div class="upd_row"><b class="upd_fail">주의</b><div><?php echo update_h($previous['from']); ?>은 배포를 취소한 버전입니다</div></div><?php } ?>
    <?php if (!$latest) { ?><div class="upd_row"><b class="upd_warn">확인</b><div>빠지는 보안 수정이 있는지 확인하지 못했습니다</div></div><?php } ?>
    <div class="upd_row"><b>파일</b><div><?php echo update_revert_counts(array('replace' => count(array_diff($revert['replace'], array('release/files.json'))), 'add' => count($revert['add']), 'delete' => count($revert['delete'])), array('업데이트하기 전 파일로 되돌립니다', '다시 만듭니다', '지웁니다')); ?></div></div>
    <div class="upd_row"><b>DB</b><div>바꾸지 않습니다 <span class="upd_sub">이 업데이트에서 DB를 바꾸지 않았습니다</span></div></div>
    <div class="upd_row"><b>자료</b><div>회원, 글, 주문, 올린 파일은 그대로입니다</div></div>
    <?php } ?>
</div>

<?php if (!$problems) { ?>
<form method="post" action="<?php echo $page_url; ?>" id="fstart" autocomplete="off">
<input type="hidden" name="token" value="<?php echo get_admin_token(); ?>">
<input type="hidden" name="action" value="revert">
<input type="hidden" name="plan" value="<?php echo update_revert_hash($previous, $revert); ?>">
<h2>업데이트한 뒤에 고친 파일 <?php echo number_format(count($revert['choose'])); ?>개</h2>
<?php if (!$revert['choose']) { ?>
<p class="upd_note">업데이트한 뒤에 고친 파일이 없습니다.</p>
<?php } else { ?>
<div class="upd_list">
    <?php foreach ($revert['choose'] as $path) { $had = isset($revert['after'][$path]); ?>
    <div class="upd_file"><details data-diff="<?php echo update_h($path); ?>"><summary><b><?php echo update_h($path); ?></b> <span class="upd_sub"><?php echo $had ? '업데이트한 뒤에 바뀌었습니다' : '이전 버전에 없는 파일입니다'; ?></span></summary><div class="upd_diffs" aria-live="polite"></div></details>
        <label><input type="radio" name="c<?php echo md5($path); ?>" value="new" required><span><?php echo $had ? '이전 파일로 되돌리기' : '지우기'; ?> <span class="upd_sub">내가 고친 파일은 백업에 남습니다</span></span></label>
        <label><input type="radio" name="c<?php echo md5($path); ?>" value="mine"><span>내 파일 그대로 두기 <span class="upd_sub">이전 버전과 맞지 않을 수 있습니다</span></span></label></div>
    <?php } ?>
</div>
<?php } ?>
<h2>시작하기 전에</h2>
<div class="upd_start">
    <label for="upd_pass">최고관리자 비밀번호</label>
    <input type="password" name="pass" id="upd_pass" class="frm_input" autocomplete="current-password" required>
    <p class="upd_sub">되돌리는 동안 방문자에게 점검 안내가 나옵니다.<?php if (defined('G5_USE_SHOP') && G5_USE_SHOP) { ?> 결제사의 가상계좌 입금 통보도 받지 못하므로 주문이 적은 시간에 해 주세요. 받지 못한 통보는 결제사가 나중에 다시 보냅니다.<?php } ?><br>관리자 화면이 열리지 않으면 <?php echo update_h((string) parse_url(G5_ADMIN_URL, PHP_URL_PATH)); ?>/update_run.php 에서 같은 비밀번호로 이어갑니다.</p>
</div>
<div class="btn_save">
    <p class="upd_msg">아직 사이트는 바뀌지 않았습니다.</p>
    <a href="<?php echo $page_url; ?>" class="btn">이전</a>
    <button type="submit" class="btn_submit"><?php echo update_h($previous['from']); ?> 버전으로 되돌리기</button>
</div>
</form>
<?php } else { ?>
<div class="btn_save"><a href="<?php echo $page_url; ?>" class="btn">이전</a></div>
<?php } ?>

<?php } elseif (!$review) { // 1. 버전 고르기 ?>

<?php
$current = null;
foreach ($latest ? $latest['history'] : array() as $row) {
    if ($row['version'] === G5_PRO_VER) $current = $row;
}
// 지금 버전의 색: 취소된 버전은 빨강, 새 버전이 있으면 회색, 최신이면 최신 버전과 같은 초록
$current_class = $current && $current['withdrawn'] ? ' is_bad' : ($latest && !$newer ? ' is_new' : '');
?>
<div class="upd_list">
    <div class="upd_row"><b>지금 버전</b><div><span class="upd_ver<?php echo $current_class; ?>"><?php echo G5_PRO_VER; ?></span> <span class="upd_sub">공식 <?php echo G5_GNUBOARD_VER; ?></span></div></div>
    <div class="upd_row"><b>최신 버전</b>
        <div><?php if ($latest) { ?><span class="upd_ver is_new"><?php echo $latest['version']; ?></span> <span class="upd_sub">공식 <?php echo $latest['gnuboard_version']; ?></span><?php } else { echo $state['none'] ? '아직 나온 버전이 없습니다' : '확인하지 못했습니다'; } ?></div>
        <form method="post" action="<?php echo $page_url; ?>" class="upd_check">
            <input type="hidden" name="token" value="<?php echo get_admin_token(); ?>">
            <span class="upd_sub"><?php echo $state['checked_at'] ? '마지막 확인 ' . date('m-d H:i', $state['checked_at']) : ''; ?></span>
            <button type="submit" class="btn"<?php echo $can_save ? '' : ' disabled'; ?>>다시 확인</button>
        </form>
    </div>
    <?php if ($previous) { ?>
    <div class="upd_row"><b>이전 버전</b>
        <?php if ($previous['problem'] === '') { ?>
        <div><span class="upd_ver"><?php echo update_h($previous['from']); ?></span> <span class="upd_sub"><?php echo date('m-d H:i', strtotime($previous['ended_at'])); ?>에 업데이트하기 전 버전</span></div>
        <a href="<?php echo $page_url; ?>?revert=1" class="btn upd_back">되돌리기</a>
        <?php } else { ?>
        <div><span class="upd_ver"><?php echo update_h($previous['from']); ?></span> 되돌릴 수 없습니다<div class="upd_sub"><?php echo $previous['problem'] === 'db'
            ? '업데이트할 때 DB도 바뀌어, 이전 파일로는 사이트가 제대로 동작하지 않을 수 있습니다. 꼭 필요하면 호스팅에서 업데이트하기 전의 파일과 DB 백업을 함께 복원해 주세요.'
            : '업데이트할 때 만든 백업 파일이 없습니다.'; ?></div></div>
        <?php } ?>
    </div>
    <?php } ?>
</div>

<?php if (!$can_save) { ?>
<p class="upd_note">확인한 결과를 저장할 수 없습니다. <a href="<?php echo G5_ADMIN_URL; ?>/dbupgrade.php">DB업그레이드</a>를 먼저 실행해 주세요.</p>
<?php } elseif ($state['error'] !== '') { ?>
<p class="upd_note upd_fail" role="alert">새 버전을 확인하지 못했습니다. <?php echo update_h($state['error']); ?></p>
<?php } ?>
<?php if ($current && $current['withdrawn']) { ?>
<p class="upd_note upd_fail" role="alert">지금 쓰는 <?php echo G5_PRO_VER; ?> 버전은 배포를 취소한 버전입니다. 새 버전으로 올려 주세요.</p>
<?php } ?>

<?php
if ($latest) {
    // 한 쪽에 10개씩 보여 준다. 처음에는 그 쪽에서 가장 새 버전을 골라 두고, 고를 버전이 없는 쪽이면 단추를 내지 않는다.
    $total_page = (int) ceil(count($latest['history']) / 10);
    $page = min(max(1, (int) $page), $total_page);
    $rows = array_slice($latest['history'], ($page - 1) * 10, 10);
    $picked = '';
    foreach ($rows as $row) {
        if (isset($newer[$row['version']])) {
            $picked = $row['version'];
            break;
        }
    }
?>
<form method="get" action="<?php echo $page_url; ?>" id="fupdate">
<table class="upd_table">
    <caption class="sound_only">버전 목록</caption>
    <thead><tr><th scope="col">버전</th><th scope="col">나온 날</th><th scope="col">바뀐 내용</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $row) { $can = isset($newer[$row['version']]); ?>
    <tr<?php echo $can ? '' : ' class="off"'; ?>>
        <td><?php if ($can) { ?><label><input type="radio" name="version" value="<?php echo $row['version']; ?>"<?php echo $picked === $row['version'] ? ' checked' : ''; ?>> <?php echo $row['version']; ?></label><?php } else { echo '<span>' . $row['version'] . '</span>'; } ?></td>
        <td><?php echo update_h(substr($row['released_at'], 0, 10)); ?></td>
        <td>
            <?php if ($row['version'] === G5_PRO_VER) { ?><strong>사용 중</strong><?php } ?>
            <?php if ($row['withdrawn']) { ?><strong>배포 취소</strong><?php } ?>
            <?php if ($row['security']) { ?><strong class="upd_security">보안</strong><?php } ?>
            <?php echo implode('<br>', array_map('update_h', $row['summary'])); ?>
        </td>
    </tr>
    <?php } ?>
    </tbody>
</table>
<?php echo get_paging($config['cf_write_pages'], $page, $total_page, '?'); ?>
<div class="btn_save">
    <p class="upd_msg"><?php echo $picked !== '' ? '다음 화면은 확인만 합니다. 사이트는 바뀌지 않습니다.' : ($newer ? '올릴 수 있는 새 버전은 앞쪽에 있습니다.' : '최신 버전을 쓰고 있습니다.'); ?></p>
    <?php if ($picked !== '') { ?><button type="submit" class="btn_submit"><span id="upd_pick"><?php echo $picked; ?></span> 확인하기</button><?php } ?>
</div>
</form>
<script>
(function () {
    var form = document.getElementById('fupdate'), pick = document.getElementById('upd_pick');
    if (!pick) return;
    function show() { pick.textContent = form.querySelector('input[name=version]:checked').value; }
    form.addEventListener('change', show);
    show();
    form.addEventListener('submit', function () {
        var button = form.querySelector('.btn_submit');
        button.disabled = true;
        button.textContent = '확인하는 중';
    });
    // 뒤로 가기로 돌아왔을 때 단추가 잠겨 있지 않게 한다.
    window.addEventListener('pageshow', function (e) { if (e.persisted) location.reload(); });
}());
</script>
<?php } ?>

<?php } else { // 2. 확인 ?>

<?php
$failed = $warned = $passed = array();
foreach ($review['checks'] as $check) {
    if ($check[0] === 'fail') $failed[] = $check;
    elseif ($check[0] === 'warn') $warned[] = $check;
    else $passed[] = $check;
}
$plan = $review['plan'];
$release = $review['release'];
?>
<h2 class="upd_title"><?php echo G5_PRO_VER; ?>에서 <?php echo $version; ?> 버전으로 올릴 때 바뀌는 것</h2>
<div class="upd_list">
    <?php foreach ($failed as $check) { ?>
    <div class="upd_row"><b class="upd_fail">안 됨</b><div><?php echo update_h($check[1]); ?><div class="upd_sub"><?php echo update_h($check[2]); ?></div></div></div>
    <?php } ?>
    <?php foreach ($warned as $check) { ?>
    <div class="upd_row"><b class="upd_warn">확인</b><div><?php echo update_h($check[1]); ?><div class="upd_sub"><?php echo update_h($check[2]); ?></div></div></div>
    <?php } ?>
    <?php if ($passed) { ?>
    <div class="upd_row"><b class="upd_ok">통과</b><div><details><summary><?php echo $failed || $warned ? '나머지 검사 ' . count($passed) . '개를 통과했습니다' : '서버 검사를 모두 통과했습니다'; ?></summary>
        <ul class="upd_passed"><?php foreach ($passed as $check) { ?><li><?php echo update_h($check[1]); ?> <span class="upd_sub"><?php echo update_h($check[2]); ?></span></li><?php } ?></ul></details></div></div>
    <?php } ?>
    <?php if (!$failed) { ?>
    <div class="upd_row"><b>파일</b><div><?php
        $parts = array();
        foreach (array('replace' => '바꿉니다', 'add' => '새로 만듭니다', 'delete' => '지웁니다') as $do => $word) {
            // 설정값을 옮기는 config.php 도 바뀌는 파일이다.
            $count = count($plan[$do]) + ($do === 'replace' ? count($review['configs']) : 0);
            if ($count) $parts[] = number_format($count) . '개를 ' . $word;
        }
        echo $parts ? implode(', ', $parts) : '바꿀 파일이 없습니다';
    ?></div></div>
    <div class="upd_row"><b>DB</b><div><?php
        if ($review['migrations'] === null) echo '확인하지 못했습니다 <span class="upd_sub"><a href="' . G5_ADMIN_URL . '/dbupgrade.php">DB업그레이드</a> 화면을 확인해 주세요</span>';
        elseif ($review['migrations']) echo count($review['migrations']) . '개를 바꿉니다 <span class="upd_sub">자동으로 되돌릴 수 없으므로 백업이 필요합니다</span>';
        else echo '바꾸지 않습니다';
    ?></div></div>
    <div class="upd_row"><b>테마</b><div>기본 테마만 올립니다 <span class="upd_sub"><?php echo $config['cf_theme'] && $config['cf_theme'] !== 'basic' ? '쓰는 테마(' . update_h($config['cf_theme']) . ')는 그대로 두므로, 올린 뒤 화면을 확인해야 합니다' : '다른 테마와 직접 넣은 플러그인은 건드리지 않습니다'; ?></span></div></div>
    <?php foreach ($release['notices'] as $notice) { ?>
    <div class="upd_row"><b>할 일</b><div><?php echo update_h($notice); ?></div></div>
    <?php } ?>
    <?php if ($release['server_settings']) { ?>
    <div class="upd_row"><b>설정</b><div>새 서버 설정 <?php echo update_h(implode(', ', $release['server_settings'])); ?></div></div>
    <?php } ?>
    <?php } ?>
</div>

<?php if (!$failed) { ?>
<form method="post" action="<?php echo $page_url; ?>" id="fstart" autocomplete="off">
<input type="hidden" name="token" value="<?php echo get_admin_token(); ?>">
<input type="hidden" name="action" value="start">
<input type="hidden" name="version" value="<?php echo $version; ?>">
<input type="hidden" name="plan" value="<?php echo update_plan_hash($review); ?>">
<h2>직접 고친 파일 <?php echo number_format(count($plan['choose']) + count($plan['keep'])); ?>개</h2>
<?php if (!$plan['choose'] && !$plan['keep']) { ?>
<p class="upd_note">설치한 뒤에 고친 파일이 없습니다.</p>
<?php } else { ?>
<div class="upd_list">
    <?php foreach ($plan['choose'] as $path) { ?>
    <?php if (isset($review['configs'][$path])) { ?>
    <div class="upd_file"><details><summary><b><?php echo update_h($path); ?></b> <span class="upd_sub">내 설정값 <?php echo count($review['configs'][$path]); ?>개를 새 파일로 옮깁니다</span></summary>
        <div class="upd_diff" tabindex="0"><?php foreach ($review['configs'][$path] as $name => $value) { ?><div><?php echo update_h($name . '  ' . $value); ?></div><?php } ?></div>
        <label><input type="radio" name="c<?php echo md5($path); ?>" value="new" checked><span>새 파일에 내 설정값 옮기기</span></label>
        <label><input type="radio" name="c<?php echo md5($path); ?>" value="mine"><span>내 파일 그대로 두기 <span class="upd_sub">새 버전의 수정이 이 파일에는 들어가지 않습니다</span></span></label></details></div>
    <?php } else { ?>
    <div class="upd_file"><details data-diff="<?php echo update_h($path); ?>"><summary><b><?php echo update_h($path); ?></b> <span class="upd_sub"><?php
        if (!isset($review['new'][$path])) echo '새 버전에서 없어진 파일입니다';
        elseif (!isset($review['old'][$path])) echo '직접 만든 파일과 이름이 같은 새 파일이 있습니다';
        else echo '새 버전에서도 바뀌었습니다';
        if (isset($review['config_errors'][$path])) echo '<br>설정값을 옮길 수 있는지 확인하지 못했습니다. ' . update_h($review['config_errors'][$path]);
    ?></span></summary><div class="upd_diffs" aria-live="polite"></div></details>
        <label><input type="radio" name="c<?php echo md5($path); ?>" value="new" required><span><?php echo isset($review['new'][$path]) ? '새 파일 쓰기' : '지우기'; ?> <span class="upd_sub">내가 고친 파일은 백업에 남습니다</span></span></label>
        <label><input type="radio" name="c<?php echo md5($path); ?>" value="mine"><span>내 파일 그대로 두기 <?php if (isset($review['new'][$path])) { ?><span class="upd_sub">새 버전의 수정이 이 파일에는 들어가지 않습니다</span><?php } ?></span></label></div>
    <?php } ?>
    <?php } ?>
    <?php if (count($plan['keep']) > 10) { ?>
    <div class="upd_file"><details><summary>그대로 두는 파일 <?php echo number_format(count($plan['keep'])); ?>개 <span class="upd_sub">새 버전에서 바뀌지 않았습니다</span></summary>
        <ul class="upd_names"><?php foreach ($plan['keep'] as $path) { ?><li><?php echo update_h($path); ?></li><?php } ?></ul></details></div>
    <?php } else { foreach ($plan['keep'] as $path) { ?>
    <div class="upd_file"><b><?php echo update_h($path); ?></b> <span class="upd_sub">새 버전에서 바뀌지 않아 그대로 둡니다</span></div>
    <?php } } ?>
</div>
<?php } ?>
<?php if ($plan['missing']) { ?>
<div class="upd_file"><details><summary>없어진 파일 <?php echo number_format(count($plan['missing'])); ?>개 <span class="upd_sub">다시 만들지 않습니다</span></summary>
    <ul class="upd_names"><?php foreach ($plan['missing'] as $path) { ?><li><?php echo update_h($path); ?></li><?php } ?></ul></details></div>
<?php } ?>
<h2>시작하기 전에</h2>
<div class="upd_start">
    <?php if ($review['migrations'] !== array()) { ?>
    <label><input type="checkbox" name="db_backup" value="1" required><span>호스팅의 백업 기능으로 DB를 백업했습니다</span></label>
    <?php } ?>
    <label for="upd_pass">최고관리자 비밀번호</label>
    <input type="password" name="pass" id="upd_pass" class="frm_input" autocomplete="current-password" required>
    <p class="upd_sub">업데이트하는 동안 방문자에게 점검 안내가 나옵니다.<?php if (defined('G5_USE_SHOP') && G5_USE_SHOP) { ?> 결제사의 가상계좌 입금 통보도 받지 못하므로 주문이 적은 시간에 해 주세요. 받지 못한 통보는 결제사가 나중에 다시 보냅니다.<?php if ($default['de_pg_service'] === 'nicepay') { ?> 나이스페이는 가맹점관리자의 가맹점정보에서 재전송 간격을 10분, 횟수를 10회로 정해 두세요.<?php } ?><?php } ?><br>관리자 화면이 열리지 않으면 <?php echo update_h((string) parse_url(G5_ADMIN_URL, PHP_URL_PATH)); ?>/update_run.php 에서 같은 비밀번호로 이어갑니다.</p>
</div>
<div class="btn_save">
    <p class="upd_msg">아직 사이트는 바뀌지 않았습니다.</p>
    <a href="<?php echo $page_url; ?>" class="btn">이전</a>
    <button type="submit" class="btn_submit"><?php echo $version; ?> 버전으로 업데이트</button>
</div>
</form>
<?php } else { ?>
<p class="upd_note">사이트는 바뀌지 않았습니다. 직접 올리는 방법은 <a href="<?php echo update_h($readme_url); ?>" target="_blank" rel="noopener">README</a>에 있습니다.</p>
<div class="btn_save">
    <a href="<?php echo $page_url; ?>" class="btn">이전</a>
    <a href="<?php echo $page_url . '?version=' . $version; ?>" class="btn">다시 확인하기</a>
</div>
<?php } ?>
<?php } ?>

<?php if ($review || $revert) { ?>
<script>
(function () {
    var form = document.getElementById('fstart');
    if (!form) return;
    form.addEventListener('submit', function () {
        var button = form.querySelector('.btn_submit');
        button.disabled = true;
        button.textContent = '시작하는 중';
    });
    window.addEventListener('pageshow', function (e) { if (e.persisted) location.reload(); });
}());
document.querySelectorAll('.upd details[data-diff]').forEach(function (el) {
    var box = el.querySelector('.upd_diffs');
    el.addEventListener('toggle', function () {
        if (!el.open || box.innerHTML) return;
        box.innerHTML = '<p>불러오는 중입니다.</p>';
        fetch('<?php echo $page_url . ($revert ? '?revert=1' : '?version=' . $version); ?>&diff=' + encodeURIComponent(el.getAttribute('data-diff')), {credentials: 'same-origin'})
            .then(function (res) { if (!res.ok) throw 0; return res.text(); })
            .then(function (html) { box.innerHTML = html; })
            .catch(function () { box.innerHTML = '<p>차이를 불러오지 못했습니다. 화면을 새로고침한 뒤 다시 열어 주세요.</p>'; });
    });
});
</script>
<?php } ?>
</div>

<?php
require_once './admin.tail.php';
