// 해의 자리. siteSun(날, 위도, 경도) 는 그날의 해 뜨는 때(rise), 지는 때(set), 가장 높은 때(noon)와, 어느 때의 높이와 방향을 주는 at(시각)을 준다.
// 시각은 13.5 처럼 적은 한국 시각, 높이(alt)와 방향(az)은 라디안이다. az 는 남쪽이 0, 서쪽이 + 다.
function siteSun(date, lat, lon) {
    var R = Math.PI / 180, day = Math.round((Date.UTC(date.getFullYear(), date.getMonth(), date.getDate()) - Date.UTC(date.getFullYear(), 0, 0)) / 864e5);
    lat = (lat === undefined ? 37.55 : lat) * R; lon = lon === undefined ? 127 : lon;
    var g = 2 * Math.PI * (day - 1) / 365, tilt = 0.006918 - 0.399912 * Math.cos(g) + 0.070257 * Math.sin(g) - 0.006758 * Math.cos(2 * g) + 0.000907 * Math.sin(2 * g);
    var late = 229.18 * (0.000075 + 0.001868 * Math.cos(g) - 0.032077 * Math.sin(g) - 0.014615 * Math.cos(2 * g) - 0.040849 * Math.sin(2 * g)); // 균시차(분)
    var noon = 12 + (135 - lon) / 15 - late / 60, half = Math.acos((Math.sin(-0.833 * R) - Math.sin(lat) * Math.sin(tilt)) / (Math.cos(lat) * Math.cos(tilt))) / R / 15;
    return {noon: noon, rise: noon - half, set: noon + half, at: function(hour) {
        var H = (hour - noon) * 15 * R, alt = Math.asin(Math.sin(lat) * Math.sin(tilt) + Math.cos(lat) * Math.cos(tilt) * Math.cos(H));
        return {alt: alt, az: Math.atan2(Math.sin(H), Math.cos(H) * Math.sin(lat) - Math.tan(tilt) * Math.cos(lat))};
    }};
}
// 창에 볕이 드는지. sun 은 at() 의 값, face 는 창이 보는 방향(남 0, 서 +), o: up 창의 높이, high 앞 건물의 높이, far 앞 건물까지의 거리(미터)
// 들면 창 앞에서 본 해의 높이(라디안)를, 들지 않으면 0 을 준다
siteSun.enters = function(sun, face, o) {
    var side = Math.cos(sun.az - face); if (sun.alt <= 0 || side <= 0.03) return 0;
    var rise = Math.atan(Math.tan(sun.alt) / side); return o.up + o.far * Math.tan(rise) >= o.high ? rise : 0;
};
// 하루에 볕이 드는 때: [[시작, 끝], ...]
siteSun.hours = function(day, face, o) {
    var list = [], open = null; for (var t = Math.floor(day.rise * 20) / 20; t <= day.set + 0.05; t += 0.05) { var on = siteSun.enters(day.at(t), face, o) > 0; if (on && open === null) open = t; if (!on && open !== null) { list.push([open, t]); open = null; } } if (open !== null) list.push([open, day.set]);
    return list;
};
siteSun.FACES = {"남향": 0, "남서향": 0.7854, "서향": 1.5708, "북서향": 2.3562, "북향": 3.1416, "북동향": -2.3562, "동향": -1.5708, "남동향": -0.7854};
siteSun.clock = function(t) { t = Math.round(t * 60) / 60; var h = Math.floor(t + 1e-6), m = Math.round((t - h) * 60); return (h < 12 ? "오전 " : "오후 ") + (h > 12 ? h - 12 : h) + ":" + (m < 10 ? "0" : "") + m; };
