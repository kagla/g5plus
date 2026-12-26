// 두 솥 테마의 3D 부엌. 바깥 프로그램을 쓰지 않고 WebGL 로 그린다. 길이 1 은 10센티미터, 벽은 -z 쪽, 손님은 +z 쪽, 위가 +y 다.
// siteKitchen(canvas) 는 {draw(상태), spot(자리), knead(반죽 모양), signs(차림표), hex, move, spin, times, ...} 를 준다. 한 화면에 두 번 그려 왼쪽과 오른쪽에 다른 곳을 보여 줄 수 있다.
function siteKitchen(canvas) {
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
    var move = function(x, y, z) { return [1, 0, 0, 0, 0, 1, 0, 0, 0, 0, 1, 0, x, y, z, 1]; };
    var spin = function(v, a) { v = norm(v); var c = Math.cos(a), s = Math.sin(a), t = 1 - c, x = v[0], y = v[1], z = v[2]; return [t * x * x + c, t * x * y + s * z, t * x * z - s * y, 0, t * x * y - s * z, t * y * y + c, t * y * z + s * x, 0, t * x * z + s * y, t * y * z - s * x, t * z * z + c, 0, 0, 0, 0, 1]; };
    var apply = function(m, p) { return [0, 1, 2].map(function(k) { return m[k] * p[0] + m[4 + k] * p[1] + m[8 + k] * p[2] + m[12 + k]; }); };

    // ------------------------------------------------------------------ 모양 만들기: 꼭짓점마다 자리 3, 방향 3, 색 3, 재질과 덧붙는 값 4
    // 재질: 0 무광, 1 나무, 2 스테인리스, 3 매끈한 것, 5 타일, 6 바닥, 7 등, 8 무쇠, 9 아궁이, 10 천, 11 반죽, 12 면, 13 고기, 14 양념, 15 상판, 16 조개껍데기, 18 차림표, 19 그림의 바탕, 20 채소, 21 국물, 22 뚝배기, 23 떨어지는 국물
    var push = function(p, n, c, m, ext) { // ext: 재질에 덧붙는 값 하나나 셋
        if (mat) { p = apply(mat, p); n = [0, 1, 2].map(function(k) { return mat[k] * n[0] + mat[4 + k] * n[1] + mat[8 + k] * n[2]; }); }
        ext = ext || 0; now.push(p[0], p[1], p[2], n[0], n[1], n[2], c[0], c[1], c[2], m || 0, ext.length ? ext[0] : ext, ext[1] || 0, ext[2] || 0);
    };
    var patch = function(fn, nu, nv, color, m, flip, along) { // fn(u, v) 가 주는 면
        var at = [], e = 0.002, i, j;
        for (i = 0; i <= nu; i++) for (j = 0; j <= nv; j++) {
            var u = i / nu, v = j / nv, p = fn(u, v), a = fn(u + e > 1 ? u - e : u + e, v), b = fn(u, v + e > 1 ? v - e : v + e), su = u + e > 1 ? -1 : 1, sv = v + e > 1 ? -1 : 1, n = cross(sub(b, p), sub(a, p)), k = su * sv * (flip ? -1 : 1);
            at.push([p, Math.hypot(n[0], n[1], n[2]) < 1e-13 ? null : norm([n[0] * k, n[1] * k, n[2] * k]), typeof color === "function" ? color(u, v) : color, typeof m === "function" ? m(u, v) : m, along ? along(u, v) : 0]);
        }
        var g = function(i, j) { return at[i * (nv + 1) + j]; };
        for (i = 0; i < nu; i++) for (j = 0; j < nv; j++) [[0, 0], [1, 0], [1, 1], [0, 0], [1, 1], [0, 1]].forEach(function(q) { var o = g(i + q[0], j + q[1]), n = o[1] || g(i + 1 - q[0], j)[1] || g(i, j + 1 - q[1])[1] || [0, 1, 0]; push(o[0], n, o[2], o[3], o[4]); });
    };
    var tube = function(path, r, nu, nv, color, m) {
        patch(function(u, v) {
            var p = path(u), d = norm(sub(path(Math.min(1, u + 0.01)), path(Math.max(0, u - 0.01)))), s = norm(cross(d, Math.abs(d[1]) > 0.95 ? [1, 0, 0] : [0, 1, 0])), t = cross(s, d), w = typeof r === "function" ? r(u) : r.length ? r : [r, r], a = v * TAU;
            return [0, 1, 2].map(function(k) { return p[k] + s[k] * Math.cos(a) * w[0] + t[k] * Math.sin(a) * w[1]; });
        }, nu, nv, color, m, true);
    };
    var pipe = function(a, b, r1, r2, color, m, seg) {
        var d = norm(sub(b, a)), s = norm(cross(d, Math.abs(d[1]) > 0.95 ? [1, 0, 0] : [0, 1, 0])), t = cross(s, d), n = seg || 12;
        var at = function(k, i) { var q = i / n * TAU, c = Math.cos(q), z = Math.sin(q), o = k ? b : a, r = k ? r2 : r1; return [[0, 1, 2].map(function(j) { return o[j] + (s[j] * c + t[j] * z) * r; }), [0, 1, 2].map(function(j) { return s[j] * c + t[j] * z; })]; };
        for (var i = 0; i < n; i++) {
            [[0, 0], [1, 0], [1, 1], [0, 0], [1, 1], [0, 1]].forEach(function(q) { var o = at(q[0], i + q[1]); push(o[0], o[1], color, m); });
            if (n > 6) { [i, i + 1].forEach(function(j) { push(at(0, j)[0], [-d[0], -d[1], -d[2]], color, m); }); push(a, [-d[0], -d[1], -d[2]], color, m); [i, i + 1].forEach(function(j) { push(at(1, j)[0], d, color, m); }); push(b, d, color, m); }
        }
    };
    var orb = function(x, y, z, rx, ry, rz, nu, nv, color, m) { patch(function(u, v) { var a = u * Math.PI, b = v * TAU; return [x + Math.sin(a) * Math.sin(b) * rx, y + Math.cos(a) * ry, z + Math.sin(a) * Math.cos(b) * rz]; }, nu, nv, color, m); };
    var box = function(x, y, z, w, h, d, color, m, skip) { // skip: 그리지 않을 면 [축, 방향]
        [[0, 1, 2], [1, 2, 0], [2, 0, 1]].forEach(function(ax) { [-1, 1].forEach(function(s) {
            if (skip && skip[0] === ax[0] && skip[1] === s) return;
            var half = [w / 2, h / 2, d / 2], n = [0, 0, 0]; n[ax[0]] = s;
            [[-1, -1], [1, -1], [1, 1], [-1, -1], [1, 1], [-1, 1]].forEach(function(q) { var p = [x, y, z]; p[ax[0]] += s * half[ax[0]]; p[ax[1]] += q[0] * half[ax[1]]; p[ax[2]] += q[1] * half[ax[2]]; push(p, n, color, m); });
        }); });
    };
    var turn = function(list, seg, color, m) { // 옆모습을 돌린 것. list 는 [반지름, 높이]. 완만하게 꺾인 곳은 매끈하게 잇는다
        var N = [], n = list.length - 1, i, j; for (i = 0; i < n; i++) N.push(norm([list[i + 1][1] - list[i][1], list[i][0] - list[i + 1][0], 0]));
        var at = function(i, k) { var a = N[i], b = N[k ? i + 1 : i - 1]; return b && dot(a, b) > 0.62 ? norm([a[0] + b[0], a[1] + b[1], 0]) : a; };
        for (i = 0; i < n; i++) for (j = 0; j < seg; j++) [[0, 0], [1, 0], [1, 1], [0, 0], [1, 1], [0, 1]].forEach(function(q) { var p = list[i + q[0]], o = at(i, q[0]), t = (j + q[1]) / seg * TAU, c = Math.cos(t), s = Math.sin(t); push([p[0] * c, p[1], p[0] * s], [o[0] * c, o[1], o[0] * s], color, m); });
    };
    var curve = function(list) { return function(t) { var k = t * (list.length - 1), i = Math.min(list.length - 2, Math.floor(k)), f = k - i, p = list[Math.max(0, i - 1)], a = list[i], b = list[i + 1], c = list[Math.min(list.length - 1, i + 2)]; return a.map(function(v, j) { return 0.5 * (2 * v + (b[j] - p[j]) * f + (2 * p[j] - 5 * v + 4 * b[j] - c[j]) * f * f + (3 * v - p[j] - 3 * b[j] + c[j]) * f * f * f); }); }; };
    // 모양은 처음 쓸 때 만든다. 쉬는 틈에는 warm() 이 하나씩 미리 만든다
    var FLOATS = 13, later = {}, group = function(name, fn) { later[name] = fn; }, build = function(name) { var fn = later[name]; delete later[name]; now = []; mat = null; fn(); mat = null; var b = gl.createBuffer(); gl.bindBuffer(gl.ARRAY_BUFFER, b); gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(now), gl.STATIC_DRAW); groups[name] = {buffer: b, count: now.length / FLOATS}; now = []; };

    // ------------------------------------------------------------------ 부엌. 왼쪽부터 뚝배기 자리(-12.2), 국밥 솥(-6.5), 칼국수 솥(6.5), 국수 그릇 자리(11.8), 반죽 판(18), 앞쪽 z 17 에 긴 상
    var ONE = [1, 1, 1], STEEL = hex("#c9cfd1"), DARK = hex("#2b2c2d"), WOOD = hex("#c99d68"), OAK = hex("#a87647"), IRON = hex("#2a2928"), TILE = hex("#e2e8e5"), SKY = hex("#8cc4dc"), RED = hex("#d8452b"), WHITE = hex("#f4f3ee");
    var seg = function(n) { return Math.max(6, Math.round(n * (small ? 0.68 : 1))); }, many = function(n) { return Math.round(n * (small ? 0.6 : 1)); };
    var AX = -6.5, BX = 6.5, PZ = -0.2, TY = -0.6, TZ = 17;
    var X = [1, 0, 0], Y = [0, 1, 0], Z = [0, 0, 1];
    var put = function(x, y, z, rx, ry, rz, s) { mat = times(move(x, y, z), times(spin(Y, ry || 0), times(spin(X, rx || 0), spin(Z, rz || 0)))); if (s) mat = times(mat, [s, 0, 0, 0, 0, s, 0, 0, 0, 0, s, 0, 0, 0, 0, 1]); };
    var spread = function(n, R, fn) { n = many(n); for (var i = 0; i < n; i++) { var a = i * 2.39996 + 0.4, r = Math.sqrt((i + 0.5) / n) * R; fn(Math.sin(a) * r, Math.cos(a) * r, r / R, i); } };

    group("shell", function() {
        patch(function(u, v) { return [-46 + u * 140, -8.5 + v * 17.5, -5]; }, 1, 1, TILE, 5); patch(function(u, v) { return [-46 + u * 140, 9 + v * 24, -5]; }, 1, 1, hex("#dfe6e2"), 0);
        patch(function(u, v) { return [-46 + u * 140, -8.5, 50 - v * 55]; }, 1, 1, hex("#9aa3a4"), 6);
    });
    group("stove", function() { // 부뚜막: 흰 타일에 솥 둘을 걸었다
        [AX, BX].forEach(function(x) {
            patch(function(u, v) { var a = v * TAU, c = Math.cos(a), s = Math.sin(a), k = 3.9 / Math.max(Math.abs(c), Math.abs(s)), r = 3.2 + (k - 3.2) * u; return [x + c * r, 0, PZ + s * r]; }, 3, 96, TILE, 5);
            patch(function(u, v) { var q = (u - 0.5) * 2, top = 1.9 + 1.1 * Math.sqrt(Math.max(0, 1 - q * q)); return [x + q * 1.7, -7.5 + v * top, 4.43]; }, 24, 1, ONE, 9, false, function(u, v) { var q = (u - 0.5) * 2; return [q, v * (1.9 + 1.1 * Math.sqrt(Math.max(0, 1 - q * q))) / 3, x > 0 ? 3 : 0]; });
            tube(function(t) { var a = t * Math.PI; return t < 0.12 ? [x + 1.75, -7.6 + t / 0.12 * 2, 4.45] : t > 0.88 ? [x - 1.75, -7.6 + (1 - t) / 0.12 * 2, 4.45] : [x + Math.cos((t - 0.12) / 0.76 * Math.PI) * 1.75, -5.6 + Math.sin((t - 0.12) / 0.76 * Math.PI) * 1.2, 4.45]; }, [0.16, 0.16], 40, 10, IRON, 8);
        });
        var flat = function(x0, x1, z0, z1) { patch(function(u, v) { return [x0 + (x1 - x0) * u, 0, z0 + (z1 - z0) * v]; }, 1, 1, TILE, 5); };
        flat(-2.6, 2.6, -5, 4.4); flat(-10.4, -2.6, -5, -4.1); flat(2.6, 10.4, -5, -4.1); flat(-10.4, -2.6, 3.7, 4.4); flat(2.6, 10.4, 3.7, 4.4);
        patch(function(u, v) { return [-10.4 + u * 20.8, -8.5 + v * 8.5, 4.4]; }, 1, 1, TILE, 5); box(0, -0.04, 4.42, 20.8, 0.12, 0.1, STEEL, 2);
    });
    group("sot", function() { // 가마솥 하나. 속은 무쇠, 전이 넓다
        turn([[0, -3.0], [1.5, -2.75], [2.55, -1.7], [2.92, -0.5], [2.98, 0.2], [3.04, 0.27], [3.14, 0.27], [3.18, 0.18], [3.18, 0.1], [3.62, 0.08], [3.68, 0.03], [3.68, -0.02]], seg(96), IRON, 8);
        [0.5, 2.64, 3.64, 5.78].forEach(function(a) { put(Math.cos(a) * 3.62, 0.08, Math.sin(a) * 3.62, 0, -a, 0); box(0.05, 0, 0, 0.55, 0.12, 0.7, IRON, 8); }); mat = null;
    });
    group("counter", function() {
        box(-17.2, -0.15, -0.3, 13.6, 0.3, 9.4, STEEL, 2); box(-17.2, -4.4, -0.3, 13.2, 0.14, 8.6, STEEL, 2); [-23.6, -10.8].forEach(function(x) { [-4.4, 4].forEach(function(z) { pipe([x, -8.5, z], [x, -0.2, z], 0.16, 0.16, STEEL, 2, 10); }); });
        box(18.4, -0.2, -0.3, 16, 0.4, 9.4, WOOD, 1); box(18.4, -4.4, -0.3, 15.4, 0.2, 8.6, WOOD, 1); [10.8, 26].forEach(function(x) { [-4.4, 4].forEach(function(z) { box(x, -4.4, z, 0.5, 8.2, 0.5, WOOD, 1); }); });
        // 선반에 엎어 쌓은 뚝배기와 국수 그릇
        for (var i = 0; i < 4; i++) for (var j = 0; j < 4; j++) { put(-22 + i * 3.1, -4.3 + j * 0.42, 1.8); turn([[1.24, 0], [1.28, 0.06], [1.16, 0.5], [0.86, 0.86], [0.6, 0.9], [0, 0.9]], seg(30), hex("#3a2a22"), 22); }
        for (i = 0; i < 3; i++) for (j = 0; j < 6; j++) { put(13.6 + i * 4.2, -4.28 + j * 0.24, 1.8); turn([[1.68, 0], [1.72, 0.03], [1.5, 0.44], [0.9, 0.82], [0.62, 0.86], [0, 0.86]], seg(36), WHITE, 3); } mat = null;
    });
    group("board", function() { box(18, 0.1, 0.2, 10.6, 0.2, 7.4, hex("#dcb988"), 1.3); });
    group("still", function() { // 솥 사이에 놓인 대파, 양파, 마늘
        for (var i = 0; i < 7; i++) (function(i) { var a = 0.06 * (i - 3), dz = 1.9 + (i % 4) * 0.26, up = 0.17 + (i > 3 ? 0.27 : 0); put(-1.9, up, dz, 0, a, 0); tube(function(t) { return [t * 3.9, 0.03 * Math.sin(t * 5 + i), 0.05 * Math.sin(t * 4 + i * 2)]; }, function(t) { var w = t < 0.06 ? 0.17 : 0.13 + 0.03 * t; return [w, w * (t > 0.55 ? 0.7 : 1)]; }, 26, 10, function(u) { return u < 0.4 ? mix(hex("#f3f3e4"), hex("#d7e3b0"), Math.max(0, u - 0.2) * 5) : mix(hex("#9cc264"), hex("#3f7a35"), clamp((u - 0.4) * 3, 0, 1)); }, 20); })(i);
        [[1.1, 3.3, 0.62], [-0.1, 3.5, 0.55]].forEach(function(p, i) { put(p[0], p[2] * 0.82, p[1], 0.2 + i * 0.3, i, 0.4); patch(function(u, v) { var a = u * Math.PI, b = v * TAU, r = p[2] * Math.pow(Math.sin(a), 0.86), h = Math.cos(a), y = h * p[2] * 0.86 + (u < 0.12 ? (0.12 - u) * 2.6 : 0); return [Math.cos(b) * r, y, Math.sin(b) * r]; }, 24, 28, function(u, v) { var s = 0.5 + 0.5 * Math.sin(v * TAU * 14 + u * 3); return mix(hex("#d8944a"), hex("#b26c2c"), s * 0.7); }, 3); });
        [[-1.4, 3.5], [-0.9, 3.75], [-1.75, 3.9]].forEach(function(p, i) { put(p[0], 0.24, p[1], 0.3 * i, i * 2, 0.2); patch(function(u, v) { var a = u * Math.PI, b = v * TAU, r = 0.27 * Math.pow(Math.sin(a), 0.8) * (1 + 0.09 * Math.cos(b * 6)); return [Math.cos(b) * r, Math.cos(a) * 0.23 + (u < 0.2 ? (0.2 - u) * 0.9 : 0), Math.sin(b) * r]; }, 16, 30, function(u) { return mix(hex("#e9dfce"), hex("#f6f1e6"), u); }, 0); }); mat = null;
    });
    group("lamps", function() { [[AX, 1], [BX, 1], [0, TZ], [18, 1], [22, TZ], [40, TZ]].forEach(function(p) { put(p[0], 11, p[1]); turn([[0.3, 1.5], [0.36, 1.35], [1.5, 0.2], [1.56, 0]], 40, hex("#2f6f86"), 3); turn([[1.5, 0.03], [0, 0.3]], 40, ONE, 7); pipe([0, 1.5, 0], [0, 22, 0], 0.03, 0.03, DARK, 0, 6); mat = null; }); });
    // 긴 상과 의자, 벽에 붙은 차림표
    group("table", function() {
        box(17, TY - 0.13, TZ, 62, 0.26, 8.6, SKY, 15); box(17, TY - 0.13, TZ + 4.34, 62.2, 0.3, 0.1, STEEL, 2); for (var i = 0; i < 6; i++) [-3.4, 3.4].forEach(function(z) { pipe([-12 + i * 11.6, -8.5, TZ + z], [-12 + i * 11.6, TY - 0.2, TZ + z], 0.18, 0.18, STEEL, 2, 10); });
        for (i = 0; i < 9; i++) { mat = move(-9 + i * 6.4, -4.4, TZ - 6.6); turn([[0, 0.3], [1.35, 0.3], [1.5, 0.2], [1.5, 0.02], [1.4, -0.1], [0, -0.1]], 36, RED, 3); [0, 1, 2].forEach(function(k) { var a = k * 2.094 + 0.5; pipe([Math.cos(a) * 0.8, 0, Math.sin(a) * 0.8], [Math.cos(a) * 1.3, -4.1, Math.sin(a) * 1.3], 0.09, 0.09, STEEL, 2, 8); }); mat = null; }
    });
    group("menu", function() { for (var i = 0; i < 6; i++) { var x = 29 + i * 5.4, w = 2.1, h = 4.4, y = 0.4; box(x, y + h / 2, -4.93, w + 0.14, h + 0.14, 0.08, hex("#b98a4e"), 1); [[0, 0], [1, 0], [1, 1], [0, 0], [1, 1], [0, 1]].forEach(function(q) { push([x + (q[0] - 0.5) * w, y + q[1] * h, -4.87], Z, ONE, 18, [(i + q[0]) / 6, q[1], 0]); }); } });

    // ------------------------------------------------------------------ 그릇
    group("tt", function() { // 뚝배기. 입 반지름 1.25, 높이 1
        turn([[0, 0.02], [0.72, 0.02], [0.76, 0], [0.82, 0.03], [1.02, 0.24], [1.2, 0.52], [1.255, 0.74], [1.24, 0.78], [1.28, 0.82], [1.28, 0.92], [1.24, 0.99], [1.17, 1.0], [1.12, 0.95], [1.1, 0.7], [0.94, 0.36], [0.6, 0.16], [0, 0.13]], seg(72), hex("#3d2b22"), 22);
        [-1, 1].forEach(function(s) { put(s * 1.27, 0.83, 0); tube(function(t) { var a = (t - 0.5) * 2.6; return [s * Math.cos(a) * 0.15, 0, Math.sin(a) * 0.32]; }, [0.07, 0.06], 16, 10, hex("#3d2b22"), 22); }); mat = null;
    });
    group("saucer", function() { turn([[0, 0.03], [1.0, 0.03], [1.42, 0.1], [1.5, 0.18], [1.54, 0.18], [1.46, 0.05], [1.0, -0.01], [0, -0.01]], seg(60), hex("#a87647"), 1); });
    group("nb", function() { // 국수 그릇. 입 반지름 1.75, 높이 1.05
        turn([[0, 0.02], [0.66, 0.02], [0.7, 0], [0.76, 0.02], [0.78, 0.12], [1.25, 0.38], [1.6, 0.74], [1.74, 1.04], [1.75, 1.07], [1.71, 1.075], [1.66, 1.03], [1.52, 0.74], [1.16, 0.4], [0.7, 0.2], [0, 0.17]], seg(88), WHITE, 3);
        [[1.752, 0.985, 1.757, 1.03]].forEach(function(b) { turn([[b[0], b[1]], [b[2], b[3]]], seg(88), hex("#3f7fae"), 3); });
    });
    group("disc", function() { patch(function(u, v) { return [Math.cos(v * TAU) * u, 0, Math.sin(v * TAU) * u]; }, 12, seg(80), ONE, 21, true, function(u, v) { return [Math.cos(v * TAU) * u, Math.sin(v * TAU) * u, u]; }); });
    var dish = function(R, h, color) { turn([[0, 0.02], [R * 0.62, 0.02], [R * 0.66, 0], [R * 0.7, 0.03], [R * 0.94, h * 0.76], [R, h], [R - 0.02, h + 0.025], [R - 0.05, h], [R * 0.86, h * 0.7], [R * 0.62, 0.1], [0, 0.08]], seg(60), color, 3); };

    // ------------------------------------------------------------------ 먹을 것
    // 얇은 조각: R(각) 가장자리, h 두께, bend(x, z) 휘어짐
    var chip = function(R, h, color, m, bend, nu, nv, ext) { // ext(x, z): 고기의 결을 정하는 자리. 비계 0 ~ 살 1
        var at = function(u, v) { var a = v * TAU, k, y, q; if (u < 0.7) { k = u / 0.7 * 0.93; y = h; } else if (u < 0.9) { q = (u - 0.7) / 0.2 * Math.PI; k = 0.93 + 0.07 * Math.sin(q); y = h * (0.5 + 0.5 * Math.cos(q)); } else { k = 0.93 * (1 - (u - 0.9) / 0.1); y = 0; } var r = R(a) * k; return [Math.cos(a) * r, y, Math.sin(a) * r]; };
        patch(function(u, v) { var p = at(u, v); if (bend) p[1] += bend(p[0], p[2]); return p; }, nu || 10, nv || 24, function(u, v) { var p = at(u, v); return typeof color === "function" ? color(p[0], p[2], u) : color; }, m, false, function(u, v) { var p = at(u, v); return ext ? ext(p[0], p[2]) : [p[0], p[2], u]; });
    };
    var oval = function(a, b, n) { return function(t) { return 1 / Math.pow(Math.pow(Math.abs(Math.cos(t)) / a, n) + Math.pow(Math.abs(Math.sin(t)) / b, n), 1 / n); }; };
    var rings = function(n, R, y, big) { // 송송 썬 대파
        spread(n, R, function(x, z, r, i) { var s = rand(0.075, 0.13) * (big || 1), h = rand(0.05, 0.09), g = i % 3 ? mix(hex("#6d9643"), hex("#46762f"), rand()) : mix(hex("#d3dcae"), hex("#9dba68"), rand()), in_ = mix(g, hex("#e2e8c2"), 0.6), yy = typeof y === "function" ? y(x, z) : y; put(x + rand(-0.05, 0.05), yy + rand(0, 0.05), z + rand(-0.05, 0.05), rand(-0.5, 0.5), rand(0, 6), rand(-0.5, 0.5)); turn([[s * 0.66, 0], [s, 0], [s * 1.04, h / 2], [s, h], [s * 0.66, h]], 12, g, 20); turn([[s * 0.66, h], [s * 0.62, h / 2], [s * 0.66, 0]], 12, in_, 20); }); mat = null;
    };
    var PORK = hex("#b79a83");
    var slice = function(w, d) { var k = rand(0, 6), b = rand(0.03, 0.08); chip(oval(w / 2, d / 2, 3.2), 0.055, PORK, 13.3, function(x, z) { return b * Math.sin(x * 4 + k) + 0.05 * Math.sin(z * 5 + k); }, 10, 34, function(x, z) { return [x + k, z, z / d + 0.5]; }); };
    var sprout = function(x, y, z, l, ry, lift) { // 콩나물 한 가닥
        var k = rand(0, 6), dx = Math.cos(ry), dz = Math.sin(ry), path = function(t) { var s = (t - 0.5) * l, b = 0.13 * Math.sin(t * 3.6 + k); return [x + dx * s - dz * b, y + lift * Math.sin(t * 3.1) + 0.03 * Math.sin(t * 9 + k), z + dz * s + dx * b]; };
        mat = null; tube(path, function(t) { var w = 0.032 * (1 - 0.6 * Math.max(0, t - 0.6)); return [w, w]; }, 9, 5, mix(hex("#f7f4e2"), hex("#eee9c8"), rand()), 12); var e = path(0); put(e[0], e[1], e[2], rand(0, 1), -ry, rand(-0.4, 0.4)); [-1, 1].forEach(function(s) { mat = times(mat, move(0, 0, 0)); orb(-0.03, 0, s * 0.026, 0.085, 0.05, 0.036, 5, 6, mix(hex("#f2d25a"), hex("#e4b93a"), rand()), 3); }); mat = null;
    };
    var noodle = function(path, w, n, color) { tube(path, [w, w * 0.4], n, 5, color, 12); };
    var CREAM = [hex("#f3ead2"), hex("#eee2c4"), hex("#f7f0de"), hex("#eadcba")];
    var strands = function(n, R, y, up, w) { // 그릇에 담긴 면발. R 안에서 휘돌며 겹친다
        n = many(n); for (var i = 0; i < n; i++) (function(i) {
            var layer = i / n, c = rand(0, TAU), o = rand(0.05, 0.5) * R, cx = Math.cos(c) * o, cz = Math.sin(c) * o, rr = rand(0.32, 0.66) * R, a0 = rand(0, TAU), sweep = rand(1.7, 3.9) * (rand() > 0.5 ? 1 : -1), k = rand(0, 6);
            noodle(function(t) { var a = a0 + sweep * t, r = rr * (1 + 0.12 * Math.sin(t * 7 + k)), x = cx + Math.cos(a) * r, z = cz + Math.sin(a) * r, d = Math.hypot(x, z), lim = R * 0.985; if (d > lim * 0.8) { var q = lim * (1 - 0.2 * Math.exp(-(d / lim - 0.8) * 5)) / d; x *= q; z *= q; } d = Math.min(1, Math.hypot(x, z) / R); return [x, y + up * (0.35 + 0.65 * layer) * (1 - d * d * 0.92) + 0.03 * Math.sin(t * 11 + k) - 0.1 * Math.pow(Math.abs(t - 0.5) * 2, 6), z]; }, w, seg(33), CREAM[i % 4]);
        })(i);
    };
    var julienne = function(n, R, y, kind) { // 채 썬 애호박, 당근
        spread(n, R, function(x, z, r, i) { var l = rand(0.42, 0.66), c = kind[i % kind.length]; put(x, (typeof y === "function" ? y(x, z) : y) + rand(0.01, 0.07), z, rand(-0.25, 0.25), rand(0, 6), rand(-0.2, 0.2)); var b = rand(-0.05, 0.05); tube(function(t) { return [(t - 0.5) * l, b * Math.sin(t * 3.1) * 1.5, 0]; }, [0.042, 0.036], 5, 5, function(u, v) { return v < 0.3 ? c[1] : c[0]; }, 20); }); mat = null;
    };
    var ZUC = [hex("#e4ecb4"), hex("#5d9a3c")], CAR = [hex("#f08a35"), hex("#e2741e")];
    var specks = function(n, R, y, color, s) { spread(n, R, function(x, z) { put(x + rand(-0.05, 0.05), (typeof y === "function" ? y(x, z) : y), z + rand(-0.05, 0.05), rand(0, 1), rand(0, 6), 0); orb(0, 0, 0, s * 1.5, s * 0.5, s, 3, 5, typeof color === "function" ? color() : color, 0); }); mat = null; };
    var clam = function(x, y, z, ry, open, s) { // 입 벌린 바지락. 껍데기 두 짝과 살
        var line = function(a) { return 0.43 * oval(1, 0.79, 2.25)(a); }, valve = function(up) {
            var tone = rand(0, 1), P = function(k, a, inset) { var e = line(a), X0 = Math.cos(a) * e * k + 0.05 * (1 - k), Z0 = 0.02 + (0.32 + Math.sin(a) * e - 0.02) * k, q = Math.min(1, Math.hypot(X0 / 0.43, (Z0 - 0.32) / 0.34)); return [X0, (0.25 * Math.pow(Math.max(0, 1 - q * q), 0.6) - inset) * up, Z0]; }; // 경첩은 z 0 쪽
            patch(function(u, v) { return P(u, v * TAU, 0); }, 13, 26, function(u, v) { var sp = Math.sin(v * TAU * 7 + tone * 6 + 2.4 * Math.abs(((u * 5) % 1) - 0.5)); return mix(mix(hex("#d9ccb2"), hex("#a3917a"), 0.5 + 0.5 * Math.sin(u * 9 + tone * 5)), hex("#5a4d41"), clamp((sp - 0.35) * 1.6, 0, 0.75) * (0.4 + tone * 0.6)); }, 16, false, function(u, v) { return [u, v, 1]; });
            patch(function(u, v) { return P(u * 0.985, v * TAU, 0.035); }, 6, 22, function(u) { return mix(hex("#f4efe6"), hex("#cfc3d6"), Math.max(0, u - 0.55) * 1.6); }, 3);
        };
        [1, -1].forEach(function(up) { mat = times(times(move(x, y, z), spin(Y, ry)), times(times(spin(X, up > 0 ? -open : 0.12), move(0, 0, 0)), [s, 0, 0, 0, 0, s, 0, 0, 0, 0, s, 0, 0, 0, 0, 1])); valve(up); });
        mat = times(times(move(x, y, z), spin(Y, ry)), [s, 0, 0, 0, 0, s, 0, 0, 0, 0, s, 0, 0, 0, 0, 1]); orb(0, -0.08, 0.34, 0.25, 0.09, 0.19, 8, 13, hex("#e8c795"), 3); orb(0.04, -0.03, 0.46, 0.16, 0.06, 0.07, 6, 11, hex("#d08d55"), 3); mat = null;
    };
    // 뚝배기의 밥
    group("rice", function() {
        var top = function(x, z) { var r = Math.hypot(x, z) / 0.98; return 0.42 + 0.34 * Math.sqrt(Math.max(0, 1 - r * r)) + 0.02 * Math.sin(x * 11) * Math.sin(z * 13); };
        patch(function(u, v) { var r = u * 0.98, x = Math.cos(v * TAU) * r, z = Math.sin(v * TAU) * r; return [x, top(x, z) - 0.02, z]; }, 14, 44, hex("#ebe6da"), 0, true);
        spread(640, 0.95, function(x, z) { put(x, top(x, z), z, rand(-0.5, 0.5), rand(0, 6.28), rand(-0.5, 0.5)); orb(0, 0, 0, 0.066, 0.028, 0.028, 3, 6, mix(hex("#fbfaf4"), hex("#ebe6d8"), rand()), 3); }); mat = null;
    });
    // 국밥 위에 얹는 것. 국물 높이가 0 이다. _a 는 건더기, _b 는 고명
    var hill = function(h, R) { return function(x, z) { return h * Math.max(0, 1 - (x * x + z * z) / (R * R)); }; };
    var spill = function(R, h, n, color) { var y = hill(h, R); patch(function(u, v) { var r = u * R, a = v * TAU, x = Math.cos(a) * r, z = Math.sin(a) * r; return [x, y(x, z) - 0.03, z]; }, 8, 40, color[0], 0, true); spread(n, R * 0.97, function(x, z) { put(x, y(x, z) - 0.02, z, rand(-0.5, 0.5), rand(0, 6.28), rand(-0.5, 0.5)); orb(0, 0, 0, 0.058, 0.025, 0.025, 4, 6, mix(color[1], color[0], rand()), 3); }); mat = null; };
    group("pork_a", function() {
        spill(0.62, 0.07, 170, [hex("#ebe3d3"), hex("#faf7ee")]);
        for (var i = 0; i < 9; i++) { var a = -0.5 + i * 0.36, r = 0.56; put(Math.cos(a) * r - 0.1, 0.05 + i * 0.02, Math.sin(a) * r - 0.06, -0.24, -a + 1.4, 0.05); slice(0.98, 0.6); } mat = null;
    });
    group("pork_b", function() {
        put(-0.42, 0.12, 0.16, 0, 0.4, 0); patch(function(u, v) { var a = u * Math.PI / 2, b = v * TAU, r = Math.sin(a) * 0.27 * (1 + 0.14 * Math.sin(b * 3 + 1) + 0.08 * Math.sin(b * 7)); return [Math.cos(b) * r, Math.cos(a) * 0.17 + 0.02 * Math.sin(b * 5 + a * 6), Math.sin(b) * r]; }, 14, 30, hex("#b8240f"), 14, true); mat = null;
        rings(54, 0.5, function(x, z) { return 0.16 + 0.12 * Math.max(0, 1 - Math.hypot(x, z) / 0.5); }); spread(14, 0.95, function(x, z) { put(x, 0.03, z, rand(-0.2, 0.2), rand(0, 6), rand(-0.2, 0.2)); tube(function(t) { return [(t - 0.5) * 0.52, 0.03 * Math.sin(t * 3), 0.05 * Math.sin(t * 4)]; }, [0.04, 0.012], 6, 5, hex("#3f7d2e"), 20); }); mat = null;
    });
    group("beef_a", function() { // 무, 찢은 양지, 콩나물, 큰 대파
        spread(10, 0.9, function(x, z, r, i) { put(x, -0.01 + rand(0, 0.05), z, rand(-0.25, 0.25), rand(0, 6), rand(-0.25, 0.25)); chip(oval(0.24, 0.2, 5), 0.07, mix(hex("#f0b27a"), hex("#f5cb9a"), rand()), 20, null, 10, 18); });
        for (var i = 0; i < 26; i++) sprout(rand(-0.6, 0.6), rand(0.0, 0.08), rand(-0.6, 0.6), rand(0.6, 1.0), rand(0, 6), 0.05);
        spread(15, 0.72, function(x, z, r, i) { var l = rand(0.42, 0.7), k = rand(0, 6); put(x, 0.08 + (1 - r) * 0.13, z, rand(-0.3, 0.3), rand(0, 6), rand(-0.3, 0.3)); tube(function(t) { return [(t - 0.5) * l, 0.05 * Math.sin(t * 3 + k), 0.03 * Math.sin(t * 8 + k)]; }, function(t) { var w = 0.1 * Math.pow(Math.sin(0.25 + t * 2.7), 0.6); return [w * 1.25, w * 0.7]; }, 12, 9, function(u, v) { return mix(hex("#8a5136"), hex("#b07a57"), Math.sin(v * TAU * 3 + k) * 0.5 + 0.5); }, 13); }); mat = null;
    });
    group("beef_b", function() {
        spread(13, 0.85, function(x, z, r, i) { var l = rand(0.36, 0.52), green = i % 3; put(x, 0.1 + (1 - r) * 0.12, z, rand(-0.25, 0.25), rand(0, 6), rand(-0.2, 0.2)); tube(function(t) { return [(t - 0.5) * l, 0.02 * Math.sin(t * 3), 0]; }, function() { return [0.115, 0.05]; }, 6, 9, green ? mix(hex("#5f8a3e"), hex("#3f6c2c"), rand()) : hex("#dde3bd"), 20); }); mat = null;
        specks(40, 0.95, 0.05, function() { return hex(rand() > 0.5 ? "#a51d0b" : "#c93d17"); }, 0.014); rings(10, 0.4, 0.27);
    });
    group("sprout_a", function() { spill(0.55, 0.06, 120, [hex("#ebe3d3"), hex("#faf7ee")]); for (var i = 0; i < many(88); i++) { var a = rand(0, TAU), r = Math.sqrt(rand()) * 0.66; sprout(Math.cos(a) * r, 0.02 + 0.17 * (1 - r) * rand(0.2, 1.2), Math.sin(a) * r, rand(0.5, 0.92), rand(0, 6), rand(0.02, 0.1)); } });
    group("sprout_b", function() { // 달걀, 김, 고추
        put(0.1, 0.12, 0.08, 0, 0, 0); patch(function(u, v) { var a = v * TAU, r = u * 0.44 * (1 + 0.1 * Math.sin(a * 3) + 0.06 * Math.sin(a * 5 + 1)); return [Math.cos(a) * r, 0.09 * (1 - Math.pow(u, 3)), Math.sin(a) * r]; }, 10, 34, hex("#fdfcf6"), 3, true); orb(0.02, 0.09, 0, 0.205, 0.13, 0.205, 14, 22, hex("#f4a51e"), 3);
        for (var i = 0; i < 26; i++) { put(-0.5 + rand(-0.26, 0.26), 0.2 + rand(0, 0.08), 0.18 + rand(-0.26, 0.26), rand(-0.6, 0.6), rand(0, 6), rand(-0.6, 0.6)); tube(function(t) { return [(t - 0.5) * 0.4, 0.03 * Math.sin(t * 4), 0]; }, [0.03, 0.006], 5, 5, hex("#1d2a20"), 0); } mat = null;
        [[0.5, -0.42], [0.66, -0.12], [-0.12, -0.62], [0.3, 0.68], [-0.3, 0.62]].forEach(function(p, i) { put(p[0], 0.13, p[1], 0.3, i, 0.2); turn([[0.05, 0], [0.095, 0], [0.1, 0.03], [0.095, 0.05], [0.05, 0.05]], 14, hex(i % 2 ? "#d8301a" : "#3f8a30"), 20); }); mat = null; rings(22, 0.8, 0.12);
    });
    // 칼국수. 국물 높이가 0 이고 반지름은 1.6
    group("noodles", function() { strands(92, 1.5, -0.13, 0.47, 0.062); });
    group("clam_a", function() { [[0.62, 0.42, 0.4], [0.3, 0.72, 1.0], [-0.62, 0.62, 2.5], [1.05, 0.02, -0.4], [0.2, 0.12, 2.0], [-0.24, 0.0, 0.6], [0.78, -0.52, -1.2], [-1.05, 0.05, 3.6], [0.12, -0.5, 3.0], [-0.55, -0.42, 4.2], [0.36, -0.98, -2.2], [-0.42, -0.98, 3.3], [-1.0, -0.5, 4.0]].forEach(function(p) { clam(p[0], 0.3 - 0.13 * Math.hypot(p[0], p[1]) + 0.04, p[1], p[2], rand(0.75, 1.05), rand(0.56, 0.68)); }); });
    group("clam_b", function() { var y = hill(0.24, 1.6); julienne(26, 1.25, y, [ZUC, ZUC, CAR]); rings(34, 1.2, y); specks(26, 1.3, y, hex("#2e2a26"), 0.011); });
    group("sesame_a", function() { // 들깨: 느타리버섯과 감자
        spread(9, 1.1, function(x, z, r, i) { put(x, 0.2 * (1 - r) + 0.05, z, rand(-0.3, 0.3), rand(0, 6), rand(-0.2, 0.2)); var l = rand(0.4, 0.6); tube(function(t) { return [(t - 0.5) * l, 0.04 * Math.sin(t * 3), 0]; }, function(t) { return t > 0.62 ? [0.07 + (t - 0.62) * 0.5, 0.05] : [0.07, 0.055]; }, 10, 9, function(u) { return u > 0.7 ? hex("#8d7c6a") : hex("#e3d8c4"); }, 13); }); mat = null;
        [[0.8, 0.55], [-0.75, 0.62], [-0.55, -0.8]].forEach(function(p) { put(p[0], 0.04, p[1], 0.2, p[0] * 4, 0.15); chip(oval(0.33, 0.27, 2.6), 0.13, hex("#efd890"), 20, null, 10, 22); }); mat = null;
    });
    group("sesame_b", function() { var y = function(x, z) { return 0.27 + 0.22 * Math.exp(-(x * x + z * z) / 0.1); }; patch(function(u, v) { var a = v * TAU, r = u * 0.5 * (1 + 0.08 * Math.sin(a * 5) + 0.05 * Math.sin(a * 9)), x = Math.cos(a) * r, z = Math.sin(a) * r; return [x, y(x, z) - 0.05 * u * u, z]; }, 14, 44, hex("#a68c70"), 0, true); specks(200, 0.5, function(x, z) { return y(x, z) + 0.004; }, function() { return hex(["#8a7058", "#c0a88a", "#5f4c3c"][Math.floor(rand(0, 2.99))]); }, 0.013); rings(20, 1.1, 0.18); julienne(12, 1.3, 0.12, [ZUC, CAR]); });
    group("jang_a", function() { // 장칼국수: 풀어 넣은 달걀, 감자, 호박
        spread(13, 1.2, function(x, z, r, i) { put(x, 0.2 * (1 - r) + 0.08, z, rand(-0.2, 0.2), rand(0, 6), rand(-0.2, 0.2)); var k = rand(0, 6); chip(function(a) { return 0.3 * (1 + 0.24 * Math.sin(a * 2 + k) + 0.14 * Math.sin(a * 5 + k)); }, 0.035, mix(hex("#f8dc84"), hex("#fbf0cf"), rand()), 20, function(x, z) { return 0.05 * Math.sin(x * 12 + k) * Math.cos(z * 9); }, 10, 22); });
        [[0.85, 0.5], [-0.85, 0.5], [-0.2, -0.95]].forEach(function(p) { put(p[0], 0.05, p[1], 0.2, p[0] * 4, 0.15); chip(oval(0.33, 0.27, 2.6), 0.13, hex("#eebc62"), 20, null, 10, 22); }); mat = null;
    });
    group("jang_b", function() { for (var i = 0; i < 60; i++) { put(rand(-0.34, 0.34), 0.26 + rand(0, 0.14), rand(-0.34, 0.34), rand(-0.7, 0.7), rand(0, 6), rand(-0.7, 0.7)); tube(function(t) { return [(t - 0.5) * 0.46, 0.03 * Math.sin(t * 4), 0]; }, [0.032, 0.007], 5, 5, hex("#18241c"), 0); } mat = null; specks(70, 0.95, function(x, z) { return 0.22 * (1 - Math.hypot(x, z) / 1.6) + 0.06; }, hex("#f3dfae"), 0.018); rings(26, 1.2, 0.17); julienne(14, 1.25, 0.14, [ZUC, ZUC, CAR]); });

    // 솥 속의 것. 국물 높이가 0, 반지름 2.9
    var bone = function(l, r) { tube(function(t) { return [(t - 0.5) * l, 0.05 * Math.sin(t * 3), 0]; }, function(t) { var k = Math.abs(t - 0.5) * 2, w = r * (1 + 0.95 * Math.pow(k, 5)) * (k > 0.97 ? 0.75 : 1); return [w, w * 0.92]; }, 26, 16, function(u, v) { return mix(hex("#efe2cd"), hex("#d9b99a"), Math.pow(Math.abs(u - 0.5) * 2, 3) * (0.5 + 0.5 * Math.sin(v * 12))); }, 13); [-1, 1].forEach(function(s) { orb(s * l * 0.5, 0.02, r * 0.75, r * 0.75, r * 0.8, r * 0.8, 9, 12, hex("#ecdcc4"), 13); orb(s * l * 0.5, 0.02, -r * 0.75, r * 0.75, r * 0.8, r * 0.8, 9, 12, hex("#ecdcc4"), 13); }); };
    group("in_pork", function() { [[-0.9, 0.7, 0.4, 0.1], [0.8, 0.9, -0.7, -0.08], [0.5, -0.9, 0.2, 0.12], [-1.1, -0.7, 1.3, -0.1], [0.1, 0.1, 2.0, 0.16]].forEach(function(p) { put(p[0], -0.1, p[1], 0, p[2], p[3]); bone(2.2, 0.27); }); put(1.65, 0.0, 0.1, 0.1, 0.8, 0.1); patch(function(u, v) { var a = u * Math.PI, b = v * TAU, k = function(x) { return Math.sign(x) * Math.pow(Math.abs(x), 0.62); }; return [k(Math.sin(a)) * k(Math.cos(b)) * 0.95, k(Math.cos(a)) * 0.36, k(Math.sin(a)) * k(Math.sin(b)) * 0.6]; }, 20, 34, function(u, v) { return mix(hex("#b99a83"), hex("#dfcdb6"), 0.5 + 0.5 * Math.sin(u * 14 + v * 6)); }, 13); mat = null; rings(12, 2.3, 0.02, 1.7); });
    group("in_beef", function() {
        spread(9, 2.2, function(x, z, r, i) { put(x, -0.04, z, rand(-0.2, 0.2), rand(0, 6), rand(-0.2, 0.2)); chip(oval(0.62, 0.52, 4), 0.2, hex("#f1bd86"), 20, null, 10, 24); });
        [[-0.7, 0.9, 0.3], [1.1, -0.6, 2.2]].forEach(function(p) { put(p[0], 0.0, p[1], 0.1, p[2], 0.05); patch(function(u, v) { var a = u * Math.PI, b = v * TAU, k = function(x) { return Math.sign(x) * Math.pow(Math.abs(x), 0.66); }; return [k(Math.sin(a)) * k(Math.cos(b)) * 0.95, k(Math.cos(a)) * 0.34, k(Math.sin(a)) * k(Math.sin(b)) * 0.62]; }, 20, 34, function(u, v) { return mix(hex("#8a4f35"), hex("#a8694a"), 0.5 + 0.5 * Math.sin(u * 16 + v * 9)); }, 13); });
        spread(15, 2.4, function(x, z, r, i) { var l = rand(0.9, 1.4); put(x, 0.03, z, 0, rand(0, 6), rand(-0.08, 0.08)); tube(function(t) { return [(t - 0.5) * l, 0.03 * Math.sin(t * 3), 0.05 * Math.sin(t * 5)]; }, [0.15, 0.08], 9, 9, i % 3 ? hex("#5f9640") : hex("#e3ebc2"), 20); }); mat = null; specks(80, 2.7, 0.01, hex("#a51d0b"), 0.022);
    });
    group("in_sprout", function() { for (var i = 0; i < many(112); i++) { var a = rand(0, TAU), r = Math.sqrt(rand()) * 2.35; sprout(Math.cos(a) * r, rand(-0.05, 0.09), Math.sin(a) * r, rand(1.0, 1.7), rand(0, 6), rand(0.02, 0.14)); } [[1.3, 0.9, 0.4], [-1.2, -0.8, 1.9]].forEach(function(p) { put(p[0], 0.04, p[1], 0, p[2], 0.05); chip(oval(0.85, 0.5, 5), 0.05, hex("#2c3a22"), 20, function(x, z) { return 0.07 * Math.sin(x * 4) * Math.cos(z * 5); }, 10, 26); }); mat = null; rings(20, 2.2, 0.05, 1.5); });
    group("in_noodle", function() { strands(small ? 80 : 74, 2.45, -0.22, 0.42, 0.075); });
    group("in_clam", function() { [[1.5, 0.9, 0.4], [-1.6, 0.7, 2.4], [0.4, 1.8, 1.3], [-0.6, -1.7, 3.4], [1.8, -0.9, -0.6], [-1.9, -0.7, 3.9], [0.2, 0.2, 1.8], [0.9, -1.8, -1.4], [-0.9, 1.7, 1.7]].forEach(function(p) { clam(p[0], 0.12, p[1], p[2], rand(0.7, 1), rand(0.72, 0.85)); }); rings(20, 2.3, 0.1, 1.4); });
    group("in_sesame", function() { spread(16, 2.2, function(x, z) { put(x, 0.1, z, rand(-0.2, 0.2), rand(0, 6), rand(-0.2, 0.2)); chip(oval(0.42, 0.34, 2.6), 0.15, hex("#efd890"), 20, null, 10, 22); }); mat = null; rings(18, 2.3, 0.1, 1.4); specks(150, 2.6, 0.03, hex("#8a7058"), 0.02); });
    group("in_jang", function() { spread(12, 2.2, function(x, z) { put(x, 0.1, z, rand(-0.2, 0.2), rand(0, 6), rand(-0.2, 0.2)); chip(oval(0.42, 0.34, 2.6), 0.15, hex("#eebc62"), 20, null, 10, 22); }); mat = null; julienne(30, 2.2, 0.08, [ZUC, ZUC, CAR]); rings(18, 2.3, 0.1, 1.4); });

    // ------------------------------------------------------------------ 곁들임. 셋 다 지름 24센티 안
    var brick = function(w, h, d, r, color, m) { patch(function(u, v) { var a = u * Math.PI, b = v * TAU, n = [Math.sin(a) * Math.cos(b), Math.cos(a), Math.sin(a) * Math.sin(b)], k = Math.max(Math.abs(n[0]), Math.abs(n[1]), Math.abs(n[2])), H = [w / 2, h / 2, d / 2]; return n.map(function(c, i) { var e = H[i] - r; return Math.max(-e, Math.min(e, c / k * H[i])) + c * r; }); }, 12, 16, color, m); };
    group("kkak", function() { // 깍두기
        dish(1.1, 0.4, WHITE); [[17, 0.68, 0.24], [12, 0.52, 0.44], [6, 0.28, 0.64]].forEach(function(l, k) { for (var i = 0; i < l[0]; i++) { var a = i * 2.4 + k, r = Math.sqrt((i + 0.5) / l[0]) * l[1]; put(Math.sin(a) * r, l[2], Math.cos(a) * r, rand(-0.5, 0.5), rand(0, 3), rand(-0.5, 0.5)); brick(rand(0.24, 0.3), 0.25, rand(0.24, 0.3), 0.03, mix(hex("#e2562a"), hex("#ef8450"), rand()), 14); } }); mat = null;
        specks(60, 0.7, function(x, z) { return 0.78 - Math.hypot(x, z) * 0.5; }, function() { return hex(rand() > 0.35 ? "#b0260d" : "#4f8f36"); }, 0.02); rings(6, 0.5, 0.72);
    });
    group("kimchi", function() { // 겉절이: 배춧잎을 길게 찢어 담는다
        dish(1.25, 0.34, WHITE);
        for (var i = 0; i < 20; i++) (function(i) { var k = rand(0, 9), a = i * 2.4, r = 0.46 * Math.sqrt(i / 20), l = rand(1.0, 1.4); put(Math.cos(a) * r, 0.2 + i * 0.022, Math.sin(a) * r, rand(-0.16, 0.16), a + rand(0.4, 1.4), rand(-0.16, 0.16));
            patch(function(u, v) { var x = (u - 0.5) * l, w = 0.24 + 0.26 * Math.pow(u, 1.4), f = u * u; return [x, 0.12 * Math.cos((v - 0.5) * 2.6) + 0.06 * f * Math.sin(v * 14 + k) + 0.07 * Math.sin(u * 4 + k) - 0.16 * Math.abs(x) * Math.abs(x), (v - 0.5) * w + 0.04 * f * Math.sin(u * 15 + k)]; }, 18, 12, function(u, v) { var t = clamp((u - 0.05) * 1.9 + 0.18 * Math.sin(v * 9 + k), 0, 1), c = mix(hex("#f8ecc9"), hex("#e2562a"), t * 0.85); c = mix(c, hex("#7f9a34"), clamp((u - 0.6) * 1.5, 0, 0.5) * (0.5 + 0.5 * Math.sin(v * 13 + k))); return mix(c, hex("#b32c10"), Math.pow(Math.max(0, Math.sin(u * 31 + v * 19 + k)), 3) * 0.7); }, 14); })(i); mat = null;
        specks(90, 0.75, function(x, z) { return 0.66 - Math.hypot(x, z) * 0.34; }, function() { return hex(rand() > 0.45 ? "#b0260d" : "#f6e4bb"); }, 0.02); rings(12, 0.6, 0.62);
    });
    group("suyuk", function() { // 수육: 길쭉한 접시에 비스듬히 포갠다
        chip(oval(1.62, 1.02, 3), 0.1, WHITE, 3, function(x, z) { var q = Math.pow(Math.abs(x) / 1.62, 3) + Math.pow(Math.abs(z) / 1.02, 3); return 0.16 * Math.pow(q, 1.6); }, 20, 60);
        for (var i = 0; i < 9; i++) { put(-1.0 + i * 0.25, 0.3, 0.16 + 0.03 * Math.sin(i * 2), 0, 1.5708 + rand(-0.06, 0.06), 0.6); chip(oval(0.5, 0.36, 3.4), 0.09, PORK, 13.3, function(x, z) { return 0.03 * Math.sin(x * 6 + i); }, 10, 34, function(x, z) { return [z + i, x, 0.5 - x]; }); } mat = null;
        for (i = 0; i < 26; i++) { put(rand(-0.9, 0.9), 0.18 + rand(0, 0.08), -0.62 + rand(-0.12, 0.12), rand(-0.3, 0.3), rand(-0.6, 0.6), rand(-0.3, 0.3)); tube(function(t) { return [(t - 0.5) * 0.7, 0.04 * Math.sin(t * 3), 0.05 * Math.sin(t * 4)]; }, [0.045, 0.012], 6, 5, hex("#3f7d2e"), 20); } mat = null;
    });
    group("jeot", function() { dish(0.62, 0.26, WHITE); patch(function(u, v) { return [Math.cos(v * TAU) * u * 0.5, 0.17, Math.sin(v * TAU) * u * 0.5]; }, 4, 36, hex("#e9b9a2"), 3, true); for (var i = 0; i < 30; i++) { var a = i * 2.4, r = 0.4 * Math.sqrt(i / 30); put(Math.cos(a) * r, 0.2 + (1 - r / 0.4) * 0.06, Math.sin(a) * r, rand(-0.3, 0.3), rand(0, 6), 0); tube(function(t) { var q = (t - 0.5) * 3.4; return [Math.cos(q) * 0.1, 0, Math.sin(q) * 0.1]; }, function(t) { var w = 0.034 * (1 - t * 0.6); return [w, w]; }, 10, 6, hex("#f2b7a4"), 12); } mat = null; });
    group("sauce", function() { dish(0.62, 0.26, WHITE); patch(function(u, v) { var a = v * TAU, r = u * 0.47; return [Math.cos(a) * r, 0.16 + 0.12 * (1 - u * u) + 0.015 * Math.sin(a * 6 + u * 8), Math.sin(a) * r]; }, 12, 40, hex("#b8240f"), 14, true); specks(14, 0.4, 0.27, hex("#f6e4bb"), 0.018); });
    group("spoon", function() { // 숟가락과 젓가락
        patch(function(u, v) { var a = v * TAU; return [Math.cos(a) * u * 0.24, 0.05 + 0.07 * u * u, -1.0 + Math.sin(a) * u * 0.33]; }, 8, 28, STEEL, 2); tube(function(t) { return [0, 0.11 + 0.05 * Math.sin(t * 3.1), -0.7 + t * 2.1]; }, function(t) { return [0.035 + 0.02 * t, 0.018]; }, 16, 8, STEEL, 2); [0.36, 0.5].forEach(function(x) { tube(function(t) { return [x + (x > 0.4 ? 0.02 : -0.01) * t, 0.05, -1.3 + t * 2.7]; }, function(t) { return [0.018 + 0.02 * t, 0.015 + 0.012 * t]; }, 6, 8, STEEL, 2); });
    });
    group("cup", function() { turn([[0, 0.02], [0.4, 0.02], [0.43, 0.05], [0.45, 0.95], [0.47, 0.98], [0.44, 0.98], [0.42, 0.93], [0.4, 0.1], [0, 0.08]], seg(44), STEEL, 2); patch(function(u, v) { return [Math.cos(v * TAU) * u * 0.42, 0.72, Math.sin(v * TAU) * u * 0.42]; }, 4, 36, hex("#c9a25a"), 3, true); });

    // ------------------------------------------------------------------ 도구
    group("ladle", function() { // 국자. 담기는 자리의 가운데가 0, 입 높이가 0
        var L = [], q; for (q = 0; q <= 9; q++) L.push([Math.sin(q / 9 * 1.5) * 0.65, -Math.cos(q / 9 * 1.5) * 0.52 + 0.03]); L.push([0.665, 0.0]); for (q = 9; q >= 0; q--) L.push([Math.sin(q / 9 * 1.5) * 0.62, -Math.cos(q / 9 * 1.5) * 0.48 + 0.03]); turn(L, seg(44), STEEL, 2);
        tube(function(t) { return [0.64 + 0.12 * Math.sin(t * 1.6) + t * 1.9, -0.02 + t * 5.6, 0]; }, function(t) { return [0.085, 0.035]; }, 22, 8, STEEL, 2);
    });
    group("stream", function() { patch(function(u, v) { var a = v * TAU, r = 0.1 - 0.045 * u + 0.02 * (1 - u) * Math.sin(a * 2); return [Math.cos(a) * r, -u, Math.sin(a) * r * 0.8]; }, 14, 14, ONE, 23); });
    group("pin", function() { turn([[0, -3.9], [0.16, -3.88], [0.2, -3.7], [0.23, -1], [0.235, 0], [0.23, 1], [0.2, 3.7], [0.16, 3.88], [0, 3.9]], 24, hex("#c79257"), 1); }); // 세로로 만들어 눕혀 쓴다
    group("knife", function() { // 날이 y 0, 앞이 -z
        var B = [[-2.3, 0.0, 0.62], [-1.9, 0, 0.98], [-1, 0, 1.06], [0.1, 0, 1.06], [0.55, 0, 1.02]]; for (var i = 0; i < 4; i++) { var a = B[i], b = B[i + 1]; [-1, 1].forEach(function(s) { var q = [[0, a[1], a[0]], [0, b[1], b[0]], [s * 0.028, b[2], b[0]], [0, a[1], a[0]], [s * 0.028, b[2], b[0]], [s * 0.028, a[2], a[0]]]; q.forEach(function(p) { push([p[0], p[1] + (p[2] < -2 ? 0.22 : 0) * (p[1] < 0.1 ? 1 : 0), p[2]], [s, 0.02, 0], STEEL, 2); }); }); }
        tube(function(t) { return [0, 0.84 + 0.02 * Math.sin(t * 5), 0.55 + t * 1.75]; }, function(t) { return [0.12 + 0.02 * Math.sin(t * 7), 0.19]; }, 16, 14, OAK, 1);
    });
    group("cloth", function() { patch(function(u, v) { var x = (u - 0.5) * 5.4, z = (v - 0.5) * 4.8, r = Math.hypot(x, z * 1.05), a = Math.atan2(z, x); var w = clamp((r - 1.5) / 0.7, 0, 1); return [x, 0.035 + 1.5 / (1 + Math.pow(r / 2.06, 7)) + w * (0.05 + 0.045 * Math.sin(a * 7 + r * 1.6) + 0.02 * Math.sin(a * 13)) * Math.exp(-Math.max(0, r - 2.4) * 1.6), z]; }, 56, 56, hex("#eef0ea"), 10, true); });
    // 썬 국수: 접은 반죽을 칼로 썬 것. 판 위의 자리 그대로 만든다
    group("slices", function() { for (var i = 0; i < 56; i++) { var x = 3.55 - i * 0.13, a = rand(-0.05, 0.05), o = rand(-0.05, 0.05); for (var l = 0; l < 6; l++) { put(x + rand(-0.012, 0.012), 0.03 + l * 0.056, -0.66 + o, 0, a, 0); box(0, 0, 0, 0.088, 0.048, 1.28 + rand(-0.04, 0.03), CREAM[(i + l) % 4], 11, [1, -1]); } } mat = null; });
    group("skein", function() { // 막대에 걸친 국수
        pipe([-2.5, 0, 0], [2.5, 0, 0], 0.09, 0.09, OAK, 1, 14); var n = many(74); for (var i = 0; i < n; i++) (function(i) { var x = (i / (n - 1) - 0.5) * 3.5 + rand(-0.03, 0.03), l = rand(2.2, 2.8), l2 = rand(2.1, 2.8), k = rand(0, 6); noodle(function(t) { var q = (t - 0.5) * 2, side = q < 0 ? 1 : -1, d = Math.abs(q), bend = d < 0.09; return bend ? [x, 0.12 * Math.cos(q / 0.09 * 1.5708) , side * 0.12 * Math.sin(d / 0.09 * 1.5708)] : [x + 0.05 * Math.sin(d * 5 + k) * d, -(d - 0.09) / 0.91 * (side > 0 ? l : l2), side * (0.12 + 0.05 * Math.sin(d * 4 + k))]; }, 0.058, seg(44), CREAM[i % 4]); })(i);
    });

    // ------------------------------------------------------------------ 움직이는 반죽: 고리 DN 개를 돌려 만들고, 밀면 납작해지고, 세 번 접는다
    var DN = 34, DA = small ? 60 : 96, soft = new Float32Array((DN + 1) * (DA + 1) * FLOATS), rib = (function() { var l = [], i, j; for (i = 0; i < DN; i++) for (j = 0; j < DA; j++) { var a = i * (DA + 1) + j, b = a + DA + 1; l.push(a, b, b + 1, a, b + 1, a + 1); } var o = gl.createBuffer(); gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, o); gl.bufferData(gl.ELEMENT_ARRAY_BUFFER, new Uint16Array(l), gl.STATIC_DRAW); groups.dough = {buffer: gl.createBuffer(), count: l.length, rib: o}; return o; })();
    var knead = function(o) { // o: R 반지름, h 두께, flat 0 덩이 ~ 1 판, lump 울퉁불퉁, turn 도는 각, folds [세 번 접은 각]
        var P = [], i, j, k = 0, C = hex("#ebe4d4"), H = o.h, F = o.folds || [0, 0, 0], AT = [[1.32, 1, H], [-1.32, -1, 2 * H], [0, 1, 3 * H]];
        for (i = 0; i <= DN; i++) {
            var s = i / DN, f = Math.PI * (0.5 - s), br = Math.cos(f), by = 0.5 + 0.5 * Math.sin(f), sr, sy, q; if (s < 0.46) { sr = s / 0.46 * 0.985; sy = 1; } else if (s < 0.54) { q = (s - 0.46) / 0.08 * Math.PI; sr = 0.985 + 0.015 * Math.sin(q); sy = 0.5 + 0.5 * Math.cos(q); } else { sr = (1 - (s - 0.54) / 0.46) * 0.985; sy = 0; }
            var rr = br + (sr - br) * o.flat, yy = by + (sy - by) * o.flat;
            for (j = 0; j <= DA; j++) {
                var a = j / DA * TAU, e = 1 + o.lump * (0.13 * Math.sin(a * 2 + o.turn) + 0.07 * Math.sin(a * 3 - o.turn * 1.7) + 0.05 * Math.sin(a * 5 + yy * 6 + o.turn)) + 0.012 * Math.sin(a * 7) + 0.01 * Math.sin(a * 11 + 1), r = o.R * rr * e, p = [Math.cos(a) * r, H * yy * (1 + o.lump * 0.16 * Math.sin(a * 2 - o.turn + rr * 2) * (1 - o.flat)), Math.sin(a) * r * (o.oval || 1)];
                for (var m = 0; m < 3; m++) if (F[m] > 0) { var c = AT[m], dz = (p[2] - c[0]) * c[1]; if (dz > 0) { var dy = p[1] - c[2], cs = Math.cos(F[m]), sn = Math.sin(F[m]); p[2] = c[0] + c[1] * (dz * cs - dy * sn); p[1] = c[2] + dz * sn + dy * cs; } }
                P.push(p);
            }
        }
        for (i = 0; i <= DN; i++) for (j = 0; j <= DA; j++) {
            var n0 = i * (DA + 1) + j, A0 = P[Math.max(0, i - 1) * (DA + 1) + j], A1 = P[Math.min(DN, i + 1) * (DA + 1) + j], B0 = P[i * (DA + 1) + (j ? j - 1 : DA - 1)], B1 = P[i * (DA + 1) + (j < DA ? j + 1 : 1)], v = P[n0], n = i === 0 || i === DN ? [0, i ? -1 : 1, 0] : norm(cross(sub(B1, B0), sub(A1, A0)));
            if ((i === 0 || i === DN) && F[2] > 1.5) n = [0, 1, 0];
            soft[k++] = v[0]; soft[k++] = v[1]; soft[k++] = v[2]; soft[k++] = n[0]; soft[k++] = n[1]; soft[k++] = n[2]; soft[k++] = C[0]; soft[k++] = C[1]; soft[k++] = C[2]; soft[k++] = 11; soft[k++] = v[0]; soft[k++] = v[2]; soft[k++] = o.lump;
        }
        gl.bindBuffer(gl.ARRAY_BUFFER, groups.dough.buffer); gl.bufferData(gl.ARRAY_BUFFER, soft, gl.DYNAMIC_DRAW);
    };
    knead({R: 1.6, h: 1.3, flat: 0, lump: 1, turn: 0});

    // ------------------------------------------------------------------ 셰이더
    var NOISE = "float hash(vec2 p) { p = fract(p * vec2(123.34, 456.21)); p += dot(p, p + 45.32); return fract(p.x * p.y); } float noise(vec2 p) { vec2 i = floor(p), f = fract(p); f = f * f * (3.0 - 2.0 * f); return mix(mix(hash(i), hash(i + vec2(1, 0)), f.x), mix(hash(i + vec2(0, 1)), hash(i + vec2(1, 1)), f.x), f.y); } float fbm(vec2 p) { return noise(p) * 0.52 + noise(p * 2.1 + 3.7) * 0.27 + noise(p * 4.3 + 9.1) * 0.14 + noise(p * 8.9 + 1.3) * 0.07; }";
    var VIEW = "precision highp float; attribute vec3 p, n, c; attribute vec4 m; uniform mat4 cam, model, lamp; varying vec3 w, wn, cc; varying vec4 mm, sp; void main() { cc = c; mm = m; vec4 a = model * vec4(p, 1.0); w = a.xyz; wn = mat3(model) * n; sp = lamp * a; gl_Position = cam * a; }";
    var CAST = "precision highp float; attribute vec3 p, n, c; attribute vec4 m; uniform mat4 lamp, model; varying float d; varying float wx; void main() { vec4 q = model * vec4(p, 1.0), a = lamp * q; wx = q.x; d = a.z * 0.5 + 0.5; gl_Position = a; }";
    var DEEP = "precision highp float; varying float d; varying float wx; uniform vec2 cut; void main() { if ((wx - cut.x) * cut.y > 0.0) discard; vec4 v = fract(d * vec4(1.0, 255.0, 65025.0, 16581375.0)); gl_FragColor = v - v.yzww * vec4(1.0 / 255.0, 1.0 / 255.0, 1.0 / 255.0, 0.0); }";
    // 햇빛은 창틀을 지나 들어온다. 창의 무늬는 해 쪽에서 본 자리(sp)에 있어 벽과 상에 비스듬히 떨어진다
    var PANE = "uniform vec4 pane; float bar(float x, float w, float s) { return smoothstep(w - s, w + s, abs(x)); } float window(vec3 w, vec3 sun, float open) { vec3 a = normalize(vec3(sun.z, 0.0, -sun.x)), b = cross(sun, a); vec2 q = vec2(dot(w, a) + pane.x, dot(w, b) + pane.y); q = vec2(mod(q.x + 7.0, 14.0) - 7.0, mod(q.y + 9.0, 18.0) - 9.0); float s = 0.42; return mix(smoothstep(6.62 + s, 6.62 - s, abs(q.x)) * smoothstep(8.5 + s, 8.5 - s, abs(q.y)) * mix(0.3, 1.0, bar(q.x, 0.1, s) * bar(q.y, 0.1, s)), 1.0, open); }";
    var PAINT = "precision highp float; varying vec3 w, wn, cc; varying vec4 mm, sp; uniform sampler2D map, ink; uniform float time, open, fire, boil, oil, clear, rad, seed; uniform vec2 cut; uniform vec3 eye, sun, sunC, amb, low, wallC, skyC, stripC, lampC, tint, soupA, soupB; uniform vec4 feet[8]; " + NOISE + PANE +
        "float shade() { vec3 q = sp.xyz * 0.5 + 0.5; if (q.x < 0.01 || q.x > 0.99 || q.y < 0.01 || q.y > 0.99 || q.z > 0.99) return 1.0; float a = hash(gl_FragCoord.xy * 0.37) * 6.283, s = 0.0; mat2 r = mat2(cos(a), sin(a), -sin(a), cos(a)); for (int i = 0; i < 9; i++) { float k = float(i), g = k * 2.4; vec2 o = r * vec2(cos(g), sin(g)) * sqrt((k + 0.5) / 9.0) * 0.0075; s += step(q.z - 0.0026, dot(texture2D(map, q.xy + o), vec4(1.0, 1.0 / 255.0, 1.0 / 65025.0, 1.0 / 16581375.0))); } return s / 9.0; }" +
        // 매끈한 것에 비치는 방: 벽, 해 쪽의 창, 위쪽에 길게 달린 등
        "vec3 room(vec3 r, float s) { float k = s * 0.5; vec3 c = mix(low * 0.7, wallC * 0.62, smoothstep(-0.35, 0.25, r.y)); c = mix(c, amb * 0.85, smoothstep(0.4, 0.95, r.y)); vec3 a = normalize(vec3(sun.z, 0.0, -sun.x)); if (dot(r, vec3(sun.x, 0.0, sun.z)) > 0.0) { vec2 q = vec2(dot(r, a), r.y - 0.5); c += skyC * smoothstep(0.34 + k, 0.34 - k, abs(q.x)) * smoothstep(0.3 + k, 0.3 - k, abs(q.y)) * mix(1.0, bar(q.x, 0.02, 0.012), step(s, 0.3)); } if (r.z < -0.05) { vec2 q = r.xy / -r.z - vec2(0.0, 0.92); c += stripC * smoothstep(1.3 + k, 1.3 - k, abs(q.x)) * smoothstep(0.17 + k, 0.17 - k, abs(q.y)); } return c; }" +
        "vec2 jit(vec2 id) { return vec2(hash(id + 1.7), hash(id + 9.2)) - 0.5; }" +
        "void main() { if ((w.x - cut.x) * cut.y > 0.0) discard; vec3 ray = normalize(w - eye), v = -ray, n = normalize(wn); if (dot(n, v) < 0.0) n = -n; vec3 a = cc * tint; float gloss = 0.0, blur = 0.3, metal = 0.0, wrap = 0.0, shine = 0.0, thru = 0.0, alpha = 1.0, m = mm.x;" +
        " if (m > 20.5 && m < 21.5) {" + // 국물
        "  vec2 l = mm.yz, q = l * rad + seed; float r = length(l), t = time; vec2 dn = vec2(noise(q * 2.2 + t * 0.5), noise(q.yx * 2.2 - t * 0.45)) - 0.5; dn *= 0.05 + boil * 0.32; float swirl = fbm(q * 0.9 + vec2(t * 0.05, -t * 0.04) + 2.0 * noise(q * 0.4 + t * 0.06)); a = soupA * (0.86 + 0.26 * swirl); float dome = 0.0, rimb = 0.0;" +
        "  if (boil > 0.02) for (int i = 0; i < 3; i++) { float k = float(i), sc = 1.15 + k * 0.95; vec2 g = q * sc + k * 7.3 + vec2(t * 0.06, t * 0.03 * k), id = floor(g); float ph = fract(t * (0.55 + 0.35 * hash(id + k)) + hash(id + 4.0)), on = step(1.0 - boil * 0.9 * smoothstep(1.02, 0.4, r), hash(id + floor(t * (0.55 + 0.35 * hash(id + k)) + hash(id + 4.0)) * 0.37)); vec2 f = fract(g) - 0.5 - jit(id) * 0.42; float R = 0.27 * sqrt(ph) * on, d = length(f); if (d < R) { float z = d / R; dn += f / max(R, 0.01) * 0.75 * z; dome = max(dome, 1.0 - z * z); rimb = max(rimb, smoothstep(0.72, 1.0, z)); } }" +
        "  float drop = 0.0, edge = 0.0; for (int i = 0; i < 2; i++) { float k = float(i), sc = 2.1 + k * 2.6; vec2 g = q * sc + k * 3.1 + vec2(sin(t * 0.11 + k), cos(t * 0.13)) * 0.6, id = floor(g), f = fract(g) - 0.5 - jit(id) * 0.5; float R = (0.09 + 0.17 * hash(id + 6.0)) * step(1.0 - oil, hash(id + 2.2)), d = length(f); if (d < R) { drop = 1.0; edge = max(edge, smoothstep(0.7, 1.0, d / R)); dn += f / max(R, 0.01) * 0.09; } }" +
        "  a = mix(a, soupB, drop * 0.55); a *= 1.0 - 0.22 * edge; a = mix(a, a * 1.18 + 0.05, dome * 0.7); a = mix(a, a * 1.25 + 0.08, rimb * 0.5 * boil); float foam = smoothstep(0.55, 0.8, fbm(q * 3.0 - t * 0.12)) * smoothstep(0.62, 0.98, r) * boil; a = mix(a, vec3(0.93, 0.9, 0.84) * (0.6 + 0.4 * soupA), foam * 0.55); a *= 1.0 - 0.3 * smoothstep(0.93, 1.0, r);" +
        "  n = normalize(vec3(-dn.x, 1.0, -dn.y)); if (r > 0.94) n = normalize(n + vec3(-l.x, 0.0, -l.y) * (r - 0.94) * 6.0); gloss = 1.0; blur = 0.1; wrap = 0.25; alpha = mix(clear, 1.0, max(max(foam, drop * 0.5), max(dome, rimb) * 0.6)); }" +
        " else if (m > 22.5) { a = soupA; gloss = 0.9; blur = 0.15; wrap = 0.4; n = normalize(n + vec3(noise(vec2(w.y * 5.0 + time * 9.0, w.x * 9.0)) - 0.5, 0.0, 0.0) * 0.5); }" +
        " else if (m > 21.5) { a *= 0.8 + 0.4 * fbm(vec2(atan(wn.x, wn.z) * 3.0, w.y * 9.0)); gloss = 0.75; blur = 0.3; }" + // 뚝배기
        " else if (m > 19.5) { gloss = 0.5; blur = 0.35; wrap = 0.35; thru = 0.25; a *= 0.9 + 0.2 * noise(w.xz * 13.0); }" + // 채소
        " else if (m > 18.5) { }" +
        " else if (m > 17.5) { a = texture2D(ink, mm.yz).rgb; a *= a; gloss = 0.35; blur = 0.4; }" +
        " else if (m > 16.5) { a *= 1.0; }" +
        " else if (m > 15.5) { float g = sin(mm.y * 62.0); a *= 0.9 + 0.14 * g; n = normalize(n + n.yzx * 0.16 * cos(mm.y * 62.0)); gloss = 0.4; blur = 0.4; }" + // 조개껍데기
        " else if (m > 14.5) { float sp1 = hash(floor(w.xz * 13.0)); a *= 0.985 + 0.03 * step(0.82, sp1) - 0.05 * step(0.93, sp1); gloss = 0.5; blur = 0.35; }" + // 상판
        " else if (m > 13.5) { float s = noise(w.xz * 34.0 + w.y * 21.0); a = mix(a, vec3(0.35, 0.025, 0.004), smoothstep(0.72, 0.86, s) * 0.8); n = normalize(n + (vec3(noise(w.xz * 21.0), noise(w.zy * 21.0 + 4.0), noise(w.yx * 21.0 + 8.0)) - 0.5) * 0.35); gloss = 0.8; blur = 0.25; wrap = 0.2; thru = 0.12; }" + // 양념
        " else if (m > 12.5) { float f = noise(vec2(mm.y * 34.0, mm.z * 7.0)) * 0.6 + noise(vec2(mm.y * 90.0, mm.z * 11.0)) * 0.4; if (m > 13.15) { float t = mm.w + 0.09 * (noise(vec2(mm.y * 4.0, 1.7)) - 0.5) + 0.05 * (noise(vec2(mm.y * 13.0, 5.1)) - 0.5); vec3 fat = vec3(0.86, 0.79, 0.67), lean = mix(vec3(0.47, 0.31, 0.23), vec3(0.58, 0.41, 0.31), noise(vec2(mm.y * 5.0, t * 9.0))); a = mix(vec3(0.6, 0.38, 0.22), fat, smoothstep(0.05, 0.1, t)); a = mix(a, lean, smoothstep(0.27, 0.31, t) * (1.0 - smoothstep(0.54, 0.58, t))); a = mix(a, lean * 0.96, smoothstep(0.7, 0.74, t)); a = mix(a, fat, 0.5 * smoothstep(0.66, 0.8, noise(vec2(mm.y * 9.0, t * 24.0))) * smoothstep(0.27, 0.31, t)); } a *= 0.86 + 0.26 * f; n = normalize(n + vec3(f - 0.5, 0.0, 0.0) * 0.2); gloss = 0.42; blur = 0.4; wrap = 0.25; }" + // 고기
        " else if (m > 11.5) { gloss = 0.45; blur = 0.35; wrap = 0.45; thru = 0.12; }" + // 면
        " else if (m > 10.5) { float f = fbm(mm.yz * 2.6); a *= 0.95 + 0.08 * f; a = mix(a, vec3(0.93, 0.92, 0.88), smoothstep(0.5, 0.75, fbm(mm.yz * 5.0 + 3.0)) * 0.6); wrap = 0.4; gloss = 0.08; blur = 0.8; }" + // 반죽
        " else if (m > 9.5) { a *= 0.94 + 0.06 * sin(w.x * 70.0) * sin(w.z * 70.0); wrap = 0.2; }" +
        " else if (m > 8.5) { float y = mm.z, x = mm.y, s = time * 1.9 + mm.w * 4.0; float f = fbm(vec2(x * 1.7 + mm.w, y * 2.3 - s)) * 0.6 + fbm(vec2(x * 4.0, y * 5.0 - s * 1.8)) * 0.4; float h = smoothstep(0.3, 0.75, f + 0.34 * (1.0 - y) - 0.12 - 0.25 * x * x); vec3 c = mix(vec3(0.05, 0.018, 0.012), vec3(1.0, 0.2, 0.02), h); c = mix(c, vec3(1.0, 0.68, 0.22), h * h * h); c += vec3(0.75, 0.16, 0.02) * smoothstep(0.34, 0.0, y) * (0.6 + 0.4 * noise(vec2(x * 5.0, time * 0.7))); gl_FragColor = vec4(pow(min(c * mix(0.35, 1.0, fire), 1.0), vec3(1.0 / 2.2)), 1.0); return; }" + // 아궁이
        " else if (m > 7.5) { float g = noise(w.xz * 9.0 + w.y * 7.0); a *= 0.75 + 0.5 * g; n = normalize(n + (vec3(g, noise(w.zx * 9.0), noise(w.yz * 9.0)) - 0.5) * 0.16); gloss = 0.55; blur = 0.55; metal = 0.12; }" + // 무쇠
        " else if (m > 6.5) { shine = 1.0; }" +
        " else if (m > 5.5) { vec2 q = w.xz / 3.0, f = fract(q); a *= (0.92 + 0.08 * hash(floor(q))) * (0.94 + 0.08 * fbm(w.xz * 1.7)) * mix(0.8, 1.0, smoothstep(0.0, 0.03, f.x) * smoothstep(0.0, 0.03, f.y)); gloss = 0.25; blur = 0.6; }" +
        " else if (m > 4.5) { vec2 q = abs(n.z) > 0.5 ? w.xy : abs(n.y) > 0.5 ? w.xz : w.zy; q = q + 0.5; vec2 id = floor(q), f = fract(q); vec2 e = min(f, 1.0 - f); float j = smoothstep(0.012, 0.05, min(e.x, e.y)); a *= 0.955 + 0.045 * hash(id); a = mix(vec3(0.56, 0.6, 0.59) * tint, a, j); vec2 b = (smoothstep(0.1, 0.0, f) - smoothstep(0.9, 1.0, f)) * 0.35 + jit(id) * 0.03; vec3 t1 = abs(n.x) > 0.5 ? vec3(0, 0, 1) : vec3(1, 0, 0), t2 = abs(n.y) > 0.5 ? vec3(0, 0, 1) : vec3(0, 1, 0); n = normalize(n - (t1 * b.x + t2 * b.y) * j); gloss = 0.6 * j; blur = 0.28; }" + // 타일
        " else if (m > 2.5) { gloss = 0.6; blur = 0.28; } else if (m > 1.5) { metal = 0.62; blur = 0.5; a *= 0.95 + 0.06 * noise(vec2(w.x * 1.5, w.z * 60.0)); }" +
        " else if (m > 0.5) { vec2 q = abs(n.y) > 0.5 ? w.xz : w.xy; float gr = fbm(vec2(q.x * 0.6, q.y * 7.0) + 2.4 * noise(q * vec2(0.3, 1.1))); a *= 0.78 + 0.4 * gr; a *= 0.95 + 0.05 * sin(gr * 38.0); gloss = 0.14; blur = 0.8; if (m > 1.25) { float d = length((w.xz - vec2(18.0, 0.2)) * vec2(0.8, 1.05)), fl = smoothstep(0.42, 0.72, fbm(w.xz * 1.7) + 0.35 * smoothstep(4.4, 1.0, d) - 0.05) * smoothstep(5.0, 2.6, d); a = mix(a, vec3(0.9, 0.89, 0.85), fl * 0.86 * step(0.5, n.y)); } }" +
        " float nv = max(0.0, dot(n, v)), fr = 0.045 + 0.955 * pow(1.0 - nv, 5.0); vec3 r = reflect(ray, n);" +
        " float ao = 1.0; for (int i = 0; i < 8; i++) { vec4 q = feet[i]; if (q.w < 0.01) continue; float d = length(w.xz - q.xz), h = w.y - q.y; if (n.y > 0.5 && abs(h) < 0.12) ao *= 1.0 - 0.55 * exp(-max(0.0, d - q.w * 0.92) * 3.2 / q.w); }" +
        " ao *= mix(1.0, 0.72, smoothstep(-1.0, -5.0, w.z) * smoothstep(2.6, 0.0, w.y) * step(-0.05, w.y)); ao *= mix(1.0, 0.5, smoothstep(-0.8, -8.0, w.y) * (1.0 - open));" +
        " float nl = clamp((dot(n, sun) + wrap) / (1.0 + wrap), 0.0, 1.0), lit = nl > 0.0 ? window(w, sun, open) * mix(shade(), 1.0, 0.12 * wrap) : 0.0;" +
        " vec3 c = a * (mix(low, amb, 0.5 + 0.5 * dot(n, normalize(vec3(-0.15, 0.9, 0.42)))) * ao + sunC * (nl * lit + thru * lit * 0.6));" +
        // 솥 위와 상 위의 등
        " for (int i = 0; i < 5; i++) { vec3 lp = i == 0 ? vec3(-6.5, 10.6, 1.6) : i == 1 ? vec3(6.5, 10.6, 1.6) : i == 2 ? vec3(18.0, 10.6, 1.6) : i == 3 ? vec3(0.0, 10.6, 18.0) : vec3(22.0, 10.6, 18.0); vec3 L = lp - w; float d2 = dot(L, L); L /= sqrt(d2); vec3 k = lampC * (1.0 - open) * 90.0 / (d2 + 40.0) * mix(0.3, 1.14, smoothstep(0.55, 0.95, L.y)); c += a * k * clamp((dot(n, L) + wrap) / (1.0 + wrap), 0.0, 1.0) * ao; c += k * gloss * 0.9 * pow(max(0.0, dot(r, L)), mix(160.0, 14.0, blur)); }" +
        // 아궁이 불빛이 바닥에 번진다
        " if (w.z > 4.3) { for (int i = 0; i < 2; i++) { vec3 L = vec3(i == 0 ? -6.5 : 6.5, -6.2, 5.4) - w; float d2 = dot(L, L); c += a * vec3(1.0, 0.36, 0.08) * fire * (0.9 + 0.1 * sin(time * 7.0)) * 5.0 / (d2 + 4.0) * max(0.0, dot(n, normalize(L)) * 0.7 + 0.3); } }" +
        " vec3 e = room(r, blur); c = mix(c, a * e * 1.35 + c * 0.25, metal); c += e * gloss * fr * mix(0.6, 1.0, ao); if (nl > 0.0) c += sunC * lit * gloss * pow(max(0.0, dot(r, sun)), mix(220.0, 18.0, blur)) * mix(1.1, 0.16, blur);" +
        " c = mix(c, a * (0.35 + lampC * 1.6), shine); c = c / (1.0 + max(0.0, max(max(c.r, c.g), c.b) - 0.74) * 0.55); gl_FragColor = vec4(pow(min(c, 1.0), vec3(1.0 / 2.2)) + (hash(gl_FragCoord.xy * 0.13) - 0.5) / 190.0, alpha); }";
    // 김: 카메라를 보는 네모에 그린다
    var PUFF = "precision highp float; attribute vec3 p; uniform mat4 cam; uniform vec3 side, at; uniform vec2 size; varying vec2 q; void main() { q = p.xy; vec3 w = at + side * p.x * size.x + vec3(0.0, 1.0, 0.0) * p.y * size.y; gl_Position = cam * vec4(w, 1.0); }";
    var WISP = "precision highp float; varying vec2 q; uniform float time, seed, power; uniform vec3 color; " + NOISE + "void main() { float y = q.y, n = fbm(vec2(q.x * 1.5 + sin(y * 3.0 + time * 0.6 + seed) * 0.45 + seed, y * 1.7 - time * 0.42)), f = smoothstep(0.36, 0.88, n + 0.22 * (1.0 - y)) * smoothstep(1.0, 0.1, abs(q.x)) * smoothstep(0.0, 0.2, y) * smoothstep(1.0, 0.3, y); gl_FragColor = vec4(color, f * power); }";
    var make = function(vs, fs) {
        var pr = gl.createProgram(), u = {};
        [[gl.VERTEX_SHADER, vs], [gl.FRAGMENT_SHADER, fs]].forEach(function(row) { var s = gl.createShader(row[0]); gl.shaderSource(s, row[1]); gl.compileShader(s); if (!gl.getShaderParameter(s, gl.COMPILE_STATUS)) console.error(gl.getShaderInfoLog(s)); gl.attachShader(pr, s); });
        ["p", "n", "c", "m"].forEach(function(name, i) { gl.bindAttribLocation(pr, i, name); });
        gl.linkProgram(pr);
        for (var i = gl.getProgramParameter(pr, gl.ACTIVE_UNIFORMS) - 1; i >= 0; i--) { var name = gl.getActiveUniform(pr, i).name; u[name.replace("[0]", "")] = gl.getUniformLocation(pr, name); }
        return {pr: pr, u: u};
    };
    var A = make(VIEW, PAINT), B = make(CAST, DEEP), C = make(PUFF, WISP);
    var quad = gl.createBuffer(); gl.bindBuffer(gl.ARRAY_BUFFER, quad); gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, 0, 0, 1, 0, 0, 1, 1, 0, -1, 0, 0, 1, 1, 0, -1, 1, 0]), gl.STATIC_DRAW);
    var MAP = small ? 768 : 1280, tex = gl.createTexture(), depth = gl.createRenderbuffer(), frame = gl.createFramebuffer();
    gl.bindTexture(gl.TEXTURE_2D, tex); gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, MAP, MAP, 0, gl.RGBA, gl.UNSIGNED_BYTE, null); [[gl.TEXTURE_MIN_FILTER, gl.NEAREST], [gl.TEXTURE_MAG_FILTER, gl.NEAREST], [gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE], [gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE]].forEach(function(v) { gl.texParameteri(gl.TEXTURE_2D, v[0], v[1]); });
    gl.bindRenderbuffer(gl.RENDERBUFFER, depth); gl.renderbufferStorage(gl.RENDERBUFFER, gl.DEPTH_COMPONENT16, MAP, MAP); gl.bindFramebuffer(gl.FRAMEBUFFER, frame); gl.framebufferTexture2D(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0, gl.TEXTURE_2D, tex, 0); gl.framebufferRenderbuffer(gl.FRAMEBUFFER, gl.DEPTH_ATTACHMENT, gl.RENDERBUFFER, depth); gl.bindFramebuffer(gl.FRAMEBUFFER, null);
    // 벽에 붙은 차림표: 상품의 이름과 값을 그려 붙인다
    var ink = gl.createTexture(), paper = document.createElement("canvas"); paper.width = 1024; paper.height = 512;
    var signs = function(list, font) {
        var g = paper.getContext("2d"); g.fillStyle = "#f7f5ea"; g.fillRect(0, 0, 1024, 512); g.textAlign = "center"; g.textBaseline = "middle";
        for (var i = 0; i < 6; i++) { var row = list[i % Math.max(1, list.length)]; if (!row) continue; var x = (i + 0.5) * 1024 / 6, name = row[0].replace(/\s/g, "").slice(0, 7), s = Math.min(74, 350 / name.length); g.fillStyle = "#1c2422"; g.font = "500 " + s + "px " + font; name.split("").forEach(function(c, k) { g.fillText(c, x, 34 + s * (k + 0.5) * 1.06); }); g.fillStyle = "#c2311c"; g.font = "600 34px " + font; g.fillText(row[1], x, 474); }
        gl.activeTexture(gl.TEXTURE1); gl.bindTexture(gl.TEXTURE_2D, ink); gl.pixelStorei(gl.UNPACK_FLIP_Y_WEBGL, true); gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, paper); gl.pixelStorei(gl.UNPACK_FLIP_Y_WEBGL, false); gl.generateMipmap(gl.TEXTURE_2D); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR); gl.activeTexture(gl.TEXTURE0);
    };
    signs([], "sans-serif"); gl.useProgram(A.pr); gl.uniform1i(A.u.ink, 1); gl.uniform1i(A.u.map, 0);
    gl.enable(gl.DEPTH_TEST);
    for (var k = 0; k < 4; k++) gl.enableVertexAttribArray(k);
    var show = function(name) { if (later[name]) build(name); var g = groups[name]; if (!g) return; gl.bindBuffer(gl.ARRAY_BUFFER, g.buffer); [[3, 0], [3, 3], [3, 6], [4, 9]].forEach(function(row, i) { gl.vertexAttribPointer(i, row[0], gl.FLOAT, false, FLOATS * 4, row[1] * 4); }); if (g.rib) { gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, g.rib); gl.drawElements(gl.TRIANGLES, g.count, gl.UNSIGNED_SHORT, 0); } else gl.drawArrays(gl.TRIANGLES, 0, g.count); };
    var set = function(u, name, v) { if (u[name] === undefined || v === undefined) return; if (typeof v === "number") gl.uniform1f(u[name], v); else if (v.length === 3) gl.uniform3fv(u[name], v); else if (v.length === 2) gl.uniform2fv(u[name], v); else if (v.length === 16) gl.uniformMatrix4fv(u[name], false, v); else gl.uniform4fv(u[name], v); };
    var view = null, quality = 1, FLAT = ["shell", "disc", "lamps", "menu", "ground"], NOCUT = [0, 0], ID = move(0, 0, 0);
    var size = function() { var r = Math.min(small ? 1.7 : 1.5, window.devicePixelRatio || 1) * quality, W = Math.round(canvas.offsetWidth * r), H = Math.round(canvas.offsetHeight * r); if (canvas.width !== W || canvas.height !== H) { canvas.width = W; canvas.height = H; } return [W, H]; };

    // 한 화면을 그린다. s: cam(eye, yaw, pitch, x, y, lens), part([왼쪽, 위, 오른쪽, 아래] 0~1, 화면에서 그릴 자리), focus 와 wide(그림자를 뜰 자리와 반지름), 빛깔들, spots([x, y, z, 굽 반지름]), parts([이름, 표, 값들]), puffs([자리, 크기, 씨, 세기])
    function draw(s) {
        var WH = size(), W = WH[0], H = WH[1], k, c = s.cam, ratio = W / H, cp = Math.cos(c.pitch), F = c.lens, to = [Math.sin(c.yaw) * cp, Math.sin(c.pitch), -Math.cos(c.yaw) * cp], side = [Math.cos(c.yaw), 0, Math.sin(c.yaw)], up = cross(side, to), eye = c.eye;
        var n0 = 0.4, f0 = 160, zz = (f0 + n0) / (f0 - n0), zw = 2 * f0 * n0 / (f0 - n0), fx = F / ratio, M = [], P = s.part || [0, 0, 1, 1];
        for (k = 0; k < 3; k++) M.push(side[k] * fx + to[k] * c.x, up[k] * F + to[k] * c.y, to[k] * zz, to[k]);
        M.push(-dot(side, eye) * fx - dot(to, eye) * c.x, -dot(up, eye) * F - dot(to, eye) * c.y, -dot(to, eye) * zz - zw, -dot(to, eye));
        view = {m: M, eye: eye};
        var L = norm(s.sun), lx = norm(cross([0, 1, 0], L)), ly = cross(L, lx), wide = s.wide || 6, D = 30, O = s.focus || [0, 0, 0], lamp = [];
        for (k = 0; k < 3; k++) lamp.push(lx[k] / wide, ly[k] / wide, -L[k] / D, 0); lamp.push(-dot(lx, O) / wide, -dot(ly, O) / wide, dot(L, O) / D, 1);
        var feet = []; for (k = 0; k < 8; k++) feet = feet.concat(s.spots && s.spots[k] || [0, 0, 0, 0]);
        var all = {eye: eye, side: side, cam: M, lamp: lamp, sun: L, feet: feet}, put = function(p) { gl.useProgram(p.pr); [s, all].forEach(function(o) { for (var name in o) if (p.u[name] !== undefined && (typeof o[name] === "number" || o[name].length)) set(p.u, name, o[name]); }); };
        var each = function(p, test) { s.parts.forEach(function(row) { if (test && !test(row[0], row[2])) return; var o = row[2] || {}; set(p.u, "model", row[1] || ID); set(p.u, "cut", o.cut || NOCUT); if (p === A) { set(A.u, "tint", o.tint || ONE); if (o.soupA) for (var n in o) if (n !== "cut") set(A.u, n, o[n]); } show(row[0]); }); };
        gl.disable(gl.BLEND); gl.depthMask(true); gl.disable(gl.SCISSOR_TEST);
        if (s.sunC[0] > 0.02) { gl.bindFramebuffer(gl.FRAMEBUFFER, frame); gl.viewport(0, 0, MAP, MAP); gl.clearColor(1, 1, 1, 1); gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT); put(B); each(B, function(name, o) { return FLAT.indexOf(name) < 0 && !(o && o.noshade); }); gl.bindFramebuffer(gl.FRAMEBUFFER, null); }
        gl.viewport(0, 0, W, H); gl.enable(gl.SCISSOR_TEST); var x0 = Math.round(P[0] * W), x1 = Math.round(P[2] * W), y0 = Math.round((1 - P[3]) * H), y1 = Math.round((1 - P[1]) * H); gl.scissor(x0, y0, Math.max(0, x1 - x0), Math.max(0, y1 - y0));
        var b = s.back || s.wallC; gl.clearColor(Math.pow(b[0], 1 / 2.2), Math.pow(b[1], 1 / 2.2), Math.pow(b[2], 1 / 2.2), 1); gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);
        put(A); each(A, function(name) { return name !== "disc"; });
        gl.enable(gl.BLEND); gl.blendFunc(gl.SRC_ALPHA, gl.ONE_MINUS_SRC_ALPHA); gl.depthMask(false); each(A, function(name) { return name === "disc"; });
        if (s.puffs && s.puffs.length) { put(C); s.puffs.forEach(function(p) { set(C.u, "at", p[0]); set(C.u, "size", p[1]); set(C.u, "seed", p[2]); set(C.u, "power", p[3]); set(C.u, "color", p[4] || s.steam || ONE); gl.bindBuffer(gl.ARRAY_BUFFER, quad); for (var i = 0; i < 4; i++) gl.vertexAttribPointer(i, 3, gl.FLOAT, false, 12, 0); gl.drawArrays(gl.TRIANGLES, 0, 6); }); }
        gl.depthMask(true); gl.disable(gl.BLEND); gl.disable(gl.SCISSOR_TEST);
        return view;
    }

    return {
        draw: draw, group: group, knead: knead, signs: signs, hex: hex, mix: mix, move: move, spin: spin, times: times, apply: apply, norm: norm, AX: AX, BX: BX, PZ: PZ, TY: TY, TZ: TZ, small: small,
        shape: {patch: patch, tube: tube, pipe: pipe, orb: orb, box: box, turn: turn, chip: chip, oval: oval, rings: rings, slice: slice, put: put, rand: rand, strands: strands, dish: dish, clam: clam, set: function(m) { mat = m; }},
        warm: function(list) { var n = (list || []).filter(function(k) { return later[k]; })[0] || Object.keys(later)[0]; if (n) build(n); return !!n; }, quality: function(v) { quality = v; }, count: function() { var o = {}; for (var n in groups) o[n] = Math.round(groups[n].count / 1000); return o; },
        spot: function(p, v) { var m = (v || view).m, q = [0, 1, 3].map(function(k) { return m[k] * p[0] + m[4 + k] * p[1] + m[8 + k] * p[2] + m[12 + k]; }); return q[2] < 0.2 ? null : [(q[0] / q[2] * 0.5 + 0.5) * canvas.offsetWidth, (0.5 - q[1] / q[2] * 0.5) * canvas.offsetHeight]; }
    };
}
