<?php
// user/home.php
$page_title = 'Super-App Home';
$active_tab = 'home';
require_once __DIR__ . '/../includes/header.php';
require_user_login();
?>

<!-- Quick Services Grid -->
<div style="padding: 15px 15px 5px 15px;">
    <h2 style="font-size: 20px; font-weight: 700; margin-bottom: 5px;">Where to go?</h2>
    <p style="font-size: 13px; color: var(--text-secondary);">Select a service to start your journey</p>
</div>

<div class="service-grid">
    <a href="#booking-panel" class="service-card" onclick="focusOnRide()">
        <i class="ri-car-fill" style="color: #00f2fe;"></i>
        <span>Book Ride</span>
    </a>
    <a href="/user/hotels.php" class="service-card">
        <i class="ri-hotel-bed-fill" style="color: #a855f7;"></i>
        <span>Hotels</span>
    </a>
    <a href="/user/group-tours.php" class="service-card">
        <i class="ri-compass-3-fill" style="color: #10b981;"></i>
        <span>Tours</span>
    </a>
    <a href="/user/trains.php" class="service-card">
        <i class="ri-train-line" style="color: #fbbf24;"></i>
        <span>Trains/Buses</span>
    </a>
</div>

<!-- Map Workspace -->
<div class="map-container-wrapper" style="height: 380px;">
    <div id="map"></div>
</div>

<!-- Address Selection Panel -->
<div class="address-selector-box" id="booking-panel" style="margin-top: 15px; margin-bottom: 10px;">
    <h3 style="margin-bottom: 12px; font-size: 16px; font-weight: 600;">Plan your ride</h3>
    
    <!-- Pickup input -->
    <div class="search-input-group pickup">
        <i class="ri-map-pin-user-fill"></i>
        <input type="text" id="pickup-input" placeholder="Enter Pickup Location" autocomplete="off" oninput="searchAddress('pickup')">
        <input type="hidden" id="pickup-lat">
        <input type="hidden" id="pickup-lng">
    </div>
    <div id="pickup-suggestions" class="suggestions-list"></div>

    <!-- Drop input -->
    <div class="search-input-group drop">
        <i class="ri-map-pin-5-fill"></i>
        <input type="text" id="drop-input" placeholder="Enter Drop Location" autocomplete="off" oninput="searchAddress('drop')">
        <input type="hidden" id="drop-lat">
        <input type="hidden" id="drop-lng">
    </div>
    <div id="drop-suggestions" class="suggestions-list"></div>
</div>

<!-- Slide up Fares & Confirm panel -->
<div id="fares-panel" class="glass-card" style="display: none; margin: 15px 15px 25px 15px; padding: 15px;">
    <h3 style="margin-bottom: 12px; font-size: 15px; font-weight: 600;">Choose Ride Option</h3>
    
    <div id="distance-info" style="font-size: 13px; color: var(--text-secondary); margin-bottom: 12px; font-weight: 500;">
        Calculating distance...
    </div>

    <form method="POST" action="book-ride.php">
        <!-- Hidden forms to send coordinates to booking page -->
        <input type="hidden" name="pickup_address" id="form-pickup-address">
        <input type="hidden" name="pickup_lat" id="form-pickup-lat">
        <input type="hidden" name="pickup_lng" id="form-pickup-lng">
        <input type="hidden" name="drop_address" id="form-drop-address">
        <input type="hidden" name="drop_lat" id="form-drop-lat">
        <input type="hidden" name="drop_lng" id="form-drop-lng">
        <input type="hidden" name="distance_km" id="form-distance-km">
        <input type="hidden" name="fare" id="form-fare">

        <div class="ride-option selected" id="opt-bike" onclick="selectVehicle('bike', 8, 20)">
            <div class="ride-option-info">
                <div class="ride-option-icon"><i class="ri-motorbike-fill"></i></div>
                <div>
                    <div class="ride-option-name">Novaa Bike</div>
                    <div class="ride-option-desc">Perfect for solo travel & heavy traffic</div>
                </div>
            </div>
            <div class="ride-option-fare" id="fare-bike">₹0</div>
        </div>

        <div class="ride-option" id="opt-auto" onclick="selectVehicle('auto', 12, 30)">
            <div class="ride-option-info">
                <div class="ride-option-icon"><i class="ri-taxi-fill"></i></div>
                <div>
                    <div class="ride-option-name">Novaa Auto</div>
                    <div class="ride-option-desc">Fast, open-air three-wheeler rides</div>
                </div>
            </div>
            <div class="ride-option-fare" id="fare-auto">₹0</div>
        </div>

        <div class="ride-option" id="opt-cab" onclick="selectVehicle('cab', 18, 50)">
            <div class="ride-option-info">
                <div class="ride-option-icon"><i class="ri-car-fill"></i></div>
                <div>
                    <div class="ride-option-name">Novaa Cab</div>
                    <div class="ride-option-desc">Comfortable, AC four-wheeler cabs</div>
                </div>
            </div>
            <div class="ride-option-fare" id="fare-cab">₹0</div>
        </div>

        <input type="hidden" name="vehicle_type" id="form-vehicle-type" value="bike">

        <button type="submit" class="btn btn-primary" style="margin-top: 15px;">
            Book Ride Now <i class="ri-arrow-right-up-line"></i>
        </button>
    </form>
