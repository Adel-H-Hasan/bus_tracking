import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

export const csrf = document.querySelector('meta[name="csrf-token"]')?.content;

export function element(tag, text, className) {
    const node = document.createElement(tag);
    if (text !== undefined) node.textContent = text;
    if (className) node.className = className;
    return node;
}

export function makeMap(node) {
    const map = L.map(node, { scrollWheelZoom: false }).setView([31.955, 35.909], 12);
    const tiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);
    return { map, tiles, layer: L.layerGroup().addTo(map) };
}

let echo;
export function socket() {
    if (!import.meta.env.VITE_REVERB_APP_KEY) return null;
    if (!echo) {
        window.Pusher = Pusher;
        const secure = import.meta.env.VITE_REVERB_SCHEME === 'https';
        echo = new Echo({
            broadcaster: 'reverb', key: import.meta.env.VITE_REVERB_APP_KEY,
            wsHost: import.meta.env.VITE_REVERB_HOST || location.hostname,
            wsPort: Number(import.meta.env.VITE_REVERB_PORT || 8080),
            wssPort: Number(import.meta.env.VITE_REVERB_PORT || 443), forceTLS: secure,
            enabledTransports: ['ws', 'wss'], auth: { headers: { 'X-CSRF-TOKEN': csrf } },
        });
    }
    return echo;
}
