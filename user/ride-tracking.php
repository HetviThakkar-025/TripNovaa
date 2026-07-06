<?php
// user/ride-tracking.php
$page_title = 'Ride Tracking';
$no_nav = true;
require_once __DIR__ . '/../includes/header.php';
require_user_login();

$ride_id = isset($_GET['ride_id']) ? intval($_GET['ride_id']) : 0;
if ($ride_id <= 0) {
    $_SESSION['error'] = "Invalid Ride Tracking ID.";
    redirect('home.php');
}
?>

<div class="map-container-wrapper" style="height: calc(100vh - 180px); position: relative;">
    <div id="map" style="height: 100%; width: 100%;"></div>
    
    <!-- Floating Chat Toggle Button (only when captain is assigned) -->
    <button id="chat-toggle-btn" class="btn btn-secondary btn-sm" style="position: absolute; top: 15px; left: 15px; z-index: 1000; border-radius: 30px; display: none;" onclick="toggleChat(true)">
        <i class="ri-chat-3-line"></i> Chat with Captain
    </button>
</div>

<!-- Bottom Status Panel -->
<div class="map-overlay-panel">
    <div class="slide-up-sheet">
        <div class="drag-handle"></div>
        
        <div id="status-container" style="text-align: center; padding: 10px 0;">
            <!-- Status requested -->
            <div id="status-requested">
                <i class="ri-loader-4-line ri-spin" style="font-size: 36px; color: #00f2fe;"></i>
                <h3 style="margin-top: 10px;">Finding your Captain...</h3>
                <p>Captains nearby are reviewing your ride request.</p>
                <div style="margin-top: 15px; display: flex; gap: 10px;">
                    <button class="btn btn-danger" onclick="cancelRide()">Cancel Ride</button>
                </div>
            </div>

            <!-- Status accepted / ongoing -->
            <div id="status-active" style="display: none;">
                <div style="display: flex; align-items: center; justify-content: space-between; text-align: left; margin-bottom: 15px; border-bottom: 1px solid var(--border-color); padding-bottom: 12px;">
                    <div>
                        <h4 id="driver-name" style="font-size: 16px;">Captain Name</h4>
                        <p id="driver-vehicle" style="font-size: 13px; color: var(--text-secondary);">Cab - MH-01-AB-1234</p>
                        <div style="display: flex; align-items: center; gap: 4px; font-size: 12px; margin-top: 3px; color: #fbbf24;">
                            <i class="ri-star-fill"></i> <span id="driver-rating">5.0</span>
                        </div>
                    </div>
                    <div style="text-align: right;">
                        <span id="trip-otp-wrapper" style="display: block; font-size: 11px; color: var(--text-secondary);">Ride OTP</span>
                        <span id="trip-otp" style="font-size: 22px; font-weight: 700; color: #00f2fe; letter-spacing: 1px;">0000</span>
                    </div>
                </div>

                <div style="display: flex; justify-content: space-between; text-align: left; margin-bottom: 10px; font-size: 13px;">
                    <div>
                        <strong style="color: var(--text-muted);">Pickup:</strong> <span id="info-pickup">Loading...</span>
                    </div>
                </div>
                <div style="display: flex; justify-content: space-between; text-align: left; margin-bottom: 15px; font-size: 13px;">
                    <div>
                        <strong style="color: var(--text-muted);">Drop:</strong> <span id="info-drop">Loading...</span>
                    </div>
                </div>

                <div style="display: flex; align-items: center; justify-content: space-between; background: rgba(255, 255, 255, 0.05); padding: 10px; border-radius: 10px;">
                    <span id="trip-status-badge" class="badge badge-info">Status: Accepted</span>
                    <strong style="font-size: 16px; color: #fff;" id="trip-fare">₹0.00</strong>
                </div>
            </div>

            <!-- Status completed -->
            <div id="status-completed" style="display: none;">
                <i class="ri-checkbox-circle-fill" style="font-size: 42px; color: var(--success);"></i>
                <h3 style="margin-top: 10px;">Arrived at Destination!</h3>
                <p>Please pay the ride fare to complete booking.</p>
                <div id="payment-box" style="margin-top: 15px;">
                    <div style="background: rgba(255,255,255,0.05); padding: 15px; border-radius: 12px; margin-bottom: 15px;">
                        <span style="font-size:13px; color: var(--text-secondary); display: block; margin-bottom: 4px;">Total Fare</span>
                        <strong style="font-size: 24px; color: #fff;" id="final-fare">₹0.00</strong>
                    </div>
                    <div style="display: flex; gap: 10px;">
                        <button class="btn btn-secondary" onclick="payWithWallet()">Pay via Wallet</button>
                        <button class="btn btn-primary" onclick="payWithCashfree()">Pay Online</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Floating Chat Overlay Modal -->
