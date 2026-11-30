import L from 'leaflet';
import { element, makeMap, socket } from './ui';
import { setupTracking } from './tracking';
import { bindWeatherPreview, setupWeather } from './weather';

setupWeather();

for (const button of document.querySelectorAll('[data-password-toggle]')) {
    const field = document.getElementById(button.getAttribute('aria-controls'));
    button.hidden = false;
    button.addEventListener('click', () => {
        const showing = field.type === 'password';
        field.type = showing ? 'text' : 'password';
        button.textContent = showing ? button.dataset.hide : button.dataset.show;
        button.setAttribute('aria-pressed', String(showing));
    });
}

const overview = document.querySelector('[data-campus-overview]');
if (overview) {
    const filters = overview.querySelectorAll('[data-chart-filter]');
    const compact = window.matchMedia('(max-width: 860px), (max-height: 650px)');

    function selectChartGroup(topic) {
        overview.dataset.topic = topic;
        for (const filter of filters) {
            filter.setAttribute('aria-pressed', String(filter.dataset.chartFilter === topic));
        }
    }

    for (const filter of filters) {
        filter.addEventListener('click', () => selectChartGroup(filter.dataset.chartFilter));
    }

    function fitChartGroups() {
        if (compact.matches && overview.dataset.topic === 'all') selectChartGroup('fleet');
    }

    compact.addEventListener('change', fitChartGroups);
    fitChartGroups();
}

const search = document.querySelector('[data-workspace-search]');
if (search) {
    const input = search.querySelector('input');
    const results = search.querySelector('[id="workspace-search-results"]');
    const links = Array.from(results.querySelectorAll('a'));
    const empty = results.querySelector('[data-search-empty]');
    function filter() {
        const query = input.value.trim().toLocaleLowerCase();
        for (const link of links) link.hidden = !link.textContent.toLocaleLowerCase().includes(query);
        empty.hidden = links.some((link) => !link.hidden);
        results.hidden = false;
    }
    input.addEventListener('focus', filter);
    input.addEventListener('input', filter);
    search.addEventListener('focusout', (event) => {
        if (!search.contains(event.relatedTarget)) results.hidden = true;
    });
    input.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') results.hidden = true;
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            links.find((link) => !link.hidden)?.focus();
        }
    });
}

const menu = document.querySelector('[data-menu]');
menu?.addEventListener('click', () => {
    const open = document.querySelector('#workspace-nav').classList.toggle('is-open');
    menu.setAttribute('aria-expanded', String(open));
});
document.querySelectorAll('#workspace-nav a').forEach((link) => link.addEventListener('click', () => {
    if (menu?.getAttribute('aria-expanded') === 'true') menu.click();
}));
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && menu?.getAttribute('aria-expanded') === 'true') {
        menu.click();
        menu.focus();
    }
});
document.querySelector('[data-print]')?.addEventListener('click', () => window.print());
document.querySelector('[data-copy]')?.addEventListener('click', async () => {
    const input = document.querySelector('[data-copy-field]');
    input.select();
    await navigator.clipboard?.writeText(input.value).catch(() => {});
});

