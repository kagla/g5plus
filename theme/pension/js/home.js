// 펜션 테마 첫 화면의 움직임. 값은 biz/motion.js 가 준다.
(function(m) {
    // 별. 켜진 정도(on)만큼 보이고 조금씩 깜빡인다.
    function makeStars(canvas, count) {
        var ctx = canvas.getContext("2d"), stars = [], w = 0, h = 0, on = 0, seed = 7;
        function rand() { seed = (seed * 16807) % 2147483647; return seed / 2147483647; }
        function fit() {
            var ratio = Math.min(2, window.devicePixelRatio || 1);
            w = canvas.offsetWidth; h = canvas.offsetHeight;
            canvas.width = w * ratio; canvas.height = h * ratio;
            ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
            seed = 7; stars = [];
            for (var i = 0; i < count; i++) stars.push([rand() * w, rand() * h * 0.86, 0.4 + Math.pow(rand(), 5) * 1.8, rand() * 6.3, 0.35 + rand() * 0.65]);
        }
        fit();
        window.addEventListener("resize", fit);
        return {
            set: function(n) { on = n; },
            draw: function(time) {
                ctx.clearRect(0, 0, w, h);
                if (on < 0.01) return;
                ctx.fillStyle = "#fff8e4";
                stars.forEach(function(s) {
                    ctx.globalAlpha = on * s[4] * (0.72 + 0.28 * Math.sin(time / 900 + s[3]));
                    ctx.beginPath(); ctx.arc(s[0], s[1], s[2], 0, 6.3); ctx.fill();
                });
            }
        };
    }
    function isNear(el) { var r = el.getBoundingClientRect(); return r.bottom > 0 && r.top < window.innerHeight; }

    // 1. 하루. 때마다 하늘 셋, 산 넷의 색을 정해 두고 그 사이를 섞는다.
    var day = document.querySelector(".ps_day"), html = document.documentElement;
    if (day) {
        var stage = day.querySelector(".stage"), clock = day.querySelector("time"), says = [].slice.call(day.querySelectorAll(".say li")), photos = [].slice.call(day.querySelectorAll(".win img"));
        var sun = day.querySelector(".sun"), moon = day.querySelector(".moon"), fog = day.querySelector(".fog"), title = day.querySelector("h2"), stars = makeStars(day.querySelector("canvas"), 260);
        var times = says.map(function(li) { var t = li.getAttribute("data-time").split(":").map(Number); return t[0] * 60 + t[1]; });
        var colors = [ // 시각(분), 하늘 위, 하늘 가운데, 하늘 아래, 먼 산, 산, 나무, 땅
            [400, "a9c3cd", "e3dccd", "f8e4ca", "a3b9b6", "7d9b92", "48695c", "35544a"],
            [540, "a4d1ea", "d3eaf2", "f4f3e6", "9fc3bb", "74a58f", "3f7057", "2d5a45"],
            [810, "68b3e4", "aed9ef", "e3f1ee", "8bbaa6", "5c9a7a", "33684c", "24513a"],
            [1040, "8db3d8", "f1d0a8", "f8b580", "a49593", "707267", "3b4a3e", "2b3a30"],
            [1150, "3b4778", "c86d6d", "f79d60", "62506a", "413a55", "252237", "1b192a"],
            [1230, "0f1735", "2b2f5a", "5d4a69", "20274a", "161c38", "0e1328", "0a0e1f"],
            [1350, "060a1a", "0e1735", "1b2b4c", "121b34", "0c1327", "070b19", "050814"]
        ].map(function(row) { return [row[0]].concat(row.slice(1).map(function(c) { return [0, 2, 4].map(function(i) { return parseInt(c.substr(i, 2), 16); }); })); });
        var names = ["--s1", "--s2", "--s3", "--h1", "--h2", "--h3", "--h4"];

        m.scene(day, function(p) {
            // 장면마다 잠깐 머물렀다가 다음 때로 넘어간다
            var n = times.length, step = Math.min(n - 1, p * n * 1.02), i = Math.min(n - 1, Math.floor(step)), next = Math.min(n - 1, i + 1), move = m.ease(step - i, 0.55, 1);
            var now = m.mix(times[i], times[next], move), on = move > 0.5 ? next : i;
            clock.textContent = ("0" + Math.floor(now / 60)).slice(-2) + ":" + ("0" + Math.floor(now % 60)).slice(-2);

            var k = 0;
            while (k < colors.length - 2 && now > colors[k + 1][0]) k++;
            var t = m.clamp((now - colors[k][0]) / (colors[k + 1][0] - colors[k][0]), 0, 1);
            names.forEach(function(name, j) {
                stage.style.setProperty(name, "rgb(" + [0, 1, 2].map(function(c) { return Math.round(m.mix(colors[k][j + 1][c], colors[k + 1][j + 1][c], t)); }).join(",") + ")");
            });

            var arc = m.clamp((now - 330) / (1165 - 330), 0, 1.06), rise = m.clamp((now - 1200) / 170, 0, 1);
            sun.style.transform = "translate(" + (8 + arc * 80) + "vw, " + (74 - Math.sin(arc * Math.PI) * 62) + "vh)";
            moon.style.transform = "translate(76vw, " + (64 - rise * 50) + "vh)";
            moon.style.opacity = rise;
            fog.style.opacity = 1 - m.ease(now, 400, 520);
            stars.set(m.ease(now, 1190, 1330));
            stage.classList.toggle("is_dark", now > 1095);
            title.style.opacity = 1 - m.ease(p, 0.02, 0.07);
            title.style.visibility = p > 0.075 ? "hidden" : "visible";
            clock.parentNode.style.setProperty("--in", m.calm ? 1 : m.ease(p, 0.05, 0.12));
            says.forEach(function(li, no) { li.classList.toggle("is_on", no === on && (m.calm || p > 0.07)); });
            photos.forEach(function(img, no) { img.style.clipPath = "inset(" + (no === 0 ? 0 : (1 - (no <= i ? 1 : no === next ? move : 0)) * 100).toFixed(2) + "% 0 0 0)"; });
        });
    }

    // 2. 풍등. 스크롤하면 하나씩 떠오른다.
    var night = document.querySelector(".ps_night");
    if (night) {
        var lamps = [].slice.call(night.querySelectorAll("li")), sky = makeStars(night.querySelector("canvas"), 260), at = 0, is_small = false, spot = [];
        var plan = function() {
            is_small = window.innerWidth < 769;
            // 넓은 화면은 세 줄, 좁은 화면은 두 줄에 나눠 놓는다
            spot = lamps.map(function(li, i) { return is_small ? {x: i % 2 ? 51 : 5, late: i * 0.115} : {x: [42, 79, 60.5][i % 3], late: i * 0.118}; });
        };
        var draw = function(time) {
            lamps.forEach(function(li, i) {
                var go = (at - spot[i].late + 0.12) / (is_small ? 0.42 : 0.46), sway = m.calm ? 0 : Math.sin(time / 1700 + i * 2) * 7;
                var y = 108 - go * (is_small ? 130 : 138);
                li.style.transform = "translate3d(calc(" + spot[i].x + "vw + " + sway.toFixed(1) + "px), " + y.toFixed(2) + "vh, 0) rotate(" + (sway * 0.16).toFixed(2) + "deg)";
                li.style.opacity = is_small ? m.ease(y, 26, 36) : m.ease(y, 4, 15); // 위쪽 메뉴나 제목을 지나가기 전에 사라진다
                li.style.visibility = go > -0.1 && go < 1.15 ? "visible" : "hidden";
            });
        };
        plan(); sky.set(1);
        if (m.calm) night.classList.add("is_calm");
        else {
            m.scene(night, function(p) { at = p; });
            window.addEventListener("resize", plan);
        }
    }

    // 별과 풍등은 화면에 보일 때만 그린다. 위쪽 메뉴의 글자색도 바탕에 맞춘다.
    m.tick(function(time) {
        if (day && isNear(day)) stars.draw(time);
        if (night && isNear(night)) { sky.draw(time); if (!m.calm) draw(time); }
        var dark = false, over = false;
        if (day) { var d = day.getBoundingClientRect(); if (d.top <= 40 && d.bottom > 40) over = true, dark = day.querySelector(".stage").classList.contains("is_dark"); }
        if (night) { var r = night.getBoundingClientRect(); if (r.top <= 40 && r.bottom > 40) over = dark = true; }
        html.classList.toggle("is_scene", over);
        html.classList.toggle("is_night", dark);
    });
})(siteMotion);
