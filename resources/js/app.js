import './bootstrap';
import * as bootstrap from 'bootstrap';
import Chart from 'chart.js/auto';
import 'leaflet/dist/leaflet.css';

window.bootstrap = bootstrap;
window.Chart = Chart;

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

document.addEventListener('DOMContentLoaded', async () => {
    const locationMapElement = document.getElementById('location-picker-map');
    const adminMapElement = document.getElementById('participation-map');
    let L = null;

    if (locationMapElement || adminMapElement) {
        const leaflet = await import('leaflet');
        L = leaflet.default;
    }

    if (locationMapElement) {
        const latitudeInput = document.getElementById('latitud');
        const longitudeInput = document.getElementById('longitud');
        const locationStatus = document.getElementById('location-status');
        const clearLocationButton = document.getElementById('clear-location');
        const initialLatitude = Number(latitudeInput.value);
        const initialLongitude = Number(longitudeInput.value);
        const hasInitialLocation = latitudeInput.value !== '' && longitudeInput.value !== '';
        const defaultCenter = [-26.84, -65.16];
        const map = L.map(locationMapElement).setView(
            hasInitialLocation ? [initialLatitude, initialLongitude] : defaultCenter,
            hasInitialLocation ? 16 : 13
        );
        let marker = null;

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        }).addTo(map);

        const setLocation = (latitude, longitude) => {
            latitudeInput.value = latitude.toFixed(7);
            longitudeInput.value = longitude.toFixed(7);
            if (marker) {
                marker.setLatLng([latitude, longitude]);
            } else {
                marker = L.circleMarker([latitude, longitude], {
                    radius: 8,
                    color: '#0d6efd',
                    fillColor: '#0d6efd',
                    fillOpacity: 0.75,
                }).addTo(map);
            }
            locationStatus.textContent = 'Ubicación aproximada seleccionada.';
        };

        if (hasInitialLocation) {
            setLocation(initialLatitude, initialLongitude);
        }

        map.on('click', (event) => setLocation(event.latlng.lat, event.latlng.lng));

        const addressInput = document.getElementById('direccion_referencia');
        const localitySelectForMap = document.getElementById('localidad_id');
        const searchLocationButton = document.getElementById('search-location');

        if (searchLocationButton && addressInput) {
            searchLocationButton.addEventListener('click', async () => {
                const address = addressInput.value.trim();
                if (!address) {
                    locationStatus.textContent = 'Escribí una calle o referencia para buscar.';
                    return;
                }

                const localityName = localitySelectForMap?.selectedOptions?.[0]?.value
                    ? localitySelectForMap.selectedOptions[0].textContent.trim()
                    : '';
                const query = [address, localityName, 'Tucumán', 'Argentina'].filter(Boolean).join(', ');

                searchLocationButton.disabled = true;
                locationStatus.textContent = 'Buscando ubicación aproximada...';

                try {
                    const url = `https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=ar&q=${encodeURIComponent(query)}`;
                    const response = await fetch(url, { headers: { Accept: 'application/json' } });
                    const results = await response.json();

                    if (Array.isArray(results) && results.length > 0) {
                        const lat = Number(results[0].lat);
                        const lon = Number(results[0].lon);
                        map.setView([lat, lon], 16);
                        setLocation(lat, lon);
                    } else {
                        locationStatus.textContent = 'No se encontró esa dirección. Podés marcarla haciendo clic en el mapa.';
                    }
                } catch {
                    locationStatus.textContent = 'No se pudo consultar el buscador. Marcá el punto manualmente en el mapa.';
                } finally {
                    searchLocationButton.disabled = false;
                }
            });
        }

        clearLocationButton.addEventListener('click', () => {
            latitudeInput.value = '';
            longitudeInput.value = '';
            if (marker) {
                map.removeLayer(marker);
                marker = null;
            }
            locationStatus.textContent = 'No se indicó una ubicación.';
        });
    }

    if (adminMapElement) {
        const points = JSON.parse(document.getElementById('map-points').textContent);
        const map = L.map(adminMapElement).setView([-26.84, -65.16], 13);

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        }).addTo(map);

        const bounds = [];
        points.forEach((point) => {
            const position = [point.lat, point.lng];
            const marker = L.circleMarker(position, {
                radius: Math.min(20, 7 + Math.log2(point.total) * 3),
                color: '#123d6a',
                fillColor: '#0d6efd',
                fillOpacity: 0.7,
                weight: 2,
            }).addTo(map);
            marker.bindTooltip(`${point.total} participación${point.total === 1 ? '' : 'es'} aproximada${point.total === 1 ? '' : 's'}`);
            bounds.push(position);
        });

        if (bounds.length > 0) {
            map.fitBounds(bounds, { padding: [24, 24], maxZoom: 15 });
        }
    }

    document.querySelectorAll('[data-neighborhood-filter]').forEach((localitySelect) => {
        const neighborhoodSelect = document.getElementById(localitySelect.dataset.neighborhoodFilter);
        if (!neighborhoodSelect) return;

        const placeholder = neighborhoodSelect.options[0]?.cloneNode(true);
        const neighborhoods = Array.from(neighborhoodSelect.options)
            .filter((option) => option.value !== '')
            .map((option) => ({
                id: option.value,
                name: option.textContent,
                localityId: option.dataset.localidadId,
            }));

        const updateNeighborhoods = (selectedId = neighborhoodSelect.value) => {
            const localityId = localitySelect.value;
            const available = neighborhoods.filter((neighborhood) =>
                !localityId || neighborhood.localityId === localityId
            );

            neighborhoodSelect.replaceChildren(placeholder.cloneNode(true));
            available.forEach((neighborhood) => {
                const option = new Option(neighborhood.name, neighborhood.id);
                option.dataset.localidadId = neighborhood.localityId;
                neighborhoodSelect.add(option);
            });

            neighborhoodSelect.value = available.some((neighborhood) => neighborhood.id === selectedId)
                ? selectedId
                : '';
        };

        localitySelect.addEventListener('change', () => updateNeighborhoods());
        neighborhoodSelect.addEventListener('change', () => {
            const selected = neighborhoods.find((neighborhood) => neighborhood.id === neighborhoodSelect.value);
            if (!selected) return;

            localitySelect.value = selected.localityId;
            updateNeighborhoods(selected.id);
        });

        updateNeighborhoods();
    });
});
