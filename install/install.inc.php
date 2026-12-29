<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

include_once('./install.function.php');

$data_path = '../'.G5_DATA_DIR;

// 이미 설치한 사이트에서는 설치 화면을 열지 않는다.
$dbconfig_file = $data_path.'/'.G5_DBCONFIG_FILE;
if (file_exists($dbconfig_file)) {
    install_page_head('이미 설치되어 있습니다');
?>
<h1>이미 설치되어 있습니다</h1>
<p class="ins_lead">이 사이트는 설치를 마쳤습니다.</p>
<div class="ins_card">
    <p>새로 설치하려면 <strong><?php echo G5_DATA_DIR.'/'.G5_DBCONFIG_FILE; ?></strong> 파일을 다른 곳으로 옮긴 뒤 이 화면을 다시 여세요. DB의 기존 자료는 지워지지 않습니다.</p>
</div>
<a class="ins_btn" href="../">사이트 보기</a>
<?php
    install_page_tail();
    exit;
}

// data 폴더에 파일을 저장할 수 있는가? $data_problem 이 비어 있으면 쓸 수 있다.
$data_problem = '';
if (!is_dir($data_path)) {
    $data_problem = 'common.php가 있는 곳에 '.G5_DATA_DIR.' 폴더를 만들고 권한을 707로 바꾸세요.';
} else if (strtoupper(substr(PHP_OS, 0, 3)) !== 'WIN') {
    if (substr(php_sapi_name(), 0, 3) == 'cgi') {
        if (!(is_readable($data_path) && is_executable($data_path))) {
            $data_problem = 'FTP 프로그램에서 '.G5_DATA_DIR.' 폴더의 권한을 705로 바꾸세요.';
        }
    } else if (!(is_readable($data_path) && is_writeable($data_path) && is_executable($data_path))) {
        $data_problem = 'FTP 프로그램에서 '.G5_DATA_DIR.' 폴더의 권한을 707로 바꾸세요.';
    }
}
