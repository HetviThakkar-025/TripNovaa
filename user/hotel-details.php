<?php
// user/hotel-details.php
$page_title = 'Hotel Details';
$active_tab = 'trips';
require_once __DIR__ . '/../includes/header.php';
require_user_login();

$hotel_id = isset($_GET['hotel_id']) ? intval($_GET['hotel_id']) : 0;

if ($hotel_id <= 0) {
    $_SESSION['error'] = "Invalid Hotel Reference ID.";
    redirect('hotels.php');
}

try {
    $stmt = $pdo->prepare("SELECT * FROM hotels WHERE id = ?");
    $stmt->execute([$hotel_id]);
    $hotel = $stmt->fetch();

    if (!$hotel) {
        $_SESSION['error'] = "Hotel not found.";
        redirect('hotels.php');
    }
} catch (Exception $e) {
    $_SESSION['error'] = "Error loading hotel details: " . $e->getMessage();
    redirect('hotels.php');
}

$back_url = 'hotels.php';
?>

<div style="padding: 15px;">
    <div class="glass-card" style="margin: 0; padding: 0; overflow:hidden; border-radius:18px;">
        <img src="<?php echo $hotel['image']; ?>" alt="Hotel Cover" style="width:100%; height:200px; object-fit:cover;">
        
        <div style="padding: 20px;">
            <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                <span class="badge badge-info"><i class="ri-map-pin-line"></i> <?php echo $hotel['city']; ?></span>
                <strong style="color: #00f2fe; font-size: 20px;"><?php echo format_price($hotel['price_per_night']); ?> <span style="font-size:11px; color:var(--text-secondary); font-weight:normal;">/ night</span></strong>
            </div>

            <h2 style="font-weight: 700; margin: 15px 0 10px 0; font-size:18px;"><?php echo $hotel['name']; ?></h2>
            <p style="font-size: 13px; color: var(--text-secondary); margin-bottom: 20px;"><i class="ri-map-pin-2-line"></i> <?php echo $hotel['address']; ?></p>
            
            <div style="display:flex; gap:15px; margin-bottom: 20px; font-size:12px; color:var(--text-secondary);">
                <span style="color:#fbbf24; font-weight:600;"><i class="ri-star-fill"></i> <?php echo number_format($hotel['rating'], 1); ?> Star Hotel</span>
                <span><i class="ri-wifi-line"></i> Free High-speed WiFi</span>
            </div>

            <!-- Booking Section -->
            <div style="border-top:1px solid var(--border-color); padding-top:20px;">
                <h3 style="font-size:15px; font-weight:600; margin-bottom:15px;">Book Your Stay</h3>
                
                <form id="booking-form" action="" method="GET">
                    <div class="form-group" style="display:flex; justify-content:space-between; align-items:center; background:rgba(255,255,255,0.03); border:1px solid var(--border-color); padding:10px 15px; border-radius:12px; margin-bottom:15px;">
                        <span style="font-size:13px; font-weight:500;">Number of Nights</span>
                        <div style="display:flex; align-items:center; gap:12px;">
                            <button type="button" class="btn btn-secondary btn-sm" style="padding:4px 8px; width:30px; border-radius:6px; margin:0;" onclick="adjustNights(-1)">-</button>
                            <span id="night-count" style="font-size:16px; font-weight:600; min-width:20px; text-align:center;">1</span>
                            <button type="button" class="btn btn-secondary btn-sm" style="padding:4px 8px; width:30px; border-radius:6px; margin:0;" onclick="adjustNights(1)">+</button>
                        </div>
                    </div>

                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; padding:0 5px;">
                        <span style="font-size:14px; color:var(--text-secondary);">Subtotal Amount</span>
                        <strong style="font-size:22px; color:#00f2fe;" id="subtotal">₹0.00</strong>
                    </div>

                    <div style="display:flex; flex-direction:column; gap:10px;">
                        <button type="button" class="btn btn-secondary" onclick="bookHotel('wallet')">
                            <i class="ri-wallet-3-line"></i> Pay via Wallet Balance
                        </button>
                        <button type="button" class="btn btn-primary" onclick="bookHotel('cashfree')">
                            Pay Online via Cashfree <i class="ri-secure-payment-line"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
const pricePerNight = <?php echo $hotel['price_per_night']; ?>;
let selectedNights = 1;

function adjustNights(val) {
    let count = selectedNights + val;
    if (count >= 1 && count <= 30) { // Max 30 nights
        selectedNights = count;
        document.getElementById('night-count').innerText = selectedNights;
        updateSubtotal();
    }
}

function updateSubtotal() {
    const total = selectedNights * pricePerNight;
    document.getElementById('subtotal').innerText = '₹' + total.toFixed(2);
}

function bookHotel(method) {
    if (method === 'cashfree') {
        window.location.href = `../api/cashfree-create-order.php?type=hotel&id=<?php echo $hotel_id; ?>&nights=${selectedNights}`;
    } else {
        if (confirm(`Book hotel for ${selectedNights} night(s) and pay ₹${(selectedNights * pricePerNight).toFixed(2)} from your wallet?`)) {
            // We can add hotel wallet payment logic in my-bookings.php, let's create a generic wallet pay route
            window.location.href = `../user/my-bookings.php?action=pay_wallet&type=hotel&hotel_id=<?php echo $hotel_id; ?>&nights=${selectedNights}`;
        }
    }
}

// Initial total calc
updateSubtotal();
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
