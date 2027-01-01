<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

// add_stylesheet('css 구문', 출력순서); 숫자가 작을 수록 먼저 출력됨
add_stylesheet('<link rel="stylesheet" href="'.get_theme_url('board/style.css').'">', 0);
add_javascript('<script src="'.G5_JS_URL.'/write_draft.js"></script>', 0);
add_javascript('<script src="'.G5_JS_URL.'/photo_shrink.js"></script>', 0);

// 관리자는 게시판에 정한 크기보다 큰 파일도 올릴 수 있다.
$file_max_bytes = get_upload_max_bytes($is_admin ? 0 : $board['bo_upload_size']);
?>

<section id="bo_w">
    <h2 class="sound_only"><?php echo $g5['title'] ?></h2>

    <!-- 게시물 작성/수정 시작 { -->
    <form name="fwrite" id="fwrite" action="<?php echo $action_url ?>" onsubmit="return fwrite_submit(this);" method="post" enctype="multipart/form-data" autocomplete="off" style="max-width:<?php echo $width; ?>" data-draft="<?php echo get_draft_key($bo_table, $w, $wr_id) ?>" data-max-size="<?php echo $file_max_bytes ?>" data-image-ext="<?php echo $config['cf_image_extension'] ?>">
    <input type="hidden" name="uid" value="<?php echo get_uniqid(); ?>">
    <input type="hidden" name="w" value="<?php echo $w ?>">
    <input type="hidden" name="bo_table" value="<?php echo $bo_table ?>">
    <input type="hidden" name="wr_id" value="<?php echo $wr_id ?>">
    <input type="hidden" name="sca" value="<?php echo $sca ?>">
    <input type="hidden" name="sfl" value="<?php echo $sfl ?>">
    <input type="hidden" name="stx" value="<?php echo $stx ?>">
    <input type="hidden" name="spt" value="<?php echo $spt ?>">
    <input type="hidden" name="sst" value="<?php echo $sst ?>">
    <input type="hidden" name="sod" value="<?php echo $sod ?>">
    <input type="hidden" name="page" value="<?php echo $page ?>">
    <?php
    $option = '';
    $option_hidden = '';
    if ($is_notice || $is_html || $is_secret || $is_mail) { 
        $option = '';
        if ($is_notice) {
            $option .= PHP_EOL.'<li class="chk_box"><input type="checkbox" id="notice" name="notice"  class="selec_chk" value="1" '.$notice_checked.'>'.PHP_EOL.'<label for="notice"><span></span>공지</label></li>';
        }
        if ($is_html) {
            if ($is_dhtml_editor) {
                $option_hidden .= '<input type="hidden" value="html1" name="html">';
            } else {
                $option .= PHP_EOL.'<li class="chk_box"><input type="checkbox" id="html" name="html" onclick="html_auto_br(this);" class="selec_chk" value="'.$html_value.'" '.$html_checked.'>'.PHP_EOL.'<label for="html"><span></span>HTML</label></li>';
            }
        }
        if ($is_secret) {
            if ($is_admin || $is_secret==1) {
                $option .= PHP_EOL.'<li class="chk_box"><input type="checkbox" id="secret" name="secret"  class="selec_chk" value="secret" '.$secret_checked.'>'.PHP_EOL.'<label for="secret"><span></span>비밀글</label></li>';
            } else {
                $option_hidden .= '<input type="hidden" name="secret" value="secret">';
            }
        }
        if ($is_mail) {
            $option .= PHP_EOL.'<li class="chk_box"><input type="checkbox" id="mail" name="mail"  class="selec_chk" value="mail" '.$recv_email_checked.'>'.PHP_EOL.'<label for="mail"><span></span>답변 메일 받기</label></li>';
        }
    }
    echo $option_hidden;
    ?>

    <?php if ($is_category) {
        // 관리자는 공지 분류도 고를 수 있다. (get_category_option 과 같다)
        $categories = array_filter(array_map('trim', explode('|', $board['bo_category_list'].($is_admin ? '|공지' : ''))), 'strlen');
        if ($w === '' && !$ca_name) $ca_name = $sca; // 분류를 고른 목록에서 글쓰기를 누르면 그 분류로 시작한다
    ?>
    <fieldset class="bo_w_cate write_div">
        <legend class="sound_only">분류</legend>
        <span class="bo_w_lb" aria-hidden="true">분류</span>
        <?php foreach (array_values($categories) as $i => $category) { ?>
        <input type="radio" name="ca_name" value="<?php echo get_text($category) ?>" id="ca_name_<?php echo $i ?>" class="selec_chk" required<?php if ($category === trim($ca_name)) echo ' checked'; ?>>
        <label for="ca_name_<?php echo $i ?>"><?php echo get_text($category) ?></label>
        <?php } ?>
        <p id="ca_name_msg" role="alert" hidden>분류를 선택하세요.</p>
    </fieldset>
    <?php } ?>

    <?php if ($is_name || $is_password || $is_email || $is_homepage) { ?>
    <div class="bo_w_info write_div">
        <?php if ($is_name) { ?>
        <div>
            <label for="wr_name" class="bo_w_lb">이름<strong class="sound_only"> 필수</strong></label>
            <input type="text" name="wr_name" value="<?php echo $name ?>" id="wr_name" required class="frm_input full_input required">
        </div>
        <?php } ?>
        <?php if ($is_password) { ?>
        <div>
            <label for="wr_password" class="bo_w_lb">비밀번호<?php if ($password_required) { ?><strong class="sound_only"> 필수</strong><?php } ?></label>
            <input type="password" name="wr_password" id="wr_password" autocomplete="new-password" <?php echo $password_required ?> minlength="8" class="frm_input full_input <?php echo $password_required ?>" placeholder="8글자 이상">
        </div>
        <?php } ?>
        <?php if ($is_email) { ?>
        <div>
            <label for="wr_email" class="bo_w_lb">이메일<?php if ($email_required) { ?><strong class="sound_only"> 필수</strong><?php } ?></label>
            <input type="email" name="wr_email" value="<?php echo $email ?>" id="wr_email" maxlength="100" <?php echo $email_required ?> class="frm_input full_input email <?php echo $email_required ?>" placeholder="비밀번호 찾기용">
        </div>
        <?php } ?>
        <?php if ($is_homepage) { ?>
        <div>
            <label for="wr_homepage" class="bo_w_lb">홈페이지</label>
            <input type="text" name="wr_homepage" value="<?php echo $homepage ?>" id="wr_homepage" class="frm_input full_input">
        </div>
        <?php } ?>
    </div>
    <?php } ?>

    <div class="bo_w_tit write_div">
        <label for="wr_subject" class="bo_w_lb">제목<strong class="sound_only"> 필수</strong></label>
        <div id="autosave_wrapper">
            <?php if ($is_member) { // 임시 저장된 글 기능 ?>
            <script src="<?php echo G5_JS_URL; ?>/autosave.js"></script>
            <?php if($editor_content_js) echo $editor_content_js; ?>
            <button type="button" id="btn_autosave">임시 저장한 글 <span id="autosave_count"><?php echo $autosave_count; ?></span></button>
            <div id="autosave_pop">
                <strong class="sound_only">임시 저장한 글 목록</strong>
                <ul></ul>
                <button type="button" class="autosave_close">닫기</button>
            </div>
            <?php } ?>
            <input type="text" name="wr_subject" value="<?php echo $subject ?>" id="wr_subject" required class="frm_input full_input required" maxlength="255">
        </div>
    </div>

    <?php if (function_exists('print_site_write_fields')) print_site_write_fields(); // 업종 테마: 매물의 가격, 시공의 평수처럼 게시판마다 더 받는 칸 ?>

    <div class="write_div">
        <label for="wr_content" class="bo_w_lb">내용<strong class="sound_only"> 필수</strong></label>
        <div class="wr_content <?php echo $is_dhtml_editor ? $config['cf_editor'] : ''; ?>">
            <?php if($write_min || $write_max) { ?>
            <!-- 최소/최대 글자 수 사용 시 -->
            <p id="char_count_desc">이 게시판은 최소 <strong><?php echo $write_min; ?></strong>글자 이상, 최대 <strong><?php echo $write_max; ?></strong>글자 이하까지 글을 쓰실 수 있습니다.</p>
            <?php } ?>
            <?php echo $editor_html; // 에디터 사용시는 에디터로, 아니면 textarea 로 노출 ?>
            <?php if($write_min || $write_max) { ?>
            <!-- 최소/최대 글자 수 사용 시 -->
            <div id="char_count_wrap"><span id="char_count"></span>글자</div>
            <?php } ?>
        </div>
    </div>

    <?php if ($is_file && $file_count > 0) { ?>
    <div class="write_div">
        <span class="bo_w_lb">사진과 파일 <em>한 개에 <?php echo get_filesize($file_max_bytes) ?>까지, 큰 사진은 자동으로 줄입니다</em></span>
        <ul id="bo_w_file">
            <?php for ($i=0; $i<$file_count; $i++) {
                $old_file = ($w == 'u' && $file[$i]['file']) ? $file[$i] : null;
                $old_name = $old_file ? get_text(stripslashes($old_file['source'])) : '';
            ?>
            <li<?php if ($old_file) echo ' class="has_file"'; ?>>
                <div class="bo_w_pic">
                    <label for="bf_file_<?php echo $i+1 ?>"><i class="fa fa-plus" aria-hidden="true"></i>파일 고르기<span class="sound_only"> <?php echo $i+1 ?></span></label>
                    <input type="file" name="bf_file[]" id="bf_file_<?php echo $i+1 ?>" title="파일첨부 <?php echo $i+1 ?> : 용량 <?php echo $upload_max_filesize ?> 이하만 업로드 가능">
                    <span class="bo_w_thumb"><?php if ($old_file && $old_file['view']) { ?><img src="<?php echo $old_file['path'].'/'.$old_file['file'] ?>" alt=""><?php } ?></span>
                    <button type="button" class="bo_w_file_del" title="빼기"><i class="fa fa-times" aria-hidden="true"></i><span class="sound_only">파일 <?php echo $i+1 ?> 빼기</span></button>
                </div>
                <span class="bo_w_name"><?php echo $old_name ?></span>
                <?php if ($is_file_content) { ?>
                <input type="text" name="bf_content[]" value="<?php echo ($w == 'u') ? $file[$i]['bf_content'] : ''; ?>" title="파일 설명" class="full_input frm_input" placeholder="파일 설명">
                <?php } ?>
                <?php if ($old_file) { ?><input type="checkbox" name="bf_file_del[<?php echo $i; ?>]" value="1" hidden><?php } ?>
            </li>
            <?php } ?>
        </ul>
    </div>
    <?php } ?>

    <?php if ($is_link) { ?>
    <div class="write_div" id="bo_w_link">
        <?php for ($i=1; $i<=G5_LINK_COUNT; $i++) {
            $link = ($w == 'u') ? $write['wr_link'.$i] : '';
        ?>
        <div<?php if (!$link) echo ' hidden'; ?>>
            <label for="wr_link<?php echo $i ?>" class="bo_w_lb">관련 링크 <?php echo $i ?></label>
            <input type="text" name="wr_link<?php echo $i ?>" value="<?php echo $link ?>" id="wr_link<?php echo $i ?>" class="frm_input full_input" placeholder="https://">
        </div>
        <?php } ?>
        <button type="button" id="btn_add_link"><i class="fa fa-link" aria-hidden="true"></i> 관련 링크 추가</button>
    </div>
    <?php } ?>

    <?php if ($is_use_captcha) { //자동등록방지  ?>
    <div class="write_div">
        <?php echo $captcha_html ?>
    </div>
    <?php } ?>

    <div id="bo_w_btn">
        <?php if ($option) { ?>
        <ul class="bo_v_option">
        <?php echo $option ?>
        </ul>
        <?php } ?>
        <span id="autosave_time" role="status"></span>
        <a href="<?php echo get_pretty_url($bo_table); ?>" class="bo_btn line">취소</a>
        <button type="submit" id="btn_submit" accesskey="s" class="bo_btn"><?php echo $w == 'u' ? '수정 완료' : '글 등록'; ?></button>
    </div>
    </form>

    <script>
    write_draft.watch(document.getElementById("fwrite"));

    <?php if($write_min || $write_max) { ?>
    // 글자수 제한
    var char_min = parseInt(<?php echo $write_min; ?>); // 최소
    var char_max = parseInt(<?php echo $write_max; ?>); // 최대
    check_byte("wr_content", "char_count");

    $(function() {
        $("#wr_content").on("keyup", function() {
            check_byte("wr_content", "char_count");
        });
    });

    <?php } ?>
    function html_auto_br(obj)
    {
        if (obj.checked) {
            result = confirm("자동 줄바꿈을 하시겠습니까?\n\n자동 줄바꿈은 게시물 내용중 줄바뀐 곳을<br>태그로 변환하는 기능입니다.");
            if (result)
                obj.value = "html2";
            else
                obj.value = "html1";
        }
        else
            obj.value = "";
    }

    jQuery(function($){
        // 사진과 파일: 고른 파일을 미리 보여 주고, 빈 칸은 하나만 남긴다.
        var $files = $("#bo_w_file > li");

        function show_file_slots() {
            var has_empty = false;

            $files.each(function() {
                var is_empty = !$(this).hasClass("has_file");

                $(this).prop("hidden", is_empty && has_empty);
                if (is_empty) has_empty = true;
            });
        }

        $files.on("change", "input[type=file]", function() {
            var $li = $(this).closest("li"), file = this.files[0], $thumb = $li.find(".bo_w_thumb").empty();

            $li.toggleClass("has_file", !!file).find(".bo_w_name").text(file ? file.name : "");
            // 새 파일을 고르면 저장할 때 앞의 파일과 바뀌고, 고른 파일이 없으면 앞의 파일도 뺀다.
            $li.find("input[name^=bf_file_del]").prop("checked", !file);

            if (file && /^image\/(gif|jpeg|png|webp)$/.test(file.type)) {
                var url = URL.createObjectURL(file);
                $("<img alt=\"\">").on("load error", function() { URL.revokeObjectURL(url); }).attr("src", url).appendTo($thumb);
            }

            show_file_slots();
        });

        $files.on("click", ".bo_w_file_del", function() {
            var $input = $(this).closest("li").find("input[type=file]");

            $input.val("").trigger("change");
            $files.not("[hidden]").not(".has_file").find("input[type=file]").focus();
        });

        show_file_slots();

        // 관련 링크: 누를 때마다 입력칸을 하나씩 연다. 되살린 글에 링크가 있으면 그 칸도 연다.
        $("#bo_w_link input").filter(function() { return this.value; }).parent().prop("hidden", false);
        $("#btn_add_link").on("click", function() {
            var $hidden = $("#bo_w_link > div[hidden]");

            $hidden.first().prop("hidden", false).find("input").focus();
            $(this).prop("hidden", $hidden.length < 2);
        }).prop("hidden", !$("#bo_w_link > div[hidden]").length);
    });

    // 분류의 라디오 단추는 화면에서 숨겨 두어 브라우저의 안내 말풍선이 보이지 않는다. 그래서 안내를 직접 보여준다.
    $("#fwrite input[name=ca_name]").on("invalid", function() {
        $("#ca_name_msg").prop("hidden", false);
        this.parentNode.scrollIntoView({block: "center"});
    }).on("change", function() {
        $("#ca_name_msg").prop("hidden", true);
    });

    function fwrite_submit(f)
    {
        <?php echo $editor_js; // 에디터 사용시 자바스크립트에서 내용을 폼필드로 넣어주며 내용이 입력되었는지 검사함   ?>

        var subject = "";
        var content = "";
        $.ajax({
            url: g5_bbs_url+"/ajax.filter.php",
            type: "POST",
            data: {
                "subject": f.wr_subject.value,
                "content": f.wr_content.value
            },
            dataType: "json",
            async: false,
            cache: false,
            success: function(data, textStatus) {
                subject = data.subject;
                content = data.content;
            }
        });

        if (subject) {
            alert("제목에 금지단어('"+subject+"')가 포함되어있습니다");
            f.wr_subject.focus();
            return false;
        }

        if (content) {
            alert("내용에 금지단어('"+content+"')가 포함되어있습니다");
            if (typeof(ed_wr_content) != "undefined")
                ed_wr_content.returnFalse();
            else
                f.wr_content.focus();
            return false;
        }

        if (document.getElementById("char_count")) {
            if (char_min > 0 || char_max > 0) {
                var cnt = parseInt(check_byte("wr_content", "char_count"));
                if (char_min > 0 && char_min > cnt) {
                    alert("내용은 "+char_min+"글자 이상 쓰셔야 합니다.");
                    return false;
                }
                else if (char_max > 0 && char_max < cnt) {
                    alert("내용은 "+char_max+"글자 이하로 쓰셔야 합니다.");
                    return false;
                }
            }
        }

        <?php echo $captcha_js; // 캡챠 사용시 자바스크립트에서 입력된 캡챠를 검사함  ?>

        document.getElementById("btn_submit").disabled = "disabled";

        return true;
    }
    </script>
</section>
<!-- } 게시물 작성/수정 끝 -->