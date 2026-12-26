// 인테리어 테마의 3D 방. 바깥 프로그램을 쓰지 않고 WebGL 로 상자와 둥근 기둥을 그린다.
// siteRoom(canvas) 는 {draw(상태), spot(자리), photo(번호, 이미지)} 를 준다. 방은 가로 6m, 세로 5m, 높이 2.6m 이고 왼쪽 벽에 창이 있다.
function siteRoom(canvas) {
    var gl = canvas.getContext("webgl", {alpha: true, antialias: true, premultipliedAlpha: true});
    if (!gl) return null;

    var small = window.innerWidth < 769, SIZE = small ? 1024 : 2048, groups = {}, now = null, turn = null, seed = 11, F = 4;
    var rand = function() { seed = (seed * 16807) % 2147483647; return seed / 2147483647; };

    // 모양 만들기: 꼭짓점마다 자리 3, 방향 3, 색 3, 재질 1(0 제 색, 1 고른 색, 2 빛나는 곳, 3 잘린 벽), 차례 1
    var push = function(p, n, c, mat, order) {
        if (turn) { p = [p[0] * turn[2] + p[2] * turn[3] + turn[0], p[1], -p[0] * turn[3] + p[2] * turn[2] + turn[1]]; n = [n[0] * turn[2] + n[2] * turn[3], n[1], -n[0] * turn[3] + n[2] * turn[2]]; }
        now.push(p[0], p[1], p[2], n[0], n[1], n[2], c[0], c[1], c[2], mat || 0, order || 0);
    };
    var hex = function(s) { var n = parseInt(s.replace("#", ""), 16); return [n >> 16 & 255, n >> 8 & 255, n & 255].map(function(v) { return Math.pow(v / 255, 2.2); }); };
    var quad = function(a, b, c, d, n, color, mat, order) { [a, b, c, a, c, d].forEach(function(p) { push(p, n, color, mat, order); }); };
    var box = function(x, y, z, w, h, d, color, mat, order, top) { // 모서리가 곧은 상자. 가운데 자리와 크기
        var X = [x - w / 2, x + w / 2], Y = [y - h / 2, y + h / 2], Z = [z - d / 2, z + d / 2];
        quad([X[0], Y[1], Z[1]], [X[1], Y[1], Z[1]], [X[1], Y[1], Z[0]], [X[0], Y[1], Z[0]], [0, 1, 0], color, top === undefined ? mat : top, order);
        quad([X[0], Y[0], Z[1]], [X[1], Y[0], Z[1]], [X[1], Y[1], Z[1]], [X[0], Y[1], Z[1]], [0, 0, 1], color, mat, order);
        quad([X[0], Y[0], Z[0]], [X[1], Y[0], Z[0]], [X[1], Y[1], Z[0]], [X[0], Y[1], Z[0]], [0, 0, -1], color, mat, order);
        quad([X[1], Y[0], Z[1]], [X[1], Y[0], Z[0]], [X[1], Y[1], Z[0]], [X[1], Y[1], Z[1]], [1, 0, 0], color, mat, order);
        quad([X[0], Y[0], Z[1]], [X[0], Y[0], Z[0]], [X[0], Y[1], Z[0]], [X[0], Y[1], Z[1]], [-1, 0, 0], color, mat, order);
    };
    var soft = function(x, y, z, w, h, d, r, color, mat, order) { // 모서리가 둥근 상자
        var half = [w / 2, h / 2, d / 2], inner = half.map(function(v) { return Math.max(0, v - r); });
        r = Math.min(r, half[0], half[1], half[2]);
        var steps = function(k) { var a = half[k]; return [-a, -a + r * 0.25, -a + r * 0.6, -a + r, a - r, a - r * 0.6, a - r * 0.25, a]; };
        for (var axis = 0; axis < 3; axis++) [-1, 1].forEach(function(side) {
            var u = (axis + 1) % 3, v = (axis + 2) % 3, U = steps(u), V = steps(v);
            var corner = function(i, j) {
                var p = [0, 0, 0]; p[axis] = half[axis] * side; p[u] = U[i]; p[v] = V[j];
                var q = p.map(function(a, k) { return Math.min(inner[k], Math.max(-inner[k], a)); }), n = p.map(function(a, k) { return a - q[k]; }), l = Math.hypot(n[0], n[1], n[2]) || 1;
                n = n.map(function(a) { return a / l; });
                push([x + q[0] + n[0] * r, y + q[1] + n[1] * r, z + q[2] + n[2] * r], n, color, mat, order);
            };
            for (var i = 0; i < 7; i++) for (var j = 0; j < 7; j++) { corner(i, j); corner(i + 1, j); corner(i + 1, j + 1); corner(i, j); corner(i + 1, j + 1); corner(i, j + 1); }
        });
    };
    var lathe = function(x, y, z, line, color, mat, order, smooth, seg) { // 돌려 깎은 모양. line 은 [높이, 반지름] 들
        seg = seg || 36;
        var slope = line.map(function(p, i) { var a = line[Math.max(0, i - 1)], b = line[Math.min(line.length - 1, i + 1)], l = Math.hypot(b[0] - a[0], b[1] - a[1]) || 1; return [(b[0] - a[0]) / l, -(b[1] - a[1]) / l]; });
        for (var i = 0; i < line.length - 1; i++) {
            var a = line[i], b = line[i + 1], l = Math.hypot(b[0] - a[0], b[1] - a[1]) || 1, flat = [(b[0] - a[0]) / l, -(b[1] - a[1]) / l];
            for (var s = 0; s < seg; s++) {
                var at = function(k, j) { var p = k ? b : a, n = smooth ? slope[i + k] : flat, t = (s + j) / seg * Math.PI * 2; push([x + Math.sin(t) * p[1], y + p[0], z + Math.cos(t) * p[1]], [Math.sin(t) * n[0], n[1], Math.cos(t) * n[0]], color, mat, order); };
                at(0, 0); at(0, 1); at(1, 1); at(0, 0); at(1, 1); at(1, 0);
            }
        }
    };
    var ball = function(r, from, to) { var list = []; for (var i = 0; i <= 18; i++) { var t = (from || 0) + ((to || Math.PI) - (from || 0)) * i / 18; list.push([-Math.cos(t) * r, Math.sin(t) * r]); } return list; };
    var leaf = function(x, y, z, way, up, len, wide, color, order) {
        var N = 9, spot = function(s, side) { var out = len * s * Math.cos(up) + 0.18 * len * s * s, h = len * (Math.sin(up) * s - 0.45 * s * s), half = wide * Math.pow(Math.sin(Math.PI * Math.min(1, s * 0.96 + 0.02)), 0.75) * side; return [x + Math.sin(way) * out + Math.cos(way) * half, y + h - Math.abs(half) * 0.25, z + Math.cos(way) * out - Math.sin(way) * half]; };
        for (var i = 0; i < N; i++) [-1, 1].forEach(function(side) {
            var a = i / N, b = (i + 1) / N, n = [Math.sin(way) * 0.35 + Math.cos(way) * 0.3 * side, 0.85, Math.cos(way) * 0.35 - Math.sin(way) * 0.3 * side];
            [[a, 0], [b, 0], [b, side], [a, 0], [b, side], [a, side]].forEach(function(q) { push(spot(q[0], q[1]), n, color, 0, order); });
        });
    };
    var group = function(name, fn) { now = []; turn = null; fn(); var b = gl.createBuffer(); gl.bindBuffer(gl.ARRAY_BUFFER, b); gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(now), gl.STATIC_DRAW); groups[name] = {buffer: b, count: now.length / 11}; now = []; };

    var GRAY = hex("#cdcbc7"), WHITE = hex("#f6f4ef"), OAK = hex("#c99a66"), DARK = hex("#2a2724"), GREEN = hex("#3f6b45"), CREAM = hex("#efe6d6"), ONE = [1, 1, 1];
    group("shell", function() {
        box(-0.07, -0.08, -0.07, 6.14, 0.16, 5.14, GRAY, 0, 0);
        box(-0.07, 1.3, -2.57, 6.14, 2.6, 0.14, GRAY, 0, 0, 3);
        box(-3.07, 0.45, 0, 0.14, 0.9, 5, GRAY, 0, 0);                 // 창 아래
        box(-3.07, 2.4, 0, 0.14, 0.4, 5, GRAY, 0, 0, 3);               // 창 위
        box(-3.07, 1.55, -2.0, 0.14, 1.3, 1.0, GRAY, 0, 0);
        box(-3.07, 1.55, 1.7, 0.14, 1.3, 1.6, GRAY, 0, 0);
        [[0.9, 0.05], [2.2, 0.05]].forEach(function(r) { box(-3.05, r[0], -0.3, 0.16, r[1], 2.4, WHITE, 0, 0); });
        [-1.5, -0.3, 0.9].forEach(function(z) { box(-3.05, 1.55, z, 0.16, 1.3, 0.05, WHITE, 0, 0); });
    });
    group("wall", function() { // 벽지와 페인트: 벽 안쪽 면
        var side = function(y0, y1, z0, z1) { quad([-2.995, y0, z1], [-2.995, y0, z0], [-2.995, y1, z0], [-2.995, y1, z1], [1, 0, 0], ONE, 1, 0); };
        side(0, 0.875, -2.5, 2.5); side(2.225, 2.6, -2.5, 2.5); side(0.875, 2.225, -2.5, -1.525); side(0.875, 2.225, 0.925, 2.5);
        quad([-3, 0, -2.495], [3, 0, -2.495], [3, 2.6, -2.495], [-3, 2.6, -2.495], [0, 0, 1], ONE, 1, 0);
    });
    group("trim", function() { box(0, 0.075, -2.48, 6, 0.09, 0.03, WHITE, 0, 0.1); box(-2.98, 0.075, 0, 0.03, 0.09, 5, WHITE, 0, 0); });
    group("board", function() {
        for (var row = 0; row < 20; row++) for (var x = -3 - rand() * 1.3; x < 3; x += 1.5) {
            var a = Math.max(-3, x), b = Math.min(3, x + 1.5), k = 0.84 + rand() * 0.3, z = -2.5 + row * 0.25 + 0.125;
            if (b - a > 0.05) box((a + b) / 2, 0.015, z, b - a - 0.012, 0.03, 0.24, [k, k * (0.97 + rand() * 0.05), k * (0.94 + rand() * 0.08)], 1, Math.min(1, (a + 3) / 6 * 0.55 + row / 20 * 0.35 + rand() * 0.1));
        }
    });
    group("tile", function() {
        for (var i = 0; i < 12; i++) for (var j = 0; j < 10; j++) { var k = 0.94 + rand() * 0.08; box(-2.75 + i * 0.5, 0.015, -2.25 + j * 0.5, 0.486, 0.03, 0.486, [k, k, k], 1, Math.min(1, (i + j) / 21 + rand() * 0.06)); }
    });
    group("sofa", function() {
        turn = [-0.25, -1.82, 1, 0];
        soft(0, 0.27, 0, 2.5, 0.24, 0.95, 0.07, ONE, 1, 0);
        soft(0, 0.6, -0.38, 2.5, 0.62, 0.24, 0.09, ONE, 1, 0.1);
        [-1.2, 1.2].forEach(function(x) { soft(x, 0.42, 0, 0.22, 0.5, 0.97, 0.09, ONE, 1, 0.15); });
        [-0.54, 0.54].forEach(function(x) { soft(x, 0.45, 0.08, 1.06, 0.2, 0.8, 0.08, [1.06, 1.06, 1.06], 1, 0.3); soft(x, 0.72, -0.2, 1.0, 0.42, 0.22, 0.1, [1.04, 1.04, 1.04], 1, 0.45); });
        [[-1.1, -0.36], [1.1, -0.36], [-1.1, 0.36], [1.1, 0.36]].forEach(function(p) { lathe(p[0], 0.03, p[1], [[0, 0.018], [0.14, 0.03]], DARK, 0, 0); });
        turn = [-1.02, -1.72, Math.cos(0.3), Math.sin(0.3)]; soft(0, 0.75, 0, 0.44, 0.42, 0.16, 0.08, CREAM, 0, 0.7);
        turn = [0.62, -1.7, Math.cos(-0.22), Math.sin(-0.22)]; soft(0, 0.71, 0, 0.5, 0.34, 0.15, 0.075, hex("#d9734a"), 0, 0.8);
    });
    group("furn", function() {
        soft(-0.15, 0.045, -0.35, 3.5, 0.03, 2.2, 0.014, hex("#e5ddcf"), 0, 0);
        [0.18, 0.34].forEach(function(r) { [-1, 1].forEach(function(s) { box(-0.15, 0.062, -0.35 + s * (1.1 - r), 3.3, 0.004, 0.03, hex("#b9ab94"), 0, 0.02); }); });
        lathe(-0.2, 0.06, -0.3, [[0, 0.3], [0.03, 0.3], [0.05, 0.09], [0.33, 0.06], [0.35, 0.06]], DARK, 0, 0.25);   // 탁자
        lathe(-0.2, 0.41, -0.3, [[0, 0], [0, 0.5], [0.012, 0.52], [0.035, 0.52], [0.045, 0.5], [0.045, 0]], OAK, 0, 0.25, false, 48);
        soft(-0.36, 0.475, -0.2, 0.3, 0.035, 0.22, 0.006, hex("#30488f"), 0, 0.5); turn = [-0.36, -0.2, Math.cos(0.3), Math.sin(0.3)]; soft(0, 0.505, 0, 0.26, 0.028, 0.19, 0.006, CREAM, 0, 0.55); turn = null;
        lathe(0.02, 0.456, -0.42, [[0, 0], [0, 0.035], [0.075, 0.045], [0.075, 0.038], [0.02, 0.03], [0.02, 0]], WHITE, 0, 0.55);
        // 창 아래 낮은 책장
        box(-2.76, 0.5, -0.3, 0.36, 0.04, 2.1, OAK, 0, 0.3); box(-2.76, 0.09, -0.3, 0.36, 0.04, 2.1, OAK, 0, 0.3);
        [-1.33, -0.65, 0.05, 0.73].forEach(function(z) { box(-2.76, 0.29, z, 0.36, 0.4, 0.035, OAK, 0, 0.3); });
        var books = ["#30488f", "#d9734a", "#efe6d6", "#3f6b45", "#e2b33e", "#8a8f98", "#b34444", "#f4f1ea"], z = -1.28;
        for (var i = 0; i < 26; i++) { var t = 0.03 + rand() * 0.028, h = 0.24 + rand() * 0.1; z += t; if (Math.abs(z + 0.65) < 0.05 || Math.abs(z - 0.05) < 0.05) z += 0.07; if (z > 0.66) break; if (z > -0.28 && z < -0.02) continue; box(-2.74, 0.11 + h / 2, z - t / 2, 0.24, h, t - 0.004, hex(books[Math.floor(rand() * 8)]), 0, 0.45 + i * 0.01); }
        lathe(-2.74, 0.52, 0.45, [[0, 0], [0, 0.07], [0.12, 0.1], [0.22, 0.05], [0.28, 0.06], [0.28, 0.045], [0.22, 0.035]], hex("#5f7fa6"), 0, 0.6, true);
        soft(-2.74, 0.545, -0.95, 0.26, 0.05, 0.2, 0.01, WHITE, 0, 0.6); soft(-2.74, 0.59, -0.95, 0.2, 0.04, 0.24, 0.01, hex("#e2b33e"), 0, 0.65);
        // 화분
        lathe(-2.5, 0.03, -2.02, [[0, 0], [0, 0.17], [0.34, 0.24], [0.36, 0.24], [0.36, 0.21], [0.3, 0.2], [0.3, 0]], hex("#e8e2d8"), 0, 0.5);
        for (i = 0; i < 24; i++) { var way = i * 2.4, up = 0.55 + (i % 5) * 0.18, h2 = 0.42 + (i / 24) * 0.85; if (Math.sin(way) < -0.55 || Math.cos(way) < -0.55) { way += 2.4; up += 0.25; } leaf(-2.5 + Math.sin(way) * 0.03, h2, -2.02 + Math.cos(way) * 0.03, way, up, 0.42 + rand() * 0.16, 0.085 + rand() * 0.03, [GREEN[0] * (0.8 + rand() * 0.7), GREEN[1] * (0.8 + rand() * 0.5), GREEN[2] * 0.9], 0.6 + i / 24 * 0.3); }
        lathe(-2.5, 0.3, -2.02, [[0, 0.022], [1.0, 0.012]], hex("#6d5136"), 0, 0.55);
        // 안락의자
        turn = [1.55, 0.6, Math.cos(-2.15), Math.sin(-2.15)];
        soft(0, 0.36, 0, 0.68, 0.15, 0.66, 0.06, CREAM, 0, 0.7);
        soft(0, 0.66, -0.31, 0.68, 0.56, 0.13, 0.06, CREAM, 0, 0.75);
        [-0.38, 0.38].forEach(function(x) { box(x, 0.56, 0.02, 0.05, 0.035, 0.72, OAK, 0, 0.7); [-0.3, 0.32].forEach(function(z) { box(x, 0.29, z, 0.04, 0.53, 0.04, OAK, 0, 0.7); }); });
        turn = [1.72, 0.58, 0.9, 0.43]; soft(0, 0.6, 0, 0.36, 0.34, 0.13, 0.065, hex("#30488f"), 0, 0.85); turn = null;
    });
    var LAMP = [1.45, 1.78, 0.45];
    var cord = function(from) { lathe(LAMP[0], from, LAMP[2], [[0, 0.007], [3.6 - from, 0.007]], DARK, 0, 0, false, 8); };
    group("cone", function() { cord(2.12); lathe(LAMP[0], LAMP[1] - 0.12, LAMP[2], [[0, 0.33], [0.05, 0.325], [0.2, 0.2], [0.34, 0.07], [0.42, 0.05], [0.47, 0.02]], ONE, 1, 0, true, 48); lathe(LAMP[0], LAMP[1] - 0.115, LAMP[2], [[0, 0.32], [0.18, 0.19], [0.3, 0]], CREAM, 2, 0, true, 48); lathe(LAMP[0], LAMP[1] - 0.05, LAMP[2], ball(0.075), CREAM, 2, 0, true); });
    group("globe", function() { cord(2.08); lathe(LAMP[0], LAMP[1], LAMP[2], ball(0.27), CREAM, 2, 0, true, 48); lathe(LAMP[0], LAMP[1] + 0.25, LAMP[2], [[0, 0.075], [0.06, 0.075], [0.06, 0]], ONE, 1, 0); });
    group("paper", function() { cord(2.02); var line = []; for (var i = 0; i <= 60; i++) { var t = i / 60; line.push([-0.2 + t * 0.42, 0.12 + 0.3 * Math.pow(Math.sin(Math.PI * (0.06 + t * 0.88)), 0.7) + (i % 5 === 0 ? 0.009 : 0)]); } lathe(LAMP[0], LAMP[1], LAMP[2], line, CREAM, 2, 0, false, 48); [-0.21, 0.225].forEach(function(y) { lathe(LAMP[0], LAMP[1] + y, LAMP[2], [[0, 0.16], [0.015, 0.16]], ONE, 1, 0); }); });
    group("can", function() { // 페인트 통과 붓
        turn = [1.2, 1.35, Math.cos(0.4), Math.sin(0.4)];
        lathe(0, 0.03, 0, [[0, 0], [0, 0.17], [0.03, 0.18], [0.32, 0.18], [0.33, 0.195], [0.36, 0.195], [0.36, 0.17], [0.31, 0.168]], hex("#e9e9e6"), 0, 0, false, 48);
        lathe(0, 0.03, 0, [[0.08, 0.182], [0.26, 0.182]], ONE, 1, 0, false, 48); lathe(0, 0.33, 0, [[0, 0.168], [0, 0]], ONE, 1, 0);
        soft(0.5, 0.05, 0.1, 0.1, 0.035, 0.34, 0.012, OAK, 0, 0.2); soft(0.5, 0.05, -0.14, 0.13, 0.045, 0.14, 0.012, hex("#b9bcc0"), 0, 0.2); soft(0.5, 0.05, -0.27, 0.125, 0.035, 0.16, 0.012, ONE, 1, 0.2);
    });
    // 벽에 걸 사진 세 장: 가운데 x, y, 너비, 높이
    var PICS = [[-1.42, 1.72, 0.78, 0.98], [-0.25, 1.75, 1.2, 0.82], [0.98, 1.7, 0.86, 0.86]];
    group("frame", function() { PICS.forEach(function(p, i) { [[0, p[3] / 2, p[2] + 0.05, 0.035], [0, -p[3] / 2, p[2] + 0.05, 0.035]].forEach(function(b) { box(p[0] + b[0], p[1] + b[1], -2.465, b[2], b[3], 0.05, DARK, 0, i * 0.3); }); [-1, 1].forEach(function(s) { box(p[0] + s * p[2] / 2, p[1], -2.465, 0.035, p[3], 0.05, DARK, 0, i * 0.3); }); }); });
    PICS.forEach(function(p, i) { group("pic" + i, function() { var x = p[2] / 2, y = p[3] / 2; [[-x, -y, 0, 0], [x, -y, 1, 0], [x, y, 1, 1], [-x, -y, 0, 0], [x, y, 1, 1], [-x, y, 0, 1]].forEach(function(q) { push([p[0] + q[0], p[1] + q[1], -2.47], [0, 0, 1], [q[2], q[3], 1], 1, i * 0.3); }); }); });
    group("ground", function() { quad([-16, -0.165, 16], [16, -0.165, 16], [16, -0.165, -16], [-16, -0.165, -16], [0, 1, 0], ONE, 0, 0); });
    group("plan", function() { [[-1, 1, 0, 0], [1, 1, 1, 0], [1, -1, 1, 1], [-1, 1, 0, 0], [1, -1, 1, 1], [-1, -1, 0, 1]].forEach(function(q) { push([q[0] * 5, 0.012, q[1] * 4.2], [0, 1, 0], [q[2], q[3], 1], 0, 0); }); });
    group("halo", function() { [[-1, -1], [1, -1], [1, 1], [-1, -1], [1, 1], [-1, 1]].forEach(function(q) { push(LAMP, [q[0], q[1], 0], ONE, 0, 0); }); });

    // 도면: 2D 로 그려서 바닥에 깐다. 1m 는 200칸
    var plan = document.createElement("canvas"), P = plan.getContext("2d");
    plan.width = 2000; plan.height = 1680;
    var X = function(x) { return (x + 5) * 200; }, Z = function(z) { return (z + 4.2) * 200; };
    var line = function(list, w, dash) { P.lineWidth = w || 3; P.setLineDash(dash || []); P.beginPath(); list.forEach(function(p, i) { P[i ? "lineTo" : "moveTo"](X(p[0]), Z(p[1])); }); P.stroke(); };
    var rect = function(x, z, w, d, r, lw, dash) { P.lineWidth = lw || 3; P.setLineDash(dash || []); P.beginPath(); P.roundRect ? P.roundRect(X(x), Z(z), w * 200, d * 200, (r || 0) * 200) : P.rect(X(x), Z(z), w * 200, d * 200); P.stroke(); };
    var ring = function(x, z, r, lw, dash) { P.lineWidth = lw || 3; P.setLineDash(dash || []); P.beginPath(); P.arc(X(x), Z(z), r * 200, 0, 7); P.stroke(); };
    P.strokeStyle = P.fillStyle = "#fff"; P.lineCap = "round";
    rect(-1.5, -2.32, 2.5, 0.98, 0.09); line([[-0.25, -2.05], [-0.25, -1.36]], 2); rect(-1.28, -2.05, 2.06, 0.7, 0.06, 2);
    rect(-1.9, -1.45, 3.5, 2.2, 0.03, 2, [14, 12]); ring(-0.2, -0.3, 0.52); ring(-0.2, -0.3, 0.06, 2);
    rect(-2.94, -1.35, 0.36, 2.1, 0); line([[-2.94, -0.65], [-2.58, -0.65]], 2); line([[-2.94, 0.05], [-2.58, 0.05]], 2);
    ring(-2.5, -2.02, 0.24); for (var i = 0; i < 9; i++) line([[-2.5, -2.02], [-2.5 + Math.sin(i * 0.7) * 0.42, -2.02 + Math.cos(i * 0.7) * 0.42]], 2);
    P.save(); P.translate(X(1.55), Z(0.6)); P.rotate(0.6); P.lineWidth = 3; P.strokeRect(-76, -72, 152, 144); P.strokeRect(-76, -72, 26, 144); P.restore();
    ring(1.45, 0.45, 0.16, 2, [6, 7]); line([[1.2, 0.45], [1.7, 0.45]], 2); line([[1.45, 0.2], [1.45, 0.7]], 2);
    line([[3, 2.4], [3, 1.5]], 3); P.lineWidth = 2; P.setLineDash([]); P.beginPath(); P.arc(X(3), Z(2.4), 180, -Math.PI / 2, -Math.PI, true); P.stroke(); line([[2.1, 2.4], [3, 2.4]], 3);
    line([[-3, 2.5], [3, 2.5]], 3); line([[3, -2.5], [3, 1.5]], 3);
    // 치수
    var mark = function(a, b, text, up) { line([a, b], 2); [a, b].forEach(function(p) { line([[p[0] - 0.06, p[1] + 0.06], [p[0] + 0.06, p[1] - 0.06]], 5); }); P.save(); P.translate((X(a[0]) + X(b[0])) / 2, (Z(a[1]) + Z(b[1])) / 2); if (up) P.rotate(-Math.PI / 2); P.font = "500 38px 'IBM Plex Sans KR', sans-serif"; P.textAlign = "center"; P.fillText(text, 0, -14); P.restore(); };
    var letters = function() {
        mark([-3, 3.05], [3, 3.05], "6,000"); mark([3.5, 2.5], [3.5, -2.5], "5,000", true); mark([-3.55, 0.9], [-3.55, -1.5], "창 2,400", true); mark([-1.5, -2.95], [1, -2.95], "소파 2,500");
        [[-3, 3.05], [3, 3.05]].forEach(function(p) { line([[p[0], 2.6], [p[0], 3.25]], 1.5); }); [-2.5, 2.5].forEach(function(z) { line([[3.1, z], [3.7, z]], 1.5); }); [-1.5, 0.9].forEach(function(z) { line([[-3.75, z], [-3.2, z]], 1.5); });
        P.font = "500 56px 'IBM Plex Sans KR', sans-serif"; P.textAlign = "left"; P.fillText("거실", X(-0.05), Z(1.6)); P.font = "400 36px 'IBM Plex Sans KR', sans-serif"; P.fillText("9.1평", X(0.52), Z(1.6));
    };
    var texture = function(source, unit) { var t = gl.createTexture(); gl.activeTexture(gl.TEXTURE0 + (unit || 0)); gl.bindTexture(gl.TEXTURE_2D, t); gl.pixelStorei(gl.UNPACK_FLIP_Y_WEBGL, true); if (source) gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, source); [gl.TEXTURE_WRAP_S, gl.TEXTURE_WRAP_T].forEach(function(k) { gl.texParameteri(gl.TEXTURE_2D, k, gl.CLAMP_TO_EDGE); }); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR); return t; };
    var planned = texture(plan), photos = [], redo = function() { letters(); gl.activeTexture(gl.TEXTURE0); gl.bindTexture(gl.TEXTURE_2D, planned); gl.pixelStorei(gl.UNPACK_FLIP_Y_WEBGL, true); gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, plan); };
    document.fonts && document.fonts.load ? document.fonts.load("500 38px 'IBM Plex Sans KR'", "창소파거실평6,000").then(redo, redo) : redo();

    // 그림자 지도 두 장: 해가 보는 방, 바로 위에서 본 방(닿는 곳의 은은한 그늘)
    var maps = [2, 3].map(function(unit) {
        var t = texture(null, unit), f = gl.createFramebuffer(), d = gl.createRenderbuffer(), size = unit === 2 ? SIZE : SIZE / 2;
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, size, size, 0, gl.RGBA, gl.UNSIGNED_BYTE, null);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.NEAREST); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.NEAREST);
        gl.bindFramebuffer(gl.FRAMEBUFFER, f); gl.framebufferTexture2D(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0, gl.TEXTURE_2D, t, 0);
        gl.bindRenderbuffer(gl.RENDERBUFFER, d); gl.renderbufferStorage(gl.RENDERBUFFER, gl.DEPTH_COMPONENT16, size, size); gl.framebufferRenderbuffer(gl.FRAMEBUFFER, gl.DEPTH_ATTACHMENT, gl.RENDERBUFFER, d);
        gl.bindFramebuffer(gl.FRAMEBUFFER, null);
        return {frame: f, size: size};
    });
    var norm = function(v) { var l = Math.hypot(v[0], v[1], v[2]); return [v[0] / l, v[1] / l, v[2] / l]; }, cross = function(a, b) { return [a[1] * b[2] - a[2] * b[1], a[2] * b[0] - a[0] * b[2], a[0] * b[1] - a[1] * b[0]]; };
    var ortho = function(way, up, half, at) { var f = norm(way), r = norm(cross(up, f)), u = cross(f, r), k = 1 / half, dot = function(a) { return a[0] * at[0] + a[1] * at[1] + a[2] * at[2]; }; return [r[0] * k, u[0] * k, -f[0] / 9, 0, r[1] * k, u[1] * k, -f[1] / 9, 0, r[2] * k, u[2] * k, -f[2] / 9, 0, -dot(r) * k, -dot(u) * k, dot(f) / 9, 1]; };
    var SUN = norm([-1, 0.98, 0.42]), lights = [ortho(SUN, [0, 1, 0], 4.9, [0, 0.9, 0]), ortho([0, 1, 0], [0, 0, -1], 3.6, [0, 1, 0])];

    var MOVE = "attribute vec3 p, n, c; attribute vec2 m; uniform float go, rise, drop;" +
        "vec3 put() { float t = clamp((go * 1.5 - m.y) / 0.5, 0.0, 1.0), k = 1.0 - pow(1.0 - t, 3.0); vec3 q = p; q.y = q.y > 0.0 ? q.y * rise : q.y; q.y += (1.0 - k) * drop - 0.05 * sin(t * 3.14159) * step(0.1, drop) * (1.0 - t); if (t <= 0.0) q.y = 99.0; return q; }";
    var VIEW = "precision highp float;" + MOVE + "uniform mat4 cam; uniform vec2 halo; varying vec3 w, nn, cc; varying vec2 mm; void main() { w = put(); nn = n; cc = c; mm = m; gl_Position = cam * vec4(w, 1.0); if (halo.x > 0.0) gl_Position.xy += n.xy * halo * gl_Position.w; }";
    var PAINT = "precision highp float; varying vec3 w, nn, cc; varying vec2 mm; uniform float kind, wipe, night, on, blue, alpha, look, rise; uniform vec3 tint, tint0, back, line, sun, lamp, eye; uniform float look0; uniform mat4 sunCam, topCam; uniform sampler2D pic, sunMap, topMap;" +
        "float hash(vec2 p) { return fract(sin(dot(p, vec2(127.1, 311.7))) * 43758.5453); }" +
        "float noise(vec2 p) { vec2 i = floor(p), f = fract(p); f = f * f * (3.0 - 2.0 * f); return mix(mix(hash(i), hash(i + vec2(1, 0)), f.x), mix(hash(i + vec2(0, 1)), hash(i + vec2(1, 1)), f.x), f.y); }" +
        "float open(vec4 c) { return dot(c, vec4(1.0, 1.0 / 255.0, 1.0 / 65025.0, 1.0 / 16581375.0)); }" +
        "float lit(sampler2D map, mat4 cam, vec3 p, float r, float bias) { vec3 q = (cam * vec4(p, 1.0)).xyz * 0.5 + 0.5; if (q.x < 0.0 || q.x > 1.0 || q.y < 0.0 || q.y > 1.0) return 1.0; float s = 0.0, a = hash(gl_FragCoord.xy) * 6.28; for (int i = 0; i < 16; i++) { float f = float(i), d = sqrt((f + 0.5) / 16.0) * r, t = a + f * 2.39996; s += step(q.z - bias, open(texture2D(map, q.xy + vec2(cos(t), sin(t)) * d))); } return s / 16.0; }" +
        "vec3 paper(float kind, vec3 c, float s, float y) { if (kind > 0.5) { float k = smoothstep(0.46, 0.5, abs(fract(s * 2.2) - 0.5) * 1.0 + 0.24); return mix(vec3(0.86, 0.82, 0.72), c, k); } return c * (0.98 + 0.04 * noise(vec2(s, y) * 40.0)); }" +
        "void main() {" +
        " vec3 n = normalize(nn);" +
        " if (kind > 9.5) { float d = length(nn.xy); float g = pow(max(0.0, 1.0 - d), 2.6) * alpha; gl_FragColor = vec4(vec3(1.0, 0.72, 0.4) * g, 0.0); return; }" +
        " if (kind > 8.5) { vec2 g = abs(fract(w.xz + 0.5) - 0.5), g5 = abs(fract(w.xz * 2.0 + 0.5) - 0.5) * 0.5; float far = 1.0 - smoothstep(4.0, 13.0, length(w.xz)), l = max((1.0 - smoothstep(0.006, 0.014, min(g.x, g.y))) * 0.42, (1.0 - smoothstep(0.004, 0.01, min(g5.x, g5.y))) * 0.18) * far * alpha; float s = (1.0 - lit(sunMap, sunCam, w, 0.006, 0.004)) * 0.2 * rise * (1.0 - night) + (1.0 - lit(topMap, topCam, w, 0.05, 0.004)) * 0.12 * rise; gl_FragColor = vec4(line * l + vec3(0.02, 0.03, 0.08) * s, l + s); return; }" +
        " if (kind > 7.5) { float a = texture2D(pic, cc.xy).a * alpha; gl_FragColor = vec4(line * a, a); return; }" +
        " vec3 a = cc; float glow = 0.0, shine = 0.0;" +
        " if (kind > 3.5) { a = pow(texture2D(pic, cc.xy).rgb, vec3(2.2)); }" +
        " else if (kind > 2.5) { float s = n.x > 0.5 ? 2.5 - w.z : 8.0 + w.x, i = floor(s / 0.34), k = clamp((wipe * 36.0 - i) / 3.2, 0.0, 1.0), y = w.y / 2.6; if (mod(i, 2.0) > 0.5) y = 1.0 - y; vec3 raw = vec3(0.6, 0.59, 0.57) * (0.9 + 0.16 * noise(vec2(s, w.y) * 3.0) + 0.06 * noise(vec2(s, w.y) * 30.0)); vec3 was = look0 < -0.5 ? raw : paper(look0, tint0, s, w.y); a = y < k + (noise(vec2(s * 26.0, i)) - 0.5) * 0.035 * step(0.001, k) * step(k, 0.999) ? paper(look, tint, s, w.y) : was; }" +
        " else if (kind > 1.5) { a = tint * cc; for (int L = 0; L < 2; L++) { float sc = L == 0 ? 9.0 : 21.0; vec2 q = w.xz * sc, id = floor(q); float r = hash(id + float(L) * 17.0); vec2 o = fract(q) - 0.5 - (vec2(hash(id + 3.1), hash(id + 7.7)) - 0.5) * 0.5; float an = r * 6.0; o = mat2(cos(an), sin(an), -sin(an), cos(an)) * o; float chip = step(abs(o.x) + abs(o.y) * 1.6, 0.12 + 0.26 * r) * step(0.4, r); vec3 cs = r > 0.86 ? vec3(0.1, 0.12, 0.16) : r > 0.7 ? vec3(0.62, 0.3, 0.18) : r > 0.55 ? vec3(0.32, 0.42, 0.36) : vec3(0.52, 0.48, 0.42); a = mix(a, cs, chip * n.y * 0.9); } shine = 0.2; }" +
        " else if (kind > 0.5) { float g = noise(vec2(w.x * 2.2 + cc.r * 91.0, w.z * 46.0 + cc.g * 33.0)), g2 = noise(vec2(w.x * 9.0, w.z * 190.0)); a = tint * cc * (0.86 + 0.2 * g + 0.1 * g2); shine = 0.14; }" +
        " else if (mm.x > 2.5) a = mix(vec3(0.03, 0.07, 0.42), vec3(1.0), blue);" +
        " else if (mm.x > 1.5) { a = cc; glow = 1.0; }" +
        " else if (mm.x > 0.5) a = cc * tint;" +
        " vec3 v = normalize(eye - w); if (dot(n, v) < 0.0 && glow < 0.5) n = -n;" +
        " float day = 1.0 - night, nl = max(0.0, dot(n, sun)), s = nl > 0.0 ? lit(sunMap, sunCam, w + n * 0.012, 0.0022, 0.0016) : 0.0, up = lit(topMap, topCam, w + n * 0.03, 0.045, 0.006), near = lit(topMap, topCam, w + n * 0.02, 0.012, 0.004);" +
        " float ao = mix(1.0, 0.45 + 0.55 * up, 0.35 + 0.65 * max(0.0, n.y));" +
        " vec3 sky = mix(vec3(0.62, 0.7, 0.84), vec3(0.9, 0.88, 0.84), 0.5 - 0.5 * n.y * 0.6) * (0.62 + 0.2 * n.y + 0.12 * n.z);" +
        " vec3 c = a * (sky * ao * mix(0.92, 0.1, night) + vec3(1.0, 0.9, 0.74) * nl * s * 1.35 * day);" +
        " c += a * vec3(0.16, 0.24, 0.5) * night * 0.17 * ao;" +
        " vec3 to = lamp - w; float d = length(to); to /= d; float ln = max(0.0, dot(n, to)) * 0.85 + 0.15; c += a * vec3(1.0, 0.68, 0.38) * on * ln * (2.5 / (0.35 + d * d)) * mix(0.55, 1.0, near) * mix(0.35, 1.0, night);" +
        " if (kind > 3.5) c += a * 0.55 * night;" + // 저녁에도 사진은 잘 보이게
        " vec3 h = normalize(v + sun); c += shine * pow(max(0.0, dot(n, h)), 40.0) * s * day; h = normalize(v + to); c += shine * vec3(1.0, 0.7, 0.4) * pow(max(0.0, dot(n, h)), 30.0) * on * night * 1.4;" +
        " if (glow > 0.5) { float f = abs(dot(normalize(nn), v)); c = mix(c, a * vec3(1.42, 1.06, 0.74) * (0.5 + 0.62 * f), on); }" +
        " c = c / (1.0 + max(max(c.r, c.g), c.b) * 0.16); c = pow(c, vec3(1.0 / 2.2));" +
        " if (mm.x > 2.5 && kind < 0.5) c = mix(c, vec3(1.0), blue); else c = mix(c, back, blue);" +
        " gl_FragColor = vec4(c, 1.0); }";
    var DEEP = "precision highp float;" + MOVE + "uniform mat4 cam; varying float z; void main() { gl_Position = cam * vec4(put(), 1.0); z = gl_Position.z * 0.5 + 0.5; }";
    var DEEP_PAINT = "precision highp float; varying float z; void main() { vec4 e = fract(min(z, 0.9999) * vec4(1.0, 255.0, 65025.0, 16581375.0)); e -= e.yzww * vec4(1.0 / 255.0, 1.0 / 255.0, 1.0 / 255.0, 0.0); gl_FragColor = e; }";
    var make = function(vs, fs) {
        var pr = gl.createProgram(), u = {};
        [[gl.VERTEX_SHADER, vs], [gl.FRAGMENT_SHADER, fs]].forEach(function(row) { var s = gl.createShader(row[0]); gl.shaderSource(s, row[1]); gl.compileShader(s); if (!gl.getShaderParameter(s, gl.COMPILE_STATUS)) console.error(gl.getShaderInfoLog(s)); gl.attachShader(pr, s); });
        ["p", "n", "c", "m"].forEach(function(name, i) { gl.bindAttribLocation(pr, i, name); });
        gl.linkProgram(pr);
        for (var i = gl.getProgramParameter(pr, gl.ACTIVE_UNIFORMS) - 1; i >= 0; i--) { var name = gl.getActiveUniform(pr, i).name; u[name] = gl.getUniformLocation(pr, name); }
        return {pr: pr, u: u};
    };
    var A = make(VIEW, PAINT), B = make(DEEP, DEEP_PAINT), last = "", eye = [0, 0, 0], view = null;
    for (var k = 0; k < 4; k++) gl.enableVertexAttribArray(k);
    gl.enable(gl.DEPTH_TEST);
    var bind = function(name) { var g = groups[name]; gl.bindBuffer(gl.ARRAY_BUFFER, g.buffer); [[3, 0], [3, 3], [3, 6], [2, 9]].forEach(function(row, i) { gl.vertexAttribPointer(i, row[0], gl.FLOAT, false, 44, row[1] * 4); }); return g.count; };
    var resize = function() { var r = Math.min(window.innerWidth < 769 ? 2 : 1.6, window.devicePixelRatio || 1), w = Math.round(canvas.offsetWidth * r), h = Math.round(canvas.offsetHeight * r); if (canvas.width !== w || canvas.height !== h) { canvas.width = w; canvas.height = h; } };

    // 상태: 보이는 것들의 목록과 카메라
    function draw(s) {
        resize();
        // 그릴 것: [묶음, 종류, 나온 정도, 떨어지는 높이, 색]
        var list = [["shell", 0, 1, 0], ["wall", 3, 1, 0], ["trim", 0, s.wall.go > 0.6 ? (s.wall.go - 0.6) * 2.5 : 0, 0.3], [s.floor.look, s.floor.look === "tile" ? 2 : 1, s.floor.go, 1.7, s.floor.tint], ["sofa", 0, s.sofa.go, 1.9, s.sofa.tint], ["furn", 0, s.furn, 1.5], [s.lamp.look, 0, s.lamp.go, 1.6, s.lamp.tint], ["can", 0, s.can, 1.2, s.wall.tint], ["frame", 0, s.pics, 0.4]].filter(function(row) { return row[2] > 0; });
        photos.forEach(function(t, i) { if (t && s.pics > 0) list.push(["pic" + i, 4, s.pics, 0.4, null, t]); });
        var key = JSON.stringify([s.rise, list.map(function(row) { return [row[0], row[2]]; })]);
        if (key !== last) {
            last = key;
            gl.useProgram(B.pr); gl.uniform1f(B.u.rise, s.rise); gl.disable(gl.BLEND);
            maps.forEach(function(map, i) {
                gl.bindFramebuffer(gl.FRAMEBUFFER, map.frame); gl.viewport(0, 0, map.size, map.size); gl.clearColor(1, 1, 1, 1); gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);
                gl.uniformMatrix4fv(B.u.cam, false, lights[i]);
                list.forEach(function(row) { if (row[1] === 3 || row[1] === 4) return; gl.uniform1f(B.u.go, row[2]); gl.uniform1f(B.u.drop, row[3]); gl.drawArrays(gl.TRIANGLES, 0, bind(row[0])); });
            });
            gl.bindFramebuffer(gl.FRAMEBUFFER, null);
        }
        var c = s.cam, ratio = canvas.width / canvas.height, cp = Math.cos(c.pitch), out = [Math.sin(c.yaw) * cp, Math.sin(c.pitch), Math.cos(c.yaw) * cp];
        eye = [0, 1, 2].map(function(k) { return c.at[k] + out[k] * c.dist; });
        var r = [Math.cos(c.yaw), 0, -Math.sin(c.yaw)], u = cross(out, r), dot = function(a) { return a[0] * eye[0] + a[1] * eye[1] + a[2] * eye[2]; }, near = Math.max(0.3, c.dist - 9), far = c.dist + 24, zz = (far + near) / (far - near), zw = 2 * far * near / (far - near), M = [], fx = F / ratio;
        for (var k = 0; k < 3; k++) M.push(r[k] * fx - out[k] * c.x, u[k] * F - out[k] * c.y, -out[k] * zz, -out[k]);
        M.push(-dot(r) * fx + dot(out) * c.x, -dot(u) * F + dot(out) * c.y, dot(out) * zz - zw, dot(out));
        view = M;
        gl.viewport(0, 0, canvas.width, canvas.height); gl.clearColor(0, 0, 0, 0); gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);
        gl.useProgram(A.pr);
        gl.uniformMatrix4fv(A.u.cam, false, M); gl.uniformMatrix4fv(A.u.sunCam, false, lights[0]); gl.uniformMatrix4fv(A.u.topCam, false, lights[1]);
        gl.uniform1i(A.u.pic, 0); gl.uniform1i(A.u.sunMap, 2); gl.uniform1i(A.u.topMap, 3);
        gl.uniform3fv(A.u.sun, SUN); gl.uniform3f(A.u.lamp, LAMP[0], LAMP[1] - 0.1, LAMP[2]); gl.uniform3fv(A.u.eye, eye); gl.uniform3fv(A.u.back, s.back); gl.uniform3fv(A.u.line, s.line);
        gl.uniform1f(A.u.rise, s.rise); gl.uniform1f(A.u.night, s.night); gl.uniform1f(A.u.on, s.lamp.on); gl.uniform1f(A.u.blue, s.blue); gl.uniform2f(A.u.halo, 0, 0);
        gl.uniform1f(A.u.wipe, s.wall.go); gl.uniform1f(A.u.look, s.wall.look === "stripe" ? 1 : 0); gl.uniform1f(A.u.look0, s.wall.old ? (s.wall.old.look === "stripe" ? 1 : 0) : -1); gl.uniform3fv(A.u.tint0, s.wall.old ? s.wall.old.tint : ONE);
        var paint = function(name, kind, go, drop, tint, alpha) { gl.uniform1f(A.u.kind, kind); gl.uniform1f(A.u.go, go); gl.uniform1f(A.u.drop, drop); gl.uniform3fv(A.u.tint, tint || ONE); gl.uniform1f(A.u.alpha, alpha === undefined ? 1 : alpha); gl.drawArrays(gl.TRIANGLES, 0, bind(name)); };
        gl.activeTexture(gl.TEXTURE0); gl.bindTexture(gl.TEXTURE_2D, planned);
        gl.enable(gl.BLEND); gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA); gl.depthMask(false);
        if (s.grid > 0) paint("ground", 9, 1, 0, null, s.grid);
        gl.disable(gl.BLEND); gl.depthMask(true);
        list.forEach(function(row) { if (row[5]) { gl.activeTexture(gl.TEXTURE0); gl.bindTexture(gl.TEXTURE_2D, row[5]); } paint(row[0], row[1], row[2], row[3], row[1] === 3 ? s.wall.tint : row[4]); });
        gl.activeTexture(gl.TEXTURE0); gl.bindTexture(gl.TEXTURE_2D, planned);
        gl.enable(gl.BLEND); gl.depthMask(false);
        if (s.plan > 0) paint("plan", 8, 1, 0, null, s.plan);
        if (s.lamp.on > 0 && s.lamp.go > 0) { gl.disable(gl.DEPTH_TEST); gl.blendFunc(gl.ONE, gl.ONE); var hs = F * 1.5 / c.dist; gl.uniform2f(A.u.halo, hs / ratio, hs); paint("halo", 10, 1, 0, null, s.lamp.on * (0.12 + 0.36 * s.night)); gl.enable(gl.DEPTH_TEST); }
        gl.disable(gl.BLEND); gl.depthMask(true);
    }

    return {
        draw: draw, hex: hex, pics: PICS,
        spot: function(p) { if (!view) return [0, 0]; var q = [0, 1, 3].map(function(k) { return view[k] * p[0] + view[4 + k] * p[1] + view[8 + k] * p[2] + view[12 + k]; }); return [(q[0] / q[2] * 0.5 + 0.5) * canvas.offsetWidth, (0.5 - q[1] / q[2] * 0.5) * canvas.offsetHeight]; },
        photo: function(i, img) { // 액자 크기에 맞게 가운데를 자른다
            var p = PICS[i], c = document.createElement("canvas"), k = p[2] / p[3], iw = img.naturalWidth, ih = img.naturalHeight, w = Math.min(iw, ih * k), h = w / k;
            c.width = 512; c.height = Math.round(512 / k); c.getContext("2d").drawImage(img, (iw - w) / 2, (ih - h) / 2, w, h, 0, 0, c.width, c.height); photos[i] = texture(c);
        }
    };
}
