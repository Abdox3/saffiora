@php
    $isRtl = \App\Support\Locale::isRtl();
    $mapId = 'saffiora-gmap-picker-'.uniqid();
@endphp

<div
    wire:ignore
    x-data="{
        lat: Number($wire.get('data.latitude') || 36.2021047),
        lng: Number($wire.get('data.longitude') || 37.1342603),
        map: null,
        marker: null,
        mapsLink: '',
        locating: false,
        ensureLeaflet(callback) {
            if (window.L) {
                callback();
                return;
            }
            if (!document.getElementById('leaflet-css')) {
                const link = document.createElement('link');
                link.id = 'leaflet-css';
                link.rel = 'stylesheet';
                link.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
                document.head.appendChild(link);
            }
            const existing = document.getElementById('leaflet-js');
            if (existing) {
                existing.addEventListener('load', callback);
                return;
            }
            const script = document.createElement('script');
            script.id = 'leaflet-js';
            script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
            script.onload = callback;
            document.head.appendChild(script);
        },
        updatePosition(newLat, newLng, pan = false) {
            this.lat = Number(newLat.toFixed(7));
            this.lng = Number(newLng.toFixed(7));
            $wire.set('data.latitude', this.lat);
            $wire.set('data.longitude', this.lng);
            if (this.marker) {
                this.marker.setLatLng([this.lat, this.lng]);
            }
            if (pan && this.map) {
                this.map.setView([this.lat, this.lng], 15);
            }
        },
        applyMapsLink() {
            const raw = (this.mapsLink || '').trim();
            const match = raw.match(/[@?&](?:q=|ll=)?(-?\d+\.\d+)\s*,\s*(-?\d+\.\d+)/) || raw.match(/(-?\d+\.\d+)\s*,\s*(-?\d+\.\d+)/);
            if (match) {
                this.updatePosition(parseFloat(match[1]), parseFloat(match[2]), true);
                this.mapsLink = '';
            }
        },
        useMyLocation() {
            if (!navigator.geolocation) return;
            this.locating = true;
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    this.locating = false;
                    this.updatePosition(pos.coords.latitude, pos.coords.longitude, true);
                },
                () => { this.locating = false; },
                { enableHighAccuracy: true, timeout: 8000 }
            );
        },
        initMap() {
            this.ensureLeaflet(() => {
                const el = document.getElementById('{{ $mapId }}');
                if (!el || this.map) return;

                this.map = L.map(el).setView([this.lat, this.lng], 14);
                L.tileLayer('https://mt1.google.com/vt/lyrs=m&x={x}&y={y}&z={z}', {
                    maxZoom: 20,
                    attribution: '© Google Maps'
                }).addTo(this.map);

                this.marker = L.marker([this.lat, this.lng], { draggable: true }).addTo(this.map);
                this.marker.on('dragend', (e) => {
                    const p = e.target.getLatLng();
                    this.updatePosition(p.lat, p.lng, false);
                });

                this.map.on('click', (e) => {
                    this.updatePosition(e.latlng.lat, e.latlng.lng, false);
                });

                setTimeout(() => this.map.invalidateSize(), 250);
            });
        }
    }"
    x-init="$nextTick(() => initMap())"
    class="space-y-3"
>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <span class="text-sm font-semibold text-gray-950 dark:text-white">
            {{ $isRtl ? 'حدد الموقع على خريطة غوغل' : 'Pin location on Google Maps' }}
        </span>
        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                @click="useMyLocation()"
                class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-white/15 dark:bg-white/5 dark:text-gray-200 cursor-pointer"
            >
                <span x-text="locating ? '{{ $isRtl ? 'جاري التحديد...' : 'Locating...' }}' : '{{ $isRtl ? 'موقعي الحالي' : 'Use my location' }}'"></span>
            </button>
            <a
                :href="'https://www.google.com/maps?q=' + lat + ',' + lng"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1.5 rounded-lg border border-amber-300/70 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800 transition hover:bg-amber-100 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300"
            >
                <span>{{ $isRtl ? 'فتح في خرائط غوغل' : 'Open in Google Maps' }}</span>
            </a>
        </div>
    </div>

    <div class="flex gap-2">
        <input
            type="text"
            x-model="mapsLink"
            @keydown.enter.prevent="applyMapsLink()"
            dir="ltr"
            placeholder="{{ $isRtl ? 'أو الصق رابط من خرائط غوغل لتحديد الموقع تلقائياً...' : 'Or paste a Google Maps link to jump straight there...' }}"
            class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs text-gray-900 focus:border-amber-500 focus:outline-none dark:border-white/15 dark:bg-white/5 dark:text-white"
        />
        <button
            type="button"
            @click="applyMapsLink()"
            class="shrink-0 rounded-lg bg-amber-500 px-3.5 py-2 text-xs font-bold text-stone-950 transition hover:bg-amber-400 cursor-pointer"
        >
            {{ $isRtl ? 'تطبيق' : 'Apply' }}
        </button>
    </div>

    <div id="{{ $mapId }}" class="h-80 w-full overflow-hidden rounded-xl border border-gray-200 shadow-2xs dark:border-white/10" style="z-index: 0;"></div>

    <p class="text-xs text-gray-500 dark:text-gray-400">
        {{ $isRtl ? 'اضغط على أي نقطة في الخريطة أو اسحب الدبوس لتحديث موقع الاستلام.' : 'Click anywhere on the map or drag the pin to set the pickup location.' }}
    </p>
</div>
