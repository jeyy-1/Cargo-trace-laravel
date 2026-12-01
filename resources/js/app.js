import './bootstrap';

import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import Chart from 'chart.js/auto';

window.L = L;
window.Chart = Chart;

Chart.defaults.font.family = "'Instrument Sans', ui-sans-serif, system-ui, sans-serif";
Chart.defaults.font.size = 12;
Chart.defaults.color = '#64748b';
Chart.defaults.plugins.legend.labels.usePointStyle = true;
Chart.defaults.plugins.legend.labels.boxWidth = 8;
Chart.defaults.plugins.legend.labels.boxHeight = 8;
Chart.defaults.plugins.legend.labels.padding = 14;

const onReady = (callback) => {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', callback);
    } else {
        callback();
    }
};

/* -----------------------------------------------------------------
 | Dropdown menus (notification bell, user menu)
 * ----------------------------------------------------------------- */
function initDropdowns() {
    const toggles = document.querySelectorAll('[data-dropdown-toggle]');

    toggles.forEach((toggle) => {
        toggle.addEventListener('click', (event) => {
            event.stopPropagation();
            const target = document.getElementById(toggle.dataset.dropdownToggle);

            if (!target) {
                return;
            }

            const isHidden = target.classList.contains('hidden');

            document.querySelectorAll('[data-dropdown-menu]').forEach((menu) => {
                menu.classList.add('hidden');
            });

            target.classList.toggle('hidden', !isHidden);
            toggle.setAttribute('aria-expanded', String(isHidden));
        });
    });

    document.addEventListener('click', (event) => {
        if (event.target.closest('[data-dropdown-menu]') || event.target.closest('[data-dropdown-toggle]')) {
            return;
        }

        document.querySelectorAll('[data-dropdown-menu]').forEach((menu) => menu.classList.add('hidden'));
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            document.querySelectorAll('[data-dropdown-menu]').forEach((menu) => menu.classList.add('hidden'));
        }
    });
}

/* -----------------------------------------------------------------
 | Mobile sidebar
 * ----------------------------------------------------------------- */
function initSidebar() {
    const sidebar = document.getElementById('app-sidebar');
    const overlay = document.getElementById('sidebar-overlay');
    const toggles = document.querySelectorAll('[data-sidebar-toggle]');

    if (!sidebar) {
        return;
    }

    const close = () => {
        sidebar.classList.add('-translate-x-full');
        overlay?.classList.add('hidden');
    };

    const open = () => {
        sidebar.classList.remove('-translate-x-full');
        overlay?.classList.remove('hidden');
    };

    toggles.forEach((toggle) => {
        toggle.addEventListener('click', () => {
            if (sidebar.classList.contains('-translate-x-full')) {
                open();
            } else {
                close();
            }
        });
    });

    overlay?.addEventListener('click', close);

    sidebar.querySelectorAll('a').forEach((link) => link.addEventListener('click', close));
}

/* -----------------------------------------------------------------
 | Flash message dismissal
 * ----------------------------------------------------------------- */
function initFlashMessages() {
    document.querySelectorAll('[data-dismiss]').forEach((button) => {
        button.addEventListener('click', () => {
            button.closest('[data-flash]')?.remove();
        });
    });
}

/* -----------------------------------------------------------------
 | Modals
 * ----------------------------------------------------------------- */
function closeModal(modal) {
    if (!modal) {
        return;
    }

    modal.classList.add('hidden');
    document.body.classList.remove('overflow-hidden');
}

function openModal(modal) {
    if (!modal) {
        return;
    }

    modal.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
}