<div id="chat-overlay" class="glass-card" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; z-index: 10000; margin: 0; border-radius: 0; padding: 0; background: #0f0c1b;">
    <div class="app-header">
        <div class="app-header-left">
            <button class="back-btn" style="background:none; border:none; cursor:pointer;" onclick="toggleChat(false)">
                <i class="ri-close-line"></i>
            </button>
            <span class="app-header-title">Chat with Captain</span>
        </div>
    </div>
    
    <div class="chat-container">
        <div class="chat-messages" id="chat-messages-box">
            <!-- Messages populated via AJAX -->
        </div>
        <div class="chat-input-bar">
            <input type="text" id="chat-input-msg" class="form-control" placeholder="Type a message..." style="flex:1;">
            <button class="btn btn-primary btn-sm" onclick="sendChatMessage()" style="width: auto; padding: 0 20px;">Send</button>
        </div>
    </div>
</div>

<script>
const rideId = <?php echo $ride_id; ?>;
let map;
let pickupMarker = null;
let dropMarker = null;
let captainMarker = null;
let routePolyline = null;
let currentStatus = 'requested';
let trackingInterval = null;
let chatInterval = null;
let lastChatId = 0;

// Initialize tracking Map
function initMap() {
    map = L.map('map', { zoomControl: false }).setView([19.0760, 72.8777], 12);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    L.control.zoom({ position: 'topright' }).addTo(map);

    // Initial status fetch
    fetchStatus();
    trackingInterval = setInterval(fetchStatus, 3000);
}

// Fetch status from API
function fetchStatus() {
    fetch(`../api/get-ride-status.php?ride_id=${rideId}`)
        .then(res => res.json())
        .then(data => {
            if (!data.success) {
                alert(data.message);
                window.location.href = 'home.php';
                return;
            }

            currentStatus = data.status;
            
            // Draw Pickup/Drop markers if not already drawn
            if (!pickupMarker && data.pickup_lat && data.pickup_lng) {
                pickupMarker = L.marker([data.pickup_lat, data.pickup_lng], {
                    icon: L.divIcon({
                        className: 'pin-pickup',
                        html: '<div style="background: #00f2fe; width: 12px; height: 12px; border-radius: 50%; border: 2px solid #fff;"></div>',
                        iconSize: [12, 12]
                    })
                }).addTo(map);
            }

            if (!dropMarker && data.drop_lat && data.drop_lng) {
                dropMarker = L.marker([data.drop_lat, data.drop_lng], {
                    icon: L.divIcon({
                        className: 'pin-drop',
                        html: '<div style="background: #f43f5e; width: 12px; height: 12px; border-radius: 50%; border: 2px solid #fff;"></div>',
                        iconSize: [12, 12]
                    })
                }).addTo(map);
                
                // Draw route line if OSRM geometry is needed, let's plot a simple line or request route
                drawStaticRoute(data.pickup_lat, data.pickup_lng, data.drop_lat, data.drop_lng);
            }

            // Update UI panels based on status
            if (data.status === 'requested') {
                document.getElementById('status-requested').style.display = 'block';
                document.getElementById('status-active').style.display = 'none';
                document.getElementById('status-completed').style.display = 'none';
                document.getElementById('chat-toggle-btn').style.display = 'none';
            } 
            else if (data.status === 'accepted' || data.status === 'ongoing') {
                document.getElementById('status-requested').style.display = 'none';
                document.getElementById('status-active').style.display = 'block';
                document.getElementById('status-completed').style.display = 'none';
                document.getElementById('chat-toggle-btn').style.display = 'block';

                // Display driver info
                if (data.captain) {
                    document.getElementById('driver-name').innerText = data.captain.name;
                    document.getElementById('driver-vehicle').innerText = `${data.captain.vehicle_type.toUpperCase()} - ${data.captain.vehicle_number}`;
                    document.getElementById('driver-rating').innerText = data.captain.rating.toFixed(1);
                    document.getElementById('trip-otp').innerText = data.ride_otp;
                    document.getElementById('trip-fare').innerText = '₹' + data.fare;
                    document.getElementById('info-pickup').innerText = data.pickup_address;
                    document.getElementById('info-drop').innerText = data.drop_address;

                    if (data.status === 'ongoing') {
                        document.getElementById('trip-otp-wrapper').style.display = 'none';
                        document.getElementById('trip-otp').innerText = 'ON TRIP';
                        document.getElementById('trip-status-badge').className = 'badge badge-success';
                        document.getElementById('trip-status-badge').innerText = 'Status: Ongoing';
                    } else {
                        document.getElementById('trip-otp-wrapper').style.display = 'block';
                        document.getElementById('trip-status-badge').className = 'badge badge-info';
                        document.getElementById('trip-status-badge').innerText = 'Status: Driver En Route';
                    }

                    // Update Captain Live position on map
                    if (data.captain.current_lat && data.captain.current_lng) {
                        if (captainMarker) {
                            captainMarker.setLatLng([data.captain.current_lat, data.captain.current_lng]);
                        } else {
                            const capIcon = L.divIcon({
                                className: 'pin-captain',
                                html: '<div style="background: #a855f7; width: 16px; height: 16px; border-radius: 50%; border: 3px solid #fff; box-shadow: 0 0 10px #a855f7; display:flex; align-items:center; justify-content:center;"><i class="ri-car-fill" style="color:white; font-size:10px;"></i></div>',
                                iconSize: [16, 16]
                            });
                            captainMarker = L.marker([data.captain.current_lat, data.captain.current_lng], { icon: capIcon }).addTo(map);
                        }
                    }
                }
            } 
            else if (data.status === 'completed') {
                document.getElementById('status-requested').style.display = 'none';
                document.getElementById('status-active').style.display = 'none';
                document.getElementById('status-completed').style.display = 'block';
                document.getElementById('chat-toggle-btn').style.display = 'none';
                document.getElementById('final-fare').innerText = '₹' + data.fare;

                // Stop tracking interval
                clearInterval(trackingInterval);
                clearInterval(chatInterval);

                // If already paid, redirect home
                if (data.payment_status === 'paid') {
                    alert("Ride paid successfully! Redirecting home.");
                    window.location.href = 'home.php';
                }
            }
            else if (data.status === 'cancelled') {
                alert("This ride has been cancelled.");
                window.location.href = 'home.php';
            }
        })
        .catch(err => console.error("Tracking Error:", err));
}

