// 카페 테마 첫 화면의 움직임: 온도가 올라가면 바탕색, 숫자, 잔이 함께 바뀐다. 값은 biz/motion.js 가 준다.
(function(m) {
    var box = document.querySelector(".cf_heat");
    if (!box) return;

    var cups = [].slice.call(box.querySelectorAll("figure")), lines = [].slice.call(box.querySelectorAll(".info li"));
    var number = box.querySelector(".num b"), last = cups.length - 1;
    var heats = cups.map(function(cup) { return +cup.getAttribute("data-heat"); });
    var colors = cups.map(function(cup) { return cup.getAttribute("data-color").match(/[0-9a-f]{2}/gi).map(function(x) { return parseInt(x, 16); }); });

    m.scene(box, function(p) {
        // 한 잔에서 잠시 머물렀다가 다음 잔으로 넘어간다.
        var at = m.clamp(p * (last + 0.5) - 0.12, 0, last), i = Math.min(last - 1, Math.floor(at)), now = i + m.ease(at - i, 0.2, 0.85), t = now - i;
        var color = colors[i].map(function(c, k) { return Math.round(m.mix(c, colors[i + 1][k], t)); });
        var heat = m.mix(heats[i], heats[i + 1], t);

        box.style.setProperty("--heat", "rgb(" + color.join(",") + ")");
        box.style.setProperty("--level", (heat / 100).toFixed(4));
        number.textContent = Math.round(heat);
        cups.forEach(function(cup, k) {
            var d = k - now; // 0 이면 가운데, 1 이면 다음 잔
            cup.style.transform = "translate(" + (d * d * 46) + "%, " + (d * 128) + "%) rotate(" + (d * 100) + "deg)";
            cup.style.visibility = Math.abs(d) < 1 ? "visible" : "hidden";
        });
        lines.forEach(function(line, k) {
            var d = k - now;
            line.style.transform = "translateY(" + (d * 115) + "%)";
            line.style.opacity = m.clamp(1 - Math.abs(d) * 1.6, 0, 1);
            line.style.visibility = Math.abs(d) < 0.7 ? "visible" : "hidden";
        });
    });

    // 맛 여섯 가지를 둥근 덩어리로 그린다. 천천히 숨을 쉰다.
    var blobs = [].slice.call(document.querySelectorAll("[data-taste]")).map(function(svg) {
        return {path: svg.querySelector("path"), values: svg.getAttribute("data-taste").split(",").map(Number)};
    });
    function draw(blob, time) {
        var n = blob.values.length, points = blob.values.map(function(v, i) {
            var r = 52 + v * 8.6 + Math.sin(time / 900 + i * 1.9) * 5, a = i / n * Math.PI * 2 - Math.PI / 2 + time / 14000;
            return [Math.cos(a) * r, Math.sin(a) * r];
        }), d = "";
        points.forEach(function(p1, i) {
            var p0 = points[(i + n - 1) % n], p2 = points[(i + 1) % n], p3 = points[(i + 2) % n], k = 0.2;
            if (!i) d = "M" + p1[0].toFixed(1) + " " + p1[1].toFixed(1);
            d += "C" + [p1[0] + (p2[0] - p0[0]) * k, p1[1] + (p2[1] - p0[1]) * k, p2[0] - (p3[0] - p1[0]) * k, p2[1] - (p3[1] - p1[1]) * k, p2[0], p2[1]].map(function(x) { return x.toFixed(1); }).join(" ");
        });
        blob.path.setAttribute("d", d + "Z");
    }
    blobs.forEach(function(blob) { draw(blob, 0); });
    if (!m.calm) m.tick(function(time) { blobs.forEach(function(blob) { draw(blob, time); }); });
})(siteMotion);
