$(function() {
    // 업종 테마이거나 넣어 둔 예시 자료가 있으면 무엇을 할지 고르는 창을 연다.
    // data-site 업종 테마, data-sample 예시 자료를 넣어 둔 테마의 이름, data-now 이미 쓰고 있는 테마
    function open_apply(button) {
        var theme = button.data("theme"), name = button.data("name"), is_site = !!button.data("site"), old = button.data("sample"), is_now = !!button.data("now");
        var row = function(key, title, text) {
            return $("<label>").append($("<input type=\"checkbox\" checked>").attr("name", key), $("<span>").append($("<b>").text(title), $("<small>").text(text)));
        };
        var form = $("<form>");

        if (old) form.append(row("remove", "\u2018" + old + "\u2019 예시 자료 빼기", "고치신 글과 상품, 댓글이나 주문이 달린 것은 남깁니다." + (is_site ? " 새 예시 자료나 메뉴를 넣으면 반드시 먼저 뺍니다." : "")));
        if (is_site) {
            form.append(row("sample", "예시 글과 상품 넣기", "첫 화면을 채우는 게시판, 글, 상품을 함께 만듭니다. 이미 있는 게시판과 상품은 건드리지 않고, 나중에 한 번에 뺄 수 있습니다."));
            form.append(row("menu", "메뉴를 이 테마의 메뉴로 바꾸기", "지금 메뉴는 따로 적어 두었다가 예시 자료를 뺄 때 되돌립니다."));
        }
        form.append("<p class=\"btns\"><button type=\"submit\" class=\"btn_submit btn\">" + (is_now ? "넣기" : "적용하기") + "</button> <button type=\"button\" class=\"btn_02 btn\">닫기</button></p>");

        var box = $("<div id=\"theme_apply\" role=\"dialog\" aria-modal=\"true\">").attr("aria-label", name).append($("<h2>").text(name + (is_now ? " 예시 자료 넣기" : " 테마 적용")), form);
        $("#theme_apply").remove();
        $("body").append(box);
        form.find("button").first().focus();
        form.find(".btn_02").on("click", function() { box.remove(); button.focus(); });
        box.on("keydown", function(event) { if (event.key === "Escape") { box.remove(); button.focus(); } });
        form.on("change", function() {
            // 예시 자료의 기록은 하나뿐이라 새로 넣을 때는 앞의 것을 꼭 뺀다.
            if (is_site && form.find("[name=sample]:checked, [name=menu]:checked").length) form.find("[name=remove]").prop("checked", true);
        });
        form.on("submit", function(event) {
            event.preventDefault();
            var data = {"theme": theme, "type": "site"};
            form.find("input:checked").each(function() { data[this.name] = 1; });
            form.find("button").prop("disabled", true).first().text("하는 중입니다");
            send(data);
        });
    }

    // 예시 자료를 넣고 빼는 요청. 한 일을 알려 주고 화면을 다시 연다.
    function send(data) {
        $.ajax({type: "POST", url: "./theme_update.php", data: data, cache: false, dataType: "text"}).done(function(text) {
            var result = null;
            try { result = JSON.parse(text); } catch (error) {}
            if (!result) alert(text || "처리하지 못했습니다.");
            else if (result.done.length) alert(result.done.join("\n"));
            document.location.reload();
        }).fail(function() {
            alert("처리하지 못했습니다. 잠시 뒤에 다시 해 주세요.");
            document.location.reload();
        });
    }

    $(".theme_sample_remove").on("click", function() {
        if(!confirm($(this).data("name")+" 테마의 예시 게시판, 글, 상품을 빼고 메뉴를 되돌리시겠습니까?\n\n고치신 글과 상품, 댓글이나 주문이 달린 것은 남깁니다."))
            return false;

        send({"type": "sample_remove"});
    });

    $(".theme_active").on("click", function() {
        var theme = $(this).data("theme");
        var name  = $(this).data("name");

        if($(this).data("site") || $(this).data("sample")) {
            open_apply($(this));
            return false;
        }

        if(!confirm(name+" 테마를 적용하시겠습니까?"))
            return false;

        $.ajax({
            type: "POST",
            url: "./theme_update.php",
            data: {
                "theme": theme
            },
            cache: false,
            async: false,
            success: function(data) {
                if(data) {
                    alert(data);
                    return false;
                }

                document.location.reload();
            }
        });
    });

    $(".theme_deactive").on("click", function() {
        var theme = $(this).data("theme");
        var name  = $(this).data("name");

        if(!confirm(name+" 테마 사용을 해제하시겠습니까?\n\n해제하시면 기본 테마로 표시합니다."))
            return false;

        $.ajax({
            type: "POST",
            url: "./theme_update.php",
            data: {
                "theme": theme,
                "type": "reset"
            },
            cache: false,
            async: false,
            success: function(data) {
                if(data) {
                    alert(data);
                    return false;
                }

                document.location.reload();
            }
        });
    });

    $(".theme_color_btn").on("click", function() {
        $.ajax({
            type: "POST",
            url: "./theme_update.php",
            data: {
                "color": $(this).data("color"),
                "type": "color"
            },
            cache: false,
            success: function(data) {
                if(data) {
                    alert(data);
                    return false;
                }

                document.location.reload();
            }
        });
    });

    $(".theme_preview").on("click", function() {
        var theme = $(this).data("theme");

        $("#theme_detail").remove();

        $.ajax({
            type: "POST",
            url: "./theme_detail.php",
            data: {
                "theme": theme
            },
            cache: false,
            async: false,
            success: function(data) {
                $("#theme_list").after(data);
            }
        });
    });
});