function initModals() {
    document.querySelectorAll('[data-modal-open]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            openModal(document.getElementById(trigger.dataset.modalOpen));
        });
    });

    document.querySelectorAll('[data-modal-close]').forEach((button) => {
        button.addEventListener('click', () => {
            button.closest('.modal-overlay')?.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        });
    });

    document.querySelectorAll('.modal-overlay').forEach((overlay) => {
        overlay.addEventListener('click', (event) => {
            if (event.target === overlay) {
                closeModal(overlay);
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            document.querySelectorAll('.modal-overlay').forEach(closeModal);
        }
    });

    if (window.__reopenModal) {
        openModal(document.getElementById(window.__reopenModal));
    }
}

/* -----------------------------------------------------------------
 | Confirmation prompts for destructive forms
 * ----------------------------------------------------------------- */
function initConfirmations() {
    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (!(form instanceof HTMLFormElement) || !form.dataset.confirm) {
            return;
        }

        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
}

/* -----------------------------------------------------------------
 | Shipment map (Leaflet + OpenStreetMap)
 * ----------------------------------------------------------------- */
const STATUS_COLORS = {
    CREATED: '#94a3b8',
    BOOKED: '#0ea5e9',
    PICKED_UP: '#8b5cf6',
    IN_TRANSIT: '#f59e0b',
    DELIVERED: '#10b981',
};

function markerIcon(letter, background, size) {
    return L.divIcon({
        className: 'ct-div-icon',
        html: `<div class="ct-marker" style="width:${size}px;height:${size}px;background:${background};font-size:${size * 0.45}px">${letter}</div>`,
        iconSize: [size, size],
        iconAnchor: [size / 2, size / 2],
    });
}

function popupNode(title, rows) {
    const wrapper = document.createElement('div');
    wrapper.style.minWidth = '170px';

    const heading = document.createElement('p');
    heading.style.margin = '0 0 4px';
    heading.style.fontWeight = '700';
    heading.style.color = '#0f172a';
    heading.textContent = title;
    wrapper.appendChild(heading);

    rows.filter(Boolean).forEach(([label, value]) => {
        if (value === null || value === undefined || value === '') {
            return;
        }

        const line = document.createElement('p');
        line.style.margin = '2px 0';
        line.style.color = '#475569';
        line.textContent = `${label}: ${value}`;
        wrapper.appendChild(line);
    });

    return wrapper;
}

function initShipmentMap(elementId, data) {
    const element = document.getElementById(elementId);

    if (!element || !data || typeof L === 'undefined') {
        return null;
    }

    const map = L.map(element, {
        scrollWheelZoom: false,
        zoomControl: true,
    });

    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);

    const bounds = [];
    const path = [];
    const hasPoint = (point) => point && point.lat !== null && point.lat !== undefined && point.lng !== null && point.lng !== undefined;

    if (hasPoint(data.origin)) {
        const latlng = [Number(data.origin.lat), Number(data.origin.lng)];
        L.marker(latlng, { icon: markerIcon('A', '#0f766e', 28) })
            .addTo(map)
            .bindPopup(popupNode('Origin', [
                ['Location', data.origin.name],
                ['City', data.origin.city],
                ['Country', data.origin.country],
            ]));
        bounds.push(latlng);
        path.push(latlng);
    }

    (data.points || []).forEach((point) => {
        if (!hasPoint(point)) {
            return;
        }

        const latlng = [Number(point.lat), Number(point.lng)];
        const color = STATUS_COLORS[point.status] || '#0ea5e9';

        L.circleMarker(latlng, {
            radius: 6,
            color: '#ffffff',
            weight: 2,
            fillColor: color,
            fillOpacity: 1,
        })
            .addTo(map)
            .bindPopup(popupNode(point.label || 'Tracking event', [
                ['Location', point.place],
                ['Time', point.time],
                ['Note', point.description],
                point.is_exception ? ['Flag', 'Exception event'] : null,
            ]));

        bounds.push(latlng);
        path.push(latlng);
    });

    if (hasPoint(data.current)) {
        const latlng = [Number(data.current.lat), Number(data.current.lng)];
        L.marker(latlng, {
            icon: L.divIcon({
                className: 'ct-div-icon',
                html: '<div class="ct-marker ct-marker-current" style="width:24px;height:24px"></div>',
                iconSize: [24, 24],
                iconAnchor: [12, 12],
            }),
            zIndexOffset: 500,
        })
            .addTo(map)
            .bindPopup(popupNode('Current position', [
                ['Status', data.current_label],
                ['Shipment', data.shipment_number],
            ]));
        bounds.push(latlng);
        path.push(latlng);
    }

    if (hasPoint(data.destination)) {
        const latlng = [Number(data.destination.lat), Number(data.destination.lng)];
        L.marker(latlng, { icon: markerIcon('B', '#4338ca', 28) })
            .addTo(map)
            .bindPopup(popupNode('Destination', [
                ['Location', data.destination.name],
                ['City', data.destination.city],
                ['Country', data.destination.country],
            ]));
        bounds.push(latlng);
        path.push(latlng);
    }

    if (path.length > 1) {
        L.polyline(path, {
            color: '#0284c7',
            weight: 2.5,
            opacity: 0.7,
            dashArray: '6 8',
        }).addTo(map);
    }

    if (bounds.length > 1) {
        map.fitBounds(bounds, { padding: [36, 36] });
    } else if (bounds.length === 1) {
        map.setView(bounds[0], 6);
    } else {
        map.setView([1.29027, 103.851959], 3);
    }

    // Keep map sized correctly after the layout settles.
    window.setTimeout(() => map.invalidateSize(), 200);

    return map;
}

