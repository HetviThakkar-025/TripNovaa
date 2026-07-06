<?php
// includes/footer.php
?>
        <?php if (!isset($no_nav) || !$no_nav): ?>
        <nav class="bottom-nav">
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'user'): ?>
                <a href="/user/home.php" class="nav-item <?php echo (isset($active_tab) && $active_tab === 'home') ? 'active' : ''; ?>">
                    <i class="ri-home-5-line"></i>
                    <span>Home</span>
                </a>
                <a href="/user/my-bookings.php" class="nav-item <?php echo (isset($active_tab) && $active_tab === 'bookings') ? 'active' : ''; ?>">
                    <i class="ri-book-read-line"></i>
                    <span>Bookings</span>
                </a>
                <a href="/user/trip-plan.php" class="nav-item <?php echo (isset($active_tab) && $active_tab === 'trips') ? 'active' : ''; ?>">
                    <i class="ri-compass-3-line"></i>
                    <span>Trips</span>
                </a>
                <a href="/user/rewards.php" class="nav-item <?php echo (isset($active_tab) && $active_tab === 'rewards') ? 'active' : ''; ?>">
                    <i class="ri-gift-line"></i>
                    <span>Rewards</span>
                </a>
                <a href="/user/profile.php" class="nav-item <?php echo (isset($active_tab) && $active_tab === 'profile') ? 'active' : ''; ?>">
                    <i class="ri-user-3-line"></i>
                    <span>Profile</span>
                </a>
            <?php elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'captain'): ?>
                <a href="/captain/home.php" class="nav-item <?php echo (isset($active_tab) && $active_tab === 'home') ? 'active' : ''; ?>">
                    <i class="ri-dashboard-3-line"></i>
                    <span>Home</span>
                </a>
                <a href="/captain/ride-requests.php" class="nav-item <?php echo (isset($active_tab) && $active_tab === 'requests') ? 'active' : ''; ?>">
                    <i class="ri-car-line"></i>
                    <span>Rides</span>
                </a>
                <a href="/captain/earnings.php" class="nav-item <?php echo (isset($active_tab) && $active_tab === 'earnings') ? 'active' : ''; ?>">
                    <i class="ri-money-dollar-circle-line"></i>
                    <span>Earnings</span>
                </a>
                <a href="/captain/profile.php" class="nav-item <?php echo (isset($active_tab) && $active_tab === 'profile') ? 'active' : ''; ?>">
                    <i class="ri-user-settings-line"></i>
                    <span>Profile</span>
                </a>
            <?php endif; ?>
        </nav>
        <?php endif; ?>
    </div> <!-- .app-container -->
    <?php echo isset($extra_foot) ? $extra_foot : ''; ?>
</body>
</html>
