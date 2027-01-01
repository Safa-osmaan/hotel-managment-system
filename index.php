<?php
declare(strict_types=1);

/**
 * =============================================================================
 * AURELIA GRAND HOTEL — COMPLETE HOTEL MANAGEMENT SYSTEM (SINGLE-FILE EDITION)
 * =============================================================================
 * Stack: HTML5, CSS3, Vanilla JavaScript, PHP 8+, MySQL (PDO)
 * Features:
 *  - Three completely separate dashboards: Admin, Staff, Customer/Guest
 *  - Strict Role-Based Access Control (RBAC) & portal-specific login
 *  - Auto-database, table creation & realistic demo data seeding
 *  - Full CRUD for Rooms, Food Menu, Food Orders, Bookings, Customers, Staff,
 *    Tasks, Payments, Users & System Settings
 *  - Interactive SVG Charts, Printable Invoices & Reports, CSV Export
 *  - Truly responsive across Mobile, Tablet, Laptop, Desktop & Large TV screens
 *  - Secure PDO prepared statements, password_hash/verify, CSRF protection
 *
 * Default Demo Credentials (shown on login screen for easy testing):
 *  - Admin:    admin           / Admin@123
 *  - Staff:    elena.vance     / Staff@123  (Front Desk Manager)
 *              marco.rossi     / Staff@123  (Executive Chef)
 *  - Customer: sophia.laurent  / Guest@123
 *              james.miller    / Guest@123
 * =============================================================================
 */

// -----------------------------------------------------------------------------
// 1. SESSION & RUNTIME CONFIGURATION
// -----------------------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('AURELIA_HMS_SID');
    session_start();
}

date_default_timezone_set('UTC');
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

// MySQL Connection Settings (XAMPP defaults)
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'aurelia_grand_hotel');
define('DB_USER', 'root');
define('DB_PASS', '');

// -----------------------------------------------------------------------------
// 2. DATABASE CONNECTION, AUTO-SCHEMA & REALISTIC DEMO SEEDING
// -----------------------------------------------------------------------------
function getDatabaseConnection(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    // Connect to MySQL server first to create database if it does not exist
    $serverDsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4';
    $initPdo = new PDO($serverDsn, DB_USER, DB_PASS, $options);
    $initPdo->exec(
        'CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
    );
    $initPdo = null;

    // Connect to the application database
    $appDsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($appDsn, DB_USER, DB_PASS, $options);
    ensureSchemaAndSeed($pdo);
    return $pdo;
}