</div>

<script>
let map;
let pickupMarker = null;
let dropMarker = null;
let routePolyline = null;
let debounceTimer = null;
let selectedVehicleType = 'bike';
let tripDistanceKm = 0;

// Initialize Map
function initMap() {
    // Default center at Mumbai
    map = L.map('map', { zoomControl: false }).setView([19.0760, 72.8777], 12);
    
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    L.control.zoom({ position: 'topright' }).addTo(map);

    // Click map to set pins
    map.on('click', function(e) {
        if (!pickupMarker) {
            setPickup(e.latlng.lat, e.latlng.lng, `Map Location (${e.latlng.lat.toFixed(4)}, ${e.latlng.lng.toFixed(4)})`);
        } else if (!dropMarker) {
            setDrop(e.latlng.lat, e.latlng.lng, `Map Location (${e.latlng.lat.toFixed(4)}, ${e.latlng.lng.toFixed(4)})`);
        }
    });
}

function focusOnRide() {
    document.getElementById('pickup-input').focus();
}

// Search Nominatim Address
function searchAddress(type) {
    clearTimeout(debounceTimer);
    const query = document.getElementById(type + '-input').value;
    const suggestionsDiv = document.getElementById(type + '-suggestions');
    
    if (query.length < 3) {
        suggestionsDiv.style.display = 'none';
        return;
    }

    debounceTimer = setTimeout(() => {
        // Query Nominatim API, bias results to India
        fetch(`https://nominatim.openstreetmap.org/search?q=${encodeURIComponent(query)}&format=json&limit=5&countrycodes=in`)
            .then(res => res.json())
            .then(data => {
                suggestionsDiv.innerHTML = '';
                if (data.length > 0) {
                    suggestionsDiv.style.display = 'block';
                    data.forEach(item => {
                        const div = document.createElement('div');
                        div.className = 'suggestion-item';
                        div.innerText = item.display_name;
                        div.onclick = () => {
                            setAddressCoordinates(type, item.lat, item.lon, item.display_name);
                            suggestionsDiv.style.display = 'none';
                        };
                        suggestionsDiv.appendChild(div);
                    });
                } else {
                    suggestionsDiv.style.display = 'none';
                }
            })
            .catch(err => console.error("Geocoding Error:", err));
    }, 500);
}

function setAddressCoordinates(type, lat, lon, name) {
    document.getElementById(type + '-input').value = name;
    if (type === 'pickup') {
        setPickup(parseFloat(lat), parseFloat(lon), name);
    } else {
        setDrop(parseFloat(lat), parseFloat(lon), name);
    }
}

function setPickup(lat, lng, name) {
    document.getElementById('pickup-lat').value = lat;
    document.getElementById('pickup-lng').value = lng;
    document.getElementById('form-pickup-lat').value = lat;
    document.getElementById('form-pickup-lng').value = lng;
    document.getElementById('form-pickup-address').value = name;
    document.getElementById('pickup-input').value = name;

    if (pickupMarker) {
        pickupMarker.setLatLng([lat, lng]);
    } else {
        const pickupIcon = L.divIcon({
            className: 'custom-pin-pickup',
            html: '<div style="background: #00f2fe; width: 14px; height: 14px; border-radius: 50%; border: 3px solid #fff; box-shadow: 0 0 10px #00f2fe;"></div>',
            iconSize: [14, 14]
        });
        pickupMarker = L.marker([lat, lng], { icon: pickupIcon }).addTo(map);
    }
    
    map.setView([lat, lng], 14);
    calculateRoute();
}

