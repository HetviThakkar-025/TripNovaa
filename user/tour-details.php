<?php
// user/tour-details.php
$page_title = 'Tour Details';
$active_tab = 'trips';
require_once __DIR__ . '/../includes/header.php';
require_user_login();

$tour_id = isset($_GET['tour_id']) ? intval($_GET['tour_id']) : 0;

if ($tour_id <= 0) {
    $_SESSION['error'] = "Invalid Tour reference ID.";
    redirect('group-tours.php');
}

try {
    $stmt = $pdo->prepare("SELECT gt.*, c.name AS captain_name, c.phone AS captain_phone, c.rating AS captain_rating FROM group_tours gt JOIN captains c ON gt.captain_id = c.id WHERE gt.id = ?");
    $stmt->execute([$tour_id]);
    $tour = $stmt->fetch();

    if (!$tour) {
        $_SESSION['error'] = "Group Tour not found.";
        redirect('group-tours.php');
    }
} catch (Exception $e) {
    $_SESSION['error'] = "Error loading tour details: " . $e->getMessage();
    redirect('group-tours.php');
}

$slots_available = $tour['total_seats'] - $tour['seats_booked'];
$back_url = 'group-tours.php';
?>

<div style="padding: 15px;">
    <div class="glass-card" style="margin: 0; padding: 0; overflow:hidden; border-radius:18px;">
        <img src="<?php echo $tour['cover_image']; ?>" alt="Tour Cover" style="width:100%; height:200px; object-fit:cover;">
        
        <div style="padding: 20px;">
            <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                <span class="badge badge-info"><i class="ri-map-pin-line"></i> <?php echo $tour['destination']; ?></span>
                <strong style="color: #00f2fe; font-size: 20px;"><?php echo format_price($tour['price_per_seat']); ?> <span style="font-size:11px; color:var(--text-secondary); font-weight:normal;">/ seat</span></strong>
            </div>

            <h2 style="font-weight: 700; margin: 15px 0 10px 0; font-size:18px;"><?php echo $tour['title']; ?></h2>
            
            <div style="display:flex; gap:15px; margin-bottom: 20px; font-size:12px; color:var(--text-secondary);">
                <span><i class="ri-calendar-line"></i> <?php echo date('d M', strtotime($tour['start_date'])); ?> to <?php echo date('d M Y', strtotime($tour['end_date'])); ?></span>
                <span><i class="ri-team-line"></i> <?php echo $slots_available; ?> / <?php echo $tour['total_seats']; ?> Seats Available</span>
            </div>

            <!-- Captain details -->
            <div class="glass-card-light" style="padding:12px; display:flex; align-items:center; justify-content:space-between; margin-bottom:20px;">
                <div style="display:flex; align-items:center; gap:10px;">
                    <div style="width:36px; height:36px; border-radius:50%; background:var(--primary-grad); display:flex; align-items:center; justify-content:center; font-size:15px; font-weight:600; color:white;">
                        C
                    </div>
                    <div>
                        <h4 style="font-size:13px; font-weight:600;">Guide: Capt. <?php echo $tour['captain_name']; ?></h4>
                        <p style="font-size:11px; color:var(--text-muted);"><i class="ri-star-fill" style="color:#fbbf24;"></i> <?php echo number_format($tour['captain_rating'], 1); ?></p>
                    </div>
                </div>
                <a href="tel:<?php echo $tour['captain_phone']; ?>" style="color:#00f2fe; text-decoration:none; font-size:18px;"><i class="ri-phone-fill"></i></a>
            </div>

            <!-- Itinerary / Description -->
            <h3 style="font-size:14px; font-weight:600; margin-bottom:8px; color:var(--text-secondary);">Overview & Itinerary</h3>
            <p style="font-size:13px; line-height:1.6; color:#cbd5e1; margin-bottom: 25px; white-space: pre-line;">
                <?php echo $tour['description']; ?>
            </p>

            <!-- Booking Section -->
            <div style="border-top:1px solid var(--border-color); padding-top:20px;">
                <h3 style="font-size:15px; font-weight:600; margin-bottom:15px;">Book Seats</h3>
                
                <?php if ($slots_available > 0): ?>
                    <form id="booking-form" action="" method="GET">
                        <div class="form-group" style="display:flex; justify-content:space-between; align-items:center; background:rgba(255,255,255,0.03); border:1px solid var(--border-color); padding:10px 15px; border-radius:12px; margin-bottom:15px;">
                            <span style="font-size:13px; font-weight:500;">Number of Seats</span>
                            <div style="display:flex; align-items:center; gap:12px;">
                                <button type="button" class="btn btn-secondary btn-sm" style="padding:4px 8px; width:30px; border-radius:6px; margin:0;" onclick="adjustSeats(-1)">-</button>
                                <span id="seat-count" style="font-size:16px; font-weight:600; min-width:20px; text-align:center;">1</span>
                                <button type="button" class="btn btn-secondary btn-sm" style="padding:4px 8px; width:30px; border-radius:6px; margin:0;" onclick="adjustSeats(1)">+</button>
                            </div>
                        </div>

                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; padding:0 5px;">
                            <span style="font-size:14px; color:var(--text-secondary);">Subtotal Amount</span>
                            <strong style="font-size:22px; color:#00f2fe;" id="subtotal">₹0.00</strong>
                        </div>

                        <div style="display:flex; flex-direction:column; gap:10px;">
                            <button type="button" class="btn btn-secondary" onclick="bookTour('wallet')">
                                <i class="ri-wallet-3-line"></i> Pay via Wallet Balance
                            </button>
                            <button type="button" class="btn btn-primary" onclick="bookTour('cashfree')">
                                Pay Online via Cashfree <i class="ri-secure-payment-line"></i>
                            </button>
                        </div>
                    </form>
                <?php else: ?>
                    <div style="text-align:center; background:rgba(239,68,68,0.1); border:1px solid var(--danger); padding:12px; border-radius:12px; color:#f87171; font-weight:500;">
                        No seats available for this tour.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
const seatPrice = <?php echo $tour['price_per_seat']; ?>;
const maxSeats = <?php echo $slots_available; ?>;
let selectedSeats = 1;

function adjustSeats(val) {
    let count = selectedSeats + val;
    if (count >= 1 && count <= maxSeats) {
        selectedSeats = count;
        document.getElementById('seat-count').innerText = selectedSeats;
        updateSubtotal();
    }
}

function updateSubtotal() {
    const total = selectedSeats * seatPrice;
    document.getElementById('subtotal').innerText = '₹' + total.toFixed(2);
}

function bookTour(method) {
    if (method === 'cashfree') {
        window.location.href = `../api/cashfree-create-order.php?type=tour&id=<?php echo $tour_id; ?>&seats=${selectedSeats}`;
    } else {
        if (confirm(`Book ${selectedSeats} seat(s) and pay ₹${(selectedSeats * seatPrice).toFixed(2)} from your wallet?`)) {
            window.location.href = `../user/my-bookings.php?action=pay_wallet&type=tour&tour_id=<?php echo $tour_id; ?>&seats=${selectedSeats}`;
        }
    }
}

// Initial total calc
updateSubtotal();
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
