// 빵집 첫 화면: 시각이 흐르거나 시각을 끌면 창에서 드는 빛, 반죽과 빵, 큰 글자, 시간표, 글이 함께 바뀐다. 셈은 breads.php 와 같다.
(function() {
    var box = document.querySelector(".bk_now"), raw = document.getElementById("bk_data");
    if (!box || !raw) return;

    var D = JSON.parse(raw.textContent), calm = matchMedia("(prefers-reduced-motion: reduce)").matches, start = performance.now(), shown = null, live = true, keys = {}, sweep = false;
    var $ = function(s, el) { return (el || box).querySelector(s); }, all = function(s) { return [].slice.call(document.querySelectorAll(s)); };
    var range = $("input"), table = $(".table"), items = all(".bk_now .table li"), loaves = items.map(function(li) { return $(".loaf", li); }), outs = all(".bk_now .outs i"), rows = all(".bk_times li"), posts = all(".bk_story [data-hour]"), names = $(".names"), when = $(".when"), holds = all(".bk_now .hold, #s_bar .is_main"), back = $(".back");
    var clamp = function(v, a, b) { return Math.max(a, Math.min(b, v)); }, unit = function(v) { return clamp(v, 0, 1); }, real = function() { return (D.now + (performance.now() - start) / 3600000) % 24; };
    var mins = function(h) { return Math.round(h * 60 * 100) / 100; };

    var stateOf = function(times, t, order) {
        for (var k = 0; k < times.length; k++) {
            var out = times[k][0], gone = times[k][1];
            if (t >= gone) continue;
            if (k && t < out - 1.6) return {r: 1, b: 1, gone: 1, k: k - 1};
            return {r: clamp(1 + (t - out + 0.5) * 0.152, 0.62, 1), b: unit(1 + (t - out) / 0.7), gone: Math.max(unit((t - gone) / 0.12 + 1), k ? unit(1 - (t - out + 1.6) / 0.1) : 0), k: k};
        }
        var next = unit((t - 20.4 - order * 0.05) / 0.15);
        return next > 0 ? {r: 0.62, b: 0, gone: 1 - next, k: 0} : {r: 1, b: 1, gone: 1, k: times.length - 1};
    };
    var span = function(h) { var m = Math.max(1, Math.ceil(mins(h))); return ((m >= 60 ? Math.floor(m / 60) + "시간 " : "") + (m % 60 ? m % 60 + "분" : "")).trim(); };
    var clock = function(h) { var m = Math.round(h * 60); return Math.floor(m / 60) + ":" + ("0" + m % 60).slice(-2); };
    var speak = function(h) { var m = Math.floor(mins(h)), a = Math.floor(m / 60) % 24; return (a < 12 ? "오전 " : "오후 ") + (a % 12 || 12) + "시" + (m % 60 ? " " + m % 60 + "분" : ""); };
    var statusOf = function(row, t) {
        if (t >= row[1]) return ["다 나갔습니다", "is_gone"];
        if (t >= row[0]) return t - row[0] < 0.25 ? ["방금 나왔습니다", "is_hot"] : ["있습니다", "is_in"];
        return t > row[0] - 0.7 ? ["굽는 중, " + span(row[0] - t) + " 뒤", "is_oven"] : [span(row[0] - t) + " 뒤", ""];
    };
    var each = function(f) { D.breads.forEach(function(b, i) { b.times.forEach(function(row, k) { f(b, i, row, k); }); }); };
    var sayOf = function(t) {
        var hot = null, next = null, left = [];
        each(function(b, i, row) {
            if (row[0] <= t && t < row[1]) { if (left.indexOf(i) < 0) left.push(i); if (t - row[0] < 0.25 && (!hot || row[0] > hot[0])) hot = [row[0], i]; }
            if (row[0] > t && (!next || row[0] < next[0])) next = [row[0], i];
        });
        if (t < D.close) {
            if (hot) return [[hot[1]], t - hot[0] < 0.05 ? "방금 나왔습니다" : "나온 지 " + Math.floor(mins(t - hot[0])) + "분"];
            if (next) return [[next[1]], span(next[0] - t) + " 뒤"];
            if (left.length) return [left.slice(0, 3), "남았습니다"];
        }
        return [D.breads.length ? [0] : [], D.first];
    };
    // 화면에 쓰는 것은 바뀔 때만 쓴다
    var write = function(el, name, html) { if (keys[name] === html) return; keys[name] = html; el.innerHTML = html; };
    var link = function(i) { var a = document.createElement("a"); a.href = D.breads[i].href; a.textContent = D.breads[i].name; return a.outerHTML; };
    var css = function(el, name, value) { var key = el.dataset.id + name; if (keys[key] === value) return; keys[key] = value; el.style.setProperty(name, value); };
    [box].concat(loaves).forEach(function(el, i) { el.dataset.id = "e" + i; });

    var light = function(t) {
        var at = (t - 4) * 2, k = Math.min(D.tints.length - 2, Math.floor(at)), lum = 0;
        var rgb = D.tints[k].map(function(v, c) { var n = Math.round(v + (D.tints[k + 1][c] - v) * (at - k)), u = n / 255; lum += [0.2126, 0.7152, 0.0722][c] * (u <= 0.03928 ? u / 12.92 : Math.pow((u + 0.055) / 1.055, 2.4)); return n; });
        var p = (t - D.sun[0]) / (D.sun[1] - D.sun[0]), high = p > 0 && p < 1 ? Math.sin(p * Math.PI) : 0;
        css(box, "--tint", "rgb(" + rgb.join(",") + ")");
        css(box, "--at", ((t - 4) / 18).toFixed(4));
        css(box, "--p", unit(p).toFixed(4));
        css(box, "--high", high.toFixed(3));
        css(box, "--lamp", (t < 20.3 ? Math.max(0, 1 - high * 5) : 0).toFixed(2));
        css(box, "--sx", (high ? (0.5 - p) * 34 : 0).toFixed(1));
        css(box, "--sy", (8 + (high ? (1 - high) * 8 : 0)).toFixed(1));
        box.classList.toggle("is_dim", lum < 0.19);
    };

    // now 는 하루의 시각(0–24). 그림은 4시부터 22시 사이로 그린다
    var paint = function(now) {
        var t = clamp(now, 4, 22), rest = live && D.closed, say = sayOf(rest ? 99 : now); // rest: 쉬는 날에는 반죽만 놓여 있다
        shown = now;
        light(t);
        D.breads.forEach(function(b, i) {
            var s = stateOf(b.times, rest ? 4 : t, i), li = items[i], hot = !rest && t >= b.times[s.k][0] && t - b.times[s.k][0] < 0.25 && s.gone < 0.5;
            css(loaves[i], "--r", s.r.toFixed(3)); css(loaves[i], "--b", s.b.toFixed(2)); css(loaves[i], "--gone", s.gone.toFixed(2));
            li.classList.toggle("is_gone", s.gone >= 1); li.classList.toggle("is_hot", hot); li.classList.toggle("is_big", say[0].indexOf(i) >= 0);
            write($("time", li), "t" + i, clock(b.times[s.k][0]));
        });
        outs.forEach(function(el) { el.classList.toggle("is_past", parseFloat(el.style.getPropertyValue("--x")) * 18 + 4 <= now); });
        var minute = Math.floor(mins(now)) + (live ? "n" : "d");
        if (keys.minute === minute) return;
        keys.minute = minute;

        write(names, "names", say[0].map(link).join(", ")); names.classList.toggle("is_many", say[0].length > 1);
        write(when, "when", say[1]); when.classList.toggle("is_long", say[1].length > 6);
        var ask = D.visit + (say[0].length ? (D.visit.indexOf("?") < 0 ? "?" : "&") + "fill%5B0%5D=" + encodeURIComponent(D.breads[say[0][0]].name) : "");
        holds.forEach(function(a) { a.href = ask; }); // 휴대폰에서는 아래쪽 단추
        var here = [], next = null;
        each(function(b, i, row) {
            if (rest || say[0].indexOf(i) >= 0) return;
            if (row[0] <= now && now < row[1] && here.indexOf(i) < 0) here.push(i);
            if (row[0] > now && (!next || row[0] < next[0])) next = [row[0], i];
        });
        var line = function(name, html) { var el = $("[data-line=" + name + "]"); el.hidden = !html; if (html) write($("dd", el), "line_" + name, html); };
        line("in", here.slice(0, 4).map(link).join(", ") + (here.length > 4 ? " <small>밖에 " + (here.length - 4) + "가지</small>" : ""));
        line("next", next ? link(next[1]) + " " + clock(next[0]) : "");
        write($(".date b"), "date", speak(now));
        range.setAttribute("aria-valuetext", speak(now) + ", " + say[0].map(function(i) { return D.breads[i].name; }).join(", ") + " " + say[1]);
        back.hidden = live;
        rows.forEach(function(li, n) { var s = rest ? [D.day, ""] : statusOf(D.breads[li.dataset.i].times[li.dataset.k], now); write($(".state", li), "row" + n, s[0]); li.className = s[1]; });
        if (!sweep) near(now);
    };
    // 이 시각에 쓴 글 셋
    var near = function(now) {
        posts.map(function(el) { var a = Math.abs(+el.dataset.hour - now); return [Math.min(a, 24 - a), el]; }).sort(function(a, b) { return a[0] - b[0]; }).forEach(function(row, i) { row[1].hidden = i > 2; if (i < 3) row[1].parentNode.appendChild(row[1]); });
    };

    // 시각으로 가기: 손으로 끌 때는 바로, 멀리 갈 때는 흐르듯
    var going = 0;
    var go = function(to, ms, done) {
        cancelAnimationFrame(going);
        if (!ms || calm) { range.value = Math.round(to * 60); paint(to); if (done) done(); return; }
        var from = shown, begin = performance.now();
        going = requestAnimationFrame(function step(n) { var k = Math.min(1, (n - begin) / ms), e = k < 0.5 ? 2 * k * k : 1 - Math.pow(-2 * k + 2, 2) / 2, t = from + (to - from) * e; range.value = Math.round(t * 60); paint(k < 1 ? t : to); if (k < 1) going = requestAnimationFrame(step); else if (done) done(); });
    };
    var pull = function(t, ms) { sweep = false; live = false; go(clamp(t, 4, 22), ms); };
    range.addEventListener("input", function() { pull(+range.value / 60); });
    back.addEventListener("click", function() { var to = real(); sweep = false; go(clamp(to, 4, 22), 900, function() { live = true; paint(real()); }); range.focus({preventScroll: true}); });

    // 식탁을 옆으로 밀어도 시각이 간다
    var held = null;
    table.addEventListener("pointerdown", function(e) { if (!e.button) held = {x: e.clientX, t: clamp(shown, 4, 22), moved: false}; });
    window.addEventListener("pointermove", function(e) {
        if (!held) return;
        var gap = e.clientX - held.x;
        if (!held.moved && Math.abs(gap) < 8) return;
        held.moved = true; table.classList.add("is_held");
        pull(Math.round((held.t + gap / table.offsetWidth * 12) * 60) / 60);
    });
    ["pointerup", "pointercancel"].forEach(function(name) { window.addEventListener(name, function() { if (held && held.moved) setTimeout(function() { table.classList.remove("is_held"); }, 0); held = null; }); });
    table.addEventListener("click", function(e) { if (table.classList.contains("is_held")) e.preventDefault(); }, true);

    // 가만히 두면 시계대로 간다
    var tick = function() { if (live && !sweep && document.visibilityState === "visible") { range.value = Math.round(clamp(real(), 4, 22) * 60); paint(real()); } };
    setInterval(tick, 5000);
    document.addEventListener("visibilitychange", tick);

    // 처음 열면 새벽 네 시부터 지금까지 한 번 지나간다
    var now = real();
    paint(now);
    if (!calm && !D.closed && window.scrollY < 200 && document.visibilityState === "visible" && now > 5) {
        sweep = true; live = false;
        paint(4);
        setTimeout(function() { if (sweep) go(clamp(now, 4, 22), 900 + (clamp(now, 4, 22) - 4) * 190, function() { sweep = false; live = true; keys.minute = ""; paint(real()); }); }, 300);
    }
    box.classList.add("is_ready");
    window.bk_test = {state: stateOf, say: sayOf, status: statusOf, data: D, to: pull};
})();
