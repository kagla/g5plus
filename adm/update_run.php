<?php
/**
 * 버전 업데이트의 진행과 복구 화면. adm/update.php 에서 시작한 업데이트가 있을 때만 일한다.
 * 파일을 바꾸는 동안에는 common.php 가 오류를 낼 수 있어 읽지 않는다. 로그인 대신 임시 키로 확인한다.
 */
error_reporting(E_ALL);
ini_set('display_errors', '0');
@set_time_limit(60);
ignore_user_abort(true);

define('_GNUBOARD_', true);
define('G5_PATH', str_replace('\\', '/', dirname(__DIR__)));
define('G5_DATA_PATH', G5_PATH . '/data');
define('G5_DIR_PERMISSION', 0755);

header('Cache-Control: no-store');
header('X-Frame-Options: DENY');
header('X-Robots-Tag: noindex');
header('Referrer-Policy: same-origin');

require __DIR__ . '/../lib/update_run.lib.php';

// 주소창에 보이는 주소의 확장자. common.php 의 g5_use_clean_url() 과 같은 검사이다.
$ext = empty($_SERVER['G5_CLEAN_URL']) && empty($_SERVER['REDIRECT_G5_CLEAN_URL']) ? '.php' : '';

function run_json($state)
{
    header('Content-Type: application/json; charset=utf-8');
    $count = isset($state['actions']) ? count($state['actions']) : 0;
    echo json_encode(array('step' => $state['step'], 'pos' => $state['pos'], 'count' => $count, 'error' => $state['error'], 'touched' => $state['touched']), JSON_UNESCAPED_UNICODE);
    exit;
}

$is_post = $_SERVER['REQUEST_METHOD'] === 'POST';
$do = $is_post && isset($_POST['do']) && is_string($_POST['do']) ? $_POST['do'] : '';
$state = is_dir(G5_DATA_PATH . '/update') ? g5_update_run_load() : null;

if (!$state) {
    if ($do !== '' && $do !== 'login') {
        http_response_code(409);
        exit;
    }
    header('Location: ./update' . $ext . (is_file(G5_DATA_PATH . '/update/result.php') ? '?result=1' : ''));
    exit;
}
date_default_timezone_set($state['tz']);
if ($state['source'] !== '') define('G5_UPDATE_SOURCE', $state['source']);

$login_error = '';
if ($do === 'login') {
    $lock = g5_update_lock();
    $state = $lock ? g5_update_run_load() : null;
    if (!$state) {
        $login_error = '업데이트가 일하는 중입니다. 잠시 뒤에 다시 해 주세요.';
        $state = g5_update_run_load();
    } elseif ($state['locked_until'] > time()) {
        $login_error = '비밀번호를 여러 번 틀려 잠시 막았습니다. ' . ceil(($state['locked_until'] - time()) / 60) . '분 뒤에 다시 해 주세요.';
    } elseif (isset($_POST['pass']) && is_string($_POST['pass']) && password_verify(trim($_POST['pass']), $state['recover_hash'])) {
        $state['tries'] = 0;
        g5_update_new_key($state);
        g5_update_run_save($state);
        // 점검 화면이 이 관리자를 통과시키던 단계였으면 새 키로 바꾼다.
        if (in_array($state['step'], array('migrate', 'check'), true) || ($state['step'] === 'stopped' && $state['retry'] !== 'rollback')) g5_update_maintenance_on($state, $state['key_hash']);
        header('Location: ./update_run' . $ext);
        exit;
    } else {
        $state['tries']++;
        if ($state['tries'] >= 5) {
            $state['tries'] = 0;
            $state['locked_until'] = time() + 600;
        }
        g5_update_run_save($state);
        $login_error = '비밀번호가 맞지 않습니다.';
    }
    if ($lock) flock($lock, LOCK_UN);
} elseif ($do !== '') {
    if (!g5_update_post_ok($state)) {
        http_response_code(403);
        exit;
    }
    $lock = g5_update_lock();
    if (!$lock) {
        http_response_code(423); // 앞의 요청이 아직 일하고 있다.
        exit;
    }
    // 잠금을 얻는 사이에 앞의 요청이 끝났을 수 있으므로 상태를 다시 읽는다.
    $state = g5_update_run_load();
    if (!$state) {
        http_response_code(409);
        exit;
    }
    try {
        if ($do === 'step') $state = g5_update_run_step($state);
        elseif ($do === 'checked') $state = g5_update_run_checked($state, isset($_POST['ok']) && $_POST['ok'] === '1');
        elseif (in_array($do, array('retry', 'rollback', 'finish'), true)) $state = g5_update_run_resume($state, $do);
    } catch (Exception $e) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('message' => $e->getMessage()), JSON_UNESCAPED_UNICODE);
        exit;
    }
    run_json($state);
}