function ensureSchemaAndSeed(PDO $pdo): void
{
    // Create all required relational tables safely
    $schemas = [
        "CREATE TABLE IF NOT EXISTS settings (
            setting_key VARCHAR(80) PRIMARY KEY,
            setting_value TEXT NOT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(60) NOT NULL UNIQUE,
            email VARCHAR(140) NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            full_name VARCHAR(120) NOT NULL,
            role ENUM('admin','staff','customer') NOT NULL DEFAULT 'customer',
            phone VARCHAR(40) DEFAULT '',
            status ENUM('active','inactive') NOT NULL DEFAULT 'active',
            last_login DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_role (role)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS rooms (
            id INT AUTO_INCREMENT PRIMARY KEY,
            room_number VARCHAR(20) NOT NULL UNIQUE,
            title VARCHAR(120) NOT NULL,
            room_type VARCHAR(60) NOT NULL,
            floor INT NOT NULL DEFAULT 1,
            capacity INT NOT NULL DEFAULT 2,
            size_sqm INT NOT NULL DEFAULT 38,
            price_per_night DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            status ENUM('Available','Booked','Occupied','Maintenance') NOT NULL DEFAULT 'Available',
            amenities VARCHAR(255) DEFAULT '',
            description TEXT,
            image_url VARCHAR(500) DEFAULT '',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_status (status),
            INDEX idx_type (room_type)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS customers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            full_name VARCHAR(120) NOT NULL,
            email VARCHAR(140) NOT NULL,
            phone VARCHAR(40) NOT NULL DEFAULT '',
            address VARCHAR(255) DEFAULT '',
            nationality VARCHAR(80) DEFAULT '',
            id_number VARCHAR(80) DEFAULT '',
            loyalty_tier ENUM('Classic','Silver','Gold','Platinum') NOT NULL DEFAULT 'Classic',
            notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
            INDEX idx_name (full_name),
            INDEX idx_email (email)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS staff (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            employee_code VARCHAR(30) NOT NULL UNIQUE,
            full_name VARCHAR(120) NOT NULL,
            role_title VARCHAR(80) NOT NULL,
            department VARCHAR(80) NOT NULL,
            email VARCHAR(140) NOT NULL,
            phone VARCHAR(40) DEFAULT '',
            shift ENUM('Morning','Evening','Night','Flexible') NOT NULL DEFAULT 'Morning',
            salary DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            hire_date DATE NULL,
            status ENUM('Active','On Leave','Inactive') NOT NULL DEFAULT 'Active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS bookings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            booking_code VARCHAR(30) NOT NULL UNIQUE,
            customer_id INT NOT NULL,
            room_id INT NOT NULL,
            check_in DATE NOT NULL,
            check_out DATE NOT NULL,
            guests INT NOT NULL DEFAULT 1,
            nights INT NOT NULL DEFAULT 1,
            room_rate DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            tax_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            status ENUM('Pending','Confirmed','Checked In','Checked Out','Cancelled') NOT NULL DEFAULT 'Pending',
            payment_status ENUM('Unpaid','Partial','Paid','Refunded') NOT NULL DEFAULT 'Unpaid',
            special_requests TEXT,
            created_by INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
            FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE RESTRICT,
            INDEX idx_bstatus (status),
            INDEX idx_dates (check_in, check_out)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS food_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            category ENUM('Breakfast','Lunch','Dinner','Drinks') NOT NULL,
            price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            prep_time VARCHAR(30) DEFAULT '15 min',
            calories INT DEFAULT 0,
            is_available TINYINT(1) NOT NULL DEFAULT 1,
            is_featured TINYINT(1) NOT NULL DEFAULT 0,
            description TEXT,
            image_url VARCHAR(500) DEFAULT '',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_cat (category)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS food_orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_code VARCHAR(30) NOT NULL UNIQUE,
            customer_id INT NOT NULL,
            room_id INT NULL,
            order_type ENUM('Room Service','Dine In','Takeaway') NOT NULL DEFAULT 'Room Service',
            total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            status ENUM('Pending','Preparing','Ready','Delivered','Cancelled') NOT NULL DEFAULT 'Pending',
            payment_status ENUM('Unpaid','Paid','Refunded') NOT NULL DEFAULT 'Unpaid',
            notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
            FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE SET NULL,
            INDEX idx_ostatus (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS food_order_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_id INT NOT NULL,
            food_item_id INT NULL,
            item_name VARCHAR(120) NOT NULL,
            unit_price DECIMAL(10,2) NOT NULL,
            quantity INT NOT NULL DEFAULT 1,
            subtotal DECIMAL(10,2) NOT NULL,
            FOREIGN KEY (order_id) REFERENCES food_orders(id) ON DELETE CASCADE,
            FOREIGN KEY (food_item_id) REFERENCES food_items(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS payments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            payment_code VARCHAR(30) NOT NULL UNIQUE,
            customer_id INT NULL,
            payment_for ENUM('Booking','Food Order','Other') NOT NULL DEFAULT 'Booking',
            reference_id INT NULL,
            reference_code VARCHAR(40) DEFAULT '',
            amount DECIMAL(10,2) NOT NULL,
            method ENUM('Credit Card','Cash','Bank Transfer','Room Charge') NOT NULL DEFAULT 'Credit Card',
            status ENUM('Paid','Pending','Refunded') NOT NULL DEFAULT 'Paid',
            notes VARCHAR(255) DEFAULT '',
            paid_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS staff_tasks (
            id INT AUTO_INCREMENT PRIMARY KEY,
            staff_id INT NULL,
            title VARCHAR(180) NOT NULL,
            category VARCHAR(60) NOT NULL DEFAULT 'General',
            priority ENUM('Low','Medium','High','Urgent') NOT NULL DEFAULT 'Medium',
            status ENUM('Pending','In Progress','Completed') NOT NULL DEFAULT 'Pending',
            due_date DATE NULL,
            notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ];

    foreach ($schemas as $sql) {
        $pdo->exec($sql);
    }

    // Seed once if users table is empty
    $userCount = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($userCount > 0) {
        return;
    }

    $pdo->beginTransaction();
    try {
        // --- Settings ---
        $defaultSettings = [
            'hotel_name'        => 'Aurelia Grand Hotel',
            'hotel_tagline'     => 'Timeless Luxury • Five-Star Sanctuary',
            'hotel_email'       => 'concierge@aureliagrand.com',
            'hotel_phone'       => '+1 (212) 555-0194',
            'hotel_address'     => '480 Fifth Avenue, Manhattan, New York, NY 10018',
            'currency_symbol'   => '$',
            'tax_rate'          => '10',
            'check_in_time'     => '15:00',
            'check_out_time'    => '11:00',
            'staff_can_book'    => '1',
            'staff_can_orders'  => '1',
            'staff_can_rooms'   => '1',
            'allow_guest_reg'   => '1',
        ];
        $stmtSet = $pdo->prepare('INSERT IGNORE INTO settings (setting_key, setting_value) VALUES (?, ?)');
        foreach ($defaultSettings as $k => $v) {
            $stmtSet->execute([$k, $v]);
        }

        // --- Users (Securely hashed passwords) ---
        $adminHash = password_hash('Admin@123', PASSWORD_DEFAULT);
        $staffHash = password_hash('Staff@123', PASSWORD_DEFAULT);
        $guestHash = password_hash('Guest@123', PASSWORD_DEFAULT);

        $stmtUser = $pdo->prepare(
            'INSERT INTO users (username, email, password_hash, full_name, role, phone, status) VALUES (?, ?, ?, ?, ?, ?, ?)'
        );

        $stmtUser->execute(['admin', 'admin@aureliagrand.com', $adminHash, 'Victoria Sterling', 'admin', '+1 (212) 555-0100', 'active']);
        $adminId = (int)$pdo->lastInsertId();

        $staffUsers = [
            ['elena.vance',   'elena.vance@aureliagrand.com',   'Elena Vance',   '+1 (212) 555-0111'],
            ['marco.rossi',   'marco.rossi@aureliagrand.com',   'Marco Rossi',   '+1 (212) 555-0112'],
            ['david.chen',    'david.chen@aureliagrand.com',    'David Chen',    '+1 (212) 555-0113'],
            ['amara.okafor',  'amara.okafor@aureliagrand.com',  'Amara Okafor',  '+1 (212) 555-0114'],
        ];
        $staffUserIds = [];
        foreach ($staffUsers as $su) {
            $stmtUser->execute([$su[0], $su[1], $staffHash, $su[2], 'staff', $su[3], 'active']);
            $staffUserIds[] = (int)$pdo->lastInsertId();
        }

        $guestUsers = [
            ['sophia.laurent', 'sophia.laurent@example.com', 'Sophia Laurent', '+33 6 42 18 90 12'],
            ['james.miller',   'james.miller@example.com',   'James Miller',   '+1 (415) 555-0148'],
            ['priya.patel',    'priya.patel@example.com',    'Priya Patel',    '+44 7700 900412'],
            ['oliver.wright',  'oliver.wright@example.com',  'Oliver Wright',  '+1 (617) 555-0182'],
        ];
        $guestUserIds = [];
        foreach ($guestUsers as $gu) {
            $stmtUser->execute([$gu[0], $gu[1], $guestHash, $gu[2], 'customer', $gu[3], 'active']);
            $guestUserIds[] = (int)$pdo->lastInsertId();
        }

        // --- Rooms (10 luxury suites & rooms) ---
        $stmtRoom = $pdo->prepare(
            'INSERT INTO rooms (room_number, title, room_type, floor, capacity, size_sqm, price_per_night, status, amenities, description, image_url)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $roomsSeed = [
            ['101', 'Classic Twin Sanctuary',   'Classic Twin',    1, 2, 34, 210.00,  'Available',   'Wi-Fi, Rain Shower, Espresso Bar, Smart TV',            'Timeless understated comfort featuring twin plush beds, marble bath, and quiet courtyard views.', ''],
            ['204', 'Garden Terrace Suite',     'Garden Suite',    2, 2, 48, 320.00,  'Available',   'Private Terrace, Soaking Tub, Wi-Fi, Mini Bar',         'Sunlit ground-facing suite opening onto manicured boxwood gardens with private bistro seating.', ''],
            ['308', 'Deluxe King Suite',        'Deluxe King',     3, 2, 44, 295.00,  'Occupied',    'King Bed, City View, Lounge Area, Smart TV',            'Refined corner king suite appointed with bespoke oak cabinetry, silk drapery, and marble vanity.', ''],
            ['412', 'Harbour Junior Suite',     'Junior Suite',    4, 3, 52, 385.00,  'Booked',      'Harbour View, Daybed, Nespresso, Butler Service',       'Open-plan junior suite capturing golden harbour light with a dedicated reading salon.', ''],
            ['505', 'Executive Ocean View',     'Executive Suite', 5, 2, 58, 460.00,  'Available',   'Panoramic Sea View, Lounge Access, Jacuzzi, Wi-Fi',     'Elevated sanctuary offering sweeping ocean horizons, executive club access, and deep soaking tub.', ''],
            ['610', 'Family Grand Suite',       'Family Suite',    6, 4, 78, 540.00,  'Occupied',    '2 Bedrooms, Living Salon, Dining Table, Kitchenette',   'Expansive interconnecting residence designed for effortless family stays with curated amenities.', ''],
            ['704', 'Honeymoon Spa Suite',      'Spa Suite',       7, 2, 62, 610.00,  'Available',   'Private Sauna, Champagne Bar, Infinity Tub, Balcony',   'Intimate retreat crafted for romance with warm candlelight ambience, steam room, and marble tub.', ''],
            ['809', 'Skyline Corner Loft',      'Executive Suite', 8, 2, 65, 520.00,  'Maintenance', 'Floor-to-Ceiling Glass, Bar Cart, Workspace, Hi-Fi',    'Architectural double-aspect loft showcasing soaring skyline views and custom brass finishes.', ''],
            ['1001','Royal Penthouse Suite',    'Penthouse',      10, 4, 128,1250.00, 'Booked',      'Wrap Terrace, Private Chef, Cinema, Butler 24/7',       'Crown jewel residence with grand salon, private marble dining room, and panoramic rooftop terrace.', ''],
            ['1201','Presidential Aurelia Villa','Presidential',  12, 6, 195,2100.00, 'Available',   'Private Pool, Spa Room, Grand Piano, Chauffeur',        'Unrivalled flagship penthouse offering complete privacy, plunge pool, and dedicated concierge team.', ''],
        ];
        $roomIds = [];
        foreach ($roomsSeed as $r) {
            $stmtRoom->execute($r);
            $roomIds[$r[0]] = (int)$pdo->lastInsertId();
        }

        // --- Customers (6 realistic guests, 4 linked to login accounts) ---
        $stmtCust = $pdo->prepare(
            'INSERT INTO customers (user_id, full_name, email, phone, address, nationality, id_number, loyalty_tier, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $custSeed = [
            [$guestUserIds[0], 'Sophia Laurent',  'sophia.laurent@example.com', '+33 6 42 18 90 12', '24 Rue Saint-Honoré, Paris',      'France',         'FR-884129', 'Platinum', 'Prefers high floor, feather pillows, sparkling water.'],
            [$guestUserIds[1], 'James Miller',    'james.miller@example.com',   '+1 (415) 555-0148', '710 Pacific Ave, San Francisco',  'United States',  'US-492011', 'Gold',     'Frequent business traveler, early breakfast requested.'],
            [$guestUserIds[2], 'Priya Patel',     'priya.patel@example.com',    '+44 7700 900412',   '18 Kensington Park Rd, London',   'United Kingdom', 'UK-731590', 'Silver',   'Vegetarian dining preferences noted.'],
            [$guestUserIds[3], 'Oliver Wright',   'oliver.wright@example.com',  '+1 (617) 555-0182', '92 Beacon St, Boston',            'United States',  'US-610283', 'Classic',  'Honeymoon anniversary stay.'],
            [null,             'Isabella Romano', 'isabella.romano@example.com','+39 02 5550 1834',  'Via Brera 14, Milan',             'Italy',          'IT-339821', 'Gold',     'VIP returning guest — complimentary airport transfer.'],
            [null,             'Marcus Bennett',  'marcus.bennett@example.com', '+1 (312) 555-0199', '300 N Michigan Ave, Chicago',     'United States',  'US-904512', 'Silver',   'Corporate account — late check-out approved.'],
        ];
        $custIds = [];
        foreach ($custSeed as $c) {
            $stmtCust->execute($c);
            $custIds[] = (int)$pdo->lastInsertId();
        }

        // --- Staff Members (6 employees, 4 with login accounts) ---
        $stmtStaff = $pdo->prepare(
            'INSERT INTO staff (user_id, employee_code, full_name, role_title, department, email, phone, shift, salary, hire_date, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $staffSeed = [
            [$staffUserIds[0], 'EMP-101', 'Elena Vance',     'Front Desk Manager',   'Front Office', 'elena.vance@aureliagrand.com',   '+1 (212) 555-0111', 'Morning',  6400.00, '2021-03-15', 'Active'],
            [$staffUserIds[1], 'EMP-102', 'Marco Rossi',     'Executive Chef',       'Culinary',     'marco.rossi@aureliagrand.com',   '+1 (212) 555-0112', 'Evening',  7800.00, '2020-08-01', 'Active'],
            [$staffUserIds[2], 'EMP-103', 'David Chen',      'Chief Concierge',      'Guest Services','david.chen@aureliagrand.com',   '+1 (212) 555-0113', 'Morning',  5200.00, '2022-01-10', 'Active'],
            [$staffUserIds[3], 'EMP-104', 'Amara Okafor',    'Housekeeping Lead',    'Housekeeping', 'amara.okafor@aureliagrand.com',  '+1 (212) 555-0114', 'Flexible', 4500.00, '2022-06-22', 'Active'],
            [null,             'EMP-105', 'Lucas Moreau',    'Sommelier & Maître D', 'Restaurant',   'lucas.moreau@aureliagrand.com',  '+1 (212) 555-0115', 'Evening',  5400.00, '2023-02-14', 'Active'],
            [null,             'EMP-106', 'Nadia Kowalski',  'Facilities Engineer',  'Maintenance',  'nadia.k@aureliagrand.com',       '+1 (212) 555-0116', 'Night',    4900.00, '2023-09-05', 'On Leave'],
        ];
        $staffIds = [];
        foreach ($staffSeed as $s) {
            $stmtStaff->execute($s);
            $staffIds[] = (int)$pdo->lastInsertId();
        }

        // --- Food & Drinks Menu (16 curated items across 4 categories) ---
        $stmtFood = $pdo->prepare(
            'INSERT INTO food_items (name, category, price, prep_time, calories, is_available, is_featured, description, image_url)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $foodSeed = [
            // Breakfast
            ['Eggs Benedict Royale',     'Breakfast', 24.00, '15 min', 580, 1, 1, 'Poached farm eggs, smoked Scottish salmon, toasted brioche, and velvety champagne hollandaise.', ''],
            ['Belgian Berry Waffles',    'Breakfast', 19.00, '12 min', 520, 1, 0, 'Crisp pearl-sugar waffles topped with macerated berries, whipped mascarpone, and warm maple.', ''],
            ['Truffle Mushroom Omelette','Breakfast', 22.00, '14 min', 430, 1, 0, 'Three-egg French omelette folded with wild chanterelles, aged Comté, and shaved black truffle.', ''],
            ['Avocado Brioche Tartine',  'Breakfast', 18.00, '10 min', 410, 1, 0, 'Charred sourdough brioche, heirloom tomatoes, citrus avocado mash, poached egg, micro basil.', ''],
            // Lunch
            ['Wagyu Signature Burger',   'Lunch',     36.00, '18 min', 820, 1, 1, 'Prime A5 Wagyu patty, caramelized shallots, aged Gruyère, truffle aioli, and hand-cut fries.', ''],
            ['Caesar Royale Salad',      'Lunch',     23.00, '10 min', 390, 1, 0, 'Baby gem lettuce, 24-month Parmigiano crisps, sourdough croutons, and anchovy-citrus dressing.', ''],
            ['Mediterranean Sea Bass',   'Lunch',     42.00, '20 min', 510, 1, 0, 'Pan-seared sea bass fillet over roasted fennel, saffron broth, olives, and charred lemon.', ''],
            ['Burrata Heirloom Pasta',   'Lunch',     29.00, '15 min', 640, 1, 0, 'Artisan tagliolini tossed in San Marzano confit, creamy Pugliese burrata, and sweet basil oil.', ''],
            // Dinner
            ['Lobster Thermidor',        'Dinner',    78.00, '28 min', 760, 1, 1, 'Whole Atlantic lobster glazed with Cognac mustard velouté, Gruyère gratin, and herb asparagus.', ''],
            ['Prime Ribeye Steak',       'Dinner',    68.00, '25 min', 890, 1, 1, 'Dry-aged 14oz prime ribeye char-grilled over oak with bone marrow jus and garlic pomme purée.', ''],
            ['Saffron Seafood Risotto',  'Dinner',    48.00, '22 min', 610, 1, 0, 'Acquerello rice gently simmered in saffron fumet with tiger prawns, scallops, and citrus zest.', ''],
            ['Herb-Crusted Rack of Lamb','Dinner',    64.00, '26 min', 720, 1, 0, 'Roasted Colorado lamb rack with rosemary crust, baby carrots, and velvety red wine reduction.', ''],
            // Drinks
            ['Smoked Espresso Martini',  'Drinks',    18.00, '5 min',  190, 1, 1, 'Single-origin espresso shaken with artisanal vodka, coffee liqueur, and subtle vanilla smoke.', ''],
            ['Golden Mango Sunset',      'Drinks',    14.00, '4 min',  150, 1, 0, 'Fresh Alphonso mango purée, passionfruit nectar, ginger fizz, and edible gold rim garnish.', ''],
            ['Vintage Champagne Flute',  'Drinks',    32.00, '3 min',  120, 1, 1, 'Chilled Grand Cru Brut Champagne with fine persistent bubbles and notes of brioche and pear.', ''],
            ['Kyoto Matcha Velvet Latte','Drinks',    11.00, '5 min',  140, 1, 0, 'Ceremonial-grade stone-ground matcha whisked with silky oat milk and raw blossom honey.', ''],
        ];
        $foodIds = [];
        foreach ($foodSeed as $f) {
            $stmtFood->execute($f);
            $foodIds[$f[0]] = ['id' => (int)$pdo->lastInsertId(), 'price' => $f[2], 'name' => $f[0]];
        }

        // --- Bookings (10 bookings spanning past 5 months & current stays) ---
        $today = new DateTimeImmutable('today');
        $bookingsData = [
            ['BK-202601', $custIds[0], $roomIds['1001'], $today->modify('-145 days'), 3, 'Checked Out', 'Paid',    2, 'Champagne welcome requested.'],
            ['BK-202602', $custIds[1], $roomIds['505'],  $today->modify('-118 days'), 4, 'Checked Out', 'Paid',    1, 'Late evening arrival.'],
            ['BK-202603', $custIds[4], $roomIds['1201'], $today->modify('-92 days'),  2, 'Checked Out', 'Paid',    2, 'Airport Rolls-Royce pickup.'],
            ['BK-202604', $custIds[2], $roomIds['204'],  $today->modify('-64 days'),  3, 'Checked Out', 'Paid',    2, 'Vegetarian welcome platter.'],
            ['BK-202605', $custIds[5], $roomIds['704'],  $today->modify('-36 days'),  2, 'Checked Out', 'Paid',    2, 'Spa session reservation at 6 PM.'],
            ['BK-202606', $custIds[3], $roomIds['308'],  $today->modify('-18 days'),  3, 'Checked Out', 'Paid',    2, 'Rose petals on arrival.'],
            ['BK-202607', $custIds[1], $roomIds['308'],  $today->modify('-2 days'),   4, 'Checked In',  'Paid',    1, 'Quiet floor away from elevator.'],
            ['BK-202608', $custIds[4], $roomIds['610'],  $today->modify('-1 day'),    5, 'Checked In',  'Partial', 4, 'Extra crib and highchair required.'],
            ['BK-202609', $custIds[0], $roomIds['1001'], $today->modify('+3 days'),   4, 'Confirmed',   'Paid',    2, 'Private dining on terrace night 2.'],
            ['BK-202610', $custIds[2], $roomIds['412'],  $today->modify('+7 days'),   3, 'Pending',     'Unpaid',  2, 'Early check-in if available.'],
        ];

        $stmtBooking = $pdo->prepare(
            'INSERT INTO bookings (booking_code, customer_id, room_id, check_in, check_out, guests, nights, room_rate, tax_amount, total_amount, status, payment_status, special_requests, created_by, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmtPay = $pdo->prepare(
            'INSERT INTO payments (payment_code, customer_id, payment_for, reference_id, reference_code, amount, method, status, notes, paid_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $roomRateLookup = [];
        foreach ($roomsSeed as $r) {
            $roomRateLookup[$roomIds[$r[0]]] = $r[6];
        }

        $payIdx = 1;
        foreach ($bookingsData as $b) {
            [$code, $cid, $rid, $checkInObj, $nights, $status, $payStatus, $guests, $notes] = $b;
            $checkOutObj = $checkInObj->modify("+{$nights} days");
            $rate = $roomRateLookup[$rid];
            $sub  = $rate * $nights;
            $tax  = round($sub * 0.10, 2);
            $tot  = $sub + $tax;
            $createdAt = $checkInObj->modify('-2 days')->format('Y-m-d 14:20:00');
            $stmtBooking->execute([
                $code, $cid, $rid,
                $checkInObj->format('Y-m-d'), $checkOutObj->format('Y-m-d'),
                $guests, $nights, $rate, $tax, $tot, $status, $payStatus, $notes, $adminId, $createdAt
            ]);
            $bid = (int)$pdo->lastInsertId();

            if ($payStatus === 'Paid' || $payStatus === 'Partial') {
                $paidAmt = $payStatus === 'Partial' ? round($tot * 0.5, 2) : $tot;
                $method = ($payIdx % 3 === 0) ? 'Bank Transfer' : (($payIdx % 2 === 0) ? 'Credit Card' : 'Credit Card');
                $stmtPay->execute([
                    'PAY-' . str_pad((string)(1000 + $payIdx), 4, '0', STR_PAD_LEFT),
                    $cid, 'Booking', $bid, $code, $paidAmt, $method, 'Paid',
                    $payStatus === 'Partial' ? '50% advance deposit received' : 'Full reservation settlement',
                    $checkInObj->format('Y-m-d 16:00:00')
                ]);
                $payIdx++;
            }
        }

        // --- Food Orders (12 realistic orders across statuses & dates) ---
        $ordersSeed = [
            ['ORD-5001', $custIds[0], $roomIds['1001'], 'Room Service', 'Delivered', 'Paid',    '-144 days', [['Lobster Thermidor', 2], ['Vintage Champagne Flute', 2]], 'Silver tray service to terrace.'],
            ['ORD-5002', $custIds[1], $roomIds['505'],  'Dine In',      'Delivered', 'Paid',    '-116 days', [['Prime Ribeye Steak', 1], ['Smoked Espresso Martini', 1]], 'Medium-rare.'],
            ['ORD-5003', $custIds[4], $roomIds['1201'], 'Room Service', 'Delivered', 'Paid',    '-91 days',  [['Eggs Benedict Royale', 2], ['Kyoto Matcha Velvet Latte', 2]], 'Deliver at 8:30 AM.'],
            ['ORD-5004', $custIds[2], $roomIds['204'],  'Dine In',      'Delivered', 'Paid',    '-63 days',  [['Burrata Heirloom Pasta', 2], ['Golden Mango Sunset', 2]], 'No garlic on side.'],
            ['ORD-5005', $custIds[5], $roomIds['704'],  'Room Service', 'Delivered', 'Paid',    '-35 days',  [['Saffron Seafood Risotto', 2], ['Vintage Champagne Flute', 2]], 'Anniversary dessert card.'],
            ['ORD-5006', $custIds[3], $roomIds['308'],  'Dine In',      'Delivered', 'Paid',    '-17 days',  [['Wagyu Signature Burger', 2], ['Caesar Royale Salad', 1]], 'Extra truffle aioli.'],
            ['ORD-5007', $custIds[1], $roomIds['308'],  'Room Service', 'Delivered', 'Paid',    '-1 day',    [['Truffle Mushroom Omelette', 1], ['Belgian Berry Waffles', 1], ['Kyoto Matcha Velvet Latte', 1]], 'Morning tray.'],
            ['ORD-5008', $custIds[4], $roomIds['610'],  'Room Service', 'Ready',     'Paid',    '0 days',    [['Mediterranean Sea Bass', 2], ['Burrata Heirloom Pasta', 2], ['Golden Mango Sunset', 4]], 'Family dinner setup.'],
            ['ORD-5009', $custIds[1], $roomIds['308'],  'Dine In',      'Preparing', 'Unpaid',  '0 days',    [['Prime Ribeye Steak', 1], ['Smoked Espresso Martini', 2]], 'Window table #4.'],
            ['ORD-5010', $custIds[0], null,             'Dine In',      'Pending',   'Unpaid',  '0 days',    [['Lobster Thermidor', 1], ['Vintage Champagne Flute', 1]], 'VIP lounge arrival.'],
            ['ORD-5011', $custIds[2], null,             'Takeaway',     'Pending',   'Unpaid',  '0 days',    [['Avocado Brioche Tartine', 1], ['Kyoto Matcha Velvet Latte', 2]], 'Ready for pickup at cafe.'],
            ['ORD-5012', $custIds[5], null,             'Dine In',      'Cancelled', 'Refunded','-10 days',  [['Herb-Crusted Rack of Lamb', 1]], 'Guest rescheduled dinner.'],
        ];

        $stmtOrder = $pdo->prepare(
            'INSERT INTO food_orders (order_code, customer_id, room_id, order_type, total_amount, status, payment_status, notes, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmtOrderItem = $pdo->prepare(
            'INSERT INTO food_order_items (order_id, food_item_id, item_name, unit_price, quantity, subtotal)
             VALUES (?, ?, ?, ?, ?, ?)'
        );

        foreach ($ordersSeed as $o) {
            [$ocode, $cid, $rid, $otype, $ostatus, $opay, $dateMod, $items, $onotes] = $o;
            $total = 0.0;
            foreach ($items as [$fname, $qty]) {
                $total += $foodIds[$fname]['price'] * $qty;
            }
            $createdAt = $today->modify($dateMod)->format('Y-m-d H:i:s');
            $stmtOrder->execute([$ocode, $cid, $rid, $otype, $total, $ostatus, $opay, $onotes, $createdAt]);
            $oid = (int)$pdo->lastInsertId();

            foreach ($items as [$fname, $qty]) {
                $fi = $foodIds[$fname];
                $sub = $fi['price'] * $qty;
                $stmtOrderItem->execute([$oid, $fi['id'], $fi['name'], $fi['price'], $qty, $sub]);
            }

            if ($opay === 'Paid') {
                $stmtPay->execute([
                    'PAY-' . str_pad((string)(1000 + $payIdx), 4, '0', STR_PAD_LEFT),
                    $cid, 'Food Order', $oid, $ocode, $total,
                    ($payIdx % 2 === 0) ? 'Room Charge' : 'Credit Card', 'Paid',
                    'Restaurant order settlement', $createdAt
                ]);
                $payIdx++;
            }
        }

        // --- Staff Operational Tasks ---
        $stmtTask = $pdo->prepare(
            'INSERT INTO staff_tasks (staff_id, title, category, priority, status, due_date, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $tasksSeed = [
            [$staffIds[0], 'Prepare VIP arrival dossier for Sophia Laurent', 'Front Office', 'High',   'In Progress', $today->format('Y-m-d'), 'Confirm Royal Penthouse Butler handoff & champagne chill.'],
            [$staffIds[1], 'Finalize tasting menu prep for private dinner',  'Culinary',     'High',   'Pending',     $today->format('Y-m-d'), 'Verify fresh Maine lobster delivery at 14:00.'],
            [$staffIds[3], 'Inspect deep-clean of Room 809 post-repair',     'Housekeeping', 'Urgent', 'Pending',     $today->format('Y-m-d'), 'HVAC technician finishing calibration this afternoon.'],
            [$staffIds[2], 'Arrange Rolls-Royce airport transfer for Suite 1001', 'Concierge','Medium','Completed',  $today->format('Y-m-d'), 'Driver confirmed Terminal 4 Gate B.'],
            [$staffIds[3], 'Evening turndown service for occupied suites',   'Housekeeping', 'Medium', 'Pending',     $today->format('Y-m-d'), 'Rooms 308 and 610 — add lavender mist & chocolates.'],
            [$staffIds[1], 'Restock artisan pastry bar for breakfast',       'Culinary',     'Low',    'Completed',   $today->modify('-1 day')->format('Y-m-d'), 'Completed by pastry team.'],
            [$staffIds[0], 'Confirm group corporate billing for next week',  'Front Office', 'Medium', 'In Progress', $today->modify('+2 days')->format('Y-m-d'), 'Pending signature from Chicago office.'],
            [$staffIds[2], 'Reserve private opera box for Guest #2',         'Concierge',    'Low',    'Pending',     $today->modify('+1 day')->format('Y-m-d'), 'Two front orchestra seats preferred.'],
        ];
        foreach ($tasksSeed as $t) {
            $stmtTask->execute($t);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

// -----------------------------------------------------------------------------
// 3. CORE HELPER FUNCTIONS (SECURITY, SETTINGS, FORMATTERS, SVG ARTWORK)
// -----------------------------------------------------------------------------
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function getCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(getCsrfToken()) . '">';
}

function verifyCsrf(): void
{
    $token = (string)($_POST['csrf_token'] ?? $_GET['csrf_token'] ?? '');
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        setFlash('error', 'Security verification failed. Please try again.');
        redirectTo($_SERVER['REQUEST_URI'] ?? 'index.php');
    }
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function consumeFlashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

function redirectTo(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function getAllSettings(PDO $pdo): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $rows = $pdo->query('SELECT setting_key, setting_value FROM settings')->fetchAll();
    $cache = [];
    foreach ($rows as $row) {
        $cache[$row['setting_key']] = $row['setting_value'];
    }
    return $cache;
}

function money(float|int|string $amount, array $settings): string
{
    $sym = $settings['currency_symbol'] ?? '$';
    return $sym . number_format((float)$amount, 2);
}

function sanitizeImageUrl(string $url): string
{
    $url = trim($url);
    if ($url === '') {
        return '';
    }
    if (preg_match('#^(https?://|data:image/(png|jpeg|jpg|webp|gif|svg\+xml);base64,)#i', $url)) {
        return $url;
    }
    return '';
}

function statusBadgeClass(string $status): string
{
    return match ($status) {
        'Available', 'Confirmed', 'Checked Out', 'Delivered', 'Paid', 'Completed', 'Active', 'active' => 'badge-success',
        'Booked', 'Pending', 'Preparing', 'Partial', 'In Progress', 'On Leave' => 'badge-warning',
        'Occupied', 'Checked In', 'Ready', 'Gold', 'Platinum' => 'badge-info',
        'Maintenance', 'Cancelled', 'Refunded', 'Unpaid', 'Inactive', 'inactive', 'Urgent' => 'badge-danger',
        'High' => 'badge-warning',
        'Medium' => 'badge-info',
        'Low', 'Classic', 'Silver' => 'badge-neutral',
        default => 'badge-neutral',
    };
}

function generateCode(string $prefix): string
{
    return $prefix . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5)) . random_int(10, 99);
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function userDashboardUrl(string $role): string
{
    return match ($role) {
        'admin'    => 'index.php?view=admin&tab=overview',
        'staff'    => 'index.php?view=staff&tab=overview',
        'customer' => 'index.php?view=customer&tab=overview',
        default    => 'index.php?view=home',
    };
}

function getCustomerByUserId(PDO $pdo, int $userId): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM customers WHERE user_id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function getStaffByUserId(PDO $pdo, int $userId): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM staff WHERE user_id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Clean inline SVG icon library (zero external CDN required)
 */
function icon(string $name, int $size = 18): string
{
    $paths = [
        'dashboard'  => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/>',
        'bed'        => '<path d="M2 18v-6a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v6"/><path d="M4 10V6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v4"/><path d="M2 15h20"/><path d="M2 18v2M22 18v2"/>',
        'utensils'   => '<path d="M3 2v7a3 3 0 0 0 6 0V2"/><path d="M6 2v20"/><path d="M18 2c-2.5 0-4 2.5-4 6v4h4v10"/>',
        'bag'        => '<path d="M6 7h12l1 13H5L6 7z"/><path d="M9 7V5a3 3 0 0 1 6 0v2"/>',
        'calendar'   => '<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M8 2v4M16 2v4M3 9h18"/>',
        'users'      => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><circle cx="17" cy="9" r="2.5"/><path d="M15.5 14.5a5 5 0 0 1 6 5.5"/>',
        'staff'      => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 11l-3 3-1.5-1.5"/>',
        'tasks'      => '<path d="M9 6h11M9 12h11M9 18h11"/><path d="M3 6l1.5 1.5L7 5M3 12l1.5 1.5L7 11M3 18l1.5 1.5L7 17"/>',
        'card'       => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/>',
        'chart'      => '<path d="M3 3v18h18"/><path d="M7 15l4-5 4 3 5-7"/>',
        'shield'     => '<path d="M12 2l8 3v6c0 5.5-3.4 9.5-8 11-4.6-1.5-8-5.5-8-11V5l8-3z"/>',
        'settings'   => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.6 1.6 0 0 0 .3 1.8l.1.1-1.9 3.3-.2-.1a1.6 1.6 0 0 0-1.9.3l-.2.2h-3.8l-.1-.2a1.6 1.6 0 0 0-1.9-.3l-.2.1-1.9-3.3.1-.1a1.6 1.6 0 0 0 .3-1.8v-.3a1.6 1.6 0 0 0-1.4-.9H3V9.9h.3a1.6 1.6 0 0 0 1.4-1l-.1-.3L2.7 5.3l1.9-3.3.2.1a1.6 1.6 0 0 0 1.9-.3l.2-.2h3.8l.1.2a1.6 1.6 0 0 0 1.9.3l.2-.1 1.9 3.3-.1.1a1.6 1.6 0 0 0-.3 1.8v.3a1.6 1.6 0 0 0 1.4.9h.3v4.4h-.3a1.6 1.6 0 0 0-1.4 1z"/>',
        'logout'     => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/>',
        'plus'       => '<path d="M12 5v14M5 12h14"/>',
        'edit'       => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 1 1 3 3L7 19l-4 1 1-4Z"/>',
        'trash'      => '<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v6M14 11v6"/>',
        'search'     => '<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/>',
        'eye'        => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'check'      => '<path d="M20 6L9 17l-5-5"/>',
        'x'          => '<path d="M18 6L6 18M6 6l12 12"/>',
        'star'       => '<path d="M12 2l3 6.3 7 .9-5 4.9 1.2 6.9-6.2-3.4-6.2 3.4L7 14.1 2 9.2l7-.9z"/>',
        'download'   => '<path d="M12 3v12M7 10l5 5 5-5M5 21h14"/>',
        'print'      => '<path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="7"/>',
        'menu'       => '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'user'       => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'clock'      => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'cart'       => '<circle cx="9" cy="20" r="1.5"/><circle cx="17" cy="20" r="1.5"/><path d="M2 3h3l2.5 12.5h11l2.5-9H6"/>',
        'dollar'     => '<path d="M12 2v20M17 6.5c0-1.9-2.2-3-5-3s-5 1.1-5 3 2 2.8 5 3.5 5 1.6 5 3.8-2.2 3.2-5 3.2-5-1.2-5-3.2"/>',
        'sparkles'   => '<path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8zM5 3l.8 2.2L8 6l-2.2.8L5 9l-.8-2.2L2 6l2.2-.8z"/>',
        'home'       => '<path d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
        'key'        => '<circle cx="7.5" cy="15.5" r="4.5"/><path d="M10.8 12.2L21 2M17 6l3 3M14 9l2.5 2.5"/>',
        'arrowRight' => '<path d="M5 12h14M13 5l7 7-7 7"/>',
        'bell'       => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0"/>',
        'grid'       => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'list'       => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
    ];
    $p = $paths[$name] ?? '<circle cx="12" cy="12" r="8"/>';
    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

/**
 * Aurelia Grand Hotel — Bespoke Luxury Crest Logo SVG
 */
function hotelLogoSvg(int $size = 42): string
{
    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg" aria-label="Aurelia Grand Hotel Logo">'
        . '<defs><linearGradient id="agGold" x1="0" y1="0" x2="48" y2="48" gradientUnits="userSpaceOnUse">'
        . '<stop offset="0%" stop-color="#f2d68a"/><stop offset="50%" stop-color="#c9a24b"/><stop offset="100%" stop-color="#9e7828"/></linearGradient></defs>'
        . '<rect x="2" y="2" width="44" height="44" rx="12" fill="#0d1c32" stroke="url(#agGold)" stroke-width="2"/>'
        . '<path d="M16 14l4 4 4-6 4 6 4-4-2 7H18l-2-7z" fill="url(#agGold)"/>'
        . '<path d="M14 36L24 19l10 17h-3.8l-2-3.6h-8.4l-2 3.6H14zm7.4-6.8h5.2L24 24.4l-2.6 4.8z" fill="url(#agGold)"/>'
        . '<line x1="12" y1="39.5" x2="36" y2="39.5" stroke="url(#agGold)" stroke-width="1.4" stroke-linecap="round" opacity="0.8"/>'
        . '</svg>';
}

/**
 * Guaranteed-never-broken luxury hotel suite illustration (inline SVG Data URI)
 */
function roomSvgDataUri(string $roomType, string $roomNumber = ''): string
{
    $palettes = [
        'Presidential'    => ['#081326', '#1b355c', '#e6c572', '#26436e', 'city'],
        'Penthouse'       => ['#0d182b', '#223354', '#d8b460', '#314568', 'sunset'],
        'Spa Suite'       => ['#10222f', '#1f4152', '#dec07a', '#2c5569', 'sea'],
        'Executive Suite' => ['#0c1a30', '#1d3659', '#cfa954', '#2e4a73', 'city'],
        'Family Suite'    => ['#16243d', '#2a4169', '#dab768', '#3c5580', 'sunset'],
        'Garden Suite'    => ['#122624', '#21453e', '#d6b462', '#315e54', 'garden'],
        'Junior Suite'    => ['#142138', '#273f66', '#d8b566', '#35517d', 'sea'],
        'Deluxe King'     => ['#101e34', '#233b5f', '#d9b560', '#314e78', 'city'],
        'Classic Twin'    => ['#172438', '#2d4363', '#cfa852', '#42597d', 'sunset'],
    ];
    $p = $palettes[$roomType] ?? ['#101e34', '#233b5f', '#d9b560', '#314e78', 'city'];
    [$bg1, $bg2, $gold, $mid, $vista] = $p;

    if ($vista === 'sea') {
        $winBg = '<rect x="115" y="28" width="210" height="118" rx="4" fill="#173d5e"/>'
            . '<circle cx="272" cy="64" r="18" fill="#f2d68d" opacity="0.85"/>'
            . '<path d="M115 104 Q165 96 220 105 T325 102 L325 146 L115 146 Z" fill="#0f2f4b"/>'
            . '<path d="M115 118 Q175 110 235 120 T325 116" stroke="#f0d592" stroke-width="1.5" opacity="0.55" fill="none"/>';
    } elseif ($vista === 'garden') {
        $winBg = '<rect x="115" y="28" width="210" height="118" rx="4" fill="#1c473e"/>'
            . '<circle cx="155" cy="95" r="32" fill="#2a6354"/>'
            . '<circle cx="215" cy="108" r="28" fill="#235447"/>'
            . '<circle cx="285" cy="90" r="38" fill="#2f6e5d"/>'
            . '<circle cx="235" cy="52" r="14" fill="#f3dca0" opacity="0.75"/>';
    } elseif ($vista === 'sunset') {
        $winBg = '<rect x="115" y="28" width="210" height="118" rx="4" fill="#2b2c52"/>'
            . '<rect x="115" y="88" width="210" height="58" fill="#6b444f" opacity="0.65"/>'
            . '<circle cx="220" cy="90" r="26" fill="#ecc474" opacity="0.85"/>'
            . '<path d="M115 120 L150 96 L185 112 L230 85 L278 108 L325 94 L325 146 L115 146 Z" fill="#151b33"/>';
    } else {
        $winBg = '<rect x="115" y="28" width="210" height="118" rx="4" fill="#0b172c"/>'
            . '<rect x="132" y="68" width="24" height="78" fill="#162947"/><rect x="162" y="50" width="30" height="96" fill="#1d3559"/>'
            . '<rect x="200" y="74" width="22" height="72" fill="#142540"/><rect x="230" y="42" width="34" height="104" fill="#1f385e"/>'
            . '<rect x="272" y="64" width="28" height="82" fill="#182c4a"/>'
            . '<g fill="#f0d386" opacity="0.7"><rect x="168" y="60" width="4" height="4"/><rect x="178" y="60" width="4" height="4"/><rect x="168" y="72" width="4" height="4"/><rect x="238" y="52" width="4" height="4"/><rect x="250" y="52" width="4" height="4"/><rect x="238" y="66" width="4" height="4"/><rect x="250" y="78" width="4" height="4"/><rect x="280" y="74" width="4" height="4"/></g>'
            . '<circle cx="145" cy="46" r="10" fill="#f3daa0" opacity="0.7"/>';
    }

    $label = e($roomType . ($roomNumber !== '' ? ' · #' . $roomNumber : ''));
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 440 260" width="440" height="260">'
        . '<defs>'
        . '<linearGradient id="wall" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="' . $bg1 . '"/><stop offset="100%" stop-color="' . $bg2 . '"/></linearGradient>'
        . '<linearGradient id="floor" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#1d1816"/><stop offset="100%" stop-color="#0e0b0a"/></linearGradient>'
        . '<linearGradient id="sheet" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#fcfaf5"/><stop offset="100%" stop-color="#dfd7c8"/></linearGradient>'
        . '<linearGradient id="glow" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="' . $gold . '" stop-opacity="0.45"/><stop offset="100%" stop-color="' . $gold . '" stop-opacity="0"/></linearGradient>'
        . '</defs>'
        . '<rect width="440" height="260" fill="url(#wall)"/>'
        . '<rect y="190" width="440" height="70" fill="url(#floor)"/>'
        . '<line x1="0" y1="190" x2="440" y2="190" stroke="' . $gold . '" stroke-width="1" opacity="0.35"/>'
        . $winBg
        // Window mullions & luxury curtains
        . '<rect x="115" y="28" width="210" height="118" rx="4" fill="none" stroke="' . $gold . '" stroke-width="2" opacity="0.7"/>'
        . '<line x1="185" y1="28" x2="185" y2="146" stroke="' . $gold . '" stroke-width="1.5" opacity="0.5"/>'
        . '<line x1="255" y1="28" x2="255" y2="146" stroke="' . $gold . '" stroke-width="1.5" opacity="0.5"/>'
        . '<path d="M96 22 h28 l-6 170 H92 Z" fill="' . $mid . '" opacity="0.92"/>'
        . '<path d="M316 22 h28 l4 170 H322 Z" fill="' . $mid . '" opacity="0.92"/>'
        // Warm chandelier glow
        . '<ellipse cx="220" cy="24" rx="70" ry="30" fill="url(#glow)"/>'
        . '<line x1="220" y1="0" x2="220" y2="20" stroke="' . $gold . '" stroke-width="2"/>'
        . '<path d="M196 20 h48 l-8 10 h-32 Z" fill="' . $gold . '" opacity="0.9"/>'
        // Headboard
        . '<rect x="110" y="138" width="220" height="62" rx="10" fill="' . $mid . '" stroke="' . $gold . '" stroke-width="1.5"/>'
        . '<rect x="122" y="148" width="196" height="44" rx="6" fill="none" stroke="' . $gold . '" stroke-width="0.8" opacity="0.45"/>'
        // Bedside tables & warm lamps
        . '<rect x="52" y="178" width="46" height="36" rx="3" fill="#2c221e" stroke="' . $gold . '" stroke-width="1" opacity="0.9"/>'
        . '<rect x="69" y="156" width="12" height="22" rx="2" fill="' . $gold . '" opacity="0.85"/>'
        . '<polygon points="60,156 90,156 84,136 66,136" fill="#f7e2aa"/>'
        . '<ellipse cx="75" cy="148" rx="30" ry="20" fill="url(#glow)"/>'
        . '<rect x="342" y="178" width="46" height="36" rx="3" fill="#2c221e" stroke="' . $gold . '" stroke-width="1" opacity="0.9"/>'
        . '<rect x="359" y="156" width="12" height="22" rx="2" fill="' . $gold . '" opacity="0.85"/>'
        . '<polygon points="350,156 380,156 374,136 356,136" fill="#f7e2aa"/>'
        . '<ellipse cx="365" cy="148" rx="30" ry="20" fill="url(#glow)"/>'
        // Luxury Bed & pillows
        . '<rect x="96" y="182" width="248" height="44" rx="8" fill="#1f1714" stroke="' . $gold . '" stroke-width="1.2"/>'
        . '<rect x="104" y="168" width="232" height="38" rx="10" fill="url(#sheet)"/>'
        . '<rect x="132" y="156" width="76" height="24" rx="10" fill="#fffdf8" stroke="#d8cdb8"/>'
        . '<rect x="232" y="156" width="76" height="24" rx="10" fill="#fffdf8" stroke="#d8cdb8"/>'
        . '<rect x="104" y="188" width="232" height="20" rx="4" fill="' . $gold . '" opacity="0.82"/>'
        . '<rect x="116" y="228" width="208" height="12" rx="6" fill="' . $gold . '" opacity="0.18"/>'
        . '</svg>';

    return 'data:image/svg+xml;base64,' . base64_encode($svg);
}

/**
 * Guaranteed-never-broken gourmet dish / drink illustration (inline SVG Data URI)
 */
function foodSvgDataUri(string $category, string $name = ''): string
{
    $themes = [
        'Breakfast' => ['#1a1714', '#332920', '#e3b857', '#d97a41', '#f7ecd6'],
        'Lunch'     => ['#111f2c', '#1e384e', '#d6ae55', '#5d9b6e', '#f5f2e9'],
        'Dinner'    => ['#0d1424', '#1d2842', '#e0ba60', '#a9483b', '#f2ece1'],
        'Drinks'    => ['#141225', '#2a2244', '#e5c16a', '#c97e38', '#f5efe2'],
    ];
    $t = $themes[$category] ?? $themes['Dinner'];
    [$bg1, $bg2, $gold, $accent, $plate] = $t;

    if ($category === 'Drinks') {
        $dish = '<ellipse cx="210" cy="212" rx="74" ry="12" fill="rgba(0,0,0,0.45)"/>'
            . '<rect x="205" y="142" width="10" height="66" rx="4" fill="' . $gold . '" opacity="0.85"/>'
            . '<ellipse cx="210" cy="208" rx="34" ry="8" fill="#d9c69a" opacity="0.8"/>'
            . '<path d="M148 76 L272 76 L222 146 L198 146 Z" fill="rgba(255,255,255,0.14)" stroke="' . $gold . '" stroke-width="2"/>'
            . '<path d="M161 92 L259 92 L219 143 L201 143 Z" fill="' . $accent . '" opacity="0.88"/>'
            . '<ellipse cx="210" cy="92" rx="49" ry="9" fill="#f3d58e" opacity="0.72"/>'
            . '<circle cx="256" cy="76" r="14" fill="#d98a2b" stroke="#f7e3a8" stroke-width="2"/>'
            . '<circle cx="195" cy="108" r="3" fill="#fff" opacity="0.65"/><circle cx="222" cy="118" r="2.2" fill="#fff" opacity="0.6"/>'
            . '<line x1="210" y1="68" x2="262" y2="42" stroke="#f2e2b8" stroke-width="2.5" stroke-linecap="round"/>';
    } elseif ($category === 'Breakfast') {
        $dish = '<ellipse cx="210" cy="144" rx="108" ry="62" fill="rgba(0,0,0,0.38)"/>'
            . '<ellipse cx="210" cy="138" rx="106" ry="60" fill="' . $plate . '" stroke="' . $gold . '" stroke-width="3"/>'
            . '<ellipse cx="210" cy="138" rx="82" ry="45" fill="none" stroke="' . $gold . '" stroke-width="1" opacity="0.45"/>'
            . '<ellipse cx="182" cy="136" rx="34" ry="24" fill="#c98b44"/>'
            . '<ellipse cx="238" cy="138" rx="34" ry="24" fill="#c98b44"/>'
            . '<ellipse cx="182" cy="126" rx="22" ry="15" fill="#fffdf6"/>'
            . '<circle cx="182" cy="124" r="9" fill="#f0a828"/>'
            . '<ellipse cx="238" cy="128" rx="22" ry="15" fill="#fffdf6"/>'
            . '<circle cx="238" cy="126" r="9" fill="#f0a828"/>'
            . '<path d="M168 118 Q190 105 215 119 T256 122" stroke="#f4d171" stroke-width="6" fill="none" stroke-linecap="round" opacity="0.82"/>'
            . '<circle cx="208" cy="156" r="4" fill="#4f945c"/><circle cx="216" cy="152" r="3" fill="#63ab70"/>';
    } elseif ($category === 'Lunch') {
        $dish = '<ellipse cx="210" cy="146" rx="112" ry="62" fill="rgba(0,0,0,0.4)"/>'
            . '<ellipse cx="210" cy="138" rx="110" ry="60" fill="' . $plate . '" stroke="' . $gold . '" stroke-width="2.5"/>'
            . '<ellipse cx="210" cy="138" rx="84" ry="45" fill="#eef1e6"/>'
            . '<circle cx="176" cy="134" r="24" fill="#5e9c63" opacity="0.9"/>'
            . '<circle cx="200" cy="124" r="20" fill="#77b36b" opacity="0.88"/>'
            . '<rect x="190" y="122" width="66" height="36" rx="14" fill="#bf6c43" stroke="#854222" stroke-width="2"/>'
            . '<line x1="202" y1="126" x2="212" y2="154" stroke="#612c14" stroke-width="2.5" opacity="0.5"/>'
            . '<line x1="218" y1="126" x2="228" y2="154" stroke="#612c14" stroke-width="2.5" opacity="0.5"/>'
            . '<line x1="234" y1="126" x2="244" y2="154" stroke="#612c14" stroke-width="2.5" opacity="0.5"/>'
            . '<circle cx="164" cy="148" r="8" fill="#d94e43"/><circle cx="258" cy="150" r="10" fill="#f0c84b"/>';
    } else {
        $dish = '<ellipse cx="210" cy="146" rx="114" ry="64" fill="rgba(0,0,0,0.48)"/>'
            . '<ellipse cx="210" cy="138" rx="112" ry="62" fill="#182030" stroke="' . $gold . '" stroke-width="3"/>'
            . '<ellipse cx="210" cy="138" rx="86" ry="46" fill="' . $plate . '"/>'
            . '<path d="M150 152 Q195 168 265 148" stroke="#6d2224" stroke-width="10" fill="none" stroke-linecap="round" opacity="0.72"/>'
            . '<ellipse cx="206" cy="130" rx="44" ry="26" fill="' . $accent . '" stroke="#5c2119" stroke-width="2"/>'
            . '<ellipse cx="202" cy="126" rx="30" ry="14" fill="#c96550" opacity="0.45"/>'
            . '<path d="M236 144 l28 -18 M242 150 l28 -14" stroke="#4f8f53" stroke-width="5" stroke-linecap="round"/>'
            . '<circle cx="168" cy="142" r="12" fill="#f2d68d"/><circle cx="166" cy="140" r="4" fill="#fff7dc"/>'
            . '<circle cx="212" cy="116" r="3" fill="#4f945c"/><circle cx="220" cy="118" r="3" fill="#63ab70"/>';
    }

    $title = e($category);
    $shortName = e(mb_strlen($name) > 30 ? mb_substr($name, 0, 29) . '…' : $name);
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 420 250" width="420" height="250">'
        . '<defs><radialGradient id="fbg" cx="50%" cy="45%" r="70%"><stop offset="0%" stop-color="' . $bg2 . '"/><stop offset="100%" stop-color="' . $bg1 . '"/></radialGradient></defs>'
        . '<rect width="420" height="250" fill="url(#fbg)"/>'
        . '<line x1="20" y1="210" x2="400" y2="210" stroke="' . $gold . '" stroke-width="1" opacity="0.2"/>'
        // Subtle cutlery silhouette
        . '<path d="M62 82v100M56 82v28c0 8 12 8 12 0V82" stroke="' . $gold . '" stroke-width="2" fill="none" opacity="0.45" stroke-linecap="round"/>'
        . '<path d="M358 82c10 14 10 38 0 48v52" stroke="' . $gold . '" stroke-width="2" fill="none" opacity="0.45" stroke-linecap="round"/>'
        . $dish
        . ($shortName !== '' ? '<text x="210" y="232" text-anchor="middle" font-family="Georgia,serif" font-size="12" fill="#e8dcc0" opacity="0.88">' . $shortName . '</text>' : '')
        . '</svg>';

    return 'data:image/svg+xml;base64,' . base64_encode($svg);
}

function renderRoomImage(array $room, string $class = 'card-img'): string
{
    $fallback = roomSvgDataUri((string)$room['room_type'], (string)($room['room_number'] ?? ''));
    $custom = sanitizeImageUrl((string)($room['image_url'] ?? ''));
    $src = $custom !== '' ? $custom : $fallback;
    return '<img src="' . e($src) . '" alt="' . e($room['title'] ?? 'Hotel Suite') . '" class="' . e($class) . '" loading="lazy" onerror="this.onerror=null;this.src=\'' . e($fallback) . '\';">';
}

function renderFoodImage(array $item, string $class = 'card-img'): string
{
    $fallback = foodSvgDataUri((string)$item['category'], (string)($item['name'] ?? ''));
    $custom = sanitizeImageUrl((string)($item['image_url'] ?? ''));
    $src = $custom !== '' ? $custom : $fallback;
    return '<img src="' . e($src) . '" alt="' . e($item['name'] ?? 'Menu Dish') . '" class="' . e($class) . '" loading="lazy" onerror="this.onerror=null;this.src=\'' . e($fallback) . '\';">';
}

/**
 * Sync room status intelligently based on active bookings
 */
function syncRoomStatusFromBooking(PDO $pdo, int $roomId, string $bookingStatus): void
{
    $map = [
        'Checked In'  => 'Occupied',
        'Confirmed'   => 'Booked',
        'Pending'     => 'Booked',
        'Checked Out' => 'Available',
        'Cancelled'   => 'Available',
    ];
    if (!isset($map[$bookingStatus])) {
        return;
    }
    $target = $map[$bookingStatus];
    if ($target === 'Available') {
        // Keep room occupied/booked if another active booking exists for this room
        $stmt = $pdo->prepare("SELECT status FROM bookings WHERE room_id = ? AND status IN ('Checked In','Confirmed','Pending') ORDER BY FIELD(status,'Checked In','Confirmed','Pending') LIMIT 1");
        $stmt->execute([$roomId]);
        $other = $stmt->fetchColumn();
        if ($other) {
            $target = $other === 'Checked In' ? 'Occupied' : 'Booked';
        }
    }
    $upd = $pdo->prepare('UPDATE rooms SET status = ? WHERE id = ? AND status <> ?');
    $upd->execute([$target, $roomId, 'Maintenance']);
}

// -----------------------------------------------------------------------------
// 4. INITIALIZE DATABASE & LOAD SETTINGS
// -----------------------------------------------------------------------------
try {
    $pdo = getDatabaseConnection();
    $settings = getAllSettings($pdo);
} catch (Throwable $dbError) {
    http_response_code(500);
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>Database Connection Error — Aurelia Grand Hotel</title>'
        . '<style>body{font-family:system-ui,sans-serif;background:#08111f;color:#fff;display:grid;place-items:center;min-height:100vh;margin:0;padding:20px}'
        . '.box{max-width:560px;background:#10203a;border:1px solid #c9a24b;border-radius:16px;padding:32px;box-shadow:0 20px 60px rgba(0,0,0,.5)}'
        . 'h1{color:#e2be6c;margin:0 0 12px;font-family:Georgia,serif}p{color:#cbd5e1;line-height:1.6}code{background:#08111f;padding:2px 6px;border-radius:4px;color:#f2d68a}</style></head>'
        . '<body><div class="box"><h1>MySQL Connection Required</h1><p>Please ensure Apache and MySQL are running in XAMPP and check DB credentials at the top of <code>index.php</code>.</p>'
        . '<p><strong>Details:</strong> ' . e($dbError->getMessage()) . '</p></div></body></html>';
    exit;
}

// -----------------------------------------------------------------------------
// 5. CSV REPORT EXPORT (ADMIN ONLY)
// -----------------------------------------------------------------------------
if (isset($_GET['export']) && in_array($_GET['export'], ['bookings', 'orders', 'payments'], true)) {
    $user = currentUser();
    if (!$user || $user['role'] !== 'admin') {
        setFlash('error', 'Only administrators can export financial reports.');
        redirectTo($user ? userDashboardUrl($user['role']) : 'index.php?view=login&portal=admin');
    }
    $type = $_GET['export'];
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="aurelia_' . $type . '_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    if ($type === 'bookings') {
        fputcsv($out, ['Booking Code', 'Customer', 'Room', 'Check In', 'Check Out', 'Nights', 'Total', 'Status', 'Payment']);
        $rows = $pdo->query("SELECT b.booking_code, c.full_name, CONCAT(r.room_number,' - ',r.title) AS room_label, b.check_in, b.check_out, b.nights, b.total_amount, b.status, b.payment_status FROM bookings b JOIN customers c ON c.id=b.customer_id JOIN rooms r ON r.id=b.room_id ORDER BY b.created_at DESC")->fetchAll();
        foreach ($rows as $r) { fputcsv($out, $r); }
    } elseif ($type === 'orders') {
        fputcsv($out, ['Order Code', 'Customer', 'Type', 'Total', 'Status', 'Payment', 'Date']);
        $rows = $pdo->query("SELECT o.order_code, c.full_name, o.order_type, o.total_amount, o.status, o.payment_status, o.created_at FROM food_orders o JOIN customers c ON c.id=o.customer_id ORDER BY o.created_at DESC")->fetchAll();
        foreach ($rows as $r) { fputcsv($out, $r); }
    } else {
        fputcsv($out, ['Payment Code', 'Customer', 'For', 'Reference', 'Amount', 'Method', 'Status', 'Date']);
        $rows = $pdo->query("SELECT p.payment_code, COALESCE(c.full_name,'Walk-in'), p.payment_for, p.reference_code, p.amount, p.method, p.status, p.paid_at FROM payments p LEFT JOIN customers c ON c.id=p.customer_id ORDER BY p.paid_at DESC")->fetchAll();
        foreach ($rows as $r) { fputcsv($out, $r); }
    }
    fclose($out);
    exit;
}

// -----------------------------------------------------------------------------
// 6. POST ACTION HANDLERS (AUTH, CRUD, BOOKINGS, ORDERS, PAYMENTS, SETTINGS)
// -----------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    verifyCsrf();

    try {
        // ==================== AUTHENTICATION ====================
        if ($action === 'login') {
            $portal   = in_array($_POST['portal'] ?? '', ['admin', 'staff', 'customer'], true) ? $_POST['portal'] : 'customer';
            $username = trim((string)($_POST['username'] ?? ''));
            $password = (string)($_POST['password'] ?? '');

            if ($username === '' || $password === '') {
                setFlash('error', 'Please enter both your username and password.');
                redirectTo('index.php?view=login&portal=' . $portal);
            }

            $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1');
            $stmt->execute([$username, $username]);
            $u = $stmt->fetch();

            if (!$u || !password_verify($password, (string)$u['password_hash'])) {
                setFlash('error', 'Invalid credentials. Please verify your username and password.');
                redirectTo('index.php?view=login&portal=' . $portal);
            }
            if ($u['status'] !== 'active') {
                setFlash('error', 'This account has been deactivated. Please contact hotel administration.');
                redirectTo('index.php?view=login&portal=' . $portal);
            }
            // Enforce strict separate portal authentication
            if ($u['role'] !== $portal) {
                setFlash('error', 'Access mismatch: this account belongs to the ' . ucfirst($u['role']) . ' Portal. Please sign in through the correct tab.');
                redirectTo('index.php?view=login&portal=' . $portal);
            }

            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id'        => (int)$u['id'],
                'username'  => $u['username'],
                'full_name' => $u['full_name'],
                'email'     => $u['email'],
                'role'      => $u['role'],
                'phone'     => $u['phone'],
            ];
            $pdo->prepare('UPDATE users SET last_login = NOW() WHERE id = ?')->execute([$u['id']]);
            setFlash('success', 'Welcome back, ' . $u['full_name'] . '!');
            redirectTo(userDashboardUrl($u['role']));
        }

        if ($action === 'register_customer') {
            if (($settings['allow_guest_reg'] ?? '1') !== '1') {
                setFlash('error', 'Guest self-registration is currently disabled.');
                redirectTo('index.php?view=login&portal=customer');
            }
            $fullName = trim((string)($_POST['full_name'] ?? ''));
            $username = trim((string)($_POST['username'] ?? ''));
            $email    = trim((string)($_POST['email'] ?? ''));
            $phone    = trim((string)($_POST['phone'] ?? ''));
            $address  = trim((string)($_POST['address'] ?? ''));
            $nation   = trim((string)($_POST['nationality'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            $confirm  = (string)($_POST['confirm_password'] ?? '');

            if ($fullName === '' || $username === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
                setFlash('error', 'Please complete all required fields with a valid email and a password of at least 6 characters.');
                redirectTo('index.php?view=register');
            }
            if ($password !== $confirm) {
                setFlash('error', 'Passwords do not match.');
                redirectTo('index.php?view=register');
            }
            $exists = $pdo->prepare('SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1');
            $exists->execute([$username, $email]);
            if ($exists->fetch()) {
                setFlash('error', 'An account with that username or email already exists.');
                redirectTo('index.php?view=register');
            }

            $pdo->beginTransaction();
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $pdo->prepare("INSERT INTO users (username, email, password_hash, full_name, role, phone, status) VALUES (?, ?, ?, ?, 'customer', ?, 'active')")
                ->execute([$username, $email, $hash, $fullName, $phone]);
            $uid = (int)$pdo->lastInsertId();
            $pdo->prepare("INSERT INTO customers (user_id, full_name, email, phone, address, nationality, loyalty_tier) VALUES (?, ?, ?, ?, ?, ?, 'Classic')")
                ->execute([$uid, $fullName, $email, $phone, $address, $nation]);
            $pdo->commit();

            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id'        => $uid,
                'username'  => $username,
                'full_name' => $fullName,
                'email'     => $email,
                'role'      => 'customer',
                'phone'     => $phone,
            ];
            setFlash('success', 'Your Aurelia Grand guest account has been created!');
            redirectTo('index.php?view=customer&tab=overview');
        }

        if ($action === 'logout') {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $p = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
            }
            session_destroy();
            header('Location: index.php?view=home&logged_out=1');
            exit;
        }

        // Everything below requires an authenticated session
        $user = currentUser();
        if (!$user) {
            setFlash('error', 'Please sign in to perform that action.');
            redirectTo('index.php?view=login&portal=customer');
        }
        $role = $user['role'];

        // ==================== ROOMS CRUD ====================
        if ($action === 'save_room') {
            if ($role !== 'admin') {
                setFlash('error', 'Only administrators can add or modify room configurations.');
                redirectTo(userDashboardUrl($role));
            }
            $id       = (int)($_POST['id'] ?? 0);
            $number   = trim((string)($_POST['room_number'] ?? ''));
            $title    = trim((string)($_POST['title'] ?? ''));
            $type     = trim((string)($_POST['room_type'] ?? 'Deluxe King'));
            $floor    = max(1, (int)($_POST['floor'] ?? 1));
            $capacity = max(1, (int)($_POST['capacity'] ?? 2));
            $sizeSqm  = max(15, (int)($_POST['size_sqm'] ?? 40));
            $price    = max(0, (float)($_POST['price_per_night'] ?? 0));
            $status   = in_array($_POST['status'] ?? '', ['Available','Booked','Occupied','Maintenance'], true) ? $_POST['status'] : 'Available';
            $amenities = trim((string)($_POST['amenities'] ?? ''));
            $desc      = trim((string)($_POST['description'] ?? ''));
            $imgUrl    = sanitizeImageUrl((string)($_POST['image_url'] ?? ''));

            if ($number === '' || $title === '' || $price <= 0) {
                setFlash('error', 'Room number, title, and a positive nightly rate are required.');
                redirectTo('index.php?view=admin&tab=rooms');
            }
            if ($id > 0) {
                $pdo->prepare('UPDATE rooms SET room_number=?, title=?, room_type=?, floor=?, capacity=?, size_sqm=?, price_per_night=?, status=?, amenities=?, description=?, image_url=? WHERE id=?')
                    ->execute([$number, $title, $type, $floor, $capacity, $sizeSqm, $price, $status, $amenities, $desc, $imgUrl, $id]);
                setFlash('success', "Room #{$number} updated successfully.");
            } else {
                $pdo->prepare('INSERT INTO rooms (room_number, title, room_type, floor, capacity, size_sqm, price_per_night, status, amenities, description, image_url) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
                    ->execute([$number, $title, $type, $floor, $capacity, $sizeSqm, $price, $status, $amenities, $desc, $imgUrl]);
                setFlash('success', "Room #{$number} added to inventory.");
            }
            redirectTo('index.php?view=admin&tab=rooms');
        }

        if ($action === 'update_room_status') {
            if (!in_array($role, ['admin', 'staff'], true)) {
                setFlash('error', 'Unauthorized action.');
                redirectTo(userDashboardUrl($role));
            }
            if ($role === 'staff' && ($settings['staff_can_rooms'] ?? '1') !== '1') {
                setFlash('error', 'Staff room status updates are disabled by administrator.');
                redirectTo('index.php?view=staff&tab=rooms');
            }
            $id     = (int)($_POST['id'] ?? 0);
            $status = in_array($_POST['status'] ?? '', ['Available','Booked','Occupied','Maintenance'], true) ? $_POST['status'] : 'Available';
            $pdo->prepare('UPDATE rooms SET status=? WHERE id=?')->execute([$status, $id]);
            setFlash('success', "Room status updated to {$status}.");
            redirectTo("index.php?view={$role}&tab=rooms");
        }

        if ($action === 'delete_room') {
            if ($role !== 'admin') {
                setFlash('error', 'Only administrators can delete rooms.');
                redirectTo(userDashboardUrl($role));
            }
            $id = (int)($_POST['id'] ?? 0);
            $activeBookings = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE room_id = ? AND status IN ('Pending','Confirmed','Checked In')");
            $activeBookings->execute([$id]);
            if ((int)$activeBookings->fetchColumn() > 0) {
                setFlash('error', 'Cannot delete a room with active reservations.');
            } else {
                $pdo->prepare('DELETE FROM rooms WHERE id=?')->execute([$id]);
                setFlash('success', 'Room deleted successfully.');
            }
            redirectTo('index.php?view=admin&tab=rooms');
        }

        // ==================== FOOD MENU CRUD ====================
        if ($action === 'save_food') {
            if ($role !== 'admin') {
                setFlash('error', 'Only administrators can manage menu pricing and items.');
                redirectTo(userDashboardUrl($role));
            }
            $id      = (int)($_POST['id'] ?? 0);
            $name    = trim((string)($_POST['name'] ?? ''));
            $cat     = in_array($_POST['category'] ?? '', ['Breakfast','Lunch','Dinner','Drinks'], true) ? $_POST['category'] : 'Lunch';
            $price   = max(0, (float)($_POST['price'] ?? 0));
            $prep    = trim((string)($_POST['prep_time'] ?? '15 min'));
            $cal     = max(0, (int)($_POST['calories'] ?? 0));
            $avail   = isset($_POST['is_available']) ? 1 : 0;
            $feat    = isset($_POST['is_featured']) ? 1 : 0;
            $desc    = trim((string)($_POST['description'] ?? ''));
            $imgUrl  = sanitizeImageUrl((string)($_POST['image_url'] ?? ''));

            if ($name === '' || $price <= 0) {
                setFlash('error', 'Dish name and positive price are required.');
                redirectTo('index.php?view=admin&tab=food');
            }
            if ($id > 0) {
                $pdo->prepare('UPDATE food_items SET name=?, category=?, price=?, prep_time=?, calories=?, is_available=?, is_featured=?, description=?, image_url=? WHERE id=?')
                    ->execute([$name, $cat, $price, $prep, $cal, $avail, $feat, $desc, $imgUrl, $id]);
                setFlash('success', "Menu item \"{$name}\" updated.");
            } else {
                $pdo->prepare('INSERT INTO food_items (name, category, price, prep_time, calories, is_available, is_featured, description, image_url) VALUES (?,?,?,?,?,?,?,?,?)')
                    ->execute([$name, $cat, $price, $prep, $cal, $avail, $feat, $desc, $imgUrl]);
                setFlash('success', "Menu item \"{$name}\" added to the restaurant menu.");
            }
            redirectTo('index.php?view=admin&tab=food');
        }

        if ($action === 'toggle_food_avail') {
            if (!in_array($role, ['admin', 'staff'], true)) {
                redirectTo(userDashboardUrl($role));
            }
            $id    = (int)($_POST['id'] ?? 0);
            $avail = (int)($_POST['is_available'] ?? 0) === 1 ? 1 : 0;
            $pdo->prepare('UPDATE food_items SET is_available=? WHERE id=?')->execute([$avail, $id]);
            setFlash('success', $avail ? 'Dish marked as Available.' : 'Dish marked as Sold Out.');
            redirectTo($role === 'admin' ? 'index.php?view=admin&tab=food' : 'index.php?view=staff&tab=menu');
        }

        if ($action === 'delete_food') {
            if ($role !== 'admin') {
                redirectTo(userDashboardUrl($role));
            }
            $pdo->prepare('DELETE FROM food_items WHERE id=?')->execute([(int)($_POST['id'] ?? 0)]);
            setFlash('success', 'Menu item removed.');
            redirectTo('index.php?view=admin&tab=food');
        }

        // ==================== CUSTOMERS CRUD ====================
        if ($action === 'save_customer') {
            if ($role !== 'admin') {
                setFlash('error', 'Only administrators can manage customer directory records.');
                redirectTo(userDashboardUrl($role));
            }
            $id      = (int)($_POST['id'] ?? 0);
            $name    = trim((string)($_POST['full_name'] ?? ''));
            $email   = trim((string)($_POST['email'] ?? ''));
            $phone   = trim((string)($_POST['phone'] ?? ''));
            $address = trim((string)($_POST['address'] ?? ''));
            $nation  = trim((string)($_POST['nationality'] ?? ''));
            $idNum   = trim((string)($_POST['id_number'] ?? ''));
            $tier    = in_array($_POST['loyalty_tier'] ?? '', ['Classic','Silver','Gold','Platinum'], true) ? $_POST['loyalty_tier'] : 'Classic';
            $notes   = trim((string)($_POST['notes'] ?? ''));

            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                setFlash('error', 'Full name and a valid email address are required.');
                redirectTo('index.php?view=admin&tab=customers');
            }
            if ($id > 0) {
                $pdo->prepare('UPDATE customers SET full_name=?, email=?, phone=?, address=?, nationality=?, id_number=?, loyalty_tier=?, notes=? WHERE id=?')
                    ->execute([$name, $email, $phone, $address, $nation, $idNum, $tier, $notes, $id]);
                setFlash('success', "Customer \"{$name}\" updated.");
            } else {
                $pdo->prepare('INSERT INTO customers (full_name, email, phone, address, nationality, id_number, loyalty_tier, notes) VALUES (?,?,?,?,?,?,?,?)')
                    ->execute([$name, $email, $phone, $address, $nation, $idNum, $tier, $notes]);
                setFlash('success', "Customer \"{$name}\" registered successfully.");
            }
            redirectTo('index.php?view=admin&tab=customers');
        }

        if ($action === 'delete_customer') {
            if ($role !== 'admin') {
                redirectTo(userDashboardUrl($role));
            }
            $pdo->prepare('DELETE FROM customers WHERE id=?')->execute([(int)($_POST['id'] ?? 0)]);
            setFlash('success', 'Customer record deleted.');
            redirectTo('index.php?view=admin&tab=customers');
        }

        // ==================== BOOKINGS CRUD & CHECK-IN/OUT ====================
        if ($action === 'create_booking') {
            if ($role === 'staff' && ($settings['staff_can_book'] ?? '1') !== '1') {
                setFlash('error', 'Staff reservation creation is currently disabled.');
                redirectTo('index.php?view=staff&tab=bookings');
            }
            $roomId   = (int)($_POST['room_id'] ?? 0);
            $checkIn  = trim((string)($_POST['check_in'] ?? ''));
            $checkOut = trim((string)($_POST['check_out'] ?? ''));
            $guests   = max(1, (int)($_POST['guests'] ?? 1));
            $requests = trim((string)($_POST['special_requests'] ?? ''));
            $status   = in_array($_POST['status'] ?? '', ['Pending','Confirmed','Checked In'], true) ? $_POST['status'] : 'Pending';
            $payStat  = in_array($_POST['payment_status'] ?? '', ['Unpaid','Partial','Paid'], true) ? $_POST['payment_status'] : 'Unpaid';
            $payMeth  = in_array($_POST['payment_method'] ?? '', ['Credit Card','Cash','Bank Transfer','Room Charge'], true) ? $_POST['payment_method'] : 'Credit Card';

            if ($role === 'customer') {
                $cust = getCustomerByUserId($pdo, $user['id']);
                if (!$cust) {
                    setFlash('error', 'Customer profile not found.');
                    redirectTo('index.php?view=customer&tab=rooms');
                }
                $customerId = (int)$cust['id'];
                $status = 'Pending';
                $payStat = 'Unpaid';
            } else {
                $customerId = (int)($_POST['customer_id'] ?? 0);
            }

            $d1 = DateTimeImmutable::createFromFormat('Y-m-d', $checkIn);
            $d2 = DateTimeImmutable::createFromFormat('Y-m-d', $checkOut);
            if (!$d1 || !$d2 || $d2 <= $d1) {
                setFlash('error', 'Check-out date must be after the check-in date.');
                redirectTo($role === 'customer' ? 'index.php?view=customer&tab=rooms' : "index.php?view={$role}&tab=bookings");
            }

            $stmtR = $pdo->prepare('SELECT * FROM rooms WHERE id = ? LIMIT 1');
            $stmtR->execute([$roomId]);
            $room = $stmtR->fetch();
            if (!$room || $customerId <= 0) {
                setFlash('error', 'Please select a valid room and guest.');
                redirectTo($role === 'customer' ? 'index.php?view=customer&tab=rooms' : "index.php?view={$role}&tab=bookings");
            }
            if ($room['status'] === 'Maintenance') {
                setFlash('error', 'This room is currently under maintenance.');
                redirectTo($role === 'customer' ? 'index.php?view=customer&tab=rooms' : "index.php?view={$role}&tab=bookings");
            }

            $nights  = max(1, (int)$d1->diff($d2)->days);
            $rate    = (float)$room['price_per_night'];
            $sub     = $rate * $nights;
            $taxPct  = (float)($settings['tax_rate'] ?? 10);
            $tax     = round($sub * ($taxPct / 100), 2);
            $total   = $sub + $tax;
            $code    = generateCode('BK');

            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO bookings (booking_code, customer_id, room_id, check_in, check_out, guests, nights, room_rate, tax_amount, total_amount, status, payment_status, special_requests, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$code, $customerId, $roomId, $checkIn, $checkOut, $guests, $nights, $rate, $tax, $total, $status, $payStat, $requests, $user['id']]);
            $bid = (int)$pdo->lastInsertId();
            syncRoomStatusFromBooking($pdo, $roomId, $status);

            if ($payStat === 'Paid' || $payStat === 'Partial') {
                $amt = $payStat === 'Partial' ? round($total * 0.5, 2) : $total;
                $pdo->prepare('INSERT INTO payments (payment_code, customer_id, payment_for, reference_id, reference_code, amount, method, status, notes) VALUES (?,?,?,?,?,?,?,?,?)')
                    ->execute([generateCode('PAY'), $customerId, 'Booking', $bid, $code, $amt, $payMeth, 'Paid', 'Recorded with reservation']);
            }
            $pdo->commit();

            setFlash('success', "Reservation {$code} confirmed for {$nights} night(s) — Total " . money($total, $settings) . '.');
            redirectTo($role === 'customer' ? 'index.php?view=customer&tab=bookings' : "index.php?view={$role}&tab=bookings");
        }

        if ($action === 'update_booking_status') {
            $id     = (int)($_POST['id'] ?? 0);
            $status = in_array($_POST['status'] ?? '', ['Pending','Confirmed','Checked In','Checked Out','Cancelled'], true) ? $_POST['status'] : 'Confirmed';
            $stmtB = $pdo->prepare('SELECT * FROM bookings WHERE id = ? LIMIT 1');
            $stmtB->execute([$id]);
            $b = $stmtB->fetch();
            if (!$b) {
                setFlash('error', 'Booking not found.');
                redirectTo(userDashboardUrl($role));
            }
            if ($role === 'customer') {
                $cust = getCustomerByUserId($pdo, $user['id']);
                if (!$cust || (int)$b['customer_id'] !== (int)$cust['id'] || $status !== 'Cancelled' || !in_array($b['status'], ['Pending','Confirmed'], true)) {
                    setFlash('error', 'You can only cancel your own pending or confirmed reservations.');
                    redirectTo('index.php?view=customer&tab=bookings');
                }
            }
            $pdo->prepare('UPDATE bookings SET status=? WHERE id=?')->execute([$status, $id]);
            syncRoomStatusFromBooking($pdo, (int)$b['room_id'], $status);
            setFlash('success', "Reservation {$b['booking_code']} marked as {$status}.");
            redirectTo("index.php?view={$role}&tab=bookings");
        }

        if ($action === 'update_booking') {
            if ($role !== 'admin') {
                redirectTo(userDashboardUrl($role));
            }
            $id       = (int)($_POST['id'] ?? 0);
            $payStat  = in_array($_POST['payment_status'] ?? '', ['Unpaid','Partial','Paid','Refunded'], true) ? $_POST['payment_status'] : 'Unpaid';
            $status   = in_array($_POST['status'] ?? '', ['Pending','Confirmed','Checked In','Checked Out','Cancelled'], true) ? $_POST['status'] : 'Confirmed';
            $checkIn  = trim((string)($_POST['check_in'] ?? ''));
            $checkOut = trim((string)($_POST['check_out'] ?? ''));
            $guests   = max(1, (int)($_POST['guests'] ?? 1));
            $notes    = trim((string)($_POST['special_requests'] ?? ''));

            $stmtB = $pdo->prepare('SELECT * FROM bookings WHERE id = ?');
            $stmtB->execute([$id]);
            $b = $stmtB->fetch();
            if ($b) {
                $d1 = DateTimeImmutable::createFromFormat('Y-m-d', $checkIn) ?: new DateTimeImmutable($b['check_in']);
                $d2 = DateTimeImmutable::createFromFormat('Y-m-d', $checkOut) ?: new DateTimeImmutable($b['check_out']);
                $nights = max(1, (int)$d1->diff($d2)->days);
                $sub = (float)$b['room_rate'] * $nights;
                $tax = round($sub * ((float)($settings['tax_rate'] ?? 10) / 100), 2);
                $tot = $sub + $tax;
                $pdo->prepare('UPDATE bookings SET check_in=?, check_out=?, guests=?, nights=?, tax_amount=?, total_amount=?, status=?, payment_status=?, special_requests=? WHERE id=?')
                    ->execute([$d1->format('Y-m-d'), $d2->format('Y-m-d'), $guests, $nights, $tax, $tot, $status, $payStat, $notes, $id]);
                syncRoomStatusFromBooking($pdo, (int)$b['room_id'], $status);
                setFlash('success', "Booking {$b['booking_code']} updated.");
            }
            redirectTo('index.php?view=admin&tab=bookings');
        }

        if ($action === 'delete_booking') {
            if ($role !== 'admin') {
                redirectTo(userDashboardUrl($role));
            }
            $id = (int)($_POST['id'] ?? 0);
            $stmtB = $pdo->prepare('SELECT room_id FROM bookings WHERE id = ?');
            $stmtB->execute([$id]);
            $rid = (int)$stmtB->fetchColumn();
            $pdo->prepare('DELETE FROM bookings WHERE id=?')->execute([$id]);
            if ($rid > 0) {
                syncRoomStatusFromBooking($pdo, $rid, 'Cancelled');
            }
            setFlash('success', 'Reservation deleted.');
            redirectTo('index.php?view=admin&tab=bookings');
        }

        // ==================== FOOD ORDERS CRUD & CART CHECKOUT ====================
        if ($action === 'create_order') {
            if ($role === 'staff' && ($settings['staff_can_orders'] ?? '1') !== '1') {
                setFlash('error', 'Staff order creation is disabled.');
                redirectTo('index.php?view=staff&tab=orders');
            }
            if ($role === 'customer') {
                $cust = getCustomerByUserId($pdo, $user['id']);
                if (!$cust) {
                    setFlash('error', 'Customer profile not found.');
                    redirectTo('index.php?view=customer&tab=dining');
                }
                $customerId = (int)$cust['id'];
            } else {
                $customerId = (int)($_POST['customer_id'] ?? 0);
            }

            $roomId    = (int)($_POST['room_id'] ?? 0) ?: null;
            $orderType = in_array($_POST['order_type'] ?? '', ['Room Service','Dine In','Takeaway'], true) ? $_POST['order_type'] : 'Room Service';
            $notes     = trim((string)($_POST['notes'] ?? ''));
            $payStat   = ($role !== 'customer' && in_array($_POST['payment_status'] ?? '', ['Unpaid','Paid'], true)) ? $_POST['payment_status'] : 'Unpaid';

            // Accepts JSON cart from customer drawer OR single item_id + qty from quick form
            $rawItems = [];
            if (!empty($_POST['cart_json'])) {
                $decoded = json_decode((string)$_POST['cart_json'], true);
                if (is_array($decoded)) {
                    foreach ($decoded as $row) {
                        $fid = (int)($row['id'] ?? 0);
                        $qty = max(0, (int)($row['qty'] ?? 0));
                        if ($fid > 0 && $qty > 0) {
                            $rawItems[$fid] = ($rawItems[$fid] ?? 0) + $qty;
                        }
                    }
                }
            } elseif (!empty($_POST['food_item_id'])) {
                $fid = (int)$_POST['food_item_id'];
                $qty = max(1, (int)($_POST['quantity'] ?? 1));
                $rawItems[$fid] = $qty;
            }

            if ($customerId <= 0 || empty($rawItems)) {
                setFlash('error', 'Please select a guest and at least one menu item.');
                redirectTo($role === 'customer' ? 'index.php?view=customer&tab=dining' : "index.php?view={$role}&tab=orders");
            }

            $placeholders = implode(',', array_fill(0, count($rawItems), '?'));
            $stmtItems = $pdo->prepare("SELECT * FROM food_items WHERE id IN ({$placeholders})");
            $stmtItems->execute(array_keys($rawItems));
            $dbItems = $stmtItems->fetchAll();

            if (empty($dbItems)) {
                setFlash('error', 'Selected menu items could not be found.');
                redirectTo($role === 'customer' ? 'index.php?view=customer&tab=dining' : "index.php?view={$role}&tab=orders");
            }

            $total = 0.0;
            $lineItems = [];
            foreach ($dbItems as $item) {
                $qty = $rawItems[(int)$item['id']];
                $sub = (float)$item['price'] * $qty;
                $total += $sub;
                $lineItems[] = [$item['id'], $item['name'], $item['price'], $qty, $sub];
            }

            $code = generateCode('ORD');
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO food_orders (order_code, customer_id, room_id, order_type, total_amount, status, payment_status, notes) VALUES (?,?,?,?,?,?,?,?)')
                ->execute([$code, $customerId, $roomId, $orderType, $total, 'Pending', $payStat, $notes]);
            $oid = (int)$pdo->lastInsertId();

            $insLine = $pdo->prepare('INSERT INTO food_order_items (order_id, food_item_id, item_name, unit_price, quantity, subtotal) VALUES (?,?,?,?,?,?)');
            foreach ($lineItems as $li) {
                $insLine->execute([$oid, $li[0], $li[1], $li[2], $li[3], $li[4]]);
            }
            if ($payStat === 'Paid') {
                $pdo->prepare('INSERT INTO payments (payment_code, customer_id, payment_for, reference_id, reference_code, amount, method, status, notes) VALUES (?,?,?,?,?,?,?,?,?)')
                    ->execute([generateCode('PAY'), $customerId, 'Food Order', $oid, $code, $total, 'Room Charge', 'Paid', 'Restaurant order paid']);
            }
            $pdo->commit();

            setFlash('success', "Order {$code} placed successfully — Total " . money($total, $settings) . '.');
            redirectTo($role === 'customer' ? 'index.php?view=customer&tab=orders' : "index.php?view={$role}&tab=orders");
        }

        if ($action === 'update_order_status') {
            if (!in_array($role, ['admin', 'staff'], true)) {
                redirectTo(userDashboardUrl($role));
            }
            $id     = (int)($_POST['id'] ?? 0);
            $status = in_array($_POST['status'] ?? '', ['Pending','Preparing','Ready','Delivered','Cancelled'], true) ? $_POST['status'] : 'Preparing';
            $pay    = $_POST['payment_status'] ?? '';
            if ($role === 'admin' && in_array($pay, ['Unpaid','Paid','Refunded'], true)) {
                $pdo->prepare('UPDATE food_orders SET status=?, payment_status=? WHERE id=?')->execute([$status, $pay, $id]);
            } else {
                $pdo->prepare('UPDATE food_orders SET status=? WHERE id=?')->execute([$status, $id]);
            }
            setFlash('success', "Order status updated to {$status}.");
            redirectTo("index.php?view={$role}&tab=orders");
        }

        if ($action === 'delete_order') {
            if ($role !== 'admin') {
                redirectTo(userDashboardUrl($role));
            }
            $pdo->prepare('DELETE FROM food_orders WHERE id=?')->execute([(int)($_POST['id'] ?? 0)]);
            setFlash('success', 'Food order removed.');
            redirectTo('index.php?view=admin&tab=orders');
        }

        // ==================== STAFF & ACCOUNT CRUD (ADMIN ONLY) ====================
        if ($action === 'save_staff') {
            if ($role !== 'admin') {
                redirectTo(userDashboardUrl($role));
            }
            $id      = (int)($_POST['id'] ?? 0);
            $code    = trim((string)($_POST['employee_code'] ?? generateCode('EMP')));
            $name    = trim((string)($_POST['full_name'] ?? ''));
            $title   = trim((string)($_POST['role_title'] ?? ''));
            $dept    = trim((string)($_POST['department'] ?? 'Front Office'));
            $email   = trim((string)($_POST['email'] ?? ''));
            $phone   = trim((string)($_POST['phone'] ?? ''));
            $shift   = in_array($_POST['shift'] ?? '', ['Morning','Evening','Night','Flexible'], true) ? $_POST['shift'] : 'Morning';
            $salary  = max(0, (float)($_POST['salary'] ?? 0));
            $hire    = trim((string)($_POST['hire_date'] ?? date('Y-m-d')));
            $status  = in_array($_POST['status'] ?? '', ['Active','On Leave','Inactive'], true) ? $_POST['status'] : 'Active';
            $loginU  = trim((string)($_POST['login_username'] ?? ''));
            $loginP  = (string)($_POST['login_password'] ?? '');

            if ($name === '' || $title === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                setFlash('error', 'Staff name, role title, and valid email are required.');
                redirectTo('index.php?view=admin&tab=staff');
            }

            $pdo->beginTransaction();
            if ($id > 0) {
                $pdo->prepare('UPDATE staff SET employee_code=?, full_name=?, role_title=?, department=?, email=?, phone=?, shift=?, salary=?, hire_date=?, status=? WHERE id=?')
                    ->execute([$code, $name, $title, $dept, $email, $phone, $shift, $salary, $hire ?: null, $status, $id]);
                setFlash('success', "Staff member \"{$name}\" updated.");
            } else {
                $linkedUid = null;
                if ($loginU !== '' && strlen($loginP) >= 6) {
                    $chk = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
                    $chk->execute([$loginU]);
                    if (!$chk->fetch()) {
                        $pdo->prepare("INSERT INTO users (username, email, password_hash, full_name, role, phone, status) VALUES (?,?,?,?,'staff',?,'active')")
                            ->execute([$loginU, $email, password_hash($loginP, PASSWORD_DEFAULT), $name, $phone]);
                        $linkedUid = (int)$pdo->lastInsertId();
                    }
                }
                $pdo->prepare('INSERT INTO staff (user_id, employee_code, full_name, role_title, department, email, phone, shift, salary, hire_date, status) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
                    ->execute([$linkedUid, $code, $name, $title, $dept, $email, $phone, $shift, $salary, $hire ?: null, $status]);
                setFlash('success', "Staff member \"{$name}\" added" . ($linkedUid ? " with login \"{$loginU}\"." : '.'));
            }
            $pdo->commit();
            redirectTo('index.php?view=admin&tab=staff');
        }

        if ($action === 'delete_staff') {
            if ($role !== 'admin') {
                redirectTo(userDashboardUrl($role));
            }
            $pdo->prepare('DELETE FROM staff WHERE id=?')->execute([(int)($_POST['id'] ?? 0)]);
            setFlash('success', 'Staff record removed.');
            redirectTo('index.php?view=admin&tab=staff');
        }

        // ==================== STAFF TASKS ====================
        if ($action === 'save_task') {
            if ($role !== 'admin') {
                redirectTo(userDashboardUrl($role));
            }
            $id       = (int)($_POST['id'] ?? 0);
            $staffId  = (int)($_POST['staff_id'] ?? 0) ?: null;
            $title    = trim((string)($_POST['title'] ?? ''));
            $category = trim((string)($_POST['category'] ?? 'General'));
            $priority = in_array($_POST['priority'] ?? '', ['Low','Medium','High','Urgent'], true) ? $_POST['priority'] : 'Medium';
            $status   = in_array($_POST['status'] ?? '', ['Pending','In Progress','Completed'], true) ? $_POST['status'] : 'Pending';
            $due      = trim((string)($_POST['due_date'] ?? date('Y-m-d')));
            $notes    = trim((string)($_POST['notes'] ?? ''));

            if ($title === '') {
                setFlash('error', 'Task title is required.');
                redirectTo('index.php?view=admin&tab=tasks');
            }
            if ($id > 0) {
                $pdo->prepare('UPDATE staff_tasks SET staff_id=?, title=?, category=?, priority=?, status=?, due_date=?, notes=? WHERE id=?')
                    ->execute([$staffId, $title, $category, $priority, $status, $due ?: null, $notes, $id]);
                setFlash('success', 'Task updated.');
            } else {
                $pdo->prepare('INSERT INTO staff_tasks (staff_id, title, category, priority, status, due_date, notes) VALUES (?,?,?,?,?,?,?)')
                    ->execute([$staffId, $title, $category, $priority, $status, $due ?: null, $notes]);
                setFlash('success', 'New task assigned.');
            }
            redirectTo('index.php?view=admin&tab=tasks');
        }

        if ($action === 'update_task_status') {
            if (!in_array($role, ['admin', 'staff'], true)) {
                redirectTo(userDashboardUrl($role));
            }
            $id     = (int)($_POST['id'] ?? 0);
            $status = in_array($_POST['status'] ?? '', ['Pending','In Progress','Completed'], true) ? $_POST['status'] : 'Completed';
            $pdo->prepare('UPDATE staff_tasks SET status=? WHERE id=?')->execute([$status, $id]);
            setFlash('success', "Task marked as {$status}.");
            redirectTo("index.php?view={$role}&tab=tasks");
        }

        if ($action === 'delete_task') {
            if ($role !== 'admin') {
                redirectTo(userDashboardUrl($role));
            }
            $pdo->prepare('DELETE FROM staff_tasks WHERE id=?')->execute([(int)($_POST['id'] ?? 0)]);
            setFlash('success', 'Task deleted.');
            redirectTo('index.php?view=admin&tab=tasks');
        }

        // ==================== PAYMENTS (ADMIN ONLY) ====================
        if ($action === 'create_payment') {
            if ($role !== 'admin') {
                redirectTo(userDashboardUrl($role));
            }
            $custId  = (int)($_POST['customer_id'] ?? 0) ?: null;
            $for     = in_array($_POST['payment_for'] ?? '', ['Booking','Food Order','Other'], true) ? $_POST['payment_for'] : 'Booking';
            $refCode = trim((string)($_POST['reference_code'] ?? ''));
            $amount  = max(0, (float)($_POST['amount'] ?? 0));
            $method  = in_array($_POST['method'] ?? '', ['Credit Card','Cash','Bank Transfer','Room Charge'], true) ? $_POST['method'] : 'Credit Card';
            $status  = in_array($_POST['status'] ?? '', ['Paid','Pending','Refunded'], true) ? $_POST['status'] : 'Paid';
            $notes   = trim((string)($_POST['notes'] ?? ''));

            if ($amount <= 0) {
                setFlash('error', 'Payment amount must be greater than zero.');
                redirectTo('index.php?view=admin&tab=payments');
            }
            $pdo->prepare('INSERT INTO payments (payment_code, customer_id, payment_for, reference_code, amount, method, status, notes) VALUES (?,?,?,?,?,?,?,?)')
                ->execute([generateCode('PAY'), $custId, $for, $refCode, $amount, $method, $status, $notes]);
            if ($for === 'Booking' && $refCode !== '' && $status === 'Paid') {
                $pdo->prepare("UPDATE bookings SET payment_status='Paid' WHERE booking_code=?")->execute([$refCode]);
            } elseif ($for === 'Food Order' && $refCode !== '' && $status === 'Paid') {
                $pdo->prepare("UPDATE food_orders SET payment_status='Paid' WHERE order_code=?")->execute([$refCode]);
            }
            setFlash('success', 'Payment recorded successfully.');
            redirectTo('index.php?view=admin&tab=payments');
        }

        if ($action === 'update_payment_status') {
            if ($role !== 'admin') {
                redirectTo(userDashboardUrl($role));
            }
            $id     = (int)($_POST['id'] ?? 0);
            $status = in_array($_POST['status'] ?? '', ['Paid','Pending','Refunded'], true) ? $_POST['status'] : 'Paid';
            $pdo->prepare('UPDATE payments SET status=? WHERE id=?')->execute([$status, $id]);
            setFlash('success', "Payment status updated to {$status}.");
            redirectTo('index.php?view=admin&tab=payments');
        }

        if ($action === 'delete_payment') {
            if ($role !== 'admin') {
                redirectTo(userDashboardUrl($role));
            }
            $pdo->prepare('DELETE FROM payments WHERE id=?')->execute([(int)($_POST['id'] ?? 0)]);
            setFlash('success', 'Payment entry removed.');
            redirectTo('index.php?view=admin&tab=payments');
        }

        // ==================== USER ACCOUNTS (ADMIN ONLY) ====================
        if ($action === 'save_user') {
            if ($role !== 'admin') {
                redirectTo(userDashboardUrl($role));
            }
            $id     = (int)($_POST['id'] ?? 0);
            $uname  = trim((string)($_POST['username'] ?? ''));
            $name   = trim((string)($_POST['full_name'] ?? ''));
            $email  = trim((string)($_POST['email'] ?? ''));
            $phone  = trim((string)($_POST['phone'] ?? ''));
            $urole  = in_array($_POST['role'] ?? '', ['admin','staff','customer'], true) ? $_POST['role'] : 'customer';
            $status = in_array($_POST['status'] ?? '', ['active','inactive'], true) ? $_POST['status'] : 'active';
            $pass   = (string)($_POST['password'] ?? '');

            if ($name === '' || $uname === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                setFlash('error', 'Username, full name, and valid email are required.');
                redirectTo('index.php?view=admin&tab=users');
            }
            if ($id > 0) {
                if ($pass !== '' && strlen($pass) >= 6) {
                    $pdo->prepare('UPDATE users SET username=?, full_name=?, email=?, phone=?, role=?, status=?, password_hash=? WHERE id=?')
                        ->execute([$uname, $name, $email, $phone, $urole, $status, password_hash($pass, PASSWORD_DEFAULT), $id]);
                } else {
                    $pdo->prepare('UPDATE users SET username=?, full_name=?, email=?, phone=?, role=?, status=? WHERE id=?')
                        ->execute([$uname, $name, $email, $phone, $urole, $status, $id]);
                }
                setFlash('success', "User account \"{$uname}\" updated.");
            } else {
                if (strlen($pass) < 6) {
                    setFlash('error', 'Password must be at least 6 characters for new accounts.');
                    redirectTo('index.php?view=admin&tab=users');
                }
                $pdo->prepare('INSERT INTO users (username, full_name, email, phone, role, status, password_hash) VALUES (?,?,?,?,?,?,?)')
                    ->execute([$uname, $name, $email, $phone, $urole, $status, password_hash($pass, PASSWORD_DEFAULT)]);
                $uid = (int)$pdo->lastInsertId();
                if ($urole === 'customer') {
                    $pdo->prepare("INSERT INTO customers (user_id, full_name, email, phone, loyalty_tier) VALUES (?,?,?,?,'Classic')")
                        ->execute([$uid, $name, $email, $phone]);
                }
                setFlash('success', "Account \"{$uname}\" created with {$urole} access.");
            }
            redirectTo('index.php?view=admin&tab=users');
        }

        if ($action === 'delete_user') {
            if ($role !== 'admin') {
                redirectTo(userDashboardUrl($role));
            }
            $id = (int)($_POST['id'] ?? 0);
            if ($id === (int)$user['id']) {
                setFlash('error', 'You cannot delete your own active administrator account.');
            } else {
                $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$id]);
                setFlash('success', 'User account removed.');
            }
            redirectTo('index.php?view=admin&tab=users');
        }

        // ==================== SETTINGS (ADMIN ONLY) ====================
        if ($action === 'save_settings') {
            if ($role !== 'admin') {
                redirectTo(userDashboardUrl($role));
            }
            $keys = ['hotel_name','hotel_tagline','hotel_email','hotel_phone','hotel_address','currency_symbol','tax_rate','check_in_time','check_out_time'];
            $stmt = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
            foreach ($keys as $k) {
                if (isset($_POST[$k])) {
                    $stmt->execute([$k, trim((string)$_POST[$k])]);
                }
            }
            foreach (['staff_can_book','staff_can_orders','staff_can_rooms','allow_guest_reg'] as $tk) {
                $stmt->execute([$tk, isset($_POST[$tk]) ? '1' : '0']);
            }
            setFlash('success', 'System settings and role permissions updated.');
            redirectTo('index.php?view=admin&tab=settings');
        }

        // ==================== SELF PROFILE & PASSWORD ====================
        if ($action === 'update_profile') {
            $fullName = trim((string)($_POST['full_name'] ?? ''));
            $email    = trim((string)($_POST['email'] ?? ''));
            $phone    = trim((string)($_POST['phone'] ?? ''));
            if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                setFlash('error', 'Please enter a valid name and email.');
                redirectTo("index.php?view={$role}&tab=profile");
            }
            $pdo->prepare('UPDATE users SET full_name=?, email=?, phone=? WHERE id=?')->execute([$fullName, $email, $phone, $user['id']]);
            $_SESSION['user']['full_name'] = $fullName;
            $_SESSION['user']['email']     = $email;
            $_SESSION['user']['phone']     = $phone;

            if ($role === 'customer') {
                $address = trim((string)($_POST['address'] ?? ''));
                $nation  = trim((string)($_POST['nationality'] ?? ''));
                $idNum   = trim((string)($_POST['id_number'] ?? ''));
                $notes   = trim((string)($_POST['notes'] ?? ''));
                $pdo->prepare('UPDATE customers SET full_name=?, email=?, phone=?, address=?, nationality=?, id_number=?, notes=? WHERE user_id=?')
                    ->execute([$fullName, $email, $phone, $address, $nation, $idNum, $notes, $user['id']]);
            } elseif ($role === 'staff') {
                $pdo->prepare('UPDATE staff SET full_name=?, email=?, phone=? WHERE user_id=?')->execute([$fullName, $email, $phone, $user['id']]);
            }
            setFlash('success', 'Your profile information has been saved.');
            redirectTo("index.php?view={$role}&tab=profile");
        }

        if ($action === 'change_password') {
            $current = (string)($_POST['current_password'] ?? '');
            $newPwd  = (string)($_POST['new_password'] ?? '');
            $confirm = (string)($_POST['confirm_password'] ?? '');
            $stmtU = $pdo->prepare('SELECT password_hash FROM users WHERE id=?');
            $stmtU->execute([$user['id']]);
            $hash = (string)$stmtU->fetchColumn();
            if (!password_verify($current, $hash)) {
                setFlash('error', 'Current password is incorrect.');
            } elseif (strlen($newPwd) < 6 || $newPwd !== $confirm) {
                setFlash('error', 'New password must be at least 6 characters and match confirmation.');
            } else {
                $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($newPwd, PASSWORD_DEFAULT), $user['id']]);
                setFlash('success', 'Password changed securely.');
            }
            redirectTo("index.php?view={$role}&tab=profile");
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $msg = $e->getCode() === '23000'
            ? 'A duplicate record already exists (check room number, username, or unique code).'
            : 'Database error: ' . $e->getMessage();
        setFlash('error', $msg);
        redirectTo($_SERVER['HTTP_REFERER'] ?? 'index.php');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('error', 'Operation failed: ' . $e->getMessage());
        redirectTo($_SERVER['HTTP_REFERER'] ?? 'index.php');
    }
}

// -----------------------------------------------------------------------------
// 7. ROUTING & STRICT ROLE-BASED ACCESS CONTROL (RBAC)
// -----------------------------------------------------------------------------
$user = currentUser();
$requestedView = (string)($_GET['view'] ?? ($user ? $user['role'] : 'home'));
$tab = (string)($_GET['tab'] ?? 'overview');
$q   = trim((string)($_GET['q'] ?? ''));

// Guard dashboard routes — users CANNOT jump to another role's dashboard via URL
if (in_array($requestedView, ['admin', 'staff', 'customer'], true)) {
    if (!$user) {
        setFlash('warning', 'Please sign in to access the ' . ucfirst($requestedView) . ' Dashboard.');
        redirectTo('index.php?view=login&portal=' . $requestedView);
    }
    if ($user['role'] !== $requestedView) {
        setFlash('error', 'Access denied: you do not have permission to view the ' . ucfirst($requestedView) . ' Dashboard.');
        redirectTo(userDashboardUrl($user['role']));
    }
}

// If logged-in user hits login/register, route to their own dashboard
if ($user && in_array($requestedView, ['login', 'register'], true)) {
    redirectTo(userDashboardUrl($user['role']));
}

$allowedViews = ['home', 'login', 'register', 'admin', 'staff', 'customer'];
$view = in_array($requestedView, $allowedViews, true) ? $requestedView : 'home';
$portal = in_array($_GET['portal'] ?? '', ['admin', 'staff', 'customer'], true) ? $_GET['portal'] : 'customer';

if (isset($_GET['logged_out'])) {
    setFlash('success', 'You have been signed out securely.');
}
$flashes = consumeFlashes();

// -----------------------------------------------------------------------------
// 8. DATA LOADERS & INTERACTIVE SVG CHART GENERATORS
// -----------------------------------------------------------------------------
$allRooms = $pdo->query('SELECT * FROM rooms ORDER BY floor ASC, room_number ASC')->fetchAll();
$allFood  = $pdo->query("SELECT * FROM food_items ORDER BY FIELD(category,'Breakfast','Lunch','Dinner','Drinks'), name ASC")->fetchAll();

// Map food order items for rich displays
function getOrderItemsMap(PDO $pdo, array $orderIds): array
{
    if (empty($orderIds)) {
        return [];
    }
    $ph = implode(',', array_fill(0, count($orderIds), '?'));
    $stmt = $pdo->prepare("SELECT * FROM food_order_items WHERE order_id IN ({$ph}) ORDER BY id ASC");
    $stmt->execute($orderIds);
    $map = [];
    foreach ($stmt->fetchAll() as $row) {
        $map[(int)$row['order_id']][] = $row;
    }
    return $map;
}

// Compute live KPIs & chart series
$stats = [];
$stats['total_rooms']     = count($allRooms);
$stats['available_rooms'] = count(array_filter($allRooms, fn($r) => $r['status'] === 'Available'));
$stats['booked_rooms']    = count(array_filter($allRooms, fn($r) => $r['status'] === 'Booked'));
$stats['occupied_rooms']  = count(array_filter($allRooms, fn($r) => $r['status'] === 'Occupied'));
$stats['maint_rooms']     = count(array_filter($allRooms, fn($r) => $r['status'] === 'Maintenance'));

$adminData = [];
$staffData = [];
$custData  = [];

if ($view === 'admin') {
    $stats['total_customers'] = (int)$pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn();
    $stats['total_bookings']  = (int)$pdo->query('SELECT COUNT(*) FROM bookings')->fetchColumn();
    $stats['total_orders']    = (int)$pdo->query('SELECT COUNT(*) FROM food_orders')->fetchColumn();
    $stats['total_revenue']   = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='Paid'")->fetchColumn();
    $stats['room_revenue']    = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='Paid' AND payment_for='Booking'")->fetchColumn();
    $stats['food_revenue']    = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='Paid' AND payment_for='Food Order'")->fetchColumn();
    $stats['pending_orders']  = (int)$pdo->query("SELECT COUNT(*) FROM food_orders WHERE status IN ('Pending','Preparing')")->fetchColumn();
    $stats['active_staff']    = (int)$pdo->query("SELECT COUNT(*) FROM staff WHERE status='Active'")->fetchColumn();

    $adminData['customers'] = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM bookings b WHERE b.customer_id=c.id) AS booking_count, (SELECT COUNT(*) FROM food_orders o WHERE o.customer_id=c.id) AS order_count, (SELECT COALESCE(SUM(p.amount),0) FROM payments p WHERE p.customer_id=c.id AND p.status='Paid') AS total_spent FROM customers c ORDER BY c.created_at DESC")->fetchAll();
    $adminData['bookings'] = $pdo->query("SELECT b.*, c.full_name AS customer_name, c.email AS customer_email, c.phone AS customer_phone, r.room_number, r.title AS room_title, r.room_type FROM bookings b JOIN customers c ON c.id=b.customer_id JOIN rooms r ON r.id=b.room_id ORDER BY b.created_at DESC")->fetchAll();
    $adminData['orders'] = $pdo->query("SELECT o.*, c.full_name AS customer_name, r.room_number FROM food_orders o JOIN customers c ON c.id=o.customer_id LEFT JOIN rooms r ON r.id=o.room_id ORDER BY o.created_at DESC")->fetchAll();
    $adminData['order_items'] = getOrderItemsMap($pdo, array_map(fn($o) => (int)$o['id'], $adminData['orders']));
    $adminData['staff'] = $pdo->query("SELECT s.*, u.username FROM staff s LEFT JOIN users u ON u.id=s.user_id ORDER BY s.created_at ASC")->fetchAll();
    $adminData['tasks'] = $pdo->query("SELECT t.*, s.full_name AS staff_name, s.role_title FROM staff_tasks t LEFT JOIN staff s ON s.id=t.staff_id ORDER BY FIELD(t.priority,'Urgent','High','Medium','Low'), t.due_date ASC")->fetchAll();
    $adminData['payments'] = $pdo->query("SELECT p.*, COALESCE(c.full_name,'Walk-in Guest') AS customer_name FROM payments p LEFT JOIN customers c ON c.id=p.customer_id ORDER BY p.paid_at DESC")->fetchAll();
    $adminData['users'] = $pdo->query("SELECT id, username, email, full_name, role, phone, status, last_login, created_at FROM users ORDER BY FIELD(role,'admin','staff','customer'), username ASC")->fetchAll();

    // Monthly revenue trend (past 6 months including current)
    $months = [];
    $baseDate = new DateTimeImmutable('first day of this month');
    for ($i = 5; $i >= 0; $i--) {
        $m = $baseDate->modify("-{$i} months");
        $key = $m->format('Y-m');
        $months[$key] = ['label' => $m->format('M Y'), 'short' => $m->format('M'), 'rooms' => 0.0, 'food' => 0.0];
    }
    $payMonthly = $pdo->query("SELECT DATE_FORMAT(paid_at,'%Y-%m') AS ym, payment_for, SUM(amount) AS total FROM payments WHERE status='Paid' GROUP BY ym, payment_for")->fetchAll();
    foreach ($payMonthly as $pm) {
        if (isset($months[$pm['ym']])) {
            if ($pm['payment_for'] === 'Food Order') {
                $months[$pm['ym']]['food'] += (float)$pm['total'];
            } else {
                $months[$pm['ym']]['rooms'] += (float)$pm['total'];
            }
        }
    }
    $adminData['monthly'] = array_values($months);

    // Restaurant sales by category
    $catRows = $pdo->query("SELECT f.category, COALESCE(SUM(oi.subtotal),0) AS sales, COALESCE(SUM(oi.quantity),0) AS qty FROM food_items f LEFT JOIN food_order_items oi ON oi.food_item_id=f.id LEFT JOIN food_orders o ON o.id=oi.order_id AND o.status<>'Cancelled' GROUP BY f.category ORDER BY FIELD(f.category,'Breakfast','Lunch','Dinner','Drinks')")->fetchAll();
    $adminData['cat_sales'] = $catRows;

    // Top dishes
    $adminData['top_dishes'] = $pdo->query("SELECT item_name, SUM(quantity) AS qty, SUM(subtotal) AS rev FROM food_order_items oi JOIN food_orders o ON o.id=oi.order_id WHERE o.status<>'Cancelled' GROUP BY item_name ORDER BY rev DESC LIMIT 5")->fetchAll();

    // Payment method summary
    $adminData['pay_methods'] = $pdo->query("SELECT method, COUNT(*) AS cnt, SUM(amount) AS total FROM payments WHERE status='Paid' GROUP BY method ORDER BY total DESC")->fetchAll();

    // Customer history maps for instant modal preview
    $adminData['cust_bookings_map'] = [];
    foreach ($adminData['bookings'] as $b) {
        $adminData['cust_bookings_map'][(int)$b['customer_id']][] = [
            'code' => $b['booking_code'], 'room' => '#' . $b['room_number'] . ' ' . $b['room_title'],
            'dates' => $b['check_in'] . ' → ' . $b['check_out'], 'total' => (float)$b['total_amount'], 'status' => $b['status']
        ];
    }
    $adminData['cust_orders_map'] = [];
    foreach ($adminData['orders'] as $o) {
        $adminData['cust_orders_map'][(int)$o['customer_id']][] = [
            'code' => $o['order_code'], 'type' => $o['order_type'],
            'date' => substr($o['created_at'], 0, 10), 'total' => (float)$o['total_amount'], 'status' => $o['status']
        ];
    }
} elseif ($view === 'staff') {
    $staffRecord = getStaffByUserId($pdo, (int)$user['id']);
    $staffData['profile'] = $staffRecord;
    $staffData['customers'] = $pdo->query("SELECT id, full_name, phone, email FROM customers ORDER BY full_name ASC")->fetchAll();
    $staffData['bookings'] = $pdo->query("SELECT b.*, c.full_name AS customer_name, c.phone AS customer_phone, r.room_number, r.title AS room_title, r.room_type FROM bookings b JOIN customers c ON c.id=b.customer_id JOIN rooms r ON r.id=b.room_id ORDER BY FIELD(b.status,'Checked In','Confirmed','Pending','Checked Out','Cancelled'), b.check_in ASC")->fetchAll();
    $staffData['orders'] = $pdo->query("SELECT o.*, c.full_name AS customer_name, r.room_number FROM food_orders o JOIN customers c ON c.id=o.customer_id LEFT JOIN rooms r ON r.id=o.room_id ORDER BY FIELD(o.status,'Pending','Preparing','Ready','Delivered','Cancelled'), o.created_at DESC")->fetchAll();
    $staffData['order_items'] = getOrderItemsMap($pdo, array_map(fn($o) => (int)$o['id'], $staffData['orders']));
    if ($staffRecord) {
        $stmtT = $pdo->prepare("SELECT t.*, s.full_name AS staff_name FROM staff_tasks t LEFT JOIN staff s ON s.id=t.staff_id WHERE t.staff_id = ? OR t.staff_id IS NULL ORDER BY FIELD(t.status,'Pending','In Progress','Completed'), FIELD(t.priority,'Urgent','High','Medium','Low')");
        $stmtT->execute([$staffRecord['id']]);
        $staffData['tasks'] = $stmtT->fetchAll();
    } else {
        $staffData['tasks'] = $pdo->query("SELECT t.*, s.full_name AS staff_name FROM staff_tasks t LEFT JOIN staff s ON s.id=t.staff_id ORDER BY FIELD(t.status,'Pending','In Progress','Completed')")->fetchAll();
    }
    $staffData['pending_orders'] = count(array_filter($staffData['orders'], fn($o) => in_array($o['status'], ['Pending','Preparing','Ready'], true)));
    $staffData['today_checkins'] = count(array_filter($staffData['bookings'], fn($b) => in_array($b['status'], ['Confirmed','Pending'], true)));
    $staffData['open_tasks']     = count(array_filter($staffData['tasks'], fn($t) => $t['status'] !== 'Completed'));
} elseif ($view === 'customer') {
    $custProfile = getCustomerByUserId($pdo, (int)$user['id']);
    if (!$custProfile) {
        // Safety self-heal if user was created manually without customer row
        $pdo->prepare("INSERT INTO customers (user_id, full_name, email, phone, loyalty_tier) VALUES (?,?,?,?,'Classic')")
            ->execute([$user['id'], $user['full_name'], $user['email'], $user['phone'] ?? '']);
        $custProfile = getCustomerByUserId($pdo, (int)$user['id']);
    }
    $custData['profile'] = $custProfile;
    $cid = (int)$custProfile['id'];
    $stmtB = $pdo->prepare("SELECT b.*, r.room_number, r.title AS room_title, r.room_type, r.image_url FROM bookings b JOIN rooms r ON r.id=b.room_id WHERE b.customer_id=? ORDER BY b.created_at DESC");
    $stmtB->execute([$cid]);
    $custData['bookings'] = $stmtB->fetchAll();

    $stmtO = $pdo->prepare("SELECT o.*, r.room_number FROM food_orders o LEFT JOIN rooms r ON r.id=o.room_id WHERE o.customer_id=? ORDER BY o.created_at DESC");
    $stmtO->execute([$cid]);
    $custData['orders'] = $stmtO->fetchAll();
    $custData['order_items'] = getOrderItemsMap($pdo, array_map(fn($o) => (int)$o['id'], $custData['orders']));
    $custData['total_nights'] = array_sum(array_map(fn($b) => $b['status'] !== 'Cancelled' ? (int)$b['nights'] : 0, $custData['bookings']));
    $custData['active_bookings'] = count(array_filter($custData['bookings'], fn($b) => in_array($b['status'], ['Pending','Confirmed','Checked In'], true)));
}

/**
 * Pure SVG Dual-Series Revenue Chart (Room Stays + Restaurant Dining)
 */
function renderRevenueChartSvg(array $monthly, array $settings): string
{
    $w = 680; $h = 250; $padL = 56; $padR = 20; $padT = 20; $padB = 38;
    $innerW = $w - $padL - $padR;
    $innerH = $h - $padT - $padB;
    $maxVal = 100.0;
    foreach ($monthly as $m) {
        $maxVal = max($maxVal, $m['rooms'] + $m['food']);
    }
    $maxVal = ceil($maxVal / 500) * 500;
    if ($maxVal < 1000) $maxVal = 1000;
    $sym = $settings['currency_symbol'] ?? '$';

    $svg = '<svg viewBox="0 0 ' . $w . ' ' . $h . '" class="chart-svg" role="img" aria-label="Monthly Revenue Chart">';
    $svg .= '<defs>';
    $svg .= '<linearGradient id="revNavy" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#142d52"/><stop offset="100%" stop-color="#0b1a30"/></linearGradient>';
    $svg .= '<linearGradient id="revGold" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#e3be69"/><stop offset="100%" stop-color="#b88d32"/></linearGradient>';
    $svg .= '</defs>';

    // Grid lines
    for ($i = 0; $i <= 4; $i++) {
        $y = $padT + $innerH - ($innerH * $i / 4);
        $val = $maxVal * $i / 4;
        $label = $val >= 1000 ? $sym . number_format($val / 1000, 1) . 'k' : $sym . number_format($val, 0);
        $svg .= '<line x1="' . $padL . '" y1="' . $y . '" x2="' . ($w - $padR) . '" y2="' . $y . '" stroke="#e6ebf2" stroke-dasharray="4 4"/>';
        $svg .= '<text x="' . ($padL - 8) . '" y="' . ($y + 4) . '" text-anchor="end" font-size="11" fill="#6b7c93">' . e($label) . '</text>';
    }

    $count = max(1, count($monthly));
    $slotW = $innerW / $count;
    $barW  = min(44, $slotW * 0.48);

    foreach ($monthly as $idx => $m) {
        $cx = $padL + $slotW * $idx + $slotW / 2;
        $roomH = ($m['rooms'] / $maxVal) * $innerH;
        $foodH = ($m['food'] / $maxVal) * $innerH;
        $roomY = $padT + $innerH - $roomH;
        $foodY = $roomY - $foodH;
        $tot   = $m['rooms'] + $m['food'];
        $tip   = e($m['label'] . ': Rooms ' . money($m['rooms'], $settings) . ' | Dining ' . money($m['food'], $settings) . ' | Total ' . money($tot, $settings));

        $svg .= '<g class="chart-bar-group" data-tip="' . $tip . '">';
        $svg .= '<rect x="' . ($cx - $barW / 2) . '" y="' . $padT . '" width="' . $barW . '" height="' . $innerH . '" fill="transparent"/>';
        if ($roomH > 0) {
            $svg .= '<rect x="' . ($cx - $barW / 2) . '" y="' . $roomY . '" width="' . $barW . '" height="' . max(2, $roomH) . '" rx="4" fill="url(#revNavy)"/>';
        }
        if ($foodH > 0) {
            $svg .= '<rect x="' . ($cx - $barW / 2) . '" y="' . $foodY . '" width="' . $barW . '" height="' . max(2, $foodH) . '" rx="4" fill="url(#revGold)"/>';
        }
        $svg .= '<text x="' . $cx . '" y="' . ($h - 14) . '" text-anchor="middle" font-size="11.5" font-weight="600" fill="#475971">' . e($m['short']) . '</text>';
        $svg .= '</g>';
    }
    $svg .= '</svg>';
    return $svg;
}

/**
 * Pure SVG Donut Chart for Room Status Breakdown
 */
function renderRoomDonutSvg(array $stats): string
{
    $segments = [
        ['Available',   $stats['available_rooms'], '#0e8a62'],
        ['Booked',      $stats['booked_rooms'],    '#d49415'],
        ['Occupied',    $stats['occupied_rooms'],  '#2563eb'],
        ['Maintenance', $stats['maint_rooms'],     '#c0392b'],
    ];
    $total = max(1, (int)$stats['total_rooms']);
    $r = 68; $cx = 95; $cy = 95; $circ = 2 * M_PI * $r;
    $offset = 0.0;

    $svg = '<svg viewBox="0 0 190 190" class="donut-svg" role="img" aria-label="Room Status Distribution">';
    $svg .= '<circle cx="' . $cx . '" cy="' . $cy . '" r="' . $r . '" fill="none" stroke="#edf1f7" stroke-width="24"/>';
    foreach ($segments as [$label, $val, $color]) {
        if ($val <= 0) continue;
        $dash = ($val / $total) * $circ;
        $svg .= '<circle cx="' . $cx . '" cy="' . $cy . '" r="' . $r . '" fill="none" stroke="' . $color . '" stroke-width="24"'
            . ' stroke-dasharray="' . round($dash, 2) . ' ' . round($circ, 2) . '"'
            . ' stroke-dashoffset="' . round(-$offset, 2) . '"'
            . ' transform="rotate(-90 ' . $cx . ' ' . $cy . ')"'
            . ' class="donut-seg" data-tip="' . e($label . ': ' . $val . ' room(s)') . '"/>';
        $offset += $dash;
    }
    $pct = round((($stats['occupied_rooms'] + $stats['booked_rooms']) / $total) * 100);
    $svg .= '<text x="' . $cx . '" y="' . ($cy - 2) . '" text-anchor="middle" font-family="Georgia,serif" font-size="28" font-weight="700" fill="#0d1b2e">' . $pct . '%</text>';
    $svg .= '<text x="' . $cx . '" y="' . ($cy + 16) . '" text-anchor="middle" font-size="11" fill="#6b7c93" font-weight="600">UTILIZED</text>';
    $svg .= '</svg>';
    return $svg;
}

/**
 * Shared reusable flash toast renderer
 */
function renderFlashes(array $flashes): string
{
    if (empty($flashes)) {
        return '';
    }
    $out = '<div class="toast-stack" id="toastStack">';
    foreach ($flashes as $f) {
        $type = e($f['type']);
        $ico = $f['type'] === 'success' ? 'check' : ($f['type'] === 'warning' ? 'bell' : 'x');
        $out .= '<div class="toast toast-' . $type . '">'
            . '<span class="toast-ico">' . icon($ico, 16) . '</span>'
            . '<span>' . e($f['message']) . '</span>'
            . '<button type="button" class="toast-close" onclick="this.parentElement.remove()" aria-label="Close">×</button>'
            . '</div>';
    }
    $out .= '</div>';
    return $out;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($settings['hotel_name'] ?? 'Aurelia Grand Hotel') ?> — Hotel Management System</title>
<style>
/* =========================================================================
   AURELIA GRAND HOTEL — LUXURY DESIGN SYSTEM & FULLY RESPONSIVE LAYOUT
   Supports: Mobile (<640px), Tablet (641-1024px), Laptop (1025-1440px),
             Desktop (1441-1920px), Large TV Screens (>=1921px)
   ========================================================================= */
:root {
  --navy-950: #070f1d;
  --navy-900: #0b182c;
  --navy-800: #112440;
  --navy-700: #1a3357;
  --navy-600: #254572;
  --gold-600: #9f7929;
  --gold-500: #c9a24b;
  --gold-400: #dfbe6f;
  --gold-200: #f3e4bc;
  --gold-tint: rgba(201, 162, 75, 0.14);
  --bg: #f2f4f8;
  --bg-soft: #f8f9fc;
  --surface: #ffffff;
  --border: #e2e7f0;
  --border-strong: #cdd5e3;
  --text: #0f1e33;
  --text-muted: #5a6b82;
  --text-light: #8796aa;
  --success: #0e8a62;
  --success-bg: #e6f7f1;
  --warning: #b87a08;
  --warning-bg: #fef5e1;
  --info: #1d5fd6;
  --info-bg: #eaf1ff;
  --danger: #bf3628;
  --danger-bg: #fdeceb;
  --shadow-sm: 0 2px 10px rgba(11, 24, 44, 0.05);
  --shadow-md: 0 10px 30px rgba(11, 24, 44, 0.08);
  --shadow-lg: 0 22px 60px rgba(7, 15, 29, 0.18);
  --radius-sm: 8px;
  --radius-md: 14px;
  --radius-lg: 20px;
  --radius-xl: 28px;
  --font-sans: system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
  --font-serif: Georgia, 'Palatino Linotype', 'Book Antiqua', Palatino, serif;
  --sidebar-w: clamp(238px, 17vw, 286px);
  --topbar-h: 72px;
  --ease: cubic-bezier(0.22, 1, 0.36, 1);
}

*, *::before, *::after { box-sizing: border-box; }
html { font-size: clamp(14px, 0.25vw + 13px, 19px); scroll-behavior: smooth; }
body {
  margin: 0;
  font-family: var(--font-sans);
  background: var(--bg);
  color: var(--text);
  line-height: 1.5;
  -webkit-font-smoothing: antialiased;
  overflow-x: hidden;
}
img { max-width: 100%; display: block; }
a { color: inherit; text-decoration: none; }
button, input, select, textarea { font-family: inherit; font-size: 0.94rem; }
h1, h2, h3, h4 { margin: 0; line-height: 1.25; }
.serif { font-family: var(--font-serif); }

/* --- Toast Notifications --- */
.toast-stack {
  position: fixed;
  top: 84px;
  right: 20px;
  z-index: 9999;
  display: flex;
  flex-direction: column;
  gap: 10px;
  max-width: min(420px, calc(100vw - 32px));
}
.toast {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 13px 16px;
  border-radius: var(--radius-md);
  background: var(--navy-900);
  color: #fff;
  box-shadow: var(--shadow-lg);
  border-left: 4px solid var(--gold-500);
  font-size: 0.9rem;
  animation: slideIn 0.35s var(--ease);
}
.toast-success { border-left-color: #10b981; }
.toast-error { border-left-color: #ef4444; background: #2c1215; }
.toast-warning { border-left-color: #f59e0b; }
.toast-ico { display: flex; opacity: 0.9; }
.toast-close {
  margin-left: auto;
  background: none;
  border: 0;
  color: rgba(255,255,255,0.7);
  font-size: 1.2rem;
  cursor: pointer;
  padding: 0 4px;
}
@keyframes slideIn {
  from { opacity: 0; transform: translateX(30px); }
  to { opacity: 1; transform: translateX(0); }
}

/* --- Buttons --- */
.btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 0.62rem 1.15rem;
  border-radius: var(--radius-sm);
  border: 1px solid transparent;
  font-weight: 600;
  font-size: 0.88rem;
  cursor: pointer;
  transition: transform 0.18s var(--ease), background 0.18s var(--ease), box-shadow 0.18s var(--ease), border-color 0.18s var(--ease);
  white-space: nowrap;
}
.btn:hover { transform: translateY(-1px); }
.btn:active { transform: translateY(0); }
.btn-gold {
  background: linear-gradient(135deg, var(--gold-400), var(--gold-500) 55%, var(--gold-600));
  color: var(--navy-950);
  box-shadow: 0 6px 18px rgba(201, 162, 75, 0.3);
}
.btn-gold:hover { box-shadow: 0 10px 24px rgba(201, 162, 75, 0.42); }
.btn-navy {
  background: linear-gradient(135deg, var(--navy-700), var(--navy-900));
  color: #fff;
  box-shadow: 0 6px 16px rgba(11, 24, 44, 0.22);
}
.btn-navy:hover { background: linear-gradient(135deg, var(--navy-600), var(--navy-800)); }
.btn-outline {
  background: #fff;
  color: var(--navy-800);
  border-color: var(--border-strong);
}
.btn-outline:hover { border-color: var(--gold-500); background: var(--gold-tint); }
.btn-ghost {
  background: transparent;
  color: var(--text-muted);
}
.btn-ghost:hover { background: var(--bg); color: var(--text); }
.btn-danger {
  background: var(--danger-bg);
  color: var(--danger);
  border-color: rgba(191,54,40,0.18);
}
.btn-danger:hover { background: var(--danger); color: #fff; }
.btn-success {
  background: var(--success-bg);
  color: var(--success);
  border-color: rgba(14,138,98,0.2);
}
.btn-success:hover { background: var(--success); color: #fff; }
.btn-sm { padding: 0.42rem 0.78rem; font-size: 0.8rem; border-radius: 7px; }
.btn-icon { padding: 0.45rem; border-radius: 8px; }
.btn-block { width: 100%; }

/* --- Badges --- */
.badge {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 0.24rem 0.68rem;
  border-radius: 999px;
  font-size: 0.74rem;
  font-weight: 700;
  letter-spacing: 0.02em;
  white-space: nowrap;
}
.badge::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
.badge-success { background: var(--success-bg); color: var(--success); }
.badge-warning { background: var(--warning-bg); color: var(--warning); }
.badge-info    { background: var(--info-bg); color: var(--info); }
.badge-danger  { background: var(--danger-bg); color: var(--danger); }
.badge-neutral { background: #edf1f7; color: #52627a; }
.badge-gold    { background: var(--gold-tint); color: #8c691d; }

/* --- Cards & Panels --- */
.panel {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
  box-shadow: var(--shadow-sm);
  overflow: hidden;
}
.panel-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 1.05rem 1.35rem;
  border-bottom: 1px solid var(--border);
  flex-wrap: wrap;
}
.panel-title { font-size: 1.02rem; font-weight: 700; color: var(--navy-900); display: flex; align-items: center; gap: 9px; }
.panel-sub { font-size: 0.8rem; color: var(--text-muted); margin-top: 2px; }
.panel-body { padding: 1.25rem 1.35rem; }

/* --- KPI Grid --- */
.kpi-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 210px), 1fr));
  gap: clamp(0.85rem, 1.3vw, 1.25rem);
  margin-bottom: 1.35rem;
}
.kpi-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
  padding: 1.15rem 1.25rem;
  box-shadow: var(--shadow-sm);
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
  transition: transform 0.2s var(--ease), box-shadow 0.2s var(--ease), border-color 0.2s var(--ease);
  position: relative;
  overflow: hidden;
}
.kpi-card::after {
  content: '';
  position: absolute;
  left: 0; top: 0; bottom: 0;
  width: 3.5px;
  background: var(--gold-500);
  opacity: 0;
  transition: opacity 0.2s var(--ease);
}
.kpi-card:hover { transform: translateY(-2px); box-shadow: var(--shadow-md); border-color: rgba(201,162,75,0.45); }
.kpi-card:hover::after { opacity: 1; }
.kpi-card.kpi-featured {
  background: linear-gradient(135deg, var(--navy-800), var(--navy-950));
  color: #fff;
  border-color: rgba(201,162,75,0.4);
}
.kpi-label { font-size: 0.78rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.05em; }
.kpi-featured .kpi-label { color: var(--gold-200); }
.kpi-value { font-family: var(--font-serif); font-size: clamp(1.45rem, 2.2vw, 2rem); font-weight: 700; margin-top: 6px; color: var(--navy-900); }
.kpi-featured .kpi-value { color: var(--gold-400); }
.kpi-meta { font-size: 0.76rem; color: var(--text-light); margin-top: 4px; }
.kpi-featured .kpi-meta { color: rgba(255,255,255,0.68); }
.kpi-icon {
  width: 44px; height: 44px;
  border-radius: 12px;
  background: var(--gold-tint);
  color: var(--gold-600);
  display: grid; place-items: center;
  flex-shrink: 0;
}
.kpi-featured .kpi-icon { background: rgba(201,162,75,0.2); color: var(--gold-400); }

/* --- Toolbar & Filters --- */
.toolbar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 1.15rem;
}
.toolbar-group { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
.search-box {
  position: relative;
  display: flex;
  align-items: center;
  min-width: min(100%, 290px);
  flex: 1 1 290px;
  max-width: 380px;
}
.search-box svg { position: absolute; left: 12px; color: var(--text-light); pointer-events: none; }
.search-box input {
  width: 100%;
  padding: 0.56rem 0.9rem 0.56rem 2.3rem;
  border: 1px solid var(--border-strong);
  border-radius: var(--radius-sm);
  background: #fff;
  color: var(--text);
  transition: border-color 0.2s, box-shadow 0.2s;
}
.search-box input:focus, .form-control:focus {
  outline: none;
  border-color: var(--gold-500);
  box-shadow: 0 0 0 3px rgba(201,162,75,0.18);
}
.filter-select, .form-control {
  padding: 0.56rem 0.85rem;
  border: 1px solid var(--border-strong);
  border-radius: var(--radius-sm);
  background: #fff;
  color: var(--text);
}
.form-control { width: 100%; }
textarea.form-control { min-height: 82px; resize: vertical; }
.form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
}
.form-group { display: flex; flex-direction: column; gap: 5px; }
.form-group.full { grid-column: 1 / -1; }
.form-group label { font-size: 0.82rem; font-weight: 600; color: var(--navy-800); }
.form-check { display: flex; align-items: center; gap: 8px; font-size: 0.88rem; cursor: pointer; }
.form-check input { width: 17px; height: 17px; accent-color: var(--gold-500); }

/* --- Responsive Tables --- */
.table-wrap { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
table.data-table { width: 100%; border-collapse: collapse; min-width: 680px; }
table.data-table th {
  text-align: left;
  padding: 0.82rem 1rem;
  font-size: 0.74rem;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  color: var(--text-muted);
  background: var(--bg-soft);
  border-bottom: 1px solid var(--border);
  white-space: nowrap;
}
table.data-table td {
  padding: 0.85rem 1rem;
  border-bottom: 1px solid var(--border);
  font-size: 0.88rem;
  vertical-align: middle;
}
table.data-table tbody tr:hover { background: #f9fafd; }
table.data-table tbody tr:last-child td { border-bottom: 0; }
.cell-primary { font-weight: 600; color: var(--navy-900); }
.cell-sub { font-size: 0.77rem; color: var(--text-muted); margin-top: 2px; }
.cell-actions { display: flex; align-items: center; gap: 6px; flex-wrap: nowrap; }
.money-cell { font-weight: 700; color: var(--navy-900); font-variant-numeric: tabular-nums; }

/* --- Room & Food Media Grids --- */
.media-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(min(100%, 275px), 1fr));
  gap: clamp(1rem, 1.4vw, 1.4rem);
}
.media-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
  overflow: hidden;
  display: flex;
  flex-direction: column;
  box-shadow: var(--shadow-sm);
  transition: transform 0.25s var(--ease), box-shadow 0.25s var(--ease), border-color 0.25s var(--ease);
}
.media-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-md); border-color: rgba(201,162,75,0.5); }
.media-thumb { position: relative; aspect-ratio: 16 / 10; overflow: hidden; background: var(--navy-900); }
.media-thumb img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.45s var(--ease); }
.media-card:hover .media-thumb img { transform: scale(1.04); }
.media-badge { position: absolute; top: 12px; right: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.22); }
.media-tag {
  position: absolute; top: 12px; left: 12px;
  background: rgba(7, 15, 29, 0.78);
  color: var(--gold-400);
  backdrop-filter: blur(6px);
  padding: 0.22rem 0.65rem;
  border-radius: 999px;
  font-size: 0.72rem;
  font-weight: 700;
  border: 1px solid rgba(201,162,75,0.4);
}
.media-body { padding: 1.05rem 1.15rem; display: flex; flex-direction: column; flex: 1; }
.media-title { font-family: var(--font-serif); font-size: 1.08rem; font-weight: 700; color: var(--navy-900); }
.media-desc { font-size: 0.82rem; color: var(--text-muted); margin: 0.4rem 0 0.75rem; flex: 1; }
.media-meta { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 0.85rem; }
.chip {
  font-size: 0.72rem;
  background: var(--bg);
  color: var(--text-muted);
  padding: 0.22rem 0.56rem;
  border-radius: 6px;
  font-weight: 600;
}
.media-foot {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  padding-top: 0.8rem;
  border-top: 1px solid var(--border);
  flex-wrap: wrap;
}
.price-tag { font-family: var(--font-serif); font-size: 1.25rem; font-weight: 700; color: var(--navy-900); }
.price-tag span { font-family: var(--font-sans); font-size: 0.72rem; font-weight: 500; color: var(--text-muted); }

