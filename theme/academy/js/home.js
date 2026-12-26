// 수학 학원 첫 화면: 파란 점 P 를 모눈 위에서 끌어 문제를 푼다. 문제의 글은 site.php 의 problems 에 있고, 여기에는 도형과 채점이 있다.
// 모눈은 가로 0–12, 세로 0–8 이고 위로 갈수록 세로가 커진다.
(function() {
    var box = document.querySelector(".mt_now"), data = document.getElementById("mt_data");
    if (!box || !data) return;
    var list = JSON.parse(data.textContent), calm = matchMedia("(prefers-reduced-motion: reduce)").matches;

    /* 그리기: k 는 한 칸의 크기와 원점을 아는 붓 */
    function brush(u, ox, oy, left) {
        var k = {
            u: u, left: left == null ? -40 : left, // 강과 벽이 시작하는 곳
            x: function(v) { return ox + v * u; }, y: function(v) { return oy - v * u; },
            at: function(p) { return k.x(p[0]).toFixed(1) + " " + k.y(p[1]).toFixed(1); },
            path: function(pts, name, closed) { return '<path class="' + name + '" d="M' + pts.map(k.at).join("L") + (closed ? "Z" : "") + '"/>'; },
            line: function(a, b, name) { return k.path([a, b], name || "ln"); },
            dot: function(p, label, dx, dy) { return '<circle class="dt" cx="' + k.x(p[0]) + '" cy="' + k.y(p[1]) + '" r="' + Math.max(4, u * 0.09).toFixed(1) + '"/>' + (label ? k.text(p, label, "nm", dx, dy) : ""); },
            text: function(p, t, name, dx, dy) { return '<text class="' + name + '" x="' + (k.x(p[0]) + (dx || 0) * u).toFixed(1) + '" y="' + (k.y(p[1]) - (dy || 0) * u).toFixed(1) + '" font-size="' + Math.max(name === "nm" ? 17 : 14, u * (name === "nm" ? 0.44 : 0.32)).toFixed(1) + '" text-anchor="middle" dominant-baseline="central">' + t + "</text>"; }
        };
        return k;
    }
    function range(v, a, b) { return Math.max(a, Math.min(b, v)); }
    function gap(a, b) { return Math.hypot(a[0] - b[0], a[1] - b[1]); }
    function same(a, b) { return a[0] === b[0] && a[1] === b[1]; }
    function free(x, y) { return [range(Math.round(x), 0, 12), range(Math.round(y), 0, 8)]; }
    function area(pts) { return Math.abs(pts.reduce(function(s, p, i) { var q = pts[(i + 1) % pts.length]; return s + p[0] * q[1] - q[0] * p[1]; }, 0)) / 2; }

    /* 문제마다: start 처음 자리, fix 점이 갈 수 있는 곳, draw 그림(end 는 풀고 난 뒤), read 읽어 주는 값, ok 채점, answer 답 */
    var LAND = [[2, 1], [10, 1], [10, 3], [6, 3], [6, 7], [2, 7]], EDGE = [[10, 2], [10, 3], [9, 3], [8, 3], [7, 3], [6, 3], [6, 4], [6, 5], [6, 6], [6, 7], [5, 7], [4, 7], [3, 7]];
    var HOMES = [[3, 6], [9, 6], [4, 1]], THREE = [[4, 3], [8, 4], [5, 6]], FOURTH = [[1, 5], [7, 1], [9, 7]];
    var P = {
        tri: {
            start: [4, 3], answer: [6, 5], fix: function(x, y) { return [range(Math.round(x), 0, 12), range(Math.round(y), 2, 8)]; },
            read: function(p) { return [["넓이", 3 * (p[1] - 1)]]; }, ok: function(p) { return p[1] === 5; },
            draw: function(k, p, end) {
                var A = [3, 1], B = [9, 1], foot = [p[0], 1], s = "";
                if (end) s += k.path([[1, 5], A, B], "gh", true) + k.path([[11, 5], A, B], "gh", true) + k.line([0, 5], [12, 5], "rv");
                s += k.path([A, B, p], "hl", true);
                if (p[0] < 3 || p[0] > 9) s += k.line(p[0] < 3 ? A : B, foot, "ds");
                return s + k.line(p, foot, "ds") + k.path([A, B, p], "ln", true) + k.dot(A, "A", -0.35, -0.35) + k.dot(B, "B", 0.35, -0.35) + k.text([6, 1], "6", "vl", 0, -0.35) + k.text([p[0], (p[1] + 1) / 2], +(p[1] - 1).toFixed(1), "vl", p[0] > 6 ? -0.35 : 0.35);
            }
        },
        sq: {
            start: [7, 3], answer: [9, 2], fix: function(x, y) { var a = range(Math.round(x) - 5, 0, 4), b = range(Math.round(y) - 1, 0, 4); if (!a && !b) a = 1; if (a + b > 7) b = 3; return [5 + a, 1 + b]; },
            read: function(p) { return [["넓이", Math.pow(p[0] - 5, 2) + Math.pow(p[1] - 1, 2)]]; }, ok: function(p) { return P.sq.read(p)[0][1] === 17; },
            draw: function(k, p, end) {
                var O = [5, 1], a = p[0] - 5, b = p[1] - 1, all = [O, p, [p[0] - b, p[1] + a], [5 - b, 1 + a]], s = k.path(all, "hl", true) + k.path(all, "ln", true) + k.dot(O, "O", -0.1, -0.42);
                if (end) s += k.path([O, [p[0], 1], p], "rv") + k.text([5 + a / 2, 1], +a.toFixed(1), "vl is_rv", 0, -0.32) + k.text([p[0], 1 + b / 2], +b.toFixed(1), "vl is_rv", 0.62, b < 1.6 ? -0.18 : 0);
                return s;
            }
        },
        well: {
            start: [8, 3], answer: [6, 4], fix: free,
            read: function(p) { return HOMES.map(function(h, i) { return ["<i>P" + "ABC"[i] + "</i>", gap(p, h).toFixed(1)]; }); }, ok: function(p) { return same(p, [6, 4]); },
            draw: function(k, p, end) {
                var s = end ? '<circle class="hl" cx="' + k.x(6) + '" cy="' + k.y(4) + '" r="' + Math.sqrt(13) * k.u + '"/><circle class="rv" cx="' + k.x(6) + '" cy="' + k.y(4) + '" r="' + Math.sqrt(13) * k.u + '"/>' : k.path(HOMES, "hl", true);
                return s + HOMES.map(function(h, i) { return k.line(p, h) + k.dot(h, "ABC"[i], [-0.36, 0.36, -0.3][i], [0.3, 0.3, -0.36][i]); }).join("");
            }
        },
        river: {
            start: [8, 4], answer: [4, 4], fix: function(x) { return [range(Math.round(x), 0, 12), 4]; },
            read: function(p) { return [["길이", (gap([2, 5], p) + gap(p, [10, 7])).toFixed(2)]]; }, ok: function(p) { return p[0] === 4; },
            draw: function(k, p, end) {
                var A = [2, 5], B = [10, 7], C = [10, 1], s = k.path([[k.left, 4], [60, 4], [60, 3], [k.left, 3]], "wt", true) + k.line([k.left, 4], [60, 4], "wl");
                if (end) s += k.line(B, C, "ds") + k.line(p, C, "rv") + k.dot(C, "B′", 0.42, 0);
                return s + k.path([A, p, B], "ln is_way") + k.dot(A, "A", -0.3, 0.35) + k.dot(B, "B", 0.36, 0.3);
            }
        },
        para: {
            start: [6, 2], answer: FOURTH[2], fix: free, found: [],
            read: function() { return [["찾은 답", P.para.found.length + " / 3"]]; },
            ok: function(p) { FOURTH.forEach(function(q, i) { if (same(p, q) && P.para.found.indexOf(i) < 0) P.para.found.push(i); }); return P.para.found.length === 3; },
            draw: function(k, p, end) {
                var all = THREE.concat([p]), c = [0, 1].map(function(i) { return all.reduce(function(s, q) { return s + q[i]; }, 0) / 4; }), s = "";
                all.sort(function(a, b) { return Math.atan2(a[1] - c[1], a[0] - c[0]) - Math.atan2(b[1] - c[1], b[0] - c[0]); });
                s += k.path(all, "hl", true);
                if (end) s += k.path(FOURTH, "rv", true);
                s += k.path(all, "ln", true) + THREE.map(function(q, i) { return k.dot(q, "ABC"[i], [-0.2, 0.36, -0.36][i], [-0.4, -0.2, 0.3][i]); }).join("");
                return s + (end ? [0, 1, 2] : P.para.found).map(function(i) { return '<circle class="fd" cx="' + k.x(FOURTH[i][0]) + '" cy="' + k.y(FOURTH[i][1]) + '" r="' + k.u * 0.2 + '"/>'; }).join("");
            }
        },
        land: {
            start: [8, 3], answer: [6, 5], fix: function(x, y) { return EDGE.reduce(function(a, b) { return gap(b, [x, y]) < gap(a, [x, y]) ? b : a; }); },
            part: function(p) { var i = LAND.findIndex(function(q, n) { return n && Math.abs(gap(q, p) + gap(p, LAND[(n + 1) % 6]) - gap(q, LAND[(n + 1) % 6])) < 0.02; }); return LAND.slice(0, i + 1).concat([p]); },
            read: function(p) { var a = area(P.land.part(p)); return [["아래", a], ["위", 32 - a]]; }, ok: function(p) { return same(p, [6, 5]); },
            draw: function(k, p, end) {
                var part = P.land.part(p), s = k.path(part.length > 1 ? part : LAND, "hl", true) + k.path(LAND, "ln", true) + k.line(LAND[0], p, "ln is_cut") + k.dot(LAND[0], "O", -0.35, -0.3);
                if (end) s += k.line([2, 1], [6, 3], "rv") + k.text([7.2, 1.7], "12", "vl is_rv") + k.text([4.9, 3.1], "4", "vl is_rv");
                return s;
            }
        },
        fence: {
            start: [10, 2], answer: [6, 4], fix: function(x, y) { var w = range(Math.round((2 * x - (y - 1) + 6) / 2.5), 1, 11); return [w, 1 + (12 - w) / 2]; },
            read: function(p) { return [["넓이", +(p[0] * (p[1] - 1)).toFixed(1)]]; }, ok: function(p) { return p[0] === 6; },
            draw: function(k, p, end) {
                var all = [[0, 1], [0, p[1]], p, [p[0], 1]], s = k.path(all, "hl", true) + k.path([[k.left, 1], [60, 1], [60, 0.7], [k.left, 0.7]], "wa", true), w, curve = [];
                if (end) { for (w = 0; w <= 12; w += 0.25) curve.push([w, 1 + w * (12 - w) / 6]); s += k.path(curve, "rv"); }
                return s + k.path(all, "ln") + k.text([p[0] / 2, p[1]], +p[0].toFixed(1), "vl", 0, 0.34) + k.text([p[0], (p[1] + 1) / 2], +(p[1] - 1).toFixed(1), "vl", -0.4);
            }
        }
    };
    window.mt_problems = P; // 시험할 때 쓴다

    /* 작은 그림들 */
    document.querySelectorAll("svg[data-fig]").forEach(function(svg) {
        var q = P[svg.dataset.fig], end = svg.hasAttribute("data-answer"), k = brush(30, 15, 255), grid = "";
        if (!q) return;
        for (var i = 0; i < 14; i++) grid += "M" + (15 + i * 30) + " 0V270";
        for (i = 0; i < 10; i++) grid += "M0 " + (15 + i * 30) + "H390";
        svg.innerHTML = '<path class="gr" d="' + grid + '"/>' + q.draw(k, end ? q.answer : q.start, end) + '<circle class="pt" cx="' + k.x((end ? q.answer : q.start)[0]) + '" cy="' + k.y((end ? q.answer : q.start)[1]) + '" r="8"/>';
    });

    /* 오늘의 문제 */
    var svg = box.querySelector(".paper"), fig = svg.querySelector(".fig"), hand = box.querySelector(".hand"), ask = box.querySelector(".ask"), read = ask.querySelector(".read"), room = ask.querySelector(".room"), why = ask.querySelector(".why"), peek = ask.querySelector(".peek"), other = ask.querySelector(".other"), links = [].slice.call(document.querySelectorAll(".mt_week a"));
    var KEY = "mt_done", done = [], row, q, goal, cur, k, end = false, frame = 0;
    try { done = JSON.parse(localStorage.getItem(KEY)) || []; } catch (e) {}

    function mark() {
        links.forEach(function(a) { a.classList.toggle("is_done", done.indexOf(a.dataset.key) > -1); });
        box.classList.toggle("is_done", done.indexOf(row.key) > -1);
    }
    function size() { // 모눈 한 칸의 크기: 넓은 화면은 오른쪽에, 좁은 화면은 아래에 도형을 둔다
        var w = box.clientWidth, wide = w > 900, u, ox, oy, h;
        if (wide) {
            h = box.clientHeight;
            u = Math.floor(Math.min((w * 0.6 - 48) / 12, (h - 130) / 8.4));
            ox = w - 48 - 12 * u;
            oy = Math.round((h + 70 + 8 * u) / 2);
        } else {
            u = Math.floor((w - 24) / 12.2);
            ox = Math.round((w - 12 * u) / 2);
            room.style.height = Math.round(8.9 * u) + "px";
            oy = ask.offsetTop + room.offsetTop + Math.round(8.3 * u);
        }
        k = brush(u, ox, oy, wide ? -0.5 : -40);
        box.style.setProperty("--u", u + "px");
        box.style.setProperty("--ox", (ox % u) + "px");
        box.style.setProperty("--oy", (oy % u) + "px");
        paint();
    }
    function paint() {
        fig.innerHTML = q.draw(k, cur, end);
        hand.style.transform = "translate(" + k.x(cur[0]).toFixed(1) + "px, " + k.y(cur[1]).toFixed(1) + "px)";
    }
    function glide() { // 칸에서 칸으로 미끄러진다
        var d = gap(cur, goal);
        if (calm || d < 0.02) { cur = goal.slice(); frame = 0; paint(); return; }
        cur = [cur[0] + (goal[0] - cur[0]) * 0.36, cur[1] + (goal[1] - cur[1]) * 0.36];
        if (q === P.land || q === P.river) cur = goal.slice(); // 선 위에서만 움직이는 점
        paint();
        frame = requestAnimationFrame(glide);
    }
    function say() {
        read.innerHTML = q.read(goal).map(function(v) { return "<div><dt>" + v[0] + "</dt><dd>" + v[1] + "</dd></div>"; }).join("");
        hand.setAttribute("aria-label", "점 P, 가로 " + goal[0] + " 세로 " + goal[1] + ". 화살표 키로 옮깁니다.");
    }
    function move(p) {
        if (!same(p, goal)) { box.classList.add("is_moved"); goal = p; }
        if (!frame) frame = requestAnimationFrame(glide);
        say();
    }
    function grade() { // 손을 떼면 채점한다
        var ok = q.ok(goal);
        say();
        if (frame) paint(); else frame = requestAnimationFrame(glide);
        if (ok && !end) solve(true);
    }
    function solve(is_mine) {
        end = true;
        why.children[0].innerHTML = row.why;
        why.children[1].innerHTML = row.then;
        why.hidden = other.hidden = false;
        peek.hidden = true;
        box.classList.add("is_end");
        if (is_mine && done.indexOf(row.key) < 0) {
            done.push(row.key);
            try { localStorage.setItem(KEY, JSON.stringify(done)); } catch (e) {}
        }
        mark();
        size();
    }
    function open(key) {
        row = list.filter(function(x) { return x.key === key; })[0];
        q = P[key];
        goal = q.start.slice();
        cur = goal.slice();
        end = false;
        P.para.found = [];
        box.dataset.key = key;
        ask.querySelector(".no b").textContent = row.date;
        ask.querySelector(".level").textContent = row.level;
        ask.querySelector("h2").innerHTML = row.ask;
        ask.querySelector(".write").href = row.write;
        why.hidden = other.hidden = true;
        peek.hidden = hand.hidden = false;
        box.classList.remove("is_end", "is_moved");
        links.forEach(function(a) { if (a.dataset.key === key) a.setAttribute("aria-current", "true"); else a.removeAttribute("aria-current"); });
        mark();
        say();
        size();
    }

    function spot(e) { var r = box.getBoundingClientRect(); return q.fix((e.clientX - r.left - k.x(0)) / k.u, (k.y(0) - e.clientY + r.top) / k.u); }
    hand.addEventListener("pointerdown", function(e) { if (e.button) return; hand.setPointerCapture(e.pointerId); box.classList.add("is_drag"); });
    hand.addEventListener("pointermove", function(e) { if (box.classList.contains("is_drag")) move(spot(e)); });
    ["pointerup", "pointercancel"].forEach(function(t) { hand.addEventListener(t, function() { if (!box.classList.contains("is_drag")) return; box.classList.remove("is_drag"); grade(); }); });
    hand.addEventListener("keydown", function(e) {
        var d = {ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, 1], ArrowDown: [0, -1]}[e.key], i;
        if (!d) return;
        e.preventDefault();
        if (q === P.land) { i = EDGE.findIndex(function(x) { return same(x, goal); }); move(EDGE[range(i + (d[0] < 0 || d[1] > 0 ? 1 : -1), 0, EDGE.length - 1)]); }
        else if (q === P.fence) move(q.fix(goal[0] + (d[0] || -d[1]), 1 + (12 - goal[0] - (d[0] || -d[1])) / 2));
        else move(q.fix(goal[0] + d[0], goal[1] + d[1]));
        grade();
    });
    svg.addEventListener("click", function(e) { if (matchMedia("(hover: hover)").matches) { move(spot(e)); grade(); } }); // 마우스로는 모눈을 눌러도 된다
    peek.addEventListener("click", function() { if (q === P.para) P.para.found = [0, 1, 2]; goal = q.answer.slice(); box.classList.add("is_moved"); frame = frame || requestAnimationFrame(glide); say(); solve(false); });
    function next() { // 아직 못 푼 다음 문제
        var i = list.indexOf(row), n = 1;
        while (n < list.length && done.indexOf(list[(i + n) % list.length].key) > -1) n++;
        return list[(i + (n < list.length ? n : 1)) % list.length].key;
    }
    other.addEventListener("click", function() { open(next()); });
    links.forEach(function(a) {
        a.addEventListener("click", function(e) {
            if (e.ctrlKey || e.metaKey || e.shiftKey) return;
            e.preventDefault();
            open(a.dataset.key);
            scrollTo({top: 0, behavior: calm ? "auto" : "smooth"});
        });
    });
    open(box.dataset.now);
    addEventListener("resize", size);
    if (document.fonts) document.fonts.ready.then(size);
})();
