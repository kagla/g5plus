// 에디터의 편집 화면을 글 보기와 같은 모양으로 만든다. CKEditor4 와 SmartEditor2 가 함께 쓴다.
// 편집 화면은 다른 문서(iframe)라서 사이트의 CSS 를 넣고, 색상(라이트·다크)과 강조색을 옮겨 적어야 한다.
var g5_editor_content = (function() {
    var root = document.documentElement;
    var painters = [];

    function is_dark() {
        return root.getAttribute("data-color") === "dark";
    }

    // 색상 문자열의 밝기 (0 ~ 1). 투명하거나 알 수 없으면 null
    function luminance(color) {
        var m = /rgba?\((\d+)[,\s]+(\d+)[,\s]+(\d+)(?:[,\s\/]+([\d.]+))?/.exec(color), rgb;

        if (!m || (m[4] !== undefined && parseFloat(m[4]) < 0.5)) return null;
        rgb = [m[1], m[2], m[3]].map(function(v) {
            v = v / 255;
            return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
        });
        return 0.2126 * rgb[0] + 0.7152 * rgb[1] + 0.0722 * rgb[2];
    }

    // 직접 지정한 어두운 글자색과 밝은 바탕색을 표시한다. 기준은 글 보기(color_mode.js)와 같다.
    function mark(doc) {
        var view = doc.defaultView, nodes;

        if (!view || !doc.body) return;
        nodes = Array.prototype.slice.call(doc.body.querySelectorAll("[style], font[color], [bgcolor]"));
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

    function paint(doc) {
        var html = doc && doc.documentElement;

        if (!html) return;
        html.classList.add("ed_frame");
        html.setAttribute("data-color", is_dark() ? "dark" : "light");
        if (root.getAttribute("data-accent")) html.setAttribute("data-accent", root.getAttribute("data-accent"));
        mark(doc);
    }

    new MutationObserver(function() {
        painters.forEach(function(painter) { painter(); });
    }).observe(root, { attributes: true, attributeFilter: ["data-color"] });

    return {
        paint: paint,
        mark: mark,
        // 표시해 둔 속성을 뺀다.
        clean: function(html) {
            return html.replace(/ data-cke-g5-(light|dark)="1"/g, "");
        },
        on_color: function(painter) {
            painters.push(painter);
        }
    };
})();
