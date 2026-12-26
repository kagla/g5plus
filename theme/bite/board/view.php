<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가
// 넘겨 보는 게시판의 글이면 맨 위에 넘겨 보기 링크를 두고, 올린 영상을 첫 사진 자리에 넣는다. 나머지는 베이직 테마의 글보기와 같다.
if ($bo_table === get_site('home')['board']) {
    $bt_video = $bt_cover = -1;
    foreach ((array) $view['file'] as $i => $file) {
        if (!is_array($file) || empty($file['file'])) continue;
        if ($bt_video < 0 && preg_match('/\.(mp4|m4v|webm|mov)$/i', $file['file'])) $bt_video = $i;
        if ($bt_cover < 0 && preg_match('/\.(gif|jpe?g|png|webp)$/i', $file['file'])) $bt_cover = $i;
    }
    if ($bt_video >= 0) {
        $file = $view['file'][$bt_video];
        $poster = $bt_cover >= 0 ? ' poster="'.$view['file'][$bt_cover]['path'].'/'.$view['file'][$bt_cover]['file'].'"' : '';
        $view['file'][$bt_video]['view'] = '<!-- 영상 -->'; // 내려받는 파일 목록에는 넣지 않는다
        $view['file'][$bt_cover >= 0 ? $bt_cover : $bt_video]['view'] = '<video class="bt_video" src="'.$file['path'].'/'.$file['file'].'"'.$poster.' muted loop playsinline controls preload="metadata"></video>';
    }
    echo '<p class="bt_back"><a href="'.G5_URL.'/?b='.$view['wr_id'].'">'.get_site_icon('gallery-vertical').'넘겨 보기</a></p>';
}

include(G5_PATH.'/'.G5_THEME_DIR.'/'.G5_DEFAULT_THEME.'/board/view.php');
