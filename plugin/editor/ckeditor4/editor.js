// CKEditor 4 를 그누보드에 맞춘다: 사진 여러 장 올리기, 다크모드, 좁은 화면 도구 모음
var g5_ckeditor4 = (function() {
    var options = window.g5_ckeditor4_options;
    var root = document.documentElement;
    var uploading = {};

    CKEDITOR.disableAutoInline = true;

    function size_text(bytes) {
        return Math.round(bytes / 104857.6) / 10 + "MB";
    }

    /* 사진 올리기 */

    function send(file) {
        var form = new FormData();

        form.append("upload", file, file.name);
        return fetch(options.upload_url, { method: "POST", body: form, credentials: "same-origin" }).then(function(response) {
            return response.json().catch(function() {
                throw new Error("서버가 사진을 받지 못했습니다. (HTTP " + response.status + ")");
            });
        }, function() {
            throw new Error("서버에 연결하지 못했습니다.");
        }).then(function(data) {
            if (!data || !data.uploaded) throw new Error(data && data.error ? data.error.message : "사진을 올리지 못했습니다.");
            return data;
        });
    }

    function insert(editor, data, name) {
        var p = new CKEDITOR.dom.element("p", editor.document), img = new CKEDITOR.dom.element("img", editor.document);

        img.setAttributes({ src: data.url, "data-cke-saved-src": data.url, alt: name });
        p.append(img);
        editor.insertElement(p);
    }

    // 고른 차례대로 한 장씩 올려 커서 자리에 넣는다.
    function upload(editor, files) {
        var failed = [], done = 0, notice, chain = Promise.resolve();

        uploading[editor.name] = (uploading[editor.name] || 0) + 1;
        notice = editor.showNotification("사진을 올리는 중입니다.", "progress", 0);

        files.forEach(function(file) {
            chain = chain.then(function() {
                if (options.max_size && file.size > options.max_size)
                    throw new Error(size_text(file.size) + "라서 올릴 수 없습니다. 한 장에 " + size_text(options.max_size) + "까지 됩니다.");
                return send(file);
            }).then(function(data) {
                insert(editor, data, file.name);
            }).catch(function(error) {
                failed.push(CKEDITOR.tools.htmlEncode(file.name + ": " + error.message));
            }).then(function() {
                done++;
                notice.update({ message: "사진 " + files.length + "장 중 " + done + "장을 올렸습니다.", progress: done / files.length });
            });
        });

        chain.then(function() {
            uploading[editor.name]--;
            notice.hide();
            if (failed.length) editor.showNotification("올리지 못한 사진이 있습니다.<br>" + failed.join("<br>"), "warning", 0);
        });
    }

    function choose(editor) {
        var input = document.createElement("input");

        input.type = "file";
        input.accept = "image/jpeg,image/png,image/gif,image/webp";
        input.multiple = true;
        input.className = "g5_ckeditor4_file";
        input.style.display = "none";
        input.addEventListener("change", function() {
            var files = Array.prototype.slice.call(input.files);

            input.remove();
            if (files.length) upload(editor, files);
        });
        // 고르지 않고 닫으면 남아 있으므로 앞의 것을 치우고 새로 넣는다.
        Array.prototype.forEach.call(document.querySelectorAll(".g5_ckeditor4_file"), function(old) { old.remove(); });
        document.body.appendChild(input);
        input.click();
    }

    CKEDITOR.plugins.add("g5photo", {
        init: function(editor) {
            editor.addCommand("g5photo", { exec: choose, async: true });
            editor.ui.addButton("G5Photo", { label: "사진 올리기", command: "g5photo" });
        }
    });

    /* 다크모드 */

    function is_dark() {
        return root.getAttribute("data-color") === "dark";
    }

    function luminance(color) {
        var m = /rgba?\((\d+)[,\s]+(\d+)[,\s]+(\d+)(?:[,\s\/]+([\d.]+))?/.exec(color), rgb;

        if (!m || (m[4] !== undefined && parseFloat(m[4]) < 0.5)) return null;
        rgb = [m[1], m[2], m[3]].map(function(v) {
            v = v / 255;
            return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
        });
        return 0.2126 * rgb[0] + 0.7152 * rgb[1] + 0.0722 * rgb[2];
    }

    // 직접 지정한 어두운 글자색과 밝은 바탕색을 표시한다. 글 보기 화면과 같은 기준이고(color_mode.js),
    // data-cke- 로 시작하는 속성은 CKEditor 가 저장할 때 빼므로 글에는 남지 않는다.
    function mark(editor) {
        var body = editor.mode !== "source" && editor.document ? editor.document.$.body : null, nodes, view;

        if (!body) return;
        view = body.ownerDocument.defaultView;
        nodes = Array.prototype.slice.call(body.querySelectorAll("[style], font[color], [bgcolor]"));
        nodes.forEach(function(el) {
            el.removeAttribute("data-cke-g5-light");
            el.removeAttribute("data-cke-g5-dark");
        });
        if (!is_dark()) return;
        nodes.forEach(function(el) {
            var value = el.style.backgroundColor || el.getAttribute("bgcolor") ? luminance(view.getComputedStyle(el).backgroundColor) : null;
            if (value !== null && value > 0.35) el.setAttribute("data-cke-g5-light", "1");
        });
        nodes.forEach(function(el) {
            var value = el.style.color || el.getAttribute("color") ? luminance(view.getComputedStyle(el).color) : null;
            if (value !== null && value < 0.18 && !el.closest("[data-cke-g5-light]")) el.setAttribute("data-cke-g5-dark", "1");
        });
    }

    // 에디터 안은 다른 문서라 화면의 색 변수를 옮겨 적는다. 변수가 없는 테마에서는 CSS 에 적은 색을 쓴다.
    function copy_colors(doc) {
        var colors = getComputedStyle(root);

        doc.documentElement.setAttribute("data-color", is_dark() ? "dark" : "light");
        ["--surface", "--surface-2", "--surface-3", "--text", "--link"].forEach(function(name) {
            var value = colors.getPropertyValue(name).trim();

            if (value) doc.documentElement.style.setProperty(name, value);
            else doc.documentElement.style.removeProperty(name);
        });
    }

    function paint(editor) {
        if (editor.mode === "source" || !editor.document || !editor.document.$.documentElement) return;
        copy_colors(editor.document.$);
        mark(editor);
    }

    // 글자 크기와 색을 고르는 상자는 저마다 iframe 이라 색을 따로 넣어야 한다.
    function paint_panels() {
        Array.prototype.forEach.call(document.querySelectorAll("iframe.cke_panel_frame"), function(frame) {
            var doc = frame.contentDocument, link;

            if (!doc || !doc.head) return;
            copy_colors(doc);
            if (doc.getElementById("g5_panel_css")) return;
            link = doc.createElement("link");
            link.id = "g5_panel_css";
            link.rel = "stylesheet";
            link.href = options.panel_css;
            doc.head.appendChild(link);
        });
    }

    new MutationObserver(function() {
        CKEDITOR.tools.object.values(CKEDITOR.instances).forEach(paint);
        paint_panels();
    }).observe(root, { attributes: true, attributeFilter: ["data-color"] });

    /* 에디터 */

    function get_config() {
        var is_narrow = window.matchMedia("(max-width: 640px)").matches;

        return {
            customConfig: "",
            stylesSet: false,
            versionCheck: false,
            language: "ko",
            height: is_narrow ? 260 : 320,
            resize_minWidth: 0,
            contentsCss: options.content_css,
            extraPlugins: "g5photo",
            removePlugins: "about,bidi,copyformatting,div,elementspath,exportpdf,forms,language,newpage,pagebreak,preview,print,save,scayt,showblocks,smiley,stylescombo,templates",
            removeDialogTabs: "image:advanced;link:advanced;iframe:advanced;table:advanced",
            uploadUrl: options.upload_url,
            clipboard_handleImages: false, // 끌어다 놓거나 붙여 넣은 사진은 uploadimage 가 올린다
            image_previewText: " ",
            entities: false,
            disableNativeSpellChecker: false,
            // 다른 에디터로 쓴 글을 고칠 때 모양이 사라지지 않게 스크립트만 막는다. 글을 보여 줄 때는 서버가 다시 거른다.
            allowedContent: { $1: { elements: CKEDITOR.dtd, attributes: true, styles: true, classes: true } },
            disallowedContent: "script; style; noscript; object; embed; applet; meta; base; link; *[on*]",
            format_tags: "p;h2;h3;h4;pre",
            fontSize_sizes: "12/12px;14/14px;16/16px;18/18px;20/20px;24/24px;28/28px;36/36px",
            colorButton_colors: "000000,434343,666666,999999,CCCCCC,FFFFFF,B91C1C,EA580C,CA8A04,15803D,0369A1,4338CA,7E22CE,BE185D",
            toolbar: is_narrow ? [
                ["G5Photo", "Bold", "Underline", "TextColor"],
                ["JustifyLeft", "JustifyCenter"],
                ["Link", "Maximize"],
                ["FontSize"]
            ] : [
                ["Format", "FontSize"],
                ["Bold", "Italic", "Underline", "Strike", "TextColor", "BGColor", "RemoveFormat"],
                ["JustifyLeft", "JustifyCenter", "JustifyRight"],
                ["NumberedList", "BulletedList", "Blockquote"],
                ["G5Photo", "Link", "Unlink", "Table", "HorizontalRule", "Iframe"],
                ["Undo", "Redo"],
                ["Source", "Maximize"]
            ]
        };
    }

    function is_uploading(id) {
        var editor = CKEDITOR.instances[id];

        if (uploading[id] > 0) return true;
        // 끌어다 놓거나 붙여 넣은 사진
        return !!editor.uploadRepository && editor.uploadRepository.loaders.some(function(loader) {
            return loader.status === "loading" || loader.status === "uploading";
        });
    }

    function create(id) {
        var editor = CKEDITOR.replace(id, get_config()), timer;

        if (!editor) return;
        // 처음 열 때, 내용을 새로 넣을 때, 소스 보기에서 돌아올 때
        ["contentDom", "dataReady", "mode", "instanceReady"].forEach(function(name) {
            editor.on(name, function() { paint(editor); });
        });
        editor.on("panelShow", function() { paint_panels(); setTimeout(paint_panels, 100); });
        editor.on("change", function() {
            clearTimeout(timer);
            timer = setTimeout(function() { mark(editor); }, 200);
        });
    }

    return {
        create: create,
        // 쓴 내용을 textarea 로 옮긴다. 사진을 올리는 중이면 false
        update: function(id) {
            if (!CKEDITOR.instances[id]) return true;
            if (is_uploading(id)) {
                alert("사진을 올리는 중입니다. 다 올린 뒤 다시 눌러 주십시오.");
                return false;
            }
            CKEDITOR.instances[id].updateElement();
            return true;
        },
        is_empty: function(id) {
            return document.getElementById(id).value.replace(/<(?!\/?(img|iframe|video|audio|table|hr)\b)[^>]*>|&nbsp;|\s/gi, "") === "";
        },
        focus: function(id) {
            (CKEDITOR.instances[id] || document.getElementById(id)).focus();
        }
    };
})();
