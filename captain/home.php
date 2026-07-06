<?php
// captain/home.php
$page_title = 'Captain Dashboard';
$active_tab = 'home';
require_once __DIR__ . '/../includes/header.php';
require_captain_login();

$captain_id = $_SESSION['captain_id'];

// Handle Actions (Accept, Verify OTP, Complete Ride)
$action = sanitize_input($_GET['action'] ?? '');
$ride_id = intval($_GET['ride_id'] ?? 0);

if ($action === 'accept' && $ride_id > 0) {
    try {
        $stmt = $pdo->prepare("UPDATE rides SET captain_id = ?, status = 'accepted', accepted_at = NOW() WHERE id = ? AND status = 'requested'");
        if ($stmt->execute([$captain_id, $ride_id])) {
            $_SESSION['success'] = "Ride request accepted!";
        } else {
            $_SESSION['error'] = "Failed to accept ride. It might have been taken.";
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Database error: " . $e->getMessage();
    }
    redirect('home.php');
}

if ($action === 'verify_otp' && $ride_id > 0) {
    $otp = sanitize_input($_POST['otp'] ?? '');
    try {
        $stmt = $pdo->prepare("SELECT ride_otp FROM rides WHERE id = ? AND captain_id = ?");
        $stmt->execute([$ride_id, $captain_id]);
        $db_otp = $stmt->fetchColumn();

        if ($db_otp === $otp) {
            $stmt = $pdo->prepare("UPDATE rides SET status = 'ongoing' WHERE id = ?");
            $stmt->execute([$ride_id]);
            $_SESSION['success'] = "Ride started! Keep driving safely.";
        } else {
            $_SESSION['error'] = "Incorrect Ride OTP. Please check with customer.";
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Database error: " . $e->getMessage();
    }
    redirect('home.php');
}

if ($action === 'complete_ride' && $ride_id > 0) {
    try {
        $stmt = $pdo->prepare("UPDATE rides SET status = 'completed', completed_at = NOW() WHERE id = ? AND captain_id = ?");
        if ($stmt->execute([$ride_id, $captain_id])) {
            $_SESSION['success'] = "Ride completed successfully! Earnings updated.";
        } else {
            $_SESSION['error'] = "Failed to complete ride.";
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Database error: " . $e->getMessage();
    }
    redirect('home.php');
}

// Check for active ride (accepted or ongoing)
$activeStmt = $pdo->prepare("SELECT r.*, u.name AS user_name, u.phone AS user_phone FROM rides r JOIN users u ON r.user_id = u.id WHERE r.captain_id = ? AND r.status IN ('accepted', 'ongoing') LIMIT 1");
$activeStmt->execute([$captain_id]);
$active_ride = $activeStmt->fetch();

// Fetch driver online status
$stmt = $pdo->prepare("SELECT status, vehicle_type FROM captains WHERE id = ?");
$stmt->execute([$captain_id]);
$cap_details = $stmt->fetch();
$is_online = ($cap_details['status'] === 'online');
$vehicle_type = $cap_details['vehicle_type'];
?>

<div style="padding: 15px;">
    <!-- Welcome Header -->
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 20px;">
        <div>
            <h2 style="font-weight: 700; font-size: 20px;">Hi Captain, <?php echo $_SESSION['captain_name']; ?>!</h2>
            <p style="font-size:13px; color: var(--text-secondary);">Vehicle: <?php echo strtoupper($vehicle_type); ?></p>
        </div>
        
        <!-- Quick stats link -->
        <a href="earnings.php" style="color: #00f2fe; text-decoration: none; font-size:14px; font-weight:600;">
            <i class="ri-money-dollar-circle-line"></i> Earnings
        </a>
    </div>

    <!-- Online Toggle Switch -->
    <div class="switch-container">
        <div style="display:flex; align-items:center; gap: 8px;">
            <span class="status-indicator <?php echo $is_online ? 'status-online' : 'status-offline'; ?>" id="toggle-indicator"></span>
            <span id="toggle-label" style="font-weight: 600; font-size: 15px;">
                <?php echo $is_online ? 'You are Online' : 'You are Offline'; ?>
            </span>
        </div>
        <label class="switch">
            <input type="checkbox" id="online-switch" <?php echo $is_online ? 'checked' : ''; ?> onchange="toggleOnlineStatus(this)">
            <span class="slider"></span>
        </label>
    </div>

    <!-- Active Ride view or scanning view -->
    <?php if ($active_ride): ?>
        <div class="glass-card" style="margin: 20px 0 0 0; padding: 20px;">
            <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-color); padding-bottom: 12px; margin-bottom: 15px;">
                <div>
                    <span class="badge badge-info" style="font-size:11px;">Active Ride</span>
                    <h3 style="margin-top: 6px;"><?php echo $active_ride['user_name']; ?></h3>
                    <p style="font-size: 12px; color: var(--text-secondary);"><?php echo $active_ride['user_phone']; ?></p>
                </div>
                <div style="text-align: right;">
                    <span style="font-size: 11px; color: var(--text-secondary); display:block;">Fare</span>
                    <strong style="font-size: 18px; color: #00f2fe;"><?php echo format_price($active_ride['fare']); ?></strong>
                </div>
            </div>

            <!-- Route Info -->
            <div style="font-size: 13px; line-height: 1.6; margin-bottom: 15px;">
                <div><strong style="color: var(--text-muted);">Pickup:</strong> <?php echo $active_ride['pickup_address']; ?></div>
                <div style="margin-top: 5px;"><strong style="color: var(--text-muted);">Drop:</strong> <?php echo $active_ride['drop_address']; ?></div>
                <div style="margin-top: 5px;"><strong style="color: var(--text-muted);">Distance:</strong> <?php echo $active_ride['distance_km']; ?> km</div>
            </div>

            <!-- Floating Chat Trigger -->
            <button class="btn btn-secondary btn-sm" style="margin-bottom: 15px; width: 100%;" onclick="toggleChat(true)">
                <i class="ri-chat-3-line"></i> Open Chat with Customer
            </button>

            <!-- Status Actions -->
            <?php if ($active_ride['status'] === 'accepted'): ?>
                <!-- OTP input to start ride -->
                <form method="POST" action="home.php?action=verify_otp&ride_id=<?php echo $active_ride['id']; ?>" style="border-top: 1px solid var(--border-color); padding-top: 15px;">
                    <div class="form-group">
                        <label class="form-label" style="text-align: center;">Enter Ride OTP from Customer</label>
                        <input type="text" name="otp" class="form-control" placeholder="1234" maxlength="4" style="text-align: center; font-size: 20px; letter-spacing: 4px; font-weight: 700;" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Start Ride <i class="ri-play-fill"></i></button>
                </form>
            <?php else: ?>
                <!-- Complete ride -->
                <a href="home.php?action=complete_ride&ride_id=<?php echo $active_ride['id']; ?>" class="btn btn-primary" onclick="return confirm('Arrived at destination? Complete the ride now.');">
                    Complete Ride <i class="ri-checkbox-circle-line"></i>
                </a>
            <?php endif; ?>
        </div>

        <!-- Mini map for active navigation -->
        <div class="map-container-wrapper" style="height: 250px; margin-top: 15px; border-radius: 16px; overflow: hidden; border: 1px solid var(--border-color);">
            <div id="active-map" style="height: 100%; width: 100%;"></div>
        </div>

    <?php else: ?>
        <!-- Idle Scanning / Offline panel -->
        <div id="idle-panel" class="glass-card" style="margin: 20px 0 0 0; text-align: center; padding: 30px 15px;">
            <div id="offline-state" style="<?php echo $is_online ? 'display: none;' : ''; ?>">
                <i class="ri-moon-clear-line" style="font-size: 48px; color: var(--text-muted);"></i>
                <h3 style="margin-top: 15px;">You are Offline</h3>
                <p style="margin-top: 5px;">Go online to start receiving ride requests.</p>
            </div>

            <div id="online-state" style="<?php echo $is_online ? '' : 'display: none;'; ?>">
                <div class="scanning-ring" style="margin: 0 auto 20px auto; width: 64px; height: 64px; border-radius: 50%; border: 3px solid rgba(0, 242, 254, 0.2); border-top-color: #00f2fe; animation: spin 1.5s linear infinite;"></div>
                <h3>Scanning for Rides...</h3>
                <p>Waiting for bookings matching <strong><?php echo strtoupper($vehicle_type); ?></strong></p>
            </div>
        </div>

        <!-- Incoming Ride Alert Card (dynamically populated) -->
        <div id="request-alert-card" class="glass-card" style="display: none; margin: 20px 0 0 0; border-color: #00f2fe; box-shadow: 0 0 20px rgba(0, 242, 254, 0.3);">
            <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-color); padding-bottom: 10px; margin-bottom: 12px;">
                <span class="badge badge-success">New Ride Request!</span>
                <strong style="color: #00f2fe; font-size:18px;" id="req-fare">₹0</strong>
            </div>
            <div style="font-size: 13px; line-height: 1.5; margin-bottom: 15px; text-align: left;">
                <div><strong>Pickup:</strong> <span id="req-pickup">Loading...</span></div>
                <div style="margin-top: 4px;"><strong>Drop:</strong> <span id="req-drop">Loading...</span></div>
                <div style="margin-top: 4px;"><strong>Distance:</strong> <span id="req-distance">0</span> km</div>
            </div>
            <div style="display: flex; gap: 10px;">
                <button class="btn btn-secondary" onclick="rejectRequest()">Decline</button>
                <a id="accept-req-btn" href="#" class="btn btn-primary">Accept Ride</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Floating Chat Overlay Modal -->
<?php if ($active_ride): ?>
<div id="chat-overlay" class="glass-card" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; z-index: 10000; margin: 0; border-radius: 0; padding: 0; background: #0f0c1b;">
    <div class="app-header">
        <div class="app-header-left">
            <button class="back-btn" style="background:none; border:none; cursor:pointer;" onclick="toggleChat(false)">
                <i class="ri-close-line"></i>
            </button>
            <span class="app-header-title">Chat with Customer</span>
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
<?php endif; ?>

<style>
@keyframes spin {
    to { transform: rotate(360deg); }
}
</style>

<script>
let isOnline = <?php echo $is_online ? 'true' : 'false'; ?>;
let locationTimer = null;
let requestTimer = null;
let currentLatitude = 19.0760; // defaults
let currentLongitude = 72.8777;
let activeMap = null;
let routePolyline = null;
let chatInterval = null;
let lastChatId = 0;

// Watch position or simulate coordinates
function startLocationTracking() {
    if (navigator.geolocation) {
        navigator.geolocation.watchPosition(
            (pos) => {
                currentLatitude = pos.coords.latitude;
                currentLongitude = pos.coords.longitude;
                sendLocationUpdate();
            },
            (err) => {
                console.warn("Geolocation watch blocked. Using default/cached location updates.");
                // Fallback to sending default coordinates periodically
                sendLocationUpdate();
            },
            { enableHighAccuracy: true, timeout: 5000 }
        );
    }
    
    // Periodically push location updates in case watchPosition is idle
    locationTimer = setInterval(sendLocationUpdate, 6000);
}

function sendLocationUpdate() {
    if (!isOnline) return;

    fetch('../api/update-location.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            lat: currentLatitude,
            lng: currentLongitude,
            status: 'online'
        })
    }).catch(err => console.error("Error sending coords:", err));
}