/* -----------------------------------------------------------------
 | Dashboard network map (all active shipments at a glance)
 * ----------------------------------------------------------------- */
function curvedPath(from, to) {
    const [lat1, lng1] = from;
    const [lat2, lng2] = to;
    const midLat = (lat1 + lat2) / 2;
    const midLng = (lng1 + lng2) / 2;
    const bend = 0.16;
    const controlLat = midLat - (lng2 - lng1) * bend;
    const controlLng = midLng + (lat2 - lat1) * bend;
    const points = [];

    for (let step = 0; step <= 32; step++) {
        const t = step / 32;
        const u = 1 - t;
        points.push([
            u * u * lat1 + 2 * u * t * controlLat + t * t * lat2,
            u * u * lng1 + 2 * u * t * controlLng + t * t * lng2,
        ]);
    }

    return points;
}

function networkPopup(shipment) {
    const wrapper = document.createElement('div');
    wrapper.style.minWidth = '215px';

    const heading = document.createElement('a');
    heading.href = shipment.url;
    heading.textContent = shipment.number;
    heading.style.cssText = 'font-weight:700;color:#0f172a;text-decoration:none;font-size:13px;';
    wrapper.appendChild(heading);

    const route = document.createElement('p');
    route.style.cssText = 'margin:2px 0 8px;color:#475569;font-size:12px;';
    route.textContent = `${shipment.origin.code} \u2192 ${shipment.destination.code}`;
    wrapper.appendChild(route);

    const chips = document.createElement('div');
    chips.style.cssText = 'display:flex;flex-wrap:wrap;gap:4px;';

    const statusChip = document.createElement('span');
    statusChip.style.cssText = 'display:inline-flex;align-items:center;gap:5px;border-radius:9999px;background:#f8fafc;border:1px solid #e2e8f0;padding:2px 8px;font-size:11px;font-weight:600;color:#334155;';
    const statusDot = document.createElement('span');
    statusDot.style.cssText = `width:7px;height:7px;border-radius:9999px;background:${shipment.color};`;
    statusChip.append(statusDot, document.createTextNode(shipment.status_label));
    chips.appendChild(statusChip);

    if (shipment.delayed) {
        const delayChip = document.createElement('span');
        delayChip.style.cssText = `display:inline-flex;align-items:center;border-radius:9999px;padding:2px 8px;font-size:11px;font-weight:600;color:${shipment.tier_color};background:${shipment.tier_color}1a;`;
        delayChip.textContent = shipment.tier_label;
        chips.appendChild(delayChip);
    }

    wrapper.appendChild(chips);

    if (shipment.exceptions > 0) {
        const flag = document.createElement('p');
        flag.style.cssText = 'margin:6px 0 0;color:#b91c1c;font-size:11px;font-weight:600;';
        flag.textContent = `${shipment.exceptions} open exception${shipment.exceptions > 1 ? 's' : ''}`;
        wrapper.appendChild(flag);
    }

    if (shipment.customer) {
        const customer = document.createElement('p');
        customer.style.cssText = 'margin:4px 0 0;color:#64748b;font-size:11px;';
        customer.textContent = shipment.customer;
        wrapper.appendChild(customer);
    }

    const link = document.createElement('a');
    link.href = shipment.url;
    link.textContent = 'Open shipment \u2192';
    link.style.cssText = 'display:inline-block;margin-top:8px;color:#0369a1;font-size:11px;font-weight:700;text-decoration:none;';
    wrapper.appendChild(link);

    return wrapper;
}

