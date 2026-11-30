import L from 'leaflet';
import { csrf, element, makeMap } from './ui';

const alertNames = {
    thunder: 'Thunderstorms', ice: 'Snow or freezing precipitation', rain: 'Heavy precipitation',
    wind: 'Strong wind gusts', fog: 'Poor visibility or fog',
};

function condition(code) {
    if (code === 0) return 'Clear';
    if (code <= 3) return 'Cloudy';
    if (code <= 48) return 'Fog';
    if (code >= 95) return 'Thunderstorms';
    if ([71, 73, 75, 77, 85, 86].includes(code)) return 'Snow';
    return 'Rain';
}

function display(root, result, label) {
    const labels = JSON.parse(root.dataset.labels);
    const T = (key) => labels[key] ?? key;
    const target = root.querySelector('[data-weather-output]');
    const headline = element('strong', label ?? T('Weather for selected location'));
    const details = element('span', result
        ? result.temperature + ' °C · ' + T(condition(result.code)) + (result.wind_gusts === null ? '' : ' · ' + T('Wind gusts') + ' ' + result.wind_gusts + ' km/h')
        : T('Weather unavailable. Try again shortly.'));
    const line = element('div', undefined, 'weather-line');
    line.append(headline, details);
    const rows = [line];
    if (result?.stale) rows.push(element('small', T('Last available forecast')));
    if (result?.alerts.length) {
        const list = element('ul', undefined, 'weather-alerts');
        for (const entry of result.alerts) {
            const item = element('li', T(alertNames[entry.kind]));
            if (entry.time) item.append(element('bdi', ' · ' + entry.time.slice(11, 16)));
            list.append(item);
        }
        rows.push(element('strong', T('Forecast-based travel alerts')), list);
    }
    root.classList.toggle('weather-warning', Boolean(result?.alerts.length));
    target.replaceChildren(...rows);
    root.hidden = false;
}

export function bindWeatherPreview(root) {
    if (!root) return () => {};
    const labels = JSON.parse(root.dataset.labels);
    let controller;
    let timer;
    return (lat, lng) => {
        clearTimeout(timer);
        controller?.abort();
        root.hidden = false;
        root.classList.remove('weather-warning');
        root.querySelector('[data-weather-output]').textContent = labels['Checking weather…'];
        timer = setTimeout(async () => {
            controller = new AbortController();
            try {
                const response = await fetch(root.dataset.weatherPreview, {
                    method: 'POST', signal: controller.signal,
                    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: JSON.stringify({ lat, lng }),
                });
                display(root, response.ok ? (await response.json()).weather : null);
            } catch (error) {
                if (error.name !== 'AbortError') display(root, null);
            }
        }, 350);
    };
}

export function setupWeather() {
    for (const root of document.querySelectorAll('[data-campus-weather]')) {
        const load = async () => {
            const labels = JSON.parse(root.dataset.labels);
            try {
                const response = await fetch(root.dataset.campusWeather, { headers: { Accept: 'application/json' }, cache: 'no-store' });
                if (!response.ok) throw new Error();
                const result = await response.json();
                display(root, result.weather, result.label);
            } catch {
                display(root, null, labels['Campus weather']);
            }
        };
        load();
        setInterval(load, 300000);
        window.addEventListener('focus', load);
    }
    for (const form of document.querySelectorAll('[data-weather-editor]')) {
        const { map, layer } = makeMap(form.querySelector('[data-weather-map]'));
        const preview = bindWeatherPreview(form.querySelector('[data-weather-preview]'));
        const fields = [form.elements.lat, form.elements.lng];
        const select = (center = false) => {
            if (fields.some((field) => field.value === '' || !field.checkValidity())) return;
            const point = fields.map((field) => Number(field.value));
            layer.clearLayers();
            L.circleMarker(point, { radius: 9, color: '#096b57', fillOpacity: .9 }).addTo(layer);
            if (center) map.setView(point, 13);
            preview(...point);
        };
        for (const field of fields) field.addEventListener('change', () => select(true));
        map.on('click', ({ latlng }) => {
            fields[0].value = latlng.lat.toFixed(5);
            fields[1].value = latlng.lng.toFixed(5);
            select();
        });
        select(true);
    }
}
