<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

$theme_config = array();

// 갤러리 이미지 수 등의 설정을 지정하시면 게시판관리에서 해당 값을
// 가져오기 기능을 통해 게시판 설정의 해당 필드에 바로 적용할 수 있습니다.
// 사용하지 않는 설정은 값을 비워두시면 됩니다.

// 테마에서 커뮤니티 지원여부 설정
// 커뮤니티 사용없이 쇼핑몰이 초기화면이라면 false로 설정
// false 설정이면 게시판 head, tail 은 쇼핑몰의 그것이 적용됨
if(! defined('G5_COMMUNITY_USE')) define('G5_COMMUNITY_USE', true);

// 글꼴을 불러오는 css 주소. 글꼴 이름은 css/theme.css 의 --font 에 있다.
if(! defined('G5_THEME_FONT_URL')) define('G5_THEME_FONT_URL', 'https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.9/dist/web/variable/pretendardvariable-dynamic-subset.min.css');

// 관리자화면 > 환경설정 > 테마설정에서 고를 수 있는 강조색. 맨 위의 색이 기본값이다.
// 실제 색은 css/color.css 의 html[data-accent="이름"] 에 있다. 색을 더하려면 두 곳에 같은 이름으로 추가한다.
$theme_colors = array(
    'red'    => array('빨강', '#c4203a', '#ee3f58'),
    'blue'   => array('파랑', '#1560d4', '#2f80ff'),
    'green'  => array('초록', '#0f7a3d', '#1fae59'),
    'violet' => array('보라', '#6a35c9', '#8b5cf6'),
    'orange' => array('주황', '#b83a05', '#ff6a13'),
    'navy'   => array('남색과 노랑', '#1f3a8a', '#ffc21a'),
);

// 갤러리 이미지 수 등의 설정을 지정하시면 게시판관리에서 해당 값을
// 가져오기 기능을 통해 게시판 설정의 해당 필드에 바로 적용할 수 있습니다.
// 사용하지 않는 설정은 값을 비워두시면 됩니다.
$theme_config = array(
    'bo_gallery_cols'               => 4,       // 갤러리 이미지 수
    'bo_gallery_width'              => 215,     // 갤러리 이미지 폭
    'bo_gallery_height'             => 215,     // 갤러리 이미지 높이
    'bo_image_width'                => 900,     // 게시판 뷰 이미지 폭
    'de_type1_list_use'             => 1,       // 히트상품 출력
    'de_type1_list_skin'            => 'main.10.php', // 히트상품 출력 형태
    'de_type1_list_mod'             => 5,       // 히트상품 출력 1줄당 이미지 수
    'de_type1_list_row'             => 2,       // 히트상품 출력 출력 줄 수
    'de_type1_img_width'            => 160,     // 히트상품 이미지 폭
    'de_type1_img_height'           => 160,     // 히트상품 이미지 높이
    'de_type2_list_use'             => 1,       // 추천상품 출력
    'de_type2_list_skin'            => 'main.20.php', // 추천상품 출력 형태
    'de_type2_list_mod'             => 4,       // 추천상품 출력 1줄당 이미지 수
    'de_type2_list_row'             => 2,       // 추천상품 출력 출력 줄 수
    'de_type2_img_width'            => 215,     // 추천상품 이미지 폭
    'de_type2_img_height'           => 215,     // 추천상품 이미지 높이
    'de_type3_list_use'             => 1,       // 최신상품 출력
    'de_type3_list_skin'            => 'main.40.php', // 최신상품 출력 형태
    'de_type3_list_mod'             => 4,       // 최신상품 출력 1줄당 이미지 수
    'de_type3_list_row'             => 1,       // 최신상품 출력 출력 줄 수
    'de_type3_img_width'            => 215,     // 최신상품 이미지 폭
    'de_type3_img_height'           => 215,     // 최신상품 이미지 높이
    'de_type4_list_use'             => 1,       // 인기상품 출력
    'de_type4_list_skin'            => 'main.50.php', // 인기상품 출력 형태
    'de_type4_list_mod'             => 5,       // 인기상품 출력 1줄당 이미지 수
    'de_type4_list_row'             => 1,       // 인기상품 출력 출력 줄 수
    'de_type4_img_width'            => 215,     // 인기상품 이미지 폭
    'de_type4_img_height'           => 215,     // 인기상품 이미지 높이
    'de_type5_list_use'             => 1,       // 할인상품 출력
    'de_type5_list_skin'            => 'main.30.php', // 할인상품 출력 형태
    'de_type5_list_mod'             => 4,       // 할인상품 출력 1줄당 이미지 수
    'de_type5_list_row'             => 1,       // 할인상품 출력 출력 줄 수
    'de_type5_img_width'            => 215,     // 할인상품 이미지 폭
    'de_type5_img_height'           => 215,     // 할인상품 이미지 높이
    'de_rel_list_use'               => 1,       // 관련상품 출력
    'de_rel_list_skin'              => 'relation.10.php',  // 관련상품 출력 형태
    'de_rel_list_mod'               => 5,       // 관련상품 1줄당 이미지 수
    'de_rel_img_width'              => 215,     // 관련상품 이미지 폭
    'de_rel_img_height'             => 215,     // 관련상품 이미지 높이
    'de_search_list_skin'           => 'list.10.php',  // 검색상품 출력 형태
    'de_search_list_mod'            => 5,       // 검색상품 1줄당 이미지 수
    'de_search_list_row'            => 5,       // 검색상품 출력 줄 수
    'de_search_img_width'           => 225,     // 검색상품 이미지 폭
    'de_search_img_height'          => 225,     // 검색상품 이미지 높이
    'de_mimg_width'                 => 400,     // 상품상세 이미지 Width
    'de_mimg_height'                => 400,     // 상품상세 이미지 Height
    'ca_skin'                       => 'list.10.php',  // 분류 리스트 스킨
    'ca_img_width'                  => 225,     // 분류 리스트 이미지 폭
    'ca_img_height'                 => 225,     // 분류 리스트 이미지 높이
    'ca_list_mod'                   => 5,       // 분류 리스트 1줄당 이미지 수
    'ca_list_row'                   => 5,       // 분류 리스트 이미지 줄 수
    'ev_skin'                       => 'list.10.php',  // 이벤트 출력 형태
    'ev_img_width'                  => 225,     // 이벤트 리스트 이미지 폭
    'ev_img_height'                 => 225,     // 이벤트 리스트 이미지 높이
    'ev_list_mod'                   => 5,       // 이벤트 리스트 1줄당 이미지 수
    'ev_list_row'                   => 5,       // 이벤트 리스트 이미지 줄 수
);