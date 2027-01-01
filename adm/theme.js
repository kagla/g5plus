$(function() {
    $(".theme_active").on("click", function() {
        var theme = $(this).data("theme");
        var name  = $(this).data("name");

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

    // 미리보기 띠의 [테마 적용]으로 왔으면 그 테마의 적용 단추를 누른 것과 같게 한다.
    if (location.hash === "#preview_apply") {
        var preview = $("#theme_preview_on").data("theme");

        history.replaceState(null, "", location.pathname);
        $(".theme_active").filter(function() {
            return $(this).data("theme") === preview;
        }).trigger("click");
    }
});