// 한 줌 테마의 3D 공방. 바깥 프로그램을 쓰지 않고 WebGL 로 그린다. 길이 1 은 10센티미터, 창은 +z 쪽, 벽은 -z 쪽, 위가 +y 다.
// siteKiln(canvas) 는 {draw(상태), spot(자리), knead(옆모습), blend(옆모습, 옆모습, t), forms, skin(흙, 유약, ...), glow(온도), hex, move, spin, times} 를 준다.
function siteKiln(canvas) {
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
    // 재질: 0 무광, 1 나무, 2 쇠, 3 매끈한 것, 4 물, 5 벽, 6 바닥, 7 빛나는 것, 8 가마 벽돌, 9 가마 선반, 10 천, 12 추, 20 그릇
    var push = function(p, n, c, m, along) {
        if (mat) { p = apply(mat, p); n = [0, 1, 2].map(function(k) { return mat[k] * n[0] + mat[4 + k] * n[1] + mat[8 + k] * n[2]; }); }
        now.push(p[0], p[1], p[2], n[0], n[1], n[2], c[0], c[1], c[2], m || 0, along || 0, 0, 0);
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
            var p = path(u), d = norm(sub(path(Math.min(1, u + 0.01)), path(Math.max(0, u - 0.01)))), s = norm(cross(d, Math.abs(d[1]) > 0.95 ? [1, 0, 0] : [0, 1, 0])), t = cross(s, d), w = typeof r === "function" ? r(u) : [r, r], a = v * TAU;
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
    var turn = function(list, seg, color, m) { // 옆모습을 돌린 것. list 는 [반지름, 높이]
        for (var i = 0; i < list.length - 1; i++) { var a = list[i], b = list[i + 1], n = norm([b[1] - a[1], a[0] - b[0], 0]); for (var j = 0; j < seg; j++) [[0, 0], [1, 0], [1, 1], [0, 0], [1, 1], [0, 1]].forEach(function(q) { var p = q[0] ? b : a, t = (j + q[1]) / seg * TAU, c = Math.cos(t), s = Math.sin(t); push([p[0] * c, p[1], p[0] * s], [n[0] * c, n[1], n[0] * s], color, m); }); }
    };
    var curve = function(list) { return function(t) { var k = t * (list.length - 1), i = Math.min(list.length - 2, Math.floor(k)), f = k - i, p = list[Math.max(0, i - 1)], a = list[i], b = list[i + 1], c = list[Math.min(list.length - 1, i + 2)]; return a.map(function(v, j) { return 0.5 * (2 * v + (b[j] - p[j]) * f + (2 * p[j] - 5 * v + 4 * b[j] - c[j]) * f * f + (3 * v - p[j] - 3 * b[j] + c[j]) * f * f * f); }); }; };
    var FLOATS = 13, group = function(name, fn) { now = []; mat = null; fn(); var b = gl.createBuffer(); gl.bindBuffer(gl.ARRAY_BUFFER, b); gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(now), gl.STATIC_DRAW); groups[name] = {buffer: b, count: now.length / FLOATS}; now = []; };
    var ONE = [1, 1, 1], STEEL = hex("#c9cfce"), DARK = hex("#2a302e"), WOOD = hex("#c79f6f"), OAK = hex("#a9794a"), CREAM = hex("#d9d3c4"), Q = small ? 0.7 : 1, seg = function(n) { return Math.max(6, Math.round(n * Q)); };

    // ------------------------------------------------------------------ 그릇: 옆모습 56점을 돌린다. 굽 7, 바깥 24, 입술 4, 안쪽 21
    var NF = 7, NB = 24, NR = 4, NI = 21, N = NF + NB + NR + NI, SEG = small ? 64 : 96;
    var walk = function(list, n) { // 같은 간격으로 n 점
        var c = curve(list), fine = [], len = [0], i, k = 0, out = []; for (i = 0; i <= 120; i++) { fine.push(c(i / 120)); if (i) len.push(len[i - 1] + Math.hypot(fine[i][0] - fine[i - 1][0], fine[i][1] - fine[i - 1][1])); }
        for (i = 0; i < n; i++) { var want = len[120] * i / (n - 1); while (k < 119 && len[k + 1] < want) k++; var t = clamp((want - len[k]) / Math.max(1e-6, len[k + 1] - len[k]), 0, 1); out.push(mix(fine[k], fine[k + 1], t)); }
        return out;
    };
    var form = function(body, inner, foot) { // foot 이 있으면 굽을 깎은 모양이다: [안쪽 반지름, 바깥 반지름]
        var a = body[0], out = foot ? [[0, 0.055], [foot[0] - 0.02, 0.055], [foot[0], 0], [foot[1], 0], [foot[1] + 0.012, 0.05], mix([foot[1] + 0.012, 0.05], a, 0.5), a] : [[0, 0], [a[0] * 0.4, 0], [a[0] * 0.8, 0], [a[0] + 0.03, 0], [a[0] + 0.045, 0.02], [a[0] + 0.03, 0.07], a];
        out = out.concat(walk(body, NB + 1).slice(1)); var e = body[body.length - 1], f = inner[0], c = (e[0] + f[0]) / 2, r = (e[0] - f[0]) / 2;
        for (var i = 1; i <= NR; i++) { var t = i / (NR + 1) * Math.PI; out.push([c + Math.cos(t) * r, (e[1] + f[1]) / 2 + Math.sin(t) * r]); }
        return out.concat(walk(inner, NI));
    };
    var SHAPE = { // [바깥, 안쪽, 굽]
        lump: [[[0.7, 0.08], [0.98, 0.34], [0.95, 0.72], [0.62, 1.02]], [[0.55, 1.05], [0.32, 1.1], [0.12, 1.13], [0, 1.13]]],
        cone: [[[0.6, 0.08], [0.64, 0.35], [0.5, 1.0], [0.36, 1.6]], [[0.31, 1.69], [0.2, 1.76], [0.08, 1.79], [0, 1.79]]],
        dome: [[[0.84, 0.08], [0.92, 0.26], [0.88, 0.5], [0.7, 0.67]], [[0.62, 0.7], [0.4, 0.725], [0.15, 0.73], [0, 0.73]]],
        open: [[[0.84, 0.08], [0.95, 0.28], [0.93, 0.52], [0.86, 0.68]], [[0.66, 0.68], [0.44, 0.5], [0.34, 0.25], [0, 0.17]]],
        wall: [[[0.58, 0.08], [0.62, 0.4], [0.6, 0.85], [0.58, 1.3]], [[0.47, 1.3], [0.47, 0.85], [0.42, 0.32], [0, 0.16]]],
        cup: [[[0.4, 0.12], [0.485, 0.32], [0.5, 0.62], [0.5, 1.0]], [[0.45, 1.0], [0.445, 0.6], [0.41, 0.28], [0.26, 0.17], [0, 0.15]], [0.27, 0.34]],
        bowl: [[[0.48, 0.13], [0.74, 0.31], [0.88, 0.56], [0.94, 0.82]], [[0.89, 0.82], [0.82, 0.56], [0.67, 0.34], [0.38, 0.2], [0, 0.17]], [0.35, 0.43]],
        bottle: [[[0.5, 0.13], [0.7, 0.42], [0.72, 0.78], [0.52, 1.16], [0.25, 1.48], [0.17, 1.8], [0.2, 2.04], [0.29, 2.18]], [[0.255, 2.18], [0.16, 2.03], [0.125, 1.8], [0.2, 1.47], [0.46, 1.13], [0.65, 0.78], [0.62, 0.42], [0.34, 0.2], [0, 0.18]], [0.36, 0.44]],
        plate: [[[0.62, 0.1], [0.92, 0.16], [1.14, 0.25], [1.24, 0.34]], [[1.19, 0.35], [1.08, 0.28], [0.86, 0.2], [0.4, 0.15], [0, 0.14]], [0.5, 0.58]],
        jar: [[[0.36, 0.12], [0.72, 0.4], [0.9, 0.85], [0.74, 1.32], [0.44, 1.56], [0.42, 1.68]], [[0.37, 1.68], [0.38, 1.55], [0.66, 1.29], [0.82, 0.85], [0.64, 0.4], [0.3, 0.2], [0, 0.18]], [0.3, 0.37]],
        tea: [[[0.34, 0.12], [0.44, 0.24], [0.5, 0.42], [0.54, 0.62]], [[0.495, 0.62], [0.45, 0.42], [0.38, 0.27], [0.2, 0.18], [0, 0.16]], [0.24, 0.3]]
    }, forms = {};
    Object.keys(SHAPE).forEach(function(name) { var s = SHAPE[name]; forms[name] = form(s[0], s[1], s[2]); if (s[2]) forms[name + "0"] = form(s[0], s[1]); });
    var blend = function(a, b, t) { return a.map(function(p, i) { return [p[0] + (b[i][0] - p[0]) * t, p[1] + (b[i][1] - p[1]) * t]; }); };
    var fill = function(list, n, out, lean, oval) { // 옆모습을 꼭짓점으로. lean 은 가운데에서 벗어난 만큼, oval 은 눌린 만큼
        var k = 0, len = 0, top = 0, i, j; for (i = 0; i < N; i++) top = Math.max(top, list[i][1]);
        for (i = 0; i < N; i++) {
            var p = list[i], a = list[Math.max(0, i - 1)], b = list[Math.min(N - 1, i + 1)], d = norm([b[1] - a[1], a[0] - b[0], 0]), rim = NF + NB + 1.5, edge = Math.exp(-Math.pow((i - rim) / 2.6, 2)), inner = i > rim ? 1 : 0, bare = i < 4 ? 1 : i === 4 ? 0.8 : 0;
            if (i === 0 || i === N - 1) d = [0, i ? 1 : -1, 0]; if (i) len += Math.hypot(p[0] - list[i - 1][0], p[1] - list[i - 1][1]);
            for (j = 0; j <= n; j++) {
                var t = j / n * TAU, c = Math.cos(t), s = Math.sin(t), r = p[0] * (1 + (oval || 0) * Math.cos(2 * t + p[1] * 1.7) * (0.35 + p[1] / top)), o = (lean || 0) * p[1];
                out[k++] = r * c + o; out[k++] = p[1]; out[k++] = r * s; out[k++] = d[0] * c; out[k++] = d[1]; out[k++] = d[0] * s; out[k++] = edge; out[k++] = inner; out[k++] = bare; out[k++] = 20; out[k++] = len; out[k++] = t; out[k++] = p[1];
            }
        }
        return out;
    };
    var ribs = {}, rib = function(n) { // 꼭짓점을 잇는 순서
        if (ribs[n]) return ribs[n]; var l = []; for (var i = 0; i < N - 1; i++) for (var j = 0; j < n; j++) { var a = i * (n + 1) + j, b = a + n + 1; l.push(a, b, b + 1, a, b + 1, a + 1); }
        var o = {buffer: gl.createBuffer(), count: l.length}; gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, o.buffer); gl.bufferData(gl.ELEMENT_ARRAY_BUFFER, new Uint16Array(l), gl.STATIC_DRAW); return ribs[n] = o;
    };
    var pot = function(name, list, n) { var o = rib(n), b = gl.createBuffer(); gl.bindBuffer(gl.ARRAY_BUFFER, b); gl.bufferData(gl.ARRAY_BUFFER, fill(list, n, new Float32Array(N * (n + 1) * FLOATS)), gl.STATIC_DRAW); groups[name] = {buffer: b, count: o.count, rib: o.buffer}; };
    ["cup", "bowl", "bottle", "plate", "jar", "tea"].forEach(function(name) { pot(name, forms[name], small ? 36 : 56); });
    var soft = new Float32Array(N * (SEG + 1) * FLOATS); groups.mine = {buffer: gl.createBuffer(), count: rib(SEG).count, rib: rib(SEG).buffer};
    var knead = function(list, lean, oval) { gl.bindBuffer(gl.ARRAY_BUFFER, groups.mine.buffer); gl.bufferData(gl.ARRAY_BUFFER, fill(list, SEG, soft, lean, oval), gl.DYNAMIC_DRAW); }; // 물레 위의 그릇을 새 모양으로
    knead(forms.lump);

    // ------------------------------------------------------------------ 흙과 유약의 색. 유약은 [바른 색, 공기를 막고 구운 색과 모서리, 공기를 넣고 구운 색과 모서리, 비침, 금 가는 정도, 흐르는 정도]
    var CLAY = {white: ["#97928a", "#dcd8ce", "#efdfcc", "#f1eee6", 0], stone: ["#6b523d", "#ad977c", "#d3966d", "#ab8a68", 1], black: ["#2b2222", "#74655d", "#94563c", "#2d2625", 0.12]};
    var GLAZE = {
        celadon: ["#d8cbbf", "#7b9a87", "#b2bfa3", "#c0963f", "#dcc083", 0.7, 1, 0.15], white: ["#f3f0ea", "#e4edec", "#f5f3ec", "#f0e2c6", "#e6cfa6", 0.78, 0.12, 0.05],
        copper: ["#a7bba6", "#8a1519", "#d9bfa8", "#2a7a52", "#86b98f", 0.42, 0, 0.8], temmoku: ["#a35a3c", "#160f0d", "#93401a", "#22130c", "#ad5c22", 0.2, 0, 0.55], none: ["#000000", "#000000", "#000000", "#000000", "#000000", 0, 0, 0]
    };
    Object.keys(CLAY).forEach(function(k) { CLAY[k] = CLAY[k].map(function(v) { return typeof v === "string" ? hex(v) : v; }); });
    Object.keys(GLAZE).forEach(function(k) { GLAZE[k] = GLAZE[k].map(function(v) { return typeof v === "string" ? hex(v) : v; }); });
    // dry 0 젖음 ~ 1 마름 ~ 2 초벌 ~ 3 다 구움, coat 유약이 닿은 높이, melt 녹은 정도, air 0 공기를 막은 불 ~ 1 넣은 불
    var skin = function(clay, glaze, o) {
        o = o || {}; var c = CLAY[clay] || CLAY.white, g = GLAZE[glaze] || GLAZE.none, d = o.dry === undefined ? 3 : o.dry, i = Math.min(2, Math.floor(d)), air = o.air || 0;
        return {clayC: mix(c[i], c[i + 1], d - i), rawC: g[0], gla: mix(g[1], g[3], air), gla2: mix(g[2], g[4], air), state: [clamp(1 - d, 0, 1), glaze === "none" || !g ? -9 : o.coat === undefined ? 9 : o.coat, o.melt === undefined ? 1 : o.melt, g[6]], more: [c[4], g[5], g[7], o.ridge === undefined ? 0.12 : o.ridge], ash: clamp(d - 2, 0, 1)};
    };
    // 온도에 따라 달아오르는 빛
    var HEAT = [[480, 0, 0, 0], [600, 0.07, 0.004, 0], [750, 0.3, 0.022, 0.001], [850, 0.52, 0.06, 0.006], [950, 0.78, 0.14, 0.016], [1050, 0.98, 0.28, 0.045], [1150, 1.12, 0.48, 0.11], [1250, 1.22, 0.72, 0.25], [1320, 1.28, 0.88, 0.42]];
    var glow = function(t) { for (var i = 0; i < HEAT.length - 2 && t > HEAT[i + 1][0]; i++); var a = HEAT[i], b = HEAT[i + 1], k = clamp((t - a[0]) / (b[0] - a[0]), 0, 1); return [1, 2, 3].map(function(j) { return a[j] + (b[j] - a[j]) * k; }); };

    // ------------------------------------------------------------------ 공방. 왼쪽부터 물레(0), 작업대(13), 유약통(18.4), 가마(31), 창가 식탁(47)
    var KX = 31;
    group("shell", function() { // 벽과 바닥
        patch(function(u, v) { return [-46 + u * 130, -7.5 + v * 26, -9]; }, 1, 1, ONE, 5); patch(function(u, v) { return [-46 + u * 130, -7.5, 18 - v * 27]; }, 1, 1, hex("#a79c8b"), 6); box(19, -7.1, -8.9, 130, 0.8, 0.2, ONE, 5);
    });
    group("wheel", function() { // 물받이와 몸통
        turn([[1.2, -1.2], [2.6, -1.2], [3.15, -1.1], [3.25, -0.95], [3.25, -0.22], [3.32, -0.16], [3.38, -0.22], [3.38, -1.05], [3.1, -1.4], [2.3, -1.5], [2.2, -1.8], [2.3, -6.9], [2.5, -7.1], [2.5, -7.5]], seg(72), CREAM, 3); turn([[0.3, -1.2], [0.3, -0.16]], 20, STEEL, 2);
        turn([[0.02, -1.18], [2.9, -1.18]], seg(60), hex("#8f8272"), 4);
    });
    group("head", function() { // 도는 판. 흙 자국이 남아 있어 도는 것이 보인다
        patch(function(u, v) { var r = u * 1.72, a = v * TAU; return [Math.cos(a) * r, 0, Math.sin(a) * r]; }, seg(26), seg(72), function(u, v) { var s = Math.max(0, Math.sin(v * TAU * 2 + u * 9) * 0.5 + Math.sin(v * TAU * 5 - u * 5) * 0.35) * clamp((u - 0.5) * 4, 0, 1); return mix(mix(hex("#a5aaa6"), hex("#888e8a"), Math.sin(u * 60) * 0.5 + 0.5), hex("#8d7a67"), clamp(s * 0.9, 0, 0.8)); }, 2, false);
        turn([[1.72, 0], [1.75, -0.03], [1.75, -0.15], [1.7, -0.18], [0.3, -0.18]], seg(72), hex("#9da39f"), 2);
    });
    group("side", function() { // 물레 옆 작은 상: 물그릇, 스펀지, 나무 칼
        box(5.6, -1.0, -1.7, 3.2, 0.18, 2.6, WOOD, 1); [[4.25, -2.75], [6.95, -2.75], [4.25, -0.65], [6.95, -0.65]].forEach(function(p) { box(p[0], -4.3, p[1], 0.22, 6.4, 0.22, WOOD, 1); });
        mat = move(5.1, -0.91, -2.1); turn([[0, 0], [0.62, 0], [0.7, 0.05], [0.86, 0.72], [0.9, 0.74], [0.86, 0.76], [0.8, 0.7], [0.66, 0.1], [0, 0.08]], seg(48), hex("#f1f2ee"), 3); turn([[0.865, 0.7], [0.92, 0.74], [0.86, 0.78]], seg(48), hex("#2f5f8a"), 3); patch(function(u, v) { return [Math.cos(v * TAU) * u * 0.8, 0.56, Math.sin(v * TAU) * u * 0.8]; }, 2, seg(40), hex("#9a8f80"), 4); mat = null;
        mat = times(move(6.35, -0.72, -1.2), spin([0, 1, 0], 0.4)); patch(function(u, v) { var a = u * Math.PI, b = v * TAU, k = function(x) { return Math.sign(x) * Math.pow(Math.abs(x), 0.6); }; return [k(Math.sin(a)) * k(Math.sin(b)) * 0.42, k(Math.cos(a)) * 0.2, k(Math.sin(a)) * k(Math.cos(b)) * 0.3]; }, 18, 28, hex("#e3b04b"), 10); mat = null;
        [[5.0, -0.85, 0.2], [5.35, -0.85, 0.12]].forEach(function(p, i) { mat = times(move(p[0], p[1], -0.85), spin([0, 1, 0], p[2])); tube(function(t) { return [0, 0, (t - 0.5) * 1.35]; }, function(t) { var w = 0.045 + 0.03 * Math.sin(t * 3.14); return t > 0.82 && i ? [0.1, 0.018] : [w, w]; }, 20, 12, i ? OAK : hex("#d8b27c"), 1); mat = null; });
    });
    group("rack", function() { // 벽 선반
        [2.6, 5.7].forEach(function(y) { box(7.4, y - 0.1, -7.9, 10.6, 0.2, 2.1, WOOD, 1); [2.9, 7.4, 11.9].forEach(function(x) { box(x, y - 0.55, -8.86, 0.12, 0.9, 0.12, DARK, 0); box(x, y - 0.24, -8.0, 0.12, 0.08, 1.8, DARK, 0); }); });
    });
    var table = function(x, w, d, z, color) { box(x, -0.17, z, w, 0.34, d, color, 1); [[-1, -1], [1, -1], [1, 1], [-1, 1]].forEach(function(s) { box(x + s[0] * (w / 2 - 0.35), -3.9, z + s[1] * (d / 2 - 0.35), 0.4, 7.1, 0.4, color, 1); }); box(x, -0.55, z + d / 2 - 0.3, w - 0.8, 0.42, 0.12, color, 1); };
    group("bench", function() { // 작업대와 유약 조각판
        table(13, 7.4, 5.2, -2.6, WOOD);
        mat = move(14.9, 5.2, -8.85); box(0, 0, 0, 5.0, 3.7, 0.12, hex("#e9e4d8"), 1); var C = ["#7ea890", "#e4edec", "#8a1519", "#160f0d", "#c0963f", "#2a7a52", "#3f6f8e", "#d8c9ae", "#5b7f86", "#b8643c", "#93a77f", "#3b2a4a", "#c9d6c4", "#6b3a22", "#e9d9a8"];
        C.forEach(function(c, i) { box(-1.8 + i % 5 * 0.9, 1.05 - Math.floor(i / 5) * 1.12, 0.12, 0.66, 0.86, 0.1, hex(c), 3); pipe([-1.8 + i % 5 * 0.9, 1.4 - Math.floor(i / 5) * 1.12, 0.16], [-1.8 + i % 5 * 0.9, 1.4 - Math.floor(i / 5) * 1.12, 0.19], 0.05, 0.05, DARK, 2, 10); }); mat = null;
        [[10.6, -0.2, 0.3], [10.95, -0.2, 0.18]].forEach(function(p) { mat = times(move(p[0], 0.06, -1.1), spin([0, 1, 0], p[2])); tube(function(t) { return [0, 0, (t - 0.5) * 1.5]; }, function(t) { return t < 0.25 ? [0.1 - 0.06 * Math.abs(t - 0.1) * 6, 0.02] : [0.05, 0.05]; }, 22, 10, function(u) { return u < 0.27 ? STEEL : OAK; }, function(u) { return u < 0.27 ? 2 : 1; }); mat = null; });
    });
    group("tub", function() { // 유약통. 물은 따로 그린다
        mat = move(18.4, 0, -1.6);
        turn([[1.42, 0.3], [1.55, 0.36], [1.68, 0.3], [1.68, 0.12], [1.6, 0.08], [1.42, -3.1], [0, -3.1]], seg(64), hex("#e8ebe6"), 3); turn([[1.42, 0.3], [1.36, -3.0]], seg(64), hex("#c9cdc6"), 3); turn([[1.75, -3.1], [1.75, -3.4], [0, -3.4]], seg(40), WOOD, 1); [0, 1, 2].forEach(function(i) { var a = i * 2.094 + 0.4; pipe([Math.cos(a) * 1.2, -3.3, Math.sin(a) * 1.2], [Math.cos(a) * 1.5, -7.5, Math.sin(a) * 1.5], 0.13, 0.1, WOOD, 1, 12); }); mat = null;
    });
    group("pool", function() { patch(function(u, v) { return [Math.cos(v * TAU) * u * 1.41, 0, Math.sin(v * TAU) * u * 1.41]; }, 10, seg(56), ONE, 4.2); });
    group("kiln", function() { // 안쪽 벽, 선반, 바깥 틀
        var X0 = KX - 7, X1 = KX + 7, Y0 = -4.2, Y1 = 5.4, Z0 = -8, Z1 = -1, BR = hex("#d3bb98");
        patch(function(u, v) { return [X0 + u * 14, Y0 + v * (Y1 - Y0), Z0]; }, 1, 1, BR, 8); patch(function(u, v) { return [X0, Y0 + v * (Y1 - Y0), Z1 - u * 7]; }, 1, 1, BR, 8); patch(function(u, v) { return [X1, Y0 + v * (Y1 - Y0), Z0 + u * 7]; }, 1, 1, BR, 8); patch(function(u, v) { return [X0 + u * 14, Y1, Z0 + v * 7]; }, 1, 1, BR, 8); patch(function(u, v) { return [X0 + u * 14, Y0, Z1 - v * 7]; }, 1, 1, BR, 8);
        [-4.55, 0, 4.55].forEach(function(x) { [-3.0, 0, 3.0].forEach(function(y) { box(KX + x, y - 0.11, -4.4, 4.25, 0.22, 4.8, hex("#6d6863"), 9); [[-1.95, -2.1], [1.95, -2.1], [-1.95, 2.1], [1.95, 2.1]].forEach(function(p) { if (y < 3) box(KX + x + p[0], y + 1.39, -4.4 + p[1], 0.26, 2.78, 0.26, hex("#c4ad8c"), 9); }); }); [[-1.95, -2.1], [1.95, -2.1], [-1.95, 2.1], [1.95, 2.1]].forEach(function(p) { box(KX + x + p[0], -3.7, -4.4 + p[1], 0.3, 1.1, 0.3, hex("#c4ad8c"), 9); }); });
        var SK = hex("#5f706a"), F = function(x, y, w, h) { box(x, y, -0.62, w, h, 0.8, SK, 3); }; F(KX - 8.1, -0.4, 2.2, 14.2); F(KX + 8.1, -0.4, 2.2, 14.2); F(KX, 6.05, 14, 1.3); F(KX, -5.85, 14, 3.3);
        box(KX - 8.2, -0.4, -5, 2.0, 14.2, 8, SK, 3); box(KX + 8.2, -0.4, -5, 2.0, 14.2, 8, SK, 3); box(KX, 6.05, -5, 18.4, 1.3, 8, SK, 3); [-1, 1].forEach(function(s) { box(KX + s * 7.12, 0.6, -0.2, 0.24, 9.6, 0.16, hex("#d3bb98"), 0); });
        for (var i = 0; i < 6; i++) [-1, 1].forEach(function(s) { pipe([KX + s * 8.9, -5.6 + i * 2.1, -0.24], [KX + s * 8.9, -5.6 + i * 2.1, -0.16], 0.12, 0.12, STEEL, 2, 12); }); pipe([KX + 5.4, 6.6, -5], [KX + 5.4, 18, -5], 0.7, 0.7, hex("#87928d"), 2, 24);
    });
    group("cone", function() { // 온도를 재는 추. 높이가 1 이고 녹으면 눕는다
        for (var i = 0; i < 3; i++) for (var j = 0; j < 14; j++) { var P = function(k, h) { var a = k / 3 * TAU + 0.5, r = 0.15 - 0.09 * h; return [Math.cos(a) * r, h, Math.sin(a) * r]; }, a = (i + 0.5) / 3 * TAU + 0.5; [[0, 0], [0, 1], [1, 1], [0, 0], [1, 1], [1, 0]].forEach(function(q) { var h = (j + q[1]) / 14; push(P(i + q[0], h), [Math.cos(a), 0.09, Math.sin(a)], ONE, 12, h); }); }
    });
    group("pad", function() { box(0, 0.05, 0, 1.45, 0.13, 0.36, hex("#c9a986"), 9); });
    group("dine", function() { // 창가 식탁, 천, 숟가락
        table(47.6, 11, 6.4, -2.4, hex("#8f6239"));
        patch(function(u, v) { var x = (u - 0.5) * 4.7, z = (v - 0.5) * 3.3; return [47 + x, 0.03 + 0.012 * Math.sin(x * 2.1 + z) + 0.01 * Math.sin(z * 4 + x), -2.2 + z]; }, 26, 18, hex("#e8e2d3"), 10, true);
        mat = times(move(49.1, 0.1, -1.7), spin([0, 1, 0], 0.12)); tube(function(t) { return [0, 0.02 + 0.03 * Math.sin(t * 3.14), (t - 0.5) * 2.1]; }, function(t) { return t < 0.24 ? [0.05 + 0.16 * Math.sin(Math.min(1, t / 0.24) * 2.6), 0.025] : [0.045, 0.03]; }, 34, 12, OAK, 1); mat = null;
    });
    // 다 된 그릇에 담는 것
    group("in_cup", function() { patch(function(u, v) { return [Math.cos(v * TAU) * u * 0.452, 0.84, Math.sin(v * TAU) * u * 0.452]; }, 8, 48, hex("#8a4a16"), 4); });
    group("in_bowl", function() {
        patch(function(u, v) { var r = u * 0.83, a = v * TAU; return [Math.cos(a) * r, 0.6 + 0.5 * Math.pow(Math.cos(u * 1.57), 0.8) + 0.012 * Math.sin(a * 23 + u * 40), Math.sin(a) * r]; }, 24, 60, hex("#ddd8cb"), 0, true);
        for (var i = 0; i < (small ? 380 : 900); i++) { var u = Math.sqrt(rand()) * 0.97, a = rand(0, TAU), r = u * 0.83; mat = times(move(Math.cos(a) * r, 0.6 + 0.5 * Math.pow(Math.cos(u * 1.57), 0.8) + 0.012, Math.sin(a) * r), times(spin([0, 1, 0], rand(0, 6)), spin([0, 0, 1], rand(-0.5, 0.5)))); orb(0, 0, 0, 0.055, 0.023, 0.023, 4, 5, hex("#e6e1d4"), 3); } mat = null;
    });
    group("in_bottle", function() { // 매화 가지
        var BARK = hex("#54402f"), B = [[[0, 1.2, 0], [0.03, 2.2, 0], [0.22, 3.0, 0.06], [0.1, 3.9, 0.02], [0.46, 4.8, -0.08]], [[0.2, 2.95, 0.06], [0.68, 3.3, 0.22], [1.0, 3.9, 0.12], [1.42, 4.2, 0.2]], [[0.13, 3.7, 0.02], [-0.3, 4.15, -0.12], [-0.42, 4.7, -0.05], [-0.8, 5.05, -0.1]], [[0.84, 3.55, 0.2], [1.24, 3.45, 0.42]]];
        B.forEach(function(b, i) { var c = curve(b); tube(c, function(t) { var w = (i ? 0.045 : 0.07) * (1 - t * 0.7); return [w, w]; }, 22, 8, BARK, 0);
            for (var k = 0; k < (i ? 7 : 6); k++) { var t = i ? 0.2 + k * 0.13 : 0.5 + k * 0.1, p = c(Math.min(1, t)), a = rand(0, TAU), o = [p[0] + Math.cos(a) * 0.09, p[1] + rand(-0.04, 0.08), p[2] + Math.abs(Math.sin(a)) * 0.1]; mat = times(move(o[0], o[1], o[2]), times(spin([0, 1, 0], rand(-0.7, 0.7)), spin([1, 0, 0], rand(-0.5, 0.4))));
                if (k % 4 === 3) orb(0, 0, 0, 0.065, 0.075, 0.065, 7, 9, hex("#e3a3a8"), 0); else { for (var j = 0; j < 5; j++) { var q = j / 5 * TAU; orb(Math.cos(q) * 0.085, Math.sin(q) * 0.085, 0, 0.072, 0.072, 0.02, 6, 9, hex("#fbeeec"), 10); } orb(0, 0, 0.02, 0.03, 0.03, 0.03, 5, 7, hex("#d9a13a"), 0); } mat = null; } });
    });

    // ------------------------------------------------------------------ 셰이더
    var NOISE = "float hash(vec2 p) { p = fract(p * vec2(123.34, 456.21)); p += dot(p, p + 45.32); return fract(p.x * p.y); } float noise(vec2 p) { vec2 i = floor(p), f = fract(p); f = f * f * (3.0 - 2.0 * f); return mix(mix(hash(i), hash(i + vec2(1, 0)), f.x), mix(hash(i + vec2(0, 1)), hash(i + vec2(1, 1)), f.x), f.y); } float fbm(vec2 p) { return noise(p) * 0.52 + noise(p * 2.1 + 3.7) * 0.27 + noise(p * 4.3 + 9.1) * 0.14 + noise(p * 8.9 + 1.3) * 0.07; }";
    var BOW = "vec3 bent(vec3 p) { if (abs(bow) < 0.001) return p; float s = sin(p.y * bow), c = cos(p.y * bow); return vec3((1.0 - c) / bow + p.x * c, s / bow - p.x * s, p.z); }";
    var VIEW = "precision highp float; attribute vec3 p, n, c; attribute vec4 m; uniform mat4 cam, model, lamp; uniform float bow; varying vec3 w, wn, cc; varying vec4 mm, sp; " + BOW + "void main() { cc = c; mm = m; vec3 q = p; if (m.x > 11.5 && m.x < 12.5) q = bent(p); vec4 a = model * vec4(q, 1.0); w = a.xyz; wn = mat3(model) * n; sp = lamp * a; gl_Position = cam * a; }";
    var CAST = "precision highp float; attribute vec3 p, n, c; attribute vec4 m; uniform mat4 lamp, model; uniform float bow; varying float d; " + BOW + "void main() { vec4 a = lamp * model * vec4(p, 1.0); d = a.z * 0.5 + 0.5; gl_Position = a; }";
    var DEEP = "precision highp float; varying float d; void main() { vec4 v = fract(d * vec4(1.0, 255.0, 65025.0, 16581375.0)); gl_FragColor = v - v.yzww * vec4(1.0 / 255.0, 1.0 / 255.0, 1.0 / 255.0, 0.0); }";
    // 창은 +z 쪽 벽에 아홉 걸음마다 하나씩 있다. 햇빛이 그 창을 지나 벽과 그릇에 떨어지고, 유약에도 창이 비친다
    var PANE = "float bar(float x, float w, float s) { return smoothstep(w - s, w + s, abs(x)); } uniform float slide; float pane(vec2 q, float s) { float x = mod(q.x + slide + 4.5, 9.0) - 4.5; return smoothstep(2.7 + s, 2.7 - s, abs(x)) * smoothstep(3.6 - s, 3.6 + s, q.y) * smoothstep(15.6 + s, 15.6 - s, q.y) * bar(x, 0.13, s) * bar(q.y - 7.6, 0.13, s) * bar(q.y - 11.6, 0.13, s); }";
    var PAINT = "precision highp float; varying vec3 w, wn, cc; varying vec4 mm, sp; uniform sampler2D map; uniform float time, air, door, heat, bow, ash, wave; uniform vec3 eye, sun, sunC, amb, bounce, wallC, skyC, back, glowC, blaze, tint, clayC, rawC, gla, gla2; uniform vec4 state, more; uniform vec4 feet[6]; " + NOISE + PANE +
        "float shade() { vec3 q = sp.xyz * 0.5 + 0.5; if (q.x < 0.01 || q.x > 0.99 || q.y < 0.01 || q.y > 0.99 || q.z > 0.99) return 1.0; float a = hash(gl_FragCoord.xy * 0.37) * 6.283, s = 0.0; mat2 r = mat2(cos(a), sin(a), -sin(a), cos(a)); for (int i = 0; i < 10; i++) { float k = float(i), g = k * 2.4; vec2 o = r * vec2(cos(g), sin(g)) * sqrt((k + 0.5) / 10.0) * 0.0105; s += step(q.z - 0.0022, dot(texture2D(map, q.xy + o), vec4(1.0, 1.0 / 255.0, 1.0 / 65025.0, 1.0 / 16581375.0))); } return s / 10.0; }" +
        "vec3 room(vec3 r, float s, float ins) { vec3 c = mix(vec3(0.2, 0.17, 0.13), wallC * 0.62, smoothstep(-0.35, 0.25, r.y)); c = mix(c, vec3(0.62), smoothstep(0.45, 0.95, r.y)); if (r.z > 0.03) { vec2 q = r.xy / r.z - vec2(-0.46, 0.5); float k = s * 0.55; c = mix(c, wallC * 0.3, 0.6 * smoothstep(0.0, 0.3, r.z)); c += skyC * smoothstep(0.31 + k, 0.31 - k, abs(q.x)) * smoothstep(0.38 + k, 0.38 - k, abs(q.y)) * mix(1.0, bar(q.x, 0.022, 0.012) * bar(q.y, 0.022, 0.012), step(s, 0.3)); } c *= mix(1.0, door * 0.8, ins); return c + glowC * ins * (0.75 + 0.5 * smoothstep(0.3, -0.6, r.y)); }" +
        "float cells(vec2 q, float n) { vec2 g = floor(q), f = fract(q); float a = 9.0, b = 9.0; for (int j = -1; j <= 1; j++) for (int i = -1; i <= 1; i++) { vec2 o = vec2(float(i), float(j)), id = g + o; id.x = mod(id.x, n); vec2 k = o + 0.15 + 0.7 * vec2(hash(id + 1.3), hash(id + 7.7)) - f; float d = dot(k, k); if (d < a) { b = a; a = d; } else if (d < b) b = d; } return sqrt(b) - sqrt(a); }" +
        "void main() { vec3 ray = normalize(w - eye), v = -ray, n = normalize(wn); if (dot(n, v) < 0.0) n = -n; vec3 a = cc * tint; float gloss = 0.0, blur = 0.12, metal = 0.0, shine = 0.0, thin = 0.0, m = mm.x; float ins = step(abs(w.x - 31.0), 7.02) * step(w.z, -0.98) * step(-4.25, w.y) * step(w.y, 5.45) * (1.0 - air);" +
        " if (m > 19.5) { float t = mm.z, l = mm.y, y = mm.w, wet = state.x, edge = cc.x, inner = cc.y, bare = cc.z; float g1 = fbm(vec2(t * 5.0, l * 8.0)), g2 = noise(vec2(t * 40.0, l * 60.0)); float ph = l * 34.0 + t, crest = sin(ph) * 0.5 + 0.5; vec3 up = normalize(vec3(0.0, 1.0, 0.0) - n * n.y + 0.0001);" +
        "  n = normalize(n + up * cos(ph) * 0.13 * more.w * (1.0 - bare) + (vec3(noise(vec2(t * 22.0, l * 30.0)), noise(vec2(t * 22.0 + 9.0, l * 30.0)), noise(vec2(t * 22.0, l * 30.0 + 9.0))) - 0.5) * 0.05 * (1.0 - state.z));" +
        "  vec2 sg = vec2(t / 6.283185 * 52.0, l * 9.0), id = floor(sg); id.x = mod(id.x, 52.0); vec2 sf = fract(sg) - 0.5 - (vec2(hash(id), hash(id + 3.1)) - 0.5) * 0.6; float dotr = 0.05 + 0.13 * pow(hash(id + 5.0), 3.0), spk = step(0.45, hash(id + 8.0)) * smoothstep(dotr, dotr * 0.4, length(sf)) * more.x;" +
        "  vec3 body = clayC * (0.9 + 0.2 * g1) * (1.0 - 0.06 * g2); body = mix(body, body * 0.5, spk * (0.35 + 0.65 * ash)); body *= 1.0 - 0.16 * wet * (1.0 - crest) * more.w;" +
        "  float line = state.y + 0.05 * (noise(vec2(t * 1.9, 3.0)) - 0.5) + 0.03 * noise(vec2(t * 7.0, 1.0)), on = smoothstep(line + 0.012, line - 0.012, y) * (1.0 - smoothstep(0.3, 0.7, bare)); float run = noise(vec2(t * 11.0, l * 1.1 + 4.0)) * 0.6 + noise(vec2(t * 27.0, l * 2.0)) * 0.4;" +
        "  float pool = smoothstep(0.42, 0.1, y) * (1.0 - inner) * 0.8 + inner * smoothstep(0.4, 0.17, y) * 0.7; float brk = clamp(edge * (0.75 + 0.5 * run) + (crest - 0.55) * 0.22 * more.w + (run - 0.56) * more.z * 1.4 - pool * 0.4, 0.0, 1.0);" +
        "  vec3 g = mix(gla, gla2, brk) * mix(1.0, 0.74, pool * (0.4 + 0.6 * more.y + 0.3 * more.z)) * (0.93 + 0.14 * g1); g = mix(g, g * mix(vec3(1.0), body * 1.12, 0.9), more.y); g = mix(g, g * 0.55, spk * 0.5 * (0.4 + more.y));" +
        "  if (state.w > 0.05 && state.z > 0.4) { vec2 cq = vec2(t / 6.283185 * 17.0, l * 3.1); cq += (vec2(noise(vec2(t * 6.0, l * 5.0)), noise(vec2(t * 6.0 + 4.0, l * 5.0))) - 0.5) * 0.35 * smoothstep(0.0, 0.5, min(t, 6.283 - t)); g *= 1.0 - 0.3 * state.w * smoothstep(0.045, 0.0, cells(cq, 17.0)) * smoothstep(0.55, 1.0, state.z); }" +
        "  vec3 raw = rawC * (0.92 + 0.12 * g1) * (1.0 - 0.05 * g2); a = mix(body, mix(raw, g, smoothstep(0.15, 0.85, state.z + (g1 - 0.5) * 0.3)), on); gloss = mix(wet * 1.1, state.z, on); blur = mix(0.55, 0.16, on * state.z); thin = on * state.z; }" +
        " else if (m > 11.5) { a = vec3(0.86, 0.8, 0.7); gloss = 0.3; } else if (m > 9.5) { float th = sin(w.x * 60.0) * sin(w.z * 60.0); a *= 0.95 + 0.05 * th; } else if (m > 8.5) { a *= 0.86 + 0.24 * fbm(w.xz * 2.3 + w.y); }" +
        " else if (m > 7.5) { vec2 q = abs(n.x) > 0.5 ? w.zy : abs(n.y) > 0.5 ? w.xz : w.xy; q *= vec2(0.8, 2.1); q.x += 0.5 * mod(floor(q.y), 2.0); vec2 id = floor(q), f = fract(q); float j = smoothstep(0.0, 0.035, f.x) * smoothstep(1.0, 0.965, f.x) * smoothstep(0.0, 0.08, f.y) * smoothstep(1.0, 0.92, f.y); a *= (0.88 + 0.16 * hash(id)) * mix(0.62, 1.0, j) * (0.85 + 0.25 * fbm(q * 3.0)); thin = 0.12 * (hash(id + 2.0) - 0.5) + 0.3 * (fbm(w.xy * 0.35 + w.zz * 0.3) - 0.5) - 0.13 * (1.0 - j); }" +
        " else if (m > 6.5) shine = 1.0; else if (m > 5.5) { a *= 0.86 + 0.2 * fbm(w.xz * 1.3); gloss = 0.12; blur = 0.9; } else if (m > 4.5) { a = wallC * (0.975 + 0.05 * fbm(w.xy * 0.9) + 0.012 * noise(w.xy * 14.0)); }" +
        " else if (m > 3.5) { gloss = 1.0; vec2 q = m > 4.1 ? w.xz - vec2(18.4, -1.6) : w.xz; float d = length(q); n = normalize(vec3(0.0, 1.0, 0.0) + vec3(q.x, 0.0, q.y) / max(d, 0.05) * (m > 4.1 ? wave * cos(d * 14.0 - time * 9.0) * 0.16 : 0.0) + vec3(noise(w.xz * 3.0 + time * 0.4) - 0.5, 0.0, noise(w.zx * 3.0 - time * 0.3) - 0.5) * 0.03); }" +
        " else if (m > 2.5) { gloss = 0.55; blur = 0.35; } else if (m > 1.5) { metal = 0.7; blur = 0.6; } else if (m > 0.5) { vec2 q = abs(n.y) > 0.5 ? w.xz : w.xy; float gr = fbm(vec2(q.x * 0.7, q.y * 9.0) + 3.0 * noise(q * vec2(0.3, 1.1))); a *= 0.72 + 0.5 * gr; a *= 0.94 + 0.06 * sin(gr * 40.0); gloss = 0.14; blur = 0.8; }" +
        " float nv = max(0.0, dot(n, v)), f = 0.045 + 0.955 * pow(1.0 - nv, 5.0); vec3 r = reflect(ray, n);" +
        " if (air > 0.5) { float nl = max(0.0, dot(n, sun)); vec3 c = a * (mix(bounce, amb, 0.5 + 0.5 * n.y) + sunC * nl), rm = mix(back * 0.55, vec3(0.95), smoothstep(-0.4, 0.8, r.y)); vec2 s = vec2(dot(r, normalize(vec3(sun.z, 0.0, -sun.x))), r.y); rm += vec3(2.6) * smoothstep(0.34 + blur * 0.3, 0.34 - blur * 0.3, abs(s.x)) * smoothstep(0.42 - blur * 0.3, 0.42 + blur * 0.3, s.y) * smoothstep(0.92 + blur * 0.2, 0.92 - blur * 0.2, s.y) * step(0.0, dot(r, sun)); c = mix(c, a * rm, metal); c += rm * gloss * f; c = mix(c, a * 1.25, shine); c = c / (1.0 + max(0.0, max(max(c.r, c.g), c.b) - 0.75) * 0.5); gl_FragColor = vec4(pow(min(c, 1.0), vec3(1.0 / 2.2)), 1.0); return; }" +
        // 그릇이 놓인 자리의 그늘
        " float ao = 1.0; for (int i = 0; i < 6; i++) { vec4 q = feet[i]; if (q.w < 0.01) continue; float d = length(w.xz - q.xz), h = w.y - q.y; if (n.y > 0.5 && abs(h) < 0.12 && m < 19.0) ao *= 1.0 - 0.62 * exp(-max(0.0, d - q.w * 0.86) * 3.4 / q.w); if (m > 19.0 && d < q.w * 2.0) ao *= mix(1.0, 0.62 + 0.38 * smoothstep(-0.02, 0.34, h), step(-0.05, h) * step(h, 0.5)); } if (m > 19.0) ao *= mix(1.0, 0.5 + 0.5 * smoothstep(0.1, 1.0, mm.w), cc.y * 0.75);" +
        " float open = mix(1.0, 0.1 + door * 0.9 * smoothstep(-0.15, 0.15, door * 1.3 - 0.15 - (w.x - 24.0) / 14.0) * mix(0.34, 0.95, smoothstep(-8.0, -1.0, w.z)), ins), k = 0.5 + 0.5 * dot(n, vec3(-0.12, 0.5, 0.857)); float t = (14.0 - w.z) / max(0.05, sun.z), nl = max(0.0, dot(n, sun));" +
        " float ray1 = nl > 0.0 ? pane(w.xy + sun.xy * t, 0.05 + 0.011 * t) * shade() * (1.0 - ins) : 0.0; vec3 c = a * (mix(bounce, amb, k) * ao * open + sunC * nl * ray1); vec3 e = room(r, blur, ins);" +
        " c = mix(c, a * e * 1.5, metal); c += e * gloss * f * mix(0.55, 1.0, ao);" +
        // 가마 속의 빛: 모든 것이 스스로 달아오르고, 불길 쪽이 더 밝다
        " if (ins > 0.5) { float low = smoothstep(4.5, -4.5, w.y), wall = smoothstep(2.0, 7.0, abs(w.x - 31.0)); float face = 0.5 + 0.5 * dot(n, normalize(vec3(sign(w.x - 31.0) * 0.8, -0.35, 0.35))); vec3 own = glowC * (m > 19.0 ? 0.42 + 0.5 * pow(1.0 - nv, 2.0) + 0.24 * (0.5 - thin * 0.5) : m > 8.5 ? 0.3 + 0.12 * fbm(w.xy * 1.2) : 0.42 + 0.5 * wall * low + thin); own *= 0.55 + 0.45 * low; c += own * mix(0.7, 1.0, ao) + (a + 0.06) * glowC * face * (0.55 + 0.5 * low) * 0.8 + (a + 0.03) * blaze * (0.35 + 0.65 * face) * (0.25 + 0.75 * low) * (0.4 + 0.6 * wall); }" +
        " c = mix(c, a * 1.2, shine); c = c / (1.0 + max(0.0, max(max(c.r, c.g), c.b) - 0.72) * 0.55); gl_FragColor = vec4(pow(min(c, 1.0), vec3(1.0 / 2.2)) + (hash(gl_FragCoord.xy * 0.13) - 0.5) / 190.0, 1.0); }";
    // 불길과 김: 카메라를 보는 네모에 그린다
    var PUFF = "precision highp float; attribute vec3 p; uniform mat4 cam; uniform vec3 side, at; uniform vec2 size; varying vec2 q; void main() { q = p.xy; vec3 w = at + side * p.x * size.x + vec3(0.0, 1.0, 0.0) * p.y * size.y; gl_Position = cam * vec4(w, 1.0); }";
    var WISP = "precision highp float; varying vec2 q; uniform float time, seed, power, kind, air; uniform vec3 color; " + NOISE +
        "void main() { float y = q.y; if (kind < 0.5) { float s = time * (1.7 + 0.5 * seed), n = fbm(vec2(q.x * 1.5 + seed * 7.0, y * 1.7 - s)) * 0.65 + fbm(vec2(q.x * 3.6 - seed, y * 3.4 - s * 1.7)) * 0.35, wd = mix(0.85, 0.35, y) * (1.0 - y * 0.35), f = smoothstep(0.32, 0.78, n + 0.38 * (1.0 - y) - 0.1) * smoothstep(wd, wd * 0.25, abs(q.x + (n - 0.5) * 0.9 * y)) * smoothstep(1.0, 0.55, y) * smoothstep(0.0, 0.06, y); vec3 c = mix(mix(vec3(1.0, 0.28, 0.03), vec3(1.0, 0.72, 0.28), f), mix(vec3(0.12, 0.3, 1.0), vec3(0.55, 0.75, 1.0), f), air); gl_FragColor = vec4(c * f * power, 1.0); }" +
        " else { float n = fbm(vec2(q.x * 1.6 + sin(y * 3.0 + time * 0.5 + seed) * 0.5 + seed, y * 1.8 - time * 0.32)), f = smoothstep(0.42, 0.85, n + 0.22 * (1.0 - y)) * smoothstep(0.95, 0.1, abs(q.x)) * smoothstep(0.0, 0.18, y) * smoothstep(1.0, 0.35, y); gl_FragColor = vec4(color, f * power); } }";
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
    gl.enable(gl.DEPTH_TEST);
    for (var k = 0; k < 4; k++) gl.enableVertexAttribArray(k);
    var show = function(name) { var g = groups[name]; if (!g) return; gl.bindBuffer(gl.ARRAY_BUFFER, g.buffer); [[3, 0], [3, 3], [3, 6], [4, 9]].forEach(function(row, i) { gl.vertexAttribPointer(i, row[0], gl.FLOAT, false, FLOATS * 4, row[1] * 4); }); if (g.rib) { gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, g.rib); gl.drawElements(gl.TRIANGLES, g.count, gl.UNSIGNED_SHORT, 0); } else gl.drawArrays(gl.TRIANGLES, 0, g.count); };
    var set = function(u, name, v) { if (u[name] === undefined || v === undefined) return; if (typeof v === "number") gl.uniform1f(u[name], v); else if (v.length === 3) gl.uniform3fv(u[name], v); else if (v.length === 2) gl.uniform2fv(u[name], v); else if (v.length === 16) gl.uniformMatrix4fv(u[name], false, v); else gl.uniform4fv(u[name], v); };
    var view = null, quality = 1, FLAT = ["shell", "kiln"];

    // 상태: cam(eye, yaw, pitch, x, y, lens), focus(그림자를 뜰 자리), sun, 빛깔들, door(가마 문이 열린 정도), glowC, blaze, feet([x, y, z, 굽 반지름]), parts([이름, 표, 그릇의 겉이나 {tint, bow}]), puffs([자리, 크기, 씨, 세기, 종류, 색])
    function draw(s) {
        var r = Math.min(small ? 1.7 : 1.5, window.devicePixelRatio || 1) * quality, W = Math.round(canvas.offsetWidth * r), H = Math.round(canvas.offsetHeight * r), k;
        if (canvas.width !== W || canvas.height !== H) { canvas.width = W; canvas.height = H; }
        var c = s.cam, ratio = W / H, cp = Math.cos(c.pitch), F = c.lens, to = [Math.sin(c.yaw) * cp, Math.sin(c.pitch), -Math.cos(c.yaw) * cp], side = [Math.cos(c.yaw), 0, Math.sin(c.yaw)], up = cross(side, to), eye = c.eye;
        var n0 = 0.3, f0 = 120, zz = (f0 + n0) / (f0 - n0), zw = 2 * f0 * n0 / (f0 - n0), fx = F / ratio, M = [];
        for (k = 0; k < 3; k++) M.push(side[k] * fx + to[k] * c.x, up[k] * F + to[k] * c.y, to[k] * zz, to[k]);
        M.push(-dot(side, eye) * fx - dot(to, eye) * c.x, -dot(up, eye) * F - dot(to, eye) * c.y, -dot(to, eye) * zz - zw, -dot(to, eye));
        view = {m: M, eye: eye};
        var L = norm(s.sun), lx = norm(cross([0, 1, 0], L)), ly = cross(L, lx), size = s.wide || 7.5, D = 26, O = s.focus || [0, 0, 0], lamp = [];
        for (k = 0; k < 3; k++) lamp.push(lx[k] / size, ly[k] / size, -L[k] / D, 0); lamp.push(-dot(lx, O) / size, -dot(ly, O) / size, dot(L, O) / D, 1);
        var feet = []; for (k = 0; k < 6; k++) feet = feet.concat(s.spots && s.spots[k] || [0, 0, 0, 0]);
        var all = {eye: eye, side: side, cam: M, lamp: lamp, sun: L, feet: feet}, put = function(p) { gl.useProgram(p.pr); [s, all].forEach(function(o) { for (var name in o) if (p.u[name] !== undefined && (typeof o[name] === "number" || o[name].length)) set(p.u, name, o[name]); }); };
        var ID = move(0, 0, 0), each = function(p, test) { s.parts.forEach(function(row) { if (test && !test(row[0])) return; var o = row[2] || {}; set(p.u, "model", row[1] || ID); set(p.u, "bow", o.bow || 0); if (p === A) { set(A.u, "tint", o.tint || ONE); if (o.clayC) for (var n in o) set(A.u, n, o[n]); } show(row[0]); }); };
        gl.disable(gl.BLEND); gl.depthMask(true);
        if (!s.air && s.sunC[0] > 0.02) { gl.bindFramebuffer(gl.FRAMEBUFFER, frame); gl.viewport(0, 0, MAP, MAP); gl.clearColor(1, 1, 1, 1); gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT); put(B); each(B, function(name) { return FLAT.indexOf(name) < 0; }); gl.bindFramebuffer(gl.FRAMEBUFFER, null); }
        gl.viewport(0, 0, W, H); var b = s.air ? s.back : [0, 0, 0]; gl.clearColor(Math.pow(b[0], 1 / 2.2), Math.pow(b[1], 1 / 2.2), Math.pow(b[2], 1 / 2.2), 1); gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);
        put(A); each(A);
        if (s.puffs && s.puffs.length) { put(C); gl.enable(gl.BLEND); gl.depthMask(false); s.puffs.forEach(function(p) { gl.blendFunc(p[4] ? gl.SRC_ALPHA : gl.ONE, p[4] ? gl.ONE_MINUS_SRC_ALPHA : gl.ONE); set(C.u, "at", p[0]); set(C.u, "size", p[1]); set(C.u, "seed", p[2]); set(C.u, "power", p[3]); set(C.u, "kind", p[4]); set(C.u, "air", p[6] || 0); set(C.u, "color", p[5] || ONE); gl.bindBuffer(gl.ARRAY_BUFFER, quad); for (var i = 0; i < 4; i++) gl.vertexAttribPointer(i, 3, gl.FLOAT, false, 12, 0); gl.drawArrays(gl.TRIANGLES, 0, 6); }); gl.depthMask(true); gl.disable(gl.BLEND); }
    }

    return {
        draw: draw, group: group, pot: pot, form: form, forms: forms, blend: blend, knead: knead, skin: skin, glow: glow, hex: hex, move: move, spin: spin, times: times, apply: apply, norm: norm, KX: KX,
        shape: {patch: patch, tube: tube, pipe: pipe, orb: orb, box: box, turn: turn, curve: curve, set: function(m) { mat = m; }},
        quality: function(v) { quality = v; },
        spot: function(p) { if (!view) return null; var m = view.m, q = [0, 1, 3].map(function(k) { return m[k] * p[0] + m[4 + k] * p[1] + m[8 + k] * p[2] + m[12 + k]; }); return q[2] < 0.2 ? null : [(q[0] / q[2] * 0.5 + 0.5) * canvas.offsetWidth, (0.5 - q[1] / q[2] * 0.5) * canvas.offsetHeight]; }
    };
}