function initNetworkMap(elementId, data) {
    const element = document.getElementById(elementId);

    if (!element || !data || !Array.isArray(data.shipments) || typeof L === 'undefined') {
        return null;
    }

    const map = L.map(element, {
        scrollWheelZoom: false,
        zoomControl: true,
        minZoom: 2,
        worldCopyJump: false,
    });

    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);

    const bounds = [];

    data.shipments.forEach((shipment) => {
        const origin = shipment.origin;
        const destination = shipment.destination;

        if (!origin || !destination) {
            return;
        }

        const originLatLng = [Number(origin.lat), Number(origin.lng)];
        const destinationLatLng = [Number(destination.lat), Number(destination.lng)];
        const popup = networkPopup(shipment);

        L.polyline(curvedPath(originLatLng, destinationLatLng), {
            color: shipment.color,
            weight: 1.6,
            opacity: 0.5,
            dashArray: '2 7',
            lineCap: 'round',
        }).addTo(map);

        const originMarker = L.circleMarker(originLatLng, {
            radius: 3.5,
            color: '#ffffff',
            weight: 1.5,
            fillColor: '#0f766e',
            fillOpacity: 1,
        })
            .addTo(map)
            .bindTooltip(`${origin.code} \u00b7 Origin`, { direction: 'top', opacity: 0.9 });

        if (!shipment.current) {
            originMarker.bindPopup(popup);
        }

        L.circleMarker(destinationLatLng, {
            radius: 3.5,
            color: '#ffffff',
            weight: 1.5,
            fillColor: '#4338ca',
            fillOpacity: 1,
        })
            .addTo(map)
            .bindTooltip(`${destination.code} \u00b7 Destination`, { direction: 'top', opacity: 0.9 });

        bounds.push(originLatLng, destinationLatLng);

        if (shipment.current) {
            const currentLatLng = [Number(shipment.current.lat), Number(shipment.current.lng)];
            const pulseColor = shipment.delayed ? shipment.tier_color : shipment.color;
            const pulse = shipment.status === 'IN_TRANSIT' || shipment.delayed;

            L.marker(currentLatLng, {
                icon: L.divIcon({
                    className: 'ct-div-icon',
                    html: `<div class="ct-net-marker${pulse ? ' ct-net-pulse' : ''}" style="background:${shipment.color};--ct-pulse:${pulseColor}"></div>`,
                    iconSize: [18, 18],
                    iconAnchor: [9, 9],
                    popupAnchor: [0, -10],
                }),
                zIndexOffset: 400,
            })
                .addTo(map)
                .bindPopup(popup)
                .bindTooltip(shipment.number, { direction: 'top', offset: [0, -8] });

            bounds.push(currentLatLng);
        }
    });

    if (bounds.length > 0) {
        map.fitBounds(bounds, { padding: [32, 32] });
    } else {
        map.setView([20, 60], 2);
    }

    window.setTimeout(() => map.invalidateSize(), 200);

    return map;
}

/* -----------------------------------------------------------------
 | Charts
 * ----------------------------------------------------------------- */
function initChart(canvasId, config) {
    const canvas = document.getElementById(canvasId);

    if (!canvas || typeof Chart === 'undefined') {
        return null;
    }

    return new Chart(canvas, config);
}

/* -----------------------------------------------------------------
 | Weather widget (Open-Meteo through our backend proxy)
 * ----------------------------------------------------------------- */
