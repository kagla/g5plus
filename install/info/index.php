<?php
// 설치 2단계. 주소가 /install/info/ 로 보이게 한다. 상대 주소는 install 폴더를 기준으로 한다.
define('G5_INSTALL_STEP_DIR', true);
chdir('..');
include './install_config.php';
