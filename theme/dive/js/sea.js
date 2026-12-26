// 다이빙 테마의 3D 바다. 바깥 프로그램을 쓰지 않고 WebGL 로 그린다. 길이는 미터이고 물낯이 y=0, 아래로 갈수록 음수다.
// siteSea(canvas, 가게 이름) 는 {draw(상태), spot(자리), wave(자리), floor(자리), hex, move, spin, times, apply} 를 준다.
function siteSea(canvas, title) {
    var gl = canvas.getContext("webgl", {alpha: false, antialias: true});
    if (!gl) return null;

    var small = window.innerWidth < 769, groups = {}, now = null, mat = null, sway = null, phase = 0, base = 0, seed = 11, TAU = 6.283185;
    var rand = function(a, b) { seed = (seed * 16807) % 2147483647; var r = seed / 2147483647; return a === undefined ? r : a + (b - a) * r; };
    var hex = function(s) { var n = parseInt(s.trim().replace("#", ""), 16); return [n >> 16 & 255, n >> 8 & 255, n & 255].map(function(v) { return Math.pow(v / 255, 2.2); }); };
    var mix = function(a, b, t) { return [0, 1, 2].map(function(k) { return a[k] + (b[k] - a[k]) * t; }); }, clamp = function(v, a, b) { return Math.min(b, Math.max(a, v)); }, smooth = function(a, b, t) { t = clamp((t - a) / (b - a), 0, 1); return t * t * (3 - 2 * t); };
    var dot = function(a, b) { return a[0] * b[0] + a[1] * b[1] + a[2] * b[2]; }, cross = function(a, b) { return [a[1] * b[2] - a[2] * b[1], a[2] * b[0] - a[0] * b[2], a[0] * b[1] - a[1] * b[0]]; };
    var sub = function(a, b) { return [a[0] - b[0], a[1] - b[1], a[2] - b[2]]; }, norm = function(v) { var l = Math.hypot(v[0], v[1], v[2]) || 1; return [v[0] / l, v[1] / l, v[2] / l]; };

    // 옮기고 돌리는 표(세로로 적은 4x4)
    var times = function(a, b) { var o = [], i, j; for (i = 0; i < 4; i++) for (j = 0; j < 4; j++) o.push(a[j] * b[i * 4] + a[4 + j] * b[i * 4 + 1] + a[8 + j] * b[i * 4 + 2] + a[12 + j] * b[i * 4 + 3]); return o; };
    var move = function(x, y, z) { return [1, 0, 0, 0, 0, 1, 0, 0, 0, 0, 1, 0, x, y, z, 1]; };
    var spin = function(v, a) { v = norm(v); var c = Math.cos(a), s = Math.sin(a), t = 1 - c, x = v[0], y = v[1], z = v[2]; return [t * x * x + c, t * x * y + s * z, t * x * z - s * y, 0, t * x * y - s * z, t * y * y + c, t * y * z + s * x, 0, t * x * z + s * y, t * y * z - s * x, t * z * z + c, 0, 0, 0, 0, 1]; };
    var apply = function(m, p) { return [0, 1, 2].map(function(k) { return m[k] * p[0] + m[4 + k] * p[1] + m[8 + k] * p[2] + m[12 + k]; }); };

    // 모양 만들기: 꼭짓점마다 자리 3, 방향 3, 색 3, 재질 1, 흔들리는 정도 1, 때 1, 번호 1
    // 재질: 0 무광, 1 오리발(고른 색), 2 쇠, 3 매끈한 것, 4 유리, 5 산호, 6 바위와 모래, 7 등, 8 물고기, 9 창, 10 맑은 실리콘, 12 간판
    var push = function(p, n, c, m, along) {
        if (mat) { p = apply(mat, p); n = [0, 1, 2].map(function(k) { return mat[k] * n[0] + mat[4 + k] * n[1] + mat[8 + k] * n[2]; }); }
        now.push(p[0], p[1], p[2], n[0], n[1], n[2], c[0], c[1], c[2], m || 0, along !== undefined ? along : sway ? Math.pow(clamp((p[1] - sway[0]) / sway[1], 0, 1), 1.5) * sway[2] : 0, phase, base);
    };
    var patch = function(fn, nu, nv, color, m, flip, along) { // fn(u, v) 가 주는 면
        var at = [], e = 0.002, i, j;
        for (i = 0; i <= nu; i++) for (j = 0; j <= nv; j++) {
            var u = i / nu, v = j / nv, p = fn(u, v), a = fn(u + e > 1 ? u - e : u + e, v), b = fn(u, v + e > 1 ? v - e : v + e), su = u + e > 1 ? -1 : 1, sv = v + e > 1 ? -1 : 1, n = cross(sub(b, p), sub(a, p)), k = su * sv * (flip ? -1 : 1);
            at.push([p, Math.hypot(n[0], n[1], n[2]) < 1e-13 ? null : norm([n[0] * k, n[1] * k, n[2] * k]), typeof color === "function" ? color(u, v) : color, typeof m === "function" ? m(u, v) : m, along ? along(u, v) : undefined]);
        }
        var g = function(i, j) { return at[i * (nv + 1) + j]; };
        for (i = 0; i < nu; i++) for (j = 0; j < nv; j++) [[0, 0], [1, 0], [1, 1], [0, 0], [1, 1], [0, 1]].forEach(function(q) { var o = g(i + q[0], j + q[1]), n = o[1] || g(i + 1 - q[0], j)[1] || g(i, j + 1 - q[1])[1] || [0, 1, 0]; push(o[0], n, o[2], o[3], o[4]); });
    };
    var tube = function(path, r, nu, nv, color, m) { // path(t) 를 따라가는 관. r 은 굵기나 t => [옆, 위]
        patch(function(u, v) {
            var p = path(u), d = norm(sub(path(Math.min(1, u + 0.01)), path(Math.max(0, u - 0.01)))), s = norm(cross(d, Math.abs(d[1]) > 0.95 ? [1, 0, 0] : [0, 1, 0])), t = cross(s, d), w = typeof r === "function" ? r(u) : [r, r], a = v * TAU;
            return [0, 1, 2].map(function(k) { return p[k] + s[k] * Math.cos(a) * w[0] + t[k] * Math.sin(a) * w[1]; });
        }, nu, nv, color, m, true);
    };
    var pipe = function(a, b, r1, r2, color, m, seg) { // 곧은 관
        var d = norm(sub(b, a)), s = norm(cross(d, Math.abs(d[1]) > 0.95 ? [1, 0, 0] : [0, 1, 0])), t = cross(s, d), n = seg || 12;
        var at = function(k, i) { var q = i / n * TAU, c = Math.cos(q), z = Math.sin(q), o = k ? b : a, r = k ? r2 : r1; return [[0, 1, 2].map(function(j) { return o[j] + (s[j] * c + t[j] * z) * r; }), [0, 1, 2].map(function(j) { return s[j] * c + t[j] * z; })]; };
        for (var i = 0; i < n; i++) {
            [[0, 0], [1, 0], [1, 1], [0, 0], [1, 1], [0, 1]].forEach(function(q) { var o = at(q[0], i + q[1]); push(o[0], o[1], color, m); });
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
    var bend = function(list) { return function(t) { var k = t * (list.length - 1), i = Math.min(list.length - 2, Math.floor(k)), f = k - i, p = list[Math.max(0, i - 1)], a = list[i], b = list[i + 1], c = list[Math.min(list.length - 1, i + 2)]; return [0, 1, 2].map(function(j) { return 0.5 * (2 * a[j] + (b[j] - p[j]) * f + (2 * p[j] - 5 * a[j] + 4 * b[j] - c[j]) * f * f + (3 * a[j] - p[j] - 3 * b[j] + c[j]) * f * f * f); }); }; };
    var FLOATS = 13, group = function(name, fn) { now = []; mat = sway = null; phase = base = 0; fn(); var b = gl.createBuffer(); gl.bindBuffer(gl.ARRAY_BUFFER, b); gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(now), gl.STATIC_DRAW); groups[name] = {buffer: b, count: now.length / FLOATS}; now = []; };
    var ONE = [1, 1, 1], STEEL = hex("#cfd4da"), DARK = hex("#1a2029"), BLACK = hex("#12161d"), WHITE = hex("#f5f3ee"), Q = small ? 0.7 : 1, seg = function(n) { return Math.max(4, Math.round(n * Q)); };

    // 1. 짝 다이버. 앞이 +x, 등이 +y, 엉덩이가 가운데다. 다리는 따로 움직인다
    var SUIT = hex("#1c2733"), PANEL = hex("#3a4b5e"), TANK = hex("#f4c51f");
    group("body", function() {
        tube(function(t) { return [-0.06 + 0.6 * t, 0.012 * Math.sin(t * 3.14), 0]; }, function(t) { var w = 0.128 + 0.05 * Math.sin(Math.min(1, t * 1.25) * 1.57) - 0.1 * Math.pow(Math.max(0, t - 0.82) / 0.18, 2); return [w, w * 0.68]; }, seg(20), seg(20), SUIT, 3);
        // 조끼: 몸보다 조금 부풀었다
        tube(function(t) { return [0.1 + 0.36 * t, 0.018, 0]; }, function(t) { var e = Math.sqrt(Math.max(0, 1 - Math.pow(Math.abs(t * 2 - 1), 5))); return [0.14 + 0.057 * e, 0.09 + 0.05 * e]; }, seg(16), seg(22), hex("#2b3440"), 0);
        [-1, 1].forEach(function(s) { tube(bend([[0.12, -0.09, s * 0.12], [0.3, -0.125, s * 0.11], [0.45, -0.075, s * 0.12], [0.49, 0.06, s * 0.12]]), function() { return [0.022, 0.008]; }, 14, 8, PANEL, 0); });
        // 공기통
        pipe([0.02, 0.2, 0], [0.5, 0.215, 0], 0.088, 0.088, TANK, 3, seg(22)); orb(0.02, 0.2, 0, 0.045, 0.088, 0.088, 8, seg(20), TANK, 3); orb(0.5, 0.215, 0, 0.07, 0.088, 0.088, 8, seg(20), TANK, 3);
        pipe([0.55, 0.217, 0], [0.62, 0.219, 0], 0.024, 0.02, STEEL, 2, 12); pipe([0.6, 0.218, -0.05], [0.6, 0.218, 0.05], 0.017, 0.017, STEEL, 2, 10); [0.12, 0.36].forEach(function(x) { pipe([x, 0.204, 0], [x + 0.03, 0.205, 0], 0.0915, 0.0915, DARK, 0, seg(22)); });
        // 머리와 물안경
        pipe([0.5, 0.012, 0], [0.62, 0.03, 0], 0.062, 0.068, SUIT, 3, 14); orb(0.7, 0.045, 0, 0.128, 0.112, 0.098, seg(16), seg(18), SUIT, 3);
        patch(function(u, v) { var a = (v - 0.5) * 2.1, y = 0.07 - u * 0.094; return [0.703 + Math.cos(a) * 0.127 + 0.012, y, Math.sin(a) * 0.098]; }, 4, 14, hex("#8fd8ee"), 4, true);
        [[0.075, 0.016], [-0.027, 0.018]].forEach(function(r) { tube(function(t) { var a = (t - 0.5) * 2.3; return [0.706 + Math.cos(a) * 0.129 + 0.01, r[0], Math.sin(a) * 0.1]; }, r[1] * 0.75, 14, 8, BLACK, 3); });
        orb(0.835, 0.005, 0, 0.022, 0.026, 0.017, 7, 10, BLACK, 3); tube(function(t) { var a = t * TAU; return [0.7 + Math.cos(a) * 0.125, 0.038 + 0.004 * Math.sin(a * 2), Math.sin(a) * 0.103]; }, function() { return [0.004, 0.013]; }, 26, 6, BLACK, 0);
        // 호흡기와 줄
        pipe([0.8, -0.045, 0], [0.862, -0.056, 0], 0.034, 0.038, DARK, 3, 16); pipe([0.862, -0.056, 0], [0.868, -0.057, 0], 0.028, 0.026, TANK, 3, 16);
        tube(bend([[0.6, 0.218, 0.05], [0.64, 0.2, 0.17], [0.74, 0.09, 0.21], [0.82, -0.02, 0.13], [0.83, -0.05, 0.03]]), 0.0088, 24, 8, BLACK, 3); tube(bend([[0.6, 0.218, -0.05], [0.56, 0.13, -0.19], [0.4, -0.04, -0.23], [0.25, -0.1, -0.17]]), 0.008, 20, 7, BLACK, 3);
        // 팔: 앞으로 모으고 오른손에 등을 든다
        [-1, 1].forEach(function(s) {
            var arm = bend([[0.44, 0, s * 0.155], [0.5, -0.09, s * 0.225], [0.6, -0.17, s * 0.2], [0.76, -0.175, s * 0.13], [0.84, -0.16, s * 0.095]]);
            tube(arm, function(t) { var k = 0.054 - 0.021 * t; return [k, k]; }, seg(20), seg(12), SUIT, 3); orb(0.855, -0.158, s * 0.092, 0.05, 0.026, 0.034, 8, 10, PANEL, 0);
        });
        pipe([0.84, -0.13, 0.095], [0.95, -0.125, 0.09], 0.022, 0.022, DARK, 3, 12); pipe([0.95, -0.125, 0.09], [0.985, -0.123, 0.088], 0.03, 0.033, DARK, 3, 14); pipe([0.985, -0.123, 0.088], [0.988, -0.123, 0.088], 0.027, 0.027, ONE, 7, 14);
        pipe([0.71, -0.17, -0.135], [0.745, -0.172, -0.13], 0.043, 0.043, BLACK, 3, 14); // 손목의 컴퓨터
    });
    group("thigh", function() { tube(function(t) { return [-0.43 * t, 0, 0]; }, function(t) { var k = 0.088 - 0.03 * t; return [k, k]; }, seg(12), seg(14), SUIT, 3); orb(0, 0, 0, 0.09, 0.09, 0.088, 8, 12, SUIT, 3); orb(-0.43, 0, 0, 0.058, 0.06, 0.058, 8, 12, PANEL, 0); });
    group("shin", function() { tube(function(t) { return [-0.4 * t, 0.012 * Math.sin(t * 3), 0]; }, function(t) { var k = 0.056 + 0.012 * Math.sin(t * 2.6) - 0.021 * t; return [k, k]; }, seg(12), seg(14), SUIT, 3); });
    // 오리발: 발목이 가운데고 뒤로 뻗는다. 흔들리는 정도에 발끝까지의 거리를 적는다
    var blade = function(kind) {
        var L = kind === 1 ? 0.5 : 0.6, split = kind === 2;
        orb(-0.03, -0.012, 0, 0.105, 0.052, 0.062, 10, seg(14), DARK, 3); tube(function(t) { return [0.03 - 0.03 * Math.sin(t * 3.14), 0.02 - 0.06 * t, (t - 0.5) * 0.09]; }, 0.011, 10, 6, DARK, 3);
        patch(function(u, v) { var w = 0.066 + 0.05 * Math.pow(u, 0.75), z = (v - 0.5) * 2, end = Math.sqrt(Math.max(0, 1 - Math.pow(u, 14))), notch = split ? 0.11 * Math.pow(Math.max(0, 1 - Math.abs(z) * 2.4), 1) * u : 0.045 * (1 - z * z) * u; return [-0.09 - L * u + notch, 0.006 * (1 - u) + 0.012 * Math.cos(z * 9.4) * (1 - u * 0.6) * 0.5, z * w * (0.5 + 0.5 * end)]; }, seg(18), seg(16), ONE, 1, false, function(u) { return u; });
        [-1, 1].forEach(function(s) { patch(function(u, v) { var w = 0.066 + 0.05 * Math.pow(u, 0.75), a = v * TAU; return [-0.09 - L * 0.96 * u, Math.cos(a) * (0.014 - 0.009 * u), s * w * 0.985 + Math.sin(a) * 0.006]; }, 14, 8, DARK, 3, true, function(u) { return u * 0.96; }); });
    };
    group("fin", function() { blade(0); });

    // 2. 거북
    group("shell", function() {
        var A = hex("#6d5a35"), B = hex("#a98f55"), C = hex("#d9cfae");
        patch(function(u, v) { var a = u * 1.5708, b = v * TAU, r = Math.sin(a), k = 1 + 0.12 * Math.cos(b); return [Math.cos(b) * r * 0.44 * (Math.cos(b) < 0 ? 1.12 : 1), Math.cos(a) * 0.17 * k, Math.sin(b) * r * 0.35]; }, seg(18), seg(30), function(u, v) { var h = Math.abs(Math.sin(v * TAU * 5)) * Math.abs(Math.sin(u * 9)); return mix(B, A, clamp(h * 1.6, 0, 1)); }, 3);
        patch(function(u, v) { var a = u * 1.5708, b = v * TAU, r = Math.sin(a); return [Math.cos(b) * r * 0.44 * (Math.cos(b) < 0 ? 1.12 : 1), -Math.cos(a) * 0.075, Math.sin(b) * r * 0.35]; }, 8, seg(24), C, 0, true);
        tube(function(t) { return [0.38 + 0.16 * t, 0.01 + 0.03 * t, 0]; }, function(t) { return [0.07, 0.062]; }, 8, 12, B, 0); orb(0.6, 0.05, 0, 0.105, 0.072, 0.072, 10, 14, function(u, v) { return mix(B, A, 0.5 + 0.5 * Math.sin(v * 40) * Math.sin(u * 18)); }, 3); [-1, 1].forEach(function(s) { orb(0.645, 0.07, s * 0.056, 0.017, 0.017, 0.013, 6, 8, BLACK, 3); });
    });
    var flip = function(len, wide, back) { var A = hex("#6d5a35"), B = hex("#c0a86c"); patch(function(u, v) { var z = u * len, w = wide * Math.sin(Math.min(1, 0.28 + u * 1.05) * 3.14 * 0.62 + 0.4) * (1 - Math.pow(u, 6)), a = v * TAU; return [-back * u * u + Math.cos(a) * w, Math.sin(a) * 0.018 * (1 - u * 0.7), z]; }, 14, 12, function(u, v) { return mix(B, A, 0.5 + 0.5 * Math.sin(u * 30) * Math.sin(v * 24)); }, 3); };
    group("flipper", function() { flip(0.52, 0.1, 0.26); });
    group("paddle", function() { flip(0.24, 0.08, 0.16); });

    // 3. 배. 뱃머리가 +x, 물낯이 y=0
    var FIN = hex("#f0522d");
    group("boat", function() {
        var L = 7.4, half = function(t) { return 1.22 * Math.pow(Math.min(1, (1 - t) * 2.2 + 0.0001), 0.55) * (0.9 + 0.1 * Math.min(1, t * 4)); }, top = function(t) { return 0.74 + 0.42 * Math.pow(t, 2.4); };
        patch(function(u, v) { var a = (v * 2 - 1), k = Math.abs(a), w = half(u), y = top(u) - (top(u) + 0.52 * (1 - Math.pow(u, 5))) * Math.pow(1 - k, 1) * 1; return [-L / 2 + L * u + 0.35 * u * u * k, y, Math.sign(a) * w * Math.pow(k, 0.42)]; }, seg(40), seg(28), function(u, v) { var k = Math.abs(v * 2 - 1); return k < 0.46 ? hex("#1d3a52") : k > 0.8 && k < 0.92 ? FIN : WHITE; }, 3);
        pipe([-L / 2, -0.1, 0], [-L / 2 - 0.01, -0.1, 0], 0.01, 0.01, WHITE, 0, 5);
        patch(function(u, v) { var y = 0.5 + 0.35 * Math.pow(u, 2.4); return [-L / 2 + L * u * 0.99, y, (v - 0.5) * 2 * half(u) * 0.97]; }, 20, 2, hex("#c9b48c"), 0, true); // 갑판
        patch(function(u, v) { return [-L / 2, -0.42 + 1.16 * u, (v - 0.5) * 2 * half(0) * Math.pow(Math.max(0.05, u), 0.42)]; }, 6, 2, WHITE, 3); // 뒤
        [-1, 1].forEach(function(s) { tube(function(t) { return [-L / 2 + L * t + 0.35 * t * t, top(t) + 0.01, s * half(t)]; }, 0.045, 30, 8, hex("#e6e2d8"), 3); });
        // 조타실
        box(0.7, 1.32, 0, 1.9, 1.62, 1.7, WHITE, 3); box(0.6, 2.2, 0, 2.7, 0.1, 2.06, hex("#1d3a52"), 3);
        [-1, 1].forEach(function(s) { [0.18, 1.12].forEach(function(x) { box(x, 1.6, s * 0.855, 0.74, 0.62, 0.02, hex("#27506b"), 9); }); }); box(1.655, 1.62, 0, 0.02, 0.6, 1.36, hex("#27506b"), 9);
        // 지붕과 기둥
        box(-1.75, 2.17, 0, 2.4, 0.06, 2.0, FIN, 0); [-2.8, -1.7].forEach(function(x) { [-0.92, 0.92].forEach(function(z) { pipe([x, 0.6, z], [x, 2.16, z], 0.026, 0.026, STEEL, 2, 8); }); });
        // 공기통 걸이
        for (var i = 0; i < 6; i++) [-0.78, 0.78].forEach(function(z) { var x = -2.62 + i * 0.29; pipe([x, 0.55, z], [x, 1.12, z], 0.093, 0.093, i % 3 === 1 ? STEEL : TANK, i % 3 === 1 ? 2 : 3, 14); orb(x, 1.12, z, 0.093, 0.06, 0.093, 6, 12, i % 3 === 1 ? STEEL : TANK, 3); pipe([x, 1.16, z], [x, 1.25, z], 0.022, 0.02, STEEL, 2, 8); }); [-0.66, 0.66].forEach(function(z) { box(-1.9, 0.92, z, 1.85, 0.05, 0.04, hex("#8a6b45"), 0); });
        // 사다리와 추진기
        [-0.24, 0.24].forEach(function(z) { tube(bend([[-3.5, 1.2, z], [-3.86, 1.22, z], [-3.94, 0.6, z], [-4.08, -0.9, z]]), 0.022, 18, 8, STEEL, 2); }); for (i = 0; i < 5; i++) pipe([-3.95 - i * 0.03, 0.42 - i * 0.29, -0.24], [-3.95 - i * 0.03, 0.42 - i * 0.29, 0.24], 0.02, 0.02, STEEL, 2, 7);
        box(-3.86, 0.55, 0.72, 0.34, 0.62, 0.36, BLACK, 3); box(-3.9, -0.1, 0.72, 0.16, 0.9, 0.1, BLACK, 3); pipe([-4.02, -0.5, 0.72], [-3.76, -0.5, 0.72], 0.055, 0.03, BLACK, 3, 10); for (i = 0; i < 3; i++) { mat = times(move(-4.04, -0.5, 0.72), spin([1, 0, 0], i * 2.09)); box(0, 0.1, 0, 0.02, 0.18, 0.08, STEEL, 2); } mat = null;
        // 다이버가 물속에 있다는 깃발: 빨강에 흰 빗금
        pipe([-0.4, 2.2, 0], [-0.4, 3.7, 0], 0.022, 0.016, STEEL, 2, 8);
        patch(function(u, v) { return [-0.42 - u * 0.92, 3.64 - v * 0.62 - u * 0.04, 0.05 * Math.sin(u * 7)]; }, 22, 14, function(u, v) { return Math.abs(u - v) < 0.14 ? WHITE : hex("#d8261c"); }, 0);
        // 이름판: 물에서 올려다봐도 지붕에 가리지 않게 가장자리에 세운다
        [-1, 1].forEach(function(s) { box(0.72, 2.62, s * 0.93, 2.5, 0.68, 0.08, hex("#10283b"), 0); [[0, 0], [1, 0], [1, 1], [0, 0], [1, 1], [0, 1]].forEach(function(q) { push([0.72 + s * (q[0] - 0.5) * 2.4, 2.92 - q[1] * 0.6, s * 0.976], [0, 0, s], [q[0], q[1], 0], 12); }); });
        tube(bend([[2.05, 0.9, -0.75], [2.9, 1.42, -0.52], [3.86, 1.72, 0], [2.9, 1.42, 0.52], [2.05, 0.9, 0.75]]), 0.022, 40, 8, STEEL, 2); [-0.6, 0.6].forEach(function(z) { pipe([2.7, 0.75, z], [2.7, 1.32, z], 0.018, 0.018, STEEL, 2, 7); });
    });
    group("buoy", function() { orb(0, 0.1, 0, 0.27, 0.27, 0.27, seg(18), seg(26), function(u) { return u > 0.42 && u < 0.56 ? WHITE : FIN; }, 3); pipe([0, 0.34, 0], [0, 1.15, 0], 0.014, 0.012, STEEL, 2, 7); patch(function(u, v) { return [u * 0.42, 1.12 - v * 0.28, 0.03 * Math.sin(u * 7)]; }, 12, 10, function(u, v) { return Math.abs(u - v) < 0.15 ? WHITE : hex("#d8261c"); }, 0); });
    group("rope", function() { // 한 길(1.8m)마다 띠를 감았다
        pipe([0, 0.05, 0], [0, -19.3, 0], 0.016, 0.016, hex("#e9e3d2"), 0, 8);
        for (var i = 1; i <= 10; i++) { pipe([0, -i * 1.8 + 0.055, 0], [0, -i * 1.8 - 0.055, 0], 0.03, 0.03, i === 10 ? hex("#ffd21f") : hex("#f7f4ea"), 0, 10); pipe([0, -i * 1.8 + 0.018, 0], [0, -i * 1.8 - 0.018, 0], 0.0315, 0.0315, hex("#e8431f"), 0, 10); }
        box(0, -19.35, 0, 0.62, 0.42, 0.62, hex("#77756f"), 0);
    });

    // 4. 바닥과 암초. 오른쪽 뒤가 높다
    var hash2 = function(x, y) { var s = Math.sin(x * 127.1 + y * 311.7) * 43758.5453; return s - Math.floor(s); };
    var noise = function(x, y) { var i = Math.floor(x), j = Math.floor(y), f = x - i, g = y - j; f = f * f * (3 - 2 * f); g = g * g * (3 - 2 * g); return (hash2(i, j) * (1 - f) + hash2(i + 1, j) * f) * (1 - g) + (hash2(i, j + 1) * (1 - f) + hash2(i + 1, j + 1) * f) * g; };
    var floor = function(x, z) {
        var r = x * 0.8 - z * 0.46 - 1.9 + (noise(x * 0.24 + 3, z * 0.24) - 0.5) * 4.4, k = smooth(1.1, 9.6, r), y = -19.3 + 13.6 * k, step = 2.3, q = y / step, f = q - Math.floor(q);
        y = y * (1 - 0.55 * Math.min(1, k * 4)) + (Math.floor(q) + smooth(0.25, 0.75, f)) * step * 0.55 * Math.min(1, k * 4);
        return y + (noise(x * 0.6, z * 0.6) - 0.5) * (0.5 + 1.8 * k) + (noise(x * 1.9 + 9, z * 1.9) - 0.5) * (0.1 + 0.8 * k) + (noise(x * 4.3, z * 4.3 + 5) - 0.5) * 0.22 * k;
    };
    var ROCK = hex("#4c4348"), SAND = hex("#d8c8a2"), PINK = hex("#a8496a"), RUST = hex("#b4572a"), MOSS = hex("#66742f");
    group("ground", function() {
        var nx = small ? 78 : 120, nz = small ? 66 : 100, X = function(i) { var k = i / nx * 2 - 1; return 3 + (k * 0.45 + Math.pow(k, 3) * 0.55) * 34; }, Z = function(j) { var k = j / nz * 2 - 1; return -4 + (k * 0.45 + Math.pow(k, 3) * 0.55) * 34; }, at = [], i, j;
        for (i = 0; i <= nx; i++) for (j = 0; j <= nz; j++) {
            var x = X(i), z = Z(j), y = floor(x, z), e = 0.12, n = norm([y - floor(x + e, z), e, y - floor(x, z + e)]), flat = smooth(0.72, 0.93, n[1]) * smooth(-14.5, -17.5, y), a = noise(x * 0.9 + 20, z * 0.9 + y * 0.5), b = noise(x * 1.7, z * 1.7 + y), c = mix(ROCK, PINK, smooth(0.5, 0.72, a));
            c = mix(c, RUST, smooth(0.62, 0.8, b) * 0.9); c = mix(c, MOSS, smooth(-11, -7, y) * smooth(0.4, 0.8, n[1]) * 0.8); c = mix(c, SAND, flat);
            at.push([[x, y, z], n, c, flat]);
        }
        for (i = 0; i < nx; i++) for (j = 0; j < nz; j++) [[0, 0], [1, 0], [1, 1], [0, 0], [1, 1], [0, 1]].forEach(function(q) { var o = at[(i + q[0]) * (nz + 1) + j + q[1]]; push(o[0], o[1], o[2], 6, o[3]); });
    });
    // 산호 정원: 등을 비추는 자리. 여기에 가장 촘촘히 심는다
    var GARDEN = [2.6, floor(2.6, -2.6), -2.6];
    var soft = function(x, z, s, c) { // 가시 없는 산호(연산호): 통통한 줄기 끝에 알갱이가 뭉쳐 있다
        var y = floor(x, z) - 0.05, pale = mix(c, [0.95, 0.74, 0.7], 0.5), lean = [rand(-0.25, 0.25), rand(-0.1, 0.25)]; mat = null; sway = [y, s, 0.17 * s]; phase = rand(0, 6);
        var top = function(t) { return [x + lean[0] * s * t * t, y + s * 0.62 * t, z + lean[1] * s * t * t]; }; tube(top, function(t) { var k = s * (0.085 - 0.04 * t); return [k, k]; }, 5, 7, pale, 5);
        var n = small ? 7 : 10;
        for (var i = 0; i < n; i++) {
            var t = 0.34 + 0.66 * i / (n - 1), o = top(t), a = i * 2.4 + phase, l = s * (0.36 - 0.17 * t), e = [o[0] + Math.cos(a) * l, o[1] + s * (0.1 + 0.2 * t), o[2] + Math.sin(a) * l]; pipe(o, e, s * 0.034, s * 0.02, pale, 5, 5);
            for (var k = 0; k < (small ? 4 : 6); k++) { var r = s * rand(0.05, 0.086), d = s * 0.082; orb(e[0] + rand(-d, d), e[1] + rand(-d * 0.5, d), e[2] + rand(-d, d), r, r * 0.92, r, 4, 6, mix(c, k % 2 ? [1, 1, 1] : [c[0] * 0.6, c[1] * 0.5, c[2] * 0.6], k % 2 ? 0.1 : 0.22), 5); }
        }
    };
    var fan = function(x, z, s, c, yaw) { // 부채 산호
        var y = floor(x, z) - 0.04; mat = null; sway = [y, s, 0.07 * s]; phase = rand(0, 6);
        var grow = function(px, py, a, l, w, n) { var qx = px + Math.sin(a) * l, qy = py + Math.cos(a) * l; pipe([x + px * Math.cos(yaw), y + py, z + px * Math.sin(yaw)], [x + qx * Math.cos(yaw), y + qy, z + qx * Math.sin(yaw)], w, w * 0.76, c, 5, 4); if (n > 0) { grow(qx, qy, a - rand(0.2, 0.5), l * rand(0.78, 0.92), w * 0.72, n - 1); grow(qx, qy, a + rand(0.2, 0.5), l * rand(0.78, 0.92), w * 0.72, n - 1); } };
        grow(0, 0, 0, s * 0.2, s * 0.03, small ? 5 : 6);
    };
    group("coral", function() {
        var C = ["#ff5d8f", "#ff7a3d", "#f7c325", "#e8407a", "#c061e0", "#ff9a6b"].map(hex), i, x, z, G = GARDEN;
        [[0, 0, 1.15, 0], [-0.95, 0.35, 0.8, 1], [0.95, 0.5, 0.85, 2], [-0.45, 1.0, 0.55, 3], [0.55, 1.15, 0.5, 5], [1.75, 0.1, 1.05, 3], [-1.75, 0.75, 0.62, 5], [0.35, -0.95, 1.1, 1], [-0.75, -0.8, 0.95, 4], [1.35, -0.9, 0.9, 0], [-1.45, -0.35, 0.75, 2], [2.4, 0.9, 0.8, 1], [0.05, 1.75, 0.36, 2], [-1.15, 1.5, 0.4, 0], [1.4, 1.5, 0.45, 4]].forEach(function(r) { soft(G[0] + r[0], G[2] + r[1], r[2], C[r[3]]); });
        for (i = 0; i < (small ? 30 : 52); i++) { x = rand(1.6, 13); z = rand(-11, 1.5); var y = floor(x, z); if (y < -18.9 || y > -7.5) continue; soft(x, z, rand(0.45, 1.05), C[Math.floor(rand(0, 6))]); }
        fan(G[0] - 1.5, G[2] - 1.5, 1.7, hex("#e34a2f"), 0.25); fan(G[0] + 2.4, G[2] - 0.8, 1.9, hex("#ffb52e"), -0.35);
        for (i = 0; i < 6; i++) { x = rand(3.4, 9); z = rand(-7, -1); fan(x, z, rand(1, 1.7), [hex("#e34a2f"), hex("#ffb52e"), hex("#d24a8a")][i % 3], rand(-0.6, 0.6)); }
        // 말미잘
        for (i = 0; i < (small ? 46 : 80); i++) { var a = rand(0, TAU), r = 0.2 * Math.sqrt(rand()), bx = G[0] - 0.55 + Math.cos(a) * r, bz = G[2] + 1.62 + Math.sin(a) * r, by = floor(bx, bz) - 0.02, h = rand(0.15, 0.25); sway = [by, h, 0.05]; phase = a; tube(function(t) { return [bx + Math.cos(a) * r * 1.1 * t, by + h * t, bz + Math.sin(a) * r * 1.1 * t]; }, function(t) { return [0.016 - 0.003 * t, 0.016 - 0.003 * t]; }, 4, 5, function(u) { return mix(hex("#7a9a56"), hex("#f2d9f5"), u * u); }, 5); }
    });
    group("life", function() { // 감태, 성게, 불가사리, 바위
        var i, x, y, z, k;
        for (i = 0; i < (small ? 40 : 80); i++) { // 감태
            x = rand(3, 15); z = rand(-13, 2); y = floor(x, z); if (y < -13 || y > -4.6) continue;
            var h = rand(0.5, 1); mat = null; phase = rand(0, 6); sway = [y, h * 1.7, 0.42]; var c = mix(hex("#6d5520"), hex("#8f8a2c"), rand()); pipe([x, y - 0.05, z], [x, y + h * 0.6, z], 0.022, 0.018, hex("#5c4a22"), 0, 5);
            for (k = 0; k < 8; k++) { var a = k / 8 * TAU + phase, l = h * rand(0.7, 1); patch(function(u, v) { var o = u * l; return [x + Math.cos(a) * o * 0.75 - Math.sin(a) * (v - 0.5) * 0.17 * Math.sin(0.3 + u * 2.7), y + h * 0.58 + o * 0.62 - o * o * 0.35, z + Math.sin(a) * o * 0.75 + Math.cos(a) * (v - 0.5) * 0.17 * Math.sin(0.3 + u * 2.7)]; }, 6, 1, c, 5); }
        }
        sway = null;
        for (i = 0; i < 16; i++) { x = i < 5 ? GARDEN[0] + rand(0.6, 2.4) : rand(1, 9); z = i < 5 ? GARDEN[2] + rand(1.2, 2.6) : rand(-7, 2); y = floor(x, z) + 0.05; orb(x, y, z, 0.075, 0.06, 0.075, 6, 8, BLACK, 3); for (k = 0; k < 46; k++) { var d = norm([rand(-1, 1), rand(-0.1, 1), rand(-1, 1)]); pipe([x, y, z], [x + d[0] * 0.23, y + d[1] * 0.23, z + d[2] * 0.23], 0.0048, 0.001, hex("#2a1830"), 3, 3); } }
        for (i = 0; i < 9; i++) { x = i < 4 ? GARDEN[0] + rand(-2.2, 1.6) : rand(-3, 5); z = i < 4 ? GARDEN[2] + rand(1.7, 3) : rand(-4, 3); y = floor(x, z); var e = 0.2, n = norm([y - floor(x + e, z), e, y - floor(x, z + e)]), col = [hex("#f0592b"), hex("#2f64c9"), hex("#c8325c")][i % 3], yaw = rand(0, 6), R = rand(0.13, 0.19); mat = times(move(x, y + 0.01, z), times(spin([n[2], 0.0001, -n[0]], Math.acos(clamp(n[1], -1, 1))), spin([0, 1, 0], yaw))); patch(function(u, v) { var a = v * TAU, s = Math.pow(0.5 + 0.5 * Math.cos(a * 5), 1.5), r = u * R * (0.34 + 0.66 * s); return [Math.cos(a) * r, 0.042 * Math.sqrt(Math.max(0, 1 - u * u)) * (0.6 + 0.4 * s), Math.sin(a) * r]; }, 6, 50, function(u) { return mix(col, mix(col, WHITE, 0.4), u * 0.4); }, 3, true); }
        mat = null;
        for (i = 0; i < 34; i++) { x = rand(-9, 9); z = rand(-10, 3.4); if (Math.hypot(x, z) < 1.4 || Math.hypot(x - GARDEN[0], z - GARDEN[2] - 1.2) < 1.9) continue; y = floor(x, z); var s = rand(0.16, 0.6), f = rand(0, 9); patch(function(u, v) { var a = u * Math.PI, b = v * TAU, w = 1 + 0.2 * Math.sin(b * 3 + f) * Math.sin(a * 2 + f) + 0.1 * Math.sin(b * 7 - f + a * 5); return [x + Math.sin(a) * Math.sin(b) * s * w, y + Math.cos(a) * s * 0.62 * w, z + Math.sin(a) * Math.cos(b) * s * w]; }, 9, 12, function(u, v) { return mix(mix(ROCK, PINK, smooth(0.45, 0.7, noise(v * 6 + f, u * 5))), RUST, smooth(0.6, 0.8, noise(v * 9, u * 7 + f)) * 0.7); }, 6, false, function() { return 0; }); }
    });

    // 5. 물고기: 몸은 x 를 보고, 때 자리에 저마다의 번호를 적는다
    var fish = function(count, len, tall, thick, paint, tail) {
        for (var i = 0; i < count; i++) {
            phase = (i + 0.5) / count; base = rand();
            var s = len * rand(0.82, 1.15); patch(function(u, v) { var a = v * TAU, k = Math.pow(Math.sin(Math.pow(u, 0.72) * 3.0 + 0.06), 0.9); return [(0.5 - u) * s, Math.sin(a) * tall * s * k, Math.cos(a) * thick * s * k]; }, small ? 6 : 8, small ? 6 : 8, function(u, v) { return paint(u, Math.sin(v * TAU)); }, 8, true);
            [1, -1].forEach(function(q) { push([-0.44 * s, 0, 0], [0, 0, 1], tail, 8); push([-0.68 * s, q * tall * s * 1.15, 0], [0, 0, 1], tail, 8); push([-0.55 * s, 0, 0], [0, 0, 1], tail, 8); });
            [[0.12, 1, -0.02, 1.72, -0.24, 0.86], [-0.04, -0.98, -0.14, -1.55, -0.26, -0.82]].forEach(function(f) { push([f[0] * s, f[1] * tall * s, 0], [0, 0, 1], tail, 8); push([f[2] * s, f[3] * tall * s, 0], [0, 0, 1], tail, 8); push([f[4] * s, f[5] * tall * s, 0], [0, 0, 1], tail, 8); });
        }
    };
    var SILVER = hex("#dfe9ee"), BACK = hex("#4c6f80");
    group("silver", function() { fish(small ? 220 : 420, 0.24, 0.15, 0.075, function(u, y) { return mix(SILVER, BACK, smooth(0.05, 0.75, y)); }, hex("#c9c08a")); });
    group("rosy", function() { fish(small ? 60 : 110, 0.105, 0.2, 0.1, function(u, y) { return u < 0.1 ? hex("#5a2a2a") : Math.abs(y - 0.1) < 0.22 ? hex("#7e3226") : hex("#ff9d74"); }, hex("#ffb494")); });
    group("yellow", function() { fish(small ? 26 : 44, 0.17, 0.27, 0.085, function(u) { return u > 0.12 && u < 0.2 ? BLACK : hex("#ffd21f"); }, hex("#ffdf5a")); });
    group("clown", function() { fish(4, 0.13, 0.2, 0.1, function(u) { return (u > 0.2 && u < 0.29) || (u > 0.5 && u < 0.6) || u > 0.9 ? WHITE : hex("#ff6a1f"); }, hex("#ff7a2a")); });
    group("bubbles", function() { for (var i = 0; i < (small ? 70 : 120); i++) { phase = rand(); base = rand(); [[-1, -1], [1, -1], [1, 1], [-1, -1], [1, 1], [-1, 1]].forEach(function(q) { push([q[0], q[1], 0], [0, 0, 1], ONE, 0); }); } });
    group("snow", function() { for (var i = 0; i < (small ? 120 : 240); i++) { phase = rand(); base = rand(); [[-1, -1], [1, -1], [1, 1], [-1, -1], [1, 1], [-1, 1]].forEach(function(q) { push([q[0], q[1], 0], [0, 0, 1], ONE, 0); }); } });

    // 물결. 아래 두 곳(여기와 셰이더)이 같아야 한다
    var wave = function(x, z, t) { return Math.sin(x * 0.55 + z * 0.3 + t * 0.9) * 0.075 + Math.sin(-x * 0.8 + z * 0.62 + t * 1.25) * 0.045 + Math.sin(x * 1.7 + z * 1.3 - t * 1.8) * 0.018 + Math.sin(x * 2.6 - z * 2.1 + t * 2.3) * 0.009; };
    var SEA = "uniform float time; float wave(vec2 p) { return sin(p.x * 0.55 + p.y * 0.3 + time * 0.9) * 0.075 + sin(-p.x * 0.8 + p.y * 0.62 + time * 1.25) * 0.045 + sin(p.x * 1.7 + p.y * 1.3 - time * 1.8) * 0.018 + sin(p.x * 2.6 - p.y * 2.1 + time * 2.3) * 0.009; }";
    var NOISE = "float hash(vec2 p) { p = fract(p * vec2(123.34, 456.21)); p += dot(p, p + 45.32); return fract(p.x * p.y); } float noise(vec2 p) { vec2 i = floor(p), f = fract(p); f = f * f * (3.0 - 2.0 * f); return mix(mix(hash(i), hash(i + vec2(1, 0)), f.x), mix(hash(i + vec2(0, 1)), hash(i + vec2(1, 1)), f.x), f.y); }";
    // 물빛: 깊어질수록 빨강부터 사라진다
    var WATER = "uniform vec3 water, sunW; uniform float light, depth; vec3 sink(float d) { return exp(-vec3(0.25, 0.05, 0.021) * d); }" +
        "vec3 deep(vec3 d) { vec3 c = water * exp(-vec3(0.2, 0.055, 0.026) * depth); float u = d.y * 0.5 + 0.5; c *= mix(0.4, 1.3, smoothstep(0.05, 0.98, u)); c += water * exp(-vec3(0.2, 0.05, 0.022) * depth) * pow(max(0.0, dot(d, sunW)), 7.0) * 0.75 * exp(-depth * 0.035); return c * light; }";
    var CAUSE = "float caus(vec2 p) { vec2 q = mod(p * 1.25, 6.28318) - 250.0, i = q; float c = 1.0, T = time * 0.55; for (int n = 0; n < 4; n++) { float t = T * (1.0 - 3.5 / float(n + 1)); i = q + vec2(cos(t - i.x) + sin(t + i.y), sin(t - i.y) + cos(t + i.x)); c += 1.0 / length(vec2(q.x / (sin(i.x + t) / 0.005), q.y / (cos(i.y + t) / 0.005))); } c /= 4.0; c = 1.17 - pow(c, 1.4); return pow(abs(c), 8.0); }";

    // kind: 0 표로 옮기는 것, 1 제자리, 2 흔들리는 것, 3 물고기, 4 공기 방울, 5 떠다니는 알갱이
    var VIEW = "precision highp float; attribute vec3 p, n, c; attribute vec4 m; uniform mat4 cam, model; uniform float kind, bow, burst; uniform vec3 eye, side, up, from; uniform vec4 herd; varying vec3 w, wn, cc; varying float mm, ma; varying vec2 uv; " + SEA +
        "void main() { cc = c; mm = m.x; ma = m.y; uv = p.xy; wn = n; w = p;" +
        " if (kind < 0.5) { vec3 q = p; if (m.x > 0.5 && m.y > 0.0 && m.x < 3.5) { q.y += bow * m.y * m.y * 0.3; q.x += abs(bow) * m.y * m.y * 0.06; } w = (model * vec4(q, 1.0)).xyz; wn = mat3(model) * n; }" +
        " else if (kind < 1.5) {}" +
        " else if (kind < 2.5) { float s = time * 0.8 + m.z; w += vec3(sin(s + p.x * 0.5) + 0.4 * sin(s * 2.3), 0.0, cos(s * 0.8 + p.z * 0.5)) * m.y * 0.7; }" +
        " else if (kind < 3.5) { float a = m.z * 6.2832 * 3.0 + time * herd.z, r1 = fract(m.w * 7.13), r2 = fract(m.w * 31.7), r3 = fract(m.w * 91.3), r = herd.x * (0.62 + 0.38 * r1) * (1.0 + burst * (0.6 + r2)); r *= 1.0 + 0.12 * sin(a * 2.0 + time * 0.3);" +
        "  float y = (r2 - 0.5) * herd.y + 0.12 * sin(a * 3.0 + r3 * 6.0 + time * 0.6) + burst * (r3 - 0.5) * 2.6; r *= 1.0 + herd.w * (y / herd.y);" +
        "  vec3 o = from + vec3(cos(a) * r, y, sin(a) * r * 0.86), f = normalize(vec3(-sin(a), 0.12 * cos(a * 3.0 + r3 * 6.0), cos(a) * 0.86)) * sign(herd.z), s = normalize(cross(f, vec3(0.0, 1.0, 0.0))), t = cross(s, f); float k = p.x < 0.05 ? (0.05 - p.x) : 0.0; float wag = sin(time * (9.0 + burst * 10.0) + m.w * 40.0 + p.x * 14.0) * k * 0.42; w = o + f * p.x + t * p.y + s * (p.z + wag); wn = f * n.x + t * n.y + s * n.z; }" +
        " else if (kind < 4.5) { float b = floor(m.z * 4.0) / 4.0, run = fract(b + time * herd.z), r = run * herd.y + fract(m.z * 77.0) * 0.7; vec3 o = from + vec3((sin(m.w * 60.0 + r * 3.0) * 0.1 + (m.w - 0.5) * herd.x) * (0.4 + r * 0.3), r, (cos(m.w * 90.0 + r * 2.6) * 0.1 + (fract(m.w * 13.0) - 0.5) * herd.x) * (0.4 + r * 0.3)); float s = (0.01 + 0.03 * fract(m.w * 29.0)) * (0.7 + r * 0.13) * herd.w * smoothstep(0.0, 0.12, run) * step(o.y, wave(o.xz) - 0.02); w = o + (side * p.x + up * p.y) * s; }" +
        " else { vec3 B = vec3(11.0, 9.0, 11.0), o = vec3(m.z, m.w, fract(m.z * 57.0 + m.w * 13.0)) * B + vec3(time * 0.05, -time * 0.03, sin(time * 0.1 + m.z * 9.0) * 0.4); o = mod(o - eye, B) - B * 0.5 + eye; float s = 0.0035 + 0.006 * fract(m.z * 23.0); w = o + (side * p.x + up * p.y) * s; }" +
        " gl_Position = cam * vec4(w, 1.0); }";
    var PAINT = "precision highp float; varying vec3 w, wn, cc; varying float mm, ma; varying vec2 uv; uniform float kind, air, on, evening; uniform vec3 eye, look, tint, back, low, high, sun, sunC, amb, bounce, lampP, lampD, lampC; uniform vec2 lampA; uniform sampler2D nameMap; " + SEA + NOISE + WATER + CAUSE +
        "void main() { vec3 ray = w - eye; float d = length(ray); ray /= d; vec3 v = -ray;" +
        " if (kind > 3.5) { float r = length(uv); if (r > 1.0) discard; if (w.y > wave(w.xz)) discard; float fade = exp(-d * 0.12); if (kind > 4.5) { gl_FragColor = vec4(pow(deep(vec3(0.0, 0.9, 0.0)) * 1.4 + vec3(0.02), vec3(1.0 / 2.2)), (1.0 - r) * 0.5 * fade); return; }" +
        "  float rim = smoothstep(0.55, 0.98, r), hi = smoothstep(0.34, 0.1, length(uv - vec2(-0.3, 0.42))); vec3 c = mix(deep(vec3(0.0, 0.5, 0.0)) * 1.5, deep(vec3(0.0, 1.0, 0.0)) * 2.6 + vec3(0.05), rim * 0.7 + hi); gl_FragColor = vec4(pow(min(c, 1.0), vec3(1.0 / 2.2)), (0.16 + 0.6 * rim + hi) * fade * smoothstep(1.0, 0.94, r)); return; }" +
        " vec3 n = normalize(wn); if (dot(n, v) < 0.0) n = -n;" +
        " vec3 a = cc; float coat = 0.0, metal = 0.0, glow = 0.0;" +
        " if (mm > 11.5) { float t = texture2D(nameMap, cc.xy).r; a = mix(vec3(0.008, 0.02, 0.04), vec3(1.0, 0.95, 0.85), t); glow = t * (0.25 + 0.6 * evening); }" +
        " else if (mm > 9.5) coat = 0.7; else if (mm > 8.5) { coat = 0.8; glow = evening * 0.85; a = mix(a, vec3(1.0, 0.75, 0.4), evening); } else if (mm > 7.5) { coat = 0.25; metal = 0.0; } else if (mm > 6.5) { glow = 1.0; }" +
        " else if (mm > 5.5) { float g = noise(w.xz * 7.0 + w.y * 5.0) * 0.6 + noise(w.xz * 23.0 + w.y * 19.0) * 0.4; a *= 0.66 + 0.62 * g; if (ma > 0.4) a *= 0.94 + 0.1 * sin((w.x * 0.8 + w.z * 1.9 + noise(w.xz * 1.2) * 1.8) * 9.0) * ma; }" +
        " else if (mm > 4.5) {} else if (mm > 3.5) coat = 1.0; else if (mm > 2.5) coat = 0.4; else if (mm > 1.5) metal = 0.75; else if (mm > 0.5) { a = tint; coat = 0.35; }" +
        " float f = pow(1.0 - max(0.0, dot(n, v)), 5.0); vec3 r = reflect(ray, n);" +
        " if (air > 0.5) {" + // 상품 그림
        "  float nl = max(0.0, dot(n, sun)); vec3 c = a * (mix(bounce, amb, 0.5 + 0.5 * n.y) + sunC * nl); vec3 room = mix(vec3(0.16), vec3(0.66), smoothstep(-0.5, 0.4, r.y)); room = mix(room, vec3(0.05), smoothstep(0.22, 0.0, abs(r.y - 0.02)) * 0.8); room += vec3(1.6) * smoothstep(0.42, 0.5, r.y) * smoothstep(0.92, 0.8, r.y) * smoothstep(0.7, 0.45, abs(r.x)); room = mix(room, room * back * 1.6, 0.35);" +
        "  c = mix(c, a * room, metal); c += room * coat * (0.05 + 0.6 * f); c = mix(c, lampC * 1.4, mm > 6.5 && mm < 7.5 ? on : 0.0); float al = mm > 9.5 && mm < 10.5 ? 0.45 + 0.4 * f : mm > 3.5 && mm < 4.5 ? 0.55 : 1.0; c = mix(back, c, al); c = c / (1.0 + max(0.0, max(max(c.r, c.g), c.b) - 0.75) * 0.5); gl_FragColor = vec4(pow(min(c, 1.0), vec3(1.0 / 2.2)), 1.0); return; }" +
        " vec3 pn = eye + (w - eye) / max(0.001, dot(w - eye, look)) * 0.35; bool uw = w.y < wave(w.xz), un = pn.y < wave(pn.xz); if (uw != un) discard;" +
        " vec3 c;" +
        " if (!uw) { float nl = max(0.0, dot(n, sun)); c = a * (mix(bounce, amb, 0.5 + 0.5 * n.y) + sunC * nl); vec3 e = r.y > 0.0 ? mix(low, high, clamp(r.y * 1.4, 0.0, 1.0)) : bounce * vec3(0.5, 0.9, 1.0); c = mix(c, a * e * 1.2, metal); c += e * coat * (0.045 + 0.6 * f) + sunC * (coat + metal) * 0.6 * pow(max(0.0, dot(r, sun)), 80.0); c = mix(c, a * 1.3, glow); c = mix(c, low, 1.0 - exp(-pow(d / 90.0, 2.0))); }" +
        " else { float D = max(0.0, -w.y); vec3 L = sink(D) * light; float ca = caus(w.xz - sunW.xz / sunW.y * w.y) * exp(-D * 0.07), nl = max(0.0, dot(n, sunW)); if (mm > 4.5 && mm < 5.5) nl = nl * 0.6 + 0.4;" +
        "  c = a * L * (vec3(0.42, 0.56, 0.64) * (0.62 + 0.55 * n.y) + vec3(1.15, 1.2, 1.15) * nl * (0.45 + 1.9 * ca)); vec3 e = deep(r) * 1.1; if (r.y > 0.55) e += light * exp(-D * 0.09) * vec3(0.5, 0.9, 1.0) * smoothstep(0.55, 0.95, r.y) * 0.8; c = mix(c, a * e * 1.5, metal); c += e * coat * (0.06 + 0.6 * f); if (mm > 0.5 && mm < 1.5) c += a * L * vec3(0.15, 0.8, 0.8) + vec3(a.r * a.g * L.g * 0.75, 0.0, 0.0);" +
        "  if (mm > 7.5 && mm < 8.5) c += L * a * (0.25 + 1.5 * pow(max(0.0, 0.5 + 0.5 * dot(r, sunW)), 4.0));" +
        "  vec3 to = w - lampP; float ld = length(to); to /= ld; float beam = smoothstep(lampA.x, lampA.y, dot(to, lampD)) * on * 5.6 / (1.0 + ld * ld * 0.22); c += a * lampC * beam * (0.3 + 0.7 * max(0.0, dot(n, -to))) * exp(-vec3(0.1, 0.03, 0.02) * ld); c += lampC * beam * (coat + metal) * 0.25 * pow(max(0.0, dot(r, -to)), 24.0);" +
        "  if (glow > 0.0) c = mix(c, lampC * 1.5, mm < 7.5 ? 1.0 : 0.0);" +
        "  c = c * exp(-vec3(0.062, 0.022, 0.014) * d) + deep(ray) * (1.0 - exp(-d * 0.055)); }" +
        " c = c / (1.0 + max(0.0, max(max(c.r, c.g), c.b) - 0.75) * 0.5); gl_FragColor = vec4(pow(min(c, 1.0), vec3(1.0 / 2.2)), 1.0); }";
    var FLAT = "attribute vec3 p; varying vec2 q; void main() { q = p.xy; gl_Position = vec4(p.xy, 0.9999, 1.0); }";
    // 하늘과 물낯. 눈이 물낯에 걸치면 반은 하늘, 반은 물속이 보인다
    var SKY = "precision highp float; varying vec2 q; uniform vec3 eye, look, side, up, low, high, sun, sunC, hills, back; uniform vec2 lens, shift; uniform float evening, air; " + SEA + NOISE + WATER +
        "vec3 slope(vec2 p, float far) { float e = 0.03, h = wave(p), k = 1.0 / (1.0 + far * 0.03); vec2 g = vec2(wave(p + vec2(e, 0.0)) - h, wave(p + vec2(0.0, e)) - h) / e; vec2 b = vec2(noise(p * 3.1 + time * 0.7), noise(p * 3.1 + 31.0 - time * 0.6)) - 0.5 + (vec2(noise(p * 7.3 - time * 1.1), noise(p * 7.3 + 17.0 + time)) - 0.5) * 0.6; return normalize(vec3(-(g + b * 0.2) * k, 1.0).xzy); }" +
        "vec3 sky(vec3 d) { float y = d.y / max(0.12, length(d.xz)), az = atan(d.x, -d.z); vec3 c = mix(low, high, pow(clamp(y * 1.25, 0.0, 1.0), 0.7)); float s = max(0.0, dot(d, sun)); c += sunC * (smoothstep(0.9988, 0.9994, s) * 1.4 + pow(s, 260.0) * 0.4 + pow(s, 22.0) * 0.16);" +
        " vec2 cl = vec2(az * 2.6 + time * 0.004, y * 7.0); float k = noise(cl) * 0.5 + noise(cl * 2.1 + 4.0) * 0.3 + noise(cl * 4.3) * 0.2; c = mix(c, mix(low, vec3(1.0, 0.98, 0.95) * (0.3 + 0.7 * smoothstep(0.1, 0.7, low.r)), 0.75 - 0.35 * evening), smoothstep(0.52, 0.76, k) * smoothstep(0.05, 0.2, y) * smoothstep(1.1, 0.3, y) * 0.9);" +
        " float e = 0.0012, i1 = 0.085 * sqrt(max(0.0, 1.0 - pow(abs(az + 0.55) / 0.13, 2.4))) * (0.9 + 0.1 * noise(vec2(az * 60.0, 1.0))), i2 = 0.045 * sqrt(max(0.0, 1.0 - pow(abs(az - 0.62) / 0.2, 2.0))) * (0.86 + 0.2 * noise(vec2(az * 40.0, 3.0))), i3 = 0.02 + 0.012 * sin(az * 5.0 + 1.0) + 0.004 * sin(az * 23.0);" +
        " c = mix(c, mix(hills, low, 0.66), smoothstep(i3 + e, i3 - e, y) * smoothstep(0.9, 1.3, abs(az))); c = mix(c, mix(hills, low, 0.3), smoothstep(i2 + e, i2 - e, y) * step(0.001, i2)); return mix(c, mix(hills, low, 0.12), smoothstep(i1 + e, i1 - e, y) * step(0.001, i1)); }" +
        "void main() { if (air > 0.5) { gl_FragColor = vec4(pow(back, vec3(1.0 / 2.2)), 1.0); return; }" +
        " vec3 f = look + side * (q.x - shift.x) * lens.x + up * (q.y - shift.y) * lens.y, d = normalize(f), pn = eye + f * 0.35; float gap = pn.y - wave(pn.xz); vec3 c;" +
        " if (gap < 0.0) { c = deep(d); if (d.y > 0.0) { float t = max(0.02, -eye.y) / max(d.y, 0.002); vec2 p = eye.xz + d.xz * t; vec3 n = slope(p, t); vec3 o = refract(d, -n, 1.33); vec3 s = dot(o, o) < 0.01 ? deep(vec3(d.x, -d.y, d.z)) * 1.12 : mix(sky(o) * vec3(0.62, 0.95, 1.0) * mix(0.55, 1.0, light), deep(d), 0.12); c = mix(c, s, exp(-t * 0.075) * smoothstep(0.0, 0.05, d.y)); } }" +
        " else if (d.y > -0.001) c = sky(d); else { float t = max(0.03, eye.y) / -d.y; vec2 p = eye.xz + d.xz * t; vec3 n = slope(p, t), r = reflect(d, n); r.y = abs(r.y); float k = 0.03 + 0.97 * pow(1.0 - max(0.0, dot(n, -d)), 5.0); vec3 in1 = water * light * mix(vec3(0.3, 0.52, 0.56), vec3(0.75, 1.0, 0.95), clamp(n.x * 2.0 + n.z * 1.5 + 0.35, 0.0, 1.0)); c = mix(in1, sky(r), clamp(k, 0.0, 0.94)); c += sunC * pow(max(0.0, dot(r, sun)), 240.0) * 2.4; c = mix(c, low, 1.0 - exp(-pow(t / 170.0, 1.5))); }" +
        " float line = smoothstep(0.006, 0.0, abs(gap)); c = mix(c, vec3(0.86, 0.97, 1.0) * (0.3 + 0.7 * light), line * 0.5); c *= 1.0 - 0.3 * smoothstep(0.04, 0.0, -gap) * step(gap, 0.0);" +
        " gl_FragColor = vec4(pow(min(c, 1.0), vec3(1.0 / 2.2)) + (hash(gl_FragCoord.xy * 0.13) - 0.5) / 255.0, 1.0); }";
    // 빛줄기와 등의 빛무리. 다 그린 위에 더한다
    var RAYS = "precision highp float; varying vec2 q; uniform vec3 eye, look, side, up, lampP, lampD, lampC; uniform vec2 lens, shift, lampA; uniform float on; " + SEA + NOISE + WATER +
        "void main() { vec3 f = look + side * (q.x - shift.x) * lens.x + up * (q.y - shift.y) * lens.y, d = normalize(f), pn = eye + f * 0.35; if (pn.y > wave(pn.xz)) { gl_FragColor = vec4(0.0); return; } float s = 0.0, j = hash(gl_FragCoord.xy * 0.17);" +
        " for (int i = 0; i < 8; i++) { float t = (float(i) + j) * 1.7 + 0.4; vec3 p = eye + d * t; if (p.y > 0.0) break; vec2 k = p.xz - sunW.xz / sunW.y * p.y; float a = noise(k * 0.62 + vec2(time * 0.06, 0.0)) * noise(k * 1.45 - vec2(0.0, time * 0.09)); s += smoothstep(0.24, 0.62, a) * exp(-t * 0.1) * exp(p.y * 0.075); }" +
        " vec3 c = vec3(0.55, 0.92, 1.0) * s * 0.075 * light * (0.5 + 0.9 * max(0.0, d.y * 0.7 + 0.45));" +
        " if (on > 0.0) { float a = dot(d, lampD); c += lampC * on * (smoothstep(lampA.x - 0.02, 1.0, a) * 0.1 + smoothstep(lampA.x, lampA.y, a) * 0.05); }" +
        " gl_FragColor = vec4(c, 1.0); }";
    var make = function(vs, fs) {
        var pr = gl.createProgram(), u = {};
        [[gl.VERTEX_SHADER, vs], [gl.FRAGMENT_SHADER, fs]].forEach(function(row) { var s = gl.createShader(row[0]); gl.shaderSource(s, row[1]); gl.compileShader(s); if (!gl.getShaderParameter(s, gl.COMPILE_STATUS)) console.error(gl.getShaderInfoLog(s)); gl.attachShader(pr, s); });
        ["p", "n", "c", "m"].forEach(function(name, i) { gl.bindAttribLocation(pr, i, name); });
        gl.linkProgram(pr);
        for (var i = gl.getProgramParameter(pr, gl.ACTIVE_UNIFORMS) - 1; i >= 0; i--) { var name = gl.getActiveUniform(pr, i).name; u[name] = gl.getUniformLocation(pr, name); }
        return {pr: pr, u: u};
    };
    var A = make(VIEW, PAINT), B = make(FLAT, SKY), C = make(FLAT, RAYS);
    var quad = gl.createBuffer(); gl.bindBuffer(gl.ARRAY_BUFFER, quad); gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 0, 3, -1, 0, -1, 3, 0]), gl.STATIC_DRAW);
    // 이름판의 글씨
    var named = gl.createTexture(), write = function() {
        var c = document.createElement("canvas"), x = c.getContext("2d"), px = 190; c.width = 1024; c.height = 256; x.fillStyle = "#000"; x.fillRect(0, 0, 1024, 256); x.fillStyle = "#fff"; x.textAlign = "center"; x.textBaseline = "middle";
        do { x.font = "600 " + px + "px " + getComputedStyle(document.body).fontFamily; px -= 6; } while (x.measureText(title || "").width > 900 && px > 40);
        x.fillText(title || "", 512, 138); gl.activeTexture(gl.TEXTURE0); gl.bindTexture(gl.TEXTURE_2D, named); gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, c);
        [[gl.TEXTURE_MIN_FILTER, gl.LINEAR], [gl.TEXTURE_MAG_FILTER, gl.LINEAR], [gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE], [gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE]].forEach(function(row) { gl.texParameteri(gl.TEXTURE_2D, row[0], row[1]); });
    };
    write(); if (document.fonts) document.fonts.ready.then(write);
    gl.enable(gl.DEPTH_TEST);
    for (var k = 0; k < 4; k++) gl.enableVertexAttribArray(k);
    var bind = function(name) { var g = groups[name]; gl.bindBuffer(gl.ARRAY_BUFFER, g.buffer); [[3, 0], [3, 3], [3, 6], [4, 9]].forEach(function(row, i) { gl.vertexAttribPointer(i, row[0], gl.FLOAT, false, FLOATS * 4, row[1] * 4); }); return g.count; };
    var set = function(u, name, v) { if (u[name] === undefined || v === undefined) return; if (typeof v === "number") gl.uniform1f(u[name], v); else if (v.length === 3) gl.uniform3fv(u[name], v); else if (v.length === 2) gl.uniform2fv(u[name], v); else if (v.length === 4) gl.uniform4fv(u[name], v); else gl.uniformMatrix4fv(u[name], false, v); };
    var view = null, quality = 1;

    // 상태: cam(eye, yaw, pitch, x, y, lens), parts([이름, 표, 휘는 정도]), herds([이름, 가운데, [반지름, 높이, 빠르기, 벌어짐]]), foam([[나오는 곳, [퍼짐, 높이, 빠르기, 크기]]]), 색과 빛
    function draw(s) {
        var r = Math.min(small ? 1.6 : 1.5, window.devicePixelRatio || 1) * quality, W = Math.round(canvas.offsetWidth * r), H = Math.round(canvas.offsetHeight * r), i, k;
        if (canvas.width !== W || canvas.height !== H) { canvas.width = W; canvas.height = H; }
        var c = s.cam, ratio = W / H, cp = Math.cos(c.pitch), F = c.lens, to = [Math.sin(c.yaw) * cp, Math.sin(c.pitch), -Math.cos(c.yaw) * cp], side = [Math.cos(c.yaw), 0, Math.sin(c.yaw)], up = cross(side, to), eye = c.eye;
        if (c.roll) { var cr = Math.cos(c.roll), sn = Math.sin(c.roll), q = side; side = [0, 1, 2].map(function(k) { return q[k] * cr + up[k] * sn; }); up = [0, 1, 2].map(function(k) { return up[k] * cr - q[k] * sn; }); }
        var n0 = 0.06, f0 = 140, zz = (f0 + n0) / (f0 - n0), zw = 2 * f0 * n0 / (f0 - n0), fx = F / ratio, M = [], sun = norm(s.sun);
        for (k = 0; k < 3; k++) M.push(side[k] * fx + to[k] * c.x, up[k] * F + to[k] * c.y, to[k] * zz, to[k]);
        M.push(-dot(side, eye) * fx - dot(to, eye) * c.x, -dot(up, eye) * F - dot(to, eye) * c.y, -dot(to, eye) * zz - zw, -dot(to, eye));
        view = {m: M};
        var bent = norm([sun[0] / 1.33, 0, sun[2] / 1.33]), h = Math.hypot(sun[0], sun[2]) / 1.33, sunW = [bent[0] * h, Math.sqrt(1 - h * h), bent[2] * h]; // 물에 들어오며 꺾인 햇빛
        var all = {eye: eye, look: to, side: side, up: up, lens: [ratio / F, 1 / F], shift: [c.x, c.y], sun: sun, sunW: sunW, depth: Math.max(0, -eye[1]), cam: M};
        var fill = function(p) { gl.useProgram(p.pr); [s, all].forEach(function(o) { for (var name in o) if (p.u[name] !== undefined && (typeof o[name] === "number" || o[name].length)) set(p.u, name, o[name]); }); };
        var full = function() { gl.bindBuffer(gl.ARRAY_BUFFER, quad); for (i = 0; i < 4; i++) gl.vertexAttribPointer(i, 3, gl.FLOAT, false, 12, 0); gl.drawArrays(gl.TRIANGLES, 0, 3); };

        gl.viewport(0, 0, W, H); gl.clear(gl.DEPTH_BUFFER_BIT); gl.disable(gl.BLEND); gl.depthMask(true);
        gl.disable(gl.DEPTH_TEST); fill(B); full(); gl.enable(gl.DEPTH_TEST);
        fill(A); gl.uniform1i(A.u.nameMap, 0); set(A.u, "kind", 0); s.parts.forEach(function(row) { set(A.u, "model", row[1]); set(A.u, "bow", row[2] || 0); gl.drawArrays(gl.TRIANGLES, 0, bind(row[0])); });
        if (s.air) return;
        var below = eye[1] < 0.6;
        if (below) {
            set(A.u, "kind", 1); ["ground"].forEach(function(name) { gl.drawArrays(gl.TRIANGLES, 0, bind(name)); });
            set(A.u, "kind", 2); ["coral", "life"].forEach(function(name) { gl.drawArrays(gl.TRIANGLES, 0, bind(name)); });
            set(A.u, "kind", 3); s.herds.forEach(function(row) { set(A.u, "from", row[1]); set(A.u, "herd", row[2]); gl.drawArrays(gl.TRIANGLES, 0, bind(row[0])); });
        }
        set(A.u, "kind", 1); gl.drawArrays(gl.TRIANGLES, 0, bind("rope"));
        if (!below) return;
        gl.enable(gl.BLEND); gl.depthMask(false); gl.blendFunc(gl.SRC_ALPHA, gl.ONE_MINUS_SRC_ALPHA);
        set(A.u, "kind", 5); gl.drawArrays(gl.TRIANGLES, 0, bind("snow"));
        set(A.u, "kind", 4); s.foam.forEach(function(row) { set(A.u, "from", row[0]); set(A.u, "herd", row[1]); gl.drawArrays(gl.TRIANGLES, 0, bind("bubbles")); });
        gl.blendFunc(gl.ONE, gl.ONE); gl.disable(gl.DEPTH_TEST); fill(C); full(); gl.enable(gl.DEPTH_TEST); gl.disable(gl.BLEND); gl.depthMask(true);
    }

    return {
        draw: draw, group: group, hex: hex, wave: wave, floor: floor, move: move, spin: spin, times: times, apply: apply, norm: norm, GARDEN: GARDEN, shape: {patch: patch, tube: tube, pipe: pipe, orb: orb, box: box, bend: bend, blade: blade, set: function(m) { mat = m; }},
        quality: function(v) { quality = v; },
        // 화면에서의 자리와, 1미터가 몇 픽셀인지
        spot: function(p, lens) { if (!view) return null; var m = view.m, q = [0, 1, 3].map(function(k) { return m[k] * p[0] + m[4 + k] * p[1] + m[8 + k] * p[2] + m[12 + k]; }), h = canvas.offsetHeight; return q[2] < 0.2 ? null : [(q[0] / q[2] * 0.5 + 0.5) * canvas.offsetWidth, (0.5 - q[1] / q[2] * 0.5) * h, h * lens / 2 / q[2], q[2]]; }
    };
}
