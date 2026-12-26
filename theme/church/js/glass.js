// 색유리 그림. 440 x 560 의 아치 창을 조각(d 는 SVG 의 길, c 는 빛깔)으로 적는다. 첫 화면의 창과 바닥에 드는 빛, 아래의 창 칠하기가 이 조각을 함께 쓴다
var siteGlass = (function() {
    var W = 440, H = 560, R = 220, LEAD = "#1d1a26", f = function(v) { return v.toFixed(1); }, seed = 3, rand = function() { seed = (seed * 16807) % 2147483647; return seed / 2147483647; };
    var hex = function(c) { var n = parseInt(c.slice(1), 16); return [n >> 16, n >> 8 & 255, n & 255]; }, blend = function(a, b, t) { a = hex(a); b = hex(b); return "#" + a.map(function(v, i) { return ("0" + Math.round(v + (b[i] - v) * t).toString(16)).slice(-2); }).join(""); };
    var shade = function(c, v) { return blend(c, v < 0 ? "#000000" : "#ffffff", Math.abs(v)); }, from = function(list, t) { t = Math.max(0, Math.min(0.999, t)) * (list.length - 1); var i = Math.floor(t); return blend(list[i], list[i + 1], t - i); };
    var ARCH = "M0 560V220A220 220 0 0 1 440 220V560Z", INNER = "M34 526V220A186 186 0 0 1 406 220V526Z";

    // 한 점에서 퍼지는 빛살과 둥근 띠. 안쪽부터 바깥까지의 빛깔을 colors 로 준다
    var rays = function(x, y, rings, count, colors, turn) {
        var o = [], j, i; for (j = 0; j < rings.length - 1; j++) { var n = j ? count : count / 2; for (i = 0; i < n; i++) { var a = (i + (j % 2 ? 0.5 : 0)) / n * 6.283185 + (turn || 0), b = a + 6.283185 / n, r = rings[j], q = rings[j + 1], p = function(k, w) { return f(x + Math.cos(w) * k) + " " + f(y + Math.sin(w) * k); }; var mid = (a + b) / 2, mx = x + Math.cos(mid) * (r + q) / 2, my = y + Math.sin(mid) * (r + q) / 2, c = shade(from(colors, j / (rings.length - 2) + (rand() - 0.5) * 0.16), (rand() - 0.42) * 0.3); if (mx < -170 || mx > 610 || my < -170 || my > 730) continue; o.push({d: "M" + p(r, a) + "A" + f(r) + " " + f(r) + " 0 0 1 " + p(r, b) + "L" + p(q, b) + "A" + f(q) + " " + f(q) + " 0 0 0 " + p(q, a) + "Z", c: c}); } } return o;
    };
    // 출렁이는 띠: y0 부터 아래로
    var waves = function(y0, y1, n, colors, high) {
        var o = [], line = function(k, x) { return y0 + (y1 - y0) * k / n + Math.sin(x * 0.021 + k * 1.9) * high * (k ? 1 : 0.7); }; for (var k = 0; k < n; k++) for (var i = 0; i < 4; i++) { var x0 = i * 118 - 40 + (k % 2) * 54, d = "", s; for (s = 0; s <= 6; s++) d += (s ? "L" : "M") + f(x0 + s * 19.7) + " " + f(line(k, x0 + s * 19.7)); for (s = 6; s >= 0; s--) d += "L" + f(x0 + s * 19.7) + " " + f(k === n - 1 ? y1 + 40 : line(k + 1, x0 + s * 19.7)); o.push({d: d + "Z", c: shade(from(colors, (k + rand() * 0.9) / n), (rand() - 0.45) * 0.28)}); } return o;
    };
    // 둘레의 띠: 작은 유리를 번갈아 끼운다
    var rim = function(a, b) {
        var o = [], k = 0, put = function(p) { o.push({d: "M" + p.map(function(q) { return f(q[0]) + " " + f(q[1]); }).join("L") + "Z", c: k++ % 2 ? a : b, rim: 1}); }, i;
        for (i = 0; i < 6; i++) put([[0, 560 - i * 56.7], [34, 526 - i * 51], [34, 526 - (i + 1) * 51], [0, 560 - (i + 1) * 56.7]]);
        for (i = 0; i < 12; i++) { var p = Math.PI + i / 12 * Math.PI, q = p + Math.PI / 12, on = function(r, w) { return [220 + Math.cos(w) * r, 220 + Math.sin(w) * r]; }; put([on(R + 6, p), on(186, p), on(186, q), on(R + 6, q)]); }
        for (i = 5; i >= 0; i--) put([[440, 560 - i * 56.7], [406, 526 - i * 51], [406, 526 - (i + 1) * 51], [440, 560 - (i + 1) * 56.7]]);
        for (i = 0; i < 7; i++) put([[i * 62.9, 560], [34 + i * 53.14, 526], [34 + (i + 1) * 53.14, 526], [(i + 1) * 62.9, 560]]); return o;
    };
    var seedOf = function(x, y, a, l, w, c) { var u = Math.cos(a), v = Math.sin(a), p = function(s, t) { return f(x + u * s - v * t) + " " + f(y + v * s + u * t); }; return {d: "M" + p(0, 0) + "Q" + p(l * 0.5, w) + " " + p(l, 0) + "Q" + p(l * 0.5, -w) + " " + p(0, 0) + "Z", c: c, top: 1}; }, dot = function(x, y, r, c) { return {d: "M" + f(x - r) + " " + f(y) + "a" + r + " " + r + " 0 1 0 " + 2 * r + " 0a" + r + " " + r + " 0 1 0 " + -2 * r + " 0Z", c: c, top: 1}; }, top = function(d, c) { return {d: d, c: c, top: 1}; };

    var make = {
        // 물 위로 내려오는 비둘기
        dove: function() {
            seed = 5; var o = rays(220, 232, [0, 62, 122, 186, 262, 420], 18, ["#fff1b0", "#ffd257", "#ff9d5c", "#f0628a", "#8b5fd6"], 0.17), w, k;
            o = o.concat(waves(424, 526, 3, ["#5cc4e6", "#2f7fe0", "#2b4fc4"], 9));
            for (w = -1; w < 2; w += 2) { var x = function(v) { return f(220 + w * v); }, tip = [[166, 112], [170, 166], [146, 214], [108, 250]], root = [[14, 168], [20, 198], [22, 224], [22, 250], [16, 276]]; for (k = 3; k >= 0; k--) { var a = root[k], b = root[k + 1], t = tip[k]; o.push(top("M" + x(a[0]) + " " + a[1] + "Q" + x(t[0] * 0.52) + " " + f(t[1] - 26 + k * 7) + " " + x(t[0]) + " " + t[1] + "Q" + x(t[0] * 0.66) + " " + f(b[1] + 6) + " " + x(b[0]) + " " + b[1] + "Z", ["#ffffff", "#f3f0ff", "#e4e6ff", "#d3dcfb"][k])); } }
            o.push(top("M220 172L192 92L212 82Z", "#e9ebff"), top("M220 172L212 82L228 82Z", "#ffffff"), top("M220 172L228 82L248 92Z", "#e9ebff"), top("M220 160C246 176 250 232 240 274C236 296 228 312 220 324C212 312 204 296 200 274C190 232 194 176 220 160Z", "#ffffff"), dot(220, 326, 20, "#fffaf0"), top("M213 343L227 343L220 362Z", "#ffb52e"));
            o.push(top("M220 356Q236 384 262 390", "")); [[221, 362, 0.25], [232, 372, 1.7], [244, 371, 0.1], [232, 368, 0.95]].forEach(function(q, i) { o.push(seedOf(q[0], q[1], q[2], 30, 9, i % 2 ? "#4fb36a" : "#8fd05a")); }); o = o.filter(function(p) { return p.c; }); return o.concat(rim("#2f56c8", "#f7b733"));
        },
        // 밀과 포도
        grain: function() {
            seed = 8; var o = rays(220, 150, [0, 46, 100, 170, 260, 470], 16, ["#ffe27a", "#ffc94a", "#bfe3f2", "#7cc0ee", "#4f8fe0"], 0.1), i; o = o.concat(waves(448, 526, 2, ["#b7d86a", "#5fae5b"], 7));
            [[118, 482, -0.06], [156, 492, 0.02], [194, 484, 0.12]].forEach(function(s, j) { var up = -Math.PI / 2 + s[2], L = 270 + (j === 1 ? 46 : 0), u = Math.cos(up), v = Math.sin(up); o.push(top("M" + f(s[0] - 3) + " " + s[1] + "L" + f(s[0] + 3) + " " + s[1] + "L" + f(s[0] + u * L + 2) + " " + f(s[1] + v * L) + "L" + f(s[0] + u * L - 2) + " " + f(s[1] + v * L) + "Z", "#c98b2a")); for (i = 0; i < 6; i++) { var d = L - i * 24, x = s[0] + u * d, y = s[1] + v * d; o.push(seedOf(x, y, up - 0.62, 40, 11, i % 2 ? "#ffd04a" : "#f5a623"), seedOf(x, y, up + 0.62, 40, 11, i % 2 ? "#f7b733" : "#ffdf75")); } o.push(seedOf(s[0] + u * (L - 4), s[1] + v * (L - 4), up, 44, 10, "#ffe48a")); o.push(seedOf(s[0] + u * 60, s[1] + v * 60, up + (j - 1) * 0.8 - 0.4, 78, 13, j % 2 ? "#6db95a" : "#8ccf63")); });
            o.push(top("M318 196Q300 222 306 250L314 250Q312 224 326 200Z", "#8a5a2b"), top("M314 232Q268 206 256 244Q246 268 270 282Q282 300 300 286Q322 276 314 232Z", "#58a84f"), top("M314 232Q350 192 376 222Q398 240 378 262Q366 286 340 270Q318 262 314 232Z", "#7cc45a")); var C = ["#7b3fc4", "#9a5be0", "#5f2fa8", "#b27bef"], n = 0; [5, 5, 4, 3, 2, 1].forEach(function(c, r) { for (i = 0; i < c; i++) o.push(dot(316 + (i - (c - 1) / 2) * 31, 292 + r * 28, 16.5, C[(n++ * 3 + r) % 4])); }); return o.concat(rim("#6a3bb5", "#8ccf63"));
        },
        // 물결과 물고기
        fish: function() {
            seed = 13; var o = rays(220, 64, [0, 52, 104, 170, 250], 18, ["#fff0a8", "#ffd257", "#ffab6b", "#f7a8bd"], 0.17); o = o.concat(waves(206, 526, 8, ["#a6e6e8", "#55c5dc", "#2f97dc", "#2a63c8", "#37409f"], 12));
            var one = function(x, y, w, s, c) { var X = function(v) { return f(x + w * v * s); }, Y = function(v) { return f(y + v * s); }; o.push(top("M" + X(86) + " " + Y(0) + "L" + X(140) + " " + Y(-40) + "Q" + X(118) + " " + Y(0) + " " + X(140) + " " + Y(40) + "Z", c[2]), top("M" + X(-46) + " " + Y(-37) + "Q" + X(30) + " " + Y(-58) + " " + X(92) + " " + Y(0) + "L" + X(-34) + " " + Y(0) + "Q" + X(-34) + " " + Y(-20) + " " + X(-46) + " " + Y(-37) + "Z", c[0]), top("M" + X(-46) + " " + Y(37) + "Q" + X(30) + " " + Y(58) + " " + X(92) + " " + Y(0) + "L" + X(-34) + " " + Y(0) + "Q" + X(-34) + " " + Y(20) + " " + X(-46) + " " + Y(37) + "Z", c[1]), top("M" + X(-120) + " " + Y(0) + "Q" + X(-92) + " " + Y(-30) + " " + X(-46) + " " + Y(-37) + "Q" + X(-22) + " " + Y(0) + " " + X(-46) + " " + Y(37) + "Q" + X(-92) + " " + Y(30) + " " + X(-120) + " " + Y(0) + "Z", c[3]), dot(+X(-76), +Y(-9), 6.5 * s, "#ffffff")); };
            one(206, 288, 1, 0.92, ["#ff8a4c", "#ff6a3d", "#ffc04a", "#ffb052"]); one(250, 382, -1, 0.92, ["#ff7f9c", "#f0567e", "#ffc3cf", "#ff9db0"]); one(196, 466, 1, 0.66, ["#ffd257", "#f7b733", "#fff0a8", "#ffe07a"]); return o.concat(rim("#1f8fb0", "#ffb052"));
        }
    };
    var kinds = {}; Object.keys(make).forEach(function(k) { kinds[k] = make[k](); });

    // 붓 g 로 (x, y) 에 폭 w 로 그린다. colors 가 있으면 조각의 차례대로 그 빛깔을 쓴다
    var draw = function(g, name, x, y, w, colors, plain) {
        var k = w / W, list = kinds[name] || kinds.dove; g.save(); g.translate(x, y); g.scale(k, k); g.fillStyle = "#000"; if (!plain) g.fillRect(-6, -6, W + 12, H + 12); g.clip(new Path2D(ARCH)); g.lineJoin = "round"; g.strokeStyle = LEAD;
        var paint = function(p, i) { var d = new Path2D(p.d); g.fillStyle = colors && colors[i] || p.c; g.fill(d); g.lineWidth = p.top ? 4.4 : 3.6; g.stroke(d); };
        g.save(); g.clip(new Path2D(INNER)); list.forEach(function(p, i) { if (!p.rim) paint(p, i); }); g.restore(); list.forEach(function(p, i) { if (p.rim) paint(p, i); });
        seed = 21; g.globalCompositeOperation = "soft-light"; for (var i = 0; i < 90; i++) { g.fillStyle = i % 2 ? "rgba(255,255,255,0.3)" : "rgba(0,0,0,0.26)"; g.beginPath(); g.ellipse(rand() * W, rand() * H, 8 + rand() * 46, 4 + rand() * 13, rand() * 3, 0, 7); g.fill(); } g.globalCompositeOperation = "source-over";
        g.strokeStyle = LEAD; g.lineWidth = 6; g.stroke(new Path2D(INNER)); g.lineWidth = 11; g.stroke(new Path2D(ARCH)); g.restore();
    };
    // 옆 창: 마름모로 끼운 한 빛깔의 유리
    var side = function(g, x, y, w, h, colors) {
        var a = w / 3, b = a * 1.45, i, j; seed = 17 + Math.round(x); g.save(); g.fillStyle = "#000"; g.fillRect(x - 4, y - 4, w + 8, h + 8); g.beginPath(); g.moveTo(x, y + h); g.lineTo(x, y + w / 2); g.arc(x + w / 2, y + w / 2, w / 2, Math.PI, 0); g.lineTo(x + w, y + h); g.closePath(); g.save(); g.clip(); g.strokeStyle = LEAD; g.lineWidth = 2.6;
        for (i = -1; i < 5; i++) for (j = -1; j < h / b * 2 + 2; j++) { var cx = x + i * a + (j % 2 ? a / 2 : 0), cy = y + j * b / 2; g.beginPath(); g.moveTo(cx, cy - b / 2); g.lineTo(cx + a / 2, cy); g.lineTo(cx, cy + b / 2); g.lineTo(cx - a / 2, cy); g.closePath(); g.fillStyle = shade(colors[Math.floor(rand() * colors.length)], (rand() - 0.4) * 0.3); g.fill(); g.stroke(); }
        g.lineWidth = 3.4; [0.3, 0.68].forEach(function(v, k) { g.beginPath(); g.arc(x + w / 2, y + h * v, w * 0.27, 0, 7); g.fillStyle = shade(colors[k], 0.35); g.fill(); g.stroke(); g.beginPath(); g.moveTo(x + w / 2, y + h * v - w * 0.17); g.lineTo(x + w / 2, y + h * v + w * 0.17); g.moveTo(x + w / 2 - w * 0.12, y + h * v - w * 0.04); g.lineTo(x + w / 2 + w * 0.12, y + h * v - w * 0.04); g.stroke(); });
        g.restore(); g.lineWidth = 6; g.strokeStyle = LEAD; g.stroke(); g.restore();
    };
    // 문 위의 둥근 창
    var rose = function(g, x, y, r) {
        var C = ["#ff8a4c", "#f0628a", "#8b5fd6", "#3f7fe6", "#46b98f", "#ffd257"], i; g.save(); g.fillStyle = "#000"; g.fillRect(x - r - 4, y - r - 4, r * 2 + 8, r * 2 + 8); g.beginPath(); g.arc(x, y, r, 0, 7); g.clip(); g.fillStyle = "#4a57c9"; g.fillRect(x - r, y - r, r * 2, r * 2); g.strokeStyle = LEAD; g.lineWidth = 3.4; for (i = 0; i < 12; i++) { var a = i / 12 * 6.283185; g.beginPath(); g.ellipse(x + Math.cos(a) * r * 0.62, y + Math.sin(a) * r * 0.62, r * 0.33, r * 0.15, a, 0, 7); g.fillStyle = C[i % 6]; g.fill(); g.stroke(); g.beginPath(); g.arc(x + Math.cos(a + 0.262) * r * 0.86, y + Math.sin(a + 0.262) * r * 0.86, r * 0.09, 0, 7); g.fillStyle = "#fff0a8"; g.fill(); g.stroke(); }
        g.beginPath(); g.arc(x, y, r * 0.27, 0, 7); g.fillStyle = "#ffe07a"; g.fill(); g.stroke(); g.lineWidth = 8; g.beginPath(); g.arc(x, y, r, 0, 7); g.stroke(); g.restore();
    };
    return {W: W, H: H, ARCH: ARCH, INNER: INNER, LEAD: LEAD, kinds: kinds, draw: draw, side: side, rose: rose};
})();
