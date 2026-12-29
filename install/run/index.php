<?php
// 설치 3단계. 주소가 /install/run/ 으로 보이게 한다. 상대 주소는 install 폴더를 기준으로 한다.
define('G5_INSTALL_STEP_DIR', true);
chdir('..');

// 입력한 정보 없이 주소만 열면 첫 화면으로 보낸다.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../');
    exit;
}

include './install_db.php';