function setDrop(lat, lng, name) {
    document.getElementById('drop-lat').value = lat;
    document.getElementById('drop-lng').value = lng;
    document.getElementById('form-drop-lat').value = lat;
    document.getElementById('form-drop-lng').value = lng;
    document.getElementById('form-drop-address').value = name;
    document.getElementById('drop-input').value = name;

    if (dropMarker) {
        dropMarker.setLatLng([lat, lng]);
    } else {
        const dropIcon = L.divIcon({
            className: 'custom-pin-drop',
            html: '<div style="background: #f43f5e; width: 14px; height: 14px; border-radius: 50%; border: 3px solid #fff; box-shadow: 0 0 10px #f43f5e;"></div>',
            iconSize: [14, 14]
        });
        dropMarker = L.marker([lat, lng], { icon: dropIcon }).addTo(map);
    }
    
    calculateRoute();
}

// OSRM Router
function calculateRoute() {
    const plat = document.getElementById('pickup-lat').value;
    const plng = document.getElementById('pickup-lng').value;
    const dlat = document.getElementById('drop-lat').value;
    const dlng = document.getElementById('drop-lng').value;

    if (!plat || !plng || !dlat || !dlng) return;

    document.getElementById('fares-panel').style.display = 'block';
    document.getElementById('distance-info').innerText = 'Calculating distance & routes...';

    const url = `https://router.project-osrm.org/route/v1/driving/${plng},${plat};${dlng},${dlat}?overview=full&geometries=geojson`;

    fetch(url)
        .then(res => res.json())
        .then(data => {
            if (data.code === 'Ok' && data.routes.length > 0) {
                const route = data.routes[0];
                const distanceMeters = route.distance;
                tripDistanceKm = (distanceMeters / 1000).toFixed(2);
                
                document.getElementById('distance-info').innerText = `Distance: ${tripDistanceKm} km | Duration: ${(route.duration / 60).toFixed(0)} mins`;
                document.getElementById('form-distance-km').value = tripDistanceKm;

                // Fares calculations
                const bikeFare = Math.round(20 + tripDistanceKm * 8);
                const autoFare = Math.round(30 + tripDistanceKm * 12);
                const cabFare = Math.round(50 + tripDistanceKm * 18);

                document.getElementById('fare-bike').innerText = '₹' + bikeFare;
                document.getElementById('fare-auto').innerText = '₹' + autoFare;
                document.getElementById('fare-cab').innerText = '₹' + cabFare;

                // Update standard forms with currently selected
                updateFareForm();

                // Draw polyline
                if (routePolyline) {
                    map.removeLayer(routePolyline);
                }
                
                routePolyline = L.geoJSON(route.geometry, {
                    style: {
                        color: '#a855f7',
                        weight: 5,
                        opacity: 0.85
                    }
                }).addTo(map);

                // Zoom to bounds
                map.fitBounds(routePolyline.getBounds(), { padding: [40, 40] });
            } else {
                document.getElementById('distance-info').innerText = 'Failed to calculate road route.';
            }
        })
        .catch(err => {
            console.error("OSRM Error:", err);
            document.getElementById('distance-info').innerText = 'Routing service is temporarily offline.';
        });
}

function selectVehicle(type, perKmRate, baseFare) {
    selectedVehicleType = type;
    document.getElementById('form-vehicle-type').value = type;

    // Toggle active state classes
    document.querySelectorAll('.ride-option').forEach(el => el.classList.remove('selected'));
    document.getElementById('opt-' + type).classList.add('selected');

    updateFareForm();
}

function updateFareForm() {
    let multiplier = 8;
    let base = 20;
    if (selectedVehicleType === 'auto') { multiplier = 12; base = 30; }
    if (selectedVehicleType === 'cab') { multiplier = 18; base = 50; }

    const fare = Math.round(base + tripDistanceKm * multiplier);
    document.getElementById('form-fare').value = fare;
}

window.onload = initMap;
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