/* --- Charts Grid --- */
.charts-grid {
  display: grid;
  grid-template-columns: minmax(0, 1.7fr) minmax(0, 1fr);
  gap: 1.25rem;
  margin-bottom: 1.35rem;
}
.chart-svg { width: 100%; height: auto; display: block; }
.donut-wrap { display: flex; flex-direction: column; align-items: center; gap: 1rem; }
.donut-svg { width: min(210px, 100%); height: auto; }
.donut-legend { display: grid; grid-template-columns: repeat(2, 1fr); gap: 8px 18px; width: 100%; }
.legend-item { display: flex; align-items: center; justify-content: space-between; gap: 8px; font-size: 0.82rem; }
.legend-dot { width: 10px; height: 10px; border-radius: 3px; flex-shrink: 0; }
.chart-tooltip {
  position: fixed;
  z-index: 9500;
  background: var(--navy-950);
  color: #fff;
  padding: 7px 11px;
  border-radius: 8px;
  font-size: 0.78rem;
  border: 1px solid var(--gold-500);
  pointer-events: none;
  opacity: 0;
  transition: opacity 0.12s;
  box-shadow: var(--shadow-md);
}
.bar-row { margin-bottom: 0.9rem; }
.bar-row-top { display: flex; justify-content: space-between; font-size: 0.84rem; margin-bottom: 5px; font-weight: 600; }
.bar-track { height: 9px; background: var(--bg); border-radius: 999px; overflow: hidden; }
.bar-fill { height: 100%; border-radius: 999px; background: linear-gradient(90deg, var(--navy-700), var(--gold-500)); }

