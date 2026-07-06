<?php
// auth/get-started.php
$page_title = 'Get Started';
$no_nav = true;
$hide_header = true;
require_once __DIR__ . '/../includes/header.php';
?>

<div class="carousel-container">
    <div>
        <div class="carousel-slide active" id="slide-0">
            <img src="https://images.unsplash.com/photo-1549317661-bd32c8ce0db2?auto=format&fit=crop&w=400&q=80" class="carousel-img" alt="Ride Booking">
            <h2 style="margin-top: 20px; font-weight: 700;">Instant Rides</h2>
            <p style="margin-top: 10px;">Get matched with captains for bikes, autos, or cabs in seconds. Safe, fast, and pocket-friendly.</p>
        </div>
        
        <div class="carousel-slide" id="slide-1">
            <img src="https://images.unsplash.com/photo-1488646953014-85cb44e25828?auto=format&fit=crop&w=400&q=80" class="carousel-img" alt="Travel Booking">
            <h2 style="margin-top: 20px; font-weight: 700;">Explore & Book</h2>
            <p style="margin-top: 10px;">Reserve hotels, find top-rated restaurants, and book train or bus tickets on the go.</p>
        </div>
        
        <div class="carousel-slide" id="slide-2">
            <img src="https://images.unsplash.com/photo-1539635278303-d4002c07eae3?auto=format&fit=crop&w=400&q=80" class="carousel-img" alt="Group Tours">
            <h2 style="margin-top: 20px; font-weight: 700;">Group Tours</h2>
            <p style="margin-top: 10px;">Join exciting group tours organized by experienced captains. Share the fun and split the costs!</p>
        </div>
        
        <div class="carousel-slide" id="slide-3">
            <img src="https://images.unsplash.com/photo-1526304640581-d334cdbbf45e?auto=format&fit=crop&w=400&q=80" class="carousel-img" alt="Rewards & Wallet">
            <h2 style="margin-top: 20px; font-weight: 700;">Novaa Rewards</h2>
            <p style="margin-top: 10px;">Top up your wallet easily, earn loyalty points on every booking, and redeem them for free vouchers.</p>
        </div>
    </div>

    <div>
        <div class="carousel-dots">
            <span class="carousel-dot active" onclick="goToSlide(0)"></span>
            <span class="carousel-dot" onclick="goToSlide(1)"></span>
            <span class="carousel-dot" onclick="goToSlide(2)"></span>
            <span class="carousel-dot" onclick="goToSlide(3)"></span>
        </div>
        
        <button class="btn btn-primary" id="next-btn" onclick="nextSlide()">Next <i class="ri-arrow-right-line"></i></button>
    </div>
</div>

<script>
let currentSlide = 0;
const totalSlides = 4;

function goToSlide(index) {
    document.querySelectorAll('.carousel-slide').forEach(slide => slide.classList.remove('active'));
    document.querySelectorAll('.carousel-dot').forEach(dot => dot.classList.remove('active'));
    
    document.getElementById('slide-' + index).classList.add('active');
    document.querySelectorAll('.carousel-dot')[index].classList.add('active');
    
    currentSlide = index;
    
    const nextBtn = document.getElementById('next-btn');
    if (currentSlide === totalSlides - 1) {
        nextBtn.innerHTML = 'Get Started <i class="ri-login-box-line"></i>';
    } else {
        nextBtn.innerHTML = 'Next <i class="ri-arrow-right-line"></i>';
    }
}

function nextSlide() {
    if (currentSlide < totalSlides - 1) {
        goToSlide(currentSlide + 1);
    } else {
        window.location.href = 'login.php';
    }
}
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