function toggleOnlineStatus(checkbox) {
    isOnline = checkbox.checked;
    const status = isOnline ? 'online' : 'offline';
    
    // Toggle CSS indicator and label
    const label = document.getElementById('toggle-label');
    const indicator = document.getElementById('toggle-indicator');
    
    if (isOnline) {
        label.innerText = 'You are Online';
        indicator.className = 'status-indicator status-online';
        document.getElementById('offline-state').style.display = 'none';
        document.getElementById('online-state').style.display = 'block';
        startLocationTracking();
        // Start polling requests
        startRequestPolling();
    } else {
        label.innerText = 'You are Offline';
        indicator.className = 'status-indicator status-offline';
        document.getElementById('offline-state').style.display = 'block';
        document.getElementById('online-state').style.display = 'none';
        document.getElementById('request-alert-card').style.display = 'none';
        
        clearInterval(locationTimer);
        clearInterval(requestTimer);
        
        // Notify backend offline
        fetch('../api/update-location.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ status: 'offline' })
        });
    }
}

// Polling for nearby pending requests matching driver's vehicle type
function startRequestPolling() {
    if (requestTimer) clearInterval(requestTimer);
    
    requestTimer = setInterval(() => {
        if (!isOnline) return;
        
        // Fetch requested rides of captain's vehicle type
        fetch(`../api/get-ride-status.php?ride_id=-1`) // we'll update get-ride-status to support query or fetch requests
            .then(res => res.json())
            .then(data => {
                // If there's an endpoint for pending rides, or we build a mock check
            });
            
        // Let's implement a custom API polling check inline in PHP or simple DB query.
        // To be safe, we will call an inline endpoint we'll create: /api/get-pending-ride.php
        fetch('../api/get-ride-status.php?pending_vehicle_type=<?php echo $vehicle_type; ?>')
            .then(res => res.json())
            .then(data => {
                if (data.success && data.ride) {
                    // Show ride alert card
                    const alertCard = document.getElementById('request-alert-card');
                    document.getElementById('online-state').style.display = 'none';
                    alertCard.style.display = 'block';
                    
                    document.getElementById('req-fare').innerText = '₹' + data.ride.fare;
                    document.getElementById('req-pickup').innerText = data.ride.pickup_address;
                    document.getElementById('req-drop').innerText = data.ride.drop_address;
                    document.getElementById('req-distance').innerText = data.ride.distance_km;
                    
                    document.getElementById('accept-req-btn').href = `home.php?action=accept&ride_id=${data.ride.id}`;
                }
            });
    }, 4000);
}

