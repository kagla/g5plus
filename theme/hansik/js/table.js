// 한식당 테마의 3D 상차림. 바깥 프로그램을 쓰지 않고 WebGL 로 보자기, 그릇, 음식을 그린다.
// siteTable(canvas, 보자기색들) 은 {draw(상태), spot(자리), names, size} 를 준다. 그릇은 names 에 적힌 차례대로 상태의 dishes 에 자리를 적는다.
function siteTable(canvas, colors) {
    var gl = canvas.getContext("webgl", {alpha: false, antialias: true});
    if (!gl) return null;

    var small = window.innerWidth < 769, SIZE = small ? 1024 : 2048, F = 4, B = 3.2, H = 1.7, groups = {}, now = null, mat = null, seed = 5;
    var rand = function(a, b) { seed = (seed * 16807) % 2147483647; var r = seed / 2147483647; return a === undefined ? r : a + (b - a) * r; };
    var hex = function(s) { var n = parseInt(s.trim().replace("#", ""), 16); return [n >> 16 & 255, n >> 8 & 255, n & 255].map(function(v) { return Math.pow(v / 255, 2.2); }); };
    var mix = function(a, b, t) { return [0, 1, 2].map(function(k) { return a[k] + (b[k] - a[k]) * t; }); };
    var norm = function(v) { var l = Math.hypot(v[0], v[1], v[2]) || 1; return [v[0] / l, v[1] / l, v[2] / l]; }, cross = function(a, b) { return [a[1] * b[2] - a[2] * b[1], a[2] * b[0] - a[0] * b[2], a[0] * b[1] - a[1] * b[0]]; };

    // 모양 만들기: 꼭짓점마다 자리 3, 방향 3, 색 3, 재질 1, 음식인지 1
    // 재질: 0 무광, 1 도자기, 2 젖은 것, 3 놋쇠, 4 국물, 5 연근, 6 계란말이, 7 밥, 8 양념 묻은 두부
    var put = function(x, y, z, rx, ry, rz, s) { // 놓을 자리와 돌린 각도
        var a = Math.cos(rx || 0), b = Math.sin(rx || 0), c = Math.cos(ry || 0), d = Math.sin(ry || 0), e = Math.cos(rz || 0), f = Math.sin(rz || 0);
        s = s || 1; mat = [c * e + d * b * f, a * f, -d * e + c * b * f, -c * f + d * b * e, a * e, d * f + c * b * e, d * a, -b, c * a, x, y, z, s];
    };
    var push = function(p, n, c, m, food) {
        if (mat) {
            var M = mat, s = M[12];
            p = [(M[0] * p[0] + M[3] * p[1] + M[6] * p[2]) * s + M[9], (M[1] * p[0] + M[4] * p[1] + M[7] * p[2]) * s + M[10], (M[2] * p[0] + M[5] * p[1] + M[8] * p[2]) * s + M[11]];
            n = [M[0] * n[0] + M[3] * n[1] + M[6] * n[2], M[1] * n[0] + M[4] * n[1] + M[7] * n[2], M[2] * n[0] + M[5] * n[1] + M[8] * n[2]];
        }
        now.push(p[0], p[1], p[2], n[0], n[1], n[2], c[0], c[1], c[2], m || 0, food === undefined ? 1 : food);
    };
    var patch = function(fn, nu, nv, color, m, food) { // fn(u, v) 가 주는 면. color 는 색이나 (u, v) => 색
        var at = [], e = 0.002, i, j;
        for (i = 0; i <= nu; i++) for (j = 0; j <= nv; j++) {
            var u = i / nu, v = j / nv, p = fn(u, v), a = fn(u + e > 1 ? u - e : u + e, v), b = fn(u, v + e > 1 ? v - e : v + e), su = u + e > 1 ? -1 : 1, sv = v + e > 1 ? -1 : 1;
            var n = cross([(b[0] - p[0]) * sv, (b[1] - p[1]) * sv, (b[2] - p[2]) * sv], [(a[0] - p[0]) * su, (a[1] - p[1]) * su, (a[2] - p[2]) * su]);
            at.push([p, Math.hypot(n[0], n[1], n[2]) < 1e-9 ? null : norm(n), typeof color === "function" ? color(u, v) : color]);
        }
        var g = function(i, j) { return at[i * (nv + 1) + j]; };
        for (i = 0; i < nu; i++) for (j = 0; j < nv; j++) [[0, 0], [1, 0], [1, 1], [0, 0], [1, 1], [0, 1]].forEach(function(q) { var o = g(i + q[0], j + q[1]), n = o[1] || g(i + 1 - q[0], j)[1] || g(i, j + 1 - q[1])[1] || [0, 1, 0]; push(o[0], n, o[2], m, food); });
    };
    var turned = function(line, color, m, food, seg) { // 돌려 깎은 모양. line 은 [높이, 반지름] 들
        var n = line.length - 1;
        patch(function(u, v) { var k = u * n, i = Math.min(n - 1, Math.floor(k)), t = k - i, r = line[i][1] + (line[i + 1][1] - line[i][1]) * t, y = line[i][0] + (line[i + 1][0] - line[i][0]) * t; return [Math.sin(v * 6.28319) * r, y, Math.cos(v * 6.28319) * r]; }, n * 2, seg || 56, color, m, food);
    };
    var orb = function(rx, ry, rz, nu, nv, color, m) { patch(function(u, v) { var a = u * Math.PI, b = v * 6.28319; return [Math.sin(a) * Math.sin(b) * rx, Math.cos(a) * ry, Math.sin(a) * Math.cos(b) * rz]; }, nu, nv, color, m); };
    var tube = function(path, r, nu, nv, color, m, food) { // path(t) 를 따라가는 끈. r 은 굵기나 t => 굵기
        patch(function(u, v) {
            var p = path(u), q = path(Math.min(1, u + 0.01)), o = path(Math.max(0, u - 0.01)), d = norm([q[0] - o[0], q[1] - o[1], q[2] - o[2]]), s = norm(cross(d, Math.abs(d[1]) > 0.95 ? [1, 0, 0] : [0, 1, 0])), t = cross(s, d), w = typeof r === "function" ? r(u) : [r, r], a = v * 6.28319;
            return [0, 1, 2].map(function(k) { return p[k] + s[k] * Math.cos(a) * w[0] + t[k] * Math.sin(a) * w[1]; });
        }, nu, nv, color, m, food);
    };
    var brick = function(w, h, d, r, color, m) { // 모서리가 둥근 덩이
        patch(function(u, v) {
            var a = u * Math.PI, b = v * 6.28319, n = [Math.sin(a) * Math.sin(b), Math.cos(a), Math.sin(a) * Math.cos(b)], k = Math.max(Math.abs(n[0]), Math.abs(n[1]), Math.abs(n[2])), q = n.map(function(c) { return c / k; }), half = [w / 2, h / 2, d / 2];
            return q.map(function(c, i) { var inner = half[i] - r, x = c * half[i]; x = Math.max(-inner, Math.min(inner, x)); return x + n[i] * r; });
        }, 12, 16, color, m);
    };
    var bowl = function(R, h, color, m) { turned([[0, R * 0.4], [0.05, R * 0.43], [0.07, R * 0.5], [h * 0.4, R * 0.78], [h * 0.75, R * 0.95], [h, R], [h + 0.018, R - 0.012], [h + 0.01, R - 0.035], [h * 0.75, R * 0.9], [h * 0.4, R * 0.71], [0.12, R * 0.42], [0.09, 0]], color, m, 0, small ? 48 : 72); };
    var plate = function(R, h, color, m) { turned([[0, R * 0.62], [0.04, R * 0.64], [h * 0.7, R * 0.93], [h, R], [h + 0.016, R - 0.014], [h + 0.004, R - 0.04], [h * 0.6, R * 0.86], [0.08, R * 0.72], [0.066, R * 0.6], [0.06, 0]], color, m, 0, small ? 48 : 72); };
    var group = function(name, fn) { now = []; mat = null; fn(); var b = gl.createBuffer(); gl.bindBuffer(gl.ARRAY_BUFFER, b); gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(now), gl.STATIC_DRAW); groups[name] = {buffer: b, count: now.length / 11}; now = []; };
    var less = small ? 0.62 : 1, spread = function(n, R, fn) { n = Math.round(n * less); for (var i = 0; i < n; i++) { var a = i * 2.39996, r = Math.sqrt((i + 0.5) / n) * R; fn(Math.sin(a) * r, Math.cos(a) * r, r / R, i); } };

    var WHITE = hex("#f3f2ec"), JADE = hex("#a9c6b0"), CLAY = hex("#b9b3a6"), BRASS = hex("#e0b04e"), POT = hex("#2e2622"), INDIGO = hex("#4a64a4");
    group("rice", function() {
        bowl(0.85, 0.62, BRASS, 3);
        var top = function(x, z) { var r = Math.hypot(x, z) / 0.76; return 0.5 + 0.34 * Math.sqrt(Math.max(0, 1 - r * r)) + 0.02 * Math.sin(x * 11) * Math.sin(z * 13); };
        patch(function(u, v) { var r = u * 0.76, x = Math.sin(v * 6.28319) * r, z = Math.cos(v * 6.28319) * r; return [x, top(x, z) - 0.02, z]; }, 14, 40, hex("#ece9df"), 7);
        spread(620, 0.75, function(x, z) { put(x, top(x, z), z, rand(-0.5, 0.5), rand(0, 6.28), rand(-0.5, 0.5)); orb(0.058, 0.026, 0.026, 5, 6, mix(hex("#fbfaf5"), hex("#e9e5d8"), rand()), 7); });
    });
    group("pot", function() {
        bowl(1.2, 0.86, POT, 2);
        [-1, 1].forEach(function(s) { put(s * 1.2, 0.62, 0); tube(function(t) { var a = (t - 0.5) * 2.4; return [s * Math.cos(a) * 0.17, 0, Math.sin(a) * 0.24]; }, 0.055, 12, 8, POT, 2, 0); }); mat = null;
        patch(function(u, v) { return [Math.sin(v * 6.28319) * u * 1.09, 0.7, Math.cos(v * 6.28319) * u * 1.09]; }, 12, 48, hex("#b06a24"), 4);
        spread(11, 0.86, function(x, z) { put(x, 0.71 + rand(0, 0.05), z, rand(-0.2, 0.2), rand(0, 3), rand(-0.2, 0.2)); brick(0.36, 0.22, 0.34, 0.035, hex("#f1e7cf"), 2); });
        spread(9, 0.8, function(x, z, r, i) { put(x * 0.9 + 0.16, 0.74, z * 0.9 - 0.12, rand(-0.3, 0.3), rand(0, 6), rand(-0.3, 0.3)); patch(function(u, v) { var a = v * Math.PI; return [Math.cos(a) * u * 0.23, 0.03, Math.sin(a) * u * 0.23]; }, 5, 14, function(u) { return u > 0.86 ? hex("#3f7d36") : mix(hex("#d8dc93"), hex("#a9c35c"), u); }, 2); });
        spread(30, 0.98, function(x, z, r, i) { put(x, 0.76 + rand(0, 0.03), z, rand(-0.5, 0.5), 0, rand(-0.5, 0.5)); turned([[0, 0.03], [0, 0.055], [0.03, 0.055], [0.03, 0.03], [0, 0.03]], i % 5 ? hex("#5c9a3c") : hex("#d13a22"), 2, 1, 10); });
    });
    group("kimchi", function() {
        plate(1.0, 0.24, WHITE, 1);
        for (var layer = 0; layer < 4; layer++) for (var i = 0; i < 4 - (layer > 2); i++) {
            var n = 4 - (layer > 2), k = rand(0, 9);
            put((i - (n - 1) / 2) * 0.36 + rand(-0.05, 0.05), 0.12 + layer * 0.1, rand(-0.12, 0.12), rand(-0.12, 0.12), 1.45 + rand(-0.35, 0.35), rand(-0.12, 0.12));
            (function(k) { // 배춧잎 한 장: 줄기는 희고 잎은 붉다
                patch(function(u, v) { var x = (u - 0.5) * (1.02 - Math.abs(layer - 1) * 0.12), w = 0.34 + 0.2 * u, z = (v - 0.5) * w, f = u * u; return [x, 0.09 * Math.cos((v - 0.5) * 2.8) + 0.05 * f * Math.sin(v * 15 + k) + 0.05 * Math.sin(u * 5 + k) - 0.1 * f, z + 0.03 * f * Math.sin(u * 17 + k)]; }, 18, 16,
                    function(u, v) { var t = Math.min(1, Math.max(0, (u - 0.02) * 2.5 + 0.2 * Math.sin(v * 9 + k))), c = mix(hex("#f4dfb0"), hex("#dc4a22"), t); c = mix(c, hex("#b83214"), Math.max(0, u - 0.5) * 1.3); return mix(c, hex("#94200a"), Math.pow(Math.max(0, Math.sin(u * 37 + v * 23 + k) * Math.sin(v * 31 + k)), 2) * 0.8); }, 2);
            })(k);
        }
        spread(46, 0.74, function(x, z) { put(x * 0.8, 0.5 * (1 - Math.hypot(x, z)) + 0.16, z * 0.7, rand(0, 3), rand(0, 6), 0); orb(0.022, 0.008, 0.014, 3, 5, rand() > 0.4 ? hex("#c22e12") : hex("#f3e2b5"), 2); });
    });
    group("kkakdugi", function() {
        bowl(0.8, 0.44, JADE, 1);
        for (var layer = 0; layer < 3; layer++) { var n = [11, 9, 4][layer]; for (var i = 0; i < n; i++) { var a = i * 2.4 + layer, r = Math.sqrt((i + 0.5) / n) * [0.42, 0.44, 0.24][layer]; put(Math.sin(a) * r, 0.2 + layer * 0.17, Math.cos(a) * r, rand(-0.6, 0.6), rand(0, 3), rand(-0.6, 0.6)); brick(rand(0.19, 0.25), 0.2, rand(0.19, 0.25), 0.03, mix(hex("#dc4a1f"), hex("#f07a42"), rand()), 2); } }
        spread(40, 0.5, function(x, z) { put(x, 0.62 - Math.hypot(x, z) * 0.32, z, rand(0, 3), rand(0, 6), 0); orb(0.022, 0.008, 0.016, 3, 5, rand() > 0.3 ? hex("#a82410") : hex("#4c8a34"), 2); });
    });
    group("namul", function() {
        bowl(0.75, 0.4, WHITE, 1);
        for (var i = 0; i < 150 * less; i++) { (function() { var a = rand(0, 6.28), r = rand(0, 0.42), w = rand(0, 6.28), l = rand(0.26, 0.5), up = rand(0.2, 0.44) * (1 - r * 0.9), k = rand(0, 6), g = mix(hex("#2c5a22"), hex("#5f9440"), rand()), leafy = rand() > 0.6; tube(function(t) { var s = (t - 0.5) * l; return [Math.sin(a) * r + Math.sin(w) * s + 0.05 * Math.sin(t * 6 + k), 0.16 + up + 0.08 * Math.cos((t - 0.5) * 3) + 0.03 * Math.sin(t * 9 + k), Math.cos(a) * r + Math.cos(w) * s + 0.05 * Math.cos(t * 5 + k)]; }, leafy ? function(t) { return [0.012 + 0.05 * Math.sin(t * 3.1), 0.008]; } : 0.014, 9, 5, g, 2); })(); }
        spread(34, 0.46, function(x, z) { put(x, 0.66 - Math.hypot(x, z) * 0.36, z, rand(0, 1), rand(0, 6), rand(0, 1)); orb(0.026, 0.009, 0.016, 3, 6, hex("#f2ddb0"), 0); });
    });
    group("lotus", function() {
        plate(0.95, 0.2, CLAY, 1);
        [[-0.3, 0.12, -0.28, 0.1], [0.34, 0.13, -0.22, 0.12], [0.02, 0.17, 0.34, 0.14], [-0.42, 0.21, 0.2, 0.26], [0.42, 0.21, 0.24, -0.2], [0.03, 0.25, -0.05, 0.12]].forEach(function(p, i) {
            var side = function(top) { patch(function(u, v) { var a = v * 6.28319, r = 0.35 * u * (1 + 0.035 * Math.cos(a * 9)); return [Math.sin(a) * r, top, Math.cos(a) * r]; }, 6, 36, function(u, v) { return [0.5 + 0.5 * u * Math.sin(v * 6.28319), 0.5 + 0.5 * u * Math.cos(v * 6.28319), top > 0.05 ? 1 : 0.6]; }, 5); };
            put(p[0], p[1], p[2], p[3], i, p[3] * 0.6); side(0.07); side(0);
            patch(function(u, v) { var a = v * 6.28319, r = 0.35 * (1 + 0.035 * Math.cos(a * 9)); return [Math.sin(a) * r, 0.07 * u, Math.cos(a) * r]; }, 2, 36, hex("#8a4a1c"), 2);
        });
        spread(18, 0.7, function(x, z) { put(x, 0.32 - Math.hypot(x, z) * 0.16, z, 0, rand(0, 6), 0); orb(0.026, 0.01, 0.016, 3, 6, hex("#f2ddb0"), 0); });
    });
    group("bean", function() {
        bowl(0.62, 0.36, JADE, 1);
        for (var layer = 0; layer < 3; layer++) { var n = Math.round([34, 28, 14][layer] * (small ? 0.8 : 1)); for (var i = 0; i < n; i++) { var a = i * 2.39996 + layer, r = Math.sqrt((i + 0.5) / n) * [0.45, 0.42, 0.26][layer]; put(Math.sin(a) * r, 0.2 + layer * 0.085, Math.cos(a) * r, rand(0, 3), rand(0, 3), 0); orb(0.062, 0.05, 0.053, 8, 10, mix(hex("#1d1210"), hex("#4a2418"), rand()), 2); } }
        spread(22, 0.42, function(x, z) { put(x, 0.46 - Math.hypot(x, z) * 0.16, z, rand(0, 0.5), rand(0, 6), 0); orb(0.026, 0.009, 0.016, 3, 6, hex("#f6e4bb"), 0); });
    });
    group("anchovy", function() {
        plate(0.72, 0.2, WHITE, 1);
        for (var i = 0; i < 110 * less; i++) { (function() { var a = rand(0, 6.28), r = Math.sqrt(rand()) * 0.42, w = rand(0, 6.28), l = rand(0.2, 0.3), y = 0.11 + (0.26 * (1 - r * 1.8)) * rand(0.2, 1), c = mix(hex("#b57a3c"), hex("#dfb47a"), rand()), bend = rand(-0.05, 0.05); tube(function(t) { var s = (t - 0.5) * l, q = bend * Math.cos((t - 0.5) * 3); return [Math.sin(a) * r + Math.sin(w) * s + Math.cos(w) * q, y + 0.02 * Math.sin(t * 5), Math.cos(a) * r + Math.cos(w) * s - Math.sin(w) * q]; }, function(t) { var k = Math.sin(Math.pow(t, 0.7) * 3.1); return [0.006 + 0.014 * k, 0.005 + 0.022 * k]; }, 7, 5, c, 2); })(); }
        spread(11, 0.36, function(x, z) { put(x, 0.36 - Math.hypot(x, z) * 0.3, z, rand(-0.7, 0.7), 0, rand(-0.7, 0.7)); turned([[0, 0.035], [0, 0.062], [0.035, 0.062], [0.035, 0.035], [0, 0.035]], hex("#4d8f35"), 2, 1, 12); });
        spread(20, 0.42, function(x, z) { put(x, 0.36 - Math.hypot(x, z) * 0.3, z, rand(0, 1), rand(0, 6), 0); orb(0.026, 0.009, 0.016, 3, 6, hex("#f6e4bb"), 0); });
    });
    group("egg", function() {
        // 길쭉한 접시
        patch(function(u, v) { var a = v * 6.28319, line = [[0, 0.7], [0.04, 0.74], [0.15, 0.98], [0.17, 1], [0.155, 0.96], [0.08, 0.84], [0.06, 0.7], [0.06, 0]], k = u * 7, i = Math.min(6, Math.floor(k)), t = k - i, r = line[i][1] + (line[i + 1][1] - line[i][1]) * t, y = line[i][0] + (line[i + 1][0] - line[i][0]) * t, p = function(c) { return Math.sign(c) * Math.pow(Math.abs(c), 0.34); }; return [p(Math.sin(a)) * r * 1.22, y, p(Math.cos(a)) * r * 0.55]; }, 14, 72, INDIGO, 1, 0);
        for (var i = 0; i < 6; i++) {
            put(-0.8 + i * 0.31, 0.27, rand(-0.03, 0.03), 0, 0, 0.62);
            [0.09, -0.09].forEach(function(y) { patch(function(u, v) { var a = v * 6.28319; return [Math.sin(a) * u * 0.3, y, Math.cos(a) * u * 0.34]; }, 6, 28, function(u, v) { return [0.5 + 0.5 * u * Math.sin(v * 6.28319), 0.5 + 0.5 * u * Math.cos(v * 6.28319), i / 6]; }, 6); });
            patch(function(u, v) { var a = v * 6.28319; return [Math.sin(a) * 0.3, -0.09 + 0.18 * u, Math.cos(a) * 0.34]; }, 2, 28, hex("#eeb23a"), 2);
        }
    });
    group("spoon", function() {
        patch(function(u, v) { var a = v * 6.28319; return [Math.sin(a) * u * 0.27, 0.05 + 0.07 * u * u, -1.05 + Math.cos(a) * u * 0.34]; }, 8, 28, BRASS, 3, 0);
        tube(function(t) { return [0, 0.12 + 0.05 * Math.sin(t * 3.1), -0.72 + t * 2.2]; }, function(t) { return [0.035 + 0.02 * t, 0.018]; }, 16, 8, BRASS, 3, 0);
        [0.42, 0.56].forEach(function(x) { tube(function(t) { return [x + (x > 0.5 ? 0.02 : -0.01) * t, 0.05, -1.3 + t * 2.8]; }, function(t) { return [0.018 + 0.022 * t, 0.016 + 0.014 * t]; }, 6, 8, BRASS, 3, 0); });
    });
    // 보자기 매듭
    var pal = (colors || ["#f6f3ea", "#e8717c", "#3f63b0", "#f4c04a", "#8fc3b5"]).map(hex);
    group("knot", function() {
        [[0.5, 1.5, pal[1]], [0.5 + Math.PI, 1.42, pal[2]], [2.2, 0.95, pal[3]], [2.2 + Math.PI, 1.0, pal[4]]].forEach(function(e, i) {
            var w = e[0], l = e[1];
            tube(function(t) { var out = 0.1 + t * l, up = 0.12 + (i < 2 ? 0.62 * Math.sin(t * 2.5) : 0.28 * Math.sin(t * 3.1)); return [Math.sin(w) * out + 0.12 * Math.sin(t * 5) * Math.cos(w), up, Math.cos(w) * out - 0.12 * Math.sin(t * 5) * Math.sin(w)]; }, function(t) { var k = Math.pow(Math.sin(Math.pow(t, 0.72) * 3.1), 0.8); return [0.05 + 0.36 * k, 0.05 + 0.1 * k * (1 - t)]; }, 22, 14, function(u, v) { var s = 0.86 + 0.14 * Math.sin(v * 31.4); return [e[2][0] * s, e[2][1] * s, e[2][2] * s]; }, 0, 0);
        });
        put(0, 0.2, 0, 0.3, 0.7, 0.2); orb(0.3, 0.22, 0.26, 12, 18, function(u, v) { var s = 0.84 + 0.16 * Math.sin(v * 44 + u * 9); return [pal[1][0] * s, pal[1][1] * s, pal[1][2] * s]; }, 0);
    });
    group("cloth", function() { var N = small ? 64 : 96; for (var i = 0; i < N; i++) for (var j = 0; j < N; j++) [[0, 0], [1, 0], [1, 1], [0, 0], [1, 1], [0, 1]].forEach(function(q) { push([(i + q[0]) / N * 2 - 1, 0, (j + q[1]) / N * 2 - 1], [0, 1, 0], [0, 0, 0], 0, 0); }); });
    group("ground", function() { [[-1, 1], [1, 1], [1, -1], [-1, 1], [1, -1], [-1, -1]].forEach(function(q) { push([q[0] * 40, -0.03, q[1] * 40], [0, 1, 0], [1, 1, 1], 0, 0); }); });
    group("steam", function() { for (var i = 0; i < 5; i++) [[-1, 0], [1, 0], [1, 1], [-1, 0], [1, 1], [-1, 1]].forEach(function(q) { push([Math.sin(i * 2.4) * 0.34, 0, Math.cos(i * 2.4) * 0.34], [q[0], q[1], i], [1, 1, 1], 0, 0); }); });

    // 조각보: 네모를 나누어 색천을 잇는다
    var sheet = document.createElement("canvas"), P = sheet.getContext("2d"), S = 1024;
    sheet.width = sheet.height = S;
    var tones = colors || ["#f6f3ea", "#e8717c", "#3f63b0", "#f4c04a", "#8fc3b5"], pieces = [];
    seed = 1207;
    (function cut(x, y, w, h, deep) {
        if (deep > 5 || (deep > 2 && rand() < 0.24) || Math.min(w, h) < 90) { pieces.push([x, y, w, h]); return; }
        var t = rand(0.3, 0.7), side = w > h * 1.15 || (h <= w * 1.15 && rand() > 0.5);
        if (side) { cut(x, y, w * t, h, deep + 1); cut(x + w * t, y, w * (1 - t), h, deep + 1); } else { cut(x, y, w, h * t, deep + 1); cut(x, y + h * t, w, h * (1 - t), deep + 1); }
    })(0, 0, S, S, 0);
    pieces.forEach(function(r, i) {
        var pick = rand(), tone = pick < 0.46 ? tones[0] : tones[1 + Math.floor(rand() * (tones.length - 1))];
        P.fillStyle = tone; P.fillRect(r[0], r[1], r[2], r[3]);
        P.fillStyle = "rgba(255,255,255," + rand(0, 0.3).toFixed(2) + ")"; P.fillRect(r[0], r[1], r[2], r[3]);
    });
    pieces.forEach(function(r) { P.strokeStyle = "rgba(255,255,255,0.75)"; P.lineWidth = 5; P.strokeRect(r[0], r[1], r[2], r[3]); P.strokeStyle = "rgba(70,50,50,0.28)"; P.lineWidth = 1; P.setLineDash([5, 4]); P.strokeRect(r[0] + 5, r[1] + 5, r[2] - 10, r[3] - 10); P.setLineDash([]); });
    var texture = function(source, unit) { var t = gl.createTexture(); gl.activeTexture(gl.TEXTURE0 + unit); gl.bindTexture(gl.TEXTURE_2D, t); if (source) { gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, source); gl.generateMipmap(gl.TEXTURE_2D); } [gl.TEXTURE_WRAP_S, gl.TEXTURE_WRAP_T].forEach(function(k) { gl.texParameteri(gl.TEXTURE_2D, k, gl.CLAMP_TO_EDGE); }); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, source ? gl.LINEAR_MIPMAP_LINEAR : gl.NEAREST); if (!source) gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.NEAREST); return t; };
    texture(sheet, 0);

    // 그림자 지도 두 장: 창으로 드는 빛, 바로 위에서 본 것(닿는 곳의 은은한 그늘)
    var maps = [2, 3].map(function(unit) {
        var t = texture(null, unit), f = gl.createFramebuffer(), d = gl.createRenderbuffer(), size = unit === 2 ? SIZE : SIZE / 2;
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, size, size, 0, gl.RGBA, gl.UNSIGNED_BYTE, null);
        gl.bindFramebuffer(gl.FRAMEBUFFER, f); gl.framebufferTexture2D(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0, gl.TEXTURE_2D, t, 0);
        gl.bindRenderbuffer(gl.RENDERBUFFER, d); gl.renderbufferStorage(gl.RENDERBUFFER, gl.DEPTH_COMPONENT16, size, size); gl.framebufferRenderbuffer(gl.FRAMEBUFFER, gl.DEPTH_ATTACHMENT, gl.RENDERBUFFER, d);
        gl.bindFramebuffer(gl.FRAMEBUFFER, null);
        return {frame: f, size: size};
    });
    var ortho = function(way, up, half, deep) { var f = norm(way), r = norm(cross(up, f)), u = cross(f, r), k = 1 / half; return [r[0] * k, u[0] * k, -f[0] / deep, 0, r[1] * k, u[1] * k, -f[1] / deep, 0, r[2] * k, u[2] * k, -f[2] / deep, 0, 0, 0, 0, 1]; };
    var SUN = norm([-0.72, 1, -0.62]);

    var MOVE = "attribute vec3 p, n, c; attribute vec2 m; uniform vec4 seat; uniform float yaw, eat, kind, time; uniform vec4 fold; const float B = " + B.toFixed(2) + ", H = " + H.toFixed(2) + ";" +
        "vec3 cloth(vec2 st) { float D = 2.0 * B + H; vec2 q = vec2(st.x + st.y, st.y - st.x) * D * 0.5, a = abs(q); bool wide = a.x > a.y; float s = max(a.x, a.y) - B; vec3 o = vec3(q.x, 0.0, q.y);" +
        " if (s > 0.0) { float side = wide ? sign(q.x) : sign(q.y), k = wide ? (q.x > 0.0 ? fold.x : fold.y) : (q.y > 0.0 ? fold.z : fold.w), b = wide ? q.y : q.x, across = mix(b, clamp(b, -B, B), smoothstep(0.0, 0.7, k)), out_ = 0.0, up = 0.0, ds = s / 16.0;" +
        "  for (int i = 0; i < 16; i++) { float l = (float(i) + 0.5) * ds, an = k * 1.5708 * (smoothstep(0.0, 0.5, l) + smoothstep(H - 0.25, H + 0.45, l)); out_ += cos(an) * ds; up += sin(an) * ds; }" +
        "  float air = sin(k * 3.14159); up += air * 0.16 * sin(s * 1.6 - time * 2.2 + b * 0.7) * s * 0.4; up += k * 0.09 * smoothstep(H, H + 1.5, s) * (1.0 + 0.5 * sin(b * 9.0) * (1.0 - smoothstep(H, D - B, s) * 0.4)) + (1.0 - k) * 0.015 * sin(q.x * 1.7) * sin(q.y * 1.9);" +
        "  o = wide ? vec3(side * (B + out_), up, across) : vec3(across, up, side * (B + out_)); }" +
        " return vec3((o.x + o.z) * 0.70711, o.y, (o.z - o.x) * 0.70711); }" +
        "vec3 world(out vec3 wn) { if (kind > 11.5) { vec2 e = vec2(0.006, 0.0); vec3 o = cloth(p.xz), x = cloth(p.xz - e.xy) - o, z = cloth(p.xz - e.yx) - o; wn = normalize(cross(z, x)); return o; }" +
        " vec3 q = p; if (m.y > 0.5) { q.xz *= 1.0 - eat * 0.96; q.y = mix(q.y, 0.04, eat); if (eat > 0.97) q.y = -99.0; } float cs = cos(yaw), sn = sin(yaw); q.xz = vec2(q.x * cs + q.z * sn, q.z * cs - q.x * sn); wn = vec3(n.x * cs + n.z * sn, n.y, n.z * cs - n.x * sn); return q * seat.w + seat.xyz; }";
    var VIEW = "precision highp float;" + MOVE + "uniform mat4 cam; uniform vec2 puff; varying vec3 w, nn, cc; varying vec2 mm; void main() { cc = c; mm = m; if (kind > 9.5 && kind < 10.5) { w = p * seat.w + seat.xyz; nn = n; float t = fract(time * 0.13 + n.z * 0.21); w.y += t * 1.5; gl_Position = cam * vec4(w, 1.0); gl_Position.xy += vec2(n.x * (0.5 + t * 0.6), n.y * 1.5 - 0.3) * puff * seat.w * gl_Position.w; cc = vec3(t, n.z, 0.0); return; } w = world(nn); if (kind > 11.5) cc = vec3(p.xz * 0.5 + 0.5, 0.0); gl_Position = cam * vec4(w, 1.0); }";
    var PAINT = "precision highp float; varying vec3 w, nn, cc; varying vec2 mm; uniform float kind, time, dim, shut; uniform vec3 sun, eye, ground; uniform mat4 sunCam, topCam; uniform sampler2D pic, sunMap, topMap;" +
        "float hash(vec2 p) { return fract(sin(dot(p, vec2(127.1, 311.7))) * 43758.5453); }" +
        "float noise(vec2 p) { vec2 i = floor(p), f = fract(p); f = f * f * (3.0 - 2.0 * f); return mix(mix(hash(i), hash(i + vec2(1, 0)), f.x), mix(hash(i + vec2(0, 1)), hash(i + vec2(1, 1)), f.x), f.y); }" +
        "float open(vec4 c) { return dot(c, vec4(1.0, 1.0 / 255.0, 1.0 / 65025.0, 1.0 / 16581375.0)); }" +
        "float lit(sampler2D map, mat4 cam, vec3 p, float r, float bias) { vec3 q = (cam * vec4(p, 1.0)).xyz * 0.5 + 0.5; if (q.x < 0.0 || q.x > 1.0 || q.y < 0.0 || q.y > 1.0) return 1.0; float s = 0.0, a = hash(gl_FragCoord.xy) * 6.28; for (int i = 0; i < 16; i++) { float f = float(i), d = sqrt((f + 0.5) / 16.0) * r, t = a + f * 2.39996; s += step(q.z - bias, open(texture2D(map, q.xy + vec2(cos(t), sin(t)) * d))); } return s / 16.0; }" +
        "void main() {" +
        " if (kind > 9.5 && kind < 10.5) { vec2 q = vec2(nn.x, nn.y); float t = cc.x, f = noise(vec2(q.x * 1.6 + cc.y * 7.0, q.y * 2.0 - time * 0.5)) * noise(vec2(q.x * 3.0 - cc.y * 3.0, q.y * 3.4 - time * 0.8)); float a = f * 1.5 * smoothstep(1.0, 0.1, abs(q.x)) * smoothstep(0.0, 0.3, q.y) * smoothstep(1.0, 0.45, q.y) * sin(t * 3.14159) * dim; gl_FragColor = vec4(vec3(a), a); return; }" +
        " vec3 n = normalize(nn), v = normalize(eye - w); if (dot(n, v) < 0.0) n = -n;" +
        " vec3 a = cc; float gloss = 0.0, metal = 0.0, soft = 0.0, m = kind > 8.5 ? -1.0 : mm.x;" +
        " if (kind > 11.5) { a = pow(texture2D(pic, cc.xy).rgb, vec3(2.2)); vec2 q = cc.xy * 900.0; a *= 0.95 + 0.025 * sin(q.x) + 0.025 * sin(q.y); float k = noise(cc.xy * 9.0) * 0.6 + noise(cc.xy * 23.0) * 0.4; n = normalize(n + vec3(k - 0.5, 0.0, noise(cc.yx * 11.0) - 0.5) * (0.16 + 0.34 * shut)); soft = 0.25; }" +
        " else if (kind > 8.5) a = ground;" +
        " else if (m < 0.5) ;" +
        " else if (m < 1.5) gloss = 0.7;" +
        " else if (m < 2.5) gloss = 0.5;" +
        " else if (m < 3.5) metal = 1.0;" +
        " else if (m < 4.5) { n = normalize(vec3(0.07 * sin(w.x * 7.0 + time * 1.9) + 0.06 * sin(w.z * 9.0 - time * 1.4), 1.0, 0.07 * cos(w.z * 6.0 + time * 1.6))); float o = smoothstep(0.62, 0.7, noise(w.xz * 9.0 + time * 0.08)); a = mix(a * (0.8 + 0.4 * noise(w.xz * 4.0)), vec3(0.75, 0.3, 0.04), o * 0.5); gloss = 0.22; }" +
        " else if (m < 5.5) { vec2 q = cc.xy * 2.0 - 1.0; float r = length(q), t = atan(q.y, q.x), hole = smoothstep(0.1, 0.085, r); float k = floor(t / 0.7854 + 0.5) * 0.7854; vec2 o = vec2(cos(k), sin(k)) * 0.56; vec2 e = q - o; e = vec2(e.x * cos(k) + e.y * sin(k), e.y * cos(k) - e.x * sin(k)); hole = max(hole, smoothstep(1.06, 0.94, length(e / vec2(0.2, 0.135)))); if (hole > 0.5) discard; a = mix(vec3(0.56, 0.3, 0.1), vec3(0.3, 0.12, 0.03), smoothstep(0.7, 1.0, r) + 0.3 * noise(q * 9.0)) * cc.z; gloss = 0.25; }" +
        " else if (m < 6.5) { vec2 q = cc.xy * 2.0 - 1.0; float r = length(q), t = atan(q.y, q.x) / 6.28319, sp = fract(r * 4.2 - t + cc.z), line = smoothstep(0.1, 0.0, abs(sp - 0.5) - 0.02); a = mix(vec3(0.92, 0.62, 0.13), vec3(0.72, 0.34, 0.03), line * 0.8); float d = noise(q * 13.0 + cc.z * 40.0); a = mix(a, vec3(0.13, 0.36, 0.05), smoothstep(0.76, 0.8, d)); a = mix(a, vec3(0.8, 0.2, 0.03), smoothstep(0.78, 0.82, noise(q * 12.0 + 31.0 + cc.z * 9.0))); gloss = 0.25; }" +
        " else if (m < 7.5) { soft = 0.6; gloss = 0.3; }" +
        " float nl = max(0.0, dot(n, sun)), s = lit(sunMap, sunCam, w + n * 0.02, 0.0026, 0.0028), up = lit(topMap, topCam, w + n * 0.03, 0.03, 0.006);" +
        " float ao = mix(1.0, 0.42 + 0.58 * up, 0.3 + 0.7 * max(0.0, n.y));" +
        " vec3 light = vec3(0.6, 0.68, 0.8) * (0.62 + 0.3 * n.y) * ao + vec3(1.0, 0.93, 0.8) * mix(nl, nl * 0.7 + 0.3, soft) * s * 1.12;" +
        " vec3 r = reflect(-v, n); float box = smoothstep(0.8, 0.88, dot(r, normalize(vec3(-0.55, 0.8, -0.35)))) * mix(0.35, 1.0, s) + 0.35 * smoothstep(0.86, 0.96, dot(r, normalize(vec3(0.7, 0.6, 0.35)))), air = 0.22 + 0.5 * smoothstep(-0.2, 1.0, r.y), fr = 0.04 + 0.96 * pow(1.0 - max(0.0, dot(n, v)), 5.0);" +
        " vec3 c = a * light;" +
        " c += gloss * (box * 0.55 + air * fr * ao);" +
        " if (metal > 0.5) c = a * (0.2 + air * 0.9 * ao + box * 1.3 + light * 0.32);" +
        " c *= dim; c = c / (1.0 + max(max(c.r, c.g), c.b) * 0.14); gl_FragColor = vec4(pow(c, vec3(1.0 / 2.2)), 1.0); }";
    var DEEP = "precision highp float;" + MOVE + "uniform mat4 cam; varying float z; void main() { vec3 wn; gl_Position = cam * vec4(world(wn), 1.0); z = gl_Position.z * 0.5 + 0.5; }";
    var DEEP_PAINT = "precision highp float; varying float z; void main() { vec4 e = fract(clamp(z, 0.0, 0.9999) * vec4(1.0, 255.0, 65025.0, 16581375.0)); e -= e.yzww * vec4(1.0 / 255.0, 1.0 / 255.0, 1.0 / 255.0, 0.0); gl_FragColor = e; }";
    var make = function(vs, fs) {
        var pr = gl.createProgram(), u = {};
        [[gl.VERTEX_SHADER, vs], [gl.FRAGMENT_SHADER, fs]].forEach(function(row) { var s = gl.createShader(row[0]); gl.shaderSource(s, row[1]); gl.compileShader(s); if (!gl.getShaderParameter(s, gl.COMPILE_STATUS)) console.error(gl.getShaderInfoLog(s)); gl.attachShader(pr, s); });
        ["p", "n", "c", "m"].forEach(function(name, i) { gl.bindAttribLocation(pr, i, name); });
        gl.linkProgram(pr);
        for (var i = gl.getProgramParameter(pr, gl.ACTIVE_UNIFORMS) - 1; i >= 0; i--) { var name = gl.getActiveUniform(pr, i).name; u[name] = gl.getUniformLocation(pr, name); }
        return {pr: pr, u: u};
    };
    var A = make(VIEW, PAINT), D = make(DEEP, DEEP_PAINT), view = null, last = "", NAMES = ["rice", "pot", "kimchi", "kkakdugi", "namul", "lotus", "bean", "anchovy", "egg", "spoon"];
    for (var k = 0; k < 4; k++) gl.enableVertexAttribArray(k);
    gl.enable(gl.DEPTH_TEST);
    var bind = function(name) { var g = groups[name]; gl.bindBuffer(gl.ARRAY_BUFFER, g.buffer); [[3, 0], [3, 3], [3, 6], [2, 9]].forEach(function(row, i) { gl.vertexAttribPointer(i, row[0], gl.FLOAT, false, 44, row[1] * 4); }); return g.count; };
    var show = function(P, name, kind, x, y, z, yaw, size, eat) { gl.uniform1f(P.u.kind, kind); gl.uniform4f(P.u.seat, x, y, z, size); gl.uniform1f(P.u.yaw, yaw); gl.uniform1f(P.u.eat, eat || 0); gl.drawArrays(gl.TRIANGLES, 0, bind(name)); };

    // 상태: dishes 는 그릇마다 [x, z, 돌린 각도, 크기, 먹은 정도, 높이], fold 는 네 귀의 접힌 정도, knot 은 매듭 크기
    function draw(s) {
        var ratio2 = Math.min(window.innerWidth < 769 ? 2 : 1.6, window.devicePixelRatio || 1), W = Math.round(canvas.offsetWidth * ratio2), Hh = Math.round(canvas.offsetHeight * ratio2);
        if (canvas.width !== W || canvas.height !== Hh) { canvas.width = W; canvas.height = Hh; }
        var things = function(P) {
            if (s.fold) { gl.uniform4fv(P.u.fold, s.fold); show(P, "cloth", 12, 0, 0, 0, 0, 1); }
            if (s.knot > 0.01) show(P, "knot", 0, 0, H + 0.12, 0, 0.785, s.knot);
            s.dishes.forEach(function(d, i) { if (d && d[3] > 0.01) show(P, NAMES[i], 0, d[0], d[5] || 0, d[1], d[2], d[3], d[4]); });
        };
        var half = s.half || 8.8, lights = [ortho(SUN, [0, 0, -1], half, 12), ortho([0, 1, 0], [0, 0, -1], half * 0.8, 9)], key = JSON.stringify([s.fold, s.knot, s.dishes, half]), moving = s.fold && s.fold.some(function(f) { return f > 0.01 && f < 0.99; });
        if (key !== last || moving) {
            last = key;
            gl.useProgram(D.pr); gl.disable(gl.BLEND); gl.uniform1f(D.u.time, s.time);
            maps.forEach(function(map, i) { gl.bindFramebuffer(gl.FRAMEBUFFER, map.frame); gl.viewport(0, 0, map.size, map.size); gl.clearColor(1, 1, 1, 1); gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT); gl.uniformMatrix4fv(D.u.cam, false, lights[i]); things(D); });
            gl.bindFramebuffer(gl.FRAMEBUFFER, null);
        }
        var c = s.cam, ratio = canvas.width / canvas.height, cp = Math.cos(c.pitch), out = [Math.sin(c.yaw) * cp, Math.sin(c.pitch), Math.cos(c.yaw) * cp], eye = [0, 1, 2].map(function(k) { return c.at[k] + out[k] * c.dist; });
        var r = [Math.cos(c.yaw), 0, -Math.sin(c.yaw)], u = cross(out, r), dot = function(a) { return a[0] * eye[0] + a[1] * eye[1] + a[2] * eye[2]; }, near = Math.max(0.5, c.dist * 0.3), far = c.dist + 60, zz = (far + near) / (far - near), zw = 2 * far * near / (far - near), M = [], fx = F / ratio;
        for (var k = 0; k < 3; k++) M.push(r[k] * fx - out[k] * c.x, u[k] * F - out[k] * c.y, -out[k] * zz, -out[k]);
        M.push(-dot(r) * fx + dot(out) * c.x, -dot(u) * F + dot(out) * c.y, dot(out) * zz - zw, dot(out));
        view = M;
        gl.viewport(0, 0, canvas.width, canvas.height); gl.clearColor(0, 0, 0, 1); gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);
        gl.useProgram(A.pr); gl.disable(gl.BLEND); gl.depthMask(true);
        gl.uniformMatrix4fv(A.u.cam, false, M); gl.uniformMatrix4fv(A.u.sunCam, false, lights[0]); gl.uniformMatrix4fv(A.u.topCam, false, lights[1]);
        gl.uniform1i(A.u.pic, 0); gl.uniform1i(A.u.sunMap, 2); gl.uniform1i(A.u.topMap, 3); gl.uniform3fv(A.u.sun, SUN); gl.uniform3fv(A.u.eye, eye); gl.uniform3fv(A.u.ground, s.ground);
        gl.uniform1f(A.u.time, s.time); gl.uniform1f(A.u.dim, s.dim || 1); gl.uniform1f(A.u.shut, s.fold ? (s.fold[0] + s.fold[1] + s.fold[2] + s.fold[3]) / 4 : 0);
        show(A, "ground", 9, 0, 0, 0, 0, 1);
        things(A);
        gl.enable(gl.BLEND); gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA); gl.depthMask(false);
        gl.uniform2f(A.u.puff, F / c.dist / ratio, F / c.dist);
        [0, 1].forEach(function(i) { var d = s.dishes[i]; if (d && d[3] > 0.5 && d[4] < 0.1 && s.steam > 0) show(A, "steam", 10, d[0], (d[5] || 0) + 0.7, d[1], 0, i ? 1 : 0.7); });
        gl.depthMask(true); gl.disable(gl.BLEND);
    }

    return {
        draw: draw, hex: hex, names: NAMES, size: {rice: 0.85, pot: 1.2, kimchi: 1, kkakdugi: 0.8, namul: 0.75, lotus: 0.95, bean: 0.62, anchovy: 0.72, egg: 0.62, spoon: 1.3},
        spot: function(p) { if (!view) return [0, 0]; var q = [0, 1, 3].map(function(k) { return view[k] * p[0] + view[4 + k] * p[1] + view[8 + k] * p[2] + view[12 + k]; }); return [(q[0] / q[2] * 0.5 + 0.5) * canvas.offsetWidth, (0.5 - q[1] / q[2] * 0.5) * canvas.offsetHeight]; }
    };
}
