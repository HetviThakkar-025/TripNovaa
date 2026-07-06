# TripNovaa Super-App

TripNovaa is a ride-hailing and travel booking super-app ( Uber + travel agency merger) built as a lightweight, framework-free PHP + MySQL web application. It features real-time mapping via Leaflet.js, geocoding via Nominatim, routing via OSRM, and sandbox payment flows using the Cashfree Payment Gateway.

## Technologies Used

- **Core Logic**: PHP (native inline scripts)
- **Database**: MySQL (relational backend)
- **Maps & Location**: Leaflet.js, OpenStreetMap Tiles
- **Geocoding & Autocomplete**: Nominatim API (OpenStreetMap)
- **Routing & Distance**: OSRM Demo Server
- **Payments**: Cashfree Payment Gateway (sandbox integration)

---

## Installation & Setup

### 1. Database Setup
Ensure you have a MySQL server running locally. If you're using the provided Docker container setup:
```bash
docker run --name tripnovaa-db -e MYSQL_ROOT_PASSWORD=root -e MYSQL_DATABASE=tripnovaa -p 3306:3306 -d mysql:8
```

Import the database schema and seed data:
```bash
# From the project root folder
Get-Content database/tripnovaa.sql | docker exec -i tripnovaa-db mysql -uroot -proot
```
*Database connection configuration is defined in [config/db.php](file:///d:/Powerbadii/config/db.php).*

- **Host**: `localhost`
- **Port**: `3306`
- **User**: `root`
- **Password**: `root`
- **Database**: `tripnovaa`

### 2. Run the Server
Use PHP's built-in web server to host the application:
```bash
php -S localhost:8000
```
Open `http://localhost:8000/auth/splash.php` in your browser.

---

## Feature Integrations & Developer Notes

### 🔑 Default Admin Account
You can log in to the Admin Dashboard at `http://localhost:8000/admin/login.php` with:
- **Username**: `admin`
- **Password**: `admin123`

### 📲 Dev-Only OTP Verification
Since there is no live SMS gateway configured, the application generates a random 6-digit OTP code, saves it to the database, and displays it in a **yellow notification banner** at the top of the screen. Simply copy this code and paste it into the OTP verification input field.

### ✈️ Mock Ticket search API
There are no free, live APIs for Indian train/bus tickets. TripNovaa simulates this third-party GDS integration through a self-contained mock API:
- **Endpoint**: `api/ticket-search.php`
- **Source**: Queries `mock_tickets` table and returns JSON responses mirroring real third-party formats.

### 💳 Cashfree Sandbox PG
Online payments for rides, hotels, bus/train tickets, and tours use the Cashfree payment gateway in test mode. 
- The App ID and Secret Key variables are configured as constants in `config/db.php` (`CASHFREE_APP_ID` & `CASHFREE_SECRET_KEY`).
- In test mode, you can checkout using standard sandbox instruments (e.g. simulated UPI or net banking mock portals).