.two-col-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1.25rem;
  margin-bottom: 1.35rem;
}

/* =========================================================================
   SHELL 1: PUBLIC LANDING & THREE-PORTAL AUTHENTICATION
   ========================================================================= */
.public-nav {
  position: sticky; top: 0; z-index: 100;
  display: flex; align-items: center; justify-content: space-between; gap: 16px;
  padding: 0.9rem clamp(1rem, 4vw, 4rem);
  background: rgba(7, 15, 29, 0.92);
  backdrop-filter: blur(12px);
  border-bottom: 1px solid rgba(201, 162, 75, 0.25);
  color: #fff;
}
.brand-mark { display: flex; align-items: center; gap: 12px; }
.brand-text strong { display: block; font-family: var(--font-serif); font-size: 1.12rem; letter-spacing: 0.03em; color: #fff; }
.brand-text small { display: block; font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.14em; color: var(--gold-400); }
.public-nav-links { display: flex; align-items: center; gap: 1.2rem; }
.public-nav-links a { font-size: 0.88rem; color: rgba(255,255,255,0.82); transition: color 0.18s; }
.public-nav-links a:hover { color: var(--gold-400); }

.hero-banner {
  position: relative;
  background:
    radial-gradient(ellipse at 78% 28%, rgba(201,162,75,0.22), transparent 55%),
    radial-gradient(ellipse at 18% 82%, rgba(37,69,114,0.45), transparent 55%),
    linear-gradient(135deg, #060d19 0%, #0d1d35 55%, #162a4a 100%);
  color: #fff;
  padding: clamp(3rem, 7vw, 6.2rem) clamp(1.2rem, 5vw, 5rem);
  overflow: hidden;
}
.hero-inner {
  max-width: min(1480px, 94vw);
  margin: 0 auto;
  display: grid;
  grid-template-columns: minmax(0, 1.25fr) minmax(0, 1fr);
  gap: clamp(2rem, 4vw, 4rem);
  align-items: center;
}
.hero-eyebrow {
  display: inline-flex; align-items: center; gap: 8px;
  padding: 0.36rem 0.9rem;
  border-radius: 999px;
  background: rgba(201,162,75,0.16);
  border: 1px solid rgba(201,162,75,0.45);
  color: var(--gold-400);
  font-size: 0.76rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.1em;
  margin-bottom: 1.25rem;
}
.hero-title {
  font-family: var(--font-serif);
  font-size: clamp(2.1rem, 4.4vw, 4rem);
  line-height: 1.1;
  margin-bottom: 1.1rem;
  letter-spacing: -0.01em;
}
.hero-title span { color: var(--gold-400); }
.hero-desc { font-size: clamp(0.96rem, 1.15vw, 1.14rem); color: rgba(255,255,255,0.78); max-width: 580px; margin-bottom: 2rem; }
.hero-actions { display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 2.2rem; }
.hero-stats { display: flex; flex-wrap: wrap; gap: clamp(1.2rem, 3vw, 2.8rem); padding-top: 1.5rem; border-top: 1px solid rgba(255,255,255,0.14); }
.hero-stat strong { display: block; font-family: var(--font-serif); font-size: 1.65rem; color: var(--gold-400); }
.hero-stat span { font-size: 0.76rem; text-transform: uppercase; letter-spacing: 0.08em; color: rgba(255,255,255,0.68); }

.portal-cards { display: grid; gap: 14px; }
.portal-card {
  display: flex; align-items: center; gap: 16px;
  padding: 1.15rem 1.35rem;
  border-radius: var(--radius-md);
  background: rgba(255,255,255,0.06);
  border: 1px solid rgba(201,162,75,0.28);
  backdrop-filter: blur(10px);
  color: #fff;
  transition: transform 0.22s var(--ease), background 0.22s var(--ease), border-color 0.22s var(--ease);
}
.portal-card:hover { transform: translateX(6px); background: rgba(255,255,255,0.11); border-color: var(--gold-400); }
.portal-ico {
  width: 50px; height: 50px;
  border-radius: 13px;
  background: rgba(201,162,75,0.18);
  color: var(--gold-400);
  display: grid; place-items: center; flex-shrink: 0;
}
.portal-card strong { display: block; font-size: 1rem; }
.portal-card small { display: block; color: rgba(255,255,255,0.68); font-size: 0.8rem; margin-top: 2px; }
.portal-arrow { margin-left: auto; color: var(--gold-400); }

.landing-section { max-width: min(1480px, 94vw); margin: 0 auto; padding: clamp(2.5rem, 5vw, 4.5rem) clamp(1rem, 2vw, 2rem); }
.section-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; margin-bottom: 1.8rem; flex-wrap: wrap; }
.section-eyebrow { font-size: 0.76rem; text-transform: uppercase; letter-spacing: 0.14em; color: var(--gold-600); font-weight: 700; margin-bottom: 0.3rem; }
.section-title { font-family: var(--font-serif); font-size: clamp(1.5rem, 2.5vw, 2.2rem); color: var(--navy-900); }

/* Auth Page */
.auth-page {
  min-height: 100vh;
  display: grid;
  grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr);
  background: var(--bg);
}
.auth-aside {
  background:
    radial-gradient(ellipse at 30% 20%, rgba(201,162,75,0.22), transparent 60%),
    linear-gradient(155deg, #07101f 0%, #0e203b 65%, #193257 100%);
  color: #fff;
  padding: clamp(2rem, 5vw, 4.2rem);
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}
.auth-aside h1 { font-family: var(--font-serif); font-size: clamp(1.9rem, 3vw, 2.9rem); margin: 1.4rem 0 0.8rem; }
.auth-aside p { color: rgba(255,255,255,0.75); max-width: 440px; }
.auth-feature-list { display: grid; gap: 12px; margin-top: 2rem; }
.auth-feature { display: flex; align-items: center; gap: 12px; font-size: 0.9rem; color: rgba(255,255,255,0.86); }
.auth-feature span { width: 28px; height: 28px; border-radius: 50%; background: rgba(201,162,75,0.2); color: var(--gold-400); display: grid; place-items: center; flex-shrink: 0; }
.auth-main { display: grid; place-items: center; padding: clamp(1.4rem, 4vw, 3rem); }
.auth-card {
  width: 100%;
  max-width: 470px;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  padding: clamp(1.5rem, 3vw, 2.4rem);
  box-shadow: var(--shadow-md);
}
.portal-tabs {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 6px;
  background: var(--bg);
  padding: 5px;
  border-radius: var(--radius-sm);
  margin-bottom: 1.4rem;
}
.portal-tab {
  text-align: center;
  padding: 0.56rem 0.4rem;
  border-radius: 6px;
  font-size: 0.82rem;
  font-weight: 700;
  color: var(--text-muted);
  transition: all 0.2s var(--ease);
}
.portal-tab.active {
  background: var(--navy-900);
  color: var(--gold-400);
  box-shadow: 0 3px 10px rgba(11,24,44,0.2);
}
.demo-box {
  margin-top: 1.35rem;
  padding: 0.95rem 1rem;
  background: #faf7ee;
  border: 1px dashed var(--gold-500);
  border-radius: var(--radius-sm);
  font-size: 0.82rem;
}
.demo-box strong { color: var(--navy-900); display: block; margin-bottom: 6px; }
.demo-cred-btn {
  display: flex; align-items: center; justify-content: space-between;
  width: 100%;
  background: #fff;
  border: 1px solid var(--border);
  border-radius: 7px;
  padding: 7px 10px;
  margin-top: 6px;
  cursor: pointer;
  font-size: 0.8rem;
  text-align: left;
  transition: border-color 0.18s;
}
.demo-cred-btn:hover { border-color: var(--gold-500); background: #fffdf5; }

/* =========================================================================
   SHELL 2: ADMIN DASHBOARD (Authoritative Dark Navy Left Sidebar)
   ========================================================================= */
.admin-shell { display: flex; min-height: 100vh; }
.admin-sidebar {
  width: var(--sidebar-w);
  background: linear-gradient(180deg, var(--navy-950) 0%, var(--navy-900) 60%, #0d1f3a 100%);
  color: #fff;
  display: flex;
  flex-direction: column;
  position: fixed;
  top: 0; left: 0; bottom: 0;
  z-index: 400;
  border-right: 1px solid rgba(201,162,75,0.22);
  transition: transform 0.28s var(--ease);
}
.sidebar-brand {
  padding: 1.25rem 1.2rem;
  display: flex; align-items: center; gap: 11px;
  border-bottom: 1px solid rgba(255,255,255,0.08);
}
.sidebar-nav { flex: 1; overflow-y: auto; padding: 0.9rem 0.75rem; display: flex; flex-direction: column; gap: 2px; }
.nav-section-label {
  font-size: 0.66rem;
  text-transform: uppercase;
  letter-spacing: 0.12em;
  color: rgba(255,255,255,0.42);
  padding: 0.9rem 0.8rem 0.35rem;
  font-weight: 700;
}
.nav-item {
  display: flex; align-items: center; gap: 11px;
  padding: 0.66rem 0.85rem;
  border-radius: 9px;
  color: rgba(255,255,255,0.75);
  font-size: 0.88rem;
  font-weight: 500;
  transition: background 0.18s, color 0.18s, transform 0.15s;
}
.nav-item:hover { background: rgba(255,255,255,0.08); color: #fff; }
.nav-item.active {
  background: linear-gradient(90deg, rgba(201,162,75,0.24), rgba(201,162,75,0.08));
  color: var(--gold-400);
  font-weight: 600;
  border-left: 3px solid var(--gold-400);
}
.nav-pill {
  margin-left: auto;
  background: var(--gold-500);
  color: var(--navy-950);
  font-size: 0.68rem;
  font-weight: 800;
  padding: 2px 7px;
  border-radius: 999px;
}
.sidebar-foot { padding: 1rem 0.9rem; border-top: 1px solid rgba(255,255,255,0.08); }
.sidebar-backdrop { display: none; position: fixed; inset: 0; background: rgba(7,15,29,0.58); z-index: 390; backdrop-filter: blur(2px); }
.admin-main { flex: 1; margin-left: var(--sidebar-w); display: flex; flex-direction: column; min-width: 0; }
.topbar {
  height: var(--topbar-h);
  background: rgba(255,255,255,0.92);
  backdrop-filter: blur(10px);
  border-bottom: 1px solid var(--border);
  padding: 0 clamp(1rem, 2.2vw, 2rem);
  display: flex; align-items: center; justify-content: space-between; gap: 14px;
  position: sticky; top: 0; z-index: 300;
}
.topbar-left { display: flex; align-items: center; gap: 12px; min-width: 0; }
.topbar-title { font-family: var(--font-serif); font-size: clamp(1.1rem, 1.5vw, 1.38rem); color: var(--navy-900); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.topbar-right { display: flex; align-items: center; gap: 12px; flex-shrink: 0; }
.hamburger { display: none; background: var(--bg); border: 1px solid var(--border); border-radius: 8px; padding: 7px; cursor: pointer; color: var(--navy-900); }
.user-chip { display: flex; align-items: center; gap: 10px; padding: 4px 10px 4px 5px; background: var(--bg-soft); border: 1px solid var(--border); border-radius: 999px; }
.avatar {
  width: 34px; height: 34px; border-radius: 50%;
  background: linear-gradient(135deg, var(--navy-800), var(--gold-600));
  color: var(--gold-200);
  font-weight: 700; font-size: 0.8rem;
  display: grid; place-items: center; flex-shrink: 0;
}
.user-chip-text { line-height: 1.15; }
.user-chip-text strong { display: block; font-size: 0.82rem; color: var(--navy-900); }
.user-chip-text small { font-size: 0.7rem; color: var(--gold-600); font-weight: 600; text-transform: uppercase; }
.content-area { padding: clamp(1rem, 2.2vw, 2rem); max-width: 1920px; width: 100%; margin: 0 auto; }

/* =========================================================================
   SHELL 3: STAFF OPERATIONS DASHBOARD (Top Dual-Tier Horizontal Workspace)
   ========================================================================= */
.staff-shell { min-height: 100vh; background: #eef2f7; }
.staff-header {
  background: linear-gradient(120deg, #0d2038 0%, #17345b 60%, #1f4473 100%);
  color: #fff;
  padding: 0 clamp(1rem, 3vw, 2.6rem);
  border-bottom: 3px solid var(--gold-500);
  position: sticky; top: 0; z-index: 320;
  box-shadow: var(--shadow-md);
}
.staff-header-top {
  max-width: 1800px; margin: 0 auto;
  display: flex; align-items: center; justify-content: space-between; gap: 14px;
  padding: 0.85rem 0;
}
.staff-nav {
  max-width: 1800px; margin: 0 auto;
  display: flex; align-items: center; gap: 4px;
  overflow-x: auto; padding-bottom: 2px;
  scrollbar-width: none;
}
.staff-nav::-webkit-scrollbar { display: none; }
.staff-tab {
  display: inline-flex; align-items: center; gap: 8px;
  padding: 0.65rem 1.05rem;
  color: rgba(255,255,255,0.74);
  font-size: 0.86rem; font-weight: 600;
  border-radius: 10px 10px 0 0;
  white-space: nowrap;
  transition: background 0.18s, color 0.18s;
}
.staff-tab:hover { color: #fff; background: rgba(255,255,255,0.08); }
.staff-tab.active { background: #eef2f7; color: var(--navy-900); }
.staff-body { max-width: 1800px; margin: 0 auto; padding: clamp(1rem, 2.4vw, 2rem) clamp(1rem, 3vw, 2.6rem); }
.room-status-tile {
  background: var(--surface);
  border: 1px solid var(--border);
  border-top: 4px solid var(--success);
  border-radius: var(--radius-md);
  padding: 0.95rem 1rem;
  box-shadow: var(--shadow-sm);
}
.room-status-tile.st-Booked { border-top-color: var(--warning); }
.room-status-tile.st-Occupied { border-top-color: var(--info); }
.room-status-tile.st-Maintenance { border-top-color: var(--danger); }

/* =========================================================================
   SHELL 4: CUSTOMER / GUEST CONCIERGE PORTAL (Editorial Boutique Layout)
   ========================================================================= */
.guest-shell { min-height: 100vh; background: #faf8f4; }
.guest-topbar {
  background: var(--surface);
  border-bottom: 1px solid #e9e2d4;
  padding: 0.75rem clamp(0.9rem, 2.4vw, 3.2rem);
  position: sticky; top: 0; z-index: 320;
  box-shadow: 0 2px 14px rgba(15, 30, 51, 0.04);
}
.guest-topbar .brand-text strong { color: var(--navy-900); }
.guest-topbar .brand-text small { color: var(--gold-600); }
.staff-header .badge-gold { background: rgba(201,162,75,0.22); color: #f5da94; border: 1px solid rgba(201,162,75,0.5); }
.nowrap { white-space: nowrap; }
.grid-4 { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1.2rem; }
@media (max-width: 1120px) { .grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 580px) { .grid-4 { grid-template-columns: 1fr; } }
.guest-topbar-inner { max-width: 1640px; margin: 0 auto; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: nowrap; }
@media (max-width: 1080px) { .guest-topbar-inner { flex-wrap: wrap; } }
.guest-pills { display: flex; align-items: center; gap: 4px; overflow-x: auto; max-width: 100%; padding-bottom: 2px; scrollbar-width: none; }
.guest-pill {
  display: inline-flex; align-items: center; gap: 6px;
  padding: 0.44rem 0.78rem;
  border-radius: 999px;
  font-size: 0.8rem; font-weight: 600;
  color: var(--text-muted);
  white-space: nowrap;
  transition: all 0.2s var(--ease);
}
.guest-pill:hover { background: var(--gold-tint); color: var(--navy-900); }
.guest-pill.active { background: var(--navy-900); color: var(--gold-400); }
.guest-hero {
  background:
    radial-gradient(ellipse at 85% 20%, rgba(201,162,75,0.28), transparent 55%),
    linear-gradient(125deg, #0b182c 0%, #152b4a 100%);
  color: #fff;
  border-radius: var(--radius-xl);
  padding: clamp(1.6rem, 3.5vw, 3rem);
  margin-bottom: 1.6rem;
  display: flex; align-items: center; justify-content: space-between; gap: 1.5rem; flex-wrap: wrap;
  border: 1px solid rgba(201,162,75,0.32);
  box-shadow: var(--shadow-md);
}
.guest-container { max-width: 1640px; margin: 0 auto; padding: clamp(1.2rem, 3vw, 2.4rem) clamp(1rem, 4vw, 4rem); }
.cat-tabs { display: flex; flex-wrap: wrap; gap: 8px; }
.cat-tab {
  padding: 0.48rem 1rem;
  border-radius: 999px;
  border: 1px solid var(--border-strong);
  background: #fff;
  font-size: 0.84rem;
  font-weight: 600;
  cursor: pointer;
  color: var(--text-muted);
  transition: all 0.18s;
}
.cat-tab.active, .cat-tab:hover { background: var(--navy-900); color: var(--gold-400); border-color: var(--navy-900); }

/* Floating Cart Drawer (Customer Dining) */
.cart-fab {
  position: fixed;
  right: clamp(16px, 2.5vw, 30px);
  bottom: clamp(16px, 2.5vw, 30px);
  z-index: 500;
  display: inline-flex; align-items: center; gap: 10px;
  padding: 0.85rem 1.3rem;
  border-radius: 999px;
  background: linear-gradient(135deg, var(--navy-800), var(--navy-950));
  color: var(--gold-400);
  border: 1.5px solid var(--gold-500);
  box-shadow: var(--shadow-lg);
  cursor: pointer;
  font-weight: 700;
}
.cart-count {
  background: var(--gold-500);
  color: var(--navy-950);
  min-width: 24px; height: 24px;
  border-radius: 999px;
  display: grid; place-items: center;
  font-size: 0.78rem;
  padding: 0 6px;
}

/* --- Order Status Stepper --- */
.status-stepper { display: flex; align-items: center; gap: 6px; margin-top: 10px; flex-wrap: wrap; }
.step-node {
  display: flex; align-items: center; gap: 5px;
  font-size: 0.72rem; font-weight: 700;
  color: var(--text-light);
  padding: 3px 8px;
  border-radius: 999px;
  background: var(--bg);
}
.step-node.done { background: var(--success-bg); color: var(--success); }
.step-node.current { background: var(--navy-900); color: var(--gold-400); }

/* --- Modals --- */
.modal-overlay {
  display: none;
  position: fixed; inset: 0;
  z-index: 1000;
  background: rgba(7, 15, 29, 0.65);
  backdrop-filter: blur(4px);
  align-items: center;
  justify-content: center;
  padding: 16px;
}
.modal-overlay.open { display: flex; animation: fadeIn 0.18s ease; }
@keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
.modal-box {
  width: 100%;
  max-width: 640px;
  max-height: 92vh;
  overflow-y: auto;
  background: var(--surface);
  border-radius: var(--radius-lg);
  box-shadow: var(--shadow-lg);
  border: 1px solid rgba(201,162,75,0.35);
}
.modal-box.modal-wide { max-width: 860px; }
.modal-head {
  display: flex; align-items: center; justify-content: space-between;
  padding: 1.1rem 1.4rem;
  border-bottom: 1px solid var(--border);
  background: var(--bg-soft);
  position: sticky; top: 0; z-index: 5;
}
.modal-head h3 { font-family: var(--font-serif); font-size: 1.18rem; color: var(--navy-900); }
.modal-close { background: none; border: 0; cursor: pointer; color: var(--text-muted); font-size: 1.45rem; line-height: 1; padding: 2px 6px; }
.modal-close:hover { color: var(--danger); }
.modal-body { padding: 1.35rem 1.4rem; }
.modal-foot {
  display: flex; justify-content: flex-end; gap: 10px;
  padding: 1rem 1.4rem;
  border-top: 1px solid var(--border);
  background: var(--bg-soft);
}
.price-summary-box {
  background: linear-gradient(135deg, var(--navy-900), var(--navy-800));
  color: #fff;
  padding: 1rem 1.2rem;
  border-radius: var(--radius-md);
  margin-top: 12px;
  display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;
  border: 1px solid rgba(201,162,75,0.4);
}
.price-summary-box strong { color: var(--gold-400); font-family: var(--font-serif); font-size: 1.4rem; }

.view-toggle { display: inline-flex; border: 1px solid var(--border-strong); border-radius: var(--radius-sm); overflow: hidden; }
.view-toggle button {
  background: #fff; border: 0; padding: 0.48rem 0.72rem; cursor: pointer; color: var(--text-muted); display: flex; align-items: center;
}
.view-toggle button.active { background: var(--navy-900); color: var(--gold-400); }

.empty-state { text-align: center; padding: 2.8rem 1.2rem; color: var(--text-muted); }
.empty-state h4 { color: var(--navy-800); margin: 0.6rem 0 0.3rem; }

.site-footer {
  background: var(--navy-950);
  color: rgba(255,255,255,0.72);
  padding: 2.4rem clamp(1.2rem, 5vw, 5rem);
  border-top: 2px solid var(--gold-500);
  font-size: 0.85rem;
}
.footer-inner { max-width: 1480px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; }

/* =========================================================================
   RESPONSIVE BREAKPOINTS (Mobile, Tablet, Laptop, Desktop, Large TV)
   ========================================================================= */
/* Large TV / 4K Screens (>= 1921px) */
@media (min-width: 1921px) {
  .content-area, .staff-body, .guest-container { max-width: 2400px; }
  .kpi-grid { grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); }
  .media-grid { grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); }
}

/* Desktop / Wide Laptop (1441px - 1920px) */
@media (min-width: 1441px) and (max-width: 1920px) {
  .kpi-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
}

/* Laptop / Compact Desktop (<= 1180px) */
@media (max-width: 1180px) {
  .charts-grid { grid-template-columns: 1fr; }
  .hero-inner { grid-template-columns: 1fr; }
}

/* Tablet (<= 960px) */
@media (max-width: 960px) {
  .admin-sidebar { transform: translateX(-100%); }
  .admin-sidebar.open { transform: translateX(0); }
  .sidebar-backdrop.open { display: block; }
  .admin-main { margin-left: 0; }
  .hamburger { display: inline-flex; }
  .auth-page { grid-template-columns: 1fr; }
  .auth-aside { padding: 2rem 1.5rem; }
  .auth-feature-list { display: none; }
  .two-col-grid { grid-template-columns: 1fr; }
  .public-nav-links { display: none; }
}

/* Mobile Phones (<= 640px) */
@media (max-width: 640px) {
  html { font-size: 14px; }
  .form-grid { grid-template-columns: 1fr; }
  .user-chip-text { display: none; }
  .user-chip { padding: 3px; }
  .kpi-grid { grid-template-columns: 1fr 1fr; gap: 0.7rem; }
  .kpi-card { padding: 0.9rem; flex-direction: column; }
  .kpi-icon { width: 36px; height: 36px; }
  .panel-head, .panel-body { padding: 0.95rem 1rem; }
  .toolbar { flex-direction: column; align-items: stretch; }
  .toolbar-group { width: 100%; }
  .search-box { width: 100%; min-width: 0; }
  .hero-actions .btn { flex: 1 1 auto; }
  .portal-tabs { font-size: 0.78rem; }
  .guest-hero { padding: 1.4rem; border-radius: var(--radius-md); }
  .hide-mobile { display: none !important; }
  .modal-box { max-height: 95vh; border-radius: var(--radius-md); }
}

/* Ultra-small Mobile (<= 400px) */
@media (max-width: 400px) {
  .kpi-grid { grid-template-columns: 1fr; }
}

/* Print Styles for Invoices & Reports */
@media print {
  .admin-sidebar, .topbar, .staff-header, .guest-topbar, .no-print, .toast-stack, .cart-fab, .btn { display: none !important; }
  .admin-main { margin-left: 0 !important; }
  body { background: #fff !important; }
  .panel { border: 1px solid #ccc !important; box-shadow: none !important; }
}
</style>
</head>
<body>
<?= renderFlashes($flashes) ?>
<div class="chart-tooltip" id="chartTooltip"></div>
<?php
// =============================================================================
// 9. VIEW RENDERING: LANDING / LOGIN / REGISTER
// =============================================================================
if ($view === 'home'):
    $featuredRooms = array_slice($allRooms, 0, 4);
    $featuredFood  = array_slice(array_filter($allFood, fn($f) => (int)$f['is_featured'] === 1 || true), 0, 4);
?>
<nav class="public-nav">
  <a href="index.php?view=home" class="brand-mark">
    <?= hotelLogoSvg(40) ?>
    <div class="brand-text">
      <strong><?= e($settings['hotel_name'] ?? 'Aurelia Grand Hotel') ?></strong>
      <small>Five-Star Luxury &amp; Dining</small>
    </div>
  </a>
  <div class="public-nav-links">
    <a href="#suites">Suites &amp; Rooms</a>
    <a href="#dining">Signature Dining</a>
    <a href="#portals">Access Portals</a>
  </div>
  <div class="toolbar-group">
    <?php if ($user): ?>
      <a href="<?= e(userDashboardUrl($user['role'])) ?>" class="btn btn-gold btn-sm">Open <?= ucfirst(e($user['role'])) ?> Dashboard</a>
    <?php else: ?>
      <a href="index.php?view=login&portal=customer" class="btn btn-outline btn-sm" style="background:transparent;color:#fff;border-color:rgba(201,162,75,0.5);">Sign In</a>
      <a href="index.php?view=register" class="btn btn-gold btn-sm">Guest Register</a>
    <?php endif; ?>
  </div>
</nav>

<section class="hero-banner">
  <div class="hero-inner">
    <div>
      <div class="hero-eyebrow"><?= icon('sparkles', 14) ?> Est. 1928 • Integrated Hotel Management</div>
      <h1 class="hero-title">Experience <span>Timeless Luxury</span> &amp; Effortless Hospitality</h1>
      <p class="hero-desc">
        Welcome to <?= e($settings['hotel_name'] ?? 'Aurelia Grand Hotel') ?> — a complete five-star property platform uniting executive administration, front-desk staff operations, and a boutique guest concierge experience on one unified MySQL database.
      </p>
      <div class="hero-actions">
        <a href="index.php?view=login&portal=customer" class="btn btn-gold">Book a Suite <?= icon('arrowRight', 16) ?></a>
        <a href="index.php?view=register" class="btn btn-outline" style="background:rgba(255,255,255,0.08);color:#fff;border-color:rgba(255,255,255,0.28);">Create Guest Account</a>
      </div>
      <div class="hero-stats">
        <div class="hero-stat"><strong><?= (int)$stats['total_rooms'] ?></strong><span>Luxury Suites</span></div>
        <div class="hero-stat"><strong><?= (int)$stats['available_rooms'] ?></strong><span>Available Tonight</span></div>
        <div class="hero-stat"><strong><?= count($allFood) ?></strong><span>Gourmet Dishes</span></div>
        <div class="hero-stat"><strong>24/7</strong><span>Concierge Service</span></div>
      </div>
    </div>

    <div class="portal-cards" id="portals">
      <a href="index.php?view=login&portal=admin" class="portal-card">
        <div class="portal-ico"><?= icon('shield', 24) ?></div>
        <div>
          <strong>Admin Dashboard</strong>
          <small>Full hotel control, analytics, rooms, staff, finance &amp; permissions</small>
        </div>
        <span class="portal-arrow"><?= icon('arrowRight', 18) ?></span>
      </a>
      <a href="index.php?view=login&portal=staff" class="portal-card">
        <div class="portal-ico"><?= icon('staff', 24) ?></div>
        <div>
          <strong>Staff Operations Portal</strong>
          <small>Front desk check-ins, room status, kitchen orders &amp; assigned tasks</small>
        </div>
        <span class="portal-arrow"><?= icon('arrowRight', 18) ?></span>
      </a>
      <a href="index.php?view=login&portal=customer" class="portal-card">
        <div class="portal-ico"><?= icon('key', 24) ?></div>
        <div>
          <strong>Guest / Customer Portal</strong>
          <small>Explore suites, reserve rooms, order fine dining &amp; track stays</small>
        </div>
        <span class="portal-arrow"><?= icon('arrowRight', 18) ?></span>
      </a>
    </div>
  </div>
</section>

<section class="landing-section" id="suites">
  <div class="section-head">
    <div>
      <div class="section-eyebrow">Accommodations</div>
      <h2 class="section-title">Featured Suites &amp; Residences</h2>
    </div>
    <a href="index.php?view=login&portal=customer" class="btn btn-navy btn-sm">Reserve Your Stay <?= icon('arrowRight', 15) ?></a>
  </div>
  <div class="grid-4">
    <?php foreach ($featuredRooms as $r): ?>
      <article class="media-card">
        <div class="media-thumb">
          <?= renderRoomImage($r) ?>
          <span class="media-tag">Room #<?= e($r['room_number']) ?></span>
          <span class="badge <?= statusBadgeClass($r['status']) ?> media-badge"><?= e($r['status']) ?></span>
        </div>
        <div class="media-body">
          <h3 class="media-title"><?= e($r['title']) ?></h3>
          <p class="media-desc"><?= e($r['description']) ?></p>
          <div class="media-meta">
            <span class="chip"><?= e($r['room_type']) ?></span>
            <span class="chip">Up to <?= (int)$r['capacity'] ?> Guests</span>
            <span class="chip"><?= (int)$r['size_sqm'] ?> m²</span>
          </div>
          <div class="media-foot">
            <div class="price-tag"><?= money($r['price_per_night'], $settings) ?> <span>/ night</span></div>
            <a href="index.php?view=login&portal=customer" class="btn btn-gold btn-sm">Book Now</a>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<section class="landing-section" id="dining" style="padding-top:0;">
  <div class="section-head">
    <div>
      <div class="section-eyebrow">Culinary Artistry</div>
      <h2 class="section-title">Signature Restaurant Menu</h2>
    </div>
    <a href="index.php?view=login&portal=customer" class="btn btn-outline btn-sm">Sign In to Order Dining</a>
  </div>
  <div class="grid-4">
    <?php foreach ($featuredFood as $f): ?>
      <article class="media-card">
        <div class="media-thumb">
          <?= renderFoodImage($f) ?>
          <span class="media-tag"><?= e($f['category']) ?></span>
          <span class="badge <?= $f['is_available'] ? 'badge-success' : 'badge-danger' ?> media-badge"><?= $f['is_available'] ? 'Available' : 'Sold Out' ?></span>
        </div>
        <div class="media-body">
          <h3 class="media-title"><?= e($f['name']) ?></h3>
          <p class="media-desc"><?= e($f['description']) ?></p>
          <div class="media-foot">
            <div class="price-tag"><?= money($f['price'], $settings) ?></div>
            <span class="chip"><?= icon('clock', 12) ?> <?= e($f['prep_time']) ?></span>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<footer class="site-footer">
  <div class="footer-inner">
    <div class="brand-mark">
      <?= hotelLogoSvg(32) ?>
      <div>
        <strong style="color:#fff;font-family:var(--font-serif);"><?= e($settings['hotel_name'] ?? 'Aurelia Grand Hotel') ?></strong>
        <div style="font-size:0.78rem;"><?= e($settings['hotel_address'] ?? '') ?></div>
      </div>
    </div>
    <div><?= e($settings['hotel_phone'] ?? '') ?> · <?= e($settings['hotel_email'] ?? '') ?></div>
    <div>© <?= date('Y') ?> <?= e($settings['hotel_name'] ?? 'Aurelia Grand Hotel') ?>. All rights reserved.</div>
  </div>
</footer>

<?php elseif ($view === 'login'):
    $portalMeta = [
        'admin' => [
            'title' => 'Administrator Portal',
            'sub'   => 'Executive command access for rooms, staff, reports & security.',
            'badge' => 'Full System Authority',
            'demos' => [['admin', 'Admin@123', 'Victoria Sterling (Admin)']],
        ],
        'staff' => [
            'title' => 'Staff Operations Portal',
            'sub'   => 'Role-scoped workspace for check-ins, dining orders & assigned duties.',
            'badge' => 'Operations & Service',
            'demos' => [
                ['elena.vance', 'Staff@123', 'Elena Vance (Front Desk)'],
                ['marco.rossi', 'Staff@123', 'Marco Rossi (Executive Chef)'],
            ],
        ],
        'customer' => [
            'title' => 'Guest Concierge Portal',
            'sub'   => 'Reserve luxury suites, order room service & review stay history.',
            'badge' => 'Private Guest Experience',
            'demos' => [
                ['sophia.laurent', 'Guest@123', 'Sophia Laurent (Platinum)'],
                ['james.miller',   'Guest@123', 'James Miller (Gold)'],
            ],
        ],
    ];
    $pm = $portalMeta[$portal];
?>
<div class="auth-page">
  <aside class="auth-aside">
    <div>
      <a href="index.php?view=home" class="brand-mark">
        <?= hotelLogoSvg(46) ?>
        <div class="brand-text">
          <strong><?= e($settings['hotel_name'] ?? 'Aurelia Grand Hotel') ?></strong>
          <small><?= e($settings['hotel_tagline'] ?? 'Timeless Luxury') ?></small>
        </div>
      </a>
      <h1><?= e($pm['title']) ?></h1>
      <p><?= e($pm['sub']) ?></p>
      <div class="auth-feature-list">
        <div class="auth-feature"><span><?= icon('shield', 14) ?></span> Role-isolated secure PHP session &amp; password hashing</div>
        <div class="auth-feature"><span><?= icon('bed', 14) ?></span> Real-time MySQL room availability &amp; booking sync</div>
        <div class="auth-feature"><span><?= icon('utensils', 14) ?></span> Integrated restaurant ordering &amp; kitchen workflow</div>
        <div class="auth-feature"><span><?= icon('chart', 14) ?></span> Live financial summaries &amp; responsive across every screen</div>
      </div>
    </div>
    <div style="font-size:0.82rem;color:rgba(255,255,255,0.55);margin-top:2rem;">
      <a href="index.php?view=home" style="color:var(--gold-400);">← Back to Hotel Showcase</a>
    </div>
  </aside>

  <main class="auth-main">
    <div class="auth-card">
      <div style="text-align:center;margin-bottom:1.1rem;">
        <span class="badge badge-gold"><?= e($pm['badge']) ?></span>
        <h2 class="serif" style="margin-top:0.55rem;color:var(--navy-900);font-size:1.5rem;">Sign In to Your Dashboard</h2>
      </div>

      <div class="portal-tabs" role="tablist">
        <a href="index.php?view=login&portal=admin" class="portal-tab <?= $portal === 'admin' ? 'active' : '' ?>">Admin</a>
        <a href="index.php?view=login&portal=staff" class="portal-tab <?= $portal === 'staff' ? 'active' : '' ?>">Staff</a>
        <a href="index.php?view=login&portal=customer" class="portal-tab <?= $portal === 'customer' ? 'active' : '' ?>">Customer</a>
      </div>

      <form method="post" action="index.php?view=login&portal=<?= e($portal) ?>" style="display:grid;gap:14px;">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="login">
        <input type="hidden" name="portal" value="<?= e($portal) ?>">
        <div class="form-group">
          <label for="loginUsername">Username or Email</label>
          <input id="loginUsername" name="username" type="text" class="form-control" placeholder="Enter your <?= e($portal) ?> username" required autocomplete="username">
        </div>
        <div class="form-group">
          <label for="loginPassword">Password</label>
          <input id="loginPassword" name="password" type="password" class="form-control" placeholder="Enter your password" required autocomplete="current-password">
        </div>
        <button type="submit" class="btn btn-gold btn-block" style="margin-top:4px;padding:0.78rem;">
          Enter <?= ucfirst(e($portal)) ?> Dashboard <?= icon('arrowRight', 16) ?>
        </button>
      </form>

      <?php if ($portal === 'customer'): ?>
        <p style="text-align:center;font-size:0.86rem;color:var(--text-muted);margin:1.1rem 0 0;">
          New to Aurelia Grand? <a href="index.php?view=register" style="color:var(--gold-600);font-weight:700;">Create a Guest Account</a>
        </p>
      <?php endif; ?>

      <div class="demo-box">
        <strong>Demo Credentials (click to autofill)</strong>
        <?php foreach ($pm['demos'] as [$du, $dp, $dlabel]): ?>
          <button type="button" class="demo-cred-btn" onclick="fillDemoCreds('<?= e($du) ?>','<?= e($dp) ?>')">
            <span><strong><?= e($dlabel) ?></strong></span>
            <span style="color:var(--text-muted);font-family:monospace;"><?= e($du) ?> / <?= e($dp) ?></span>
          </button>
        <?php endforeach; ?>
      </div>
    </div>
  </main>
</div>

<?php elseif ($view === 'register'): ?>
<div class="auth-page">
  <aside class="auth-aside">
    <div>
      <a href="index.php?view=home" class="brand-mark">
        <?= hotelLogoSvg(46) ?>
        <div class="brand-text">
          <strong><?= e($settings['hotel_name'] ?? 'Aurelia Grand Hotel') ?></strong>
          <small>Private Guest Enrollment</small>
        </div>
      </a>
      <h1>Join the Aurelia Grand Circle</h1>
      <p>Create your personal guest account to reserve luxury suites, enjoy curated room dining, and manage every aspect of your stay online.</p>
      <div class="auth-feature-list">
        <div class="auth-feature"><span><?= icon('star', 14) ?></span> Instant Classic loyalty membership upon sign-up</div>
        <div class="auth-feature"><span><?= icon('calendar', 14) ?></span> Live reservation booking &amp; transparent pricing</div>
        <div class="auth-feature"><span><?= icon('utensils', 14) ?></span> Direct room-service &amp; restaurant ordering</div>
      </div>
    </div>
    <div style="font-size:0.82rem;margin-top:2rem;">
      <a href="index.php?view=login&portal=customer" style="color:var(--gold-400);">← Already have an account? Sign In</a>
    </div>
  </aside>

  <main class="auth-main">
    <div class="auth-card" style="max-width:540px;">
      <div style="text-align:center;margin-bottom:1.25rem;">
        <span class="badge badge-gold">Guest Registration</span>
        <h2 class="serif" style="margin-top:0.5rem;color:var(--navy-900);">Create Your Account</h2>
      </div>
      <form method="post" action="index.php?view=register" class="form-grid">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="register_customer">
        <div class="form-group full">
          <label>Full Name *</label>
          <input name="full_name" class="form-control" required placeholder="e.g. Claire Beaumont">
        </div>
        <div class="form-group">
          <label>Username *</label>
          <input name="username" class="form-control" required placeholder="claire.b">
        </div>
        <div class="form-group">
          <label>Email Address *</label>
          <input name="email" type="email" class="form-control" required placeholder="claire@example.com">
        </div>
        <div class="form-group">
          <label>Phone Number</label>
          <input name="phone" class="form-control" placeholder="+1 (555) 234-5678">
        </div>
        <div class="form-group">
          <label>Nationality</label>
          <input name="nationality" class="form-control" placeholder="e.g. France">
        </div>
        <div class="form-group full">
          <label>Home Address</label>
          <input name="address" class="form-control" placeholder="Street, City, Country">
        </div>
        <div class="form-group">
          <label>Password (min 6 chars) *</label>
          <input name="password" type="password" class="form-control" required minlength="6">
        </div>
        <div class="form-group">
          <label>Confirm Password *</label>
          <input name="confirm_password" type="password" class="form-control" required minlength="6">
        </div>
        <div class="form-group full" style="margin-top:4px;">
          <button type="submit" class="btn btn-gold btn-block" style="padding:0.78rem;">Register &amp; Enter Guest Portal</button>
        </div>
      </form>
      <p style="text-align:center;font-size:0.85rem;color:var(--text-muted);margin:1rem 0 0;">
        Already registered? <a href="index.php?view=login&portal=customer" style="color:var(--gold-600);font-weight:700;">Sign In Here</a>
      </p>
    </div>
  </main>
</div>

<?php
// =============================================================================
// 10. ADMIN DASHBOARD (FULL SYSTEM AUTHORITY — DARK NAVY SIDEBAR SHELL)
// =============================================================================
elseif ($view === 'admin'):
    $adminNav = [
        'Operations' => [
            ['overview',  'Overview',          'dashboard', 0],
            ['rooms',     'Rooms & Suites',    'bed',       0],
            ['bookings',  'Bookings',          'calendar',  0],
            ['customers', 'Customers',         'users',     0],
        ],
        'Restaurant' => [
            ['food',      'Food & Menu',       'utensils',  0],
            ['orders',    'Food Orders',       'bag',       $stats['pending_orders']],
        ],
        'Administration' => [
            ['staff',     'Staff Directory',   'staff',     0],
            ['tasks',     'Staff Tasks',       'tasks',     0],
            ['payments',  'Payments',          'card',      0],
            ['reports',   'Reports & Exports', 'chart',     0],
            ['users',     'User Accounts',     'shield',    0],
            ['settings',  'Settings',          'settings',  0],
        ],
    ];
    $tabTitles = [
        'overview' => 'Executive Overview', 'rooms' => 'Room & Suite Management',
        'bookings' => 'Reservations & Check-In/Out', 'customers' => 'Customer Directory',
        'food' => 'Restaurant Menu Management', 'orders' => 'Food Orders & Kitchen Queue',
        'staff' => 'Staff & Roles Management', 'tasks' => 'Staff Task Assignments',
        'payments' => 'Payments & Billing Ledger', 'reports' => 'Financial Reports & Summaries',
        'users' => 'User Accounts & Access', 'settings' => 'Hotel Settings & Permissions',
    ];
    $activeTab = array_key_exists($tab, $tabTitles) ? $tab : 'overview';
    $initials = strtoupper(substr($user['full_name'], 0, 1) . (strpos($user['full_name'], ' ') !== false ? substr($user['full_name'], strpos($user['full_name'], ' ') + 1, 1) : ''));
?>
<div class="admin-shell">
  <div class="sidebar-backdrop" id="sidebarBackdrop" onclick="toggleSidebar()"></div>
  <aside class="admin-sidebar" id="adminSidebar">
    <div class="sidebar-brand">
      <?= hotelLogoSvg(38) ?>
      <div class="brand-text">
        <strong><?= e($settings['hotel_name'] ?? 'Aurelia Grand') ?></strong>
        <small>Admin Control Center</small>
      </div>
    </div>
    <nav class="sidebar-nav" aria-label="Admin Navigation">
      <?php foreach ($adminNav as $section => $items): ?>
        <div class="nav-section-label"><?= e($section) ?></div>
        <?php foreach ($items as [$slug, $label, $ico, $badgeCount]): ?>
          <a href="index.php?view=admin&tab=<?= e($slug) ?>" class="nav-item <?= $activeTab === $slug ? 'active' : '' ?>">
            <?= icon($ico, 18) ?>
            <span><?= e($label) ?></span>
            <?php if ($badgeCount > 0): ?><span class="nav-pill"><?= (int)$badgeCount ?></span><?php endif; ?>
          </a>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-foot">
      <form method="post" action="index.php">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="logout">
        <button type="submit" class="btn btn-outline btn-block btn-sm" style="background:rgba(255,255,255,0.06);color:#fff;border-color:rgba(201,162,75,0.4);">
          <?= icon('logout', 16) ?> Sign Out
        </button>
      </form>
    </div>
  </aside>

  <div class="admin-main">
    <header class="topbar">
      <div class="topbar-left">
        <button type="button" class="hamburger" onclick="toggleSidebar()" aria-label="Toggle Menu"><?= icon('menu', 20) ?></button>
        <div>
          <h1 class="topbar-title"><?= e($tabTitles[$activeTab]) ?></h1>
        </div>
      </div>
      <div class="topbar-right">
        <span class="badge badge-gold hide-mobile" id="liveClock"><?= date('D, d M · H:i') ?></span>
        <div class="user-chip">
          <div class="avatar"><?= e($initials) ?></div>
          <div class="user-chip-text">
            <strong><?= e($user['full_name']) ?></strong>
            <small>Administrator</small>
          </div>
        </div>
      </div>
    </header>

    <main class="content-area">
      <?php if ($activeTab === 'overview'): ?>
        <!-- KPI Cards -->
        <div class="kpi-grid">
          <div class="kpi-card kpi-featured">
            <div>
              <div class="kpi-label">Total Revenue</div>
              <div class="kpi-value"><?= money($stats['total_revenue'], $settings) ?></div>
              <div class="kpi-meta">Rooms <?= money($stats['room_revenue'], $settings) ?> · Dining <?= money($stats['food_revenue'], $settings) ?></div>
            </div>
            <div class="kpi-icon"><?= icon('dollar', 22) ?></div>
          </div>
          <div class="kpi-card">
            <div>
              <div class="kpi-label">Total Rooms</div>
              <div class="kpi-value"><?= (int)$stats['total_rooms'] ?></div>
              <div class="kpi-meta"><?= (int)$stats['maint_rooms'] ?> under maintenance</div>
            </div>
            <div class="kpi-icon"><?= icon('bed', 22) ?></div>
          </div>
          <div class="kpi-card">
            <div>
              <div class="kpi-label">Available Rooms</div>
              <div class="kpi-value" style="color:var(--success);"><?= (int)$stats['available_rooms'] ?></div>
              <div class="kpi-meta"><?= (int)$stats['booked_rooms'] ?> reserved upcoming</div>
            </div>
            <div class="kpi-icon" style="background:var(--success-bg);color:var(--success);"><?= icon('check', 22) ?></div>
          </div>
          <div class="kpi-card">
            <div>
              <div class="kpi-label">Occupied Rooms</div>
              <div class="kpi-value" style="color:var(--info);"><?= (int)$stats['occupied_rooms'] ?></div>
              <div class="kpi-meta"><?= $stats['total_rooms'] > 0 ? round(($stats['occupied_rooms'] / $stats['total_rooms']) * 100) : 0 ?>% currently in-house</div>
            </div>
            <div class="kpi-icon" style="background:var(--info-bg);color:var(--info);"><?= icon('key', 22) ?></div>
          </div>
          <div class="kpi-card">
            <div>
              <div class="kpi-label">Total Customers</div>
              <div class="kpi-value"><?= (int)$stats['total_customers'] ?></div>
              <div class="kpi-meta">Registered guest profiles</div>
            </div>
            <div class="kpi-icon"><?= icon('users', 22) ?></div>
          </div>
          <div class="kpi-card">
            <div>
              <div class="kpi-label">Total Bookings</div>
              <div class="kpi-value"><?= (int)$stats['total_bookings'] ?></div>
              <div class="kpi-meta">All-time reservations</div>
            </div>
            <div class="kpi-icon"><?= icon('calendar', 22) ?></div>
          </div>
          <div class="kpi-card">
            <div>
              <div class="kpi-label">Food Orders</div>
              <div class="kpi-value"><?= (int)$stats['total_orders'] ?></div>
              <div class="kpi-meta"><?= (int)$stats['pending_orders'] ?> active in kitchen</div>
            </div>
            <div class="kpi-icon"><?= icon('utensils', 22) ?></div>
          </div>
          <div class="kpi-card">
            <div>
              <div class="kpi-label">Active Staff</div>
              <div class="kpi-value"><?= (int)$stats['active_staff'] ?></div>
              <div class="kpi-meta"><?= count($adminData['staff']) ?> total team members</div>
            </div>
            <div class="kpi-icon"><?= icon('staff', 22) ?></div>
          </div>
        </div>

        <!-- Quick Actions -->
        <div class="toolbar no-print">
          <div class="toolbar-group">
            <button type="button" class="btn btn-gold btn-sm" onclick="openBookingModal()"><?= icon('plus', 15) ?> New Booking</button>
            <button type="button" class="btn btn-navy btn-sm" onclick="openRoomModal()"><?= icon('bed', 15) ?> Add Room</button>
            <button type="button" class="btn btn-outline btn-sm" onclick="openFoodModal()"><?= icon('utensils', 15) ?> Add Dish</button>
            <button type="button" class="btn btn-outline btn-sm" onclick="openCustomerModal()"><?= icon('users', 15) ?> Add Customer</button>
          </div>
          <div class="toolbar-group">
            <a href="index.php?view=admin&tab=reports" class="btn btn-outline btn-sm"><?= icon('chart', 15) ?> View Reports</a>
          </div>
        </div>

        <!-- Sales & Revenue Charts -->
        <div class="charts-grid">
          <div class="panel">
            <div class="panel-head">
              <div>
                <div class="panel-title"><?= icon('chart', 18) ?> Sales &amp; Revenue Overview (6 Months)</div>
                <div class="panel-sub">Hover any month bar for detailed room vs. dining revenue</div>
              </div>
              <div class="toolbar-group" style="font-size:0.78rem;">
                <span style="display:inline-flex;align-items:center;gap:5px;"><span class="legend-dot" style="background:#142d52;"></span> Rooms</span>
                <span style="display:inline-flex;align-items:center;gap:5px;"><span class="legend-dot" style="background:#c9a24b;"></span> Dining</span>
              </div>
            </div>
            <div class="panel-body">
              <?= renderRevenueChartSvg($adminData['monthly'], $settings) ?>
            </div>
          </div>

          <div class="panel">
            <div class="panel-head">
              <div>
                <div class="panel-title"><?= icon('bed', 18) ?> Room Status Breakdown</div>
                <div class="panel-sub">Live inventory across all floors</div>
              </div>
            </div>
            <div class="panel-body donut-wrap">
              <?= renderRoomDonutSvg($stats) ?>
              <div class="donut-legend">
                <div class="legend-item"><span><span class="legend-dot" style="background:#0e8a62;display:inline-block;margin-right:6px;"></span>Available</span><strong><?= (int)$stats['available_rooms'] ?></strong></div>
                <div class="legend-item"><span><span class="legend-dot" style="background:#d49415;display:inline-block;margin-right:6px;"></span>Booked</span><strong><?= (int)$stats['booked_rooms'] ?></strong></div>
                <div class="legend-item"><span><span class="legend-dot" style="background:#2563eb;display:inline-block;margin-right:6px;"></span>Occupied</span><strong><?= (int)$stats['occupied_rooms'] ?></strong></div>
                <div class="legend-item"><span><span class="legend-dot" style="background:#c0392b;display:inline-block;margin-right:6px;"></span>Maint.</span><strong><?= (int)$stats['maint_rooms'] ?></strong></div>
              </div>
            </div>
          </div>
        </div>

        <!-- Recent Bookings & Recent Food Orders -->
        <div class="two-col-grid">
          <div class="panel">
            <div class="panel-head">
              <div class="panel-title"><?= icon('calendar', 18) ?> Recent Bookings</div>
              <a href="index.php?view=admin&tab=bookings" class="btn btn-ghost btn-sm">View All →</a>
            </div>
            <div class="table-wrap">
              <table class="data-table" style="min-width:480px;">
                <thead><tr><th>Guest / Code</th><th>Room</th><th>Total</th><th>Status</th></tr></thead>
                <tbody>
                  <?php foreach (array_slice($adminData['bookings'], 0, 5) as $b): ?>
                    <tr>
                      <td><div class="cell-primary"><?= e($b['customer_name']) ?></div><div class="cell-sub"><?= e($b['booking_code']) ?> · <?= e($b['check_in']) ?></div></td>
                      <td>#<?= e($b['room_number']) ?><div class="cell-sub"><?= e($b['room_type']) ?></div></td>
                      <td class="money-cell"><?= money($b['total_amount'], $settings) ?></td>
                      <td><span class="badge <?= statusBadgeClass($b['status']) ?>"><?= e($b['status']) ?></span></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>

          <div class="panel">
            <div class="panel-head">
              <div class="panel-title"><?= icon('bag', 18) ?> Recent Food Orders</div>
              <a href="index.php?view=admin&tab=orders" class="btn btn-ghost btn-sm">View All →</a>
            </div>
            <div class="table-wrap">
              <table class="data-table" style="min-width:480px;">
                <thead><tr><th>Order / Guest</th><th>Type</th><th>Amount</th><th>Status</th></tr></thead>
                <tbody>
                  <?php foreach (array_slice($adminData['orders'], 0, 5) as $o): ?>
                    <tr>
                      <td><div class="cell-primary"><?= e($o['order_code']) ?></div><div class="cell-sub"><?= e($o['customer_name']) ?></div></td>
                      <td><?= e($o['order_type']) ?><?= $o['room_number'] ? ' · #' . e($o['room_number']) : '' ?></td>
                      <td class="money-cell"><?= money($o['total_amount'], $settings) ?></td>
                      <td><span class="badge <?= statusBadgeClass($o['status']) ?>"><?= e($o['status']) ?></span></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

      <?php elseif ($activeTab === 'rooms'): ?>
        <!-- Rooms Management -->
        <div class="toolbar">
          <div class="toolbar-group">
            <div class="search-box">
              <?= icon('search', 16) ?>
              <input type="text" placeholder="Search room number, title, type..." oninput="filterTargets('#roomsContainer .room-item', this.value, 'selectRoomStatus')">
            </div>
            <select id="selectRoomStatus" class="filter-select" onchange="filterTargets('#roomsContainer .room-item', '', 'selectRoomStatus')">
              <option value="">All Statuses</option>
              <option value="Available">Available</option>
              <option value="Booked">Booked</option>
              <option value="Occupied">Occupied</option>
              <option value="Maintenance">Maintenance</option>
            </select>
            <div class="view-toggle">
              <button type="button" class="active" onclick="switchView('roomsGrid','roomsTable',this)" title="Grid view"><?= icon('grid', 16) ?></button>
              <button type="button" onclick="switchView('roomsTable','roomsGrid',this)" title="Table view"><?= icon('list', 16) ?></button>
            </div>
          </div>
          <button type="button" class="btn btn-gold" onclick="openRoomModal()"><?= icon('plus', 16) ?> Add New Room</button>
        </div>

        <div id="roomsContainer">
          <div id="roomsGrid" class="media-grid">
            <?php foreach ($allRooms as $r): ?>
              <article class="media-card room-item" data-search="<?= e(strtolower($r['room_number'] . ' ' . $r['title'] . ' ' . $r['room_type'] . ' ' . $r['amenities'])) ?>" data-status="<?= e($r['status']) ?>">
                <div class="media-thumb">
                  <?= renderRoomImage($r) ?>
                  <span class="media-tag">Room #<?= e($r['room_number']) ?> · Fl <?= (int)$r['floor'] ?></span>
                  <span class="badge <?= statusBadgeClass($r['status']) ?> media-badge"><?= e($r['status']) ?></span>
                </div>
                <div class="media-body">
                  <h3 class="media-title"><?= e($r['title']) ?></h3>
                  <p class="media-desc"><?= e($r['description']) ?></p>
                  <div class="media-meta">
                    <span class="chip"><?= e($r['room_type']) ?></span>
                    <span class="chip"><?= (int)$r['capacity'] ?> Guests</span>
                    <span class="chip"><?= (int)$r['size_sqm'] ?> m²</span>
                  </div>
                  <div class="media-foot">
                    <div class="price-tag"><?= money($r['price_per_night'], $settings) ?><span> / night</span></div>
                    <div class="cell-actions">
                      <button type="button" class="btn btn-outline btn-sm btn-icon" title="Edit" onclick='openRoomModal(<?= e(json_encode($r)) ?>)'><?= icon('edit', 15) ?></button>
                      <form method="post" onsubmit="return confirm('Delete room #<?= e($r['room_number']) ?>?');">
                        <?= csrfField() ?><input type="hidden" name="action" value="delete_room"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm btn-icon" title="Delete"><?= icon('trash', 15) ?></button>
                      </form>
                    </div>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          </div>

          <div id="roomsTable" class="panel" style="display:none;">
            <div class="table-wrap">
              <table class="data-table">
                <thead><tr><th>Room #</th><th>Suite Name</th><th>Type</th><th>Floor</th><th>Capacity</th><th>Rate / Night</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                  <?php foreach ($allRooms as $r): ?>
                    <tr class="room-item" data-search="<?= e(strtolower($r['room_number'] . ' ' . $r['title'] . ' ' . $r['room_type'])) ?>" data-status="<?= e($r['status']) ?>">
                      <td><strong>#<?= e($r['room_number']) ?></strong></td>
                      <td><div class="cell-primary"><?= e($r['title']) ?></div><div class="cell-sub"><?= e($r['amenities']) ?></div></td>
                      <td><?= e($r['room_type']) ?></td>
                      <td>Floor <?= (int)$r['floor'] ?></td>
                      <td><?= (int)$r['capacity'] ?> Guests</td>
                      <td class="money-cell"><?= money($r['price_per_night'], $settings) ?></td>
                      <td>
                        <form method="post" style="display:inline;">
                          <?= csrfField() ?><input type="hidden" name="action" value="update_room_status"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                          <select name="status" class="filter-select" style="padding:4px 8px;font-size:0.78rem;" onchange="this.form.submit()">
                            <?php foreach (['Available','Booked','Occupied','Maintenance'] as $st): ?>
                              <option value="<?= $st ?>" <?= $r['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                            <?php endforeach; ?>
                          </select>
                        </form>
                      </td>
                      <td>
                        <div class="cell-actions">
                          <button type="button" class="btn btn-outline btn-sm btn-icon" onclick='openRoomModal(<?= e(json_encode($r)) ?>)'><?= icon('edit', 14) ?></button>
                          <form method="post" onsubmit="return confirm('Delete room #<?= e($r['room_number']) ?>?');">
                            <?= csrfField() ?><input type="hidden" name="action" value="delete_room"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm btn-icon"><?= icon('trash', 14) ?></button>
                          </form>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

      <?php elseif ($activeTab === 'bookings'): ?>
        <div class="toolbar">
          <div class="toolbar-group">
            <div class="search-box">
              <?= icon('search', 16) ?>
              <input type="text" placeholder="Search booking code, guest, room..." oninput="filterTargets('#bookingsTable tbody tr', this.value, 'selectBookingStatus')">
            </div>
            <select id="selectBookingStatus" class="filter-select" onchange="filterTargets('#bookingsTable tbody tr', '', 'selectBookingStatus')">
              <option value="">All Statuses</option>
              <?php foreach (['Pending','Confirmed','Checked In','Checked Out','Cancelled'] as $st): ?>
                <option value="<?= $st ?>"><?= $st ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="toolbar-group">
            <a href="index.php?export=bookings" class="btn btn-outline btn-sm"><?= icon('download', 15) ?> Export CSV</a>
            <button type="button" class="btn btn-gold" onclick="openBookingModal()"><?= icon('plus', 16) ?> Create Reservation</button>
          </div>
        </div>
        <div class="panel">
          <div class="table-wrap">
            <table class="data-table" id="bookingsTable">
              <thead><tr><th>Code</th><th>Customer</th><th>Suite</th><th>Dates</th><th>Total</th><th>Status</th><th>Payment</th><th>Actions</th></tr></thead>
              <tbody>
                <?php foreach ($adminData['bookings'] as $b): ?>
                  <tr data-search="<?= e(strtolower($b['booking_code'] . ' ' . $b['customer_name'] . ' ' . $b['room_number'] . ' ' . $b['room_title'])) ?>" data-status="<?= e($b['status']) ?>">
                    <td class="nowrap"><strong><?= e($b['booking_code']) ?></strong><div class="cell-sub"><?= (int)$b['nights'] ?> night(s) · <?= (int)$b['guests'] ?> guest</div></td>
                    <td><div class="cell-primary"><?= e($b['customer_name']) ?></div><div class="cell-sub"><?= e($b['customer_phone']) ?></div></td>
                    <td>#<?= e($b['room_number']) ?> <?= e($b['room_type']) ?></td>
                    <td class="nowrap"><?= e($b['check_in']) ?><div class="cell-sub">→ <?= e($b['check_out']) ?></div></td>
                    <td class="money-cell"><?= money($b['total_amount'], $settings) ?></td>
                    <td><span class="badge <?= statusBadgeClass($b['status']) ?>"><?= e($b['status']) ?></span></td>
                    <td><span class="badge <?= statusBadgeClass($b['payment_status']) ?>"><?= e($b['payment_status']) ?></span></td>
                    <td>
                      <div class="cell-actions">
                        <?php if (in_array($b['status'], ['Pending','Confirmed'], true)): ?>
                          <form method="post">
                            <?= csrfField() ?><input type="hidden" name="action" value="update_booking_status"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><input type="hidden" name="status" value="Checked In">
                            <button type="submit" class="btn btn-success btn-sm" title="Check In">Check In</button>
                          </form>
                        <?php elseif ($b['status'] === 'Checked In'): ?>
                          <form method="post">
                            <?= csrfField() ?><input type="hidden" name="action" value="update_booking_status"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><input type="hidden" name="status" value="Checked Out">
                            <button type="submit" class="btn btn-navy btn-sm" title="Check Out">Check Out</button>
                          </form>
                        <?php endif; ?>
                        <button type="button" class="btn btn-outline btn-sm btn-icon" title="Edit" onclick='openEditBookingModal(<?= e(json_encode($b)) ?>)'><?= icon('edit', 14) ?></button>
                        <form method="post" onsubmit="return confirm('Delete booking <?= e($b['booking_code']) ?>?');">
                          <?= csrfField() ?><input type="hidden" name="action" value="delete_booking"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                          <button type="submit" class="btn btn-danger btn-sm btn-icon" title="Delete"><?= icon('trash', 14) ?></button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

      <?php elseif ($activeTab === 'customers'): ?>
        <div class="toolbar">
          <div class="search-box">
            <?= icon('search', 16) ?>
            <input type="text" placeholder="Search customer name, email, phone..." oninput="filterTargets('#customersTable tbody tr', this.value, 'selectTier')">
          </div>
          <div class="toolbar-group">
            <select id="selectTier" class="filter-select" onchange="filterTargets('#customersTable tbody tr', '', 'selectTier')">
              <option value="">All Tiers</option>
              <?php foreach (['Classic','Silver','Gold','Platinum'] as $tr): ?><option value="<?= $tr ?>"><?= $tr ?></option><?php endforeach; ?>
            </select>
            <button type="button" class="btn btn-gold" onclick="openCustomerModal()"><?= icon('plus', 16) ?> Register Customer</button>
          </div>
        </div>
        <div class="panel">
          <div class="table-wrap">
            <table class="data-table" id="customersTable">
              <thead><tr><th>Guest Name</th><th>Contact</th><th>Nationality</th><th>Tier</th><th>Bookings / Orders</th><th>Total Spent</th><th>Actions</th></tr></thead>
              <tbody>
                <?php foreach ($adminData['customers'] as $c): ?>
                  <tr data-search="<?= e(strtolower($c['full_name'] . ' ' . $c['email'] . ' ' . $c['phone'] . ' ' . $c['nationality'])) ?>" data-status="<?= e($c['loyalty_tier']) ?>">
                    <td><div class="cell-primary"><?= e($c['full_name']) ?></div><div class="cell-sub">ID: <?= e($c['id_number'] ?: 'N/A') ?></div></td>
                    <td><?= e($c['email']) ?><div class="cell-sub"><?= e($c['phone']) ?></div></td>
                    <td><?= e($c['nationality'] ?: '—') ?></td>
                    <td><span class="badge <?= statusBadgeClass($c['loyalty_tier']) ?>"><?= e($c['loyalty_tier']) ?></span></td>
                    <td><?= (int)$c['booking_count'] ?> stays · <?= (int)$c['order_count'] ?> orders</td>
                    <td class="money-cell"><?= money($c['total_spent'], $settings) ?></td>
                    <td>
                      <div class="cell-actions">
                        <button type="button" class="btn btn-outline btn-sm" onclick='openHistoryModal(<?= (int)$c['id'] ?>, <?= e(json_encode($c['full_name'])) ?>)'><?= icon('eye', 14) ?> History</button>
                        <button type="button" class="btn btn-outline btn-sm btn-icon" onclick='openCustomerModal(<?= e(json_encode($c)) ?>)'><?= icon('edit', 14) ?></button>
                        <form method="post" onsubmit="return confirm('Delete customer <?= e($c['full_name']) ?> and linked history?');">
                          <?= csrfField() ?><input type="hidden" name="action" value="delete_customer"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                          <button type="submit" class="btn btn-danger btn-sm btn-icon"><?= icon('trash', 14) ?></button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

      <?php elseif ($activeTab === 'food'): ?>
        <!-- Restaurant Sales Strip -->
        <div class="kpi-grid" style="margin-bottom:1.1rem;">
          <?php foreach ($adminData['cat_sales'] as $cs): ?>
            <div class="kpi-card">
              <div>
                <div class="kpi-label"><?= e($cs['category']) ?> Sales</div>
                <div class="kpi-value"><?= money($cs['sales'], $settings) ?></div>
                <div class="kpi-meta"><?= (int)$cs['qty'] ?> dishes sold</div>
              </div>
              <div class="kpi-icon"><?= icon('utensils', 20) ?></div>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="toolbar">
          <div class="toolbar-group">
            <div class="search-box">
              <?= icon('search', 16) ?>
              <input type="text" placeholder="Search dishes, ingredients..." oninput="filterTargets('#foodGrid .food-item', this.value, 'selectFoodCat')">
            </div>
            <select id="selectFoodCat" class="filter-select" onchange="filterTargets('#foodGrid .food-item', '', 'selectFoodCat')">
              <option value="">All Categories</option>
              <?php foreach (['Breakfast','Lunch','Dinner','Drinks'] as $fc): ?><option value="<?= $fc ?>"><?= $fc ?></option><?php endforeach; ?>
            </select>
          </div>
          <button type="button" class="btn btn-gold" onclick="openFoodModal()"><?= icon('plus', 16) ?> Add Food Item</button>
        </div>

        <div id="foodGrid" class="media-grid">
          <?php foreach ($allFood as $f): ?>
            <article class="media-card food-item" data-search="<?= e(strtolower($f['name'] . ' ' . $f['category'] . ' ' . $f['description'])) ?>" data-status="<?= e($f['category']) ?>">
              <div class="media-thumb">
                <?= renderFoodImage($f) ?>
                <span class="media-tag"><?= e($f['category']) ?></span>
                <span class="badge <?= $f['is_available'] ? 'badge-success' : 'badge-danger' ?> media-badge"><?= $f['is_available'] ? 'Available' : 'Sold Out' ?></span>
              </div>
              <div class="media-body">
                <h3 class="media-title"><?= e($f['name']) ?></h3>
                <p class="media-desc"><?= e($f['description']) ?></p>
                <div class="media-meta">
                  <span class="chip"><?= e($f['prep_time']) ?></span>
                  <?php if ((int)$f['calories'] > 0): ?><span class="chip"><?= (int)$f['calories'] ?> kcal</span><?php endif; ?>
                  <?php if ((int)$f['is_featured'] === 1): ?><span class="badge badge-gold">Chef's Pick</span><?php endif; ?>
                </div>
                <div class="media-foot">
                  <div class="price-tag"><?= money($f['price'], $settings) ?></div>
                  <div class="cell-actions">
                    <form method="post">
                      <?= csrfField() ?><input type="hidden" name="action" value="toggle_food_avail"><input type="hidden" name="id" value="<?= (int)$f['id'] ?>"><input type="hidden" name="is_available" value="<?= $f['is_available'] ? '0' : '1' ?>">
                      <button type="submit" class="btn btn-outline btn-sm"><?= $f['is_available'] ? 'Mark Out' : 'Restock' ?></button>
                    </form>
                    <button type="button" class="btn btn-outline btn-sm btn-icon" onclick='openFoodModal(<?= e(json_encode($f)) ?>)'><?= icon('edit', 14) ?></button>
                    <form method="post" onsubmit="return confirm('Remove <?= e($f['name']) ?>?');">
                      <?= csrfField() ?><input type="hidden" name="action" value="delete_food"><input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
                      <button type="submit" class="btn btn-danger btn-sm btn-icon"><?= icon('trash', 14) ?></button>
                    </form>
                  </div>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>

      <?php elseif ($activeTab === 'orders'): ?>
        <div class="toolbar">
          <div class="toolbar-group">
            <div class="search-box">
              <?= icon('search', 16) ?>
              <input type="text" placeholder="Search order code, customer..." oninput="filterTargets('#ordersTable tbody tr', this.value, 'selectOrderStatus')">
            </div>
            <select id="selectOrderStatus" class="filter-select" onchange="filterTargets('#ordersTable tbody tr', '', 'selectOrderStatus')">
              <option value="">All Statuses</option>
              <?php foreach (['Pending','Preparing','Ready','Delivered','Cancelled'] as $st): ?><option value="<?= $st ?>"><?= $st ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="toolbar-group">
            <a href="index.php?export=orders" class="btn btn-outline btn-sm"><?= icon('download', 15) ?> Export CSV</a>
            <button type="button" class="btn btn-gold" onclick="openOrderModal()"><?= icon('plus', 16) ?> New Food Order</button>
          </div>
        </div>
        <div class="panel">
          <div class="table-wrap">
            <table class="data-table" id="ordersTable">
              <thead><tr><th>Order</th><th>Guest / Location</th><th>Dishes</th><th>Total</th><th>Order Status</th><th>Payment</th><th>Actions</th></tr></thead>
              <tbody>
                <?php foreach ($adminData['orders'] as $o):
                  $items = $adminData['order_items'][(int)$o['id']] ?? [];
                  $summary = implode(', ', array_map(fn($it) => $it['quantity'] . '× ' . $it['item_name'], $items));
                ?>
                  <tr data-search="<?= e(strtolower($o['order_code'] . ' ' . $o['customer_name'] . ' ' . $summary)) ?>" data-status="<?= e($o['status']) ?>">
                    <td><strong><?= e($o['order_code']) ?></strong><div class="cell-sub"><?= e(substr($o['created_at'], 0, 16)) ?></div></td>
                    <td><div class="cell-primary"><?= e($o['customer_name']) ?></div><div class="cell-sub"><?= e($o['order_type']) ?><?= $o['room_number'] ? ' · Room #' . e($o['room_number']) : '' ?></div></td>
                    <td style="max-width:260px;"><div style="font-size:0.83rem;"><?= e($summary ?: '—') ?></div><?php if ($o['notes']): ?><div class="cell-sub">Note: <?= e($o['notes']) ?></div><?php endif; ?></td>
                    <td class="money-cell"><?= money($o['total_amount'], $settings) ?></td>
                    <td>
                      <form method="post">
                        <?= csrfField() ?><input type="hidden" name="action" value="update_order_status"><input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
                        <select name="status" class="filter-select" style="padding:4px 8px;font-size:0.78rem;" onchange="this.form.submit()">
                          <?php foreach (['Pending','Preparing','Ready','Delivered','Cancelled'] as $st): ?>
                            <option value="<?= $st ?>" <?= $o['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                          <?php endforeach; ?>
                        </select>
                      </form>
                    </td>
                    <td>
                      <form method="post">
                        <?= csrfField() ?><input type="hidden" name="action" value="update_order_status"><input type="hidden" name="id" value="<?= (int)$o['id'] ?>"><input type="hidden" name="status" value="<?= e($o['status']) ?>">
                        <select name="payment_status" class="filter-select" style="padding:4px 8px;font-size:0.78rem;" onchange="this.form.submit()">
                          <?php foreach (['Unpaid','Paid','Refunded'] as $ps): ?>
                            <option value="<?= $ps ?>" <?= $o['payment_status'] === $ps ? 'selected' : '' ?>><?= $ps ?></option>
                          <?php endforeach; ?>
                        </select>
                      </form>
                    </td>
                    <td>
                      <form method="post" onsubmit="return confirm('Delete order <?= e($o['order_code']) ?>?');">
                        <?= csrfField() ?><input type="hidden" name="action" value="delete_order"><input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm btn-icon"><?= icon('trash', 14) ?></button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

      <?php elseif ($activeTab === 'staff'): ?>
        <div class="toolbar">
          <div class="search-box">
            <?= icon('search', 16) ?>
            <input type="text" placeholder="Search staff name, role, dept..." oninput="filterTargets('#staffTable tbody tr', this.value, 'selectStaffStatus')">
          </div>
          <div class="toolbar-group">
            <select id="selectStaffStatus" class="filter-select" onchange="filterTargets('#staffTable tbody tr', '', 'selectStaffStatus')">
              <option value="">All Status</option><option value="Active">Active</option><option value="On Leave">On Leave</option><option value="Inactive">Inactive</option>
            </select>
            <button type="button" class="btn btn-gold" onclick="openStaffModal()"><?= icon('plus', 16) ?> Add Employee</button>
          </div>
        </div>
        <div class="panel">
          <div class="table-wrap">
            <table class="data-table" id="staffTable">
              <thead><tr><th>Employee</th><th>Role / Dept</th><th>Login Account</th><th>Shift</th><th>Monthly Salary</th><th>Status</th><th>Actions</th></tr></thead>
              <tbody>
                <?php foreach ($adminData['staff'] as $s): ?>
                  <tr data-search="<?= e(strtolower($s['full_name'] . ' ' . $s['role_title'] . ' ' . $s['department'] . ' ' . $s['employee_code'])) ?>" data-status="<?= e($s['status']) ?>">
                    <td><div class="cell-primary"><?= e($s['full_name']) ?></div><div class="cell-sub"><?= e($s['employee_code']) ?> · <?= e($s['email']) ?></div></td>
                    <td><div class="cell-primary"><?= e($s['role_title']) ?></div><div class="cell-sub"><?= e($s['department']) ?></div></td>
                    <td><?= $s['username'] ? '<span class="badge badge-info">' . e($s['username']) . '</span>' : '<span class="cell-sub">No login</span>' ?></td>
                    <td><?= e($s['shift']) ?></td>
                    <td class="money-cell"><?= money($s['salary'], $settings) ?></td>
                    <td><span class="badge <?= statusBadgeClass($s['status']) ?>"><?= e($s['status']) ?></span></td>
                    <td>
                      <div class="cell-actions">
                        <button type="button" class="btn btn-outline btn-sm btn-icon" onclick='openStaffModal(<?= e(json_encode($s)) ?>)'><?= icon('edit', 14) ?></button>
                        <form method="post" onsubmit="return confirm('Remove employee <?= e($s['full_name']) ?>?');">
                          <?= csrfField() ?><input type="hidden" name="action" value="delete_staff"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                          <button type="submit" class="btn btn-danger btn-sm btn-icon"><?= icon('trash', 14) ?></button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

      <?php elseif ($activeTab === 'tasks'): ?>
        <div class="toolbar">
          <div class="search-box">
            <?= icon('search', 16) ?>
            <input type="text" placeholder="Search task, assignee, category..." oninput="filterTargets('#tasksTable tbody tr', this.value, 'selectTaskStatus')">
          </div>
          <div class="toolbar-group">
            <select id="selectTaskStatus" class="filter-select" onchange="filterTargets('#tasksTable tbody tr', '', 'selectTaskStatus')">
              <option value="">All Status</option><option value="Pending">Pending</option><option value="In Progress">In Progress</option><option value="Completed">Completed</option>
            </select>
            <button type="button" class="btn btn-gold" onclick="openTaskModal()"><?= icon('plus', 16) ?> Assign Task</button>
          </div>
        </div>
        <div class="panel">
          <div class="table-wrap">
            <table class="data-table" id="tasksTable">
              <thead><tr><th>Task</th><th>Assigned To</th><th>Category</th><th>Priority</th><th>Due Date</th><th>Status</th><th>Actions</th></tr></thead>
              <tbody>
                <?php foreach ($adminData['tasks'] as $t): ?>
                  <tr data-search="<?= e(strtolower($t['title'] . ' ' . ($t['staff_name'] ?? '') . ' ' . $t['category'])) ?>" data-status="<?= e($t['status']) ?>">
                    <td><div class="cell-primary"><?= e($t['title']) ?></div><div class="cell-sub"><?= e($t['notes']) ?></div></td>
                    <td><?= e($t['staff_name'] ?: 'All Staff') ?></td>
                    <td><?= e($t['category']) ?></td>
                    <td><span class="badge <?= statusBadgeClass($t['priority']) ?>"><?= e($t['priority']) ?></span></td>
                    <td><?= e($t['due_date'] ?: '—') ?></td>
                    <td>
                      <form method="post">
                        <?= csrfField() ?><input type="hidden" name="action" value="update_task_status"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                        <select name="status" class="filter-select" style="padding:4px 8px;font-size:0.78rem;" onchange="this.form.submit()">
                          <?php foreach (['Pending','In Progress','Completed'] as $st): ?><option value="<?= $st ?>" <?= $t['status'] === $st ? 'selected' : '' ?>><?= $st ?></option><?php endforeach; ?>
                        </select>
                      </form>
                    </td>
                    <td>
                      <div class="cell-actions">
                        <button type="button" class="btn btn-outline btn-sm btn-icon" onclick='openTaskModal(<?= e(json_encode($t)) ?>)'><?= icon('edit', 14) ?></button>
                        <form method="post" onsubmit="return confirm('Delete this task?');">
                          <?= csrfField() ?><input type="hidden" name="action" value="delete_task"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                          <button type="submit" class="btn btn-danger btn-sm btn-icon"><?= icon('trash', 14) ?></button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

      <?php elseif ($activeTab === 'payments'): ?>
        <div class="kpi-grid">
          <div class="kpi-card kpi-featured">
            <div><div class="kpi-label">Total Collected</div><div class="kpi-value"><?= money($stats['total_revenue'], $settings) ?></div></div>
            <div class="kpi-icon"><?= icon('dollar', 22) ?></div>
          </div>
          <div class="kpi-card">
            <div><div class="kpi-label">Room Bookings</div><div class="kpi-value"><?= money($stats['room_revenue'], $settings) ?></div></div>
            <div class="kpi-icon"><?= icon('bed', 22) ?></div>
          </div>
          <div class="kpi-card">
            <div><div class="kpi-label">Restaurant Dining</div><div class="kpi-value"><?= money($stats['food_revenue'], $settings) ?></div></div>
            <div class="kpi-icon"><?= icon('utensils', 22) ?></div>
          </div>
        </div>
        <div class="toolbar">
          <div class="search-box">
            <?= icon('search', 16) ?>
            <input type="text" placeholder="Search payment code, guest, ref..." oninput="filterTargets('#paymentsTable tbody tr', this.value)">
          </div>
          <div class="toolbar-group">
            <a href="index.php?export=payments" class="btn btn-outline btn-sm"><?= icon('download', 15) ?> Export CSV</a>
            <button type="button" class="btn btn-gold" onclick="openModal('paymentModal')"><?= icon('plus', 16) ?> Record Payment</button>
          </div>
        </div>
        <div class="panel">
          <div class="table-wrap">
            <table class="data-table" id="paymentsTable">
              <thead><tr><th>Code</th><th>Customer</th><th>Category</th><th>Reference</th><th>Method</th><th>Amount</th><th>Status</th><th>Actions</th></tr></thead>
              <tbody>
                <?php foreach ($adminData['payments'] as $p): ?>
                  <tr data-search="<?= e(strtolower($p['payment_code'] . ' ' . $p['customer_name'] . ' ' . $p['reference_code'] . ' ' . $p['method'])) ?>">
                    <td><strong><?= e($p['payment_code']) ?></strong><div class="cell-sub"><?= e(substr($p['paid_at'], 0, 16)) ?></div></td>
                    <td><?= e($p['customer_name']) ?></td>
                    <td><?= e($p['payment_for']) ?></td>
                    <td><?= e($p['reference_code'] ?: '—') ?></td>
                    <td><?= e($p['method']) ?></td>
                    <td class="money-cell"><?= money($p['amount'], $settings) ?></td>
                    <td>
                      <form method="post">
                        <?= csrfField() ?><input type="hidden" name="action" value="update_payment_status"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                        <select name="status" class="filter-select" style="padding:4px 8px;font-size:0.78rem;" onchange="this.form.submit()">
                          <?php foreach (['Paid','Pending','Refunded'] as $ps): ?><option value="<?= $ps ?>" <?= $p['status'] === $ps ? 'selected' : '' ?>><?= $ps ?></option><?php endforeach; ?>
                        </select>
                      </form>
                    </td>
                    <td>
                      <form method="post" onsubmit="return confirm('Remove payment record?');">
                        <?= csrfField() ?><input type="hidden" name="action" value="delete_payment"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm btn-icon"><?= icon('trash', 14) ?></button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

      <?php elseif ($activeTab === 'reports'): ?>
        <div class="toolbar no-print">
          <div>
            <h2 class="serif" style="color:var(--navy-900);">Executive Performance Summary</h2>
            <div class="cell-sub">Live snapshot generated <?= date('F j, Y · H:i') ?> UTC</div>
          </div>
          <div class="toolbar-group">
            <a href="index.php?export=bookings" class="btn btn-outline btn-sm"><?= icon('download', 15) ?> Bookings CSV</a>
            <a href="index.php?export=orders" class="btn btn-outline btn-sm"><?= icon('download', 15) ?> Orders CSV</a>
            <a href="index.php?export=payments" class="btn btn-outline btn-sm"><?= icon('download', 15) ?> Payments CSV</a>
            <button type="button" class="btn btn-navy btn-sm" onclick="window.print()"><?= icon('print', 15) ?> Print Report</button>
          </div>
        </div>

        <div class="charts-grid">
          <div class="panel">
            <div class="panel-head"><div class="panel-title">6-Month Revenue Breakdown</div></div>
            <div class="panel-body"><?= renderRevenueChartSvg($adminData['monthly'], $settings) ?></div>
          </div>
          <div class="panel">
            <div class="panel-head"><div class="panel-title">Restaurant Sales by Category</div></div>
            <div class="panel-body">
              <?php
              $maxCat = max(1, ...array_map(fn($c) => (float)$c['sales'], $adminData['cat_sales']));
              foreach ($adminData['cat_sales'] as $cs):
                  $pct = round(((float)$cs['sales'] / $maxCat) * 100);
              ?>
                <div class="bar-row">
                  <div class="bar-row-top"><span><?= e($cs['category']) ?> (<?= (int)$cs['qty'] ?> sold)</span><span><?= money($cs['sales'], $settings) ?></span></div>
                  <div class="bar-track"><div class="bar-fill" style="width:<?= $pct ?>%;"></div></div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <div class="two-col-grid">
          <div class="panel">
            <div class="panel-head"><div class="panel-title">Top Selling Dishes</div></div>
            <div class="table-wrap">
              <table class="data-table" style="min-width:400px;">
                <thead><tr><th>Dish Name</th><th>Units Sold</th><th>Revenue</th></tr></thead>
                <tbody>
                  <?php foreach ($adminData['top_dishes'] as $td): ?>
                    <tr><td class="cell-primary"><?= e($td['item_name']) ?></td><td><?= (int)$td['qty'] ?></td><td class="money-cell"><?= money($td['rev'], $settings) ?></td></tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
          <div class="panel">
            <div class="panel-head"><div class="panel-title">Collections by Payment Method</div></div>
            <div class="table-wrap">
              <table class="data-table" style="min-width:400px;">
                <thead><tr><th>Method</th><th>Transactions</th><th>Total</th></tr></thead>
                <tbody>
                  <?php foreach ($adminData['pay_methods'] as $pm): ?>
                    <tr><td class="cell-primary"><?= e($pm['method']) ?></td><td><?= (int)$pm['cnt'] ?></td><td class="money-cell"><?= money($pm['total'], $settings) ?></td></tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

      <?php elseif ($activeTab === 'users'): ?>
        <div class="toolbar">
          <div class="search-box">
            <?= icon('search', 16) ?>
            <input type="text" placeholder="Search username, email, role..." oninput="filterTargets('#usersTable tbody tr', this.value, 'selectUserRole')">
          </div>
          <div class="toolbar-group">
            <select id="selectUserRole" class="filter-select" onchange="filterTargets('#usersTable tbody tr', '', 'selectUserRole')">
              <option value="">All Roles</option><option value="admin">Admin</option><option value="staff">Staff</option><option value="customer">Customer</option>
            </select>
            <button type="button" class="btn btn-gold" onclick="openUserModal()"><?= icon('plus', 16) ?> Create User Account</button>
          </div>
        </div>
        <div class="panel">
          <div class="table-wrap">
            <table class="data-table" id="usersTable">
              <thead><tr><th>Account</th><th>Email</th><th>Role</th><th>Status</th><th>Last Login</th><th>Actions</th></tr></thead>
              <tbody>
                <?php foreach ($adminData['users'] as $uRow): ?>
                  <tr data-search="<?= e(strtolower($uRow['username'] . ' ' . $uRow['full_name'] . ' ' . $uRow['email'])) ?>" data-status="<?= e($uRow['role']) ?>">
                    <td><div class="cell-primary"><?= e($uRow['full_name']) ?></div><div class="cell-sub">@<?= e($uRow['username']) ?></div></td>
                    <td><?= e($uRow['email']) ?></td>
                    <td><span class="badge <?= $uRow['role'] === 'admin' ? 'badge-gold' : ($uRow['role'] === 'staff' ? 'badge-info' : 'badge-neutral') ?>"><?= ucfirst(e($uRow['role'])) ?></span></td>
                    <td><span class="badge <?= statusBadgeClass($uRow['status']) ?>"><?= ucfirst(e($uRow['status'])) ?></span></td>
                    <td><?= e($uRow['last_login'] ?: 'Never') ?></td>
                    <td>
                      <div class="cell-actions">
                        <button type="button" class="btn btn-outline btn-sm btn-icon" onclick='openUserModal(<?= e(json_encode($uRow)) ?>)'><?= icon('edit', 14) ?></button>
                        <?php if ((int)$uRow['id'] !== (int)$user['id']): ?>
                          <form method="post" onsubmit="return confirm('Delete user @<?= e($uRow['username']) ?>?');">
                            <?= csrfField() ?><input type="hidden" name="action" value="delete_user"><input type="hidden" name="id" value="<?= (int)$uRow['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm btn-icon"><?= icon('trash', 14) ?></button>
                          </form>
                        <?php endif; ?>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

      <?php elseif ($activeTab === 'settings'): ?>
        <form method="post" class="panel">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="save_settings">
          <div class="panel-head">
            <div><div class="panel-title"><?= icon('settings', 18) ?> Property Configuration &amp; Role Permissions</div><div class="panel-sub">Changes apply immediately across Admin, Staff, and Customer portals</div></div>
            <button type="submit" class="btn btn-gold">Save Settings</button>
          </div>
          <div class="panel-body">
            <div class="form-grid">
              <div class="form-group"><label>Hotel Name</label><input name="hotel_name" class="form-control" value="<?= e($settings['hotel_name'] ?? '') ?>"></div>
              <div class="form-group"><label>Brand Tagline</label><input name="hotel_tagline" class="form-control" value="<?= e($settings['hotel_tagline'] ?? '') ?>"></div>
              <div class="form-group"><label>Contact Email</label><input name="hotel_email" type="email" class="form-control" value="<?= e($settings['hotel_email'] ?? '') ?>"></div>
              <div class="form-group"><label>Contact Phone</label><input name="hotel_phone" class="form-control" value="<?= e($settings['hotel_phone'] ?? '') ?>"></div>
              <div class="form-group full"><label>Property Address</label><input name="hotel_address" class="form-control" value="<?= e($settings['hotel_address'] ?? '') ?>"></div>
              <div class="form-group"><label>Currency Symbol</label><input name="currency_symbol" class="form-control" value="<?= e($settings['currency_symbol'] ?? '$') ?>"></div>
              <div class="form-group"><label>Booking Tax Rate (%)</label><input name="tax_rate" type="number" step="0.5" min="0" max="50" class="form-control" value="<?= e($settings['tax_rate'] ?? '10') ?>"></div>
              <div class="form-group"><label>Standard Check-In Time</label><input name="check_in_time" type="time" class="form-control" value="<?= e($settings['check_in_time'] ?? '15:00') ?>"></div>
              <div class="form-group"><label>Standard Check-Out Time</label><input name="check_out_time" type="time" class="form-control" value="<?= e($settings['check_out_time'] ?? '11:00') ?>"></div>
            </div>
            <hr style="border:0;border-top:1px solid var(--border);margin:1.5rem 0;">
            <h3 class="serif" style="color:var(--navy-900);margin-bottom:0.85rem;">Role Permissions &amp; Access Controls</h3>
            <div style="display:grid;gap:12px;">
              <label class="form-check"><input type="checkbox" name="staff_can_rooms" value="1" <?= ($settings['staff_can_rooms'] ?? '1') === '1' ? 'checked' : '' ?>> Allow Staff to update room housekeeping &amp; availability status</label>
              <label class="form-check"><input type="checkbox" name="staff_can_book" value="1" <?= ($settings['staff_can_book'] ?? '1') === '1' ? 'checked' : '' ?>> Allow Staff to create walk-in room reservations</label>
              <label class="form-check"><input type="checkbox" name="staff_can_orders" value="1" <?= ($settings['staff_can_orders'] ?? '1') === '1' ? 'checked' : '' ?>> Allow Staff to create &amp; manage restaurant food orders</label>
              <label class="form-check"><input type="checkbox" name="allow_guest_reg" value="1" <?= ($settings['allow_guest_reg'] ?? '1') === '1' ? 'checked' : '' ?>> Allow new customers to self-register online</label>
            </div>
          </div>
        </form>
      <?php endif; ?>
    </main>
  </div>
</div>
<?php
// =============================================================================
// 11. STAFF OPERATIONS DASHBOARD (DISTINCT HORIZONTAL TOP OPERATIONS LAYOUT)
// =============================================================================
elseif ($view === 'staff'):
    $staffTabs = [
        ['overview', 'Shift Overview',  'dashboard'],
        ['rooms',    'Room Board',      'bed'],
        ['bookings', 'Check-In / Out',  'calendar'],
        ['orders',   'Restaurant Queue','bag'],
        ['menu',     'Kitchen Menu',    'utensils'],
        ['tasks',    'My Tasks',        'tasks'],
        ['profile',  'My Profile',      'user'],
    ];
    $activeTab = in_array($tab, array_column($staffTabs, 0), true) ? $tab : 'overview';
    $staffProfile = $staffData['profile'];
    $roleTitle = $staffProfile['role_title'] ?? 'Hotel Staff';
    $deptName  = $staffProfile['department'] ?? 'Operations';
?>
<div class="staff-shell">
  <header class="staff-header">
    <div class="staff-header-top">
      <div class="brand-mark">
        <?= hotelLogoSvg(38) ?>
        <div class="brand-text">
          <strong><?= e($settings['hotel_name'] ?? 'Aurelia Grand Hotel') ?></strong>
          <small>Staff Operations · <?= e($deptName) ?></small>
        </div>
      </div>
      <div class="toolbar-group">
        <span class="badge badge-gold hide-mobile"><?= e($roleTitle) ?></span>
        <div class="user-chip" style="background:rgba(255,255,255,0.1);border-color:rgba(201,162,75,0.35);">
          <div class="avatar"><?= e(strtoupper(substr($user['full_name'], 0, 1))) ?></div>
          <div class="user-chip-text">
            <strong style="color:#fff;"><?= e($user['full_name']) ?></strong>
            <small style="color:var(--gold-400);"><?= e($staffProfile['shift'] ?? 'On Duty') ?> Shift</small>
          </div>
        </div>
        <form method="post" action="index.php">
          <?= csrfField() ?><input type="hidden" name="action" value="logout">
          <button type="submit" class="btn btn-outline btn-sm" style="background:transparent;color:#fff;border-color:rgba(255,255,255,0.3);"><?= icon('logout', 15) ?> <span class="hide-mobile">Sign Out</span></button>
        </form>
      </div>
    </div>
    <nav class="staff-nav" aria-label="Staff Navigation">
      <?php foreach ($staffTabs as [$slug, $label, $ico]): ?>
        <a href="index.php?view=staff&tab=<?= e($slug) ?>" class="staff-tab <?= $activeTab === $slug ? 'active' : '' ?>">
          <?= icon($ico, 16) ?> <?= e($label) ?>
        </a>
      <?php endforeach; ?>
    </nav>
  </header>

  <main class="staff-body">
    <?php if ($activeTab === 'overview'): ?>
      <div class="kpi-grid">
        <div class="kpi-card">
          <div><div class="kpi-label">Available Rooms</div><div class="kpi-value" style="color:var(--success);"><?= (int)$stats['available_rooms'] ?></div><div class="kpi-meta">Ready for arrival</div></div>
          <div class="kpi-icon" style="background:var(--success-bg);color:var(--success);"><?= icon('bed', 22) ?></div>
        </div>
        <div class="kpi-card">
          <div><div class="kpi-label">Upcoming Arrivals</div><div class="kpi-value" style="color:var(--warning);"><?= (int)$staffData['today_checkins'] ?></div><div class="kpi-meta">Confirmed &amp; pending</div></div>
          <div class="kpi-icon" style="background:var(--warning-bg);color:var(--warning);"><?= icon('calendar', 22) ?></div>
        </div>
        <div class="kpi-card">
          <div><div class="kpi-label">Active Orders</div><div class="kpi-value" style="color:var(--info);"><?= (int)$staffData['pending_orders'] ?></div><div class="kpi-meta">In kitchen / ready</div></div>
          <div class="kpi-icon" style="background:var(--info-bg);color:var(--info);"><?= icon('utensils', 22) ?></div>
        </div>
        <div class="kpi-card kpi-featured">
          <div><div class="kpi-label">Open Tasks</div><div class="kpi-value"><?= (int)$staffData['open_tasks'] ?></div><div class="kpi-meta">Assigned for shift</div></div>
          <div class="kpi-icon"><?= icon('tasks', 22) ?></div>
        </div>
      </div>

      <div class="panel" style="margin-bottom:1.35rem;">
        <div class="panel-head">
          <div><div class="panel-title"><?= icon('bed', 18) ?> Live Room Availability Board</div><div class="panel-sub">Quick floor status overview for front desk &amp; housekeeping</div></div>
          <a href="index.php?view=staff&tab=rooms" class="btn btn-outline btn-sm">Manage Statuses →</a>
        </div>
        <div class="panel-body">
          <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(175px,1fr));gap:12px;">
            <?php foreach ($allRooms as $r): ?>
              <div class="room-status-tile st-<?= e($r['status']) ?>">
                <div style="display:flex;justify-content:space-between;align-items:center;">
                  <strong class="serif" style="font-size:1.15rem;">#<?= e($r['room_number']) ?></strong>
                  <span class="badge <?= statusBadgeClass($r['status']) ?>"><?= e($r['status']) ?></span>
                </div>
                <div style="font-size:0.8rem;font-weight:600;color:var(--navy-800);margin-top:6px;"><?= e($r['room_type']) ?></div>
                <div class="cell-sub">Floor <?= (int)$r['floor'] ?> · Up to <?= (int)$r['capacity'] ?> guests</div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div class="two-col-grid">
        <div class="panel">
          <div class="panel-head"><div class="panel-title"><?= icon('calendar', 18) ?> Front-Desk Queue</div><a href="index.php?view=staff&tab=bookings" class="btn btn-ghost btn-sm">All →</a></div>
          <div class="table-wrap">
            <table class="data-table" style="min-width:460px;">
              <thead><tr><th>Guest</th><th>Room</th><th>Status</th><th>Action</th></tr></thead>
              <tbody>
                <?php foreach (array_slice($staffData['bookings'], 0, 5) as $b): ?>
                  <tr>
                    <td><div class="cell-primary"><?= e($b['customer_name']) ?></div><div class="cell-sub"><?= e($b['booking_code']) ?> · <?= e($b['check_in']) ?></div></td>
                    <td>#<?= e($b['room_number']) ?></td>
                    <td><span class="badge <?= statusBadgeClass($b['status']) ?>"><?= e($b['status']) ?></span></td>
                    <td>
                      <?php if (in_array($b['status'], ['Pending','Confirmed'], true)): ?>
                        <form method="post"><?= csrfField() ?><input type="hidden" name="action" value="update_booking_status"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><input type="hidden" name="status" value="Checked In"><button class="btn btn-success btn-sm">Check In</button></form>
                      <?php elseif ($b['status'] === 'Checked In'): ?>
                        <form method="post"><?= csrfField() ?><input type="hidden" name="action" value="update_booking_status"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><input type="hidden" name="status" value="Checked Out"><button class="btn btn-navy btn-sm">Check Out</button></form>
                      <?php else: ?><span class="cell-sub">—</span><?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
        <div class="panel">
          <div class="panel-head"><div class="panel-title"><?= icon('tasks', 18) ?> Assigned Shift Tasks</div><a href="index.php?view=staff&tab=tasks" class="btn btn-ghost btn-sm">All →</a></div>
          <div class="panel-body" style="display:grid;gap:10px;">
            <?php foreach (array_slice($staffData['tasks'], 0, 4) as $t): ?>
              <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 12px;border:1px solid var(--border);border-radius:10px;background:var(--bg-soft);">
                <div>
                  <div class="cell-primary"><?= e($t['title']) ?></div>
                  <div class="cell-sub"><?= e($t['category']) ?> · Due <?= e($t['due_date'] ?: 'Today') ?></div>
                </div>
                <span class="badge <?= statusBadgeClass($t['priority']) ?>"><?= e($t['priority']) ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

    <?php elseif ($activeTab === 'rooms'): ?>
      <div class="toolbar">
        <div class="search-box"><?= icon('search', 16) ?><input type="text" placeholder="Search room number or type..." oninput="filterTargets('#staffRooms .room-item', this.value, 'stRoomFilter')"></div>
        <select id="stRoomFilter" class="filter-select" onchange="filterTargets('#staffRooms .room-item', '', 'stRoomFilter')">
          <option value="">All Statuses</option><option value="Available">Available</option><option value="Booked">Booked</option><option value="Occupied">Occupied</option><option value="Maintenance">Maintenance</option>
        </select>
      </div>
      <div id="staffRooms" class="media-grid">
        <?php foreach ($allRooms as $r): ?>
          <article class="media-card room-item" data-search="<?= e(strtolower($r['room_number'] . ' ' . $r['title'] . ' ' . $r['room_type'])) ?>" data-status="<?= e($r['status']) ?>">
            <div class="media-thumb">
              <?= renderRoomImage($r) ?>
              <span class="media-tag">Room #<?= e($r['room_number']) ?></span>
              <span class="badge <?= statusBadgeClass($r['status']) ?> media-badge"><?= e($r['status']) ?></span>
            </div>
            <div class="media-body">
              <h3 class="media-title"><?= e($r['title']) ?></h3>
              <div class="media-meta" style="margin-top:6px;">
                <span class="chip">Floor <?= (int)$r['floor'] ?></span>
                <span class="chip"><?= (int)$r['capacity'] ?> Guests</span>
                <span class="chip"><?= e($r['room_type']) ?></span>
              </div>
              <?php if (($settings['staff_can_rooms'] ?? '1') === '1'): ?>
                <form method="post" style="margin-top:auto;display:flex;gap:8px;align-items:center;">
                  <?= csrfField() ?><input type="hidden" name="action" value="update_room_status"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <select name="status" class="form-control" style="padding:0.44rem 0.65rem;">
                    <?php foreach (['Available','Booked','Occupied','Maintenance'] as $st): ?>
                      <option value="<?= $st ?>" <?= $r['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit" class="btn btn-navy btn-sm">Update</button>
                </form>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>

    <?php elseif ($activeTab === 'bookings'): ?>
      <div class="toolbar">
        <div class="search-box"><?= icon('search', 16) ?><input type="text" placeholder="Search booking code, guest, room..." oninput="filterTargets('#stBookings tbody tr', this.value, 'stBookStat')"></div>
        <div class="toolbar-group">
          <select id="stBookStat" class="filter-select" onchange="filterTargets('#stBookings tbody tr', '', 'stBookStat')">
            <option value="">All Statuses</option><option value="Pending">Pending</option><option value="Confirmed">Confirmed</option><option value="Checked In">Checked In</option><option value="Checked Out">Checked Out</option><option value="Cancelled">Cancelled</option>
          </select>
          <?php if (($settings['staff_can_book'] ?? '1') === '1'): ?>
            <button type="button" class="btn btn-gold" onclick="openBookingModal()"><?= icon('plus', 15) ?> Walk-In Reservation</button>
          <?php endif; ?>
        </div>
      </div>
      <div class="panel">
        <div class="table-wrap">
          <table class="data-table" id="stBookings">
            <thead><tr><th>Reservation</th><th>Guest</th><th>Room</th><th>Dates</th><th>Status</th><th>Front-Desk Action</th></tr></thead>
            <tbody>
              <?php foreach ($staffData['bookings'] as $b): ?>
                <tr data-search="<?= e(strtolower($b['booking_code'] . ' ' . $b['customer_name'] . ' ' . $b['room_number'])) ?>" data-status="<?= e($b['status']) ?>">
                  <td><strong><?= e($b['booking_code']) ?></strong><div class="cell-sub"><?= (int)$b['nights'] ?> night(s)</div></td>
                  <td><div class="cell-primary"><?= e($b['customer_name']) ?></div><div class="cell-sub"><?= e($b['customer_phone']) ?></div></td>
                  <td>#<?= e($b['room_number']) ?> · <?= e($b['room_type']) ?></td>
                  <td class="nowrap"><?= e($b['check_in']) ?><div class="cell-sub">→ <?= e($b['check_out']) ?></div></td>
                  <td><span class="badge <?= statusBadgeClass($b['status']) ?>"><?= e($b['status']) ?></span></td>
                  <td>
                    <div class="cell-actions">
                      <?php if ($b['status'] === 'Pending'): ?>
                        <form method="post"><?= csrfField() ?><input type="hidden" name="action" value="update_booking_status"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><input type="hidden" name="status" value="Confirmed"><button class="btn btn-outline btn-sm">Confirm</button></form>
                      <?php endif; ?>
                      <?php if (in_array($b['status'], ['Pending','Confirmed'], true)): ?>
                        <form method="post"><?= csrfField() ?><input type="hidden" name="action" value="update_booking_status"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><input type="hidden" name="status" value="Checked In"><button class="btn btn-success btn-sm">Check In</button></form>
                      <?php elseif ($b['status'] === 'Checked In'): ?>
                        <form method="post"><?= csrfField() ?><input type="hidden" name="action" value="update_booking_status"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><input type="hidden" name="status" value="Checked Out"><button class="btn btn-navy btn-sm">Check Out</button></form>
                      <?php else: ?><span class="cell-sub">Completed</span><?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    <?php elseif ($activeTab === 'orders'): ?>
      <div class="toolbar">
        <div class="search-box"><?= icon('search', 16) ?><input type="text" placeholder="Search order, guest, dish..." oninput="filterTargets('#stOrders tbody tr', this.value, 'stOrdStat')"></div>
        <div class="toolbar-group">
          <select id="stOrdStat" class="filter-select" onchange="filterTargets('#stOrders tbody tr', '', 'stOrdStat')">
            <option value="">All Statuses</option><option value="Pending">Pending</option><option value="Preparing">Preparing</option><option value="Ready">Ready</option><option value="Delivered">Delivered</option><option value="Cancelled">Cancelled</option>
          </select>
          <?php if (($settings['staff_can_orders'] ?? '1') === '1'): ?>
            <button type="button" class="btn btn-gold" onclick="openOrderModal()"><?= icon('plus', 15) ?> Create Order</button>
          <?php endif; ?>
        </div>
      </div>
      <div class="panel">
        <div class="table-wrap">
          <table class="data-table" id="stOrders">
            <thead><tr><th>Order</th><th>Guest / Room</th><th>Items</th><th>Notes</th><th>Status</th><th>Update Status</th></tr></thead>
            <tbody>
              <?php foreach ($staffData['orders'] as $o):
                $items = $staffData['order_items'][(int)$o['id']] ?? [];
                $summary = implode(', ', array_map(fn($it) => $it['quantity'] . '× ' . $it['item_name'], $items));
              ?>
                <tr data-search="<?= e(strtolower($o['order_code'] . ' ' . $o['customer_name'] . ' ' . $summary)) ?>" data-status="<?= e($o['status']) ?>">
                  <td><strong><?= e($o['order_code']) ?></strong><div class="cell-sub"><?= e(substr($o['created_at'], 0, 16)) ?></div></td>
                  <td><div class="cell-primary"><?= e($o['customer_name']) ?></div><div class="cell-sub"><?= e($o['order_type']) ?><?= $o['room_number'] ? ' · #' . e($o['room_number']) : '' ?></div></td>
                  <td style="max-width:260px;"><?= e($summary ?: '—') ?></td>
                  <td><?= e($o['notes'] ?: '—') ?></td>
                  <td><span class="badge <?= statusBadgeClass($o['status']) ?>"><?= e($o['status']) ?></span></td>
                  <td>
                    <form method="post">
                      <?= csrfField() ?><input type="hidden" name="action" value="update_order_status"><input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
                      <select name="status" class="filter-select" style="padding:4px 8px;font-size:0.78rem;" onchange="this.form.submit()">
                        <?php foreach (['Pending','Preparing','Ready','Delivered','Cancelled'] as $st): ?><option value="<?= $st ?>" <?= $o['status'] === $st ? 'selected' : '' ?>><?= $st ?></option><?php endforeach; ?>
                      </select>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    <?php elseif ($activeTab === 'menu'): ?>
      <div class="media-grid">
        <?php foreach ($allFood as $f): ?>
          <article class="media-card">
            <div class="media-thumb">
              <?= renderFoodImage($f) ?>
              <span class="media-tag"><?= e($f['category']) ?></span>
              <span class="badge <?= $f['is_available'] ? 'badge-success' : 'badge-danger' ?> media-badge"><?= $f['is_available'] ? 'Available' : 'Sold Out' ?></span>
            </div>
            <div class="media-body">
              <h3 class="media-title"><?= e($f['name']) ?></h3>
              <p class="media-desc"><?= e($f['description']) ?></p>
              <div class="media-foot">
                <span class="chip"><?= icon('clock', 12) ?> <?= e($f['prep_time']) ?></span>
                <form method="post">
                  <?= csrfField() ?><input type="hidden" name="action" value="toggle_food_avail"><input type="hidden" name="id" value="<?= (int)$f['id'] ?>"><input type="hidden" name="is_available" value="<?= $f['is_available'] ? '0' : '1' ?>">
                  <button type="submit" class="btn <?= $f['is_available'] ? 'btn-danger' : 'btn-success' ?> btn-sm"><?= $f['is_available'] ? 'Mark Sold Out' : 'Mark Available' ?></button>
                </form>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>

    <?php elseif ($activeTab === 'tasks'): ?>
      <div class="panel">
        <div class="panel-head"><div class="panel-title"><?= icon('tasks', 18) ?> My Assigned Duties &amp; Shift Tasks</div></div>
        <div class="table-wrap">
          <table class="data-table">
            <thead><tr><th>Task</th><th>Category</th><th>Priority</th><th>Due Date</th><th>Status</th><th>Update</th></tr></thead>
            <tbody>
              <?php foreach ($staffData['tasks'] as $t): ?>
                <tr>
                  <td><div class="cell-primary"><?= e($t['title']) ?></div><div class="cell-sub"><?= e($t['notes']) ?></div></td>
                  <td><?= e($t['category']) ?></td>
                  <td><span class="badge <?= statusBadgeClass($t['priority']) ?>"><?= e($t['priority']) ?></span></td>
                  <td><?= e($t['due_date'] ?: 'Today') ?></td>
                  <td><span class="badge <?= statusBadgeClass($t['status']) ?>"><?= e($t['status']) ?></span></td>
                  <td>
                    <form method="post">
                      <?= csrfField() ?><input type="hidden" name="action" value="update_task_status"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                      <select name="status" class="filter-select" style="padding:4px 8px;font-size:0.78rem;" onchange="this.form.submit()">
                        <?php foreach (['Pending','In Progress','Completed'] as $st): ?><option value="<?= $st ?>" <?= $t['status'] === $st ? 'selected' : '' ?>><?= $st ?></option><?php endforeach; ?>
                      </select>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    <?php elseif ($activeTab === 'profile'): ?>
      <div class="two-col-grid">
        <form method="post" class="panel">
          <?= csrfField() ?><input type="hidden" name="action" value="update_profile">
          <div class="panel-head"><div class="panel-title">Staff Profile Details</div><button class="btn btn-gold btn-sm">Save Profile</button></div>
          <div class="panel-body" style="display:grid;gap:14px;">
            <div class="form-group"><label>Full Name</label><input name="full_name" class="form-control" value="<?= e($user['full_name']) ?>" required></div>
            <div class="form-group"><label>Email</label><input name="email" type="email" class="form-control" value="<?= e($user['email']) ?>" required></div>
            <div class="form-group"><label>Phone</label><input name="phone" class="form-control" value="<?= e($user['phone']) ?>"></div>
            <div class="form-group"><label>Role / Department</label><input class="form-control" value="<?= e($roleTitle . ' · ' . $deptName) ?>" disabled></div>
          </div>
        </form>
        <form method="post" class="panel">
          <?= csrfField() ?><input type="hidden" name="action" value="change_password">
          <div class="panel-head"><div class="panel-title">Change Password</div><button class="btn btn-navy btn-sm">Update Password</button></div>
          <div class="panel-body" style="display:grid;gap:14px;">
            <div class="form-group"><label>Current Password</label><input name="current_password" type="password" class="form-control" required></div>
            <div class="form-group"><label>New Password (min 6 chars)</label><input name="new_password" type="password" class="form-control" minlength="6" required></div>
            <div class="form-group"><label>Confirm New Password</label><input name="confirm_password" type="password" class="form-control" minlength="6" required></div>
          </div>
        </form>
      </div>
    <?php endif; ?>
  </main>
</div>

<?php
// =============================================================================
// 12. CUSTOMER / GUEST CONCIERGE PORTAL (DISTINCT BOUTIQUE EDITORIAL LAYOUT)
// =============================================================================
elseif ($view === 'customer'):
    $guestTabs = [
        ['overview', 'Welcome',  'home'],
        ['rooms',    'Suites',   'bed'],
        ['dining',   'Dining',   'utensils'],
        ['bookings', 'Bookings', 'calendar'],
        ['orders',   'Orders',   'bag'],
        ['profile',  'Profile',  'user'],
    ];
    $activeTab = in_array($tab, array_column($guestTabs, 0), true) ? $tab : 'overview';
    $gp = $custData['profile'];
?>
<div class="guest-shell">
  <header class="guest-topbar">
    <div class="guest-topbar-inner">
      <a href="index.php?view=customer&tab=overview" class="brand-mark">
        <?= hotelLogoSvg(38) ?>
        <div class="brand-text">
          <strong><?= e($settings['hotel_name'] ?? 'Aurelia Grand Hotel') ?></strong>
          <small>Guest Concierge · <?= e($gp['loyalty_tier']) ?> Member</small>
        </div>
      </a>
      <nav class="guest-pills" aria-label="Guest Navigation">
        <?php foreach ($guestTabs as [$slug, $label, $ico]): ?>
          <a href="index.php?view=customer&tab=<?= e($slug) ?>" class="guest-pill <?= $activeTab === $slug ? 'active' : '' ?>">
            <?= icon($ico, 15) ?> <?= e($label) ?>
          </a>
        <?php endforeach; ?>
      </nav>
      <form method="post" action="index.php">
        <?= csrfField() ?><input type="hidden" name="action" value="logout">
        <button type="submit" class="btn btn-outline btn-sm"><?= icon('logout', 15) ?> <span class="hide-mobile">Sign Out</span></button>
      </form>
    </div>
  </header>

  <main class="guest-container">
    <?php if ($activeTab === 'overview'): ?>
      <section class="guest-hero">
        <div>
          <span class="badge badge-gold" style="margin-bottom:0.8rem;"><?= icon('star', 12) ?> <?= e($gp['loyalty_tier']) ?> Tier Guest</span>
          <h1 class="serif" style="font-size:clamp(1.7rem,3vw,2.6rem);margin-bottom:0.45rem;">Welcome back, <?= e($user['full_name']) ?></h1>
          <p style="color:rgba(255,255,255,0.78);max-width:560px;margin:0;">Your private sanctuary at <?= e($settings['hotel_name'] ?? 'Aurelia Grand Hotel') ?> awaits. Reserve suites, curate room dining, and track every moment of your stay.</p>
        </div>
        <div class="toolbar-group">
          <a href="index.php?view=customer&tab=rooms" class="btn btn-gold"><?= icon('bed', 16) ?> Reserve a Suite</a>
          <a href="index.php?view=customer&tab=dining" class="btn btn-outline" style="background:rgba(255,255,255,0.1);color:#fff;border-color:rgba(201,162,75,0.5);"><?= icon('utensils', 16) ?> Order Dining</a>
        </div>
      </section>

      <div class="kpi-grid">
        <div class="kpi-card">
          <div><div class="kpi-label">Active Stays</div><div class="kpi-value"><?= (int)$custData['active_bookings'] ?></div><div class="kpi-meta">Confirmed or checked in</div></div>
          <div class="kpi-icon"><?= icon('key', 22) ?></div>
        </div>
        <div class="kpi-card">
          <div><div class="kpi-label">Total Nights</div><div class="kpi-value"><?= (int)$custData['total_nights'] ?></div><div class="kpi-meta">Stays with Aurelia Grand</div></div>
          <div class="kpi-icon"><?= icon('bed', 22) ?></div>
        </div>
        <div class="kpi-card">
          <div><div class="kpi-label">Food Orders</div><div class="kpi-value"><?= count($custData['orders']) ?></div><div class="kpi-meta">Dining &amp; room service</div></div>
          <div class="kpi-icon"><?= icon('utensils', 22) ?></div>
        </div>
        <div class="kpi-card kpi-featured">
          <div><div class="kpi-label">Member Status</div><div class="kpi-value"><?= e($gp['loyalty_tier']) ?></div><div class="kpi-meta">Priority concierge access</div></div>
          <div class="kpi-icon"><?= icon('star', 22) ?></div>
        </div>
      </div>

      <div class="section-head" style="margin-top:0.8rem;">
        <div><div class="section-eyebrow">Available Tonight</div><h2 class="section-title">Curated Suites for You</h2></div>
        <a href="index.php?view=customer&tab=rooms" class="btn btn-outline btn-sm">Explore All Suites →</a>
      </div>
      <div class="media-grid">
        <?php foreach (array_slice(array_filter($allRooms, fn($r) => $r['status'] === 'Available'), 0, 3) as $r): ?>
          <article class="media-card">
            <div class="media-thumb">
              <?= renderRoomImage($r) ?>
              <span class="media-tag">Suite #<?= e($r['room_number']) ?></span>
              <span class="badge badge-success media-badge">Available</span>
            </div>
            <div class="media-body">
              <h3 class="media-title"><?= e($r['title']) ?></h3>
              <p class="media-desc"><?= e($r['description']) ?></p>
              <div class="media-foot">
                <div class="price-tag"><?= money($r['price_per_night'], $settings) ?> <span>/ night</span></div>
                <button type="button" class="btn btn-gold btn-sm" onclick='openGuestReserveModal(<?= e(json_encode($r)) ?>)'>Reserve Now</button>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>

    <?php elseif ($activeTab === 'rooms'): ?>
      <div class="toolbar">
        <div class="search-box"><?= icon('search', 16) ?><input type="text" placeholder="Search suite name, type, amenities..." oninput="filterTargets('#guestRooms .room-item', this.value, 'guestRoomStatus')"></div>
        <select id="guestRoomStatus" class="filter-select" onchange="filterTargets('#guestRooms .room-item', '', 'guestRoomStatus')">
          <option value="">All Suites</option><option value="Available">Available Only</option>
        </select>
      </div>
      <div id="guestRooms" class="media-grid">
        <?php foreach ($allRooms as $r): ?>
          <article class="media-card room-item" data-search="<?= e(strtolower($r['title'] . ' ' . $r['room_type'] . ' ' . $r['amenities'])) ?>" data-status="<?= e($r['status']) ?>">
            <div class="media-thumb">
              <?= renderRoomImage($r) ?>
              <span class="media-tag">Room #<?= e($r['room_number']) ?></span>
              <span class="badge <?= statusBadgeClass($r['status']) ?> media-badge"><?= e($r['status']) ?></span>
            </div>
            <div class="media-body">
              <h3 class="media-title"><?= e($r['title']) ?></h3>
              <p class="media-desc"><?= e($r['description']) ?></p>
              <div class="media-meta">
                <span class="chip"><?= e($r['room_type']) ?></span>
                <span class="chip">Up to <?= (int)$r['capacity'] ?> Guests</span>
                <span class="chip"><?= (int)$r['size_sqm'] ?> m²</span>
              </div>
              <div class="media-foot">
                <div class="price-tag"><?= money($r['price_per_night'], $settings) ?><span> / night</span></div>
                <?php if ($r['status'] !== 'Maintenance'): ?>
                  <button type="button" class="btn btn-gold btn-sm" onclick='openGuestReserveModal(<?= e(json_encode($r)) ?>)'>Reserve Suite</button>
                <?php else: ?>
                  <span class="badge badge-danger">Unavailable</span>
                <?php endif; ?>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>

    <?php elseif ($activeTab === 'dining'): ?>
      <div class="toolbar">
        <div class="cat-tabs">
          <button type="button" class="cat-tab active" onclick="filterFoodCategory('', this)">All Dishes</button>
          <?php foreach (['Breakfast','Lunch','Dinner','Drinks'] as $fc): ?>
            <button type="button" class="cat-tab" onclick="filterFoodCategory('<?= $fc ?>', this)"><?= $fc ?></button>
          <?php endforeach; ?>
        </div>
        <div class="search-box"><?= icon('search', 16) ?><input type="text" placeholder="Search dishes..." oninput="filterTargets('#guestFoodGrid .food-item', this.value)"></div>
      </div>
      <div id="guestFoodGrid" class="media-grid">
        <?php foreach ($allFood as $f): ?>
          <article class="media-card food-item" data-search="<?= e(strtolower($f['name'] . ' ' . $f['category'] . ' ' . $f['description'])) ?>" data-status="<?= e($f['category']) ?>">
            <div class="media-thumb">
              <?= renderFoodImage($f) ?>
              <span class="media-tag"><?= e($f['category']) ?></span>
              <span class="badge <?= $f['is_available'] ? 'badge-success' : 'badge-danger' ?> media-badge"><?= $f['is_available'] ? 'Available' : 'Sold Out' ?></span>
            </div>
            <div class="media-body">
              <h3 class="media-title"><?= e($f['name']) ?></h3>
              <p class="media-desc"><?= e($f['description']) ?></p>
              <div class="media-meta">
                <span class="chip"><?= e($f['prep_time']) ?></span>
                <?php if ((int)$f['calories'] > 0): ?><span class="chip"><?= (int)$f['calories'] ?> kcal</span><?php endif; ?>
              </div>
              <div class="media-foot">
                <div class="price-tag"><?= money($f['price'], $settings) ?></div>
                <?php if ($f['is_available']): ?>
                  <button type="button" class="btn btn-navy btn-sm" onclick='addToCart(<?= (int)$f['id'] ?>, <?= e(json_encode($f['name'])) ?>, <?= (float)$f['price'] ?>)'>
                    <?= icon('plus', 14) ?> Add to Order
                  </button>
                <?php else: ?>
                  <span class="badge badge-neutral">Unavailable</span>
                <?php endif; ?>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      <button type="button" class="cart-fab" id="cartFab" onclick="openCartModal()" style="display:none;">
        <?= icon('cart', 19) ?> View Order <span class="cart-count" id="cartCountBadge">0</span>
      </button>

    <?php elseif ($activeTab === 'bookings'): ?>
      <div class="toolbar">
        <h2 class="serif" style="color:var(--navy-900);">My Reservation History</h2>
        <a href="index.php?view=customer&tab=rooms" class="btn btn-gold btn-sm"><?= icon('plus', 15) ?> Book Another Suite</a>
      </div>
      <div class="panel">
        <div class="table-wrap">
          <table class="data-table">
            <thead><tr><th>Reservation</th><th>Suite</th><th>Dates</th><th>Guests / Nights</th><th>Total</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              <?php if (empty($custData['bookings'])): ?>
                <tr><td colspan="7"><div class="empty-state"><h4>No reservations yet</h4><p>Explore our luxury suites and plan your first stay.</p></div></td></tr>
              <?php else: foreach ($custData['bookings'] as $b): ?>
                <tr>
                  <td><strong><?= e($b['booking_code']) ?></strong><div class="cell-sub">Booked <?= e(substr($b['created_at'], 0, 10)) ?></div></td>
                  <td><div class="cell-primary"><?= e($b['room_title']) ?></div><div class="cell-sub">Room #<?= e($b['room_number']) ?> · <?= e($b['room_type']) ?></div></td>
                  <td class="nowrap"><?= e($b['check_in']) ?><div class="cell-sub">→ <?= e($b['check_out']) ?></div></td>
                  <td><?= (int)$b['guests'] ?> guest(s) · <?= (int)$b['nights'] ?> night(s)</td>
                  <td class="money-cell"><?= money($b['total_amount'], $settings) ?><div class="cell-sub"><?= e($b['payment_status']) ?></div></td>
                  <td><span class="badge <?= statusBadgeClass($b['status']) ?>"><?= e($b['status']) ?></span></td>
                  <td>
                    <?php if (in_array($b['status'], ['Pending','Confirmed'], true)): ?>
                      <form method="post" onsubmit="return confirm('Cancel reservation <?= e($b['booking_code']) ?>?');">
                        <?= csrfField() ?><input type="hidden" name="action" value="update_booking_status"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><input type="hidden" name="status" value="Cancelled">
                        <button type="submit" class="btn btn-danger btn-sm">Cancel</button>
                      </form>
                    <?php else: ?><span class="cell-sub">—</span><?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    <?php elseif ($activeTab === 'orders'): ?>
      <div class="toolbar">
        <h2 class="serif" style="color:var(--navy-900);">My Restaurant Orders</h2>
        <a href="index.php?view=customer&tab=dining" class="btn btn-gold btn-sm"><?= icon('utensils', 15) ?> Order Food</a>
      </div>
      <?php if (empty($custData['orders'])): ?>
        <div class="panel"><div class="empty-state"><h4>No dining orders yet</h4><p>Visit the Restaurant Menu to order room service or reserve a meal.</p></div></div>
      <?php else: ?>
        <div style="display:grid;gap:1rem;">
          <?php
          $steps = ['Pending', 'Preparing', 'Ready', 'Delivered'];
          foreach ($custData['orders'] as $o):
              $items = $custData['order_items'][(int)$o['id']] ?? [];
              $curIdx = array_search($o['status'], $steps, true);
          ?>
            <div class="panel">
              <div class="panel-head">
                <div>
                  <div class="panel-title"><?= e($o['order_code']) ?> <span class="badge <?= statusBadgeClass($o['status']) ?>"><?= e($o['status']) ?></span></div>
                  <div class="panel-sub"><?= e($o['order_type']) ?><?= $o['room_number'] ? ' · Room #' . e($o['room_number']) : '' ?> · <?= e(substr($o['created_at'], 0, 16)) ?></div>
                </div>
                <div class="price-tag"><?= money($o['total_amount'], $settings) ?></div>
              </div>
              <div class="panel-body">
                <div style="display:flex;flex-wrap:wrap;gap:8px;">
                  <?php foreach ($items as $it): ?>
                    <span class="chip"><?= (int)$it['quantity'] ?>× <?= e($it['item_name']) ?> (<?= money($it['subtotal'], $settings) ?>)</span>
                  <?php endforeach; ?>
                </div>
                <?php if ($o['status'] !== 'Cancelled'): ?>
                  <div class="status-stepper">
                    <?php foreach ($steps as $idx => $label):
                      $cls = ($curIdx !== false && $idx < $curIdx) ? 'done' : (($curIdx !== false && $idx === $curIdx) ? 'current' : '');
                    ?>
                      <span class="step-node <?= $cls ?>"><?= ($curIdx !== false && $idx < $curIdx) ? '✓ ' : '' ?><?= $label ?></span>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    <?php elseif ($activeTab === 'profile'): ?>
      <div class="two-col-grid">
        <form method="post" class="panel">
          <?= csrfField() ?><input type="hidden" name="action" value="update_profile">
          <div class="panel-head"><div class="panel-title">Personal Information</div><button class="btn btn-gold btn-sm">Save Changes</button></div>
          <div class="panel-body form-grid">
            <div class="form-group full"><label>Full Name</label><input name="full_name" class="form-control" value="<?= e($gp['full_name']) ?>" required></div>
            <div class="form-group"><label>Email</label><input name="email" type="email" class="form-control" value="<?= e($gp['email']) ?>" required></div>
            <div class="form-group"><label>Phone</label><input name="phone" class="form-control" value="<?= e($gp['phone']) ?>"></div>
            <div class="form-group"><label>Nationality</label><input name="nationality" class="form-control" value="<?= e($gp['nationality']) ?>"></div>
            <div class="form-group"><label>Passport / ID Number</label><input name="id_number" class="form-control" value="<?= e($gp['id_number']) ?>"></div>
            <div class="form-group full"><label>Address</label><input name="address" class="form-control" value="<?= e($gp['address']) ?>"></div>
            <div class="form-group full"><label>Stay Preferences</label><textarea name="notes" class="form-control" placeholder="Pillows, dietary preferences, arrival notes..."><?= e($gp['notes']) ?></textarea></div>
          </div>
        </form>
        <form method="post" class="panel">
          <?= csrfField() ?><input type="hidden" name="action" value="change_password">
          <div class="panel-head"><div class="panel-title">Account Security</div><button class="btn btn-navy btn-sm">Update Password</button></div>
          <div class="panel-body" style="display:grid;gap:14px;">
            <div class="form-group"><label>Current Password</label><input name="current_password" type="password" class="form-control" required></div>
            <div class="form-group"><label>New Password (min 6 chars)</label><input name="new_password" type="password" class="form-control" minlength="6" required></div>
            <div class="form-group"><label>Confirm New Password</label><input name="confirm_password" type="password" class="form-control" minlength="6" required></div>
          </div>
        </form>
      </div>
    <?php endif; ?>
  </main>
</div>
<?php endif; ?>

<?php
// =============================================================================
// 13. SHARED INTERACTIVE MODALS (ROLE-APPROPRIATE)
// =============================================================================
if ($user && $view === 'admin'): ?>
  <!-- Room Add/Edit Modal -->
  <div class="modal-overlay" id="roomModal">
    <div class="modal-box">
      <div class="modal-head"><h3 id="roomModalTitle">Add New Room</h3><button type="button" class="modal-close" onclick="closeModal('roomModal')">×</button></div>
      <form method="post">
        <?= csrfField() ?><input type="hidden" name="action" value="save_room"><input type="hidden" name="id" id="rmId" value="0">
        <div class="modal-body form-grid">
          <div class="form-group"><label>Room Number *</label><input name="room_number" id="rmNum" class="form-control" required placeholder="e.g. 502"></div>
          <div class="form-group"><label>Room Type *</label>
            <select name="room_type" id="rmType" class="form-control">
              <?php foreach (['Classic Twin','Deluxe King','Junior Suite','Garden Suite','Executive Suite','Family Suite','Spa Suite','Penthouse','Presidential'] as $rt): ?>
                <option value="<?= $rt ?>"><?= $rt ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group full"><label>Suite Title *</label><input name="title" id="rmTitle" class="form-control" required placeholder="e.g. Deluxe Harbour King"></div>
          <div class="form-group"><label>Floor</label><input name="floor" id="rmFloor" type="number" min="1" class="form-control" value="1"></div>
          <div class="form-group"><label>Max Guests</label><input name="capacity" id="rmCap" type="number" min="1" class="form-control" value="2"></div>
          <div class="form-group"><label>Size (m²)</label><input name="size_sqm" id="rmSize" type="number" min="15" class="form-control" value="44"></div>
          <div class="form-group"><label>Nightly Rate (<?= e($settings['currency_symbol'] ?? '$') ?>) *</label><input name="price_per_night" id="rmPrice" type="number" step="0.01" min="1" class="form-control" required></div>
          <div class="form-group"><label>Status</label>
            <select name="status" id="rmStatus" class="form-control">
              <option value="Available">Available</option><option value="Booked">Booked</option><option value="Occupied">Occupied</option><option value="Maintenance">Maintenance</option>
            </select>
          </div>
          <div class="form-group"><label>Custom Photo URL (optional)</label><input name="image_url" id="rmImg" class="form-control" placeholder="https://... (auto-art if blank)"></div>
          <div class="form-group full"><label>Amenities</label><input name="amenities" id="rmAmen" class="form-control" placeholder="Wi-Fi, Balcony, King Bed, Smart TV"></div>
          <div class="form-group full"><label>Description</label><textarea name="description" id="rmDesc" class="form-control"></textarea></div>
        </div>
        <div class="modal-foot"><button type="button" class="btn btn-outline" onclick="closeModal('roomModal')">Cancel</button><button type="submit" class="btn btn-gold">Save Room</button></div>
      </form>
    </div>
  </div>

  <!-- Food Add/Edit Modal -->
  <div class="modal-overlay" id="foodModal">
    <div class="modal-box">
      <div class="modal-head"><h3 id="foodModalTitle">Add Menu Item</h3><button type="button" class="modal-close" onclick="closeModal('foodModal')">×</button></div>
      <form method="post">
        <?= csrfField() ?><input type="hidden" name="action" value="save_food"><input type="hidden" name="id" id="fdId" value="0">
        <div class="modal-body form-grid">
          <div class="form-group full"><label>Dish / Drink Name *</label><input name="name" id="fdName" class="form-control" required></div>
          <div class="form-group"><label>Category</label>
            <select name="category" id="fdCat" class="form-control">
              <option value="Breakfast">Breakfast</option><option value="Lunch">Lunch</option><option value="Dinner">Dinner</option><option value="Drinks">Drinks</option>
            </select>
          </div>
          <div class="form-group"><label>Price (<?= e($settings['currency_symbol'] ?? '$') ?>) *</label><input name="price" id="fdPrice" type="number" step="0.01" min="0.5" class="form-control" required></div>
          <div class="form-group"><label>Prep Time</label><input name="prep_time" id="fdPrep" class="form-control" value="15 min"></div>
          <div class="form-group"><label>Calories (kcal)</label><input name="calories" id="fdCal" type="number" min="0" class="form-control" value="0"></div>
          <div class="form-group full"><label>Custom Photo URL (optional)</label><input name="image_url" id="fdImg" class="form-control" placeholder="https://... (auto-art if blank)"></div>
          <div class="form-group full"><label>Description</label><textarea name="description" id="fdDesc" class="form-control"></textarea></div>
          <div class="form-group"><label class="form-check"><input type="checkbox" name="is_available" id="fdAvail" value="1" checked> Available to order</label></div>
          <div class="form-group"><label class="form-check"><input type="checkbox" name="is_featured" id="fdFeat" value="1"> Chef's Featured Dish</label></div>
        </div>
        <div class="modal-foot"><button type="button" class="btn btn-outline" onclick="closeModal('foodModal')">Cancel</button><button type="submit" class="btn btn-gold">Save Dish</button></div>
      </form>
    </div>
  </div>

  <!-- Customer Add/Edit Modal -->
  <div class="modal-overlay" id="customerModal">
    <div class="modal-box">
      <div class="modal-head"><h3 id="custModalTitle">Register Customer</h3><button type="button" class="modal-close" onclick="closeModal('customerModal')">×</button></div>
      <form method="post">
        <?= csrfField() ?><input type="hidden" name="action" value="save_customer"><input type="hidden" name="id" id="cuId" value="0">
        <div class="modal-body form-grid">
          <div class="form-group full"><label>Full Name *</label><input name="full_name" id="cuName" class="form-control" required></div>
          <div class="form-group"><label>Email *</label><input name="email" id="cuEmail" type="email" class="form-control" required></div>
          <div class="form-group"><label>Phone</label><input name="phone" id="cuPhone" class="form-control"></div>
          <div class="form-group"><label>Nationality</label><input name="nationality" id="cuNation" class="form-control"></div>
          <div class="form-group"><label>Passport / ID Number</label><input name="id_number" id="cuIdNum" class="form-control"></div>
          <div class="form-group"><label>Loyalty Tier</label>
            <select name="loyalty_tier" id="cuTier" class="form-control"><option value="Classic">Classic</option><option value="Silver">Silver</option><option value="Gold">Gold</option><option value="Platinum">Platinum</option></select>
          </div>
          <div class="form-group"><label>Address</label><input name="address" id="cuAddr" class="form-control"></div>
          <div class="form-group full"><label>Notes / Preferences</label><textarea name="notes" id="cuNotes" class="form-control"></textarea></div>
        </div>
        <div class="modal-foot"><button type="button" class="btn btn-outline" onclick="closeModal('customerModal')">Cancel</button><button type="submit" class="btn btn-gold">Save Customer</button></div>
      </form>
    </div>
  </div>

  <!-- Customer History Modal -->
  <div class="modal-overlay" id="historyModal">
    <div class="modal-box modal-wide">
      <div class="modal-head"><h3 id="historyModalTitle">Customer History</h3><button type="button" class="modal-close" onclick="closeModal('historyModal')">×</button></div>
      <div class="modal-body" id="historyModalBody"></div>
    </div>
  </div>

  <!-- Edit Booking Modal -->
  <div class="modal-overlay" id="editBookingModal">
    <div class="modal-box">
      <div class="modal-head"><h3>Edit Reservation</h3><button type="button" class="modal-close" onclick="closeModal('editBookingModal')">×</button></div>
      <form method="post">
        <?= csrfField() ?><input type="hidden" name="action" value="update_booking"><input type="hidden" name="id" id="ebId" value="0">
        <div class="modal-body form-grid">
          <div class="form-group"><label>Check-In</label><input name="check_in" id="ebIn" type="date" class="form-control" required></div>
          <div class="form-group"><label>Check-Out</label><input name="check_out" id="ebOut" type="date" class="form-control" required></div>
          <div class="form-group"><label>Guests</label><input name="guests" id="ebGuests" type="number" min="1" class="form-control" value="1"></div>
          <div class="form-group"><label>Status</label>
            <select name="status" id="ebStatus" class="form-control">
              <?php foreach (['Pending','Confirmed','Checked In','Checked Out','Cancelled'] as $st): ?><option value="<?= $st ?>"><?= $st ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="form-group full"><label>Payment Status</label>
            <select name="payment_status" id="ebPay" class="form-control">
              <?php foreach (['Unpaid','Partial','Paid','Refunded'] as $ps): ?><option value="<?= $ps ?>"><?= $ps ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="form-group full"><label>Special Requests</label><textarea name="special_requests" id="ebNotes" class="form-control"></textarea></div>
        </div>
        <div class="modal-foot"><button type="button" class="btn btn-outline" onclick="closeModal('editBookingModal')">Cancel</button><button type="submit" class="btn btn-gold">Update Booking</button></div>
      </form>
    </div>
  </div>

  <!-- Staff Add/Edit Modal -->
  <div class="modal-overlay" id="staffModal">
    <div class="modal-box">
      <div class="modal-head"><h3 id="staffModalTitle">Add Employee</h3><button type="button" class="modal-close" onclick="closeModal('staffModal')">×</button></div>
      <form method="post">
        <?= csrfField() ?><input type="hidden" name="action" value="save_staff"><input type="hidden" name="id" id="stId" value="0">
        <div class="modal-body form-grid">
          <div class="form-group"><label>Employee Code</label><input name="employee_code" id="stCode" class="form-control" placeholder="EMP-107"></div>
          <div class="form-group"><label>Full Name *</label><input name="full_name" id="stName" class="form-control" required></div>
          <div class="form-group"><label>Role Title *</label><input name="role_title" id="stRole" class="form-control" required placeholder="Concierge, Chef..."></div>
          <div class="form-group"><label>Department</label>
            <select name="department" id="stDept" class="form-control"><option>Front Office</option><option>Culinary</option><option>Restaurant</option><option>Housekeeping</option><option>Guest Services</option><option>Maintenance</option><option>Security</option></select>
          </div>
          <div class="form-group"><label>Email *</label><input name="email" id="stEmail" type="email" class="form-control" required></div>
          <div class="form-group"><label>Phone</label><input name="phone" id="stPhone" class="form-control"></div>
          <div class="form-group"><label>Shift</label><select name="shift" id="stShift" class="form-control"><option>Morning</option><option>Evening</option><option>Night</option><option>Flexible</option></select></div>
          <div class="form-group"><label>Monthly Salary</label><input name="salary" id="stSalary" type="number" step="0.01" min="0" class="form-control" value="4000"></div>
          <div class="form-group"><label>Hire Date</label><input name="hire_date" id="stHire" type="date" class="form-control" value="<?= date('Y-m-d') ?>"></div>
          <div class="form-group"><label>Status</label><select name="status" id="stStatus" class="form-control"><option>Active</option><option>On Leave</option><option>Inactive</option></select></div>
          <div class="form-group" id="stLoginWrap1"><label>Create Login Username (opt.)</label><input name="login_username" class="form-control" placeholder="e.g. alex.frontdesk"></div>
          <div class="form-group" id="stLoginWrap2"><label>Login Password (min 6)</label><input name="login_password" type="password" class="form-control" placeholder="Staff@123"></div>
        </div>
        <div class="modal-foot"><button type="button" class="btn btn-outline" onclick="closeModal('staffModal')">Cancel</button><button type="submit" class="btn btn-gold">Save Employee</button></div>
      </form>
    </div>
  </div>

  <!-- Task Modal -->
  <div class="modal-overlay" id="taskModal">
    <div class="modal-box">
      <div class="modal-head"><h3 id="taskModalTitle">Assign Staff Task</h3><button type="button" class="modal-close" onclick="closeModal('taskModal')">×</button></div>
      <form method="post">
        <?= csrfField() ?><input type="hidden" name="action" value="save_task"><input type="hidden" name="id" id="tkId" value="0">
        <div class="modal-body form-grid">
          <div class="form-group full"><label>Task Title *</label><input name="title" id="tkTitle" class="form-control" required></div>
          <div class="form-group"><label>Assign To</label>
            <select name="staff_id" id="tkStaff" class="form-control">
              <option value="">All Staff (Shared)</option>
              <?php foreach ($adminData['staff'] as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['full_name']) ?> (<?= e($s['role_title']) ?>)</option><?php endforeach; ?>
            </select>
          </div>
          <div class="form-group"><label>Category</label><input name="category" id="tkCat" class="form-control" value="Front Office"></div>
          <div class="form-group"><label>Priority</label><select name="priority" id="tkPrio" class="form-control"><option>Low</option><option selected>Medium</option><option>High</option><option>Urgent</option></select></div>
          <div class="form-group"><label>Status</label><select name="status" id="tkStat" class="form-control"><option>Pending</option><option>In Progress</option><option>Completed</option></select></div>
          <div class="form-group full"><label>Due Date</label><input name="due_date" id="tkDue" type="date" class="form-control" value="<?= date('Y-m-d') ?>"></div>
          <div class="form-group full"><label>Notes</label><textarea name="notes" id="tkNotes" class="form-control"></textarea></div>
        </div>
        <div class="modal-foot"><button type="button" class="btn btn-outline" onclick="closeModal('taskModal')">Cancel</button><button type="submit" class="btn btn-gold">Save Task</button></div>
      </form>
    </div>
  </div>

  <!-- Payment Modal -->
  <div class="modal-overlay" id="paymentModal">
    <div class="modal-box">
      <div class="modal-head"><h3>Record Payment</h3><button type="button" class="modal-close" onclick="closeModal('paymentModal')">×</button></div>
      <form method="post">
        <?= csrfField() ?><input type="hidden" name="action" value="create_payment">
        <div class="modal-body form-grid">
          <div class="form-group"><label>Customer</label>
            <select name="customer_id" class="form-control">
              <option value="">Walk-in Guest</option>
              <?php foreach ($adminData['customers'] as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['full_name']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="form-group"><label>Payment For</label><select name="payment_for" class="form-control"><option>Booking</option><option>Food Order</option><option>Other</option></select></div>
          <div class="form-group"><label>Reference Code</label><input name="reference_code" class="form-control" placeholder="e.g. BK-202610"></div>
          <div class="form-group"><label>Amount *</label><input name="amount" type="number" step="0.01" min="0.5" class="form-control" required></div>
          <div class="form-group"><label>Method</label><select name="method" class="form-control"><option>Credit Card</option><option>Cash</option><option>Bank Transfer</option><option>Room Charge</option></select></div>
          <div class="form-group"><label>Status</label><select name="status" class="form-control"><option>Paid</option><option>Pending</option><option>Refunded</option></select></div>
          <div class="form-group full"><label>Notes</label><input name="notes" class="form-control" placeholder="Receipt notes..."></div>
        </div>
        <div class="modal-foot"><button type="button" class="btn btn-outline" onclick="closeModal('paymentModal')">Cancel</button><button type="submit" class="btn btn-gold">Record Payment</button></div>
      </form>
    </div>
  </div>

  <!-- User Account Modal -->
  <div class="modal-overlay" id="userModal">
    <div class="modal-box">
      <div class="modal-head"><h3 id="userModalTitle">Create User Account</h3><button type="button" class="modal-close" onclick="closeModal('userModal')">×</button></div>
      <form method="post">
        <?= csrfField() ?><input type="hidden" name="action" value="save_user"><input type="hidden" name="id" id="usId" value="0">
        <div class="modal-body form-grid">
          <div class="form-group"><label>Username *</label><input name="username" id="usUname" class="form-control" required></div>
          <div class="form-group"><label>Full Name *</label><input name="full_name" id="usName" class="form-control" required></div>
          <div class="form-group"><label>Email *</label><input name="email" id="usEmail" type="email" class="form-control" required></div>
          <div class="form-group"><label>Phone</label><input name="phone" id="usPhone" class="form-control"></div>
          <div class="form-group"><label>Role *</label><select name="role" id="usRole" class="form-control"><option value="admin">Admin</option><option value="staff">Staff</option><option value="customer">Customer</option></select></div>
          <div class="form-group"><label>Status</label><select name="status" id="usStatus" class="form-control"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
          <div class="form-group full"><label id="usPassLabel">Password (min 6 chars)</label><input name="password" id="usPass" type="password" class="form-control" placeholder="Leave blank when editing to keep current password"></div>
        </div>
        <div class="modal-foot"><button type="button" class="btn btn-outline" onclick="closeModal('userModal')">Cancel</button><button type="submit" class="btn btn-gold">Save Account</button></div>
      </form>
    </div>
  </div>
<?php endif; ?>

<?php if ($user && in_array($view, ['admin', 'staff'], true)):
  $custList = $view === 'admin' ? $adminData['customers'] : $staffData['customers'];
?>
  <!-- Shared Create Booking Modal (Admin & Staff) -->
  <div class="modal-overlay" id="bookingModal">
    <div class="modal-box">
      <div class="modal-head"><h3>Create Room Reservation</h3><button type="button" class="modal-close" onclick="closeModal('bookingModal')">×</button></div>
      <form method="post">
        <?= csrfField() ?><input type="hidden" name="action" value="create_booking">
        <div class="modal-body">
          <div class="form-grid">
            <div class="form-group full"><label>Select Customer *</label>
              <select name="customer_id" class="form-control" required>
                <?php foreach ($custList as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['full_name']) ?> (<?= e($c['email']) ?>)</option><?php endforeach; ?>
              </select>
            </div>
            <div class="form-group full"><label>Select Suite / Room *</label>
              <select name="room_id" id="bkRoom" class="form-control" onchange="calcBookingTotal('bkRoom','bkIn','bkOut','bkTotalOut','bkNightsOut')" required>
                <?php foreach ($allRooms as $r): if ($r['status'] === 'Maintenance') continue; ?>
                  <option value="<?= (int)$r['id'] ?>" data-price="<?= (float)$r['price_per_night'] ?>">
                    Room #<?= e($r['room_number']) ?> — <?= e($r['title']) ?> (<?= money($r['price_per_night'], $settings) ?>/night · <?= e($r['status']) ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group"><label>Check-In *</label><input name="check_in" id="bkIn" type="date" class="form-control" value="<?= date('Y-m-d') ?>" onchange="calcBookingTotal('bkRoom','bkIn','bkOut','bkTotalOut','bkNightsOut')" required></div>
            <div class="form-group"><label>Check-Out *</label><input name="check_out" id="bkOut" type="date" class="form-control" value="<?= date('Y-m-d', strtotime('+2 days')) ?>" onchange="calcBookingTotal('bkRoom','bkIn','bkOut','bkTotalOut','bkNightsOut')" required></div>
            <div class="form-group"><label>Guests</label><input name="guests" type="number" min="1" max="8" class="form-control" value="2"></div>
            <div class="form-group"><label>Reservation Status</label>
              <select name="status" class="form-control"><option value="Confirmed">Confirmed</option><option value="Pending">Pending</option><option value="Checked In">Checked In</option></select>
            </div>
            <div class="form-group"><label>Payment Status</label><select name="payment_status" class="form-control"><option value="Unpaid">Unpaid</option><option value="Partial">Partial (50%)</option><option value="Paid">Paid</option></select></div>
            <div class="form-group"><label>Payment Method</label><select name="payment_method" class="form-control"><option>Credit Card</option><option>Cash</option><option>Bank Transfer</option><option>Room Charge</option></select></div>
            <div class="form-group full"><label>Special Requests</label><textarea name="special_requests" class="form-control" placeholder="Airport pickup, late check-in, crib..."></textarea></div>
          </div>
          <div class="price-summary-box">
            <div><div style="font-size:0.78rem;color:rgba(255,255,255,0.72);" id="bkNightsOut">2 nights + <?= e($settings['tax_rate'] ?? '10') ?>% tax</div><div style="font-size:0.74rem;color:rgba(255,255,255,0.55);">Auto-calculated live estimate</div></div>
            <strong id="bkTotalOut">$0.00</strong>
          </div>
        </div>
        <div class="modal-foot"><button type="button" class="btn btn-outline" onclick="closeModal('bookingModal')">Cancel</button><button type="submit" class="btn btn-gold">Confirm Reservation</button></div>
      </form>
    </div>
  </div>

  <!-- Shared Create Food Order Modal (Admin & Staff) -->
  <div class="modal-overlay" id="orderModal">
    <div class="modal-box">
      <div class="modal-head"><h3>Create Food Order</h3><button type="button" class="modal-close" onclick="closeModal('orderModal')">×</button></div>
      <form method="post">
        <?= csrfField() ?><input type="hidden" name="action" value="create_order">
        <div class="modal-body form-grid">
          <div class="form-group"><label>Guest *</label>
            <select name="customer_id" class="form-control" required>
              <?php foreach ($custList as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['full_name']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="form-group"><label>Room (optional)</label>
            <select name="room_id" class="form-control">
              <option value="">Restaurant Table / Walk-in</option>
              <?php foreach ($allRooms as $r): ?><option value="<?= (int)$r['id'] ?>">#<?= e($r['room_number']) ?> <?= e($r['title']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="form-group full"><label>Dish / Drink *</label>
            <select name="food_item_id" class="form-control" required>
              <?php foreach ($allFood as $f): if (!$f['is_available']) continue; ?>
                <option value="<?= (int)$f['id'] ?>">[<?= e($f['category']) ?>] <?= e($f['name']) ?> — <?= money($f['price'], $settings) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group"><label>Quantity</label><input name="quantity" type="number" min="1" max="20" class="form-control" value="1"></div>
          <div class="form-group"><label>Service Type</label><select name="order_type" class="form-control"><option>Room Service</option><option>Dine In</option><option>Takeaway</option></select></div>
          <div class="form-group"><label>Payment Status</label><select name="payment_status" class="form-control"><option>Unpaid</option><option>Paid</option></select></div>
          <div class="form-group full"><label>Kitchen Notes</label><input name="notes" class="form-control" placeholder="Allergies, table #, spice level..."></div>
        </div>
        <div class="modal-foot"><button type="button" class="btn btn-outline" onclick="closeModal('orderModal')">Cancel</button><button type="submit" class="btn btn-gold">Submit Order</button></div>
      </form>
    </div>
  </div>
<?php endif; ?>

<?php if ($user && $view === 'customer'): ?>
  <!-- Guest Reserve Suite Modal -->
  <div class="modal-overlay" id="guestReserveModal">
    <div class="modal-box">
      <div class="modal-head"><h3 id="grTitle">Reserve Suite</h3><button type="button" class="modal-close" onclick="closeModal('guestReserveModal')">×</button></div>
      <form method="post">
        <?= csrfField() ?><input type="hidden" name="action" value="create_booking"><input type="hidden" name="room_id" id="grRoomId" value="0">
        <div class="modal-body">
          <div class="form-grid">
            <div class="form-group"><label>Check-In Date *</label><input name="check_in" id="grIn" type="date" class="form-control" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" min="<?= date('Y-m-d') ?>" onchange="calcGuestReserve()" required></div>
            <div class="form-group"><label>Check-Out Date *</label><input name="check_out" id="grOut" type="date" class="form-control" value="<?= date('Y-m-d', strtotime('+3 days')) ?>" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" onchange="calcGuestReserve()" required></div>
            <div class="form-group full"><label>Number of Guests</label><input name="guests" id="grGuests" type="number" min="1" max="6" class="form-control" value="2"></div>
            <div class="form-group full"><label>Special Requests</label><textarea name="special_requests" class="form-control" placeholder="Late check-in, champagne welcome, airport transfer..."></textarea></div>
          </div>
          <div class="price-summary-box">
            <div><div style="font-size:0.8rem;color:rgba(255,255,255,0.75);" id="grNightsOut">2 nights + tax</div><div style="font-size:0.74rem;color:rgba(255,255,255,0.55);">Pay at front desk upon arrival</div></div>
            <strong id="grTotalOut">$0.00</strong>
          </div>
        </div>
        <div class="modal-foot"><button type="button" class="btn btn-outline" onclick="closeModal('guestReserveModal')">Cancel</button><button type="submit" class="btn btn-gold">Confirm Reservation</button></div>
      </form>
    </div>
  </div>

  <!-- Guest Dining Cart Modal -->
  <div class="modal-overlay" id="cartModal">
    <div class="modal-box">
      <div class="modal-head"><h3>Your Dining Order</h3><button type="button" class="modal-close" onclick="closeModal('cartModal')">×</button></div>
      <form method="post" id="cartForm">
        <?= csrfField() ?><input type="hidden" name="action" value="create_order"><input type="hidden" name="cart_json" id="cartJsonInput" value="[]">
        <div class="modal-body">
          <div id="cartItemsList" style="display:grid;gap:10px;margin-bottom:14px;"></div>
          <div class="form-grid">
            <div class="form-group"><label>Service Type</label><select name="order_type" class="form-control"><option>Room Service</option><option>Dine In</option><option>Takeaway</option></select></div>
            <div class="form-group"><label>Deliver to Room (opt.)</label>
              <select name="room_id" class="form-control">
                <option value="">Restaurant Table</option>
                <?php foreach ($allRooms as $r): ?><option value="<?= (int)$r['id'] ?>">Room #<?= e($r['room_number']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="form-group full"><label>Dietary / Preparation Notes</label><input name="notes" class="form-control" placeholder="Allergies, extra sauce, cutlery..."></div>
          </div>
          <div class="price-summary-box">
            <div><div style="font-size:0.8rem;color:rgba(255,255,255,0.75);">Order Subtotal</div></div>
            <strong id="cartTotalOut">$0.00</strong>
          </div>
        </div>
        <div class="modal-foot"><button type="button" class="btn btn-outline" onclick="clearCart()">Clear</button><button type="submit" class="btn btn-gold">Place Order</button></div>
      </form>
    </div>
  </div>
<?php endif; ?>

<script>
// =========================================================================
// AURELIA GRAND HOTEL — VANILLA JAVASCRIPT INTERACTIVITY ENGINE
// =========================================================================
const CURRENCY = <?= json_encode($settings['currency_symbol'] ?? '$') ?>;
const TAX_RATE = <?= (float)($settings['tax_rate'] ?? 10) ?>;
const CUST_BOOKINGS = <?= $view === 'admin' ? json_encode($adminData['cust_bookings_map']) : '{}' ?>;
const CUST_ORDERS   = <?= $view === 'admin' ? json_encode($adminData['cust_orders_map']) : '{}' ?>;

function fmtMoney(n) {
  return CURRENCY + Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

// Auto-dismiss toasts
setTimeout(() => {
  document.querySelectorAll('#toastStack .toast').forEach(t => {
    t.style.transition = 'opacity 0.4s, transform 0.4s';
    t.style.opacity = '0';
    t.style.transform = 'translateX(30px)';
    setTimeout(() => t.remove(), 420);
  });
}, 4800);

// Live Clock (Admin Topbar)
const clockEl = document.getElementById('liveClock');
if (clockEl) {
  setInterval(() => {
    const d = new Date();
    clockEl.textContent = d.toLocaleDateString('en-US', { weekday:'short', day:'2-digit', month:'short' }) + ' · ' + d.toTimeString().slice(0,5);
  }, 30000);
}

// Login demo credential quick-fill
function fillDemoCreds(u, p) {
  const uEl = document.getElementById('loginUsername');
  const pEl = document.getElementById('loginPassword');
  if (uEl && pEl) { uEl.value = u; pEl.value = p; uEl.focus(); }
}

// Mobile Admin Sidebar Drawer
function toggleSidebar() {
  document.getElementById('adminSidebar')?.classList.toggle('open');
  document.getElementById('sidebarBackdrop')?.classList.toggle('open');
}

// Modals
function openModal(id) {
  document.getElementById(id)?.classList.add('open');
  document.body.style.overflow = 'hidden';
}
function closeModal(id) {
  document.getElementById(id)?.classList.remove('open');
  document.body.style.overflow = '';
}
document.querySelectorAll('.modal-overlay').forEach(ov => {
  ov.addEventListener('click', e => { if (e.target === ov) closeModal(ov.id); });
});
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') document.querySelectorAll('.modal-overlay.open').forEach(m => closeModal(m.id));
});

// Client-side Live Search + Status Filter
function filterTargets(selector, searchVal, selectId) {
  const sInput = searchVal !== '' ? searchVal.toLowerCase().trim() : (document.querySelector('.search-box input')?.value || '').toLowerCase().trim();
  const statusVal = selectId ? (document.getElementById(selectId)?.value || '') : '';
  document.querySelectorAll(selector).forEach(el => {
    const hay = (el.dataset.search || el.textContent || '').toLowerCase();
    const st  = el.dataset.status || '';
    const matchText = !sInput || hay.includes(sInput);
    const matchStatus = !statusVal || st === statusVal;
    el.style.display = (matchText && matchStatus) ? '' : 'none';
  });
}

function filterFoodCategory(cat, btn) {
  document.querySelectorAll('.cat-tab').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  document.querySelectorAll('#guestFoodGrid .food-item').forEach(el => {
    el.style.display = (!cat || el.dataset.status === cat) ? '' : 'none';
  });
}

// Grid / Table toggle
function switchView(showId, hideId, btn) {
  document.getElementById(showId).style.display = '';
  document.getElementById(hideId).style.display = 'none';
  btn.parentElement.querySelectorAll('button').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
}

// Interactive SVG Chart Hover Tooltips
const tooltip = document.getElementById('chartTooltip');
document.querySelectorAll('[data-tip]').forEach(node => {
  node.addEventListener('mousemove', e => {
    tooltip.textContent = node.getAttribute('data-tip');
    tooltip.style.opacity = '1';
    tooltip.style.left = (e.clientX + 14) + 'px';
    tooltip.style.top = (e.clientY - 32) + 'px';
  });
  node.addEventListener('mouseleave', () => { tooltip.style.opacity = '0'; });
});

// Admin CRUD Modal Hydrators
function openRoomModal(r) {
  document.getElementById('roomModalTitle').textContent = r ? 'Edit Room #' + r.room_number : 'Add New Room';
  document.getElementById('rmId').value = r ? r.id : 0;
  document.getElementById('rmNum').value = r ? r.room_number : '';
  document.getElementById('rmTitle').value = r ? r.title : '';
  document.getElementById('rmType').value = r ? r.room_type : 'Deluxe King';
  document.getElementById('rmFloor').value = r ? r.floor : 1;
  document.getElementById('rmCap').value = r ? r.capacity : 2;
  document.getElementById('rmSize').value = r ? r.size_sqm : 44;
  document.getElementById('rmPrice').value = r ? r.price_per_night : '';
  document.getElementById('rmStatus').value = r ? r.status : 'Available';
  document.getElementById('rmImg').value = r ? (r.image_url || '') : '';
  document.getElementById('rmAmen').value = r ? (r.amenities || '') : '';
  document.getElementById('rmDesc').value = r ? (r.description || '') : '';
  openModal('roomModal');
}

function openFoodModal(f) {
  document.getElementById('foodModalTitle').textContent = f ? 'Edit Menu Item' : 'Add Menu Item';
  document.getElementById('fdId').value = f ? f.id : 0;
  document.getElementById('fdName').value = f ? f.name : '';
  document.getElementById('fdCat').value = f ? f.category : 'Breakfast';
  document.getElementById('fdPrice').value = f ? f.price : '';
  document.getElementById('fdPrep').value = f ? (f.prep_time || '15 min') : '15 min';
  document.getElementById('fdCal').value = f ? (f.calories || 0) : 0;
  document.getElementById('fdImg').value = f ? (f.image_url || '') : '';
  document.getElementById('fdDesc').value = f ? (f.description || '') : '';
  document.getElementById('fdAvail').checked = f ? Number(f.is_available) === 1 : true;
  document.getElementById('fdFeat').checked = f ? Number(f.is_featured) === 1 : false;
  openModal('foodModal');
}

function openCustomerModal(c) {
  document.getElementById('custModalTitle').textContent = c ? 'Edit Customer' : 'Register Customer';
  document.getElementById('cuId').value = c ? c.id : 0;
  document.getElementById('cuName').value = c ? c.full_name : '';
  document.getElementById('cuEmail').value = c ? c.email : '';
  document.getElementById('cuPhone').value = c ? (c.phone || '') : '';
  document.getElementById('cuNation').value = c ? (c.nationality || '') : '';
  document.getElementById('cuIdNum').value = c ? (c.id_number || '') : '';
  document.getElementById('cuTier').value = c ? (c.loyalty_tier || 'Classic') : 'Classic';
  document.getElementById('cuAddr').value = c ? (c.address || '') : '';
  document.getElementById('cuNotes').value = c ? (c.notes || '') : '';
  openModal('customerModal');
}

function openHistoryModal(custId, name) {
  document.getElementById('historyModalTitle').textContent = name + ' — Stay & Dining History';
  const bk = CUST_BOOKINGS[custId] || [];
  const od = CUST_ORDERS[custId] || [];
  let html = '<h4 class="serif" style="margin-bottom:8px;color:var(--navy-900);">Room Reservations (' + bk.length + ')</h4>';
  if (!bk.length) {
    html += '<p class="cell-sub" style="margin-bottom:16px;">No room reservations recorded.</p>';
  } else {
    html += '<div class="table-wrap" style="margin-bottom:18px;"><table class="data-table" style="min-width:480px;"><thead><tr><th>Code</th><th>Room</th><th>Dates</th><th>Total</th><th>Status</th></tr></thead><tbody>';
    bk.forEach(x => {
      html += `<tr><td><strong>${esc(x.code)}</strong></td><td>${esc(x.room)}</td><td>${esc(x.dates)}</td><td class="money-cell">${fmtMoney(x.total)}</td><td><span class="badge badge-info">${esc(x.status)}</span></td></tr>`;
    });
    html += '</tbody></table></div>';
  }
  html += '<h4 class="serif" style="margin-bottom:8px;color:var(--navy-900);">Restaurant Orders (' + od.length + ')</h4>';
  if (!od.length) {
    html += '<p class="cell-sub">No food orders recorded.</p>';
  } else {
    html += '<div class="table-wrap"><table class="data-table" style="min-width:480px;"><thead><tr><th>Code</th><th>Type</th><th>Date</th><th>Total</th><th>Status</th></tr></thead><tbody>';
    od.forEach(x => {
      html += `<tr><td><strong>${esc(x.code)}</strong></td><td>${esc(x.type)}</td><td>${esc(x.date)}</td><td class="money-cell">${fmtMoney(x.total)}</td><td><span class="badge badge-warning">${esc(x.status)}</span></td></tr>`;
    });
    html += '</tbody></table></div>';
  }
  document.getElementById('historyModalBody').innerHTML = html;
  openModal('historyModal');
}

function esc(s) {
  return String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
}

function openBookingModal() {
  openModal('bookingModal');
  calcBookingTotal('bkRoom', 'bkIn', 'bkOut', 'bkTotalOut', 'bkNightsOut');
}

function openEditBookingModal(b) {
  document.getElementById('ebId').value = b.id;
  document.getElementById('ebIn').value = b.check_in;
  document.getElementById('ebOut').value = b.check_out;
  document.getElementById('ebGuests').value = b.guests;
  document.getElementById('ebStatus').value = b.status;
  document.getElementById('ebPay').value = b.payment_status;
  document.getElementById('ebNotes').value = b.special_requests || '';
  openModal('editBookingModal');
}

function calcBookingTotal(roomSelId, inId, outId, totId, nightId) {
  const sel = document.getElementById(roomSelId);
  const d1 = new Date(document.getElementById(inId)?.value);
  const d2 = new Date(document.getElementById(outId)?.value);
  if (!sel || isNaN(d1) || isNaN(d2)) return;
  const opt = sel.options[sel.selectedIndex];
  const rate = parseFloat(opt?.dataset.price || 0);
  const nights = Math.max(1, Math.round((d2 - d1) / 86400000));
  const sub = rate * nights;
  const tot = sub + (sub * TAX_RATE / 100);
  document.getElementById(nightId).textContent = nights + ' night(s) × ' + fmtMoney(rate) + ' + ' + TAX_RATE + '% tax';
  document.getElementById(totId).textContent = fmtMoney(tot);
}

function openOrderModal() { openModal('orderModal'); }

function openStaffModal(s) {
  document.getElementById('staffModalTitle').textContent = s ? 'Edit Employee' : 'Add Employee';
  document.getElementById('stId').value = s ? s.id : 0;
  document.getElementById('stCode').value = s ? s.employee_code : '';
  document.getElementById('stName').value = s ? s.full_name : '';
  document.getElementById('stRole').value = s ? s.role_title : '';
  document.getElementById('stDept').value = s ? s.department : 'Front Office';
  document.getElementById('stEmail').value = s ? s.email : '';
  document.getElementById('stPhone').value = s ? (s.phone || '') : '';
  document.getElementById('stShift').value = s ? s.shift : 'Morning';
  document.getElementById('stSalary').value = s ? s.salary : 4000;
  document.getElementById('stHire').value = s ? (s.hire_date || '') : '';
  document.getElementById('stStatus').value = s ? s.status : 'Active';
  const showLogin = !s;
  document.getElementById('stLoginWrap1').style.display = showLogin ? '' : 'none';
  document.getElementById('stLoginWrap2').style.display = showLogin ? '' : 'none';
  openModal('staffModal');
}

function openTaskModal(t) {
  document.getElementById('taskModalTitle').textContent = t ? 'Edit Task' : 'Assign Staff Task';
  document.getElementById('tkId').value = t ? t.id : 0;
  document.getElementById('tkTitle').value = t ? t.title : '';
  document.getElementById('tkStaff').value = t ? (t.staff_id || '') : '';
  document.getElementById('tkCat').value = t ? t.category : 'Front Office';
  document.getElementById('tkPrio').value = t ? t.priority : 'Medium';
  document.getElementById('tkStat').value = t ? t.status : 'Pending';
  document.getElementById('tkDue').value = t ? (t.due_date || '') : '';
  document.getElementById('tkNotes').value = t ? (t.notes || '') : '';
  openModal('taskModal');
}

function openUserModal(u) {
  document.getElementById('userModalTitle').textContent = u ? 'Edit User @' + u.username : 'Create User Account';
  document.getElementById('usId').value = u ? u.id : 0;
  document.getElementById('usUname').value = u ? u.username : '';
  document.getElementById('usName').value = u ? u.full_name : '';
  document.getElementById('usEmail').value = u ? u.email : '';
  document.getElementById('usPhone').value = u ? (u.phone || '') : '';
  document.getElementById('usRole').value = u ? u.role : 'staff';
  document.getElementById('usStatus').value = u ? u.status : 'active';
  document.getElementById('usPass').value = '';
  document.getElementById('usPass').required = !u;
  openModal('userModal');
}

// Customer Suite Reservation Calculator
let activeGuestRoomRate = 0;
function openGuestReserveModal(room) {
  activeGuestRoomRate = parseFloat(room.price_per_night || 0);
  document.getElementById('grRoomId').value = room.id;
  document.getElementById('grTitle').textContent = 'Reserve Room #' + room.room_number + ' — ' + room.title;
  document.getElementById('grGuests').max = room.capacity || 6;
  openModal('guestReserveModal');
  calcGuestReserve();
}
function calcGuestReserve() {
  const d1 = new Date(document.getElementById('grIn')?.value);
  const d2 = new Date(document.getElementById('grOut')?.value);
  if (isNaN(d1) || isNaN(d2)) return;
  const nights = Math.max(1, Math.round((d2 - d1) / 86400000));
  const sub = activeGuestRoomRate * nights;
  const tot = sub + (sub * TAX_RATE / 100);
  document.getElementById('grNightsOut').textContent = nights + ' night(s) × ' + fmtMoney(activeGuestRoomRate) + ' + ' + TAX_RATE + '% tax';
  document.getElementById('grTotalOut').textContent = fmtMoney(tot);
}

// Customer Dining Cart
let guestCart = [];
function addToCart(id, name, price) {
  const found = guestCart.find(i => i.id === id);
  if (found) found.qty += 1;
  else guestCart.push({ id, name, price: Number(price), qty: 1 });
  renderCartBadge();
}
function renderCartBadge() {
  const totalQty = guestCart.reduce((s, i) => s + i.qty, 0);
  const fab = document.getElementById('cartFab');
  const badge = document.getElementById('cartCountBadge');
  if (fab && badge) {
    badge.textContent = totalQty;
    fab.style.display = totalQty > 0 ? 'inline-flex' : 'none';
  }
}
function openCartModal() {
  renderCartBody();
  openModal('cartModal');
}
function renderCartBody() {
  const list = document.getElementById('cartItemsList');
  if (!list) return;
  if (!guestCart.length) {
    list.innerHTML = '<div class="empty-state" style="padding:1.2rem;"><p>Your order bag is empty.</p></div>';
    document.getElementById('cartTotalOut').textContent = fmtMoney(0);
    document.getElementById('cartJsonInput').value = '[]';
    return;
  }
  let total = 0;
  list.innerHTML = guestCart.map((item, idx) => {
    const sub = item.price * item.qty;
    total += sub;
    return `<div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px;border:1px solid var(--border);border-radius:10px;background:var(--bg-soft);">
      <div><strong>${esc(item.name)}</strong><div class="cell-sub">${fmtMoney(item.price)} each</div></div>
      <div style="display:flex;align-items:center;gap:6px;">
        <button type="button" class="btn btn-outline btn-sm btn-icon" onclick="changeCartQty(${idx},-1)">−</button>
        <strong style="min-width:22px;text-align:center;">${item.qty}</strong>
        <button type="button" class="btn btn-outline btn-sm btn-icon" onclick="changeCartQty(${idx},1)">+</button>
        <span class="money-cell" style="min-width:68px;text-align:right;">${fmtMoney(sub)}</span>
      </div>
    </div>`;
  }).join('');
  document.getElementById('cartTotalOut').textContent = fmtMoney(total);
  document.getElementById('cartJsonInput').value = JSON.stringify(guestCart.map(i => ({ id: i.id, qty: i.qty })));
}
function changeCartQty(idx, delta) {
  guestCart[idx].qty += delta;
  if (guestCart[idx].qty <= 0) guestCart.splice(idx, 1);
  renderCartBadge();
  renderCartBody();
}
function clearCart() {
  guestCart = [];
  renderCartBadge();
  renderCartBody();
  closeModal('cartModal');
}
</script>
</body>
</html>