$key_ok = g5_update_key_ok($state);
$h = function ($text) { return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
$steps = array('download' => '새 버전 내려받기', 'backup' => '바뀔 파일 백업', 'maintenance' => '점검 안내 켜기', 'replace' => '파일 바꾸기', 'migrate' => 'DB 변경', 'check' => '마지막 확인');
$revert = !empty($state['revert']);
if ($revert) $steps = array_merge($steps, array('download' => '이전 파일 준비', 'backup' => '지금 파일 백업', 'migrate' => '이전 버전 열기'));
$words = $revert
    ? array('back' => '지금 버전으로 돌려놓기', 'stopped' => '되돌리기가 멈췄습니다', 'first' => '이전 버전의 첫 화면을 확인하지 못했습니다', 'silent' => '이전 버전이 응답하지 않습니다')
    : array('back' => '이전 파일로 되돌리기', 'stopped' => '업데이트가 멈췄습니다', 'first' => '새 버전의 첫 화면을 확인하지 못했습니다', 'silent' => '새 버전이 응답하지 않습니다');
?>
<!doctype html>
<html lang="ko" data-color="<?php echo $h($state['color']); ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="color-scheme" content="light dark">
<title>버전 업데이트</title>
<style>
:root {--bg:#fff;--text:#1b1b1b;--sub:#666;--line:#e4e4e4;--ink:#1b1b1b;--soft:#f6f6f6;--btn:#ebebeb;--btn-line:#d2d2d2;--primary:#1560d4;--ok:#1a7b39;--danger:#c81e1e}
@media (prefers-color-scheme:dark) {:root {--bg:#171717;--text:#f0f0f0;--sub:#ababab;--line:#333;--ink:#d6d6d6;--soft:#222;--btn:#333;--btn-line:#4a4a4a;--ok:#6fd391;--danger:#ff8f88}}
:root[data-color="light"] {color-scheme:light;--bg:#fff;--text:#1b1b1b;--sub:#666;--line:#e4e4e4;--ink:#1b1b1b;--soft:#f6f6f6;--btn:#ebebeb;--btn-line:#d2d2d2;--ok:#1a7b39;--danger:#c81e1e}
:root[data-color="dark"] {color-scheme:dark;--bg:#171717;--text:#f0f0f0;--sub:#ababab;--line:#333;--ink:#d6d6d6;--soft:#222;--btn:#333;--btn-line:#4a4a4a;--ok:#6fd391;--danger:#ff8f88}
* {box-sizing:border-box}
body {margin:0;background:var(--bg);color:var(--text);font:15px/1.6 'IBM Plex Sans KR', 'Malgun Gothic', 'Apple SD Gothic Neo', sans-serif;word-break:keep-all;overflow-wrap:anywhere}
main {max-width:640px;margin:0 auto;padding:40px 20px}
h1 {margin:0 0 20px;font-size:22px}
p {margin:0 0 12px}
ol {margin:0;padding:0;border-top:1px solid var(--ink);list-style:none}
li {display:flex;gap:14px;padding:12px 8px;border-bottom:1px solid var(--line)}
li b {flex:none;width:60px;color:var(--sub);font-weight:600}
li span {margin-left:auto;color:var(--sub);font-variant-numeric:tabular-nums}
li.now b, li.now {color:var(--text);font-weight:600}
li.done b {color:var(--ok)}
.sub {margin-top:16px;color:var(--sub);font-size:14px}
.box {margin:20px 0;padding:16px;background:var(--soft)}
.bad {color:var(--danger)}
label {display:block;margin-bottom:6px}
input {width:100%;max-width:280px;height:44px;padding:0 12px;border:1px solid var(--sub);border-radius:4px;background:var(--bg);color:var(--text);font-size:16px}
button {height:44px;margin:12px 6px 0 0;padding:0 18px;border:1px solid var(--btn-line);border-radius:4px;background:var(--btn);color:var(--text);font:inherit;cursor:pointer}
button.main {border-color:var(--primary);background:var(--primary);color:#fff;font-weight:600}
button:disabled {opacity:.5;cursor:default}
:focus-visible {outline:2px solid #2f80ff;outline-offset:2px}
[hidden] {display:none !important}
</style>
</head>
<body>
<main>
<?php if (!$key_ok) { ?>
<h1>끝나지 않은 <?php echo $revert ? '되돌리기' : '업데이트'; ?>가 있습니다</h1>
<p><?php echo $h($state['from']); ?>에서 <?php echo $h($state['to']); ?> 버전으로 <?php echo $revert ? '되돌리는' : '올리는'; ?> 중이었습니다. 이어가려면 처음 시작할 때 쓴 최고관리자 비밀번호를 넣어 주세요.</p>
<?php if ($login_error !== '') { ?><p class="bad" role="alert"><?php echo $h($login_error); ?></p><?php } ?>
<form method="post" action="./update_run<?php echo $ext; ?>">
    <input type="hidden" name="do" value="login">
    <label for="pass">최고관리자 비밀번호</label>
    <input type="password" name="pass" id="pass" autocomplete="current-password" required autofocus><br>
    <button type="submit" class="main">이어서 하기</button>
</form>
<?php } else { ?>
<h1 id="title"><?php echo $h($state['to']); ?> 버전으로 <?php echo $revert ? '되돌리는' : '업데이트하는'; ?> 중</h1>
<ol id="steps">
    <?php foreach ($steps as $id => $name) { ?><li data-step="<?php echo $id; ?>"><b>대기</b><?php echo $name; ?><span></span></li><?php } ?>
    <li data-step="rollback" hidden><b>대기</b><?php echo $words['back']; ?><span></span></li>
</ol>
<p class="sub" id="note">창을 닫으면 잠시 멈춥니다. 이 화면을 다시 열면 이어서 합니다.</p>
<div id="stopped" class="box" role="alert" hidden>
    <p id="stopped_error" class="bad"></p>
    <p id="stopped_note"></p>
    <button type="button" class="main" data-do="retry">다시 시도</button>
    <button type="button" data-do="rollback"><?php echo $words['back']; ?></button>
    <button type="button" data-do="finish">그대로 마치기</button>
    <p class="sub">쇼핑몰을 쓰면 끝난 뒤 가상계좌 입금 내역을 결제사 관리자 화면에서 확인해 주세요. 오래 멈춰 있으면 결제사가 입금 통보를 다시 보내지 않을 수 있습니다.</p>
</div>
<script>
(function () {
    var token = <?php echo json_encode(g5_update_form_token($_COOKIE[G5_UPDATE_COOKIE])); ?>;
    var order = ['download', 'backup', 'maintenance', 'replace', 'migrate', 'check'];
    var same = {recheck: 'replace', verify: 'replace'};
    var backup = <?php echo json_encode($state['backup']); ?>;
    var retry = <?php echo json_encode(array('step' => $state['step'], 'retry' => $state['retry'], 'can' => g5_update_can_rollback($state))); ?>;
    var words = <?php echo json_encode($words, JSON_UNESCAPED_UNICODE); ?>;
    var fails = 0;
    var doing = document.getElementById('title').textContent;
    var $ = function (id) { return document.getElementById(id); };

    function send(url, data) {
        data.token = token;
        return fetch(url, {method: 'POST', credentials: 'same-origin', cache: 'no-store', headers: {'Content-Type': 'application/x-www-form-urlencoded'}, body: new URLSearchParams(data).toString()});
    }

    function show(state) {
        var now = same[state.step] || state.step;
        var back = now === 'rollback';
        document.querySelectorAll('#steps li').forEach(function (li) {
            var id = li.getAttribute('data-step'), mark = '대기', text = '';
            if (id === 'rollback') li.hidden = !back;
            if (id === now) {
                mark = '진행 중';
                if (now === 'download' && state.pos) text = state.pos + '%';
                if (now === 'replace' && state.step === 'replace') text = state.pos + ' / ' + state.count;
                if (back) text = (state.count - state.pos) + ' / ' + state.count;
            } else if (!back && order.indexOf(id) < order.indexOf(now)) {
                mark = '완료';
            } else if (back) {
                mark = '멈춤';
            }
            li.className = mark === '진행 중' ? 'now' : (mark === '완료' ? 'done' : '');
            li.querySelector('b').textContent = mark;
            li.querySelector('span').textContent = text;
        });
    }

    function stop(title, error, note, buttons) {
        $('stopped').hidden = false;
        $('stopped_error').textContent = error;
        $('stopped_note').textContent = note;
        $('note').hidden = true;
        $('title').textContent = title;
        var now = document.querySelector('#steps li.now b');
        if (now) now.textContent = '멈춤';
        $('stopped').querySelectorAll('button').forEach(function (b) {
            b.hidden = buttons.indexOf(b.getAttribute('data-do')) < 0;
            b.disabled = false;
        });
    }

    function handle(state) {
        fails = 0;
        if (state.step === 'done' || state.step === 'reverted' || state.step === 'cancelled') {
            location.replace('./update<?php echo $ext; ?>?result=1');
        } else if (state.step === 'stopped') {
            location.replace('./update_run<?php echo $ext; ?>'); // 멈춘 이유와 할 수 있는 일을 다시 읽는다.
        } else {
            show(state);
            next(state);
        }
    }

    function answer(res) {
        if (res.status === 409) { location.replace('./update<?php echo $ext; ?>?result=1'); return; }
        if (res.status === 403) { location.replace('./update_run<?php echo $ext; ?>'); return; }
        if (res.status === 423) { setTimeout(function () { next({step: 'step'}); }, 1500); return; }
        if (!res.ok) throw new Error(res.status);
        return res.json().then(handle);
    }

    function broken() {
        fails++;
        if (fails < 4) { setTimeout(function () { next({step: 'step'}); }, 2000 * fails); return; }
        stop('서버가 응답하지 않습니다', '인터넷 연결을 확인한 뒤 다시 시도해 주세요. 계속되면 이 화면을 새로고침해 주세요.', '', ['retry']);
    }

    function next(state) {
        if (state.step === 'migrate') {
            send('./update_migrate.php', {}).then(answer).catch(function () {
                // 새 버전이나 DB 변경이 오류로 끝나 답이 없다. 서버에 적힌 상태를 다시 읽는다.
                send('./update_migrate.php', {failed: 1}).then(answer).catch(function () { location.replace('./update_run<?php echo $ext; ?>?broken=1'); });
            });
            return;
        }
        if (state.step === 'check') {
            fetch('../', {credentials: 'same-origin', cache: 'no-store', redirect: 'manual'}).then(function (res) {
                    if (res.type === 'opaqueredirect') return true;
                    // 오류를 화면에 보이는 서버는 PHP 오류가 나도 200 을 준다.
                    return res.text().then(function (body) { return res.status < 500 && !/(Fatal|Parse) error/.test(body); });
                })
                .then(function (ok) { return send('./update_run.php', {do: 'checked', ok: ok ? '1' : '0'}); }).then(answer).catch(broken);
            return;
        }
        send('./update_run.php', {do: 'step'}).then(answer).catch(broken);
    }

    $('stopped').addEventListener('click', function (e) {
        var what = e.target.getAttribute('data-do');
        if (!what) return;
        $('stopped').querySelectorAll('button').forEach(function (b) { b.disabled = true; });
        send('./update_run.php', {do: retry.step === 'stopped' ? what : (what === 'rollback' ? 'rollback' : 'step')}).then(function (res) {
            $('stopped').hidden = true;
            $('note').hidden = false;
            $('title').textContent = doing;
            return answer(res);
        }).catch(broken);
    });

    var state = {step: retry.step, pos: <?php echo (int) $state['pos']; ?>, count: <?php echo count($state['actions']); ?>};
    if (state.step === 'stopped') {
        var error = <?php echo json_encode($state['error'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG); ?>;
        show({step: retry.retry, pos: state.pos, count: state.count});
        if (retry.retry === 'check') {
            stop(words.first, error, '방문자에게는 점검 안내가 보이고 있습니다.', retry.can ? ['retry', 'rollback', 'finish'] : ['retry', 'finish']);
        } else {
            stop(words.stopped, error, '방문자에게는 점검 안내가 보이고 있습니다. ' + (retry.can ? '' : (retry.retry === 'rollback' ? '계속 안 되면 FTP로 data/update/' + backup + ' 파일을 내려받아 풀고, 그 안의 파일을 사이트에 덮어쓴 뒤 data/update/maintenance.php와 data/update/state.php를 지워 주세요.' : '이전 버전이 바뀐 DB에서 동작하는지 확인되지 않아 파일만 되돌릴 수 없습니다. 원인을 고친 뒤 다시 시도하거나, 백업해 둔 DB와 data/update/' + backup + '의 파일을 함께 복원해 주세요.')), retry.can && retry.retry !== 'rollback' ? ['retry', 'rollback'] : ['retry']);
        }
    } else if (location.search.indexOf('broken=1') > 0 && state.step === 'migrate') {
        show(state);
        stop(words.silent, '서버의 PHP 오류 기록을 확인해 주세요.', '방문자에게는 점검 안내가 보이고 있습니다.', retry.can ? ['retry', 'rollback'] : ['retry']);
    } else {
        show(state);
        next(state);
    }
}());
</script>
<?php } ?>
</main>
</body>
</html>
