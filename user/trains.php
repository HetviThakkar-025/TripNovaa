<?php
// user/trains.php
$page_title = 'Train Tickets';
$active_tab = 'trips';
require_once __DIR__ . '/../includes/header.php';
require_user_login();

$source = sanitize_input($_GET['source'] ?? '');
$destination = sanitize_input($_GET['destination'] ?? '');

// Call the mock ticket-search API internally or via HTTP.
// For performance and reliability in PHP, we can call the database/API logic directly or cURL.
// Let's execute database query directly since we are on the same server, but mimic the API output structure.
$tickets = [];
if (!empty($source) || !empty($destination)) {
    $url = "http://localhost:8000/api/ticket-search.php?type=train&source=" . urlencode($source) . "&destination=" . urlencode($destination);
    
    // To be fast and robust, let's query the mock tickets DB directly
    try {
        $stmt = $pdo->prepare("SELECT * FROM mock_tickets WHERE type = 'train' AND source LIKE ? AND destination LIKE ? ORDER BY price ASC");
        $stmt->execute(["%$source%", "%$destination%"]);
        $tickets = $stmt->fetchAll();
    } catch (Exception $e) {
        $_SESSION['error'] = "Error searching tickets: " . $e->getMessage();
    }
} else {
    // Show some default popular trains
    try {
        $stmt = $pdo->prepare("SELECT * FROM mock_tickets WHERE type = 'train' ORDER BY rating DESC LIMIT 5");
        $stmt->execute();
        $tickets = $stmt->fetchAll();
    } catch (Exception $e) {
        $tickets = [];
    }
}
?>

<div style="padding: 15px;">
    <!-- Search form -->
    <div class="glass-card" style="margin: 0 0 20px 0; padding: 15px;">
        <h3 style="font-size: 15px; margin-bottom: 12px; font-weight:600;"><i class="ri-train-fill" style="color:#00f2fe;"></i> Search Train Tickets</h3>
        
        <form method="GET" action="trains.php">
            <div style="display:flex; gap:10px; margin-bottom:12px;">
                <div style="flex:1;">
                    <label class="form-label">From</label>
                    <input type="text" name="source" class="form-control" placeholder="Mumbai" value="<?php echo htmlspecialchars($source); ?>" required>
                </div>
                <div style="flex:1;">
                    <label class="form-label">To</label>
                    <input type="text" name="destination" class="form-control" placeholder="Delhi" value="<?php echo htmlspecialchars($destination); ?>" required>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary btn-sm" style="width:100%;">
                Search Trains <i class="ri-search-line"></i>
            </button>
        </form>
    </div>

    <h3 style="font-size:16px; margin-bottom:15px; font-weight: 600;">Available Trains</h3>

    <div class="card-list" style="padding: 0;">
        <?php if (count($tickets) > 0): ?>
            <?php foreach ($tickets as $t): ?>
                <div class="glass-card" style="margin: 0 0 15px 0; padding: 15px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 8px;">
                        <div>
                            <strong style="font-size: 15px; color:#fff;"><?php echo $t['operator_name']; ?></strong>
                            <p style="font-size:11px; color:var(--text-secondary); margin-top:2px;">Rating: <i class="ri-star-fill" style="color:#fbbf24; font-size:10px;"></i> <?php echo number_format($t['rating'], 1); ?></p>
                        </div>
                        <strong style="color: #00f2fe; font-size: 16px;"><?php echo format_price($t['price']); ?></strong>
                    </div>

                    <div style="display:flex; justify-content:space-between; align-items:center; font-size:13px; margin: 12px 0; background:rgba(255,255,255,0.02); padding:8px 12px; border-radius:8px;">
                        <div>
                            <strong><?php echo date('h:i A', strtotime($t['departure_time'])); ?></strong>
                            <p style="font-size:11px; color:var(--text-muted);"><?php echo $t['source']; ?></p>
                        </div>
                        <div style="text-align:center; font-size:11px; color:var(--text-muted);">
                            <i class="ri-arrow-right-line"></i>
                        </div>
                        <div style="text-align:right;">
                            <strong><?php echo date('h:i A', strtotime($t['arrival_time'])); ?></strong>
                            <p style="font-size:11px; color:var(--text-muted);"><?php echo $t['destination']; ?></p>
                        </div>
                    </div>

                    <div style="display:flex; justify-content:space-between; align-items:center; border-top:1px solid var(--border-color); padding-top:12px; margin-top:12px;">
                        <span style="font-size:12px; color:var(--text-secondary);"><?php echo $t['seats_available']; ?> Seats Left</span>
                        <button class="btn btn-primary btn-sm" style="margin:0; padding:5px 12px;" onclick="bookTicket(<?php echo $t['id']; ?>, <?php echo $t['price']; ?>)">Book Ticket</button>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="glass-card" style="margin: 0; text-align: center; padding: 30px;">
                <i class="ri-train-line" style="font-size:40px; color:var(--text-muted); display:block; margin-bottom:10px;"></i>
                <p>No trains found between these stations.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function bookTicket(id, price) {
    const qty = prompt("How many passenger tickets?", "1");
    if (qty === null) return;
    
    const count = parseInt(qty);
    if (isNaN(count) || count <= 0) {
        alert("Invalid ticket quantity.");
        return;
    }
    
    const total = count * price;
    if (confirm(`Book ${count} ticket(s) for ₹${total.toFixed(2)}?`)) {
        // Choose payment method
        const method = confirm("Pay using Wallet Balance? (Click cancel to pay online via Cashfree)") ? 'wallet' : 'cashfree';
        
        if (method === 'wallet') {
            window.location.href = `../user/my-bookings.php?action=pay_wallet&type=train&ticket_id=${id}&qty=${count}`;
        } else {
            window.location.href = `../api/cashfree-create-order.php?type=train&id=${id}&qty=${count}`;
        }
    }
}
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