function rejectRequest() {
    document.getElementById('request-alert-card').style.display = 'none';
    document.getElementById('online-state').style.display = 'block';
}

// Active ride map rendering
<?php if ($active_ride): ?>
function initActiveMap() {
    activeMap = L.map('active-map', { zoomControl: false }).setView([<?php echo $active_ride['pickup_lat']; ?>, <?php echo $active_ride['pickup_lng']; ?>], 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap'
    }).addTo(activeMap);
    
    const pickupIcon = L.divIcon({
        className: 'pin-pickup',
        html: '<div style="background: #00f2fe; width: 10px; height: 10px; border-radius: 50%; border: 2px solid #fff;"></div>'
    });
    const dropIcon = L.divIcon({
        className: 'pin-drop',
        html: '<div style="background: #f43f5e; width: 10px; height: 10px; border-radius: 50%; border: 2px solid #fff;"></div>'
    });
    
    L.marker([<?php echo $active_ride['pickup_lat']; ?>, <?php echo $active_ride['pickup_lng']; ?>], { icon: pickupIcon }).addTo(activeMap);
    L.marker([<?php echo $active_ride['drop_lat']; ?>, <?php echo $active_ride['drop_lng']; ?>], { icon: dropIcon }).addTo(activeMap);

    // Call routing service to display navigation line
    const url = `https://router.project-osrm.org/route/v1/driving/<?php echo $active_ride['pickup_lng']; ?>,<?php echo $active_ride['pickup_lat']; ?>;<?php echo $active_ride['drop_lng']; ?>,<?php echo $active_ride['drop_lat']; ?>?overview=full&geometries=geojson`;
    fetch(url)
        .then(res => res.json())
        .then(data => {
            if (data.code === 'Ok' && data.routes.length > 0) {
                routePolyline = L.geoJSON(data.routes[0].geometry, {
                    style: { color: '#8a2be2', weight: 4, opacity: 0.8 }
                }).addTo(activeMap);
                activeMap.fitBounds(routePolyline.getBounds(), { padding: [30, 30] });
            }
        });
}

// Chat functions
const rideId = <?php echo $active_ride['id']; ?>;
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
                    const isSent = (msg.sender_role === 'captain');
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
<?php endif; ?>

window.onload = function() {
    if (isOnline) {
        startLocationTracking();
        startRequestPolling();
    }
    
    <?php if ($active_ride): ?>
        initActiveMap();
    <?php endif; ?>
};
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
