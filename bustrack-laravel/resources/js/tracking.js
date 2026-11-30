import L from 'leaflet';
import { csrf, element, makeMap, socket } from './ui';
import { estimateArrival, upcomingStop } from './arrival';
import { bindWeatherPreview } from './weather';

export function setupTracking(root) {
    const T = (text, values = {}) => (translations[text] ?? text).replace(/:([a-z]+)/g, (match, key) => values[key] ?? match);
    const translations = JSON.parse(root.dataset.translations);
    const mode = root.dataset.tracking;
    const find = (name) => root.querySelector('[data-' + name + ']');
    const { map, tiles, layer } = makeMap(find('map'));
    let state, chosen, pickup, request, audio, watch, demoTimer, stream;
    let lastSent = 0;
    let page = 1;
    let nearbyPage = 1;
    let selectedStop = '';
    let pickupBus;
    let weatherPoint;
    let gpsTrip;
    let gpsTimer;
    let gpsPosition;
    const distance = (a, b) => map.distance(a, b);
    let waitPage = 1;
    let pickupPending = false;
    let search = '';
    let stopFilter = '';
    let fitted = false;
    let focusBusDetails = false;
    let socketReady = false;
    let waitIds = null;
    let lastRefresh = 0;
    let sessionStopped = false;
    let cameraVersion = 0;

    function notice(text, error = false) {
        const box = find('live-message');
        box.hidden = !text;
        box.textContent = text || '';
        box.classList.toggle('error', error);
    }

    function connection(text) {
        const status = find('connection');
        if (status.textContent !== T(text)) status.textContent = T(text);
        status.dataset.state = text === 'Connected' ? 'connected' : text === 'Polling' ? 'polling' : 'reconnecting';
    }

    function statusFor(bus) {
        if (!bus.trip_id) return 'offline';
        return Number(bus.riders) >= bus.capacity ? 'full' : 'live';
    }

    function labelFor(bus) {
        return T({ offline: 'Offline', full: 'Bus full', live: 'Live' }[statusFor(bus)]);
    }

    function busStatus(bus) {
        const status = element('span', labelFor(bus), 'pill list-status');
        status.dataset.state = statusFor(bus);
        return status;
    }

    function activeBus() {
        return mode === 'driver' ? state.own
            : state.selected || state.list.data.find((bus) => bus.id === chosen);
    }

    function pointMarker(point, text, color, radius = 8) {
        return L.circleMarker(point, { radius, color: '#fff', weight: 2, fillColor: color, fillOpacity: 1 })
            .bindTooltip(element('span', text)).addTo(layer);
    }

    function routeStops(bus) {
        return bus ? JSON.parse(bus.stops).map(({ name, lat, lng }) => ({ name, point: [Number(lat), Number(lng)] })) : [];
    }

    function updateStopSelector(bus, stops) {
        const select = find('pickup-stop');
        const stopsKey = JSON.stringify(stops);
        if (select.dataset.stops !== stopsKey) {
            select.replaceChildren(new Option(select.options[0].text, ''));
            stops.forEach((stop, index) => select.add(new Option(stop.name, String(index))));
            select.dataset.stops = stopsKey;
        }
        select.value = pickupBus === bus?.id ? selectedStop : '';
    }

    function etaText(minutes) {
        if (minutes === null) return T('Arrival estimate unavailable without a recent bus location.');
        if (minutes === 0) return T('Arriving now');
        const clock = new Intl.DateTimeFormat(document.documentElement.lang, {
            hour: 'numeric', minute: '2-digit', timeZone: 'Asia/Amman',
        }).format(new Date(Date.now() + minutes * 60000));
        return minutes + ' ' + T(minutes === 1 ? 'minute' : 'minutes') + ' · ' + clock;
    }

    function chooseBus(id, showDetails = false) {
        focusBusDetails = showDetails;
        if (pickupBus !== id) selectedStop = '';
        chosen = id;
        if (mode === 'student') {
            const bus = state.list.data.find((option) => option.id === id);
            const stops = routeStops(bus);
            const stopIndex = stops.findIndex((stop) => stop.name === stopFilter);
            if (stopIndex >= 0 && state.wait?.bus_id !== id) {
                pickupBus = id;
                pickup = stops[stopIndex].point;
                selectedStop = String(stopIndex);
            }
            find('bus-dialog').close();
            showPickupForm(false);
            find('consent').checked = false;
            find('pickup-toggle').disabled = true;
            notice('');
        }
        fitted = false;
        refresh(true);
    }

    function draw(bus) {
        layer.clearLayers();
        const points = [];
        if (bus) {
            const stops = routeStops(bus).map(({ point, name }) => {
                pointMarker(point, name, '#647fad', 5);
                points.push(point);
                return point;
            });
            if (stops.length) L.polyline(stops, { color: '#2c5fe5', weight: 4, opacity: .7, interactive: false }).addTo(layer);
        }
        const buses = mode === 'admin' ? state.list.data
            : mode === 'driver' ? [bus, ...(state.nearby?.data ?? [])].filter(Boolean) : (bus ? [bus] : []);
        for (const shown of buses) {
            if (shown.lat === null || shown.lng === null) continue;
            const coordinates = [Number(shown.lat), Number(shown.lng)];
            const marker = pointMarker(coordinates, shown.name, labelFor(shown) === T('Bus full') ? '#b64032' : '#2457df', 10);
            if (mode === 'admin') marker.on('click', () => chooseBus(shown.id));
            points.push(coordinates);
        }
        if (weatherPoint) pointMarker(weatherPoint, T('Weather for selected location'), '#9d6a18', 8);
        if (mode === 'student' && pickup && (pickupBus == null || pickupBus === bus?.id)) {
            pointMarker(pickup, T('Pickup point'), '#3868ba');
            points.push(pickup);
        }
        for (const wait of state.waits?.data ?? []) {
            const point = [Number(wait.lat), Number(wait.lng)];
            pointMarker(point, wait.name, '#d88216');
            points.push(point);
        }
        if (!fitted && points.length) {
            map.fitBounds(points, { padding: [25, 25], maxZoom: 16, animate: false });
            fitted = true;
        }
    }

    function setPagination(prefix, data) {
        const section = find(prefix + '-pages');
        if (!section) return;
        section.hidden = !data || data.last_page <= 1;
        if (!data) return;
        section.querySelector('[data-prev]').disabled = data.current_page <= 1;
        section.querySelector('[data-next]').disabled = data.current_page >= data.last_page;
        section.querySelector('[data-page-info]').textContent = data.current_page + ' / ' + data.last_page;
        section.querySelector('[data-page-range]').textContent = data.from == null ? ''
            : T(':from–:to out of :total', { from: data.from, to: data.to, total: data.total });
    }

    function drawBusList() {
        const list = find('bus-list');
        if (!list) return;
        const focused = list.contains(document.activeElement) ? document.activeElement.dataset.busId : null;
        list.replaceChildren();
        for (const bus of state.list.data) {
            const button = element('button');
            button.type = 'button';
            button.dataset.busId = bus.id;
            button.setAttribute('aria-pressed', String(bus.id === chosen));
            if (mode === 'student') drawStudentBusOption(button, bus);
            else button.append(element('span', bus.name), busStatus(bus));
            button.onclick = () => chooseBus(bus.id, true);
            list.append(button);
            if (focused === String(bus.id)) button.focus({ preventScroll: true });
        }
        if (!state.list.data.length) list.append(element('p', T('No buses found.'), 'muted'));
        setPagination('bus', state.list);
    }

    function drawStudentBusOption(button, bus) {
        const header = element('span', undefined, 'bus-option-heading');
        header.append(element('bdi', bus.name), busStatus(bus));

        const stops = routeStops(bus);
        const destination = stopFilter ? stops.find((stop) => stop.name === stopFilter) : upcomingStop(bus, stops, distance);
        const minutes = destination ? estimateArrival(bus, stops, destination.point, distance) : null;
        const eta = element('span', undefined, 'bus-option-eta');
        eta.append(element('small', T('Estimated arrival')),
            element('strong', minutes === null ? T('ETA unavailable') : etaText(minutes).split(' · ')[0]));
        if (destination) eta.append(element('bdi', destination.name, 'bus-option-stop'));

        const seats = element('span');
        const seatValue = element('strong');
        const seatCount = element('bdi', bus.trip_id ? remainingSeats(bus) + ' / ' + bus.capacity : '—');
        seatCount.dir = 'ltr';
        seatValue.append(seatCount);
        seats.append(element('small', T('Seats left')), seatValue);
        const comparison = element('span', undefined, 'bus-option-comparison');
        comparison.append(eta, seats);
        button.append(header, comparison);
    }

    function drawDetail(bus) {
        const detail = find('bus-detail');
        const content = document.createDocumentFragment();
        if (!bus) content.append(element('p', T('No buses found.'), 'muted'));
        else if (mode === 'admin') drawFleetSummary(content, bus);
        else drawRideSummary(content, bus);

        const children = Array.from(content.childNodes);
        const isUnchanged = children.length === detail.childNodes.length
            && children.every((child, index) => child.isEqualNode(detail.childNodes[index]));
        if (!isUnchanged) {
            const phoneWasFocused = detail.contains(document.activeElement) && document.activeElement.matches('a[href^="tel:"]');
            detail.replaceChildren(content);
            if (phoneWasFocused) (detail.querySelector('a[href^="tel:"]') ?? detail).focus({ preventScroll: true });
        }
        if (focusBusDetails && bus?.id === chosen) {
            focusBusDetails = false;
            detail.focus({ preventScroll: true });
            if (mode !== 'student') detail.scrollIntoView({ block: 'start', behavior: 'instant' });
        }
    }

    function drawFleetSummary(detail, bus) {
        const header = element('div', undefined, 'ride-bus-title');
        const identity = element('div');
        identity.append(element('h3', bus.name), element('p', bus.demo ? bus.route + ' · ' + T('Demo') : bus.route, 'ride-route'));
        header.append(identity, busStatus(bus));

        const stops = routeStops(bus);
        const next = upcomingStop(bus, stops, distance);
        const minutes = next ? estimateArrival(bus, stops, next.point, distance) : null;
        const eta = element('div', undefined, 'fleet-eta');
        eta.append(element('span', T('Estimated arrival')),
            element('strong', minutes === null ? T('No live location yet.') : etaText(minutes)));
        if (next) eta.append(element('small', T('Next stop') + ' · ' + next.name));

        const stats = element('div', undefined, 'fleet-stats');
        stats.append(element('span', seatLabel(bus)),
            element('span', T('Waiting students') + ' · ' + (bus.waiting_count ?? 0)));
        detail.append(header, eta, stats, driverContact(bus));
    }

    function drawRideSummary(detail, bus) {
        const stops = routeStops(bus);
        const next = upcomingStop(bus, stops, distance);
        const usePickup = mode === 'student' && pickup && (pickupBus == null || pickupBus === bus.id);
        const target = usePickup ? pickup : next?.point;

        const header = element('div', undefined, 'ride-bus-title');
        const identity = element('div');
        identity.append(element('h3', bus.name), element('p', bus.demo ? bus.route + ' · ' + T('Demo') : bus.route, 'ride-route'));
        header.append(identity, busStatus(bus));
        const stats = element('dl', undefined, 'ride-stats');
        const eta = element('div');
        eta.append(element('dt', T('Estimated arrival')));
        const etaValue = element('dd');
        const minutes = target ? estimateArrival(bus, stops, target, distance) : null;
        if (mode === 'driver') renderTimeline(stops, next);
        if (minutes !== null) {
            etaValue.append(element('bdi', etaText(minutes)));
        } else {
            etaValue.dataset.unavailable = '';
            etaValue.textContent = T('No live location yet.');
        }
        eta.append(etaValue);
        if (target) {
            const destination = usePickup
                ? (selectedStop === '' ? T('Pickup point') : stops[Number(selectedStop)]?.name ?? T('Pickup point'))
                : T('Next stop') + ' · ' + next.name;
            eta.append(element('small', destination));
        }
        const capacity = element('div');
        const remaining = remainingSeats(bus);
        const seats = element('dd');
        seats.append(element('bdi', bus.trip_id || mode === 'driver' ? remaining : '—'));
        capacity.append(element('dt', T('Seats left')), seats, element('small', T('of :capacity seats', { capacity: bus.capacity })));
        if (mode === 'driver') capacity.append(element('small', T('Passengers') + ' · ' + (bus.riders ?? 0)));
        stats.append(eta, capacity);

        detail.append(header, stats);
        if (mode === 'student') detail.append(driverContact(bus));
    }

    function driverContact(bus) {
        const contact = element('div', undefined, 'fleet-contact');
        const name = element('p', bus.driver ? T('Driver') + ' · ' : T('No driver assigned'));
        if (bus.driver) name.append(element('bdi', bus.driver));
        contact.append(name);
        if (bus.phone && /^[+\d ().-]+$/.test(bus.phone)) {
            const phone = element('a');
            phone.href = 'tel:' + bus.phone;
            phone.setAttribute('aria-label', T('Phone') + ' ' + bus.phone);
            const number = element('bdi', bus.phone);
            number.dir = 'ltr';
            phone.append(number);
            contact.append(phone);
        }
        return contact;
    }

    function seatLabel(bus) {
        return T(':available seats available out of :capacity', { available: remainingSeats(bus), capacity: bus.capacity });
    }

    function remainingSeats(bus) {
        return Math.max(0, bus.capacity - (bus.riders ?? 0));
    }

    function renderTimeline(stops, next) {
        const timeline = find('trip-timeline');
        const nodes = stops.map((stop) => {
            const item = element('li', stop.name);
            if (stop === next) item.setAttribute('aria-current', 'step');
            return item;
        });
        timeline.replaceChildren(...nodes);
    }

    function showPickupForm(open) {
        find('pickup-form').hidden = !open;
        find('pickup-toggle').setAttribute('aria-expanded', String(open));
    }

    function renderStudentPickup(bus) {
        const waiting = Boolean(state.wait);
        const reason = !bus?.trip_id ? 'Pickup is available when the bus is in service.'
            : statusFor(bus) === 'full' ? 'Bus full'
            : bus.located_at && Date.now() - Date.parse(bus.located_at) > 45000 ? 'Pickup requires a recent bus location.'
            : '';
        const toggle = find('pickup-toggle');
        toggle.hidden = waiting;
        toggle.disabled = Boolean(reason) || pickupPending;
        find('change-bus').disabled = pickupPending;
        find('wait').disabled = toggle.disabled;
        find('wait-status').hidden = !waiting;
        find('cancel-wait').hidden = !waiting;
        find('cancel-wait').disabled = pickupPending;
        const unavailable = find('wait-unavailable');
        unavailable.hidden = waiting || !reason;
        unavailable.textContent = reason ? T(reason) : '';
        if (waiting || reason) showPickupForm(false);
        const feedback = find('ride-feedback');
        const feedbackUrl = new URL(feedback.href);
        if (bus) feedbackUrl.searchParams.set('bus', bus.id);
        else feedbackUrl.searchParams.delete('bus');
        if (feedback.href !== feedbackUrl.href) feedback.href = feedbackUrl.href;
        updateStopSelector(bus, routeStops(bus));
        find('pickup-selected').hidden = !pickup || pickupBus !== bus?.id;
    }

    function render() {
        const bus = activeBus();
        drawBusList();
        drawDetail(bus);
        draw(bus);
        if (mode === 'student') renderStudentPickup(bus);
        if (mode === 'driver') {
            find('trip-idle').hidden = Boolean(bus?.trip_id);
            find('trip-active').hidden = !bus?.trip_id;
            find('gps').hidden = Boolean(bus?.demo);
            renderNearby();
            renderWaits();
            if (!bus?.trip_id) {
                stopGps();
                stopCamera();
            } else if (bus.demo && !bus.simulate_on_server && !demoTimer) {
                startDemo(bus);
            } else if (!bus.demo && gpsTrip !== bus.trip_id) {
                gpsTrip = bus.trip_id;
                startGps();
            }
        }
    }

    async function refresh(immediate = false) {
        if (sessionStopped || (!immediate && (request || Date.now() - lastRefresh < 450))) return;
        if (immediate) request?.abort();
        const controller = new AbortController();
        request = controller;
        lastRefresh = Date.now();
        const url = new URL(root.dataset.liveUrl);
        url.searchParams.set('page', page);
        url.searchParams.set('nearby_page', nearbyPage);
        url.searchParams.set('wait_page', waitPage);
        if (chosen) url.searchParams.set('bus', chosen);
        if (search) url.searchParams.set('q', search);
        if (stopFilter) url.searchParams.set('stop', stopFilter);
        try {
            const result = await fetch(url, { signal: controller.signal, headers: { Accept: 'application/json' }, cache: 'no-store' });
            if (result.status === 403 || result.status === 401) {
                sessionStopped = true;
                layer.clearLayers();
                find('bus-list')?.replaceChildren();
                find('bus-detail')?.replaceChildren();
                find('wait-list')?.replaceChildren();
                stopGps();
                stopCamera();
                for (const control of root.querySelectorAll('button, input, select')) control.disabled = true;
                notice(T('Live access unavailable.'), true);
                return;
            }
            if (!result.ok) throw new Error();
            state = await result.json();
            if (page > state.list.last_page) {
                page = state.list.last_page;
                return refresh(true);
            }
            if (!chosen && mode === 'admin') chosen = state.list.data[0]?.id;
            if (!chosen && mode === 'student') {
                chosen = (search === '' ? state.wait?.bus_id : null) ?? state.list.data[0]?.id;
                if (chosen && chosen === state.wait?.bus_id && !state.selected) return refresh(true);
            }
            if (!pickup && state.wait) {
                pickup = [Number(state.wait.lat), Number(state.wait.lng)];
                pickupBus = state.wait.bus_id;
            }
            if (nearbyPage > (state.nearby?.last_page ?? 1)) {
                nearbyPage = state.nearby?.last_page ?? 1;
                return refresh(true);
            }
            if (waitPage > (state.waits?.last_page ?? 1)) {
                waitPage = state.waits?.last_page ?? 1;
                return refresh(true);
            }
            connection(socketReady ? 'Connected' : 'Polling');
            render();
        } catch (error) {
            if (error.name !== 'AbortError') connection('Reconnecting');
        } finally {
            if (request === controller) request = null;
        }
    }

    async function send(url, data = {}, method = 'POST') {
        const response = await fetch(url, {
            method, headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify(data),
        });
        if (!response.ok) {
            const result = await response.json().catch(() => ({}));
            const message = response.status === 422 ? Object.values(result.errors ?? {}).flat()[0] : null;
            throw new Error(message || T('Unable to complete the request.'));
        }
    }

    function bindPages(kind, setPage) {
        const pagination = find(kind + '-pages');
        pagination?.querySelector('[data-prev]').addEventListener('click', () => setPage(-1));
        pagination?.querySelector('[data-next]').addEventListener('click', () => setPage(1));
    }

    bindPages('bus', (delta) => { page += delta; fitted = false; refresh(true); });
    bindPages('wait', (delta) => { waitPage += delta; fitted = false; waitIds = null; refresh(true); });
    bindPages('nearby', (delta) => { nearbyPage += delta; fitted = false; refresh(true); });

    const busSearch = find('bus-search');
    busSearch?.addEventListener('submit', (event) => {
        event.preventDefault();
        const filters = new FormData(busSearch);
        search = filters.get('q').trim();
        stopFilter = filters.get('stop') ?? '';
        page = 1;
        if (mode === 'student') {
            find('bus-list').replaceChildren(element('p', T('Loading buses…'), 'muted'));
            setPagination('bus', null);
        } else {
            chosen = null;
        }
        fitted = false;
        refresh(true);
    });
    find('stop-filter')?.addEventListener('change', () => busSearch.requestSubmit());
    find('refresh').onclick = () => refresh(true);
    tiles.on('tileerror', () => {
        find('map-error').hidden = false;
        find('map-error').textContent = T('Map tiles are unavailable.');
    });
    tiles.on('tileload', () => { find('map-error').hidden = true; });

    const previewWeather = bindWeatherPreview(root.querySelector('[data-weather-preview]'));
    if (mode === 'admin') map.on('click', ({ latlng }) => {
        weatherPoint = [latlng.lat, latlng.lng];
        previewWeather(...weatherPoint);
        if (state) draw(activeBus());
    });

    function updatePickup(point, stop = '') {
        pickup = point;
        pickupBus = chosen;
        selectedStop = stop;
        find('pickup-stop').value = stop;
        notice('');
        fitted = false;
        if (state) render();
    }

    if (mode === 'student') {
        find('change-bus').onclick = () => find('bus-dialog').showModal();
        find('pickup-toggle').onclick = () => {
            const open = find('pickup-form').hidden;
            showPickupForm(open);
            if (open) {
                notice('');
                find('pickup-stop').focus();
            }
        };
        find('close-pickup').onclick = () => {
            showPickupForm(false);
            notice('');
            find('pickup-toggle').focus();
        };
        find('pickup-stop').onchange = (event) => {
            const stop = event.target.value;
            if (stop === '') {
                pickup = null;
                selectedStop = '';
                if (state) render();
                return;
            }
            const destination = state && routeStops(activeBus())[Number(stop)];
            if (destination) updatePickup(destination.point, stop);
        };
        map.on('click', ({ latlng }) => {
            if (!find('pickup-form').hidden) updatePickup([latlng.lat, latlng.lng]);
        });
        find('get-location').onclick = () => {
            const denied = () => notice(T('Location unavailable. Select a pickup point on the map.'), true);
            if (!navigator.geolocation) return denied();
            navigator.geolocation.getCurrentPosition(({ coords }) => updatePickup([coords.latitude, coords.longitude]), denied, { timeout: 8000 });
        };
        find('wait').onclick = async () => {
            if (!pickup || pickupBus !== chosen) return notice(T('Choose a stop, use your location, or mark the pickup point on the map.'), true);
            if (!find('consent').checked) return notice(T('Check the location consent box before waiting.'), true);
            const pendingWait = { bus_id: chosen, lat: pickup[0], lng: pickup[1] };
            pickupPending = true;
            renderStudentPickup(activeBus());
            try {
                await send(root.dataset.waitUrl, { ...pendingWait, consent: true });
                state.wait = pendingWait;
                find('consent').checked = false;
                notice('');
            } catch (error) {
                notice(error.message, true);
            } finally {
                pickupPending = false;
                renderStudentPickup(activeBus());
                if (state.wait) find('cancel-wait').focus({ preventScroll: true });
                refresh(true);
            }
        };
        find('cancel-wait').onclick = async () => {
            pickupPending = true;
            renderStudentPickup(activeBus());
            try {
                await send(root.dataset.waitUrl, {}, 'DELETE');
                state.wait = null;
                pickup = null;
                pickupBus = undefined;
                selectedStop = '';
                notice(T('Waiting request cancelled.'));
            } catch (error) {
                notice(error.message, true);
            } finally {
                pickupPending = false;
                render();
                refresh(true);
            }
        };
    }

    async function updateLocation(lat, lng, speed = null) {
        if (Date.now() - lastSent < 2700) return;
        lastSent = Date.now();
        try {
            await send(root.dataset.locationUrl, { lat, lng, speed_kmh: speed == null ? null : Math.max(0, Math.min(160, speed)) });
        } catch (error) {
            notice(error.message, true);
        }
    }

    function stopGps() {
        if (watch !== undefined) navigator.geolocation.clearWatch(watch);
        watch = undefined;
        clearInterval(gpsTimer);
        gpsTimer = undefined;
        gpsPosition = null;
        clearInterval(demoTimer);
        demoTimer = undefined;
        if (find('gps')) find('gps').textContent = T('Turn on GPS');
    }

    function startDemo(bus) {
        const stops = JSON.parse(bus.stops);
        if (stops.length < 2) return notice(T('No stops to simulate.'), true);
        let step = 0;
        const move = () => {
            const a = Math.floor(step / 12);
            const ratio = (step % 12) / 12;
            const b = (a + 1) % stops.length;
            updateLocation(Number(stops[a].lat) * (1 - ratio) + Number(stops[b].lat) * ratio,
                Number(stops[a].lng) * (1 - ratio) + Number(stops[b].lng) * ratio);
            step = (step + 1) % (stops.length * 12);
        };
        move();
        demoTimer = setInterval(move, 3000);
    }

    function tone() {
        if (audio?.state !== 'running') return;
        const speaker = audio.createOscillator();
        const gain = audio.createGain();
        gain.gain.value = .13;
        speaker.frequency.value = 750;
        speaker.connect(gain).connect(audio.destination);
        speaker.start();
        speaker.stop(audio.currentTime + .23);
    }

    function renderNearby() {
        const list = find('nearby-list');
        list.replaceChildren();
        for (const bus of state.nearby?.data ?? []) {
            const row = element('li', bus.name + (bus.driver ? ' · ' + bus.driver : ''));
            const point = [Number(bus.lat), Number(bus.lng)];
            if (state.nearbyOrigin) row.append(element('bdi', (distance(state.nearbyOrigin, point) / 1000).toFixed(1) + ' km', 'pill'));
            if (bus.phone && /^[+\d ().-]+$/.test(bus.phone)) {
                const phone = element('a');
                const number = element('bdi', bus.phone);
                number.dir = 'ltr';
                phone.href = 'tel:' + bus.phone;
                phone.append(number);
                row.append(phone);
            }
            list.append(row);
        }
        if (!list.children.length) list.append(element('li', T('No nearby buses are sharing a location.'), 'muted'));
        setPagination('nearby', state.nearby);
    }

    function renderWaits() {
        const list = find('wait-list');
        list.replaceChildren();
        const waits = state.waits?.data ?? [];
        if (!waits.length) list.append(element('li', T('No waiting students.'), 'muted'));
        const newIds = waits.map((wait) => wait.id);
        if (waitIds && newIds.some((id) => !waitIds.includes(id))) {
            tone();
            notice(T('Student waiting'));
        }
        waitIds = newIds;
        for (const wait of waits) {
            const li = element('li');
            const person = element('div', undefined, 'ride-list-person');
            const bus = activeBus();
            person.append(
                element('strong', wait.name),
                element('small', T('Pickup ETA') + ' · ' + etaText(estimateArrival(bus, routeStops(bus), [Number(wait.lat), Number(wait.lng)], distance)), 'muted'),
            );
            li.append(person);
            const board = element('button', T('Board student'), 'ghost small');
            board.type = 'button';
            board.onclick = () => boarding({ wait_id: wait.id });
            li.append(board);
            list.append(li);
        }
        setPagination('wait', state.waits);
    }

    async function boarding(data) {
        try {
            await send(root.dataset.boardUrl, data);
            notice(T('Passenger boarded.'));
            if (find('board-form')) find('board-form').reset();
            refresh(true);
        } catch (error) { notice(error.message, true); }
    }

    function stopCamera() {
        cameraVersion++;
        stream?.getTracks().forEach((track) => track.stop());
        stream = undefined;
        const video = find('camera-preview');
        if (video) {
            video.hidden = true;
            video.srcObject = null;
        }
    }

    async function scan() {
        if (stream) return stopCamera();
        const video = find('camera-preview');
        const version = ++cameraVersion;
        try {
            const { default: jsQR } = await import('jsqr');
            const input = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } } });
            if (version !== cameraVersion) return input.getTracks().forEach((track) => track.stop());
            stream = input;
            video.srcObject = stream;
            video.hidden = false;
            await video.play();
            const canvas = document.createElement('canvas');
            const ctx = canvas.getContext('2d', { willReadFrequently: true });
            const read = () => {
                if (!stream || version !== cameraVersion) return;
                if (video.videoWidth && video.videoHeight) {
                    canvas.width = Math.min(640, video.videoWidth);
                    canvas.height = Math.round(canvas.width * video.videoHeight / video.videoWidth);
                    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                    const pixels = ctx.getImageData(0, 0, canvas.width, canvas.height);
                    const qr = jsQR(pixels.data, canvas.width, canvas.height, { inversionAttempts: 'dontInvert' });
                    if (qr?.data.startsWith('BT:')) {
                        stopCamera();
                        boarding({ code: qr.data });
                        return;
                    }
                }
                setTimeout(read, 150);
            };
            read();
        } catch {
            stopCamera();
            notice(T('Camera unavailable. Enter the printed code.'), true);
        }
    }

    function startGps() {
        if (watch !== undefined) return;
        if (!navigator.geolocation) return notice(T('Location is unavailable or permission was denied.'), true);
        watch = navigator.geolocation.watchPosition(
            ({ coords, timestamp }) => {
                gpsPosition = { coords, timestamp };
                find('gps').textContent = T('Stop GPS');
                updateLocation(coords.latitude, coords.longitude, coords.speed == null ? null : coords.speed * 3.6);
            },
            () => { stopGps(); notice(T('Location is unavailable or permission was denied.'), true); },
            { enableHighAccuracy: true, timeout: 15000, maximumAge: 2500 },
        );
        gpsTimer = setInterval(() => {
            if (!gpsPosition || Date.now() - gpsPosition.timestamp > 30000) return;
            const { coords } = gpsPosition;
            updateLocation(coords.latitude, coords.longitude, coords.speed == null ? null : coords.speed * 3.6);
        }, 3000);
    }

    if (mode === 'driver') {
        find('gps').onclick = () => {
            if (state?.own?.demo) return notice(T('Demo'));
            if (watch !== undefined) {
                stopGps();
                return notice(T('GPS is off.'));
            }
            startGps();
        };
        find('enable-sound').onclick = async () => {
            const Audio = window.AudioContext || window.webkitAudioContext;
            if (!Audio) return;
            audio ??= new Audio();
            await audio.resume();
            tone();
        };
        find('manual-board').onclick = () => boarding({});
        find('camera').onclick = scan;
        find('board-form').onsubmit = (event) => {
            event.preventDefault();
            boarding({ code: new FormData(event.currentTarget).get('code').trim() });
        };
    }

    const client = socket();
    if (client) {
        const channel = mode === 'driver' ? 'driver.' + root.dataset.user : 'university.' + root.dataset.university + '.buses';
        client.private(channel).listen('.dashboard.changed', () => refresh())
            .subscribed(() => { socketReady = true; connection('Connected'); refresh(); })
            .error(() => { socketReady = false; connection('Polling'); });
        client.connector.pusher.connection.bind('state_change', ({ current }) => {
            if (current !== 'connected') { socketReady = false; connection('Reconnecting'); }
        });
    }
    setInterval(() => refresh(), 3000);
    window.addEventListener('pagehide', () => { stopGps(); stopCamera(); });
    refresh(true);
}