const WEATHER_ICONS = {
    sun: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-10 w-10"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.9 4.9l1.4 1.4m11.4 11.4 1.4 1.4M2 12h2m16 0h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>',
    cloud: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-10 w-10"><path d="M17.5 19a4.5 4.5 0 0 0 .4-9A6 6 0 0 0 6.2 9.5 4 4 0 0 0 7 19h10.5Z"/></svg>',
    fog: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-10 w-10"><path d="M17.5 15a4.5 4.5 0 0 0 .4-9A6 6 0 0 0 6.2 5.5 4 4 0 0 0 7 15h10.5Z"/><path d="M4 19h16M6 22h12"/></svg>',
    rain: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-10 w-10"><path d="M17.5 15a4.5 4.5 0 0 0 .4-9A6 6 0 0 0 6.2 5.5 4 4 0 0 0 7 15h10.5Z"/><path d="M8 19l-1 2m5-2-1 2m5-2-1 2"/></svg>',
    snow: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-10 w-10"><path d="M17.5 15a4.5 4.5 0 0 0 .4-9A6 6 0 0 0 6.2 5.5 4 4 0 0 0 7 15h10.5Z"/><path d="M8 19h.01M12 20h.01M16 19h.01M10 22h.01M14 22h.01"/></svg>',
    storm: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-10 w-10"><path d="M17.5 15a4.5 4.5 0 0 0 .4-9A6 6 0 0 0 6.2 5.5 4 4 0 0 0 7 15h10.5Z"/><path d="m12 16-2 4h3l-2 4"/></svg>',
};

function renderWeatherNotice(container, message) {
    container.replaceChildren();

    const box = document.createElement('div');
    box.className = 'rounded-xl bg-amber-50 px-3 py-3 text-xs font-medium text-amber-800 ring-1 ring-inset ring-amber-200';
    box.textContent = message;
    container.appendChild(box);
}

async function loadWeather(url, containerId, button) {
    const container = document.getElementById(containerId);

    if (!container) {
        return;
    }

    if (button) {
        button.disabled = true;
        button.classList.add('opacity-60');
    }

    container.replaceChildren();

    const skeleton = document.createElement('div');
    skeleton.className = 'ct-shimmer h-24 rounded-xl';
    container.appendChild(skeleton);

    try {
        const response = await fetch(url, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });

        const payload = await response.json();

        if (!payload.success) {
            renderWeatherNotice(container, payload.message || 'Weather data is not available right now.');
            return;
        }

        const weather = payload.weather || {};
        container.replaceChildren();

        const top = document.createElement('div');
        top.className = 'flex items-start justify-between gap-3';

        const primary = document.createElement('div');
        const temp = document.createElement('p');
        temp.className = 'text-3xl font-bold tracking-tight text-slate-900';
        temp.textContent = weather.temperature_c !== undefined ? `${weather.temperature_c}°C` : '—';
        primary.appendChild(temp);

        const condition = document.createElement('p');
        condition.className = 'mt-0.5 text-sm font-medium text-slate-600';
        condition.textContent = weather.condition || 'Unknown conditions';
        primary.appendChild(condition);
        top.appendChild(primary);

        const iconWrap = document.createElement('div');
        iconWrap.className = 'text-sky-500';
        iconWrap.innerHTML = WEATHER_ICONS[weather.icon] || WEATHER_ICONS.cloud;
        top.appendChild(iconWrap);
        container.appendChild(top);

        const grid = document.createElement('div');
        grid.className = 'mt-3 grid grid-cols-2 gap-2 text-xs';

        [
            ['Humidity', weather.humidity_percent !== undefined && weather.humidity_percent !== null ? `${weather.humidity_percent}%` : '—'],
            ['Wind', weather.wind_kph !== undefined && weather.wind_kph !== null ? `${weather.wind_kph} km/h` : '—'],
            ['Precipitation', weather.precipitation_mm !== undefined && weather.precipitation_mm !== null ? `${weather.precipitation_mm} mm` : '—'],
            ['Observed', weather.observed_at || '—'],
        ].forEach(([label, value]) => {
            const cell = document.createElement('div');
            cell.className = 'rounded-lg bg-slate-50 px-2.5 py-2 ring-1 ring-inset ring-slate-100';

            const key = document.createElement('p');
            key.className = 'text-[10px] font-semibold uppercase tracking-wide text-slate-400';
            key.textContent = label;

            const val = document.createElement('p');
            val.className = 'mt-0.5 font-semibold text-slate-700';
            val.textContent = value;

            cell.append(key, val);
            grid.appendChild(cell);
        });

        container.appendChild(grid);

        const footer = document.createElement('p');
        footer.className = 'mt-3 text-[11px] text-slate-400';
        footer.textContent = `${payload.location_label || 'Shipment position'} · ${weather.provider || 'Weather provider'}`;
        container.appendChild(footer);
    } catch (error) {
        renderWeatherNotice(container, 'Weather service could not be reached. Shipment tracking is unaffected.');
    } finally {
        if (button) {
            button.disabled = false;
            button.classList.remove('opacity-60');
        }
    }
}

