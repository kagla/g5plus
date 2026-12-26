// 자전거 테마의 3D 자전거와 길. 바깥 프로그램을 쓰지 않고 WebGL 로 그린다. 길이는 미터이고, 자전거는 오른쪽(+x)을 본다.
// siteRide(canvas, 표지판이 선 자리들, 가게 자리, 가게 이름) 는 {draw(상태), spot(자리), road(거리), names} 를 준다.
function siteRide(canvas, posts, shop, title) {
    var gl = canvas.getContext("webgl", {alpha: false, antialias: true});
    if (!gl) return null;

    var small = window.innerWidth < 769, SIZE = small ? 1024 : 2048, groups = {}, now = null, mat = null, base = -1, seed = 7, TAU = 6.283185;
    var rand = function(a, b) { seed = (seed * 16807) % 2147483647; var r = seed / 2147483647; return a === undefined ? r : a + (b - a) * r; };
    var hex = function(s) { var n = parseInt(s.trim().replace("#", ""), 16); return [n >> 16 & 255, n >> 8 & 255, n & 255].map(function(v) { return Math.pow(v / 255, 2.2); }); };
    var mix = function(a, b, t) { return [0, 1, 2].map(function(k) { return a[k] + (b[k] - a[k]) * t; }); };
    var dot = function(a, b) { return a[0] * b[0] + a[1] * b[1] + a[2] * b[2]; }, cross = function(a, b) { return [a[1] * b[2] - a[2] * b[1], a[2] * b[0] - a[0] * b[2], a[0] * b[1] - a[1] * b[0]]; };
    var sub = function(a, b) { return [a[0] - b[0], a[1] - b[1], a[2] - b[2]]; }, norm = function(v) { var l = Math.hypot(v[0], v[1], v[2]) || 1; return [v[0] / l, v[1] / l, v[2] / l]; };

    // 옮기고 돌리는 표(세로로 적은 4x4)
    var times = function(a, b) { var o = [], i, j; for (i = 0; i < 4; i++) for (j = 0; j < 4; j++) o.push(a[j] * b[i * 4] + a[4 + j] * b[i * 4 + 1] + a[8 + j] * b[i * 4 + 2] + a[12 + j] * b[i * 4 + 3]); return o; };
    var move = function(x, y, z) { return [1, 0, 0, 0, 0, 1, 0, 0, 0, 0, 1, 0, x, y, z, 1]; };
    var spin = function(v, a) { v = norm(v); var c = Math.cos(a), s = Math.sin(a), t = 1 - c, x = v[0], y = v[1], z = v[2]; return [t * x * x + c, t * x * y + s * z, t * x * z - s * y, 0, t * x * y - s * z, t * y * y + c, t * y * z + s * x, 0, t * x * z + s * y, t * y * z - s * x, t * z * z + c, 0, 0, 0, 0, 1]; };
    var about = function(p, m) { return times(times(move(p[0], p[1], p[2]), m), move(-p[0], -p[1], -p[2])); };
    var apply = function(m, p) { return [0, 1, 2].map(function(k) { return m[k] * p[0] + m[4 + k] * p[1] + m[8 + k] * p[2] + m[12 + k]; }); };

    // 모양 만들기: 꼭짓점마다 자리 3, 방향 3, 색 3, 재질 1, 길에서의 자리 1
    // 재질: 0 무광, 1 뼈대 칠, 2 쇠, 3 고무, 4 바퀴 옆면, 5 손잡이와 안장, 6 잎, 7 등, 8 사슬, 9 불 켜진 창, 10 땅, 11 그림자만, 12 간판
    var push = function(p, n, c, m) {
        if (mat) { p = apply(mat, p); n = [0, 1, 2].map(function(k) { return mat[k] * n[0] + mat[4 + k] * n[1] + mat[8 + k] * n[2]; }); }
        now.push(p[0], p[1], p[2], n[0], n[1], n[2], c[0], c[1], c[2], m || 0, base);
    };
    var patch = function(fn, nu, nv, color, m, flip) { // fn(u, v) 가 주는 면
        var at = [], e = 0.002, i, j;
        for (i = 0; i <= nu; i++) for (j = 0; j <= nv; j++) {
            var u = i / nu, v = j / nv, p = fn(u, v), a = fn(u + e > 1 ? u - e : u + e, v), b = fn(u, v + e > 1 ? v - e : v + e), su = u + e > 1 ? -1 : 1, sv = v + e > 1 ? -1 : 1, n = cross(sub(b, p), sub(a, p)), k = su * sv * (flip ? -1 : 1);
            at.push([p, Math.hypot(n[0], n[1], n[2]) < 1e-12 ? null : norm([n[0] * k, n[1] * k, n[2] * k]), typeof color === "function" ? color(u, v) : color, typeof m === "function" ? m(u, v) : m]);
        }
        var g = function(i, j) { return at[i * (nv + 1) + j]; };
        for (i = 0; i < nu; i++) for (j = 0; j < nv; j++) [[0, 0], [1, 0], [1, 1], [0, 0], [1, 1], [0, 1]].forEach(function(q) { var o = g(i + q[0], j + q[1]), n = o[1] || g(i + 1 - q[0], j)[1] || g(i, j + 1 - q[1])[1] || [0, 1, 0]; push(o[0], n, o[2], o[3]); });
    };
    var tube = function(path, r, nu, nv, color, m) { // path(t) 를 따라가는 관. r 은 굵기나 t => [옆, 위]
        patch(function(u, v) {
            var p = path(u), d = norm(sub(path(Math.min(1, u + 0.01)), path(Math.max(0, u - 0.01)))), s = norm(cross(d, Math.abs(d[1]) > 0.95 ? [1, 0, 0] : [0, 1, 0])), t = cross(s, d), w = typeof r === "function" ? r(u) : [r, r], a = v * TAU;
            return [0, 1, 2].map(function(k) { return p[k] + s[k] * Math.cos(a) * w[0] + t[k] * Math.sin(a) * w[1]; });
        }, nu, nv, color, m, true);
    };
    var pipe = function(a, b, r1, r2, color, m, seg) { // 곧은 관. 양 끝을 막는다
        var d = norm(sub(b, a)), s = norm(cross(d, Math.abs(d[1]) > 0.95 ? [1, 0, 0] : [0, 1, 0])), t = cross(s, d), n = seg || 14;
        var at = function(k, i) { var q = i / n * TAU, c = Math.cos(q), z = Math.sin(q), o = k ? b : a, r = k ? r2 : r1; return [[0, 1, 2].map(function(j) { return o[j] + (s[j] * c + t[j] * z) * r; }), [0, 1, 2].map(function(j) { return s[j] * c + t[j] * z; })]; };
        for (var i = 0; i < n; i++) {
            [[0, 0], [1, 0], [1, 1], [0, 0], [1, 1], [0, 1]].forEach(function(q) { var o = at(q[0], i + q[1]); push(o[0], o[1], color, m); });
            if (n > 6) { [i, i + 1].forEach(function(j) { push(at(0, j)[0], [-d[0], -d[1], -d[2]], color, m); }); push(a, [-d[0], -d[1], -d[2]], color, m); [i, i + 1].forEach(function(j) { push(at(1, j)[0], d, color, m); }); push(b, d, color, m); }
        }
    };
    var ring = function(R, line, nu, color, m, z) { // 바퀴 가운데를 두르는 테. line(v) 는 [밖으로, 옆으로]
        patch(function(u, v) { var a = u * TAU, q = line(v); return [Math.cos(a) * (R + q[0]), Math.sin(a) * (R + q[0]), q[1] + (z || 0)]; }, nu, 14, color, m, true);
    };
    var orb = function(x, y, z, rx, ry, rz, nu, nv, color, m) { patch(function(u, v) { var a = u * Math.PI, b = v * TAU; return [x + Math.sin(a) * Math.sin(b) * rx, y + Math.cos(a) * ry, z + Math.sin(a) * Math.cos(b) * rz]; }, nu, nv, color, m); };
    var box = function(x, y, z, w, h, d, color, m) {
        [[0, 1, 2], [1, 2, 0], [2, 0, 1]].forEach(function(ax) { [-1, 1].forEach(function(s) {
            var half = [w / 2, h / 2, d / 2], n = [0, 0, 0]; n[ax[0]] = s;
            [[-1, -1], [1, -1], [1, 1], [-1, -1], [1, 1], [-1, 1]].forEach(function(q) { var p = [x, y, z]; p[ax[0]] += s * half[ax[0]]; p[ax[1]] += q[0] * half[ax[1]]; p[ax[2]] += q[1] * half[ax[2]]; push(p, n, color, m); });
        }); });
    };
    var group = function(name, fn) { now = []; mat = null; base = -1; fn(); var b = gl.createBuffer(); gl.bindBuffer(gl.ARRAY_BUFFER, b); gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(now), gl.STATIC_DRAW); groups[name] = {buffer: b, count: now.length / 11}; now = []; };

    // 1. 자전거. 뒷바퀴 축, 앞바퀴 축, 발판 축, 안장, 손잡이의 자리
    var REAR = [-0.425, 0.34, 0], FRONT = [0.59, 0.34, 0], FOOT = [0, 0.278, 0], SEAT = [-0.215, 0.955, 0], HEAD = [[0.43, 0.69, 0], [0.383, 0.845, 0]], BAR = [0.425, 0.945, 0];
    var ONE = [1, 1, 1], STEEL = hex("#c9ced6"), DARK = hex("#23262d"), SEG = small ? 12 : 18, WHEEL = small ? 56 : 88;
    group("frame", function() {
        var top = [-0.148, 0.762, 0], drop = [-0.13, 0.708, 0];
        pipe(FOOT, [0.418, 0.722, 0], 0.0205, 0.0205, ONE, 1, SEG); pipe(drop, [0.388, 0.815, 0], 0.0165, 0.0165, ONE, 1, SEG); pipe(FOOT, top, 0.0178, 0.0178, ONE, 1, SEG);
        pipe([HEAD[0][0] + 0.006, HEAD[0][1] - 0.02, 0], [HEAD[1][0] - 0.004, HEAD[1][1] + 0.012, 0], 0.0235, 0.0235, ONE, 1, SEG);
        pipe([FOOT[0], FOOT[1], -0.038], [FOOT[0], FOOT[1], 0.038], 0.025, 0.025, ONE, 1, SEG);
        [-1, 1].forEach(function(s) {
            tube(function(t) { return [FOOT[0] + (REAR[0] - FOOT[0]) * t, FOOT[1] + (REAR[1] - FOOT[1]) * t, s * (0.022 + 0.04 * Math.sin(Math.min(1, t * 2.4) * 1.57))]; }, function(t) { return [0.011 - t * 0.003, 0.0125 - t * 0.004]; }, 14, 10, ONE, 1);
            tube(function(t) { return [drop[0] + (REAR[0] - drop[0]) * t, drop[1] + (REAR[1] - drop[1]) * t, s * (0.016 + 0.046 * Math.sin(Math.min(1, t * 2) * 1.57))]; }, 0.0085, 14, 10, ONE, 1);
            pipe([REAR[0], REAR[1], s * 0.055], [REAR[0], REAR[1], s * 0.07], 0.018, 0.014, STEEL, 2, 12);
        });
        pipe([top[0] + 0.004, top[1] - 0.014, 0], [top[0] - 0.004, top[1] + 0.008, 0], 0.0215, 0.0215, STEEL, 2, SEG);
        pipe([-0.142, 0.74, 0], [-0.206, 0.935, 0], 0.0132, 0.0132, STEEL, 2, SEG);
    });
    group("fork", function() {
        orb(0.436, 0.672, 0, 0.026, 0.02, 0.05, 8, 14, ONE, 1);
        [-1, 1].forEach(function(s) {
            tube(function(t) { var q = Math.max(0, t - 0.55) / 0.45; return [0.437 + 0.108 * t + 0.045 * q * q, 0.672 - 0.332 * t, s * (0.04 + 0.016 * Math.sin(t * 1.57))]; }, function(t) { return [0.0135 - t * 0.006, 0.0135 - t * 0.006]; }, 18, 10, ONE, 1);
            pipe([FRONT[0], FRONT[1], s * 0.05], [FRONT[0], FRONT[1], s * 0.066], 0.015, 0.012, STEEL, 2, 12);
        });
        pipe([0.381, 0.852, 0], [0.374, 0.876, 0], 0.024, 0.021, STEEL, 2, SEG); pipe([0.374, 0.874, 0], [0.352, 0.947, 0], 0.0125, 0.0125, STEEL, 2, SEG);
        tube(function(t) { return [0.353 + (BAR[0] - 0.353) * t, 0.942 + 0.004 * Math.sin(t * 3.14), 0]; }, 0.0135, 8, SEG, STEEL, 2);
        pipe([BAR[0], BAR[1], -0.022], [BAR[0], BAR[1], 0.022], 0.019, 0.019, STEEL, 2, SEG);
    });
    var wheel = function(cog) {
        var T = 0.0195;
        ring(0.3155, function(v) { var a = v * TAU; return [Math.cos(a) * T, Math.sin(a) * T]; }, WHEEL, function(u, v) { return Math.cos(v * TAU) > 0.52 ? DARK : [u, 0, 0]; }, function(u, v) { return Math.cos(v * TAU) > 0.52 ? 3 : 4; });
        ring(0.291, function(v) { var a = v * TAU, x = Math.cos(a), y = Math.sin(a); return [x * 0.011, Math.sign(y) * Math.pow(Math.abs(y), 0.5) * 0.0118]; }, WHEEL, STEEL, 2);
        pipe([0, 0, -0.048], [0, 0, 0.048], 0.0135, 0.0135, STEEL, 2, 14); [-0.032, 0.032].forEach(function(z) { pipe([0, 0, z - 0.002], [0, 0, z + 0.002], 0.027, 0.027, STEEL, 2, 18); });
        for (var i = 0; i < 28; i++) { var a = i / 28 * TAU, h = a + (i % 4 < 2 ? 0.62 : -0.62), z = i % 2 ? 0.032 : -0.032; pipe([Math.cos(h) * 0.024, Math.sin(h) * 0.024, z], [Math.cos(a) * 0.284, Math.sin(a) * 0.284, z * 0.1], 0.0015, 0.0015, STEEL, 2, 5); }
        pipe([0.284, 0, 0], [0.262, 0, 0], 0.0035, 0.0028, DARK, 3, 8);
        if (cog) for (i = 0; i < 4; i++) pipe([0, 0, 0.036 + i * 0.0045], [0, 0, 0.0385 + i * 0.0045], 0.046 - i * 0.006, 0.046 - i * 0.006, STEEL, 2, 26);
    };
    group("wheelF", function() { wheel(false); });
    group("wheelR", function() { wheel(true); });
    group("crank", function() { // 가운데가 발판 축
        var Z = 0.047;
        ring(0.088, function(v) { var a = v * TAU; return [Math.cos(a) * 0.0068, Math.sin(a) * 0.0026]; }, 64, STEEL, 2, Z);
        for (var i = 0; i < 40; i++) { var a = i / 40 * TAU; mat = times(spin([0, 0, 1], a), move(0.0965, 0, Z)); box(0, 0, 0, 0.007, 0.0055, 0.003, STEEL, 2); }
        for (i = 0; i < 5; i++) { mat = times(spin([0, 0, 1], i / 5 * TAU + 0.3), move(0.046, 0, Z)); box(0, 0, 0, 0.084, 0.013, 0.005, STEEL, 2); }
        mat = null; pipe([0, 0, -0.062], [0, 0, 0.066], 0.013, 0.013, STEEL, 2, 14);
        [1, -1].forEach(function(s) {
            tube(function(t) { return [s * 0.168 * t, 0, s * (0.06 + 0.012 * t)]; }, function(t) { return [0.006, 0.0135 - 0.003 * t]; }, 6, 12, STEEL, 2); pipe([s * 0.168, 0, s * 0.064], [s * 0.168, 0, s * 0.082], 0.0125, 0.0125, STEEL, 2, 12);
        });
    });
    group("pedal", function() { var c = hex("#3a3e48"); [-1, 1].forEach(function(s) { box(s * 0.041, 0, 0.052, 0.006, 0.02, 0.086, c, 0); box(0, 0, 0.052 + s * 0.041, 0.086, 0.02, 0.005, c, 0); for (var i = 0; i < 7; i++) box(s * 0.041, 0, 0.016 + i * 0.012, 0.007, 0.028, 0.005, c, 0); }); pipe([0, 0, 0], [0, 0, 0.1], 0.0125, 0.0105, STEEL, 2, 14); pipe([0, 0, 0.1], [0, 0, 0.106], 0.0085, 0.005, STEEL, 2, 12); });
    group("chain", function() { // 앞 톱니와 뒤 톱니를 도는 사슬. 색 자리에 사슬을 따라 간 길이를 적는다
        var a = [0, 0.278, 0.097], b = [-0.425, 0.34, 0.047], d = Math.hypot(b[0] - a[0], b[1] - a[1]), dir = Math.atan2(b[1] - a[1], b[0] - a[0]), off = Math.acos((a[2] - b[2]) / d), run = Math.sqrt(d * d - Math.pow(a[2] - b[2], 2));
        var A = a[2] * (TAU - off * 2), C = b[2] * off * 2, all = A + C + run * 2, on = function(o, t) { return [o[0] + Math.cos(t) * o[2], o[1] + Math.sin(t) * o[2]]; }, go = function(p, q, t) { return [p[0] + (q[0] - p[0]) * t, p[1] + (q[1] - p[1]) * t]; };
        var path = function(t) {
            var s = ((t % 1) + 1) % 1 * all, p;
            if (s < A) p = on(a, dir + off + s / a[2]); else if ((s -= A) < run) p = go(on(a, dir - off), on(b, dir - off), s / run); else if ((s -= run) < C) p = on(b, dir - off + s / b[2]); else p = go(on(b, dir + off), on(a, dir + off), (s - C) / run);
            return [p[0], p[1], 0.047];
        };
        patch(function(u, v) { var p = path(u), q = path(u + 0.004), n = norm([-(q[1] - p[1]), q[0] - p[0], 0]), e = v * TAU; return [p[0] + n[0] * Math.cos(e) * 0.0046, p[1] + n[1] * Math.cos(e) * 0.0046, p[2] + Math.sin(e) * 0.0036]; }, small ? 110 : 180, 6, function(u) { return [u * 104, 0, 0]; }, 8, true);
    });
    group("seat", function() {
        patch(function(u, v) { // 앞은 좁고 뒤는 넓다
            var a = v * TAU, w = 0.02 + 0.054 * Math.pow(Math.max(0, (u - 0.34) / 0.66), 1.2) * (1 - Math.pow(Math.max(0, u - 0.88) / 0.12, 3) * 0.35) + 0.008 * u, end = Math.sqrt(Math.max(0, 1 - Math.pow(Math.abs(u - 0.5) * 2, 9))), c = Math.cos(a), s = Math.sin(a), up = 0.957 + 0.012 * Math.pow(u, 3) - 0.008 * Math.sin(u * 3.14) - 0.012 * Math.pow(1 - u, 5);
            return [-0.215 + 0.145 - 0.268 * u, up + (s > 0 ? s * 0.012 : s * (0.03 - 0.014 * u)) * end - (1 - end) * 0.006, Math.sign(c) * Math.pow(Math.abs(c), 0.72) * w * end];
        }, small ? 22 : 36, small ? 18 : 28, ONE, 5, true);
        [-1, 1].forEach(function(s) { tube(function(t) { return [-0.105 - 0.185 * t, 0.931 - 0.012 * Math.sin(t * 3.14), s * (0.012 + 0.018 * t)]; }, 0.0034, 12, 7, STEEL, 2); });
        box(-0.205, 0.925, 0, 0.034, 0.022, 0.042, STEEL, 2);
    });
    // 손잡이 세 가지: 일자 flat, 아래로 굽은 drop, 뒤로 흐르는 swept
    var lever = function(s, x, y, z, dx, dy, dz) { pipe([x, y, z], [x + dx * 0.25, y + dy * 0.25 + 0.004, z + dz * 0.05], 0.007, 0.005, STEEL, 2, 9); tube(function(t) { return [x + dx * Math.min(1, t * 2.4), y + dy * t, z + dz * t]; }, function(t) { return [0.0046, 0.0052 - t * 0.0015]; }, 14, 8, STEEL, 2); };
    var cable = function(z) { tube(function(t) { var q = 1 - t; return [BAR[0] + 0.02 * q + 0.09 * Math.sin(t * 3.14) - 0.02 * t, BAR[1] - 0.02 - 0.2 * t, z * q * q + 0.018 * Math.sign(z) * t]; }, 0.0026, 18, 6, DARK, 3); };
    group("flat", function() {
        tube(function(t) { var k = t * 2 - 1; return [BAR[0] - 0.036 * k * k, BAR[1] + 0.004 * k * k, k * 0.305]; }, 0.0118, 30, SEG, STEEL, 2);
        [-1, 1].forEach(function(s) { tube(function(t) { var k = s * (0.6 + 0.41 * t); return [BAR[0] - 0.036 * k * k, BAR[1] + 0.004 * k * k, k * 0.305]; }, function(t) { return [0.0162 + (t > 0.96 ? 0.002 : 0), 0.0162 + (t > 0.96 ? 0.002 : 0)]; }, 24, SEG, ONE, 5); lever(s, BAR[0] - 0.008, BAR[1], s * 0.17, 0.05, -0.012, s * 0.095); cable(s * 0.16); });
    });
    var bend = function(list) { return function(t) { var k = t * (list.length - 1), i = Math.min(list.length - 2, Math.floor(k)), f = k - i, p = list[Math.max(0, i - 1)], a = list[i], b = list[i + 1], c = list[Math.min(list.length - 1, i + 2)]; return [0, 1, 2].map(function(j) { return 0.5 * (2 * a[j] + (b[j] - p[j]) * f + (2 * p[j] - 5 * a[j] + 4 * b[j] - c[j]) * f * f + (3 * a[j] - p[j] - 3 * b[j] + c[j]) * f * f * f); }); }; };
    group("drop", function() {
        tube(function(t) { return [BAR[0], BAR[1], (t * 2 - 1) * 0.11]; }, 0.0122, 10, SEG, STEEL, 2);
        [-1, 1].forEach(function(s) {
            var way = bend([[0, 0, 0.1], [0, 0, 0.17], [0.024, -0.002, 0.202], [0.066, -0.012, 0.21], [0.098, -0.044, 0.213], [0.093, -0.09, 0.217], [0.052, -0.122, 0.221], [-0.012, -0.132, 0.224], [-0.052, -0.134, 0.225]].map(function(p) { return [BAR[0] + p[0], BAR[1] + p[1], p[2] * s]; }));
            tube(way, function(t) { var k = 0.0152 + 0.0007 * Math.sin(t * 170); return [k, k]; }, small ? 60 : 110, SEG, ONE, 5);
            orb(BAR[0] - 0.053, BAR[1] - 0.134, s * 0.225, 0.006, 0.015, 0.015, 6, 12, STEEL, 2);
            tube(bend([[0.07, -0.006, 0.211], [0.104, 0.02, 0.212], [0.118, 0.05, 0.212]].map(function(p) { return [BAR[0] + p[0], BAR[1] + p[1], p[2] * s]; })), function(t) { return [0.0155 - 0.004 * t, 0.0175 - 0.006 * t]; }, 16, 12, DARK, 3); orb(BAR[0] + 0.118, BAR[1] + 0.05, s * 0.212, 0.012, 0.012, 0.012, 7, 10, DARK, 3);
            tube(bend([[0.112, 0.022, 0.212], [0.132, -0.02, 0.216], [0.128, -0.066, 0.222], [0.108, -0.1, 0.226]].map(function(p) { return [BAR[0] + p[0], BAR[1] + p[1], p[2] * s]; })), function(t) { return [0.0068, 0.0034]; }, 18, 8, STEEL, 2);
        });
    });
    group("swept", function() {
        var way = bend([[0, 0, 0], [0.012, 0.004, 0.06], [0.026, 0.024, 0.13], [0.016, 0.044, 0.2], [-0.03, 0.05, 0.252], [-0.095, 0.044, 0.276], [-0.165, 0.034, 0.288]].map(function(p) { return [BAR[0] + p[0], BAR[1] + p[1], p[2]]; }));
        [-1, 1].forEach(function(s) {
            var on = function(t) { var p = way(t); return [p[0], p[1], p[2] * s]; };
            tube(on, 0.0114, 40, SEG, STEEL, 2);
            tube(function(t) { return on(0.72 + 0.285 * t); }, function(t) { var k = 0.0155 + 0.0014 * Math.sin(t * 3.14); return [k, k]; }, 26, SEG, ONE, 5);
            lever(s, BAR[0] - 0.02, BAR[1] + 0.05, s * 0.25, -0.1, -0.03, s * 0.045); cable(s * 0.12);
        });
    });
    group("bell", function() { mat = times(move(BAR[0] + 0.004, BAR[1] + 0.017, -0.075), spin([0, 0, 1], -0.25)); patch(function(u, v) { var a = u * 1.6; return [Math.sin(a) * Math.cos(v * TAU) * 0.027, Math.cos(a) * 0.02, Math.sin(a) * Math.sin(v * TAU) * 0.027]; }, 12, 26, hex("#e8b23c"), 2, true); orb(0, 0.021, 0, 0.005, 0.004, 0.005, 6, 10, hex("#e8b23c"), 2); pipe([0, -0.004, 0], [0, -0.012, 0], 0.012, 0.016, DARK, 3, 12); });
    var GLASS = [0.545, 0.89, 0];
    group("lamp", function() {
        pipe([BAR[0] + 0.004, BAR[1] - 0.03, 0], [0.47, 0.89, 0], 0.006, 0.006, STEEL, 2, 10);
        tube(function(t) { return [0.452 + 0.083 * t, 0.89, 0]; }, function(t) { var k = 0.012 + 0.024 * Math.sqrt(t); return [k, k]; }, 16, 26, STEEL, 2); orb(0.452, 0.89, 0, 0.008, 0.012, 0.012, 6, 14, STEEL, 2);
        ring(0.035, function(v) { var a = v * TAU; return [Math.cos(a) * 0.003, Math.sin(a) * 0.004]; }, 30, STEEL, 2); // 아래에서 옆으로 세운다
        for (var i = now.length - 30 * 14 * 6 * 11; i < now.length; i += 11) { var p = now.slice(i, i + 6); now[i] = 0.535 + p[2]; now[i + 1] = 0.89 + p[1]; now[i + 2] = -p[0]; now[i + 3] = p[5]; now[i + 4] = p[4]; now[i + 5] = -p[3]; }
        orb(0.533, 0.89, 0, 0.012, 0.033, 0.033, 10, 20, ONE, 7);
    });

    // 2. 길. 길가의 것은 LONG 미터마다 되풀이되고, 1000 을 더한 자리에 있는 것은 한 번만 나온다
    var LONG = 112, BACK = 12, GREENS = ["#3f8f4a", "#57a24b", "#2f7d52", "#7bb04a", "#4a9a60"].map(hex);
    group("ground", function() {
        var X = [], Z = [], i, j, nx = small ? 84 : 120;
        for (i = 0; i <= nx; i++) X.push(-9 + 129 * Math.pow(i / nx, 1.9));
        for (i = 0; i <= 44; i++) { var k = i / 22 - 1; Z.push(Math.sign(k) * Math.pow(Math.abs(k), 2.3) * 74); }
        for (i = 0; i < nx; i++) for (j = 0; j < 44; j++) [[0, 0], [1, 0], [1, 1], [0, 0], [1, 1], [0, 1]].forEach(function(q) { push([X[i + q[0]], 0, Z[j + q[1]]], [0, 1, 0], ONE, 10); });
    });
    group("trees", function() {
        var off = function(x) { var d = ((x - shop) % LONG + LONG * 1.5) % LONG - LONG / 2; return Math.abs(d) < 8; }; // 가게 자리는 비운다
        var tree = function(x, z, s, kind) {
            if (off(x) && z > 0 && z < 13) return;
            base = x; mat = times(move(0, 0, z), spin([0, 1, 0], rand(0, 6))); var c = GREENS[Math.floor(rand(0, 5))], d = small ? 7 : 10;
            var leaf = function(px, py, pz, rx, ry) { var a = rand(0, 9); patch(function(u, v) { var t = u * Math.PI, b = v * TAU, k = 1 + 0.07 * Math.sin(b * 3 + a) * Math.sin(t * 4 + a) + 0.05 * Math.sin(b * 5 - a + t * 3); return [px + Math.sin(t) * Math.sin(b) * rx * k, py + Math.cos(t) * ry * k, pz + Math.sin(t) * Math.cos(b) * rx * k]; }, d, d + 3, function(u) { return mix(c, [c[0] * 0.55, c[1] * 0.62, c[2] * 0.6], u); }, 6); };
            if (kind === 2) { leaf(0, s * 0.34, 0, s * 0.5, s * 0.4); return; } // 덤불
            pipe([0, -0.3, 0], [0, s * 0.5, 0], s * 0.035, s * 0.022, hex("#6b4a35"), 0, 7);
            if (kind === 1) leaf(0, s * 0.62, 0, s * 0.13, s * 0.46); // 미루나무
            else { leaf(0, s * 0.68, 0, s * 0.27, s * 0.25); leaf(s * 0.15, s * 0.54, s * 0.05, s * 0.19, s * 0.16); leaf(-s * 0.14, s * 0.56, -s * 0.07, s * 0.18, s * 0.15); }
        };
        for (var i = 0; i < 30; i++) tree(i * LONG / 30 + rand(-1.2, 1.2), i % 3 ? rand(6.5, 15) : rand(15, 30), rand(4.2, 6.6), i % 7 === 3 ? 1 : 0);
        for (i = 0; i < 9; i++) tree((shop + 13 + i * 2.1 + rand(-0.3, 0.3)) % LONG, 9 + rand(-0.4, 0.4), rand(6.4, 8.2), 1);
        for (i = 0; i < 16; i++) tree(i * LONG / 16 + rand(-2, 2), rand(5, 9), rand(0.8, 1.5), 2);
        for (i = 0; i < 9; i++) tree(i * LONG / 9 + rand(-2, 2), -rand(4.6, 5.6), rand(0.5, 0.9), 2);
    });
    group("grass", function() { // 길가의 풀과 꽃
        var F = ["#ffffff", "#ffd24a", "#ff8f7a", "#d9b8ff"].map(hex), n = small ? 420 : 900;
        for (var i = 0; i < n; i++) {
            var near = Math.pow(rand(), 1.7), left = rand() < 0.42, z = left ? -(1.75 + near * 3.2) : 1.75 + near * 5.5, h = rand(0.1, 0.27), a = rand(0, 3.14), c = mix(GREENS[1], hex("#b6cf5a"), rand());
            base = rand(0, LONG); mat = null;
            for (var k = 0; k < 3; k++) { var b = a + k * 1.05, dx = Math.cos(b) * 0.016, dz = Math.sin(b) * 0.016, lx = Math.cos(b + 1.6) * h * 0.4, lz = Math.sin(b + 1.6) * h * 0.4; push([-dx, 0, z - dz], [0, 1, 0], [c[0] * 0.6, c[1] * 0.6, c[2] * 0.6], 6); push([dx, 0, z + dz], [0, 1, 0], [c[0] * 0.6, c[1] * 0.6, c[2] * 0.6], 6); push([lx, h, z + lz], [0, 1, 0], c, 6); }
            if (i % 4 === 0) orb(0, h + 0.01, z, 0.028, 0.018, 0.028, 4, 7, F[Math.floor(rand(0, 4))], 6);
        }
    });
    group("side", function() { // 강 쪽의 낮은 난간과 길가의 등
        var W = hex("#e9e4d8");
        for (var i = 0; i < LONG / 2; i++) { base = i * 2; pipe([0, -0.1, -3.7], [0, 0.72, -3.7], 0.035, 0.035, W, 0, 8); [0.36, 0.66].forEach(function(y) { pipe([-1, y, -3.7], [1, y, -3.7], 0.02, 0.02, W, 0, 5); }); }
        for (i = 0; i < 4; i++) { base = i * LONG / 4 + 9; pipe([0, -0.1, -3.3], [0, 4.3, -3.3], 0.055, 0.035, DARK, 0, 9); pipe([0, 4.25, -3.3], [0, 4.32, -2.2], 0.03, 0.025, DARK, 0, 7); orb(0, 4.27, -2.15, 0.11, 0.05, 0.2, 7, 12, hex("#ffd9a0"), 9); }
    });
    group("signs", function() { // 표지판의 기둥. 판은 화면의 글(html)이 맡고, 여기서는 판의 그림자만 만든다
        posts.forEach(function(p) { base = 1000 + p.at; [-0.62, 0.62].forEach(function(z) { pipe([0.06, -0.2, p.z + z], [0.06, p.y + p.h / 2 - 0.05, p.z + z], 0.034, 0.034, hex("#8a5a3a"), 0, 9); }); box(0, p.y, p.z, 0.03, p.h, p.w, ONE, 11); });
    });
    group("shop", function() { // 길 끝의 가게. 창에 불이 켜져 있다
        base = 1000 + shop; mat = null;
        var W = hex("#f6efe2"), R = hex("#c9452a"), wood = hex("#7a4d33"), x, i;
        box(0, 1.6, 7.4, 8.4, 3.4, 5, W, 0); box(0, 3.42, 7.3, 8.8, 0.24, 5.4, hex("#33363f"), 0);
        box(-1.4, 1.35, 4.88, 4.6, 1.9, 0.06, ONE, 9); box(2.6, 1.12, 4.88, 1.3, 2.3, 0.06, ONE, 9);
        for (i = 0; i < 4; i++) box(-3.7 + i * 1.533, 1.35, 4.84, 0.07, 1.9, 0.07, wood, 0);
        [[-1.4, 0.37, 4.7], [-1.4, 2.33, 4.7]].forEach(function(r) { box(r[0], r[1], 4.83, r[2], 0.08, 0.09, wood, 0); });
        [1.93, 3.27].forEach(function(x) { box(x, 1.12, 4.84, 0.08, 2.32, 0.08, wood, 0); }); box(2.6, 2.3, 4.84, 1.42, 0.09, 0.08, wood, 0); box(2.6, 0.55, 4.83, 1.24, 0.9, 0.05, wood, 0);
        for (i = 0; i < 14; i++) { x = -4.2 + i * 0.6 + 0.3; push([x - 0.3, 2.86, 4.88], [0, 0.6, -0.8], i % 2 ? W : R, 0); push([x + 0.3, 2.86, 4.88], [0, 0.6, -0.8], i % 2 ? W : R, 0); push([x + 0.3, 2.42, 3.75], [0, 0.6, -0.8], i % 2 ? W : R, 0); push([x - 0.3, 2.86, 4.88], [0, 0.6, -0.8], i % 2 ? W : R, 0); push([x + 0.3, 2.42, 3.75], [0, 0.6, -0.8], i % 2 ? W : R, 0); push([x - 0.3, 2.42, 3.75], [0, 0.6, -0.8], i % 2 ? W : R, 0); }
        for (i = 0; i < 2; i++) { mat = times(move(-2.4 + i * 1.7, 0.88, 5.3), spin([0, 1, 0], 0)); [-0.42, 0.5].forEach(function(q) { patch(function(u, v) { var a = u * TAU, b = v * TAU; return [q + Math.cos(a) * (0.33 + Math.cos(b) * 0.02), Math.sin(a) * (0.33 + Math.cos(b) * 0.02), -0.52 + Math.sin(b) * 0.02]; }, 26, 6, DARK, 0, true); }); [[-0.42, 0, 0, -0.06], [0, -0.06, 0.32, 0.42], [-0.13, 0.42, 0.32, 0.42], [0, -0.06, -0.15, 0.5], [0.5, 0, 0.32, 0.5]].forEach(function(l) { pipe([l[0], l[1], -0.52], [l[2], l[3], -0.52], 0.018, 0.018, i ? hex("#1f5fd0") : R, 0, 6); }); }
        mat = null; box(-1.4, 3.98, 5, 4.7, 1, 0.16, hex("#1c1a2b"), 0); [-3.2, 0.4].forEach(function(x) { box(x, 3.5, 5.04, 0.1, 0.3, 0.1, DARK, 0); });
        [[0, 0], [1, 0], [1, 1], [0, 0], [1, 1], [0, 1]].forEach(function(q) { push([0.95 - q[0] * 4.7, 4.48 - q[1], 4.9], [0, 0, -1], [q[0], q[1], 0], 12); });
        box(4.05, 0.32, 4.1, 0.5, 0.5, 0.5, wood, 0); orb(4.05, 0.85, 4.1, 0.38, 0.42, 0.38, 8, 10, GREENS[1], 6);
    });

    // 길이 굽고 오르내리는 모양. 아래 두 곳(셰이더와 여기)이 같아야 한다
    var bow = function(s) { return Math.sin(s * 0.05) * 1.9 + Math.sin(s * 0.023 + 1) * 3; }, slope = function(s) { return Math.cos(s * 0.05) * 0.095 + Math.cos(s * 0.023 + 1) * 0.069; }, hill = function(s) { return Math.sin(s * 0.062 + 0.6) * 0.42 + Math.sin(s * 0.027) * 0.7; }, rise = function(s) { return Math.cos(s * 0.062 + 0.6) * 0.026 + Math.cos(s * 0.027) * 0.0189; };
    var road = function(x, run) { return [bow(x + run) - bow(run) - slope(run) * x, hill(x + run) - hill(run) - rise(run) * x]; };

    var MOVE = "attribute vec3 p, n, c; attribute vec2 m; uniform mat4 model; uniform float kind, run, wide; varying vec2 g;" +
        "float bow(float s) { return sin(s * 0.05) * 1.9 + sin(s * 0.023 + 1.0) * 3.0; } float slope(float s) { return cos(s * 0.05) * 0.095 + cos(s * 0.023 + 1.0) * 0.069; } float hill(float s) { return sin(s * 0.062 + 0.6) * 0.42 + sin(s * 0.027) * 0.7; } float rise(float s) { return cos(s * 0.062 + 0.6) * 0.026 + cos(s * 0.027) * 0.0189; }" +
        "vec2 road(float x) { return vec2(bow(x + run) - bow(run) - slope(run) * x, hill(x + run) - hill(run) - rise(run) * x) * wide; }" +
        "float land(float x, float z) { float s = x + run; return (z < 0.0 ? -1.5 * smoothstep(-4.4, -8.5, z) : smoothstep(3.0, 26.0, z) * (3.2 + sin(s * 0.09 + z * 0.13) * 1.1) + smoothstep(2.0, 6.0, z) * sin(s * 0.4) * 0.08) * wide; }" +
        "vec3 nn; vec3 put() { nn = n; g = vec2(0.0); if (kind < 0.5) { nn = mat3(model) * n; return (model * vec4(p, 1.0)).xyz; }" +
        " if (kind > 1.5) { vec2 r = road(p.x); float h = land(p.x, p.z); g = vec2(p.x + run, p.z); nn = normalize(vec3(h - land(p.x + 0.3, p.z), 0.3, h - land(p.x, p.z + 0.3))); return vec3(p.x, r.y + h, p.z + r.x); }" +
        " float x = m.y > 999.0 ? m.y - 1000.0 - run : mod(m.y - run + 12.0, 112.0) - 12.0; if (x < -12.0 || x > 100.5) return vec3(0.0, -50.0, 0.0); vec2 r = road(x); return vec3(x + p.x, r.y + land(x, p.z) + p.y, p.z + r.x); }";
    var VIEW = "precision highp float;" + MOVE + "uniform mat4 cam; varying vec3 w, wn, cc; varying float mm; void main() { w = put(); wn = nn; cc = c; mm = m.x; gl_Position = cam * vec4(w, 1.0); }";
    var NOISE = "float hash(vec2 p) { p = fract(p * vec2(123.34, 456.21)); p += dot(p, p + 45.32); return fract(p.x * p.y); } float noise(vec2 p) { vec2 i = floor(p), f = fract(p); f = f * f * (3.0 - 2.0 * f); return mix(mix(hash(i), hash(i + vec2(1, 0)), f.x), mix(hash(i + vec2(0, 1)), hash(i + vec2(1, 1)), f.x), f.y); }";
    var PAINT = "precision highp float; varying vec3 w, wn, cc; varying vec2 g; varying float mm;" +
        "uniform float kind, open, night, size, on, star, chain, sweep, sweep2, soft, far, run; uniform vec3 frame, frame0, wall, wall0, grip, back, low, high, sun, sunC, amb, bounce, eye, lampP, lampD, lampC; uniform mat4 sunCam; uniform sampler2D sunMap, nameMap;" + NOISE +
        "float opened(vec4 c) { return dot(c, vec4(1.0, 1.0 / 255.0, 1.0 / 65025.0, 1.0 / 16581375.0)); }" +
        "float lit(vec3 p, float r, float bias) { vec3 q = (sunCam * vec4(p, 1.0)).xyz * 0.5 + 0.5; if (q.x < 0.0 || q.x > 1.0 || q.y < 0.0 || q.y > 1.0 || q.z > 1.0) return 1.0; float s = 0.0, a = hash(gl_FragCoord.xy * 0.37) * 6.28; for (int i = 0; i < 14; i++) { float f = float(i), d = sqrt((f + 0.5) / 14.0) * r, t = a + f * 2.39996; s += step(q.z - bias, opened(texture2D(sunMap, q.xy + vec2(cos(t), sin(t)) * d))); } vec2 e = smoothstep(vec2(0.0), vec2(0.06), q.xy) * smoothstep(vec2(0.0), vec2(0.06), 1.0 - q.xy); return mix(1.0, s / 14.0, e.x * e.y); }" +
        "vec3 around(vec3 d) { vec3 room = mix(vec3(0.2), vec3(0.62), smoothstep(-0.5, 0.35, d.y)); room = mix(room, vec3(0.07, 0.08, 0.1), smoothstep(0.24, 0.0, abs(d.y - 0.04)) * 0.86); room += vec3(1.7) * smoothstep(0.4, 0.5, d.y) * smoothstep(0.9, 0.78, d.y) * smoothstep(0.8, 0.5, abs(d.x)); room = mix(room, room * back * 1.7, 0.4); vec3 out1 = mix(bounce, mix(low, high, clamp(d.y * 1.6, 0.0, 1.0)), smoothstep(-0.05, 0.05, d.y)) * 1.1; return mix(room, out1, open); }" +
        "void main() {" +
        " vec3 n = normalize(wn), v = normalize(eye - w); if (kind < 1.5 && (mm < 9.5 || mm > 11.5) && dot(n, v) < 0.0) n = -n;" +
        " float d = length(w - eye), fog = 1.0 - exp(-pow(d / far, 2.0));" +
        " vec3 to = w - lampP; float ld = length(to); to /= ld; float beam = smoothstep(0.8, 1.0, dot(to, lampD)) * on * 5.6 / (1.6 + ld * ld * 0.1);" +
        " if (kind > 1.5) {" + // 땅
        "  float s = lit(w + vec3(0.0, 0.004, 0.0), soft, 0.0016), r = length(w.xz) - (noise(w.xz * 0.6) - 0.5) * 1.5 * size, z = g.y, wave = noise(g * 0.35) * 0.6 + noise(g * 1.7) * 0.4;" +
        "  vec3 a = mix(vec3(0.17, 0.36, 0.1), vec3(0.36, 0.52, 0.14), wave); a *= 0.9 + 0.2 * step(0.5, fract(g.x * 0.05 + z * 0.03)) + 0.12 * noise(g * 9.0); a = mix(a, vec3(0.62, 0.55, 0.36), smoothstep(0.32, 0.0, abs(abs(z) - 1.78) + (noise(g * 5.0) - 0.5) * 0.3));" +
        "  float grain = noise(g * 34.0) * 0.6 + noise(g * 90.0) * 0.4; vec3 way = vec3(0.4, 0.19, 0.145) * (0.86 + 0.26 * grain); float px = fwidth(z) + 0.004; float line = smoothstep(0.045 + px, 0.045, abs(abs(z) - 1.45)) + smoothstep(0.05 + px, 0.05, abs(z)) * step(fract(g.x / 4.0), 0.5); way = mix(way, vec3(0.85, 0.83, 0.77), min(1.0, line) * (0.8 + 0.2 * grain)); a = mix(a, way, smoothstep(1.62 + px, 1.62, abs(z)));" +
        "  float wet = smoothstep(-7.35, -7.7, z + (noise(vec2(g.x * 0.5, 1.0)) - 0.5) * 0.7);" +
        "  vec3 c = a * (amb * (0.75 + 0.25 * s) + sunC * max(0.0, dot(n, sun)) * s) + a * lampC * beam;" +
        "  if (star > 0.5 && on > 0.0) { vec2 q = (w.xz - lampP.xz) * 1.5; vec2 id = floor(q), o = fract(q) - 0.5; float an = abs(fract((atan(o.y, o.x) + hash(id) * 6.0) * 0.795775) - 0.5) * 1.256637, rr = length(o), edge = 0.0211603 / (0.12 * sin(0.628319 - an) + 0.3 * sin(an)); float st = smoothstep(0.025, 0.0, rr - edge); c += lampC * st * beam * 0.55 * step(abs(z), 6.0); }" +
        "  if (wet > 0.0) { vec3 wn2 = normalize(vec3((noise(g * vec2(1.2, 2.2) + run * 0.02) - 0.5) * 0.18, 1.0, (noise(g * vec2(1.6, 2.6) + 9.0) - 0.5) * 0.18)), rf = reflect(-v, wn2); vec3 sky = mix(low, high, clamp(rf.y * 1.5, 0.0, 1.0)); float gl1 = pow(max(0.0, dot(rf, sun)), 60.0); c = mix(c, mix(sky * vec3(0.5, 0.66, 0.78), sky, 0.45) + sunC * gl1 * 0.9 + vec3(1.0, 0.75, 0.4) * night * 0.12 * step(0.9, noise(g * vec2(0.7, 3.0))), wet); }" +
        "  c = mix(c, low, fog); vec3 plain = back * mix(vec3(0.6, 0.55, 0.64), vec3(1.0), s);" +
        "  float show = smoothstep(size, size - 0.5 - size * 0.06, r) * step(0.001, open); c = mix(plain, c, show); gl_FragColor = vec4(pow(min(c, 1.0), vec3(1.0 / 2.2)), 1.0); return; }" +
        " vec3 a = cc, gloss = vec3(0.0); float glow = 0.0, metal = 0.0, coat = 0.0;" +
        " if (mm > 11.5) { float t = texture2D(nameMap, cc.xy).r; a = mix(vec3(0.012, 0.011, 0.024), vec3(1.0, 0.86, 0.6), t); glow = max(t, 0.3) * (0.25 + 0.75 * night); }" +
        " else if (mm > 10.5) discard;" +
        " else if (mm > 8.5) { a = cc; glow = night; }" +
        " else if (mm > 7.5) { float k = fract(cc.x - chain); a = mix(vec3(0.08, 0.085, 0.1), vec3(0.5, 0.52, 0.56), step(0.36, k)); metal = 0.35; }" +
        " else if (mm > 6.5) { a = vec3(0.86); coat = 0.5; glow = on; }" +
        " else if (mm > 5.5) { a = cc; }" +
        " else if (mm > 4.5) { a = grip * (0.92 + 0.12 * noise(w.xz * 300.0)); coat = 0.12; }" +
        " else if (mm > 3.5) { a = cc.x < sweep2 ? wall : wall0; coat = 0.08; }" +
        " else if (mm > 2.5) { coat = 0.05; }" +
        " else if (mm > 1.5) { metal = 0.86; }" +
        " else if (mm > 0.5) { a = w.x < mix(-0.75, 0.75, sweep) ? frame : frame0; coat = 1.0; }" +
        " float s = kind < 0.5 ? lit(w + n * 0.006, soft * 0.25, 0.0009) : lit(w + n * 0.05, soft, 0.002), nl = max(0.0, dot(n, sun)); if (mm > 5.5 && mm < 6.5) nl = nl * 0.72 + 0.28 * max(0.0, dot(v, -sun)) + 0.1;" +
        " vec3 c = a * (mix(bounce, amb, 0.5 + 0.5 * n.y) + sunC * nl * s);" +
        " if (kind > 0.5) c += a * lampC * beam * (0.35 + 0.65 * max(0.0, dot(n, -to)));" +
        " vec3 r = reflect(-v, n), e = around(r); float f = pow(1.0 - max(0.0, dot(n, v)), 5.0);" +
        " c = mix(c, a * e * (1.0 + 0.25 * s), metal); c += coat * e * (0.045 + 0.6 * f) * mix(1.0, 0.8, night); c += (coat * 0.9 + metal) * sunC * pow(max(0.0, dot(r, sun)), 90.0) * s;" +
        " c = mix(c, a * (mm > 6.5 && mm < 7.5 ? lampC * 1.6 : mm > 11.5 ? vec3(1.0) : vec3(1.25, 0.94, 0.6)), glow * 0.9);" +
        " if (kind > 0.5) c = mix(c, low, fog * (1.0 - glow * 0.7));" +
        " if (kind > 0.5 && length(w.xz) > size - 1.2) discard;" +
        " c = c / (1.0 + max(0.0, max(max(c.r, c.g), c.b) - 0.75) * 0.5); gl_FragColor = vec4(pow(min(c, 1.0), vec3(1.0 / 2.2)), 1.0); }";
    // 하늘: 멀리 산과 강 건너 아파트, 해와 구름, 밤에는 별
    var SKY = "attribute vec3 p; varying vec2 q; void main() { q = p.xy; gl_Position = vec4(p.xy, 0.9999, 1.0); }";
    var SKY_PAINT = "precision highp float; varying vec2 q; uniform vec3 look, side, up, back, low, high, sun, sunC, hills; uniform vec2 lens, shift; uniform float open, night, drift, turn; " + NOISE +
        "void main() { vec3 d = normalize(look + side * (q.x - shift.x) * lens.x + up * (q.y - shift.y) * lens.y); if (open < 0.001) { gl_FragColor = vec4(pow(back, vec3(1.0 / 2.2)), 1.0); return; }" +
        " float az = atan(d.z, d.x) + turn, y = d.y / max(0.2, length(d.xz)); vec3 c = mix(low, high, pow(clamp(y * 1.7, 0.0, 1.0), 0.75));" +
        " float sd = max(0.0, dot(d, sun)); c += sunC * (smoothstep(0.99915, 0.9994, sd) * 0.9 + pow(sd, 24.0) * 0.12 + pow(sd, 200.0) * 0.25) * (1.0 - night);" +
        " vec2 cl = vec2(az * 3.0 + drift, y * 9.0); float k = noise(cl) * 0.5 + noise(cl * 2.1 + 4.0) * 0.3 + noise(cl * 4.3) * 0.2; c = mix(c, mix(low, vec3(1.0), 0.72), smoothstep(0.54, 0.74, k) * smoothstep(0.1, 0.26, y) * smoothstep(0.75, 0.35, y) * 0.85 * (1.0 - night * 0.85));" +
        " vec2 st = vec2(az * 60.0, y * 60.0); vec2 si = floor(st); c += vec3(0.9, 0.95, 1.0) * step(0.965, hash(si)) * smoothstep(0.16, 0.0, length(fract(st) - 0.5)) * night * smoothstep(0.08, 0.3, y);" +
        " float h2 = 0.075 + 0.03 * sin(az * 5.0 + 0.6) + 0.018 * sin(az * 11.0) + 0.006 * sin(az * 31.0), h1 = 0.034 + 0.018 * sin(az * 7.0 + 2.0) + 0.01 * sin(az * 17.0 + 1.0) + 0.0025 * sin(az * 90.0);" +
        " float e = 0.0016; c = mix(c, mix(hills, low, 0.62), smoothstep(h2 + e, h2 - e, y));" +
        " float left = smoothstep(-0.08, -0.2, az) * smoothstep(-2.9, -2.6, az); if (left > 0.5) { float bw = 0.022, i = floor(az / bw), hh = (0.022 + 0.05 * hash(vec2(i, 3.0)) * step(0.3, hash(vec2(i, 9.0)))) , ix = fract(az / bw); if (y < hh && ix > 0.12 && y > -0.05) { vec2 win = vec2(floor(ix * 6.0), floor(y / 0.0046)); float wl = step(0.55, hash(win + i * 7.0)) * step(0.2, fract(ix * 6.0)) * step(0.3, fract(y / 0.0046)) * step(y, hh - 0.005); c = mix(mix(vec3(0.82, 0.8, 0.8), low, 0.45) * (0.9 + 0.1 * hash(vec2(i, 1.0))), mix(hills, low, 0.35), night) + vec3(1.0, 0.72, 0.36) * wl * night * 0.75 - 0.022 * wl * (1.0 - night); } }" +
        " c = mix(c, mix(hills, low, 0.28), smoothstep(h1 + e, h1 - e, y) * smoothstep(-0.12, 0.05, az) + smoothstep(0.012, 0.009, y) * (1.0 - smoothstep(-0.12, 0.05, az))); c = mix(c, low, smoothstep(0.004, -0.01, y));" +
        " c = mix(back, c, smoothstep(0.0, 1.0, open)); gl_FragColor = vec4(pow(min(c, 1.0), vec3(1.0 / 2.2)) + (hash(gl_FragCoord.xy * 0.13) - 0.5) / 255.0, 1.0); }";
    var DEEP = "precision highp float;" + MOVE + "uniform mat4 cam; varying float z; void main() { gl_Position = cam * vec4(put(), 1.0); z = gl_Position.z * 0.5 + 0.5; }";
    var DEEP_PAINT = "precision highp float; varying float z; void main() { vec4 e = fract(min(z, 0.9999) * vec4(1.0, 255.0, 65025.0, 16581375.0)); e -= e.yzww * vec4(1.0 / 255.0, 1.0 / 255.0, 1.0 / 255.0, 0.0); gl_FragColor = e; }";
    gl.getExtension("OES_standard_derivatives");
    var make = function(vs, fs) {
        var pr = gl.createProgram(), u = {};
        [[gl.VERTEX_SHADER, vs], [gl.FRAGMENT_SHADER, fs]].forEach(function(row) { var s = gl.createShader(row[0]); gl.shaderSource(s, row[1]); gl.compileShader(s); if (!gl.getShaderParameter(s, gl.COMPILE_STATUS)) console.error(gl.getShaderInfoLog(s)); gl.attachShader(pr, s); });
        ["p", "n", "c", "m"].forEach(function(name, i) { gl.bindAttribLocation(pr, i, name); });
        gl.linkProgram(pr);
        for (var i = gl.getProgramParameter(pr, gl.ACTIVE_UNIFORMS) - 1; i >= 0; i--) { var name = gl.getActiveUniform(pr, i).name; u[name] = gl.getUniformLocation(pr, name); }
        return {pr: pr, u: u};
    };
    var A = make(VIEW, "#extension GL_OES_standard_derivatives : enable\n" + PAINT), B = make(DEEP, DEEP_PAINT), C = make(SKY, SKY_PAINT);
    var quad = gl.createBuffer(); gl.bindBuffer(gl.ARRAY_BUFFER, quad); gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 0, 3, -1, 0, -1, 3, 0]), gl.STATIC_DRAW);
    var map = gl.createTexture(), frame = gl.createFramebuffer(), deep = gl.createRenderbuffer();
    gl.activeTexture(gl.TEXTURE0); gl.bindTexture(gl.TEXTURE_2D, map); gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, SIZE, SIZE, 0, gl.RGBA, gl.UNSIGNED_BYTE, null);
    [[gl.TEXTURE_MIN_FILTER, gl.NEAREST], [gl.TEXTURE_MAG_FILTER, gl.NEAREST], [gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE], [gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE]].forEach(function(row) { gl.texParameteri(gl.TEXTURE_2D, row[0], row[1]); });
    // 간판의 글씨
    var named = gl.createTexture(), write = function() {
        var c = document.createElement("canvas"), x = c.getContext("2d"), px = 150; c.width = 1024; c.height = 218; x.fillStyle = "#000"; x.fillRect(0, 0, 1024, 218); x.fillStyle = "#fff"; x.textAlign = "center"; x.textBaseline = "middle";
        do { x.font = "600 " + px + "px " + getComputedStyle(document.body).fontFamily; px -= 6; } while (x.measureText(title || "").width > 900 && px > 40);
        x.fillText(title || "", 512, 116); gl.activeTexture(gl.TEXTURE1); gl.bindTexture(gl.TEXTURE_2D, named); gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, c);
        [[gl.TEXTURE_MIN_FILTER, gl.LINEAR], [gl.TEXTURE_MAG_FILTER, gl.LINEAR], [gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE], [gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE]].forEach(function(row) { gl.texParameteri(gl.TEXTURE_2D, row[0], row[1]); }); gl.activeTexture(gl.TEXTURE0);
    };
    write(); if (document.fonts) document.fonts.ready.then(write);
    gl.bindFramebuffer(gl.FRAMEBUFFER, frame); gl.framebufferTexture2D(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0, gl.TEXTURE_2D, map, 0);
    gl.bindRenderbuffer(gl.RENDERBUFFER, deep); gl.renderbufferStorage(gl.RENDERBUFFER, gl.DEPTH_COMPONENT16, SIZE, SIZE); gl.framebufferRenderbuffer(gl.FRAMEBUFFER, gl.DEPTH_ATTACHMENT, gl.RENDERBUFFER, deep); gl.bindFramebuffer(gl.FRAMEBUFFER, null);
    gl.enable(gl.DEPTH_TEST);
    for (var k = 0; k < 4; k++) gl.enableVertexAttribArray(k);
    var bind = function(name) { var g = groups[name]; gl.bindBuffer(gl.ARRAY_BUFFER, g.buffer); [[3, 0], [3, 3], [3, 6], [2, 9]].forEach(function(row, i) { gl.vertexAttribPointer(i, row[0], gl.FLOAT, false, 44, row[1] * 4); }); return g.count; };
    var set = function(u, name, v) { if (u[name] === undefined) return; if (typeof v === "number") gl.uniform1f(u[name], v); else if (v.length === 3) gl.uniform3fv(u[name], v); else if (v.length === 2) gl.uniform2fv(u[name], v); else gl.uniformMatrix4fv(u[name], false, v); };
    var view = null, UNIT = move(0, 0, 0), quality = 1;

    // 상태: cam(yaw, pitch, dist, at, x, y, lens), run(간 거리), open(바깥이 열린 정도), size(땅이 열린 반지름), parts([이름, 표]), 색과 빛
    function draw(s) {
        var r = Math.min(small ? 1.75 : 1.6, window.devicePixelRatio || 1) * quality, W = Math.round(canvas.offsetWidth * r), H = Math.round(canvas.offsetHeight * r), i, k;
        if (canvas.width !== W || canvas.height !== H) { canvas.width = W; canvas.height = H; }
        var outside = s.open > 0.001 ? ["trees", "grass", "side", "signs", "shop"] : [];

        // 그림자 지도: 해에서 본 깊이
        var sun = norm(s.sun), sr = norm(cross([0, 1, 0], sun)), su = cross(sun, sr), hs = s.shade, mid = s.mid, near = 40, L = [];
        for (k = 0; k < 3; k++) L.push(sr[k] / hs, su[k] / hs, -sun[k] / near, 0);
        L.push(-dot(sr, mid) / hs, -dot(su, mid) / hs, dot(sun, mid) / near, 1);
        gl.useProgram(B.pr); gl.bindFramebuffer(gl.FRAMEBUFFER, frame); gl.viewport(0, 0, SIZE, SIZE); gl.clearColor(1, 1, 1, 1); gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);
        set(B.u, "cam", L); set(B.u, "run", s.run); set(B.u, "wide", s.wide); set(B.u, "kind", 0);
        s.parts.forEach(function(row) { set(B.u, "model", row[1]); gl.drawArrays(gl.TRIANGLES, 0, bind(row[0])); });
        set(B.u, "kind", 1); outside.forEach(function(name) { if (name !== "grass") gl.drawArrays(gl.TRIANGLES, 0, bind(name)); });
        gl.bindFramebuffer(gl.FRAMEBUFFER, null);

        // 카메라
        var c = s.cam, ratio = W / H, cp = Math.cos(c.pitch), F = c.lens, out = [Math.sin(c.yaw) * cp, Math.sin(c.pitch), Math.cos(c.yaw) * cp], eye = [0, 1, 2].map(function(k) { return c.at[k] + out[k] * c.dist; }), to = [-out[0], -out[1], -out[2]], side = [Math.cos(c.yaw), 0, -Math.sin(c.yaw)], up = cross(out, side);
        if (c.roll) { var cr = Math.cos(c.roll), sn = Math.sin(c.roll), q = side; side = [0, 1, 2].map(function(k) { return q[k] * cr + up[k] * sn; }); up = [0, 1, 2].map(function(k) { return up[k] * cr - q[k] * sn; }); }
        var n0 = s.open > 0.001 ? 0.12 : Math.min(0.4, c.dist * 0.3), f0 = 170, zz = (f0 + n0) / (f0 - n0), zw = 2 * f0 * n0 / (f0 - n0), fx = F / ratio, M = [];
        for (k = 0; k < 3; k++) M.push(side[k] * fx + to[k] * c.x, up[k] * F + to[k] * c.y, to[k] * zz, to[k]);
        M.push(-dot(side, eye) * fx - dot(to, eye) * c.x, -dot(up, eye) * F - dot(to, eye) * c.y, -dot(to, eye) * zz - zw, -dot(to, eye));
        view = {m: M, eye: eye};

        gl.viewport(0, 0, W, H); gl.clear(gl.DEPTH_BUFFER_BIT);
        gl.useProgram(C.pr); gl.disable(gl.DEPTH_TEST); gl.bindBuffer(gl.ARRAY_BUFFER, quad); for (i = 0; i < 4; i++) gl.vertexAttribPointer(i, 3, gl.FLOAT, false, 12, 0);
        set(C.u, "look", to); set(C.u, "side", side); set(C.u, "up", up); set(C.u, "lens", [ratio / F, 1 / F]); set(C.u, "shift", [c.x, c.y]); set(C.u, "turn", Math.atan(slope(s.run)) * s.wide); set(C.u, "drift", s.run * 0.012 + s.time * 0.00001);
        ["back", "low", "high", "sunC", "hills", "open", "night"].forEach(function(name) { set(C.u, name, s[name]); }); set(C.u, "sun", sun);
        gl.drawArrays(gl.TRIANGLES, 0, 3); gl.enable(gl.DEPTH_TEST);

        gl.useProgram(A.pr); gl.uniform1i(A.u.sunMap, 0); gl.uniform1i(A.u.nameMap, 1); set(A.u, "cam", M); set(A.u, "sunCam", L); set(A.u, "eye", eye); set(A.u, "sun", sun);
        ["run", "wide", "open", "size", "night", "on", "star", "chain", "sweep", "sweep2", "far", "frame", "frame0", "wall", "wall0", "grip", "back", "low", "high", "sunC", "amb", "bounce", "lampP", "lampD", "lampC"].forEach(function(name) { set(A.u, name, s[name]); });
        set(A.u, "soft", s.blur / s.shade);
        set(A.u, "kind", 0); s.parts.forEach(function(row) { set(A.u, "model", row[1]); gl.drawArrays(gl.TRIANGLES, 0, bind(row[0])); });
        set(A.u, "kind", 1); outside.forEach(function(name) { gl.drawArrays(gl.TRIANGLES, 0, bind(name)); });
        set(A.u, "kind", 2); gl.drawArrays(gl.TRIANGLES, 0, bind("ground"));
    }

    return {
        draw: draw, hex: hex, road: road, slope: slope, land: function(x, z, run) { var s = x + run, e = function(a, b, t) { t = Math.min(1, Math.max(0, (t - a) / (b - a))); return t * t * (3 - 2 * t); }; return z < 0 ? -1.5 * e(4.4, 8.5, -z) : e(3, 26, z) * (3.2 + Math.sin(s * 0.09 + z * 0.13) * 1.1) + e(2, 6, z) * Math.sin(s * 0.4) * 0.08; },
        move: move, spin: spin, about: about, times: times, apply: apply, REAR: REAR, FRONT: FRONT, FOOT: FOOT, SEAT: SEAT, BAR: BAR, HEAD: HEAD, GLASS: GLASS,
        quality: function(v) { quality = v; },
        // 화면에서의 자리와, 1미터가 몇 픽셀인지
        spot: function(p, lens) { if (!view) return null; var m = view.m, q = [0, 1, 3].map(function(k) { return m[k] * p[0] + m[4 + k] * p[1] + m[8 + k] * p[2] + m[12 + k]; }), h = canvas.offsetHeight; return q[2] < 0.2 ? null : [(q[0] / q[2] * 0.5 + 0.5) * canvas.offsetWidth, (0.5 - q[1] / q[2] * 0.5) * h, h * lens / 2 / q[2], q[2]]; }
    };
}
