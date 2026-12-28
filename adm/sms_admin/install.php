<?php
$sub_menu = "900000";
include_once("./_common.php");

auth_check_menu($auth, $sub_menu, 'r');

$g5['title'] = "SMS5 솔루션 설치";

$setup = (isset($_POST['setup']) && $_POST['setup']) ? 1 : 0;

// 설치하면 SMS 테이블을 모두 지우고 새로 만든다. 하나라도 있으면 이미 쓰고 있는 것으로 본다.
$installed = false;
foreach (array('config', 'book', 'book_group', 'form', 'form_group', 'history', 'write') as $name) {
    if (sql_query(" DESCRIBE {$g5['sms5_'.$name.'_table']} ", false)) $installed = true;
}

// 이미 쓰고 있으면 최고관리자가 비밀번호를 넣어야 다시 설치한다. 링크에 속아 눌러도 자료가 지워지지 않는다.
if ($installed) {
    if ($is_admin != 'super')
        alert('최고관리자만 접근 가능합니다.', G5_ADMIN_URL);

    if ($setup) {
        check_request_origin(G5_ADMIN_URL);

        $pass = isset($_POST['pass']) && is_string($_POST['pass']) ? trim($_POST['pass']) : '';
        $admin = get_admin('super');

        if ($pass === '' || !check_password($pass, $admin['mb_password']))
            alert('관리자 비밀번호가 일치하지 않습니다.', './install.php');
    }
}

include_once(G5_ADMIN_PATH.'/admin.head.php');

if ($installed && !$setup) {
?>
<form name="fsmsinstall" method="post" action="./install.php">
    <input type="hidden" name="setup" value="1">
    <div class="local_desc01 local_desc">
        <p>SMS가 이미 설치되어 있습니다. 다시 설치하면 휴대폰번호 목록, 이모티콘, 문자 전송 내역, 회신번호가 모두 지워지며 되돌릴 수 없습니다.</p>
    </div>
    <label for="pass">관리자 비밀번호<strong class="sound_only"> 필수</strong></label>
    <input type="password" name="pass" id="pass" required class="frm_input required" autocomplete="new-password">
    <input type="submit" value="모두 지우고 다시 설치" class="btn_submit">
</form>
<?php
    include_once(G5_ADMIN_PATH.'/admin.tail.php');
    exit;
}
?>

<div id="sms5_install">
    <ol>
        <li>SMS5 설치가 시작되었습니다.</li>
        <li id="sms5_job_01">전체 테이블 생성중</li>
        <li id="sms5_job_02">DB설정 중</li>
        <li id="sms5_job_03"></li>
    </ol>

    <p><button type="button" id="sms5_btn_next" disabled class="btn_frmline" onclick="location.href='config.php';">SMS 기본설정</button></p>

</div>
<?php
flush(); usleep(50000);

// 테이블 생성 ------------------------------------
$file = implode("", file("./sms5.sql"));
eval("\$file = \"$file\";");

$f = explode(";", $file);
for ($i=0; $i<count($f); $i++) {
    if (trim($f[$i]) == "") continue;
	$f[$i] = get_db_create_replace($f[$i]);
    sql_query($f[$i]) or die(mysqli_error());
}
// 테이블 생성 ------------------------------------

echo "<script>document.getElementById('sms5_job_01').innerHTML='전체 테이블 생성 완료';</script>";
flush(); usleep(50000);

//-------------------------------------------------------------------------------------------------
// config 테이블 설정
$sql = " insert into {$g5['sms5_book_group_table']} set bg_name='미분류'";
sql_query($sql) or die(mysqli_error() . "<p>" . $sql);

echo "<script>document.getElementById('sms5_job_02').innerHTML='DB설정 완료';</script>";
flush(); usleep(50000);
//-------------------------------------------------------------------------------------------------

echo "<script>document.getElementById('sms5_job_03').innerHTML='SMS 기본 설정 변경 후 사용하세요.';</script>";
flush(); usleep(50000);
?>

<script>document.getElementById('sms5_btn_next').disabled = false;</script>
<script>document.getElementById('sms5_btn_next').focus();</script>

<?php
include_once(G5_ADMIN_PATH.'/admin.tail.php');