/* -----------------------------------------------------------------
 | Shipment item repeater
 * ----------------------------------------------------------------- */
function initItemRepeater() {
    const rows = document.getElementById('item-rows');
    const template = document.getElementById('item-row-template');
    const addButton = document.getElementById('add-item');

    if (!rows || !template) {
        return;
    }

    let counter = rows.querySelectorAll('[data-item-row]').length;

    const addRow = () => {
        const html = template.innerHTML.replaceAll('__INDEX__', String(counter++));
        const holder = document.createElement('div');
        holder.innerHTML = html.trim();
        rows.appendChild(holder.firstElementChild);
    };

    addButton?.addEventListener('click', addRow);

    rows.addEventListener('click', (event) => {
        const button = event.target.closest('[data-remove-item]');

        if (!button) {
            return;
        }

        const row = button.closest('[data-item-row]');
        const allRows = rows.querySelectorAll('[data-item-row]');

        if (allRows.length <= 1) {
            row.querySelectorAll('input').forEach((input) => {
                input.value = '';
            });

            return;
        }

        row.remove();
    });

    if (rows.querySelectorAll('[data-item-row]').length === 0) {
        addRow();
    }
}

/* -----------------------------------------------------------------
 | Geocode helper for the location form (Nominatim via backend)
 * ----------------------------------------------------------------- */
function initGeocodeButtons() {
    document.querySelectorAll('[data-geocode]').forEach((button) => {
        button.addEventListener('click', async () => {
            const form = button.closest('form');
            const queryInput = form?.querySelector('[data-geocode-query]');
            const status = form?.querySelector('[data-geocode-status]');
            const query = queryInput?.value?.trim();

            if (!query || query.length < 3) {
                if (status) {
                    status.textContent = 'Type at least 3 characters (for example: Port of Rotterdam).';
                    status.className = 'mt-1 text-xs font-medium text-amber-600';
                }

                return;
            }

            button.disabled = true;
            button.classList.add('opacity-60');

            if (status) {
                status.textContent = 'Looking up coordinates…';
                status.className = 'mt-1 text-xs text-slate-500';
            }

            try {
                const url = new URL(button.dataset.geocode, window.location.origin);
                url.searchParams.set('q', query);

                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });

                const payload = await response.json();

                if (!payload.success) {
                    if (status) {
                        status.textContent = payload.message || 'Coordinates not found.';
                        status.className = 'mt-1 text-xs font-medium text-amber-600';
                    }

                    return;
                }

                const result = payload.result;
                const setValue = (name, value) => {
                    const field = form.querySelector(`[name="${name}"]`);

                    if (field && value) {
                        field.value = value;
                    }
                };

                setValue('latitude', result.latitude);
                setValue('longitude', result.longitude);
                setValue('country_code', result.country_code);
                setValue('country', result.country);
                setValue('city', result.city);

                if (status) {
                    status.textContent = `Matched: ${result.display_name}`;
                    status.className = 'mt-1 text-xs font-medium text-emerald-600';
                }
            } catch (error) {
                if (status) {
                    status.textContent = 'Geocoding service is unavailable. Enter coordinates manually.';
                    status.className = 'mt-1 text-xs font-medium text-amber-600';
                }
            } finally {
                button.disabled = false;
                button.classList.remove('opacity-60');
            }
        });
    });
}

/* -----------------------------------------------------------------
 | Bootstrap everything
 * ----------------------------------------------------------------- */
onReady(() => {
    initDropdowns();
    initSidebar();
    initFlashMessages();
    initModals();
    initConfirmations();
    initItemRepeater();
    initGeocodeButtons();
});

window.CargoTrace = {
    map: initShipmentMap,
    networkMap: initNetworkMap,
    chart: initChart,
    loadWeather,
    openModal,
    closeModal,
};