for (const picker of document.querySelectorAll('[data-picker]')) {
    const select = picker.querySelector('select');
    const search = picker.querySelector('input[type=search]');
    const previous = picker.querySelector('[data-previous]');
    const next = picker.querySelector('[data-next]');
    const info = picker.querySelector('[data-page]');
    const placeholder = select.options[0].text;
    let page = 1;
    let request;
    let debounce;

    async function load() {
        request?.abort();
        request = new AbortController();
        const url = new URL(picker.dataset.picker);
        url.searchParams.set('page', page);
        url.searchParams.set('q', search.value);
        try {
            const response = await fetch(url, { signal: request.signal, headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error();
            const result = await response.json();
            const selected = select.selectedOptions[0];
            const value = select.value;
            select.replaceChildren(new Option(placeholder, ''));
            for (const item of result.data) select.add(new Option(item.name, item.id));
            if (value && !Array.from(select.options).some((option) => option.value === value)) {
                select.add(new Option(selected.text, value));
            }
            select.value = value;
            page = result.current_page;
            previous.disabled = page <= 1;
            next.disabled = page >= result.last_page;
            info.textContent = page + ' / ' + result.last_page;
        } catch (error) {
            if (error.name !== 'AbortError') info.textContent = '—';
        }
    }

    previous.addEventListener('click', () => { if (page > 1) { page--; load(); } });
    next.addEventListener('click', () => { page++; load(); });
    search.addEventListener('input', () => {
        clearTimeout(debounce);
        debounce = setTimeout(() => { page = 1; load(); }, 250);
    });
    load();
}

for (const editor of document.querySelectorAll('[data-route-builder]')) {
    const labels = JSON.parse(editor.dataset.labels);
    const previewWeather = bindWeatherPreview(editor.querySelector('[data-weather-preview]'));
    const list = editor.querySelector('[data-stops-list]');
    const { map, layer } = makeMap(editor.querySelector('[data-map]'));

    function draw() {
        layer.clearLayers();
        const points = [];
        Array.from(list.children).forEach((row, index) => {
            const values = {};
            for (const input of row.querySelectorAll('input')) {
                input.name = 'stops[' + index + '][' + input.dataset.field + ']';
                values[input.dataset.field] = input.value;
            }
            if (values.lat !== '' && values.lng !== '' && Math.abs(Number(values.lat)) <= 90 && Math.abs(Number(values.lng)) <= 180) {
                const point = [Number(values.lat), Number(values.lng)];
                points.push(point);
                L.circleMarker(point, { radius: 6, color: '#096b57', fillOpacity: .8 })
                    .bindTooltip(element('span', values.name || String(index + 1))).addTo(layer);
            }
        });
        if (points.length > 1) L.polyline(points, { color: '#096b57' }).addTo(layer);
        editor.querySelector('[data-add-stop]').disabled = list.children.length >= 30;
        return points;
    }

    function add(stop = {}) {
        if (list.children.length >= 30) return;
        const row = element('div', undefined, 'route-stop');
        for (const field of ['name', 'lat', 'lng']) {
            const label = element('label', labels[field]);
            const input = element('input');
            input.dataset.field = field;
            input.value = stop[field] ?? '';
            input.required = true;
            if (field === 'name') {
                input.maxLength = 80;
            } else {
                input.type = 'number';
                input.step = 'any';
                input.min = field === 'lat' ? -90 : -180;
                input.max = field === 'lat' ? 90 : 180;
            }
            input.addEventListener('input', draw);
            label.append(input);
            row.append(label);
        }
        const remove = element('button', '×', 'ghost small');
        remove.type = 'button';
        remove.setAttribute('aria-label', labels.remove);
        remove.onclick = () => { row.remove(); draw(); };
        row.append(remove);
        list.append(row);
        draw();
    }

    const stops = JSON.parse(editor.dataset.stops);
    stops.forEach(add);
    const points = draw();
    if (points.length) map.fitBounds(points, { padding: [20, 20], maxZoom: 16 });
    editor.querySelector('[data-add-stop]').onclick = () => add();
    map.on('click', ({ latlng }) => {
        add({ lat: latlng.lat.toFixed(6), lng: latlng.lng.toFixed(6) });
        previewWeather(latlng.lat, latlng.lng);
    });
    list.addEventListener('change', (event) => {
        if (!['lat', 'lng'].includes(event.target.dataset.field)) return;
        const lat = event.target.closest('.route-stop').querySelector('[data-field=lat]');
        const lng = event.target.closest('.route-stop').querySelector('[data-field=lng]');
        if (lat.value && lng.value && lat.checkValidity() && lng.checkValidity()) previewWeather(Number(lat.value), Number(lng.value));
    });
}

const live = document.querySelector('[data-tracking]');
if (live) setupTracking(live);

const feedback = document.querySelector('[data-admin-feedback]');
if (feedback) {
    socket()?.private('university.' + feedback.dataset.adminFeedback + '.admin')
        .listen('.dashboard.changed', ({ reason }) => {
            if (reason === 'classification') return;
            const isUrgent = reason === 'urgent';
            if (!isUrgent && feedback.classList.contains('error')) return;
            const text = isUrgent ? feedback.dataset.urgent : feedback.dataset[reason] || feedback.dataset.feedback;
            const link = element('a', feedback.dataset.action);
            link.href = feedback.dataset.feedbackUrl;
            feedback.className = isUrgent ? 'notice error' : 'notice';
            feedback.setAttribute('role', isUrgent ? 'alert' : 'status');
            feedback.replaceChildren(document.createTextNode(text + ' '), link);
            feedback.hidden = false;
        });
}
