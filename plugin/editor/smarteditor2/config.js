(function($){
    // 편집 화면을 글 보기와 같은 모양으로 만든다. 본문 모양은 테마의 css/editor_content.css 에 있다.
    function fit_content(app, content_class) {
        var doc = app.getWYSIWYGDocument();

        app.exec("ADD_CONVERTER", ["WYSIWYG_TO_IR", g5_editor_content.clean]);

        // 에디터가 넣은 본문 CSS 는 글꼴과 간격이 글 보기와 다르므로 사이트의 것으로 바꾼다.
        $(doc).find("link[href*='smart_editor2_in.css']").remove();
        g5_smarteditor_css.forEach(function(url) {
            var link = doc.createElement("link");
            link.rel = "stylesheet";
            link.href = url;
            link.onload = function() { app.exec("RESET_STYLE_STATUS"); }; // 도구 모음의 글자 크기를 바뀐 모양에 맞춘다
            doc.head.appendChild(link);
        });
        $(doc.body).addClass(content_class);

        function paint() {
            g5_editor_content.paint(doc);
        }

        paint();
        g5_editor_content.on_color(paint);
        // 글자색과 바탕색을 바꾸면 다크모드에서 읽히는지 다시 본다.
        new MutationObserver(function() {
            g5_editor_content.mark(doc);
        }).observe(doc.body, { childList: true, subtree: true, attributes: true, attributeFilter: ["style", "color", "bgcolor"] });
    }

    $(document).ready(function() {
        $(".smarteditor2").each( function(index){
            var get_id = $(this).attr("id"), content_class = $(this).data("content-class") || "ed_con";

            if( !get_id || $(this).prop("nodeName") != 'TEXTAREA' ) return true;

            nhn.husky.EZCreator.createInIFrame({
                oAppRef: oEditors,
                elPlaceHolder: get_id,
                sSkinURI: g5_editor_url+"/SmartEditor2Skin.html?ver=20270101",	
                htParams : {
                    bUseToolbar : true,				// 툴바 사용 여부 (true:사용/ false:사용하지 않음)
                    bUseVerticalResizer : true,		// 입력창 크기 조절바 사용 여부 (true:사용/ false:사용하지 않음)
                    bUseModeChanger : true,			// 모드 탭(Editor | HTML | TEXT) 사용 여부 (true:사용/ false:사용하지 않음)
                    bSkipXssFilter : true,		// client-side xss filter 무시 여부 (true:사용하지 않음 / 그외:사용)
                    //aAdditionalFontList : aAdditionalFontSet,		// 추가 글꼴 목록
                    fOnBeforeUnload : function(){
                        //alert("완료!");
                    }
                }, //boolean
                fOnAppLoad : function(){
                    fit_content(oEditors.getById[get_id], content_class);
                },
                fCreator: "createSEditor2"
            });
        });
    });
})(jQuery);