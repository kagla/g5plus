// 쓰던 글 지키기
// form 에 data-draft(보관 이름)를 적으면 쓴 내용을 이 탭에만 보관했다가(sessionStorage), 등록하지 못하고 돌아왔을 때 되살린다.
// 비밀번호, 자동등록방지 숫자, 고른 파일은 보관하지 않는다. 탭을 닫으면 모두 지워진다.
var write_draft = (function($) {
    var PREFIX = "g5_draft_";
    var KEEP = 24 * 60 * 60 * 1000; // 하루가 지난 글은 되살리지 않는다.
    var FIELDS = /^(wr_(?!password)|qa_|ca_name$|notice$|html$|secret$|mail$)/;

    function load(key) {
        try {
            var draft = JSON.parse(sessionStorage.getItem(PREFIX + key));

            return draft && new Date().getTime() - draft.time < KEEP ? draft : null;
        } catch (e) {
            return null;
        }
    }

    function save(key, draft) {
        draft.time = new Date().getTime();
        try {
            sessionStorage.setItem(PREFIX + key, JSON.stringify(draft));
        } catch (e) {}
    }

    function remove(key) {
        try {
            sessionStorage.removeItem(PREFIX + key);
        } catch (e) {}
    }

    // 글이 저장되면 서버가 그 글의 uid 를 쿠키(g5_saved_uid)로 알려 준다. 저장된 글은 되살리지 않는다.
    function remove_saved() {
        var saved_uid = (document.cookie.match(/(?:^|; )g5_saved_uid=(\d+)/) || [])[1], i, name, draft;

        if (!saved_uid) return;

        try {
            for (i = sessionStorage.length - 1; i >= 0; i--) {
                name = sessionStorage.key(i);
                if (name.indexOf(PREFIX) !== 0) continue;

                draft = JSON.parse(sessionStorage.getItem(name));
                if (draft && draft.uid == saved_uid) sessionStorage.removeItem(name);
            }
        } catch (e) {}
    }

    // 에디터에 쓴 내용. 에디터를 쓰지 않거나 아직 열리지 않았으면 null 을 돌려준다.
    function get_editor_value(field) {
        var id = field.id;

        if (typeof oEditors != "undefined" && oEditors.getById && oEditors.getById[id] && oEditors.getById[id].getIR)
            return oEditors.getById[id].getIR();
        if (typeof CKEDITOR != "undefined" && CKEDITOR.instances[id] && CKEDITOR.instances[id].status == "ready")
            return CKEDITOR.instances[id].getData();
        if (window["ed_" + id] && window["ed_" + id].outputBodyHTML)
            return window["ed_" + id].outputBodyHTML();

        return null;
    }

    function get_fields(f) {
        return $(f).find("input, textarea, select").not("[type=hidden], [type=password], [type=file]").filter(function() {
            return FIELDS.test(this.name);
        });
    }

    function is_check(field) {
        return field.type == "checkbox" || field.type == "radio";
    }

    // [이름, 값, 골랐는지] 의 목록
    function read(f) {
        return get_fields(f).map(function() {
            var value = this.tagName == "TEXTAREA" ? get_editor_value(this) : null;

            return [[this.name, value === null ? this.value : value, is_check(this) ? this.checked : true]];
        }).get();
    }

    // 화면을 열었을 때의 값에서 바뀌었는지. 에디터는 열린 뒤 처음 읽은 내용과 비교한다.
    function is_changed(field) {
        var value, is_selected;

        if (is_check(field)) return field.checked != field.defaultChecked;

        if (field.tagName == "SELECT") {
            is_selected = $(field.options).filter(function() { return this.defaultSelected; }).length > 0;
            return is_selected ? !field.options[field.selectedIndex].defaultSelected : field.selectedIndex > 0;
        }

        value = field.tagName == "TEXTAREA" ? get_editor_value(field) : null;
        if (value === null) return field.value != field.defaultValue;

        if ($(field).data("first") === undefined) $(field).data("first", value);
        return value != $(field).data("first");
    }

    function write(f, values) {
        var $fields = get_fields(f);

        $.each(values, function(i, item) {
            $fields.filter(function() { return this.name == item[0]; }).each(function() {
                if (this.type == "radio") {
                    if (item[2] && this.value == item[1]) this.checked = true;
                } else if (this.type == "checkbox") {
                    this.value = item[1];
                    this.checked = item[2];
                } else {
                    this.value = item[1];
                }
            });
        });
    }

    function has_file(f) {
        return $(f).find("input[type=file]").filter(function() { return this.value; }).length > 0;
    }

    // 글쓰기 화면: 쓰는 동안 계속 보관한다.
    function watch(f) {
        var key = f.getAttribute("data-draft"), draft = load(key), last = null, is_dirty = false, is_stopped = false;

        if (draft) {
            write(f, draft.values);
            if (f.uid && draft.uid) f.uid.value = draft.uid;
            is_dirty = true;

            $('<p class="write_notice" role="status">등록하지 않은 글을 되살렸습니다.'+(draft.has_file ? ' 사진과 파일은 다시 골라 주세요.' : '')+' <button type="button">되돌리기</button></p>')
                .prependTo(f).find("button").on("click", function() {
                    is_stopped = true;
                    remove(key);
                    document.location.reload();
                });
        }

        function keep() {
            var values, now;

            // 하나가 바뀐 뒤에도 끝까지 확인해야 에디터의 처음 내용을 놓치지 않는다.
            get_fields(f).each(function() {
                if (is_changed(this)) is_dirty = true;
            });
            if (is_stopped || !is_dirty) return;

            values = read(f);
            now = JSON.stringify([values, has_file(f)]);
            if (now === last) return;

            last = now;
            save(key, { uid: f.uid ? f.uid.value : "", values: values, has_file: has_file(f) });
        }

        setInterval(keep, 500);
        $(f).on("submit", function() {
            is_dirty = true;
            keep();
        });
        $(window).on("pagehide", keep);
    }

    // 댓글: 등록을 누를 때 보관하고, 등록되지 않고 돌아오면 한 번만 되살린다. 등록되면 주소 끝에 #c_댓글번호가 붙는다.
    function watch_comment(f) {
        var key = f.getAttribute("data-draft"), draft = load(key);

        remove(key);
        if (draft && !/^#c_\d/.test(document.location.hash)) {
            if (draft.comment_id && document.getElementById((draft.w == "cu" ? "edit_" : "reply_") + draft.comment_id))
                comment_box(draft.comment_id, draft.w);
            write(f, draft.values);
        }

        $(f).on("submit", function() {
            save(key, { w: f.w.value, comment_id: f.comment_id.value, values: read(f) });
        });
    }

    remove_saved();

    return { watch: watch, watch_comment: watch_comment };
})(jQuery);
