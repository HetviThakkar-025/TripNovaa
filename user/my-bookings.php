<?php
// user/my-bookings.php
$page_title = 'My Bookings';
$active_tab = 'bookings';
require_once __DIR__ . '/../includes/header.php';
require_user_login();

$user_id = $_SESSION['user_id'];
$action = sanitize_input($_GET['action'] ?? '');

// 1. Process Actions
if ($action === 'cancel_ride') {
    $ride_id = intval($_GET['ride_id'] ?? 0);
    try {
        $pdo->beginTransaction();
        
        $upRide = $pdo->prepare("UPDATE rides SET status = 'cancelled' WHERE id = ? AND user_id = ? AND status = 'requested'");
        $upRide->execute([$ride_id, $user_id]);
        
        if ($upRide->rowCount() > 0) {
            $upBook = $pdo->prepare("UPDATE bookings SET payment_status = 'failed' WHERE type = 'ride' AND reference_id = ?");
            $upBook->execute([$ride_id]);
            $pdo->commit();
            $_SESSION['success'] = "Ride cancelled successfully.";
        } else {
            $pdo->rollBack();
            $_SESSION['error'] = "Unable to cancel this ride request.";
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Database error: " . $e->getMessage();
    }
    redirect('my-bookings.php');
}

if ($action === 'pay_wallet') {
    $type = sanitize_input($_GET['type'] ?? 'ride');
    
    if ($type === 'ride') {
        $ride_id = intval($_GET['ride_id'] ?? 0);
        try {
            $pdo->beginTransaction();
            
            // Get fare & check user balance
            $rStmt = $pdo->prepare("SELECT fare, status FROM rides WHERE id = ? AND user_id = ?");
            $rStmt->execute([$ride_id, $user_id]);
            $ride = $rStmt->fetch();
            
            $uStmt = $pdo->prepare("SELECT wallet_balance FROM users WHERE id = ?");
            $uStmt->execute([$user_id]);
            $balance = floatval($uStmt->fetchColumn());
            
            if ($ride && $ride['status'] === 'completed') {
                $fare = floatval($ride['fare']);
                if ($balance >= $fare) {
                    // Deduct from wallet
                    $deduct = $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance - ? WHERE id = ?");
                    $deduct->execute([$fare, $user_id]);
                    
                    // Add wallet transaction log
                    $log = $pdo->prepare("INSERT INTO wallet_transactions (user_id, type, amount, reason) VALUES (?, 'debit', ?, ?)");
                    $log->execute([$user_id, $fare, "Ride fare payment for Ride ID: " . $ride_id]);
                    
                    // Mark booking paid
                    $upBook = $pdo->prepare("UPDATE bookings SET payment_status = 'paid' WHERE type = 'ride' AND reference_id = ?");
                    $upBook->execute([$ride_id]);
                    
                    $pdo->commit();
                    $_SESSION['success'] = "Payment completed successfully!";
                } else {
                    $pdo->rollBack();
                    $_SESSION['error'] = "Insufficient wallet balance. Please add money or pay online.";
                }
            } else {
                $pdo->rollBack();
                $_SESSION['error'] = "Ride must be completed before payment.";
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error'] = "Database error: " . $e->getMessage();
        }
    } 
    elseif ($type === 'tour') {
        $tour_id = intval($_GET['tour_id'] ?? 0);
        $seats = intval($_GET['seats'] ?? 1);
        
        try {
            $pdo->beginTransaction();
            
            // Check tour info & slots
            $tStmt = $pdo->prepare("SELECT price_per_seat, total_seats, seats_booked FROM group_tours WHERE id = ?");
            $tStmt->execute([$tour_id]);
            $tour = $tStmt->fetch();
            
            $uStmt = $pdo->prepare("SELECT wallet_balance FROM users WHERE id = ?");
            $uStmt->execute([$user_id]);
            $balance = floatval($uStmt->fetchColumn());
            
            if ($tour && ($tour['total_seats'] - $tour['seats_booked']) >= $seats) {
                $cost = floatval($tour['price_per_seat']) * $seats;
                if ($balance >= $cost) {
                    // Deduct wallet
                    $deduct = $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance - ? WHERE id = ?");
                    $deduct->execute([$cost, $user_id]);
                    
                    // Transaction logs
                    $log = $pdo->prepare("INSERT INTO wallet_transactions (user_id, type, amount, reason) VALUES (?, 'debit', ?, ?)");
                    $log->execute([$user_id, $cost, "Tour Booking payment. Seats: " . $seats]);
                    
                    // Save booking
                    $insBook = $pdo->prepare("INSERT INTO bookings (user_id, type, reference_id, amount, payment_status, details) VALUES (?, 'tour', ?, ?, 'paid', ?)");
                    $details = json_encode(['seats' => $seats]);
                    $insBook->execute([$user_id, $tour_id, $cost, $details]);
                    
                    // Increment seats booked
                    $upTour = $pdo->prepare("UPDATE group_tours SET seats_booked = seats_booked + ? WHERE id = ?");
                    $upTour->execute([$seats, $tour_id]);
                    
                    $pdo->commit();
                    $_SESSION['success'] = "Tour booked successfully! Seats reserved.";
                } else {
                    $pdo->rollBack();
                    $_SESSION['error'] = "Insufficient wallet balance.";
                }
            } else {
                $pdo->rollBack();
                $_SESSION['error'] = "Tour sold out or requested seats not available.";
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error'] = "Database error: " . $e->getMessage();
        }
    }
    elseif ($type === 'hotel') {
        $hotel_id = intval($_GET['hotel_id'] ?? 0);
        $nights = intval($_GET['nights'] ?? 1);
        
        try {
            $pdo->beginTransaction();
            
            $hStmt = $pdo->prepare("SELECT price_per_night FROM hotels WHERE id = ?");
            $hStmt->execute([$hotel_id]);
            $hotel_price = floatval($hStmt->fetchColumn());
            
            $uStmt = $pdo->prepare("SELECT wallet_balance FROM users WHERE id = ?");
            $uStmt->execute([$user_id]);
            $balance = floatval($uStmt->fetchColumn());
            
            if ($hotel_price > 0) {
                $cost = $hotel_price * $nights;
                if ($balance >= $cost) {
                    // Deduct from wallet
                    $deduct = $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance - ? WHERE id = ?");
                    $deduct->execute([$cost, $user_id]);
                    
                    // Add wallet transaction log
                    $log = $pdo->prepare("INSERT INTO wallet_transactions (user_id, type, amount, reason) VALUES (?, 'debit', ?, ?)");
                    $log->execute([$user_id, $cost, "Hotel Stay payment. Nights: " . $nights]);
                    
                    // Mark booking paid
                    $insBook = $pdo->prepare("INSERT INTO bookings (user_id, type, reference_id, amount, payment_status, details) VALUES (?, 'hotel', ?, ?, 'paid', ?)");
                    $details = json_encode(['nights' => $nights]);
                    $insBook->execute([$user_id, $hotel_id, $cost, $details]);
                    
                    $pdo->commit();
                    $_SESSION['success'] = "Hotel room booked successfully!";
                } else {
                    $pdo->rollBack();
                    $_SESSION['error'] = "Insufficient wallet balance.";
                }
            } else {
                $pdo->rollBack();
                $_SESSION['error'] = "Hotel price calculation error.";
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error'] = "Database error: " . $e->getMessage();
        }
    }
    elseif ($type === 'train' || $type === 'bus') {
        $ticket_id = intval($_GET['ticket_id'] ?? 0);
        $qty = intval($_GET['qty'] ?? 1);
        
        try {
            $pdo->beginTransaction();
            
            $tkStmt = $pdo->prepare("SELECT price, seats_available, operator_name FROM mock_tickets WHERE id = ? AND type = ?");
            $tkStmt->execute([$ticket_id, $type]);
            $ticket = $tkStmt->fetch();
            
            $uStmt = $pdo->prepare("SELECT wallet_balance FROM users WHERE id = ?");
            $uStmt->execute([$user_id]);
            $balance = floatval($uStmt->fetchColumn());
            
            if ($ticket && $ticket['seats_available'] >= $qty) {
                $cost = floatval($ticket['price']) * $qty;
                if ($balance >= $cost) {
                    // Deduct from wallet
                    $deduct = $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance - ? WHERE id = ?");
                    $deduct->execute([$cost, $user_id]);
                    
                    // Add wallet transaction log
                    $log = $pdo->prepare("INSERT INTO wallet_transactions (user_id, type, amount, reason) VALUES (?, 'debit', ?, ?)");
                    $log->execute([$user_id, $cost, ucfirst($type) . " ticket booking. Qty: " . $qty]);
                    
                    // Mark booking paid
                    $insBook = $pdo->prepare("INSERT INTO bookings (user_id, type, reference_id, amount, payment_status, details) VALUES (?, ?, ?, ?, 'paid', ?)");
                    $details = json_encode(['qty' => $qty]);
                    $insBook->execute([$user_id, $type, $ticket_id, $cost, $details]);
                    
                    // Deduct seat inventory from mock_tickets
                    $upInv = $pdo->prepare("UPDATE mock_tickets SET seats_available = seats_available - ? WHERE id = ?");
                    $upInv->execute([$qty, $ticket_id]);
                    
                    $pdo->commit();
                    $_SESSION['success'] = ucfirst($type) . " ticket booked successfully!";
                } else {
                    $pdo->rollBack();
                    $_SESSION['error'] = "Insufficient wallet balance.";
                }
            } else {
                $pdo->rollBack();
                $_SESSION['error'] = "Ticket sold out or requested quantity not available.";
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error'] = "Database error: " . $e->getMessage();
        }
    }
    redirect('my-bookings.php');
}

// 2. Fetch all bookings
try {
    $stmt = $pdo->prepare("
        SELECT b.*, 
               r.pickup_address, r.drop_address, r.status AS ride_status,
               gt.title AS tour_title, gt.destination AS tour_dest,
               h.name AS hotel_name, h.city AS hotel_city,
               mt.operator_name AS ticket_op, mt.type AS ticket_type, mt.source AS ticket_src, mt.destination AS ticket_dest,
               res.name AS rest_name, res.city AS rest_city
        FROM bookings b
        LEFT JOIN rides r ON b.type = 'ride' AND b.reference_id = r.id
        LEFT JOIN group_tours gt ON b.type = 'tour' AND b.reference_id = gt.id
        LEFT JOIN hotels h ON b.type = 'hotel' AND b.reference_id = h.id
        LEFT JOIN mock_tickets mt ON (b.type = 'train' OR b.type = 'bus') AND b.reference_id = mt.id
        LEFT JOIN restaurants res ON b.type = 'restaurant' AND b.reference_id = res.id
        WHERE b.user_id = ?
        ORDER BY b.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $bookings = $stmt->fetchAll();
} catch (Exception $e) {
    $_SESSION['error'] = "Failed to load bookings: " . $e->getMessage();
    $bookings = [];
}
?>

<div style="padding: 15px;">
    <h2 style="font-size: 18px; margin-bottom: 15px; font-weight: 700;">My Transactions</h2>

    <div class="card-list" style="padding: 0;">
        <?php if (count($bookings) > 0): ?>
            <?php foreach ($bookings as $b): ?>
                <div class="glass-card" style="margin: 0 0 15px 0; padding: 15px;">
                    <!-- Badge type and payment state -->
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                        <span class="badge badge-info" style="text-transform:uppercase; font-size:10px;"><?php echo $b['type']; ?></span>
                        <span class="badge <?php echo $b['payment_status'] === 'paid' ? 'badge-success' : ($b['payment_status'] === 'failed' ? 'badge-danger' : 'badge-pending'); ?>" style="text-transform:uppercase; font-size:10px;">
                            <?php echo $b['payment_status']; ?>
                        </span>
                    </div>

                    <!-- Metadata description -->
                    <div style="font-size:13px; line-height:1.5; margin-bottom: 12px;">
                        <?php if ($b['type'] === 'ride'): ?>
                            <div><strong>From:</strong> <?php echo $b['pickup_address']; ?></div>
                            <div style="margin-top:4px;"><strong>To:</strong> <?php echo $b['drop_address']; ?></div>
                            <div style="margin-top:4px; font-size:11px; color:var(--text-secondary);">Ride Status: <span style="font-weight:600;"><?php echo ucfirst($b['ride_status']); ?></span></div>
                        <?php elseif ($b['type'] === 'tour'): ?>
                            <strong>Tour:</strong> <?php echo $b['tour_title'] ?: 'Captain Group Tour'; ?> (<?php echo $b['tour_dest'] ?: 'India'; ?>)
                        <?php elseif ($b['type'] === 'hotel'): ?>
                            <strong>Hotel:</strong> <?php echo $b['hotel_name']; ?> in <?php echo $b['hotel_city']; ?>
                        <?php elseif ($b['type'] === 'train' || $b['type'] === 'bus'): ?>
                            <strong><?php echo ucfirst($b['ticket_type']); ?> ticket:</strong> <?php echo $b['ticket_op']; ?> (<?php echo $b['ticket_src']; ?> to <?php echo $b['ticket_dest']; ?>)
                        <?php elseif ($b['type'] === 'restaurant'): ?>
                            <strong>Restaurant Reservation:</strong> <?php echo $b['rest_name']; ?> in <?php echo $b['rest_city']; ?>
                        <?php endif; ?>
                    </div>

                    <!-- Price display and actions -->
                    <div style="display:flex; justify-content:space-between; align-items:center; border-top:1px solid var(--border-color); padding-top:10px; margin-top:10px;">
                        <span style="font-size:11px; color:var(--text-muted);"><?php echo date('d M Y, h:i A', strtotime($b['created_at'])); ?></span>
                        <strong style="color:#00f2fe; font-size:16px;"><?php echo format_price($b['amount']); ?></strong>
                    </div>

                    <!-- Pay now button if pending -->
                    <?php if ($b['payment_status'] === 'pending'): ?>
                        <div style="display:flex; gap:10px; margin-top:12px;">
                            <?php if ($b['type'] === 'ride'): ?>
                                <a href="my-bookings.php?action=pay_wallet&ride_id=<?php echo $b['reference_id']; ?>" class="btn btn-secondary btn-sm" style="flex:1;">Pay Wallet</a>
                                <a href="../api/cashfree-create-order.php?type=ride&id=<?php echo $b['reference_id']; ?>" class="btn btn-primary btn-sm" style="flex:1;">Pay Cashfree</a>
                            <?php else: ?>
                                <a href="../api/cashfree-create-order.php?type=<?php echo $b['type']; ?>&id=<?php echo $b['reference_id']; ?>" class="btn btn-primary btn-sm" style="width:100%;">Complete Payment</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="glass-card" style="margin:0; text-align:center; padding:35px;">
                <i class="ri-book-read-line" style="font-size:36px; color:var(--text-muted); display:block; margin-bottom:10px;"></i>
                <p>No transactions booked yet. Head to the homepage to check rides or tours!</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
