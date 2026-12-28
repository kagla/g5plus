/*
 * 비밀번호 칸 (input type="password") 의 눈 단추
 *
 * 누르면 적은 글자가 보이고, 다시 누르거나 폼을 보내면 가려진다.
 * 칸의 이름은 data-eye 에 적는다. 없으면 "비밀번호"
 */
jQuery(function($) {
    var svg = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
            + '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="2.8"/><path class="off" d="M4.5 4.5l15 15"/></svg>';

    function show(btn, on) {
        var $input = $(btn).siblings("input");
        $input.attr("type", on ? "text" : "password");
        $(btn).attr({"aria-pressed": on, "aria-label": ($input.attr("data-eye") || "비밀번호") + (on ? " 가리기" : " 보기")});
    }

    $("input[type=password]").each(function() {
        var focused = this === document.activeElement;

        // 글자를 보이는 동안 브라우저의 맞춤법 검사가 비밀번호를 읽지 않게 한다.
        $(this).attr({"spellcheck": "false", "autocapitalize": "off"}).wrap('<span class="pw_box"></span>');
        show($('<button type="button" class="btn_eye">' + svg + '</button>').insertAfter(this)[0], false);

        if (focused) this.focus();
    });

    $(document).on("mousedown", ".btn_eye", function(e) {
        e.preventDefault();   // 적던 자리와 휴대폰 자판을 그대로 둔다.
    }).on("click", ".btn_eye", function() {
        show(this, this.getAttribute("aria-pressed") !== "true");
    }).on("submit", "form", function() {
        $(this).find(".btn_eye").each(function() {
            show(this, false);
        });
    });
});