function drawStaticRoute(plat, plng, dlat, dlng) {
    if (routePolyline) return; // Only draw once
    const url = `https://router.project-osrm.org/route/v1/driving/${plng},${plat};${dlng},${dlat}?overview=full&geometries=geojson`;
    fetch(url)
        .then(res => res.json())
        .then(data => {
            if (data.code === 'Ok' && data.routes.length > 0) {
                routePolyline = L.geoJSON(data.routes[0].geometry, {
                    style: { color: '#8a2be2', weight: 4, opacity: 0.7 }
                }).addTo(map);
                map.fitBounds(routePolyline.getBounds(), { padding: [50, 50] });
            }
        });
}

function cancelRide() {
    if (confirm("Are you sure you want to cancel this ride request?")) {
        // Send cancel request, we can build a simple POST or use a form. For now redirecting to a cancel action
        window.location.href = `../user/my-bookings.php?action=cancel_ride&ride_id=${rideId}`;
    }
}

// Pay via Wallet balance
function payWithWallet() {
    if (confirm("Deduct ride fare from your wallet balance?")) {
        window.location.href = `../user/my-bookings.php?action=pay_wallet&ride_id=${rideId}`;
    }
}

// Pay online via Cashfree
function payWithCashfree() {
    // Redirect to Cashfree payment script
    window.location.href = `../api/cashfree-create-order.php?type=ride&id=${rideId}`;
}

// Chat Overlay Interactions
function toggleChat(show) {
    const chatOverlay = document.getElementById('chat-overlay');
    if (show) {
        chatOverlay.style.display = 'block';
        pollChat();
        chatInterval = setInterval(pollChat, 3000);
    } else {
        chatOverlay.style.display = 'none';
        clearInterval(chatInterval);
    }
}

function pollChat() {
    fetch(`../api/chat-poll.php?ride_id=${rideId}&last_chat_id=${lastChatId}`)
        .then(res => res.json())
        .then(data => {
            if (data.success && data.messages.length > 0) {
                const box = document.getElementById('chat-messages-box');
                data.messages.forEach(msg => {
                    const div = document.createElement('div');
                    // Check if message was sent by customer (current role is user, so sender_role === 'user' means sent by us)
                    const isSent = (msg.sender_role === 'user');
                    div.className = `chat-msg ${isSent ? 'sent' : 'received'}`;
                    
                    const time = new Date(msg.sent_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                    div.innerHTML = `${msg.message} <div class="chat-time">${time}</div>`;
                    
                    box.appendChild(div);
                    lastChatId = Math.max(lastChatId, msg.id);
                });
                box.scrollTop = box.scrollHeight;
            }
        });
}

function sendChatMessage() {
    const input = document.getElementById('chat-input-msg');
    const message = input.value.trim();
    if (!message) return;

    fetch('../api/chat-send.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ ride_id: rideId, message: message })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            input.value = '';
            pollChat();
        } else {
            alert("Failed to send message: " + data.message);
        }
    });
}

window.onload = initMap;
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
