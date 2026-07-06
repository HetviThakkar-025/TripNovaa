<?php
// user/wallet.php
$page_title = 'My Wallet';
$active_tab = 'profile';
require_once __DIR__ . '/../includes/header.php';
require_user_login();

$user_id = $_SESSION['user_id'];

// Handle simulated deposit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['deposit_amount'])) {
    $amount = floatval($_POST['deposit_amount']);
    if ($amount > 0) {
        if (update_user_wallet($user_id, $amount, 'credit', 'Simulated Wallet Top-up')) {
            $_SESSION['success'] = "Successfully deposited " . format_price($amount) . " to your wallet!";
        } else {
            $_SESSION['error'] = "Failed to deposit funds.";
        }
    } else {
        $_SESSION['error'] = "Invalid deposit amount.";
    }
    redirect('wallet.php');
}

// Fetch wallet transaction history
try {
    $stmt = $pdo->prepare("SELECT * FROM wallet_transactions WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user_id]);
    $transactions = $stmt->fetchAll();
    
    // Fetch current balance
    $balStmt = $pdo->prepare("SELECT wallet_balance FROM users WHERE id = ?");
    $balStmt->execute([$user_id]);
    $balance = floatval($balStmt->fetchColumn() ?? 0);
} catch (Exception $e) {
    $_SESSION['error'] = "Error loading wallet info: " . $e->getMessage();
    $transactions = [];
    $balance = 0;
}
?>

<div style="padding: 15px;">
    <!-- Balance Card -->
    <div class="glass-card" style="margin: 10px 0 20px 0; text-align: center; padding: 25px 20px; background: linear-gradient(135deg, rgba(22, 19, 44, 0.9), rgba(138, 43, 226, 0.2)); border-color: #8a2be2;">
        <p style="font-size: 14px; color: var(--text-secondary);">Available Balance</p>
        <h1 style="font-size: 38px; font-weight: 800; color: #fff; margin-top: 5px;"><?php echo format_price($balance); ?></h1>
        
        <div style="display:flex; justify-content:center; align-items:center; gap:5px; margin-top:10px; font-size:12px; color:#00f2fe;">
            <i class="ri-shield-check-line"></i> <span>Novaa Secure Wallet</span>
        </div>
    </div>

    <!-- Quick Deposit Form -->
    <div class="glass-card" style="margin: 0 0 25px 0; padding: 15px;">
        <h3 style="font-size: 15px; margin-bottom: 12px; font-weight:600;"><i class="ri-add-circle-fill" style="color:#00f2fe;"></i> Add Money to Wallet</h3>
        
        <form method="POST" action="wallet.php">
            <div class="form-group">
                <div style="position:relative;">
                    <span style="position:absolute; left:12px; top:12px; color:var(--text-muted); font-weight:600;">₹</span>
                    <input type="number" name="deposit_amount" class="form-control" placeholder="Enter amount (e.g. 500)" style="padding-left:25px;" min="10" max="10000" required>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary btn-sm" style="width:100%;">
                Instantly Top-Up <i class="ri-wallet-3-line"></i>
            </button>
        </form>
    </div>

    <!-- Transaction History -->
    <h3 style="font-size:16px; margin-bottom: 15px; font-weight: 600; padding-left: 5px;">Transaction History</h3>
    
    <div class="card-list" style="padding: 0;">
        <?php if (count($transactions) > 0): ?>
            <?php foreach ($transactions as $tx): 
                $isCredit = ($tx['type'] === 'credit');
            ?>
                <div class="card-list-item">
                    <div class="card-list-left">
                        <div class="card-icon" style="background: <?php echo $isCredit ? 'rgba(16, 185, 129, 0.15)' : 'rgba(239, 68, 68, 0.15)'; ?>; color: <?php echo $isCredit ? 'var(--success)' : 'var(--danger)'; ?>;">
                            <i class="<?php echo $isCredit ? 'ri-arrow-left-down-line' : 'ri-arrow-right-up-line'; ?>"></i>
                        </div>
                        <div>
                            <h4 style="font-size: 14px; font-weight: 600;"><?php echo $tx['reason']; ?></h4>
                            <p style="font-size: 11px; color: var(--text-muted); margin-top: 3px;"><?php echo date('d M Y, h:i A', strtotime($tx['created_at'])); ?></p>
                        </div>
                    </div>
                    <div class="card-list-right">
                        <strong style="color: <?php echo $isCredit ? 'var(--success)' : 'var(--text-primary)'; ?>;">
                            <?php echo ($isCredit ? '+' : '-') . format_price($tx['amount']); ?>
                        </strong>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="glass-card" style="margin: 0; text-align: center; padding: 25px;">
                <p>No wallet transactions recorded yet.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
