// 좁은 화면에서 돋보기 단추를 누르면 머리말 자리에 검색창을 연다. (모양은 default.css)
document.addEventListener("DOMContentLoaded", function() {
    var head = document.getElementById("hd_wrapper");
    var open_btn = head && head.querySelector(".hd_sch_open");
    var close_btn = head && head.querySelector(".hd_sch_close");
    var input = document.getElementById("sch_stx");
    if (!open_btn || !close_btn || !input) return;

    function toggle(open) {
        head.classList.toggle("is_sch", open);
        open_btn.setAttribute("aria-expanded", open ? "true" : "false");
        if (open) {
            input.focus();
            input.select();
        } else {
            open_btn.focus();
        }
    }

    open_btn.addEventListener("click", function() { toggle(true); });
    close_btn.addEventListener("click", function() { toggle(false); });
    head.addEventListener("keydown", function(e) {
        if (e.key === "Escape" && head.classList.contains("is_sch")) toggle(false);
    });
});
