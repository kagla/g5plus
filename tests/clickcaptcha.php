<?php
// 한 번 누르는 캡챠의 문제와 답을 확인한다. (DB 없이 실행)
define('_GNUBOARD_', true);
define('G5_LIB_PATH', sys_get_temp_dir().'/g5_clickcaptcha_'.getmypid());
$allow = array(); // 저장소의 대답: true 허용, false 한도 초과, null 오류
$_SESSION = $_POST = array();
function get_session($name) { return isset($_SESSION[$name]) ? $_SESSION[$name] : ''; }
function set_session($name, $value) { $_SESSION[$name] = $value; }
function run_replace($tag, $value) { return $value; }
function g5_login_guard_address() { return '127.0.0.1'; }
function g5_abuse_rate_allow($scope) { global $allow; return isset($allow[$scope]) ? $allow[$scope] : null; }
mkdir(G5_LIB_PATH);
foreach (array('abuse_rate', 'login_guard') as $name) touch(G5_LIB_PATH.'/'.$name.'.lib.php');
require dirname(__DIR__).'/plugin/clickcaptcha/captcha.lib.php';

$fail = 0;
function check($ok, $name) { global $fail; if (!$ok) { $fail++; echo "실패: {$name}\n"; } }
function solve($quiz) { for ($i = 0; $i <= $quiz['max']; $i++) if (hash('sha256', $quiz['salt'].$i) === $quiz['hash']) return $quiz['id'].'.'.$i; }
function send($key) { $_POST['captcha_key'] = $key; return chk_captcha(); }

$key = solve(clickcaptcha_challenge());
check(send($key), '맞는 답');
check(!send($key), '같은 답을 다시 씀');
$quiz = clickcaptcha_challenge();
check(!send($quiz['id'].'.'.($quiz['max'] + 1)), '틀린 답');
check(!send(solve($quiz)), '틀린 문제에 다시 답함');
foreach (array('', '1', array('a'), null, $quiz['id'], $quiz['id'].'.', $quiz['id'].".1\n", str_repeat('0', 16).'.1') as $bad) check(send($bad) === false, '이상한 값');
$quiz = clickcaptcha_challenge();
$_SESSION['ss_clickcaptcha'][$quiz['id']]['expires'] = time() - 1;
check(!send(solve($quiz)), '시간이 지남');
$first = clickcaptcha_challenge();
for ($i = 0; $i < G5_CLICKCAPTCHA_KEEP; $i++) $last = clickcaptcha_challenge();
check(count($_SESSION['ss_clickcaptcha']) === G5_CLICKCAPTCHA_KEEP && !send(solve($first)) && send(solve($last)), '갖고 있는 문제 수');
check(clickcaptcha_max() === G5_CLICKCAPTCHA_MAX, '저장소 오류면 보통');
$allow = array('clickcaptcha' => false, 'clickcaptcha_many' => true);
check(clickcaptcha_max() === G5_CLICKCAPTCHA_MAX * 4, '많이 받으면 4배');
$allow['clickcaptcha_many'] = false;
check(clickcaptcha_max() === G5_CLICKCAPTCHA_MAX * 16, '더 받으면 16배');

foreach (glob(G5_LIB_PATH.'/*') as $file) unlink($file);
rmdir(G5_LIB_PATH);
echo $fail ? "실패 {$fail}건\n" : "통과\n";
exit($fail ? 1 : 0);
