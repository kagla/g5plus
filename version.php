<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

define('G5_VERSION', '그누보드5');
define('G5_GNUBOARD_VER', '5.6.72');
// 이 프로그램의 이름과 버전. 위의 번호는 합쳐진 공식 그누보드5의 버전이다.
// G5_VERSION 은 .htaccess 의 주소 규칙을 찾는 표시로도 쓰므로 바꾸지 않는다.
define('G5_PRO_NAME', '그누5프로');
define('G5_PRO_VER', '0.17.0');
// 0.15.2까지 쓰던 이름. 이 이름을 쓰는 사용자 파일과 업데이트 되돌리기를 위해 남긴다.
define('G5_RESPONSIVE_NAME', G5_PRO_NAME);
define('G5_RESPONSIVE_VER', G5_PRO_VER);
// 그누보드5.4.5.5 버전과 영카트5.4.5.5.1 버전을 합쳐서 그누보드5.4.6 버전에서 시작함 (kagla-210617)
// G5_YOUNGCART_VER 이 상수를 사용하는 곳이 있으므로 주석 처리 해제함
// 그누보드5.4.6 이상 버전 부터는 영카트를 그누보드에 포함하여 배포하므로 영카트5의 버전은 의미가 없습니다.
define('G5_YOUNGCART_VER', '5.4.5.5.1');
