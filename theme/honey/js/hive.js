// 밀원 테마의 3D 양봉장. 바깥 프로그램을 쓰지 않고 WebGL 로 그린다. 풀밭에서는 길이 1 이 10센티미터, 벌집 속에서는 방 하나의 폭이다. 위가 +y, 벌통의 문이 +z 쪽이다.
// siteHive(canvas) 는 {draw(상태), spot(자리), label(꽃 이름, 뜬 때), 자리들, 행렬 함수} 를 준다. 상태에 담는 것은 draw 위에 적었다.
function siteHive(canvas) {
    var gl = canvas.getContext("webgl", {alpha: false, antialias: true});
    if (!gl) return null;

    var small = window.innerWidth < 769, groups = {}, now = null, mat = null, seed = 7, TAU = 6.283185;
    var rand = function(a, b) { seed = (seed * 16807) % 2147483647; var r = seed / 2147483647; return a === undefined ? r : a + (b - a) * r; };
    var hex = function(s) { var n = parseInt(s.trim().replace("#", ""), 16); return [n >> 16 & 255, n >> 8 & 255, n & 255].map(function(v) { return Math.pow(v / 255, 2.2); }); };
    var mix = function(a, b, t) { return a.map(function(v, k) { return v + (b[k] - v) * t; }); }, clamp = function(v, a, b) { return Math.min(b, Math.max(a, v)); };
    var dot = function(a, b) { return a[0] * b[0] + a[1] * b[1] + a[2] * b[2]; }, cross = function(a, b) { return [a[1] * b[2] - a[2] * b[1], a[2] * b[0] - a[0] * b[2], a[0] * b[1] - a[1] * b[0]]; };
    var sub = function(a, b) { return [a[0] - b[0], a[1] - b[1], a[2] - b[2]]; }, norm = function(v) { var l = Math.hypot(v[0], v[1], v[2]) || 1; return [v[0] / l, v[1] / l, v[2] / l]; };

    // 옮기고 돌리는 표(세로로 적은 4x4)
    var times = function(a, b) { var o = [], i, j; for (i = 0; i < 4; i++) for (j = 0; j < 4; j++) o.push(a[j] * b[i * 4] + a[4 + j] * b[i * 4 + 1] + a[8 + j] * b[i * 4 + 2] + a[12 + j] * b[i * 4 + 3]); return o; };
    var move = function(x, y, z) { return [1, 0, 0, 0, 0, 1, 0, 0, 0, 0, 1, 0, x, y, z, 1]; }, size = function(x, y, z) { return [x, 0, 0, 0, 0, y === undefined ? x : y, 0, 0, 0, 0, z === undefined ? x : z, 0, 0, 0, 0, 1]; };
    var spin = function(v, a) { v = norm(v); var c = Math.cos(a), s = Math.sin(a), t = 1 - c, x = v[0], y = v[1], z = v[2]; return [t * x * x + c, t * x * y + s * z, t * x * z - s * y, 0, t * x * y - s * z, t * y * y + c, t * y * z + s * x, 0, t * x * z + s * y, t * y * z - s * x, t * z * z + c, 0, 0, 0, 0, 1]; };
    var face = function(at, ahead, up, s) { var f = norm(ahead), r = norm(cross(up, f)), u = cross(f, r); return [r[0] * s, r[1] * s, r[2] * s, 0, u[0] * s, u[1] * s, u[2] * s, 0, f[0] * s, f[1] * s, f[2] * s, 0, at[0], at[1], at[2], 1]; }; // ahead 쪽을 보고 선다
    var apply = function(m, p) { return [0, 1, 2].map(function(k) { return m[k] * p[0] + m[4 + k] * p[1] + m[8 + k] * p[2] + m[12 + k]; }); };

    // ------------------------------------------------------------------ 모양 만들기: 꼭짓점마다 자리 3, 방향 3, 색 3, 재질과 덧붙는 값 4
    // 재질: 0 무광, 1 칠한 나무, 2 쇠, 3 매끈한 것, 4 나무, 5 땅, 6 먼 산, 7 벌, 8 밀랍, 9 벌집 속 꿀, 10 천, 11 꽃잎과 잎, 12 날개, 13 유리, 14 병 속 꿀, 15 글씨, 16 흐르는 꿀, 17 빵, 18 꽃가루, 19 빛을 받지 않고 그림자만 지는 바탕
    var push = function(p, n, c, m, a, b, d) {
        if (mat) { p = apply(mat, p); n = [0, 1, 2].map(function(k) { return mat[k] * n[0] + mat[4 + k] * n[1] + mat[8 + k] * n[2]; }); }
        now.push(p[0], p[1], p[2], n[0], n[1], n[2], c[0], c[1], c[2], m || 0, a || 0, b || 0, d || 0);
    };
    var QUAD = [[0, 0], [1, 0], [1, 1], [0, 0], [1, 1], [0, 1]];
    var patch = function(fn, nu, nv, color, m, flip, uv) { // fn(u, v) 가 주는 면. uv 이면 u, v 를 함께 적는다
        var at = [], e = 0.002, i, j;
        for (i = 0; i <= nu; i++) for (j = 0; j <= nv; j++) {
            var u = i / nu, v = j / nv, p = fn(u, v), a = fn(u + e > 1 ? u - e : u + e, v), b = fn(u, v + e > 1 ? v - e : v + e), su = u + e > 1 ? -1 : 1, sv = v + e > 1 ? -1 : 1, n = cross(sub(b, p), sub(a, p)), k = su * sv * (flip ? -1 : 1);
            at.push([p, Math.hypot(n[0], n[1], n[2]) < 1e-13 ? null : norm([n[0] * k, n[1] * k, n[2] * k]), typeof color === "function" ? color(u, v) : color, typeof m === "function" ? m(u, v) : m, uv ? u : 0, uv ? v : 0]);
        }
        var g = function(i, j) { return at[i * (nv + 1) + j]; };
        for (i = 0; i < nu; i++) for (j = 0; j < nv; j++) QUAD.forEach(function(q) { var o = g(i + q[0], j + q[1]), n = o[1] || g(i + 1 - q[0], j)[1] || g(i, j + 1 - q[1])[1] || [0, 1, 0]; push(o[0], n, o[2], o[3], o[4], o[5]); });
    };
    var tube = function(path, r, nu, nv, color, m) {
        patch(function(u, v) {
            var p = path(u), d = norm(sub(path(Math.min(1, u + 0.01)), path(Math.max(0, u - 0.01)))), s = norm(cross(d, Math.abs(d[1]) > 0.95 ? [1, 0, 0] : [0, 1, 0])), t = cross(s, d), w = typeof r === "function" ? r(u) : [r, r], a = v * TAU;
            return [0, 1, 2].map(function(k) { return p[k] + s[k] * Math.cos(a) * w[0] + t[k] * Math.sin(a) * w[1]; });
        }, nu, nv, color, m, true);
    };
    var pipe = function(a, b, r1, r2, color, m, seg) {
        var d = norm(sub(b, a)), s = norm(cross(d, Math.abs(d[1]) > 0.95 ? [1, 0, 0] : [0, 1, 0])), t = cross(s, d), n = seg || 12;
        var at = function(k, i) { var q = i / n * TAU, c = Math.cos(q), z = Math.sin(q), o = k ? b : a, r = k ? r2 : r1; return [[0, 1, 2].map(function(j) { return o[j] + (s[j] * c + t[j] * z) * r; }), [0, 1, 2].map(function(j) { return s[j] * c + t[j] * z; })]; };
        for (var i = 0; i < n; i++) {
            QUAD.forEach(function(q) { var o = at(q[0], i + q[1]); push(o[0], o[1], color, m); });
            if (n > 6) { [i, i + 1].forEach(function(j) { push(at(0, j)[0], [-d[0], -d[1], -d[2]], color, m); }); push(a, [-d[0], -d[1], -d[2]], color, m); [i, i + 1].forEach(function(j) { push(at(1, j)[0], d, color, m); }); push(b, d, color, m); }
        }
    };
    var orb = function(x, y, z, rx, ry, rz, nu, nv, color, m) { patch(function(u, v) { var a = u * Math.PI, b = v * TAU; return [x + Math.sin(a) * Math.sin(b) * rx, y + Math.cos(a) * ry, z + Math.sin(a) * Math.cos(b) * rz]; }, nu, nv, color, m); };
    var box = function(x, y, z, w, h, d, color, m) {
        [[0, 1, 2], [1, 2, 0], [2, 0, 1]].forEach(function(ax) { [-1, 1].forEach(function(s) {
            var half = [w / 2, h / 2, d / 2], n = [0, 0, 0]; n[ax[0]] = s;
            [[-1, -1], [1, -1], [1, 1], [-1, -1], [1, 1], [-1, 1]].forEach(function(q) { var p = [x, y, z]; p[ax[0]] += s * half[ax[0]]; p[ax[1]] += q[0] * half[ax[1]]; p[ax[2]] += q[1] * half[ax[2]]; push(p, n, color, m); });
        }); });
    };
    var turn = function(list, seg, color, m, round) { // 옆모습을 돌린 것. list 는 [반지름, 높이]. round(각도) 는 둥근 정도(육각 병)
        var N = list.map(function(p, i) { var a = list[Math.max(0, i - 1)], b = list[Math.min(list.length - 1, i + 1)]; return norm([b[1] - a[1], a[0] - b[0], 0]); }), R = round || function() { return 1; };
        for (var i = 0; i < list.length - 1; i++) for (var j = 0; j < seg; j++) QUAD.forEach(function(q) {
            var k = i + q[0], p = list[k], n = N[k], t = (j + q[1]) / seg * TAU, c = Math.cos(t), s = Math.sin(t), r = R(t), dr = (R(t + 0.01) - R(t - 0.01)) / 0.02, x = c * r + s * dr, z = s * r - c * dr, l = Math.hypot(x, z) || 1;
            push([p[0] * c * r, p[1], p[0] * s * r], norm([n[0] * x / l, n[1], n[0] * z / l]), color, m, p[1], t);
        });
    };
    var curve = function(list) { return function(t) { var k = clamp(t, 0, 1) * (list.length - 1), i = Math.min(list.length - 2, Math.floor(k)), f = k - i, p = list[Math.max(0, i - 1)], a = list[i], b = list[i + 1], c = list[Math.min(list.length - 1, i + 2)]; return a.map(function(v, j) { return 0.5 * (2 * v + (b[j] - p[j]) * f + (2 * p[j] - 5 * v + 4 * b[j] - c[j]) * f * f + (3 * v - p[j] - 3 * b[j] + c[j]) * f * f * f); }); }; };
    var hair = function(at, d, len, w, c0, c1, m) { var s = norm(cross(d, [rand(-1, 1), rand(-1, 1), rand(-1, 1)])); push([at[0] - s[0] * w, at[1] - s[1] * w, at[2] - s[2] * w], d, c0, m); push([at[0] + s[0] * w, at[1] + s[1] * w, at[2] + s[2] * w], d, c0, m); push([at[0] + d[0] * len, at[1] + d[1] * len, at[2] + d[2] * len], d, c1, m); };
    var FLOATS = 13, waiting = [], group = function(name, kind, fn) { groups[name] = {kind: kind, fn: fn, count: 1}; waiting.push(name); }; // 처음 그릴 때나 한가할 때 만든다
    var build = function(g) { var keep = now; now = []; mat = null; g.fn(); g.fn = null; g.buffer = g.buffer || gl.createBuffer(); gl.bindBuffer(gl.ARRAY_BUFFER, g.buffer); gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(now), gl.STATIC_DRAW); g.count = now.length / FLOATS; now = keep; };
    var warm = function() { while (waiting.length) { var g = groups[waiting.shift()]; if (g && g.fn) { build(g); return true; } } return false; };
    var ONE = [1, 1, 1], WHITE = hex("#f6f4ec"), STEEL = hex("#c9cfce"), DARK = hex("#1f1812"), WOOD = hex("#c99a62"), OAK = hex("#a06c38"), Q = small ? 0.6 : 1, seg = function(n) { return Math.max(6, Math.round(n * Q)); };

    // ------------------------------------------------------------------ 자리: 벌통 다섯이 z=0 에 서고(가운데가 7번), 꽃가지는 오른쪽 멀리, 식탁은 왼쪽 앞
    var DOOR = [0, 1.42, 2.95], BLOOM = [62, 8, 26], TABLE = [-24, 7, 20], RISE = function(x, z) { var r = Math.max(0, Math.hypot(x - 10, z - 10) - 90); return r * r * 0.00028 + Math.sin(x * 0.021 + 1) * Math.cos(z * 0.027) * Math.min(1, r / 60) * 5; };
    var BOXES = [[-15, "#b7d6bd"], [-7.5, "#a8cde4"], [0, "#f5cf52"], [7.6, "#f6f1e4"], [15.2, "#eaa58c"]];
    group("hives", "mesh", function() {
        BOXES.forEach(function(b, i) {
            var x = b[0], c = hex(b[1]), lean = [0.02, -0.015, 0, 0.018, -0.02][i], tall = [2, 1, 2, 2, 1][i]; mat = times(move(x, 0, [0.3, -0.4, 0, 0.5, -0.2][i]), spin([0, 1, 0], lean * 2.4));
            box(-1.6, 0.5, 0, 0.5, 1.0, 5.2, hex("#8f877a"), 4); box(1.6, 0.5, 0, 0.5, 1.0, 5.2, hex("#8f877a"), 4); box(0, 1.1, 0.35, 4.5, 0.2, 6.0, mix(c, DARK, 0.1), 1);
            box(0, 1.36, 2.42, 3.5, 0.3, 0.2, hex("#120b05"), 0); [-1.95, 1.95].forEach(function(s) { box(s, 1.36, 0, 0.3, 0.32, 5.0, c, 1); }); box(0, 1.36, -0.2, 3.7, 0.32, 4.6, hex("#120b05"), 0);
            for (var k = 0; k < tall; k++) { var y = 1.53 + k * 2.42 + 1.2; box(0, y, 0, 4.2, 2.38, 5.0, c, 1); box(0, y - 1.2, 0, 4.12, 0.06, 4.92, hex("#3a2c1a"), 0); box(0, y + 0.42, 2.5, 1.1, 0.26, 0.05, mix(c, DARK, 0.45), 1); [-1, 1].forEach(function(s) { box(s * 2.1, y + 0.42, 0, 0.05, 0.26, 1.1, mix(c, DARK, 0.45), 1); [-1, 1].forEach(function(t) { box(s * 1.72, y + t * 0.7, 2.505, 0.07, 0.07, 0.02, hex("#7d7566"), 2); }); }); }
            var top = 1.53 + tall * 2.42; box(0, top + 0.22, 0, 4.62, 0.56, 5.42, hex("#dfe3e2"), 3); box(0, top + 0.52, 0, 4.66, 0.05, 5.46, hex("#eef1f0"), 3); if (i !== 2) { orb(rand(-0.8, 0.8), top + 0.86, rand(-1, 1), 0.8, 0.42, 0.6, 14, 18, hex("#9a958b"), 5); }
            var v0 = i / 5; QUAD.forEach(function(q) { push([-1.75 + q[0] * 0.75, 1.75 + q[1] * 0.9, 2.52], [0, 0, 1], [0.72 + q[0] * 0.225, 1 - (v0 + (1 - q[1]) / 5), 0], 15); });
        }); mat = null;
    });

    // ------------------------------------------------------------------ 벌. 길이가 1.4(센티미터), 머리가 +z 쪽
    var GOLD = hex("#c98a2b"), BROWN = hex("#2a170a"), FUZZ = hex("#d8ab5e"), PALE = hex("#ecd3a0");
    var beeBody = function(fine) {
        var a = fine ? 1 : 0.42, S = function(n) { return Math.max(5, Math.round(n * a)); };
        patch(function(u, v) { var t = u, r = 0.235 * Math.pow(Math.sin(Math.PI * Math.min(1, 0.06 + t * 0.94) * (0.5 + 0.5 * t)), 0.62) * (1 - 0.12 * t), b = v * TAU, seam = 1 - 0.05 * Math.pow(Math.max(0, Math.cos(t * TAU * 6)), 8); r *= seam; return [Math.sin(b) * r * 1.03, Math.cos(b) * r * 0.92 - 0.02 - 0.13 * t * t, 0.0 - 0.86 * t]; }, S(54), S(28), function(u) {
            var k = u * 6, f = k - Math.floor(k), dark = Math.floor(k) >= 5 ? 1 : f > 0.56 - 0.05 * k ? 1 : 0; return f < 0.1 && k < 5 && k > 0.6 ? PALE : dark ? BROWN : mix(GOLD, hex("#8a4a12"), k / 6); }, 7, true); // 배: 마디 여섯
        orb(0, 0.02, 0.19, 0.2, 0.19, 0.225, S(18), S(24), hex("#4a2f14"), 7); orb(0, -0.02, 0.475, 0.165, 0.155, 0.095, S(16), S(22), hex("#20140a"), 7);
        [-1, 1].forEach(function(s) { orb(s * 0.132, 0.0, 0.475, 0.052, 0.112, 0.078, S(12), S(14), hex("#0c0806"), 3); tube(curve([[s * 0.04, 0.05, 0.56], [s * 0.09, 0.1, 0.66], [s * 0.1, 0.11, 0.68], [s * 0.15, 0.03, 0.84], [s * 0.17, -0.04, 0.95]]), 0.013, S(16), S(7), BROWN, 7); pipe([s * 0.03, -0.12, 0.52], [s * 0.012, -0.21, 0.56], 0.022, 0.012, hex("#5a3515"), 7, S(8)); });
        pipe([0, -0.14, 0.53], [0, -0.29, 0.56], 0.014, 0.006, hex("#7a3d14"), 7, S(7));
        var many = fine ? (small ? 620 : 1700) : 90, i, u, v, d;
        for (i = 0; i < many; i++) { u = Math.acos(rand(-1, 1)); v = rand(0, TAU); d = [Math.sin(u) * Math.sin(v), Math.cos(u), Math.sin(u) * Math.cos(v)]; hair([d[0] * 0.19, 0.02 + d[1] * 0.18, 0.19 + d[2] * 0.215], norm([d[0], d[1] + 0.1, d[2] - 0.35]), rand(0.05, 0.1), fine ? 0.0055 : 0.02, hex("#7a5426"), mix(FUZZ, PALE, rand()), 7); }
        for (i = 0; i < many * 0.4; i++) { v = rand(0, TAU); u = rand(-1, 1); d = norm([Math.sin(v), Math.cos(v), 0.4 + u * 0.4]); hair([d[0] * 0.14, d[1] * 0.13 - 0.01, 0.47 + d[2] * 0.04], d, rand(0.03, 0.06), fine ? 0.005 : 0.016, hex("#7a5426"), PALE, 7); }
        if (fine) for (i = 0; i < many * 0.7; i++) { u = rand(0.02, 0.8); v = rand(0, TAU); var r = 0.215 * Math.pow(Math.sin(Math.PI * (0.06 + u * 0.94) * (0.5 + 0.5 * u)), 0.62); hair([Math.sin(v) * r, Math.cos(v) * r * 0.9 - 0.02 - 0.13 * u * u, -0.86 * u], norm([Math.sin(v), Math.cos(v), -1.8]), rand(0.03, 0.06), 0.004, FUZZ, PALE, 7); }
    };
    var LEG = function(list, r, n) { tube(curve(list), function(t) { var w = r * (1 - 0.6 * t) * (1 + 0.35 * Math.sin(t * 9.4)); return [w, w]; }, n || seg(18), 7, hex("#3a2210"), 7); };
    group("bee", "mesh", function() { beeBody(true); });
    group("bee_s", "mesh", function() { beeBody(false); [-1, 1].forEach(function(s) { [[0.3, 0.45], [0.18, 0.1], [0.05, -0.3]].forEach(function(q) { LEG([[s * 0.1, -0.12, q[0]], [s * 0.34, -0.06, (q[0] + q[1]) / 2], [s * 0.46, -0.3, q[1]]], 0.03, 6); }); }); });
    var SITS = function(s) { return [[[[s * 0.08, -0.13, 0.32], [s * 0.24, -0.1, 0.42], [s * 0.3, -0.24, 0.52], [s * 0.36, -0.29, 0.6]], 0.026], [[[s * 0.1, -0.14, 0.2], [s * 0.34, -0.06, 0.18], [s * 0.44, -0.24, 0.12], [s * 0.52, -0.3, 0.14]], 0.028], [[[s * 0.1, -0.14, 0.06], [s * 0.32, -0.02, -0.12], [s * 0.42, -0.2, -0.36], [s * 0.46, -0.31, -0.5]], 0.036]]; };
    [1, -1].forEach(function(k) { group(k > 0 ? "legs_a" : "legs_b", "mesh", function() { [-1, 1].forEach(function(s) { SITS(s).forEach(function(l, i) { if ((i % 2 ? -s : s) === k) LEG(l[0], l[1]); }); }); }); }); // 셋씩 번갈아 딛는다
    group("legs_fly", "mesh", function() { [-1, 1].forEach(function(s) { LEG([[s * 0.08, -0.13, 0.32], [s * 0.15, -0.24, 0.4], [s * 0.1, -0.3, 0.3]], 0.024); LEG([[s * 0.1, -0.14, 0.18], [s * 0.22, -0.26, 0.12], [s * 0.18, -0.38, 0.0]], 0.026); LEG([[s * 0.1, -0.14, 0.05], [s * 0.23, -0.2, -0.12], [s * 0.2, -0.36, -0.32], [s * 0.16, -0.46, -0.52]], 0.036); }); });
    group("pollen", "mesh", function() { orb(0, 0, 0, 1, 1.35, 1, 16, 20, ONE, 18); });
    group("wing", "clear", function() { // 뿌리가 0 이고 +x 로 뻗는다. 앞날개와 뒷날개
        patch(function(u, v) { var w = 0.17 * Math.pow(Math.sin(Math.PI * Math.min(1, 0.05 + u * 0.93)), 0.6) * (0.55 + 0.6 * u); return [u * 0.98, 0, 0.05 - 0.1 * u + (v - 0.35) * w * 2]; }, 26, 8, ONE, 12, false, true);
        patch(function(u, v) { var w = 0.12 * Math.pow(Math.sin(Math.PI * Math.min(1, 0.05 + u * 0.93)), 0.6); return [u * 0.68, -0.012, -0.08 - 0.13 * u + (v - 0.6) * w * 2]; }, 20, 6, ONE, 12, false, true);
    });
    group("bee_far", "mesh", function() { orb(0, 0, -0.35, 0.22, 0.2, 0.45, 6, 7, hex("#7d4b16"), 7); orb(0, 0, 0.25, 0.2, 0.2, 0.3, 5, 6, hex("#5a3b18"), 7); [-1, 1].forEach(function(s) { patch(function(u, v) { return [s * (0.1 + u * 0.7), 0.15 + u * 0.35, (v - 0.5) * 0.35]; }, 1, 1, hex("#cfd3cf"), 0); }); });

    // ------------------------------------------------------------------ 꽃. 가운데가 0 이고, 벌은 LAND 의 자리에 앉는다
    var LEAF = hex("#4f8a2c"), LEAF2 = hex("#7fb04a");
    var blade = function(len, wide, fold, droop, tip) { return function(u, v) { var w = wide * Math.pow(Math.sin(Math.PI * Math.pow(u, tip || 0.8)), 0.75), x = (v - 0.5) * 2; return [x * w, fold * Math.abs(x) * w - droop * u * u, u * len]; }; };
    group("raceme", "mesh", function() { // 아까시 꽃송이: 아래로 늘어진다
        var C = curve([[0, 0, 0], [0.05, -0.5, 0.05], [0.0, -1.1, 0.02], [0.06, -1.9, 0.0]]), n = 30; tube(C, function(t) { var w = 0.026 * (1 - t * 0.7); return [w, w]; }, 24, 7, hex("#8fae5a"), 11);
        for (var i = 0; i < n; i++) {
            var t = 0.1 + i / n * 0.88, p = C(t), a = i * 2.4 + rand(-0.2, 0.2), big = 0.185 * (1 - 0.62 * Math.pow(t, 2.2)), open = 1 - clamp((t - 0.62) * 2.6, 0, 1), out = [Math.sin(a), -0.38 - 0.3 * t, Math.cos(a)], o = [p[0] + out[0] * 0.16, p[1] - 0.05, p[2] + out[2] * 0.16];
            pipe(p, o, 0.01, 0.012, hex("#a3a060"), 11, 5); mat = face(o, norm(out), [0, 1, 0], big);
            orb(0, 0, 0.08, 0.26, 0.24, 0.3, 7, 9, hex("#8d5a4a"), 11);
            patch(function(u, v) { var x = (v - 0.5) * 2, y = u, w = 0.95 * Math.pow(Math.sin(Math.PI * (0.12 + 0.8 * y)), 0.6); return [x * w * (0.5 + 0.5 * open), -0.1 + y * (0.5 + 0.95 * open), 0.42 + (1 - open) * 0.5 * y - open * 0.42 * y * y - 0.16 * x * x * open]; }, 7, 8, function(u) { return mix(hex("#dfe79a"), hex("#f1f0e6"), clamp(u * 2.1, 0, 1)); }, 11, false); // 깃발 꽃잎
            [-1, 1].forEach(function(s) { patch(function(u, v) { return [s * (0.1 + 0.22 * Math.sin(u * 2.6)) * (0.6 + 0.4 * open), -0.12 - 0.42 * Math.sin(Math.PI * v) * (0.4 + 0.6 * u) + 0.1, 0.35 + u * 0.95]; }, 5, 5, hex("#f2f0e0"), 11, s < 0); }); orb(0, -0.12, 0.85, 0.16, 0.24, 0.42, 6, 7, hex("#f4f5d9"), 11); mat = null;
        }
    });
    group("pinnate", "mesh", function() { // 아까시 잎: 작은 잎이 마주난다
        var C = curve([[0, 0, 0], [0.05, 0.12, 0.8], [0.02, -0.05, 1.8], [0, -0.45, 2.6]]); tube(C, 0.02, 20, 6, hex("#7d9a4a"), 11);
        for (var i = 0; i < 15; i++) { var k = i === 14 ? 1 : 0.16 + Math.floor(i / 2) * 0.12, p = C(k), s = i === 14 ? 0 : i % 2 ? 1 : -1, d = s ? [s, -0.12 + rand(-0.1, 0.1), 0.35] : [0, -0.3, 1]; mat = face(p, d, [rand(-0.2, 0.2), 1, 0], 1); patch(blade(0.56 * (1 - 0.18 * Math.abs(k - 0.5)), 0.15, 0.14, 0.05, 1), 7, 6, function(u, v) { return mix(LEAF, LEAF2, 0.35 + 0.3 * Math.abs(v - 0.5)); }, 11, true, true); } mat = null;
    });
    group("catkin", "mesh", function() { // 밤꽃: 가느다란 수술이 빽빽하다
        var C = curve([[0, 0, 0], [0.12, 0.35, 0.55], [0.16, 0.42, 1.25], [0.1, 0.18, 2.0]]); tube(C, 0.03, 26, 6, hex("#b7b765"), 11);
        for (var i = 0; i < (small ? 900 : 2200); i++) { var t = 0.1 + 0.9 * rand(), p = C(t), d = norm(sub(C(Math.min(1, t + 0.01)), C(t - 0.01))), a = rand(0, TAU), s = norm(cross(d, [0, 1, 0])), q = cross(s, d), n = norm([0, 1, 2].map(function(k) { return s[k] * Math.cos(a) + q[k] * Math.sin(a) + d[k] * rand(-0.4, 0.5); })), l = rand(0.09, 0.19) * (1.1 - 0.5 * t); hair(p, n, l, 0.007, hex("#cfcf7e"), hex("#fdf7d6"), 11); if (i % 3 === 0) { mat = move(p[0] + n[0] * l, p[1] + n[1] * l, p[2] + n[2] * l); [[1, 0, 0], [0, 1, 0], [0, 0, 1]].forEach(function(v, k) { var g = 0.011, w = [[0, g, 0], [g, -g, 0], [-g, -g, 0]]; w.forEach(function(e) { push(k === 0 ? e : k === 1 ? [e[2], e[1], e[0]] : [e[0], e[2], e[1]], n, hex("#f2e29a"), 11); }); }); mat = null; } }
    });
    group("saw", "mesh", function() { // 밤나무 잎: 가장자리가 톱니
        patch(function(u, v) { var p = blade(2.7, 0.46, 0.16, 0.75, 0.85)(u, v), x = (v - 0.5) * 2, tooth = 1 + 0.09 * Math.abs(x) * (((u * 17) % 1) - 0.5) * 2; return [p[0] * tooth, p[1] + 0.03 * Math.sin(u * 17 * TAU / 1) * (1 - Math.abs(x)) * 0.6, p[2]]; }, 68, 10, function(u, v) { return mix(hex("#3c7422"), hex("#8fbb52"), Math.abs(v - 0.5) < 0.05 ? 0.9 : 0.18 + 0.2 * Math.abs(v - 0.5)); }, 11, true, true);
    });
    group("cyme", "mesh", function() { // 메밀 꽃송이: 다섯 장짜리 작은 꽃이 모여 핀다
        for (var i = 0; i < 17; i++) {
            var u = Math.sqrt(i / 17), a = i * 2.4, d = norm([Math.cos(a) * u, 1.05 - 0.75 * u, Math.sin(a) * u]), p = [d[0] * 0.44, d[1] * 0.4 - 0.1, d[2] * 0.44]; pipe([0, -0.22, 0], p, 0.012, 0.01, hex("#c78a7c"), 11, 5); mat = face(p, d, [0.1, 0.3, 1], 0.175 * rand(0.85, 1.1));
            var shut = i % 6 === 5 ? 0.75 : 0;
            for (var j = 0; j < 5; j++) { var q = j / 5 * TAU; mat = times(face(p, d, [0.1, 0.3, 1], 0.175), spin([0, 0, 1], q)); patch(function(s, t) { var x = (t - 0.5) * 2, w = 0.4 * Math.pow(Math.sin(Math.PI * (0.1 + 0.85 * s)), 0.7); return [x * w, 0.1 + s * (0.85 - 0.5 * shut), 0.12 + s * s * 0.3 + shut * s * 0.6 + 0.1 * x * x]; }, 5, 4, function(s) { return mix(hex("#f0dfe2"), hex(j % 5 === 0 ? "#eebcc6" : "#f4f0ee"), s); }, 11, true); }
            mat = face(p, d, [0, 0.3, 1], 0.175); for (j = 0; j < 8; j++) { q = j / 8 * TAU; hair([Math.cos(q) * 0.1, Math.sin(q) * 0.1, 0.1], norm([Math.cos(q) * 0.5, Math.sin(q) * 0.5, 1]), 0.5, 0.02, hex("#ffffff"), hex("#ffffff"), 11); orb(Math.cos(q) * 0.33, Math.sin(q) * 0.33, 0.56, 0.06, 0.06, 0.06, 4, 5, hex("#c2446a"), 11); } orb(0, 0, 0.14, 0.14, 0.14, 0.14, 5, 6, hex("#e2d24a"), 11); mat = null;
        }
    });
    group("heart", "mesh", function() { patch(function(u, v) { var x = (v - 0.5) * 2, w = 0.62 * Math.pow(Math.sin(Math.PI * Math.pow(clamp(u * 0.97 + 0.03, 0, 1), 0.55)), 0.7); return [x * w, 0.1 * Math.abs(x) - 0.35 * u * u, u * 1.25 - 0.28 * Math.pow(Math.abs(x), 1.5) * (1 - u)]; }, 14, 12, function(u, v) { return mix(hex("#4d8430"), hex("#9cc062"), Math.abs(v - 0.5) < 0.05 ? 0.9 : 0.25); }, 11, true, true); });
    // 가지를 엮는다. 이름마다 [무엇, 표] 의 목록
    var BRANCH = {
        acacia: [["raceme", times(move(0.05, 1.15, 0.1), spin([0, 1, 0], 0.4))], ["raceme", times(move(-1.15, 1.35, -0.75), times(spin([0, 1, 0], 2.1), size(0.92)))], ["raceme", times(move(1.3, 1.3, -0.9), times(spin([0, 1, 0], 4), size(0.86)))], ["raceme", times(move(2.5, 1.65, -1.9), times(spin([0, 1, 0], 5), size(1)))], ["raceme", times(move(-2.5, 1.7, -1.7), times(spin([0, 1, 0], 3), size(1)))],
            ["pinnate", face([0.3, 1.32, 0], [0.9, 0.25, 0.75], [0, 1, 0], 1)], ["pinnate", face([-0.6, 1.4, -0.2], [-0.8, 0.35, 0.65], [0, 1, 0], 1)], ["pinnate", face([1.4, 1.5, -0.5], [0.75, 0.3, -0.6], [0, 1, 0], 1.05)], ["pinnate", face([-1.7, 1.6, -0.8], [-0.7, 0.4, -0.4], [0, 1, 0], 1.05)], ["pinnate", face([0.9, 1.5, -0.6], [0.2, 0.7, -0.7], [0, 1, 0], 0.95)]],
        chestnut: [[0.0, 0.25, 0.98], [0.75, 0.35, 0.6], [-0.8, 0.3, 0.55], [1, 0.1, -0.1], [-1, 0.15, -0.15], [0.35, 0.95, 0.35], [-0.35, 0.85, 0.5], [0.6, -0.35, 0.7], [-0.55, -0.4, 0.75], [0.1, 0.6, -0.8]].map(function(d, i) { return ["catkin", face([0, 0, -1.1], d, [0, 1, 0], 0.98 + (i % 3) * 0.1)]; }).concat([[1, -0.35, 0.35], [-1, -0.3, 0.3], [0.2, -0.75, 0.65], [0.9, 0.3, -0.7], [-0.85, 0.45, -0.6], [-0.1, 0.9, -0.4]].map(function(d) { return ["saw", face([0, -0.15, -1.25], d, [0, 1, 0], 1.12)]; })),
        buckwheat: [[0, -0.25, 0, 1], [0.95, -0.7, -0.5, 0.92], [-0.95, -0.55, -0.65, 0.95], [1.75, 0.1, -1.7, 1], [-1.9, -0.1, -1.6, 1.05], [0.35, 0.35, -1.5, 0.95], [-0.45, -1.35, 0.35, 0.8], [2.7, -0.7, -1.2, 0.95], [-2.8, -0.9, -1.0, 0.95]].map(function(p, i) { return ["cyme", times(move(p[0], p[1], p[2]), times(spin([0.3, 0, 1], (i % 3 - 1) * 0.16), size(p[3])))]; }).concat([[0.2, -1.5, 0.1, 0.9, 0.5], [-0.5, -1.9, -0.3, -0.8, 0.6], [1.2, -1.6, -0.6, 0.8, -0.2], [-1.4, -1.4, -0.8, -0.9, 0.1], [0.4, -2.3, 0.2, 0.3, 0.9]].map(function(p) { return ["heart", face([p[0], p[1], p[2]], [p[3], 0.25, p[4]], [0, 1, 0], 1)]; }))
    };
    group("twig_acacia", "mesh", function() { var B = hex("#7a6248"); tube(curve([[17, 15, -9], [9, 5.6, -4.4], [5, 3.2, -2.6], [2, 1.75, -0.9], [0.2, 1.3, 0], [-1.2, 1.5, -0.6], [-3, 2, -2]]), function(t) { var w = 0.17 * (1 - t * 0.8); return [w, w]; }, 40, 9, B, 4); tube(curve([[2.4, 1.9, -1.1], [2.5, 1.8, -1.5], [2.5, 1.68, -1.9]]), 0.04, 8, 6, B, 4); tube(curve([[1.2, 1.5, -0.5], [1.3, 1.38, -0.8], [1.3, 1.3, -0.9]]), 0.035, 8, 6, B, 4); });
    group("twig_chestnut", "mesh", function() { tube(curve([[17, 14, -9.5], [9, 6, -6.6], [4, 2.4, -4.4], [1.2, 0.5, -2], [0, 0, -1.1]]), function(t) { var w = 0.2 * (1 - t * 0.68); return [w, w]; }, 30, 9, hex("#6d5a45"), 4); });
    group("twig_buckwheat", "mesh", function() { BRANCH.buckwheat.slice(0, 9).forEach(function(b, i) { var m = b[1], x = m[12], y = m[13] - 0.25, z = m[14]; tube(curve([[x * 0.55 + (i % 2 ? 0.2 : -0.2), -8, z * 0.7], [x * 0.7, -4, z * 0.8], [x * 0.95, y - 1.2, z], [x, y + 0.1, z]]), function(t) { var w = 0.085 * (1 - t * 0.7); return [w, w]; }, 24, 8, function(t) { return mix(hex("#a8505a"), hex("#a7b35c"), clamp(t * 1.2, 0, 1)); }, 11); }); });
    // 벌이 앉는 자리: 자리, 머리 쪽, 등 쪽
    var LAND = {acacia: [[0.13, 0.42, 0.46], [-0.25, 0.86, -0.28], [0.2, 0.35, 1]], chestnut: [apply(BRANCH.chestnut[0][1], [0.155, 0.56, 1.02]), [0.06, 0.12, 1], [0.05, 1, 0]], buckwheat: [[0.0, 0.2, 0.06], [-0.55, -0.2, 0.7], [0.05, 1, 0.25]]};

    // ------------------------------------------------------------------ 작은 그림들을 한 장에 그린다: 나뭇잎, 꽃, 풀. 멀리 있는 나무와 풀밭이 이것을 쓴다
    var CELL = 256, atlas = (function() {
        var c = document.createElement("canvas"), g = c.getContext("2d", {willReadFrequently: true}); c.width = CELL * 4; c.height = CELL * 2;
        var green = function(l, warm) { return "hsl(" + (84 + rand(-9, 9) - (warm || 0)) + "," + rand(42, 58) + "%," + (l + rand(-6, 7)) + "%)"; }, oval = function(x, y, a, b, r, s) { g.fillStyle = s; g.beginPath(); g.ellipse(x, y, a, b, r, 0, TAU); g.fill(); };
        var cell = function(i, fn) { g.save(); g.beginPath(); g.rect(i % 4 * CELL, Math.floor(i / 4) * CELL, CELL, CELL); g.clip(); g.translate(i % 4 * CELL + CELL / 2, Math.floor(i / 4) * CELL + CELL / 2); fn(); g.restore(); };
        var spray = function(x, y, a, len) { for (var k = 0; k < 8; k++) { var t = k / 7, bx = x + Math.cos(a + t * 0.3) * len * t, by = y + Math.sin(a + t * 0.3) * len * t; [-1, 1].forEach(function(s) { oval(bx + Math.cos(a + s * 1.2) * 9, by + Math.sin(a + s * 1.2) * 9, 10, 5.4, a + s * 1.15, green(36)); }); } };
        var lance = function(x, y, a, len, w, l) { g.save(); g.translate(x, y); g.rotate(a); g.fillStyle = green(l); g.beginPath(); g.moveTo(0, 0); g.quadraticCurveTo(len * 0.45, -w, len, 0); g.quadraticCurveTo(len * 0.45, w, 0, 0); g.fill(); g.strokeStyle = "rgba(210,226,150,0.5)"; g.lineWidth = 1.6; g.beginPath(); g.moveTo(0, 0); g.lineTo(len * 0.9, 0); g.stroke(); g.restore(); };
        cell(0, function() { for (var i = 0; i < 17; i++) { var a = i / 17 * TAU + rand(-0.2, 0.2); spray(Math.cos(a) * 24, Math.sin(a) * 24, a, rand(50, 84)); } });
        cell(1, function() { var i, k; for (i = 0; i < 9; i++) { var a = i / 9 * TAU; spray(Math.cos(a) * 20, Math.sin(a) * 20 - 10, a, rand(50, 78)); } for (i = 0; i < 9; i++) { var x = rand(-84, 84), y = rand(-86, 10), l = rand(62, 92); for (k = 0; k < 34; k++) { var t = k / 34, w = 15 * (1 - t * 0.75); oval(x + rand(-w, w), y + t * l, rand(3.4, 6.2), rand(3, 5.4), rand(0, 3), "hsl(" + rand(52, 78) + "," + rand(12, 40) + "%," + rand(84, 98) + "%)"); } } });
        cell(2, function() { for (var i = 0; i < 15; i++) { var a = i / 15 * TAU + rand(-0.2, 0.2); lance(Math.cos(a) * 10, Math.sin(a) * 10, a, rand(74, 112), 17, 31); } });
        cell(3, function() { var i; for (i = 0; i < 10; i++) { var a = i / 10 * TAU + rand(-0.2, 0.2); lance(0, 0, a, rand(74, 104), 16, 32); } for (i = 0; i < 17; i++) { var b = i / 17 * TAU + rand(-0.1, 0.1), l = rand(58, 100), k; for (k = 0; k < 40; k++) { var t = k / 40, x = Math.cos(b + t * 0.4) * l * t, y = Math.sin(b + t * 0.4) * l * t + t * t * 12; oval(x + rand(-3.4, 3.4), y + rand(-3.4, 3.4), rand(1.6, 3.2), rand(1.6, 3.2), 0, "hsl(" + rand(50, 60) + "," + rand(45, 70) + "%," + rand(74, 90) + "%)"); } } });
        cell(4, function() { for (var i = 0; i < 190; i++) { var a = rand(0, TAU), r = Math.sqrt(rand()) * 98; oval(Math.cos(a) * r, Math.sin(a) * r * 0.9, rand(8, 15), rand(6, 10), rand(0, 3), green(24 + 14 * (0.5 - Math.sin(a) * r / 200))); } });
        cell(5, function() { for (var i = 0; i < 46; i++) { var x = rand(-70, 70), h = rand(90, 225), b = rand(-60, 60) + x * 0.35; g.fillStyle = green(rand(30, 46), 6); g.beginPath(); g.moveTo(x - 3.4, 128); g.quadraticCurveTo(x, 128 - h * 0.6, x + b, 128 - h); g.quadraticCurveTo(x + 6, 128 - h * 0.55, x + 3.4, 128); g.fill(); } });
        cell(6, function() { var i; for (i = 0; i < 26; i++) { g.fillStyle = green(38, 4); var x = rand(-80, 80), h = rand(60, 130); g.beginPath(); g.moveTo(x - 2.4, 128); g.quadraticCurveTo(x, 128 - h * 0.6, x + rand(-24, 24), 128 - h); g.lineTo(x + 2.4, 128); g.fill(); } for (i = 0; i < 9; i++) { var bx = rand(-86, 86), by = rand(-104, 10), k; g.strokeStyle = "#7f9f4c"; g.lineWidth = 3; g.beginPath(); g.moveTo(bx * 0.6, 128); g.quadraticCurveTo(bx * 0.8, 40, bx, by); g.stroke(); for (k = 0; k < 42; k++) { var a = rand(0, TAU), r = rand(0, 16); oval(bx + Math.cos(a) * r, by + Math.sin(a) * r * 0.85, 5, 3, a, k < 26 ? "hsl(70,20%," + rand(82, 97) + "%)" : "hsl(340,35%," + rand(80, 92) + "%)"); } } });
        cell(7, function() { var i, k; for (i = 0; i < 10; i++) { var x = rand(-80, 80), y = rand(-108, 14); g.strokeStyle = "#b0605c"; g.lineWidth = 3.4; g.beginPath(); g.moveTo(x * 0.45, 128); g.quadraticCurveTo(x * 0.6, 40, x, y); g.stroke(); oval(x * 0.7 + rand(-14, 14), (y + 128) / 2 + 10, 17, 12, rand(0, 3), green(36)); for (k = 0; k < 52; k++) { var a = rand(0, TAU), r = Math.sqrt(rand()) * 21; oval(x + Math.cos(a) * r, y + Math.sin(a) * r * 0.75, rand(3, 5.6), rand(3, 5), a, k % 8 === 7 ? "#eab6c0" : "hsl(" + rand(330, 360) + "," + rand(3, 13) + "%," + rand(78, 91) + "%)"); } } });
        // 비어 있는 자리도 둘레의 색으로 채워 두어야 줄였을 때 가장자리가 검게 되지 않는다
        var d = g.getImageData(0, 0, c.width, c.height), a = d.data, i, k, sum; for (i = 0; i < 8; i++) { sum = [0, 0, 0, 0]; var X = i % 4 * CELL, Y = Math.floor(i / 4) * CELL, x, y; for (y = 0; y < CELL; y++) for (x = 0; x < CELL; x++) { k = ((Y + y) * c.width + X + x) * 4; if (a[k + 3] > 200) { sum[0] += a[k]; sum[1] += a[k + 1]; sum[2] += a[k + 2]; sum[3]++; } } for (y = 0; y < CELL; y++) for (x = 0; x < CELL; x++) { k = ((Y + y) * c.width + X + x) * 4; if (a[k + 3] < 90) { a[k] = sum[0] / sum[3]; a[k + 1] = sum[1] / sum[3]; a[k + 2] = sum[2] / sum[3]; } } }
        var t = gl.createTexture(); gl.bindTexture(gl.TEXTURE_2D, t); gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, c.width, c.height, 0, gl.RGBA, gl.UNSIGNED_BYTE, new Uint8Array(a.buffer)); gl.generateMipmap(gl.TEXTURE_2D); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE); return t;
    })();
    // 그림 한 장: 가운데 p, 빛을 받는 쪽 n, 크기 w x h, roll 만큼 돌린다. stand 이면 늘 서 있다
    var card = function(p, n, w, h, cell, bright, roll, stand) { var c = Math.cos(roll || 0), s = Math.sin(roll || 0), ph = rand(0, TAU); QUAD.forEach(function(q) { var x = (q[0] - 0.5) * w, y = (q[1] - (stand ? 0 : 0.5)) * h; now.push(p[0], p[1], p[2], n[0], n[1], n[2], cell + q[0] * 0.98 + 0.01, q[1] * 0.98 + 0.01, bright, x * c - y * s, x * s + y * c, ph, stand ? 1 : 0); }); };

    // ------------------------------------------------------------------ 땅, 산, 나무, 풀
    group("ground", "mesh", function() { var K = seg(90); patch(function(u, v) { var x = Math.pow(Math.abs(u - 0.5) * 2, 1.7) * Math.sign(u - 0.5) * 640 + 10, z = Math.pow(Math.abs(v - 0.5) * 2, 1.7) * Math.sign(v - 0.5) * 640 + 10; return [x, RISE(x, z), z]; }, K, K, ONE, 5, true); });
    group("hills", "mesh", function() {
        [[520, 90, 1], [760, 170, 5], [1060, 270, 9]].forEach(function(h, k) { patch(function(u, v) { var a = u * TAU, b = 0.55 + 0.45 * Math.sin(a * 3 + h[2]) * Math.cos(a * 2 - h[2] * 2) + 0.16 * Math.sin(a * 11 + h[2]) + 0.07 * Math.sin(a * 23 + h[2] * 3), left = 1 - 0.5 * Math.pow(Math.max(0, Math.cos(a + 0.7)), 2); return [Math.sin(a) * (h[0] + v * 160), -8 + Math.max(0.12, b) * h[1] * left * Math.pow(Math.sin(v * 1.57), 0.8), -Math.cos(a) * (h[0] + v * 160)]; }, seg(180), 10, [k / 2, 0, 0], 6, false); });
    });
    var trees = [], T0 = [[26, -26, 60, 21], [44, -40, 74, 26], [8, -52, 66, 22], [64, -30, 62, 24], [92, -46, 80, 30], [128, 2, 70, 26], [30, -78, 82, 30], [78, -4, 66, 23], [-84, 44, 74, 25], [110, 40, 72, 27], [96, 70, 66, 24], [70, 88, 70, 26], [-150, 36, 60, 24], [-142, -58, 60, 24], [18, -108, 70, 26], [-128, -20, 64, 25], [-120, 40, 66, 24], [60, -110, 84, 30], [130, -90, 88, 32]];
    T0.forEach(function(t, i) { if (!small || i < 14) trees.push(t); });
    group("trunks", "mesh", function() { trees.forEach(function(t, i) { var y = RISE(t[0], t[1]), h = t[2], B = hex("#6a5642"), lean = [rand(-3, 3), rand(-3, 3)]; tube(curve([[t[0], y - 1, t[1]], [t[0] + lean[0] * 0.4, y + h * 0.25, t[1] + lean[1] * 0.4], [t[0] + lean[0], y + h * 0.55, t[1] + lean[1]], [t[0] + lean[0], y + h * 0.85, t[1]]]), function(k) { var w = (1.7 + h * 0.012) * (1 - k * 0.8) * (1 + 0.5 * Math.pow(1 - k, 9)); return [w, w]; }, 16, 10, B, 4); for (var k = 0; k < 5; k++) { var a = k * 1.3 + i, q = 0.36 + k * 0.09; tube(curve([[t[0] + lean[0] * 0.7, y + h * q, t[1] + lean[1] * 0.7], [t[0] + Math.sin(a) * t[3] * 0.4, y + h * (q + 0.12), t[1] + Math.cos(a) * t[3] * 0.4], [t[0] + Math.sin(a) * t[3] * 0.8, y + h * (q + 0.16), t[1] + Math.cos(a) * t[3] * 0.8]]), function(k) { var w = 0.7 * (1 - k * 0.75); return [w, w]; }, 7, 6, B, 4); } }); });
    var crown = function(many, cells, big, from) { // 잎 뭉치: 나무마다 둥근 덩이 몇 개의 겉에 붙인다
        trees.forEach(function(t, i) { var y = RISE(t[0], t[1]), lumps = [[0, 0.72, 0, 0.75]], k; for (k = 0; k < 6; k++) { var a = k * 1.05 + i * 2; lumps.push([Math.sin(a) * 0.6, 0.55 + 0.05 * (k % 3) + (k % 2) * 0.12, Math.cos(a) * 0.6, 0.55]); }
            for (k = 0; k < many; k++) { var l = lumps[k % 7], u = Math.acos(rand(-0.85, 1)), v = rand(0, TAU), d = [Math.sin(u) * Math.sin(v), Math.cos(u), Math.sin(u) * Math.cos(v)], r = l[3] * t[3] * rand(0.7, 1.02), s = big * rand(0.8, 1.25) * (0.6 + t[3] / 60); card([t[0] + l[0] * t[3] + d[0] * r, y + l[1] * t[2] + d[1] * r * 0.8, t[1] + l[2] * t[3] + d[2] * r], norm([d[0] + l[0] * 0.6, d[1] * 0.8 + 0.35, d[2] + l[2] * 0.6]), s, s, cells[k % cells.length], rand(0.82, 1.08) * (0.72 + 0.28 * clamp(l[1] + d[1] * 0.3, 0, 1)), from ? rand(-0.25, 0.25) : rand(0, TAU)); }
        });
    };
    group("leaves_acacia", "leaf", function() { crown(small ? 74 : 190, [0, 0, 4], 13.5); }); group("bloom_acacia", "leaf", function() { crown(small ? 46 : 120, [1], 13.5, true); });
    group("leaves_chestnut", "leaf", function() { crown(small ? 74 : 190, [2, 2, 4], 13.5); }); group("bloom_chestnut", "leaf", function() { crown(small ? 50 : 130, [3], 12.5); });
    group("woods", "leaf", function() { for (var i = 0; i < (small ? 420 : 900); i++) { var a = rand(0, TAU), r = rand(190, 330), x = Math.sin(a) * r, z = -Math.cos(a) * r, s = rand(26, 50); card([x, RISE(x, z) + s * rand(0.2, 0.42), z], norm([-x / r * 0.5, 0.9, -z / r * 0.5 + 0.2]), s, s * 0.9, 4, rand(0.62, 0.95), rand(-0.5, 0.5)); } });
    // 풀이 자라는 자리: 벌통 앞마당은 짧고, 꽃으로 가는 길과 식탁 둘레는 길다
    var FLY = curve([[0, 0, 12], [16, 0, 17], [40, 0, 24], [66, 0, 26]]), near = function(x, z) { var d = 1e9; for (var i = 0; i <= 16; i++) { var p = FLY(i / 16); d = Math.min(d, Math.hypot(p[0] - x, p[2] - z)); } return d; };
    var tallAt = function(x, z) { var yard = Math.abs(x) < 19 && z > -4 && z < 9 ? 0.28 + 0.72 * clamp((z - 5) / 4, 0, 1) : 1, under = Math.hypot(x - TABLE[0], z - TABLE[2]) < 9 ? 0.55 : 1; return yard * under; };
    var where = function() { var x, z, k = rand(); if (k < 0.52) { x = rand(-44, 34); z = rand(-14, 44); } else { var p = FLY(rand()), a = rand(0, TAU), r = Math.sqrt(rand()) * 24; x = p[0] + Math.cos(a) * r; z = p[2] + Math.sin(a) * r; } return [x, z]; };
    var indoors = function(x, z) { return z > -3 && z < 3.4 && BOXES.some(function(b) { return Math.abs(x - b[0]) < 2.5; }); };
    group("grass", "grass", function() {
        for (var i = 0; i < (small ? 13000 : 42000); i++) {
            var w = where(), x = w[0], z = w[1]; if (indoors(x, z)) continue;
            var h = rand(1.3, 3.5) * tallAt(x, z) * (0.75 + 0.35 * Math.sin(x * 0.21) * Math.cos(z * 0.17)), a = rand(0, TAU), l = rand(0.15, 0.6) * h, wide = rand(0.05, 0.1) * (small ? 1.5 : 1.1), c = mix(mix(hex("#4c7a22"), hex("#86ad3c"), rand()), hex("#c3b765"), rand() < 0.1 ? 0.7 : 0), ph = rand(0, TAU), y = RISE(x, z) - 0.05;
            [[-1, 0], [1, 0], [1, 0.5], [-1, 0], [1, 0.5], [-1, 0.5], [-1, 0.5], [1, 0.5], [0, 1]].forEach(function(q) { now.push(x, y, z, Math.cos(a) * l, h, Math.sin(a) * l, c[0], c[1], c[2], q[0], q[1], wide, ph); });
        }
    });
    group("tufts", "leaf", function() { for (var i = 0; i < (small ? 900 : 2600); i++) { var a = rand(0, TAU), r = 22 + Math.pow(rand(), 0.7) * 150, x = 16 + Math.cos(a) * r, z = 12 + Math.sin(a) * r, s = rand(3.4, 6) * (1 + r / 260) * Math.min(1, tallAt(x, z) + 0.1); if (indoors(x, z)) continue; card([x, RISE(x, z) - 0.2, z], [0, 1, 0], s * 1.35, s, 5, rand(0.8, 1.15), 0, true); } });
    var field = function(many, cell, lo, hi, wide, spread) { return function() { for (var i = 0; i < many * (small ? 0.4 : 1); i++) { var w = rand() < spread ? [rand(-90, 130), rand(-24, 110)] : where(), k = tallAt(w[0], w[1]); if (indoors(w[0], w[1]) || (k < 0.5 && hi > 3)) continue; var s = rand(lo, hi); card([w[0], RISE(w[0], w[1]) - 0.1, w[1]], [0, 1, 0], s * wide, s, cell, rand(0.9, 1.1), 0, true); } }; };
    group("field_acacia", "leaf", field(1500, 6, 1.5, 2.9, 1, 0.4)); group("field_chestnut", "leaf", field(700, 6, 2, 3.4, 1, 0.4)); group("field_buckwheat", "leaf", field(6200, 7, 3.2, 5.2, 0.95, 0.66));

    // ------------------------------------------------------------------ 벌집 속: 육각 방이 벽을 이룬다. 방 하나의 폭이 1, 입구가 z=0, 바닥이 z=-2.2
    var ROW = 0.866, HEXR = function(t) { var a = ((t + TAU / 12) % (TAU / 6) + TAU / 6) % (TAU / 6) - TAU / 12; return 0.5 / Math.cos(a); }; // 가운데에서 벽까지
    var inner = function(t, k) { return (HEXR(t) - 0.045) * (1 - k) + 0.462 * k; }; // k 만큼 둥글다
    var SEGC = small ? 12 : 24, seat = function(i, j) { return [i + (((j % 2) + 2) % 2 ? 0.5 : 0), j * ROW]; };
    var disc = function(x, y, z, k, dome, color, m, extra) { for (var j = 0; j < SEGC; j++) { var P = function(r, i) { var t = i / SEGC * TAU, q = inner(t, k) * r; return [x + Math.cos(t) * q, y + Math.sin(t) * q, z + dome * (1 - r * r)]; }, N = function(r, i) { var t = i / SEGC * TAU; return norm([Math.cos(t) * r * dome * 3.2, Math.sin(t) * r * dome * 3.2, 1]); }; [[0, 0], [0.62, 0], [0.62, 1], [0.62, 0], [1, 0], [1, 1], [0.62, 0], [1, 1], [0.62, 1]].forEach(function(q) { push(P(q[0], j + q[1]), N(q[0], j + q[1]), color, m, x, y, extra); }); } };
    var CLUSTER = [[0, 0], [1, 0], [-1, 0], [0, 1], [-1, 1], [0, -1], [-1, -1]], GAP = 9, WAX = hex("#f0bd57"), WAX2 = hex("#a85f12");
    var comb = function(n) { // 글이 n 개일 때의 벌집. 글마다 방 일곱을 비워 둔다
        var X0 = -13, X1 = GAP * (n - 1) + 19, Y = small ? 8 : 7, mine = {}; for (var i = 0; i < n; i++) CLUSTER.forEach(function(c) { mine[(GAP * i + c[0]) + "," + c[1]] = 1; }); var list = [];
        [0, 1, 2, 3].forEach(function(part) { group("comb_" + part, "mesh", function() { // 한꺼번에 만들면 화면이 멈칫해 네 조각으로 나눈다
            var from = X0 + Math.round((X1 + 1 - X0) * part / 4), to = X0 + Math.round((X1 + 1 - X0) * (part + 1) / 4); if (!part) box(X1 + 1.75, 0, -0.9, 1.7, Y * 2 + 4, 2.4, OAK, 4); if (!part) [-1, 1].forEach(function(k) { box((X0 + X1) / 2, k * (Y * ROW + 1.25), -0.9, X1 - X0 + 6, 1.5, 2.4, OAK, 4); }); // 벌집을 끼운 나무틀
            for (var j = -Y; j <= Y; j++) for (var i = from; i < to; i++) {
                var p = seat(i, j), x = p[0], y = p[1], own = mine[i + "," + j], fl = Math.sin(i * 0.5 + j * 0.8) * 0.5 + Math.sin(j * 1.1 - i * 0.23) * 0.5;
                for (var s = 0; s < SEGC; s++) {
                    var W = function(k, z) { var t = (s + k) / SEGC * TAU, r = inner(t, z > -0.4 ? 0.55 : 0.25); return [x + Math.cos(t) * r, y + Math.sin(t) * r, z]; }, N = function(k) { var t = (s + k) / SEGC * TAU; return [-Math.cos(t), -Math.sin(t), 0.12]; }, O = function(k, z) { var t = (s + k) / SEGC * TAU, r = HEXR(t); return [x + Math.cos(t) * r, y + Math.sin(t) * r, z]; };
                    [[0, -0.02, 0, -0.75], [1, -0.75, 1, -2.2]].forEach(function(z) { QUAD.forEach(function(q) { var zz = q[1] ? z[3] : z[1]; push(W(q[0], zz), N(q[0]), mix(WAX, WAX2, clamp(-zz / 2.2, 0, 1)), 8, -zz); }); });
                    QUAD.forEach(function(q) { var t = (s + q[0]) / SEGC * TAU; push(q[1] ? O(q[0], 0.05) : W(q[0], -0.02), q[1] ? [0, 0, 1] : norm([-Math.cos(t), -Math.sin(t), 0.9]), WAX, 8, 0); });
                }
                disc(x, y, -2.2, 0.25, -0.25, WAX2, 8);
                if (own) continue; var r = rand(); list.push([x, y]);
                if (fl + rand(-0.5, 0.5) > 0.35 || Math.abs(j) > 5) disc(x, y, -rand(0.18, 0.5), 0.5, -0.07, mix(hex("#e8a92c"), hex("#a14f0c"), clamp(0.5 + 0.5 * Math.sin(i * 0.37 + j * 0.5) + rand(-0.15, 0.15), 0, 1)), 9, r); // 꿀
                else if (fl < -0.35 && r < 0.75) disc(x, y, -rand(0.5, 1.3), 0.4, 0.05, hex(["#e9a81f", "#d9791a", "#f0cf4a", "#a8662a", "#c9b63a"][Math.floor(rand(0, 5))]), 18); // 꽃가루
                else if (r < 0.7) disc(x, y, -rand(1.2, 1.8), 0.3, -0.05, hex("#e0b75a"), 9, r); // 갓 넣은 꿀물
            }
        }); });
        group("caps", "cap", function() { // 다 익은 방의 뚜껑. 가운데 자리와 닫히는 차례를 함께 적는다
            var put = function(x, y) { var r = rand(0, 1), tone = rand(0.92, 1.06); disc(x, y, 0.0, 0.5, 0.085, [x, y, tone], 8, r); }; for (var i = 0; i < n; i++) CLUSTER.forEach(function(c) { var p = seat(GAP * i + c[0], c[1]); put(p[0], p[1]); }); list.forEach(function(p, i) { if (p[0] > X1 - 34 && rand() < 0.86) put(p[0], p[1]); });
        });
        group("cluster", "mesh", function() { CLUSTER.forEach(function(c) { var p = seat(c[0], c[1]); disc(p[0], p[1], 0, 0.5, -0.07, ONE, 9, rand()); }); });
    };

    // ------------------------------------------------------------------ 식탁과 병. 식탁의 윗면이 y=0
    group("table", "mesh", function() {
        for (var i = 0; i < 5; i++) box(0, -0.13, -2.7 + i * 1.35, 13, 0.26, 1.28, mix(hex("#caa06a"), hex("#b98a52"), (i * 0.37) % 1), 4); [-5, 5].forEach(function(x) { box(x, -0.36, 0, 0.5, 0.24, 6.2, OAK, 4); [-1, 1].forEach(function(s) { pipe([x, -0.4, s * 1.4], [x, -7.1, s * 3], 0.3, 0.3, OAK, 4, 4); }); box(x, -3.6, 0, 0.36, 0.5, 4.6, OAK, 4); }); box(0, -3.6, 0, 10, 0.3, 0.4, OAK, 4);
        // 채밀기: 꿀을 돌려 모으는 통과 꼭지
        mat = move(-4.9, 0, -5.4); turn([[0, 0.7], [2.5, 0.7], [2.55, 0.8], [2.55, 6.9], [2.66, 6.95], [2.66, 7.1], [2.5, 7.1], [2.5, 6.6], [0, 6.6]], seg(64), hex("#d5dadb"), 2); [2.2, 4.4, 6.3].forEach(function(y) { turn([[2.55, y - 0.07], [2.62, y], [2.55, y + 0.07]], seg(64), STEEL, 2); }); [0, 1, 2].forEach(function(k) { var a = k * 2.094 + 0.5; box(Math.cos(a) * 2.4, -3.2, Math.sin(a) * 2.4, 0.3, 8, 0.3, STEEL, 2); }); mat = null;
    });
    group("tap", "mesh", function() { // 병 위의 꼭지. 병의 가운데 위에 입이 온다
        pipe([-2.6, 3.0, -4.4], [-0.75, 2.86, -0.55], 0.2, 0.2, STEEL, 2, 24); pipe([-0.86, 2.87, -0.78], [0.02, 2.8, 0.02], 0.27, 0.24, hex("#e6b23a"), 3, 28); pipe([0, 2.92, 0], [0, 2.44, 0], 0.24, 0.2, hex("#e6b23a"), 3, 28); box(-0.3, 3.28, -0.3, 0.12, 0.62, 0.34, hex("#c9372c"), 3);
    });
    var HEXJAR = function(t) { var a = ((t % (TAU / 6)) + TAU / 6) % (TAU / 6) - TAU / 12; return (0.866 / Math.cos(a)) * 0.8 + 0.2 * 0.955; }, ROUND = null;
    var JAR = { // 바깥 옆모습, 속(꿀이 차는 곳), 꿀이 차는 높이
        round: {out: [[0, 0.0], [0.36, 0.0], [0.41, 0.03], [0.43, 0.1], [0.43, 0.8], [0.41, 0.88], [0.35, 0.94], [0.345, 1.0], [0.36, 1.01], [0.36, 1.12], [0.34, 1.13], [0.325, 1.12]], in: 0.395, top: 0.84},
        hex: {out: [[0, 0.0], [0.4, 0.0], [0.45, 0.03], [0.465, 0.09], [0.465, 0.8], [0.44, 0.88], [0.35, 0.95], [0.345, 1.0], [0.36, 1.01], [0.36, 1.11], [0.34, 1.12], [0.325, 1.11]], in: 0.43, top: 0.82, r: HEXJAR},
        pot: {out: [[0, 0], [0.3, 0], [0.34, 0.02], [0.46, 0.2], [0.53, 0.45], [0.5, 0.68], [0.4, 0.83], [0.37, 0.88], [0.42, 0.93], [0.42, 0.97], [0.37, 0.98], [0.34, 0.9], [0.4, 0.72]], in: 0.39, top: 0.8}
    };
    Object.keys(JAR).forEach(function(name) {
        var j = JAR[name]; if (name === "pot") group("jar_pot", "mesh", function() { var o = curve(j.out.map(function(p) { return [p[0], p[1], 0]; })), l = []; for (var i = 0; i <= 60; i++) l.push(o(i / 60)); turn(l, seg(72), hex("#6b3a1c"), 3); turn([[0, 0.06], [0.3, 0.1], [0.44, 0.45], [0.4, 0.72]].reverse(), 48, hex("#2e180b"), 0); });
        else group("jar_" + name, "clear", function() { var o = curve(j.out.map(function(p) { return [p[0], p[1], 0]; })), l = []; for (var i = 0; i <= 48; i++) l.push(o(i / 48)); turn(l, seg(84), ONE, 13, name === "hex" ? function(t) { return j.r(t); } : null); });
        group("sap_" + name, "mesh", function() { // 바닥 0, 윗면 1. 높이는 그릴 때 늘인다
            var r = j.r, l = name === "pot" ? [[0, 0.999], [j.in, 1]] : [[0, 0.02], [j.in * 0.93, 0.02], [j.in, 0.08], [j.in, 0.3], [j.in, 0.6], [j.in, 0.97], [j.in * 0.985, 1]]; if (name !== "pot") turn(l, seg(84), ONE, 14, r); for (var i = 0; i < seg(84); i++) [0, 1, 2].forEach(function(k) { var t = (i + (k === 2 ? 1 : 0)) / seg(84) * TAU, q = k ? j.in * 0.985 * (r ? r(t) : 1) : 0; push([Math.cos(t) * q, 1, Math.sin(t) * q], [0, 1, 0], ONE, 14, 9); });
        });
        group("tag_" + name, "mesh", function() { var wide = name === "hex" ? 0.21 : 0.62, y0 = name === "pot" ? 0.3 : 0.24, y1 = name === "pot" ? 0.6 : 0.62; // 이름표
            var rows = name === "pot" ? 9 : 1; for (var i = 0; i < 16; i++) for (var h = 0; h < rows; h++) QUAD.forEach(function(q) { var tv = (h + q[1]) / rows, u = (i + q[0]) / 16, y = y0 + (y1 - y0) * tv, a = Math.PI / 2 - (u - 0.5) * 2 * wide; if (name === "hex") { var x = (u - 0.5) * 2 * wide; push([x, y, 0.4035 + 0.006], [0, 0, 1], [u * 0.664, tv, 0], 15); } else { var r = 0.434; if (name === "pot") { var c0 = curve(j.out.map(function(p) { return [p[0], p[1], 0]; })), best = 1, k; for (k = 0; k <= 400; k++) { var o = c0(k / 400 * 0.6); if (Math.abs(o[1] - y) < best) { best = Math.abs(o[1] - y); r = o[0] + 0.008; } } } push([Math.cos(a) * r, y, Math.sin(a) * r], [Math.cos(a), 0, Math.sin(a)], [u * 0.664, tv, 0], 15); } }); });
    });
    group("lid", "mesh", function() { turn([[0, 0], [0.37, 0], [0.385, 0.02], [0.385, 0.14], [0.36, 0.17], [0, 0.17]], seg(60), hex("#e9c14c"), 2); });
    group("lid_pot", "mesh", function() { var o = curve([[0, 0, 0], [0.4, 0, 0], [0.44, 0.03, 0], [0.36, 0.1, 0], [0.12, 0.15, 0], [0.07, 0.18, 0], [0.1, 0.24, 0], [0.06, 0.28, 0], [0, 0.29, 0]]), l = []; for (var i = 0; i <= 40; i++) l.push(o(i / 40)); turn(l, seg(60), hex("#6b3a1c"), 3); });
    group("posy", "mesh", function() { var o = curve([[0, 0, 0], [0.3, 0, 0], [0.34, 0.1, 0], [0.3, 0.42, 0], [0.13, 0.66, 0], [0.12, 0.86, 0], [0.16, 0.92, 0]]), l = []; for (var i = 0; i <= 30; i++) l.push(o(i / 30)); turn(l, 40, hex("#eef3f2"), 3); });
    group("posy_acacia", "leaf", function() { card([0, 1.5, 0], [0, 0.6, 0.8], 2.1, 2.1, 1, 1.05, 0); card([-0.3, 1.25, 0.2], [0, 0.6, 0.8], 1.4, 1.4, 1, 1.05, 0.3); }); group("posy_chestnut", "leaf", function() { card([0, 1.6, 0], [0, 0.6, 0.8], 2.2, 2.2, 3, 1.05, 0); }); group("posy_buckwheat", "leaf", function() { card([0, 0.5, 0], [0, 0.6, 0.8], 1.7, 2.1, 7, 1.05, 0, true); });
    // 곁들임
    group("board", "mesh", function() { patch(function(u, v) { var a = v * TAU, p = function(x) { return Math.sign(x) * Math.pow(Math.abs(x), 0.32); }, k = [0, 0.97, 1, 1, 0.97, 0][Math.round(u * 5)], y = [0, 0, 0.03, 0.13, 0.16, 0.16][Math.round(u * 5)]; return [p(Math.cos(a)) * 1.12 * k, y, p(Math.sin(a)) * 0.72 * k]; }, 5, 72, OAK, 4, true); });
    group("side_rice", "mesh", function() { // 구운 가래떡
        [[-0.62, 0.05, 0.3], [-0.28, 0.02, 0.3], [0.08, -0.03, 0.3], [0.44, 0.03, 0.3], [-0.1, 0.0, 0.54]].forEach(function(p, i) { var a = i === 4 ? 1.35 : 0.06 * (i - 1.5), top = i === 4; mat = times(move(p[0], p[2], p[1]), spin([0, 1, 0], a)); patch(function(u, v) { var t = (u - 0.5) * 2, e = Math.pow(Math.max(0, 1 - Math.pow(Math.abs(t), 9)), 0.5), b = v * TAU, r = 0.145 * e * (1 + 0.02 * Math.sin(u * 14 + i)); return [Math.cos(b) * r, Math.sin(b) * r * 0.94, t * 0.6]; }, 34, 28, function(u, v) { var up = Math.sin(v * TAU), g = Math.pow(Math.max(0, Math.sin(u * 30 + i)), 3) * clamp(up * 1.5, 0, 1) * (top ? 0.7 : 1); return mix(mix(hex("#efe4c8"), hex("#dba95c"), clamp(up, 0, 1) * 0.6), hex("#7f421a"), g * 0.9); }, 3, true); mat = null; });
    });
    group("drip_rice", "mesh", function() { tube(curve([[-0.75, 0.46, 0.2], [-0.5, 0.48, -0.25], [-0.15, 0.71, 0.05], [0.1, 0.7, 0.12], [0.35, 0.49, -0.2], [0.55, 0.46, 0.25]]), function(t) { return [0.055, 0.026]; }, 60, 10, ONE, 16); orb(-0.62, 0.19, 0.5, 0.22, 0.035, 0.16, 10, 22, ONE, 16); orb(0.3, 0.19, 0.48, 0.13, 0.03, 0.1, 10, 18, ONE, 16); orb(-0.15, 0.7, 0.05, 0.11, 0.03, 0.1, 8, 16, ONE, 16); });
    var loaf = function(x0, x1, cut) { var S = function(a) { var y = Math.sin(a), x = Math.cos(a); return [x * 0.42 * (1 + 0.1 * Math.max(0, y)), 0.36 + (y > 0 ? y * 0.36 : Math.max(-0.36, y * 0.5))]; }; patch(function(u, v) { var t = (u - 0.5) * 2, e = cut ? 1 : Math.pow(Math.max(0, 1 - Math.pow(Math.abs(t), 5)), 0.35), p = S(v * TAU); return [x0 + (x1 - x0) * u, 0.02 + p[1] * (0.25 + 0.75 * e), p[0] * e]; }, 24, 44, function(u, v) { return mix(hex("#a8642c"), hex("#d9a765"), clamp(-Math.sin(v * TAU) + 0.35 * Math.sin(u * 22), 0, 1)); }, 17, true); if (cut) [[x0, -1], [x1, 1]].forEach(function(q) { patch(function(u, v) { var p = S(v * TAU); return [q[0], 0.02 + 0.36 + (p[1] - 0.36) * u * 0.985, p[0] * u * 0.985]; }, 7, 44, function(u) { return u > 0.93 ? hex("#a8642c") : hex("#ecd2a2"); }, 17, q[1] > 0); }); };
    group("side_bread", "mesh", function() { mat = move(0.36, 0.16, -0.12); loaf(-0.05, 0.6, true); mat = times(move(-0.12, 0.2, 0), spin([0, 0, 1], 0.5)); loaf(-0.06, 0.06, true); mat = times(move(-0.52, 0.18, 0.12), times(spin([0, 1, 0], -0.2), spin([0, 0, 1], 1.45))); loaf(-0.06, 0.06, true); mat = null; });
    group("drip_bread", "mesh", function() { orb(-0.78, 0.3, 0.14, 0.2, 0.03, 0.22, 10, 24, ONE, 16); orb(-0.66, 0.29, 0.02, 0.15, 0.03, 0.16, 10, 20, ONE, 16); orb(-0.55, 0.18, 0.56, 0.12, 0.025, 0.08, 8, 16, ONE, 16); });
    group("side_yogurt", "mesh", function() { mat = move(0, 0.15, 0); var o = curve([[0, 0, 0], [0.26, 0, 0], [0.3, 0.05, 0], [0.5, 0.22, 0], [0.63, 0.5, 0], [0.645, 0.53, 0], [0.62, 0.53, 0], [0.5, 0.26, 0], [0.3, 0.1, 0], [0, 0.08, 0]]), l = []; for (var i = 0; i <= 50; i++) l.push(o(i / 50)); turn(l, seg(72), hex("#7f9fb4"), 3); patch(function(u, v) { var a = v * TAU, r = u * 0.6; return [Math.cos(a) * r, 0.42 + 0.03 * Math.cos(u * 15 - a) * (1 - u * u) + 0.05 * (1 - u), Math.sin(a) * r]; }, 26, 60, hex("#fbf8ef"), 3, true); for (i = 0; i < 6; i++) { var a = i * 1.1 + 0.5; orb(Math.cos(a) * 0.32, 0.5, Math.sin(a) * 0.3 - 0.05, 0.085, 0.055, 0.075, 8, 10, hex("#9a6638"), 17); } mat = null; });
    group("drip_yogurt", "mesh", function() { patch(function(u, v) { var a = v * TAU, r = u * (0.24 + 0.05 * Math.sin(a * 3) + 0.03 * Math.sin(a * 5 + 1)); return [Math.cos(a) * r + 0.02, 0.625 + 0.02 * (1 - u * u) - 0.02 * u * u, Math.sin(a) * r + 0.03]; }, 10, 50, ONE, 16, true); });
    groups.pour = {buffer: gl.createBuffer(), count: 0, kind: "mesh"}; // 꼭지에서 흘러 똬리를 트는 꿀. 그릴 때마다 새로 만든다
    var pour = function(top, level, time, thin) {
        now = []; mat = null; var H = top - level, N = 64, turns = 3.4; tube(function(u) { var y, a, r; if (u < 0.55) { y = top - (H - 0.09) * (u / 0.55); a = time * 9; r = 0.05 * Math.pow(u / 0.55, 6); } else { var k = (u - 0.55) / 0.45; y = level + 0.09 * (1 - k) - 0.012; a = time * 9 - k * turns * TAU; r = 0.05 + 0.055 * k; } return [Math.cos(a) * r, y, Math.sin(a) * r]; }, function(u) { var w = u < 0.55 ? (0.085 - 0.055 * Math.pow(u / 0.55, 0.35)) * thin : 0.03 * thin; return [w, w]; }, N, 9, ONE, 16);
        var g = groups.pour; gl.bindBuffer(gl.ARRAY_BUFFER, g.buffer); gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(now), gl.DYNAMIC_DRAW); g.count = now.length / FLOATS; now = [];
    };

    // 벌 한 마리: o 는 {fly: 날고 있으면 1, pollen: 꽃가루 빛깔, step: 걷는 박자, open: 날개를 편 정도}
    var bee = function(m, o) {
        var list = [["bee", m]], walk = o.step === undefined ? 0 : Math.sin(o.step) * 0.16, turnY = function(a) { return times(m, times(move(0, 0, 0.2), times(spin([0, 1, 0], a), move(0, 0, -0.2)))); };
        if (o.fly) list.push(["legs_fly", m]); else list.push(["legs_a", walk ? turnY(walk) : m], ["legs_b", walk ? turnY(-walk) : m]);
        if (o.pollen) [-1, 1].forEach(function(s) { list.push(["pollen", times(m, times(o.fly ? move(s * 0.21, -0.35, -0.3) : move(s * 0.44, -0.2, -0.36), size(0.078))), {tint: o.pollen}]); });
        [1, -1].forEach(function(s) { var root = times(m, times(move(s * 0.1, 0.17, 0.2), size(s, 1, 1))); if (!o.fly) list.push(["wing", times(root, times(spin([0, 1, 0], 1.18 - (o.open || 0) * 0.5), spin([1, 0, 0], -0.12))), {alpha: 0.9}]); else for (var k = 0; k < 5; k++) list.push(["wing", times(root, times(spin([0, 0, 1], -0.55 + 1.5 * (0.5 - 0.5 * Math.cos((k + 0.5) / 5 * Math.PI))), spin([1, 0, 0], 0.3))), {alpha: 0.3}]); });
        return list;
    };

    // 병의 이름표와 벌통의 번호를 적은 그림
    var words = gl.createTexture(), paper = document.createElement("canvas"), W1 = "", W2 = "", W3 = ""; paper.width = paper.height = 1024;
    var label = function(a, b, c) { // 큰 글, 작은 글, 맨 아래 글
        if (a) { W1 = a; W2 = b; W3 = c || "밀원  500그램"; } var g = paper.getContext("2d"), F = "'Gowun Dodum', 'Malgun Gothic', sans-serif"; g.setTransform(4 / 3, 0, 0, 1.6, 0, 0); g.fillStyle = "#fffdf4"; g.fillRect(0, 0, 512, 640); g.fillStyle = "#241a08"; g.textAlign = "center"; g.textBaseline = "middle";
        g.save(); g.scale(1, 640 / 360); g.font = "98px " + F; g.fillText(W1, 256, 128); g.font = "44px " + F; g.fillText(W2, 256, 224); g.font = "34px " + F; g.fillText(W3, 256, 294); g.strokeStyle = "#241a08"; g.lineWidth = 4; g.strokeRect(16, 16, 480, 328); g.restore();
        g.clearRect(512, 0, 256, 640); g.fillStyle = "#241a08"; g.font = "104px " + F; for (var i = 0; i < 5; i++) { g.save(); g.translate(640, i * 128 + 68); g.fillText(String(5 + i), 0, 0); g.restore(); }
        gl.bindTexture(gl.TEXTURE_2D, words); gl.pixelStorei(gl.UNPACK_FLIP_Y_WEBGL, true); gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, paper); gl.pixelStorei(gl.UNPACK_FLIP_Y_WEBGL, false); gl.generateMipmap(gl.TEXTURE_2D); var fine = gl.getExtension("EXT_texture_filter_anisotropic"); if (fine) gl.texParameteri(gl.TEXTURE_2D, fine.TEXTURE_MAX_ANISOTROPY_EXT, 8); [[gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR], [gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE], [gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE]].forEach(function(v) { gl.texParameteri(gl.TEXTURE_2D, v[0], v[1]); });
    };
    label("꿀", ""); if (document.fonts && document.fonts.load) document.fonts.load("40px 'Gowun Dodum'", "꿀밤메밀아까시").then(function() { label(); }, function() {});

    // ------------------------------------------------------------------ 셰이더
    var HEAD = "precision highp float; uniform vec3 eye, sun, sunC, amb, low, skyT, skyB, tint; uniform float time, inside, look, veil, haze; uniform vec3 veilC; ";
    var NOISE = "float hash(vec2 p) { p = fract(p * vec2(123.34, 456.21)); p += dot(p, p + 45.32); return fract(p.x * p.y); } float noise(vec2 p) { vec2 i = floor(p), f = fract(p); f = f * f * (3.0 - 2.0 * f); return mix(mix(hash(i), hash(i + vec2(1, 0)), f.x), mix(hash(i + vec2(0, 1)), hash(i + vec2(1, 1)), f.x), f.y); } float fbm(vec2 p) { return noise(p) * 0.52 + noise(p * 2.1 + 3.7) * 0.27 + noise(p * 4.3 + 9.1) * 0.14 + noise(p * 8.9 + 1.3) * 0.07; } ";
    // 하늘, 안개, 마무리. look 이 1 이면 벌의 눈: 빨강은 못 보고 자외선을 본다. 자외선을 파랑, 파랑을 초록, 초록을 빨강 자리에 놓는다
    var AIR = "vec3 airC(vec3 d) { float h = clamp(d.y, 0.0, 1.0); vec3 c = mix(skyB, skyT, pow(h, 0.5)); float s = max(0.0, dot(d, sun)); return c + sunC * (0.05 * pow(s, 6.0) + 0.16 * pow(s, 60.0)); } vec3 envC(vec3 d) { if (inside > 0.5) { float k = smoothstep(0.55, 0.95, dot(d, normalize(vec3(-0.35, 0.75, 0.6)))); return vec3(0.16, 0.075, 0.018) + vec3(1.7, 1.25, 0.7) * k; } vec3 g = vec3(0.1, 0.15, 0.035) * (amb + sunC * 0.5); return mix(g, airC(d), smoothstep(-0.08, 0.1, d.y)); } " +
        "vec4 finish(vec3 c, float uv, float a) { c = mix(c, vec3(c.g * 0.9 + 0.02, c.b * 0.95, uv), look); c = mix(c, veilC, veil); c = c / (1.0 + max(0.0, max(max(c.r, c.g), c.b) - 0.72) * 0.55); return vec4(pow(clamp(c, 0.0, 1.0), vec3(1.0 / 2.2)) + (hash(gl_FragCoord.xy * 0.13) - 0.5) / 190.0, a); } " +
        "vec3 fog(vec3 c, vec3 w) { vec3 d = w - eye; float l = length(d); return mix(c, airC(normalize(vec3(d.x, max(0.0, d.y) * 0.4, d.z))), (1.0 - exp(-l * haze)) * (1.0 - inside)); } ";
    var SHADE = "uniform sampler2D map; varying vec4 sp; float shade() { vec3 q = sp.xyz * 0.5 + 0.5; if (q.x < 0.01 || q.x > 0.99 || q.y < 0.01 || q.y > 0.99 || q.z > 0.99) return 1.0; float a = hash(gl_FragCoord.xy * 0.37) * 6.283, s = 0.0; mat2 r = mat2(cos(a), sin(a), -sin(a), cos(a)); for (int i = 0; i < 8; i++) { float k = float(i), g = k * 2.4; vec2 o = r * vec2(cos(g), sin(g)) * sqrt((k + 0.5) / 8.0) * 0.004; s += step(q.z - 0.0016, dot(texture2D(map, q.xy + o), vec4(1.0, 1.0 / 255.0, 1.0 / 65025.0, 1.0 / 16581375.0))); } float e = max(abs(sp.x), abs(sp.y)); return mix(s / 8.0, 1.0, smoothstep(0.8, 0.98, e)); } ";
    var VIEW = "precision highp float; attribute vec3 p, n, c; attribute vec4 m; uniform mat4 cam, model, lamp; uniform float cap; varying vec3 w, wn, cc; varying vec4 mm, sp; void main() { cc = c; mm = m; if (m.x > 8.5 && m.x < 9.5) mm.yz += model[3].xy; vec3 q = p; if (cap > -0.5) { float s = smoothstep(m.w * 0.72, m.w * 0.72 + 0.28, cap); q.xy = c.xy + (p.xy - c.xy) * s; q.z = p.z * s - (1.0 - s) * 0.12 - step(s, 0.001) * 9.0; cc = vec3(0.95, 0.78, 0.44) * c.z; } vec4 a = model * vec4(q, 1.0); w = a.xyz; wn = mat3(model) * n; sp = lamp * a; gl_Position = cam * a; }";
    var CAST = "precision highp float; attribute vec3 p, n, c; attribute vec4 m; uniform mat4 lamp, model; varying float d; void main() { vec4 a = lamp * model * vec4(p, 1.0); d = a.z * 0.5 + 0.5; gl_Position = a; }";
    var PACK = "vec4 v = fract(d * vec4(1.0, 255.0, 65025.0, 16581375.0)); gl_FragColor = v - v.yzww * vec4(1.0 / 255.0, 1.0 / 255.0, 1.0 / 255.0, 0.0); ", DEEP = "precision highp float; varying float d; void main() { " + PACK + "}";
    var PAINT = HEAD + "varying vec3 w, wn, cc; varying vec4 mm; uniform sampler2D text; uniform float alpha, depthy, season; uniform vec3 sapC, lampAt; " + NOISE + AIR + SHADE +
        "void main() { vec3 ray = normalize(w - eye), v = -ray, n = normalize(wn); if (dot(n, v) < 0.0) n = -n; vec3 a = cc * tint; float m = mm.x, gloss = 0.0, rough = 0.5, metal = 0.0, thin = 0.0, uv = 0.12, op = 1.0; float nv = max(0.0, dot(n, v)), f = 0.04 + 0.96 * pow(1.0 - nv, 5.0); vec3 r = reflect(ray, n);" +
        " if (m > 14.5 && m < 15.5) { vec4 t = texture2D(text, cc.xy, -0.8); if (t.a < 0.5) discard; a = t.rgb; a *= a; if (cc.x > 0.7) { a = vec3(0.03, 0.02, 0.01); } }" +
        " if (m > 18.5) { gl_FragColor = finish(a * mix(0.7, 1.0, shade()), 0.1, 1.0); return; } if (m > 7.5 && m < 9.5) { gloss = 0.9; rough = 0.25; thin = 0.35; }" +
        " if (m < 0.5) {} else if (m < 1.5) { vec2 q = abs(n.y) > 0.5 ? w.xz : w.zy + w.xx * vec2(1.0, 0.0); float g = fbm(vec2(q.x * 0.6, q.y * 11.0)); a *= 0.9 + 0.16 * g; a = mix(a, vec3(0.3, 0.2, 0.1), 0.3 * smoothstep(0.7, 0.82, fbm(vec2(q.x * 1.3 + 4.0, q.y * 5.0)))); gloss = 0.35; rough = 0.7; }" +
        " else if (m < 2.5) { metal = 0.75; rough = 0.35; } else if (m < 3.5) { gloss = 1.0; rough = 0.2; }" +
        " else if (m < 4.5) { vec2 q = abs(n.y) > 0.5 ? w.xz : vec2(w.x + w.z, w.y); float g = fbm(vec2(q.x * 0.9, q.y * 8.0) + 3.0 * noise(q * vec2(0.3, 1.1))); a *= 0.68 + 0.55 * g; a *= 0.95 + 0.05 * sin(g * 40.0); gloss = 0.16; }" +
        " else if (m < 5.5) { float g = fbm(w.xz * 0.35), k = fbm(w.xz * 0.045 + 3.0); vec3 grass = mix(vec3(0.085, 0.16, 0.02), vec3(0.23, 0.34, 0.055), g * 0.6 + k * 0.5); grass = mix(grass, vec3(0.32, 0.3, 0.09), 0.2 * smoothstep(0.55, 0.8, k)); float white = season > 1.02 ? smoothstep(1.1, 2.0, season) * smoothstep(0.3, 0.6, k) * smoothstep(0.42, 0.62, noise(w.xz * 1.1) * 0.5 + g * 0.6) * smoothstep(260.0, 150.0, length(w.xz)) : 0.0; a = mix(grass, vec3(0.6, 0.55, 0.53), white * 0.7) * (cc.x > 0.99 ? 1.0 : 0.0) + cc * (cc.x > 0.99 ? 0.0 : 1.0) * (0.75 + 0.5 * g); uv = white * 0.2 + 0.03; }" +
        " else if (m < 6.5) { float g = fbm(vec2(atan(w.x, w.z) * 170.0, w.y * 0.9)), k = fbm(vec2(atan(w.x, w.z) * 40.0, w.y * 0.14)); a = mix(vec3(0.05, 0.1, 0.025), vec3(0.13, 0.2, 0.045), g * 0.7 + k * 0.4); a = mix(a, vec3(0.75, 0.75, 0.6), (1.0 - smoothstep(0.0, 0.8, season)) * 0.7 * smoothstep(0.52, 0.72, k) * smoothstep(0.45, 0.6, g)); }" +
        " else if (m < 7.5) { gloss = 0.5; rough = 0.45; thin = 0.25; } else if (m > 9.5 && m < 10.5) { a *= 0.95 + 0.05 * sin(w.x * 60.0) * sin(w.z * 60.0); }" +
        " else if (m > 10.5 && m < 11.5) { thin = 0.75; if (mm.y > 0.0) { float u = mm.y, x = abs(mm.z - 0.5) * 2.0; float vein = smoothstep(0.1, 0.0, abs(fract(u * 11.0 - x * 1.4) - 0.5) - 0.02); a *= 0.93 + 0.13 * vein; gloss = 0.3; rough = 0.55; } uv = dot(a, vec3(0.33)) > 0.5 ? 0.12 : 0.03; }" +
        " else if (m > 16.5 && m < 17.5) { float g = fbm((w.xy + w.zz * 0.7) * 9.0), h = noise((w.zy + w.xx) * 26.0); a *= 0.78 + 0.4 * g; a *= 1.0 - 0.35 * smoothstep(0.62, 0.8, h); } else if (m > 17.5) { a *= 0.72 + 0.5 * noise(w.xy * 16.0 + w.zz * 7.0); thin = 0.3; }" +
        // 날개: 얇은 막에 맥이 지난다
        " if (m > 11.5 && m < 12.5) { float u = mm.y, x = mm.z; float v1 = smoothstep(0.035, 0.012, abs(x - 0.12 - 0.1 * u)), v2 = smoothstep(0.03, 0.01, abs(x - 0.42 + 0.12 * sin(u * 3.0))) * step(u, 0.85), v3 = smoothstep(0.03, 0.01, abs(x - 0.7 + 0.2 * u)) * step(u, 0.75), v4 = smoothstep(0.02, 0.008, abs(fract(u * 4.0 + x * 0.8) - 0.5)) * step(0.12, x) * step(x, 0.72) * step(u, 0.8), ed = smoothstep(0.06, 0.0, min(min(x, 1.0 - x), 1.0 - u)); float ve = max(max(max(v1, v2), max(v3, v4 * 0.7)), ed * 0.6); vec3 c = mix(envC(r) * 1.1 + 0.25 * sunC * pow(max(0.0, dot(r, sun)), 30.0), vec3(0.14, 0.07, 0.02), ve * 0.8); c += 0.08 * (0.5 + 0.5 * cos(6.283 * (nv * 1.6 + u + vec3(0.0, 0.33, 0.67)))); gl_FragColor = finish(fog(c, w), 0.4, alpha * (0.34 + 0.6 * ve + 0.5 * f)); return; }" +
        // 유리: 보는 각도에 따라 비친다. 가장자리가 짙다
        " if (m > 12.5 && m < 13.5) { vec3 c = envC(r) * (0.35 + f) + 1.6 * sunC * pow(max(0.0, dot(r, sun)), 220.0); float ed = pow(1.0 - nv, 2.4); c = mix(c, vec3(0.62, 0.72, 0.66), 0.35 * ed); gl_FragColor = finish(c, 0.5, clamp(0.1 + f * 0.85 + ed * 0.42 + 0.9 * pow(max(0.0, dot(r, sun)), 220.0), 0.0, 1.0) * alpha); return; }" +
        // 병 속 꿀: 지나온 길이만큼 빛을 먹는다. 뒤의 풍경이 뒤집혀 비친다
        " if (m > 13.5 && m < 14.5) { float top = step(8.0, mm.y); float path = mix(0.95 * nv + 0.05, 0.7, top); vec3 back = refract(ray, n, 0.67); back = normalize(vec3(-back.x * 0.9, back.y * 0.7 + 0.12, back.z)); vec3 ab = pow(max(sapC, vec3(0.002)), vec3(path * 1.55)); float lit = inside > 0.5 ? 1.0 : shade(); vec3 bg = envC(back); bg = mix(bg, vec3(dot(bg, vec3(0.3, 0.6, 0.1))) * vec3(1.12, 1.0, 0.8), 0.75); vec3 c = bg * ab * 1.3 + ab * (sunC * 0.42 * (0.4 + 0.6 * lit) + amb * 0.12); c += envC(r) * f * 1.1 + 2.0 * sunC * pow(max(0.0, dot(r, sun)), 160.0) * lit; gl_FragColor = finish(fog(c, w), 0.05, 1.0); return; }" +
        " if (m > 15.5 && m < 16.5) { vec3 ab = pow(max(sapC, vec3(0.002)), vec3(0.35 + 0.5 * nv)); float lit = shade(); vec3 c = ab * (envC(-v) * 0.55 + sunC * 0.45 * (0.35 + 0.65 * lit) + amb * 0.2) + envC(r) * f * 1.3 + 2.2 * sunC * pow(max(0.0, dot(r, sun)), 90.0) * lit; gl_FragColor = finish(fog(c, w), 0.05, 1.0); return; }" +
        // 벌집 속: 밀랍 뒤에서 빛이 스민다. 빛은 카메라를 따라다닌다
        " if (inside > 0.5) { vec3 d = lampAt - w; float dist = length(d.xy), fall = exp(-dist * dist * 0.022); vec3 l = normalize(vec3(-0.4, 0.75, 0.55)); float nl = max(0.0, dot(n, l)); vec3 c;" +
        "  if (m > 7.5 && m < 8.5) { float dep = clamp(mm.y / 2.2, 0.0, 1.0); a *= 0.86 + 0.24 * fbm(w.xy * 5.0 + w.z * 3.0); a *= 0.96 + 0.06 * noise(w.xy * 40.0); c = a * (0.2 + 0.75 * nl) * vec3(1.05, 0.96, 0.8) + a * vec3(1.05, 0.52, 0.1) * mix(0.55, 0.3, dep) + 0.35 * f * envC(r) + 0.18 * pow(max(0.0, dot(r, l)), 14.0); }" +
        "  else if (m > 8.5 && m < 9.5) { vec2 q = w.xy * 3.0 + mm.w * 9.0; vec3 nn = normalize(n + vec3(noise(q) - 0.5, noise(q + 7.0) - 0.5, 0.0) * 0.1); r = reflect(ray, nn); float glow = 0.55 + 0.45 * smoothstep(0.55, 0.0, length(w.xy - mm.yz - vec2(0.0, -0.1))); c = a * (1.15 * glow + 0.25 * nl) + vec3(0.03, 0.011, 0.0) * glow; float sp1 = pow(max(0.0, dot(r, l)), 26.0); c += vec3(0.9, 0.62, 0.3) * f * 1.3 + mix(a * 1.6, vec3(1.0, 0.86, 0.62), 0.35) * (0.42 * sp1 + 1.5 * pow(max(0.0, dot(r, l)), 260.0)); vec2 pn = (w.xy - mm.yz - vec2(-0.13, 0.17)) * vec2(1.0, 1.5); c += vec3(1.0, 0.9, 0.7) * 0.55 * smoothstep(0.1, 0.05, length(pn + (noise(q * 2.0) - 0.5) * 0.05)); }" +
        "  else { c = a * (0.22 + 0.95 * nl + 0.22 * max(0.0, -n.y)) * vec3(1.05, 0.92, 0.72) + a * thin * 0.3 + envC(r) * gloss * f + gloss * 0.35 * pow(max(0.0, dot(r, l)), 24.0); }" +
        "  c *= 0.05 + 1.05 * fall; gl_FragColor = finish(c, 0.02, 1.0); return; }" +
        " float nl = dot(n, sun), lit = shade(), day = max(0.0, nl) * lit; vec3 base = mix(low, amb, 0.5 + 0.5 * n.y); vec3 c = a * (base + sunC * day); c += a * sunC * thin * 0.6 * lit * max(0.0, -dot(n, sun) * 0.5 + 0.35) ;" +
        " vec3 e = envC(r); e = mix(e, mix(low, amb, 0.5 + 0.5 * r.y), rough); c = mix(c, a * (e * 1.25 + sunC * lit * pow(max(0.0, dot(r, sun)), mix(120.0, 12.0, rough)) * 1.2 + base * 0.2), metal); c += e * gloss * f + gloss * lit * sunC * pow(max(0.0, dot(r, sun)), mix(260.0, 18.0, rough)) * mix(1.1, 0.16, rough);" +
        " if (m > 5.5 && m < 6.5) c = a * (amb * 0.9 + sunC * (0.35 + 0.65 * max(0.0, nl))); gl_FragColor = finish(fog(c, w), max(uv, c.b * 0.35), op); }";
    var SKY = HEAD + "varying vec2 q; uniform vec3 to, side, up; uniform vec4 lens; " + NOISE + AIR + "void main() { vec3 d = normalize(to + side * (q.x - lens.z) * lens.x + up * (q.y - lens.w) * lens.y); vec3 c = airC(d); if (d.y > 0.0) { vec2 p = d.xz / (d.y + 0.16) * 1.15 + vec2(time * 0.004, 0.0); float n = fbm(p + fbm(p * 1.7) * 0.5), k = smoothstep(0.52, 0.78, n) * smoothstep(0.02, 0.2, d.y); float s = smoothstep(0.5, 0.95, fbm(p + sun.xz * 0.16 + fbm(p * 1.7) * 0.5)); c = mix(c, mix(skyB * 1.05 + sunC * 0.12, skyT * 0.6 + skyB * 0.4, s * 0.7), k * 0.85); } gl_FragColor = finish(c, 0.75 + 0.2 * d.y, 1.0); }";
    var FULL = "attribute vec3 p, n, c; attribute vec4 m; varying vec2 q; void main() { q = p.xy; gl_Position = vec4(p.xy, 0.9999, 1.0); }";
    // 그림 조각(잎과 풀). grow 는 자란 정도, 바람에 흔들린다
    var LEAFV = "attribute vec3 p, n, c; attribute vec4 m; uniform mat4 cam, model, lamp; uniform vec3 side, up, eye; uniform float time, grow, wind; varying vec3 w, wn, cc; varying vec4 sp; varying float dd; void main() { cc = c; vec3 a = (model * vec4(p, 1.0)).xyz, u = mix(up, vec3(0.0, 1.0, 0.0), m.w); float s = length(model[0].xyz) * grow * mix(1.0, smoothstep(1.2, 5.5, distance(eye.xz, a.xz)), m.w); vec2 o = m.xy * s; float g = sin(time * 1.3 + p.x * 0.05 + p.z * 0.04 + m.z * 0.6) + 0.5 * sin(time * 2.9 + m.z * 6.0); w = a + side * o.x + u * o.y; w.x += g * wind * (m.w > 0.5 ? 0.09 * o.y : 0.18 * s); wn = n; sp = lamp * vec4(w, 1.0); dd = sp.z * 0.5 + 0.5; gl_Position = CAMERA; }";
    var LEAFUV = "uniform sampler2D atlas; vec2 cellUV(vec3 c) { float i = floor(c.x), y = floor(i / 4.0); return vec2((mod(i, 4.0) + fract(c.x)) / 4.0, (y + 1.0 - c.y) / 2.0); } ";
    var LEAFP = HEAD + "varying vec3 w, wn, cc; " + NOISE + AIR + SHADE + LEAFUV + "void main() { vec4 t = texture2D(atlas, cellUV(cc)); if (t.a < 0.42) discard; vec3 a = t.rgb * t.rgb * tint * cc.z, n = normalize(wn); float nl = max(0.0, dot(n, sun) * 0.7 + 0.3), lit = shade(); float back = pow(max(0.0, dot(normalize(w - eye), sun)), 3.0); vec3 c = a * (mix(low, amb, 0.55 + 0.45 * n.y) + sunC * lit * (nl + 0.55 * back)); float pale = smoothstep(0.25, 0.6, min(a.r, min(a.g, a.b))); gl_FragColor = finish(fog(c, w), 0.03 + 0.1 * pale, 1.0); }";
    var LEAFC = "precision highp float; varying vec3 cc; varying float dd; " + LEAFUV + "void main() { if (texture2D(atlas, cellUV(cc)).a < 0.42) discard; float d = dd; " + PACK + "}";
    var GRASSV = "attribute vec3 p, n, c; attribute vec4 m; uniform mat4 cam, lamp; uniform vec3 side, eye; uniform float time, wind, grow; varying vec3 w, cc; varying vec4 sp; varying float t; void main() { t = m.y; float g = sin(time * 1.5 + p.x * 0.11 + p.z * 0.07) + 0.45 * sin(time * 3.7 + m.w); float d = distance(p + vec3(0.0, n.y * 0.6, 0.0), eye), h = n.y * grow; vec3 a = p + vec3(n.x, h, n.z) * vec3(t * t, t - 0.16 * t * t, t * t); a.x += g * wind * 0.12 * h * t * t; a += side * m.x * m.z * (1.0 - t * 0.35) * smoothstep(0.25, 1.6, d) * (1.0 + d * 0.012); w = a; cc = c; sp = lamp * vec4(a, 1.0); gl_Position = cam * vec4(a, 1.0); }";
    var GRASSP = HEAD + "varying vec3 w, cc; varying float t; " + NOISE + AIR + SHADE + "void main() { vec3 a = cc * tint; float back = pow(max(0.0, dot(normalize(w - eye), sun)), 3.0), lit = shade(); vec3 c = a * (mix(low * 0.8, amb, t) * (0.35 + 0.65 * t) + sunC * lit * (0.18 + 0.62 * t + 0.9 * back * t)); gl_FragColor = finish(fog(c, w), 0.03, 1.0); }";
    var make = function(vs, fs) {
        var pr = gl.createProgram(), u = {};
        [[gl.VERTEX_SHADER, vs], [gl.FRAGMENT_SHADER, fs]].forEach(function(row) { var s = gl.createShader(row[0]); gl.shaderSource(s, row[1]); gl.compileShader(s); if (!gl.getShaderParameter(s, gl.COMPILE_STATUS)) console.error(gl.getShaderInfoLog(s)); gl.attachShader(pr, s); });
        ["p", "n", "c", "m"].forEach(function(name, i) { gl.bindAttribLocation(pr, i, name); });
        gl.linkProgram(pr);
        for (var i = gl.getProgramParameter(pr, gl.ACTIVE_UNIFORMS) - 1; i >= 0; i--) { var name = gl.getActiveUniform(pr, i).name; u[name.replace("[0]", "")] = gl.getUniformLocation(pr, name); }
        gl.useProgram(pr); [["map", 0], ["atlas", 1], ["text", 2]].forEach(function(t) { if (u[t[0]]) gl.uniform1i(u[t[0]], t[1]); });
        return {pr: pr, u: u};
    };
    var HP = "precision highp float; ", P = {mesh: make(VIEW, PAINT), cast: make(CAST, DEEP), sky: make(HP + FULL, SKY), leaf: make(HP + LEAFV.replace("CAMERA", "cam * vec4(w, 1.0)"), LEAFP), leafcast: make(HP + LEAFV.replace("CAMERA", "sp"), LEAFC), grass: make(HP + GRASSV, GRASSP)}; P.clear = P.cap = P.mesh;
    var full = gl.createBuffer(); gl.bindBuffer(gl.ARRAY_BUFFER, full); gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 0, 1, -1, 0, 1, 1, 0, -1, -1, 0, 1, 1, 0, -1, 1, 0]), gl.STATIC_DRAW);
    var MAP = small ? 1024 : 2048, tex = gl.createTexture(), depth = gl.createRenderbuffer(), frame = gl.createFramebuffer();
    gl.bindTexture(gl.TEXTURE_2D, tex); gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, MAP, MAP, 0, gl.RGBA, gl.UNSIGNED_BYTE, null); [[gl.TEXTURE_MIN_FILTER, gl.NEAREST], [gl.TEXTURE_MAG_FILTER, gl.NEAREST], [gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE], [gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE]].forEach(function(v) { gl.texParameteri(gl.TEXTURE_2D, v[0], v[1]); });
    gl.bindRenderbuffer(gl.RENDERBUFFER, depth); gl.renderbufferStorage(gl.RENDERBUFFER, gl.DEPTH_COMPONENT16, MAP, MAP); gl.bindFramebuffer(gl.FRAMEBUFFER, frame); gl.framebufferTexture2D(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0, gl.TEXTURE_2D, tex, 0); gl.framebufferRenderbuffer(gl.FRAMEBUFFER, gl.DEPTH_ATTACHMENT, gl.RENDERBUFFER, depth); gl.bindFramebuffer(gl.FRAMEBUFFER, null);
    gl.enable(gl.DEPTH_TEST);
    for (var k = 0; k < 4; k++) gl.enableVertexAttribArray(k);
    var show = function(name) { var g = groups[name]; if (!g || !g.count) return; if (g.fn) build(g); gl.bindBuffer(gl.ARRAY_BUFFER, g.buffer); [[3, 0], [3, 3], [3, 6], [4, 9]].forEach(function(row, i) { gl.vertexAttribPointer(i, row[0], gl.FLOAT, false, FLOATS * 4, row[1] * 4); }); gl.drawArrays(gl.TRIANGLES, 0, g.count); };
    var set = function(u, name, v) { if (u[name] === undefined || v === undefined) return; if (typeof v === "number") gl.uniform1f(u[name], v); else if (v.length === 3) gl.uniform3fv(u[name], v); else if (v.length === 2) gl.uniform2fv(u[name], v); else if (v.length === 16) gl.uniformMatrix4fv(u[name], false, v); else gl.uniform4fv(u[name], v); };
    var view = null, quality = 1, FLAT = {ground: 1, hills: 1, woods: 1, tufts: 1, grass: 1, wing: 1, bee_far: 1, comb_0: 1, comb_1: 1, comb_2: 1, comb_3: 1};

    // 상태: cam(eye, yaw, pitch, x, y, lens), focus(그림자를 뜰 자리), wide(그 넓이), sun 과 빛깔들(sunC, amb, low, skyT, skyB), haze(안개), inside(벌집 속이면 1), lampAt, look(벌의 눈), veil 과 veilC(화면을 덮는 색),
    //      season(0 봄, 1 여름, 2 가을), wind, parts([이름, 표, {tint, grow, alpha, cap, sapC}])
    function draw(s) {
        var r = Math.min(small ? 1.7 : 1.5, window.devicePixelRatio || 1) * quality, W = Math.round(canvas.offsetWidth * r), H = Math.round(canvas.offsetHeight * r), k;
        if (canvas.width !== W || canvas.height !== H) { canvas.width = W; canvas.height = H; }
        var c = s.cam, ratio = W / H, cp = Math.cos(c.pitch), F = c.lens, to = [Math.sin(c.yaw) * cp, Math.sin(c.pitch), -Math.cos(c.yaw) * cp], side = [Math.cos(c.yaw), 0, Math.sin(c.yaw)], up = cross(side, to), eye = c.eye;
        var n0 = s.near || 0.12, f0 = 1600, zz = (f0 + n0) / (f0 - n0), zw = 2 * f0 * n0 / (f0 - n0), fx = F / ratio, M = [];
        for (k = 0; k < 3; k++) M.push(side[k] * fx + to[k] * c.x, up[k] * F + to[k] * c.y, to[k] * zz, to[k]);
        M.push(-dot(side, eye) * fx - dot(to, eye) * c.x, -dot(up, eye) * F - dot(to, eye) * c.y, -dot(to, eye) * zz - zw, -dot(to, eye));
        view = {m: M, eye: eye};
        var L = norm(s.sun), lx = norm(cross([0, 1, 0], L)), ly = cross(L, lx), wide = s.wide || 20, D = Math.max(12, wide * 5), O = s.focus || [0, 0, 0], lamp = [];
        for (k = 0; k < 3; k++) lamp.push(lx[k] / wide, ly[k] / wide, -L[k] / D, 0); lamp.push(-dot(lx, O) / wide, -dot(ly, O) / wide, dot(L, O) / D, 1);
        var all = {eye: eye, side: side, up: up, to: to, cam: M, lamp: lamp, sun: L, lens: [1 / fx, 1 / F, c.x, c.y], grow: 1, cap: -1, alpha: 1, tint: ONE, sapC: ONE}, ID = move(0, 0, 0), last = null;
        var put = function(p) { if (last === p) return; last = p; gl.useProgram(p.pr); [s, all].forEach(function(o) { for (var name in o) if (p.u[name] !== undefined && (typeof o[name] === "number" || o[name].length)) set(p.u, name, o[name]); }); };
        var one = function(row, p) { var o = row[2] || {}; put(p); set(p.u, "model", row[1] || ID); set(p.u, "tint", o.tint || ONE); set(p.u, "grow", o.grow === undefined ? 1 : o.grow); set(p.u, "alpha", o.alpha === undefined ? 1 : o.alpha); set(p.u, "cap", o.cap === undefined ? -1 : o.cap); if (o.sapC) set(p.u, "sapC", o.sapC); show(row[0]); };
        gl.disable(gl.BLEND); gl.depthMask(true); gl.activeTexture(gl.TEXTURE1); gl.bindTexture(gl.TEXTURE_2D, atlas); gl.activeTexture(gl.TEXTURE2); gl.bindTexture(gl.TEXTURE_2D, words); gl.activeTexture(gl.TEXTURE0); gl.bindTexture(gl.TEXTURE_2D, null);
        if (!s.inside) { gl.bindFramebuffer(gl.FRAMEBUFFER, frame); gl.viewport(0, 0, MAP, MAP); gl.clearColor(1, 1, 1, 1); gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT); all.side = lx; all.up = ly; s.parts.forEach(function(row) { var g = groups[row[0]]; if (!g || FLAT[row[0]] || g.kind === "clear" || g.kind === "grass" || row[2] && row[2].grow === 0) return; one(row, g.kind === "leaf" ? P.leafcast : P.cast); }); all.side = side; all.up = up; last = null; gl.bindFramebuffer(gl.FRAMEBUFFER, null); }
        gl.bindTexture(gl.TEXTURE_2D, tex); gl.viewport(0, 0, W, H); var back = s.veilC.map(function(v) { return v * s.veil; }), hot = 1 + Math.max(0, Math.max(back[0], back[1], back[2]) - 0.72) * 0.55; back = back.map(function(v) { return Math.pow(v / hot, 1 / 2.2); }); gl.clearColor(back[0], back[1], back[2], 1); // 빈 곳도 덮는 색을 따라간다
        gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);
        ["mesh", "cap", "grass", "leaf"].forEach(function(kind) { s.parts.forEach(function(row) { var g = groups[row[0]]; if (g && g.kind === kind && !(row[2] && row[2].grow === 0)) one(row, P[kind]); }); });
        if (!s.inside) { put(P.sky); gl.depthFunc(gl.LEQUAL); gl.bindBuffer(gl.ARRAY_BUFFER, full); for (k = 0; k < 4; k++) gl.vertexAttribPointer(k, 3, gl.FLOAT, false, 12, 0); gl.drawArrays(gl.TRIANGLES, 0, 6); gl.depthFunc(gl.LESS); }
        gl.enable(gl.BLEND); gl.blendFunc(gl.SRC_ALPHA, gl.ONE_MINUS_SRC_ALPHA); gl.depthMask(false); s.parts.forEach(function(row) { var g = groups[row[0]]; if (g && g.kind === "clear") one(row, P.clear); }); gl.depthMask(true); gl.disable(gl.BLEND);
    }

    return {
        draw: draw, group: group, warm: warm, comb: comb, pour: pour, bee: bee, label: label, hex: hex, move: move, size: size, spin: spin, times: times, face: face, apply: apply, norm: norm, cross: cross, curve: curve, seat: seat, DOOR: DOOR, BLOOM: BLOOM, TABLE: TABLE, LAND: LAND, BRANCH: BRANCH, JAR: JAR, GAP: GAP,
        shape: {patch: patch, tube: tube, pipe: pipe, orb: orb, box: box, turn: turn, curve: curve, push: push, set: function(m) { mat = m; }},
        quality: function(v) { quality = v; },
        spot: function(p) { if (!view) return null; var m = view.m, q = [0, 1, 3].map(function(k) { return m[k] * p[0] + m[4 + k] * p[1] + m[8 + k] * p[2] + m[12 + k]; }); return q[2] < 0.2 ? null : [(q[0] / q[2] * 0.5 + 0.5) * canvas.offsetWidth, (0.5 - q[1] / q[2] * 0.5) * canvas.offsetHeight]; }
    };
}
