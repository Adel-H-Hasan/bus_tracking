export function estimateArrival(bus, stops, destination, distance, now = Date.now()) {
    if (!bus?.trip_id || bus.lat == null || bus.lng == null || !bus.located_at || now - Date.parse(bus.located_at) > 45000) return null;
    const start = [Number(bus.lat), Number(bus.lng)];
    const metres = distance(start, destination);
    if (metres <= 45) return 0;

    let remaining = metres * 1.3;
    if (stops.length >= 2) {
        const a = projectOnRoute(start, stops, distance);
        const b = projectOnRoute(destination, stops, distance);
        if (a.offset <= 250 && b.offset <= 250 && b.progress >= a.progress) {
            remaining = Math.max(metres, b.progress - a.progress + a.offset + b.offset);
        }
    }
    const measured = Number(bus.speed_kmh);
    const speed = measured >= 4 && measured <= 100 ? Math.max(12, Math.min(60, measured)) : 28;
    return Math.max(1, Math.ceil(remaining / (speed * 1000 / 60)));
}

export function upcomingStop(bus, stops, distance) {
    if (!stops.length) return null;
    if (bus.lat == null || bus.lng == null || stops.length === 1) return stops[0];
    const current = projectOnRoute([Number(bus.lat), Number(bus.lng)], stops, distance);
    let progress = 0;
    for (let i = 1; i < stops.length; i++) {
        progress += distance(stops[i - 1].point, stops[i].point);
        if (progress >= current.progress + 35) return stops[i];
    }
    return bus.demo ? stops[0] : stops.at(-1);
}

function projectOnRoute(point, stops, distance) {
    let result = { progress: 0, offset: Infinity };
    let before = 0;
    const scale = Math.cos(point[0] * Math.PI / 180);
    for (let i = 1; i < stops.length; i++) {
        const a = stops[i - 1].point;
        const b = stops[i].point;
        const dy = b[0] - a[0];
        const dx = (b[1] - a[1]) * scale;
        const length = dy * dy + dx * dx;
        const ratio = length ? Math.max(0, Math.min(1, ((point[0] - a[0]) * dy + (point[1] - a[1]) * scale * dx) / length)) : 0;
        const segment = distance(a, b);
        const offset = distance(point, [a[0] + dy * ratio, a[1] + (b[1] - a[1]) * ratio]);
        if (offset < result.offset) result = { offset, progress: before + segment * ratio };
        before += segment;
    }
    return result;
}
