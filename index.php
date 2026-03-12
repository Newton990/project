<?php
session_start();

// --- CONFIGURATION ---
define('CURRENCY_SYMBOL', 'KSh');
define('PAYNECTA_API_KEY', 'demo_api_key_123'); // Replace with live key from paynecta.co.ke
define('PAYNECTA_EMAIL', 'test@example.com');    // Your Paynecta account email
define('PAYNECTA_LINK_CODE', 'DEMO123');        // Your Paynecta Link/Till Code

// --- MOCK DATA INITIALIZATION ---
if (!isset($_SESSION['products'])) {
    $_SESSION['products'] = [
        ['id' => 1, 'name' => 'Handcrafted Clay Vase', 'price' => 4500, 'vendor' => 'Earth & Fire Ceramics', 'image' => 'https://images.unsplash.com/photo-1610701596007-11502861dcfa?auto=format&fit=crop&w=600&q=80', 'description' => 'A beautiful, hand-thrown clay vase with a rustic glaze. Perfect for dried flowers or as a standalone centerpiece.'],
        ['id' => 2, 'name' => 'Woven Sisal Tote', 'price' => 7500, 'vendor' => 'Nairobi Weavers Co.', 'image' => 'https://images.unsplash.com/photo-1590736704728-f4730bb30770?auto=format&fit=crop&w=600&q=80', 'description' => 'Durable and stylish tote bag woven from natural sisal fibers. Features leather straps for comfortable carrying.'],
        ['id' => 3, 'name' => 'Organic Lavender Soap', 'price' => 1200, 'vendor' => 'Botanical Bliss', 'image' => 'https://images.unsplash.com/photo-1600857062241-98e5dba7f214?auto=format&fit=crop&w=600&q=80', 'description' => 'Cold-processed soap made with organic lavender essential oil and shea butter. Gentle on the skin and smells divine.'],
        ['id' => 4, 'name' => 'Carved Wooden Bowl', 'price' => 6500, 'vendor' => 'Timber & Tool', 'image' => 'https://images.unsplash.com/photo-1584346133934-a3afd2a33c4c?auto=format&fit=crop&w=600&q=80', 'description' => 'A unique, hand-carved bowl made from sustainably sourced olive wood.'],
    ];
}

if (!isset($_SESSION['users'])) {
    $_SESSION['users'] = [
        ['email' => 'test@example.com', 'password' => 'password123', 'name' => 'Demo User', 'role' => 'user'],
        ['email' => 'vendor@example.com', 'password' => 'password123', 'name' => 'Artisan Jane', 'role' => 'user'],
        ['email' => 'admin@artisanconnect.com', 'password' => 'admin123', 'name' => 'Admin Moderator', 'role' => 'admin']
    ];
}

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if (!isset($_SESSION['settings'])) {
    $_SESSION['settings'] = [
        'theme' => 'light',
        'accent' => 'amber',
        'font' => 'sans'
    ];
}

if (!isset($_SESSION['messages'])) {
    $_SESSION['messages'] = [];
}

if (!isset($_SESSION['reviews'])) {
    $_SESSION['reviews'] = [];
}

if (!isset($_SESSION['complaints'])) {
    $_SESSION['complaints'] = [];
}

if (!isset($_SESSION['orders'])) {
    $_SESSION['orders'] = [];
}

$flash = null;
if (isset($_SESSION['flash'])) {
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

// --- ACTIONS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'login') {
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        foreach ($_SESSION['users'] as $u) {
            if ($u['email'] === $email && $u['password'] === $password) {
                $_SESSION['user'] = $u;
                $_SESSION['flash'] = ['message' => "Welcome back, {$u['name']}!", 'type' => 'success'];
                header('Location: ?page=marketplace');
                exit;
            }
        }
        $_SESSION['flash'] = ['message' => "Invalid email or password", 'type' => 'error'];
    }

    if ($action === 'register') {
        $name = $_POST['name'] ?? '';
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        
        $exists = false;
        foreach ($_SESSION['users'] as $u) {
            if ($u['email'] === $email) { $exists = true; break; }
        }

        if ($exists) {
            $_SESSION['flash'] = ['message' => "Email already exists", 'type' => 'error'];
        } else {
            // Admin role for specific email
            $role = (str_contains($email, 'admin@artisanconnect.com')) ? 'admin' : 'user';
            $newUser = ['name' => $name, 'email' => $email, 'password' => $password, 'role' => $role];
            $_SESSION['users'][] = $newUser;
            $_SESSION['user'] = $newUser;
            $_SESSION['flash'] = ['message' => "Account created successfully as " . ucfirst($role) . "!", 'type' => 'success'];
            header('Location: ?page=marketplace');
            exit;
        }
    }

    if ($action === 'logout') {
        unset($_SESSION['user']);
        $_SESSION['cart'] = [];
        $_SESSION['flash'] = ['message' => "Logged out successfully", 'type' => 'info'];
        header('Location: ?page=home');
        exit;
    }

    if ($action === 'add_to_cart') {
        $id = (int)($_POST['product_id'] ?? 0);
        $product = null;
        foreach ($_SESSION['products'] as $p) {
            if ($p['id'] === $id) { $product = $p; break; }
        }

        if ($product) {
            $found = false;
            foreach ($_SESSION['cart'] as &$item) {
                if ($item['id'] === $id) {
                    $item['quantity']++;
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                $product['quantity'] = 1;
                $_SESSION['cart'][] = $product;
            }
            $_SESSION['flash'] = ['message' => "{$product['name']} added to cart!", 'type' => 'success'];
        }
        header('Location: ' . $_SERVER['HTTP_REFERER']);
        exit;
    }

    if ($action === 'remove_from_cart') {
        $id = (int)($_POST['product_id'] ?? 0);
        $_SESSION['cart'] = array_filter($_SESSION['cart'], function($item) use ($id) {
            return $item['id'] !== $id;
        });
        $_SESSION['flash'] = ['message' => "Item removed from cart", 'type' => 'info'];
        header('Location: ?page=cart');
        exit;
    }

    if ($action === 'checkout') {
        $_SESSION['cart'] = [];
        $_SESSION['flash'] = ['message' => "Order placed successfully!", 'type' => 'success'];
        header('Location: ?page=home');
        exit;
    }

    if ($action === 'process_paynecta_checkout') {
        $phone = $_POST['phone'] ?? '';
        if (empty($phone)) {
            $_SESSION['flash'] = ['message' => "Please enter a valid phone number", 'type' => 'error'];
            header('Location: ?page=cart');
            exit;
        }
        
        // Format phone to 254... if it starts with 0 or is 9 digits
        $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($cleanPhone) === 9) $cleanPhone = '254' . $cleanPhone;
        elseif (str_starts_with($cleanPhone, '0')) $cleanPhone = '254' . substr($cleanPhone, 1);
        
        $total = array_reduce($_SESSION['cart'], function($sum, $item) { return $sum + ($item['price'] * $item['quantity']); }, 0);
        
        $payload = json_encode([
            "code" => PAYNECTA_LINK_CODE,
            "mobile_number" => $cleanPhone,
            "amount" => $total
        ]);

        $ch = curl_init('https://paynecta.co.ke/api/v1/payment/initialize');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'X-API-Key: ' . PAYNECTA_API_KEY,
            'X-User-Email: ' . PAYNECTA_EMAIL
        ]);
        
        $response = curl_exec($ch);
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $res = json_decode($response, true);

        if ($httpcode == 200 && isset($res['success']) && $res['success']) {
            $_SESSION['transaction_ref'] = $res['data']['transaction_reference'];
            header('Location: ?page=payment_processing');
        } else {
            // Check if user is using default demo keys to allow simulation
            if (PAYNECTA_API_KEY === 'demo_api_key_123') {
                $_SESSION['transaction_ref'] = 'MOCK_' . time();
                header('Location: ?page=payment_processing');
            } else {
                $msg = $res['message'] ?? 'Payment initiation failed. Please check your API keys.';
                $_SESSION['flash'] = ['message' => $msg, 'type' => 'error'];
                header('Location: ?page=cart');
            }
        }
        exit;
    }

    if ($action === 'check_payment_status') {
        $ref = $_POST['transaction_ref'] ?? '';
        if (empty($ref)) {
            echo json_encode(['status' => 'error', 'message' => 'No reference provided']);
            exit;
        }

        // Handle mock scenario
        if (strpos($ref, 'MOCK_') === 0) {
            // Simulate processing time
            if (!isset($_SESSION['mock_pay_start'])) {
                $_SESSION['mock_pay_start'] = time();
            }
            if (time() - $_SESSION['mock_pay_start'] > 5) {
                if (!empty($_SESSION['cart'])) {
                    $_SESSION['orders'][] = [
                        'id' => time(),
                        'date' => date('M j, Y'),
                        'items' => $_SESSION['cart'],
                        'total' => array_reduce($_SESSION['cart'], function($sum, $item) { return $sum + ($item['price'] * $item['quantity']); }, 0),
                        'ref' => $_SESSION['transaction_ref']
                    ];
                }
                $_SESSION['cart'] = [];
                unset($_SESSION['transaction_ref']);
                unset($_SESSION['mock_pay_start']);
                $_SESSION['flash'] = ['message' => "Payment received! Your order has been placed.", 'type' => 'success'];
                echo json_encode(['status' => 'completed']);
            } else {
                echo json_encode(['status' => 'pending']);
            }
            exit;
        }

        $ch = curl_init('https://paynecta.co.ke/api/v1/payment/status?transaction_reference=' . urlencode($ref));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'X-API-Key: ' . PAYNECTA_API_KEY,
            'X-User-Email: ' . PAYNECTA_EMAIL
        ]);
        
        $response = curl_exec($ch);
        curl_close($ch);
        $res = json_decode($response, true);

        if (isset($res['success']) && $res['success']) {
            $status = $res['data']['status'];
            if ($status === 'completed') {
                if (!empty($_SESSION['cart'])) {
                    $_SESSION['orders'][] = [
                        'id' => time(),
                        'date' => date('M j, Y'),
                        'items' => $_SESSION['cart'],
                        'total' => array_reduce($_SESSION['cart'], function($sum, $item) { return $sum + ($item['price'] * $item['quantity']); }, 0),
                        'ref' => $_SESSION['transaction_ref']
                    ];
                }
                $_SESSION['cart'] = [];
                unset($_SESSION['transaction_ref']);
                $_SESSION['flash'] = ['message' => "Payment received! Your order has been placed.", 'type' => 'success'];
                echo json_encode(['status' => 'completed']);
            } elseif ($status === 'failed' || $status === 'cancelled') {
                unset($_SESSION['transaction_ref']);
                $_SESSION['flash'] = ['message' => "Payment " . $status . ". " . ($res['data']['failure_reason'] ?? ''), 'type' => 'error'];
                echo json_encode(['status' => 'failed']);
            } else {
                echo json_encode(['status' => 'pending']);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'API Error']);
        }
        exit;
    }


    if ($action === 'upload_product') {
        $name = $_POST['name'] ?? '';
        $price = (float)($_POST['price'] ?? 0);
        $vendor = $_POST['vendor'] ?? '';
        $description = $_POST['description'] ?? '';
        $image = $_POST['image'] ?? 'https://images.unsplash.com/photo-1594235048794-fae856897103?auto=format&fit=crop&w=600&q=80';

        $newProduct = [
            'id' => count($_SESSION['products']) + 1,
            'name' => $name,
            'price' => $price,
            'vendor' => $vendor,
            'image' => $image,
            'description' => $description
        ];
        array_unshift($_SESSION['products'], $newProduct);
        $_SESSION['flash'] = ['message' => "Product listed successfully!", 'type' => 'success'];
        header('Location: ?page=marketplace');
        exit;
    }

    if ($action === 'update_settings') {
        $_SESSION['settings']['theme'] = $_POST['theme'] ?? 'light';
        $_SESSION['settings']['accent'] = $_POST['accent'] ?? 'amber';
        $_SESSION['settings']['font'] = $_POST['font'] ?? 'sans';
        $_SESSION['flash'] = ['message' => "Settings updated!", 'type' => 'success'];
        header('Location: ?page=settings');
        exit;
    }

    if ($action === 'send_message') {
        $sender = $user['email'];
        $recipient = $_POST['recipient'];
        $content = $_POST['content'];
        $product_id = $_POST['product_id'] ?? null;

        $_SESSION['messages'][] = [
            'id' => time(),
            'sender' => $sender,
            'recipient' => $recipient,
            'content' => $content,
            'product_id' => $product_id,
            'timestamp' => date('H:i'),
            'read' => false
        ];
        $_SESSION['flash'] = ['message' => "Message sent!", 'type' => 'success'];
        header('Location: ' . ($_POST['redirect'] ?? '?page=messages'));
        exit;
    }

    if ($action === 'delete_message' && $user['role'] === 'admin') {
        $msg_id = (int)$_POST['message_id'];
        $_SESSION['messages'] = array_filter($_SESSION['messages'], fn($m) => $m['id'] !== $msg_id);
        $_SESSION['flash'] = ['message' => "Message deleted by admin.", 'type' => 'success'];
        header('Location: ?page=admin');
        exit;
    }

    if ($action === 'submit_review') {
        $_SESSION['reviews'][] = [
            'id' => time(),
            'product_id' => (int)$_POST['product_id'],
            'user' => $user['name'],
            'stars' => (int)$_POST['stars'],
            'comment' => $_POST['comment'],
            'date' => date('M d, Y')
        ];
        $_SESSION['flash'] = ['message' => "Review submitted!", 'type' => 'success'];
        header('Location: ' . $_SERVER['HTTP_REFERER']);
        exit;
    }

    if ($action === 'submit_complaint') {
        $_SESSION['complaints'][] = [
            'id' => time(),
            'product_id' => (int)$_POST['product_id'],
            'user' => $user['email'],
            'reason' => $_POST['reason'],
            'status' => 'Pending',
            'date' => date('M d, Y')
        ];
        $_SESSION['flash'] = ['message' => "Complaint filed. Our team will review it.", 'type' => 'success'];
        header('Location: ?page=complaints');
        exit;
    }

    if ($action === 'resolve_complaint' && $user['role'] === 'admin') {
        $id = (int)$_POST['id'];
        foreach ($_SESSION['complaints'] as &$c) {
            if ($c['id'] === $id) { $c['status'] = 'Resolved'; break; }
        }
        $_SESSION['flash'] = ['message' => "Complaint marked as resolved.", 'type' => 'success'];
        header('Location: ?page=admin');
        exit;
    }
}

// --- ROUTING ---
$page = $_GET['page'] ?? 'home';
$user = $_SESSION['user'] ?? null;
$cart_count = array_reduce($_SESSION['cart'], function($sum, $item) { return $sum + $item['quantity']; }, 0);
$cart_total = array_reduce($_SESSION['cart'], function($sum, $item) { return $sum + ($item['price'] * $item['quantity']); }, 0);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ArtisanConnect | Handmade with Heart</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Outfit', sans-serif; }
        .glass { background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(12px); }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        
        <?php
        $settings = $_SESSION['settings'];
        $accents = [
            'amber' => ['bg' => 'bg-amber-600', 'text' => 'text-amber-600', 'border' => 'border-amber-600', 'hover' => 'hover:bg-amber-700', 'raw' => '#d97706'],
            'emerald' => ['bg' => 'bg-emerald-600', 'text' => 'text-emerald-600', 'border' => 'border-emerald-600', 'hover' => 'hover:bg-emerald-700', 'raw' => '#059669'],
            'indigo' => ['bg' => 'bg-indigo-600', 'text' => 'text-indigo-600', 'border' => 'border-indigo-600', 'hover' => 'hover:bg-indigo-700', 'raw' => '#4f46e5'],
            'rose' => ['bg' => 'bg-rose-600', 'text' => 'text-rose-600', 'border' => 'border-rose-600', 'hover' => 'hover:bg-rose-700', 'raw' => '#e11d48'],
            'slate' => ['bg' => 'bg-slate-700', 'text' => 'text-slate-700', 'border' => 'border-slate-700', 'hover' => 'hover:bg-slate-800', 'raw' => '#334155'],
        ];
        $current_accent = $accents[$settings['accent']] ?? $accents['amber'];
        ?>

        :root {
            --accent-primary: <?= $current_accent['raw'] ?>;
            --accent-soft: <?= $current_accent['raw'] ?>22;
        }

        .text-accent { color: var(--accent-primary); }
        .bg-accent { background-color: var(--accent-primary); }
        .border-accent { border-color: var(--accent-primary); }
        .hover-bg-accent:hover { filter: brightness(0.9); }

        <?php if ($settings['theme'] === 'dark'): ?>
        body { background-color: #0c0a09; color: #f5f5f4; }
        .bg-white { background-color: #171717 !important; color: #f5f5f4; }
        .text-stone-900 { color: #fafaf9 !important; }
        .text-stone-800 { color: #f5f5f4 !important; }
        .text-stone-600 { color: #d6d3d1 !important; }
        .text-stone-500 { color: #a8a29e !important; }
        .bg-stone-50 { background-color: #0c0a09 !important; }
        .bg-stone-100 { background-color: #1c1917 !important; }
        .border-stone-100 { border-color: #292524 !important; }
        .border-stone-200 { border-color: #44403c !important; }
        <?php endif; ?>

        <?php if ($settings['font'] === 'serif'): ?>
        body { font-family: 'Playfair Display', serif; }
        <?php elseif ($settings['font'] === 'mono'): ?>
        body { font-family: 'JetBrains Mono', monospace; }
        <?php endif; ?>
        
    </style>
</head>
<body class="bg-stone-50 text-stone-900 min-h-screen flex flex-col">

    <!-- Navbar -->
    <nav class="bg-white/80 border-b border-stone-100 sticky top-0 z-50 backdrop-blur-md">
        <div class="max-w-7xl mx-auto px-4 h-16 flex items-center justify-between">
            <a href="?page=home" class="flex items-center gap-2 text-xl font-bold text-stone-800">
                <div class="bg-accent p-1.5 rounded-lg text-white">
                    <i data-lucide="store" size="20"></i>
                </div>
                ArtisanConnect
            </a>
            <div class="flex items-center gap-6">
                <?php if ($user): ?>
                    <?php if ($user['role'] === 'admin'): ?>
                        <a href="?page=admin" class="text-sm font-bold transition <?= $page === 'admin' ? 'text-accent' : 'text-red-500 hover:text-red-600' ?>">Admin Panel</a>
                    <?php endif; ?>
                    <a href="?page=marketplace" class="text-sm font-medium transition <?= $page === 'marketplace' ? 'text-accent' : 'text-stone-500 hover:text-accent' ?>">Marketplace</a>
                    <a href="?page=vendor" class="text-sm font-medium transition <?= $page === 'vendor' ? 'text-accent' : 'text-stone-500 hover:text-accent' ?>">Vendor Hub</a>
                    <a href="?page=messages" class="p-2 text-stone-500 hover:text-accent transition relative" title="Messages">
                        <i data-lucide="message-square" size="20"></i>
                        <?php 
                        $unread = count(array_filter($_SESSION['messages'], fn($m) => ($m['recipient'] ?? '') === $user['email'] && !$m['read']));
                        if ($unread > 0): ?>
                            <span class="absolute top-0 right-0 bg-red-500 text-white text-[10px] font-bold h-4 w-4 rounded-full flex items-center justify-center"><?= $unread ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="?page=complaints" class="p-2 text-stone-500 hover:text-accent transition relative" title="Complaints">
                        <i data-lucide="alert-circle" size="20"></i>
                    </a>
                    <a href="?page=settings" class="p-2 text-stone-500 hover:text-accent transition relative" title="Settings">
                        <i data-lucide="settings" size="20"></i>
                    </a>
                    <a href="?page=cart" class="p-2 text-stone-500 hover:text-accent transition relative">
                        <i data-lucide="shopping-cart" size="20"></i>
                        <?php if ($cart_count > 0): ?>
                            <span class="absolute top-0 right-0 bg-accent text-white text-[10px] font-bold h-4 w-4 rounded-full flex items-center justify-center"><?= $cart_count ?></span>
                        <?php endif; ?>
                    </a>
                    <div class="h-6 w-[1px] bg-stone-200"></div>
                    <form action="" method="POST" class="inline">
                        <input type="hidden" name="action" value="logout">
                        <button type="submit" class="text-stone-500 hover:text-red-500 transition flex items-center gap-1 text-sm font-medium">
                            <i data-lucide="log-out" size="16"></i> Logout
                        </button>
                    </form>
                <?php else: ?>
                    <a href="?page=login" class="text-sm font-medium text-stone-600 hover:text-stone-900 transition">Login</a>
                    <a href="?page=register" class="bg-stone-900 text-white px-5 py-2 rounded-full text-sm font-bold hover:bg-stone-800 transition">Join Now</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Flash Message -->
    <?php if ($flash): ?>
    <div id="flash-msg" class="fixed top-20 left-1/2 -translate-x-1/2 z-[60] w-full max-w-sm px-4 pointer-events-none fade-in">
        <div class="p-4 rounded-2xl shadow-2xl flex items-center gap-3 <?= $flash['type'] === 'success' ? 'bg-green-600' : ($flash['type'] === 'error' ? 'bg-red-600' : 'bg-stone-800') ?> text-white">
            <i data-lucide="<?= $flash['type'] === 'success' ? 'check-circle' : 'info' ?>" size="20"></i>
            <span class="font-medium text-sm"><?= $flash['message'] ?></span>
        </div>
    </div>
    <script>setTimeout(() => { document.getElementById('flash-msg').style.display = 'none'; }, 3000);</script>
    <?php endif; ?>

    <main class="max-w-7xl mx-auto px-4 py-12 flex-grow w-full">
        
        <?php if ($page === 'home'): ?>
            <div class="space-y-12 fade-in">
                <div class="bg-stone-900 rounded-[2.5rem] p-12 md:p-24 text-center relative overflow-hidden">
                    <div class="relative z-10">
                        <h1 class="text-4xl md:text-7xl font-black text-white mb-6">Handmade with Heart.</h1>
                        <p class="text-stone-400 text-lg max-w-xl mx-auto mb-10">Connect directly with local makers and bring unique, high-quality artisanal goods into your home.</p>
                        <div class="flex flex-wrap justify-center gap-4">
                            <a href="?page=<?= $user ? 'marketplace' : 'login' ?>" class="bg-accent text-white px-10 py-4 rounded-full font-bold transition flex items-center gap-2 group hover-bg-accent shadow-lg shadow-accent/20">
                                Explore Market <i data-lucide="arrow-right" size="18" class="group-hover:translate-x-1 transition-transform"></i>
                            </a>
                            <a href="?page=<?= $user ? 'vendor' : 'login' ?>" class="bg-white/10 hover:bg-white/20 text-white px-10 py-4 rounded-full font-bold transition">
                                Start Selling
                            </a>
                        </div>
                    </div>
                    <div class="absolute top-0 left-0 w-full h-full opacity-30 bg-[radial-gradient(circle_at_center,_var(--tw-gradient-stops))] from-accent/20 via-transparent to-transparent"></div>
                </div>

                <?php if ($user && !empty($_SESSION['orders'])): ?>
                <!-- Order History Section -->
                <div class="mt-16">
                    <div class="flex items-center justify-between mb-8">
                        <h2 class="text-3xl font-black text-stone-900">Your Recent Orders</h2>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <?php foreach (array_reverse($_SESSION['orders']) as $order): ?>
                            <div class="bg-white p-6 rounded-[2rem] border border-stone-100 shadow-sm hover:shadow-md transition-all">
                                <div class="flex justify-between items-start mb-6 border-b border-stone-50 pb-4">
                                    <div>
                                        <p class="text-stone-500 text-sm font-medium mb-1">Order #<?= $order['id'] ?></p>
                                        <p class="font-bold text-stone-900"><?= $order['date'] ?></p>
                                        <p class="text-xs text-stone-400 font-mono mt-2 bg-stone-50 inline-block px-2 py-1 rounded-md">Ref: <?= $order['ref'] ?></p>
                                    </div>
                                    <div class="text-right">
                                        <p class="font-black text-stone-900 text-xl"><?= CURRENCY_SYMBOL ?> <?= number_format($order['total'], 0) ?></p>
                                        <span class="inline-block mt-2 px-3 py-1 bg-green-50 text-green-600 border border-green-200 text-xs font-bold rounded-full flex items-center gap-1">
                                            <i data-lucide="check-circle-2" size="12"></i> Completed
                                        </span>
                                    </div>
                                </div>
                                <div class="space-y-3">
                                    <?php foreach ($order['items'] as $item): ?>
                                        <div class="flex items-center gap-4 bg-stone-50 p-3 rounded-2xl">
                                            <div class="h-14 w-14 rounded-xl bg-white border border-stone-100 overflow-hidden flex-shrink-0">
                                                <img src="<?= $item['image'] ?>" alt="<?= $item['name'] ?>" class="h-full w-full object-cover">
                                            </div>
                                            <div class="flex-grow">
                                                <p class="font-bold text-sm text-stone-900 leading-tight"><?= $item['name'] ?></p>
                                                <p class="text-xs text-stone-500 mt-1">Qty: <?= $item['quantity'] ?></p>
                                            </div>
                                            <div class="text-right">
                                                <p class="font-bold text-sm text-stone-600"><?= CURRENCY_SYMBOL ?> <?= number_format($item['price'] * $item['quantity'], 0) ?></p>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

        <?php elseif ($page === 'login'): ?>
            <div class="max-w-md mx-auto py-12 fade-in">
                <div class="text-center mb-8">
                    <h2 class="text-3xl font-bold text-stone-900">Welcome Back</h2>
                    <p class="text-stone-500">Sign in to access the artisan marketplace.</p>
                </div>
                <form action="" method="POST" class="bg-white p-8 rounded-3xl border border-stone-100 shadow-sm space-y-6">
                    <input type="hidden" name="action" value="login">
                    <div class="space-y-2">
                        <label class="text-sm font-bold text-stone-700">Email Address</label>
                        <div class="relative">
                            <i data-lucide="mail" class="absolute left-4 top-1/2 -translate-y-1/2 text-stone-400" size="18"></i>
                            <input type="email" name="email" required class="w-full pl-12 pr-4 py-3 bg-stone-50 border border-stone-200 rounded-xl outline-none focus:ring-2 focus:ring-accent/20 focus:border-accent transition-all" placeholder="you@example.com">
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="text-sm font-bold text-stone-700">Password</label>
                        <div class="relative">
                            <i data-lucide="lock" class="absolute left-4 top-1/2 -translate-y-1/2 text-stone-400" size="18"></i>
                            <input type="password" name="password" required class="w-full pl-12 pr-4 py-3 bg-stone-50 border border-stone-200 rounded-xl outline-none focus:ring-2 focus:ring-accent/20 focus:border-accent transition-all" placeholder="••••••••">
                        </div>
                    </div>
                    <button type="submit" class="w-full bg-stone-900 text-white font-bold py-4 rounded-xl hover:bg-stone-800 transition">Sign In</button>
                    <p class="text-center text-sm text-stone-500">
                        Don't have an account? <a href="?page=register" class="text-accent font-bold">Register</a>
                    </p>
                </form>
            </div>

        <?php elseif ($page === 'register'): ?>
            <div class="max-w-md mx-auto py-12 fade-in">
                <div class="text-center mb-8">
                    <h2 class="text-3xl font-bold text-stone-900">Create Account</h2>
                    <p class="text-stone-500">Join our community of local artisans.</p>
                </div>
                <form action="" method="POST" class="bg-white p-8 rounded-3xl border border-stone-100 shadow-sm space-y-6">
                    <input type="hidden" name="action" value="register">
                    <div class="space-y-2">
                        <label class="text-sm font-bold text-stone-700">Full Name</label>
                        <div class="relative">
                            <i data-lucide="user" class="absolute left-4 top-1/2 -translate-y-1/2 text-stone-400" size="18"></i>
                            <input type="text" name="name" required class="w-full pl-12 pr-4 py-3 bg-stone-50 border border-stone-200 rounded-xl outline-none focus:ring-2 focus:ring-accent/20" placeholder="John Doe">
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="text-sm font-bold text-stone-700">Email Address</label>
                        <div class="relative">
                            <i data-lucide="mail" class="absolute left-4 top-1/2 -translate-y-1/2 text-stone-400" size="18"></i>
                            <input type="email" name="email" required class="w-full pl-12 pr-4 py-3 bg-stone-50 border border-stone-200 rounded-xl outline-none focus:ring-2 focus:ring-accent/20" placeholder="you@example.com">
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="text-sm font-bold text-stone-700">Password</label>
                        <div class="relative">
                            <i data-lucide="lock" class="absolute left-4 top-1/2 -translate-y-1/2 text-stone-400" size="18"></i>
                            <input type="password" name="password" required class="w-full pl-12 pr-4 py-3 bg-stone-50 border border-stone-200 rounded-xl outline-none focus:ring-2 focus:ring-accent/20" placeholder="••••••••">
                        </div>
                    </div>
                    <button type="submit" class="w-full bg-stone-900 text-white font-bold py-4 rounded-xl hover:bg-stone-800 transition">Create Account</button>
                    <p class="text-center text-sm text-stone-500">
                        Already have an account? <a href="?page=login" class="text-accent font-bold">Login</a>
                    </p>
                </form>
            </div>

        <?php elseif ($user): // Protected Routes ?>
            
            <?php if ($page === 'marketplace'): ?>
                <div class="space-y-8 fade-in">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div>
                            <h2 class="text-3xl font-bold text-stone-900">The Marketplace</h2>
                            <p class="text-stone-500">Welcome, <?= htmlspecialchars($user['name']) ?>! Support local artisans today.</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                        <?php foreach ($_SESSION['products'] as $product): ?>
                            <div class="bg-white border border-stone-100 rounded-2xl overflow-hidden group hover:shadow-xl hover:shadow-stone-200/50 transition-all duration-300">
                                <div class="h-64 overflow-hidden relative">
                                    <img src="<?= $product['image'] ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" alt="<?= $product['name'] ?>">
                                    <div class="absolute top-3 left-3 bg-white/90 backdrop-blur px-2 py-1 rounded-md text-[10px] font-bold uppercase text-stone-600">
                                        <?= $product['vendor'] ?>
                                    </div>
                                </div>
                                <div class="p-5">
                                    <h3 class="font-bold text-stone-800 mb-1 truncate"><?= $product['name'] ?></h3>
                                    <p class="text-stone-400 text-xs mb-4 line-clamp-2"><?= $product['description'] ?></p>
                                    <div class="flex items-center justify-between">
                                        <span class="text-lg font-bold text-stone-900"><?= CURRENCY_SYMBOL ?> <?= number_format($product['price'], 0) ?></span>
                                        <div class="flex gap-2">
                                            <a href="?page=messages&contact=<?= urlencode($product['vendor_email'] ?? 'vendor@example.com') ?>&product=<?= $product['id'] ?>" class="p-2.5 rounded-xl border border-stone-200 text-stone-500 hover:text-accent transition">
                                                <i data-lucide="message-circle" size="18"></i>
                                            </a>
                                            <form action="" method="POST">
                                                <input type="hidden" name="action" value="add_to_cart">
                                                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                                <button type="submit" class="bg-accent text-white p-2.5 rounded-xl hover-bg-accent transition shadow-lg shadow-accent/20 active:scale-95">
                                                    <i data-lucide="plus" size="18"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                    <div class="mt-4 pt-4 border-t border-stone-50">
                                        <?php 
                                        $p_reviews = array_filter($_SESSION['reviews'], fn($r) => $r['product_id'] === $product['id']);
                                        $avg_rating = count($p_reviews) > 0 ? array_sum(array_column($p_reviews, 'stars')) / count($p_reviews) : 0;
                                        ?>
                                        <div class="flex items-center justify-between mb-4">
                                            <div class="flex items-center gap-1">
                                                <i data-lucide="star" size="14" class="<?= $avg_rating > 0 ? 'text-accent fill-accent' : 'text-stone-300' ?>"></i>
                                                <span class="text-xs font-bold text-stone-800"><?= $avg_rating > 0 ? number_format($avg_rating, 1) : 'No reviews' ?></span>
                                            </div>
                                            <button onclick="toggleReviews(<?= $product['id'] ?>)" class="text-[10px] font-black uppercase text-accent hover:underline tracking-widest">
                                                <?= count($p_reviews) ?> Reviews
                                            </button>
                                        </div>

                                        <!-- Reviews Expandable -->
                                        <div id="reviews-<?= $product['id'] ?>" class="hidden space-y-3 mt-4 animate-fadeIn">
                                            <?php foreach ($p_reviews as $rev): ?>
                                                <div class="bg-stone-50 p-3 rounded-xl">
                                                    <div class="flex justify-between items-center mb-1">
                                                        <span class="text-[10px] font-bold text-stone-800"><?= htmlspecialchars($rev['user']) ?></span>
                                                        <div class="flex text-accent">
                                                            <?php for($i=0; $i<$rev['stars']; $i++): ?><i data-lucide="star" size="8" class="fill-accent"></i><?php endfor; ?>
                                                        </div>
                                                    </div>
                                                    <p class="text-[10px] text-stone-500 italic">"<?= htmlspecialchars($rev['comment']) ?>"</p>
                                                </div>
                                            <?php endforeach; ?>
                                            
                                            <!-- Write Review Form -->
                                            <form action="" method="POST" class="pt-2 border-t border-stone-100">
                                                <input type="hidden" name="action" value="submit_review">
                                                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                                <div class="flex gap-1 mb-2">
                                                    <?php for($i=1; $i<=5; $i++): ?>
                                                        <label class="cursor-pointer">
                                                            <input type="radio" name="stars" value="<?= $i ?>" required class="hidden peer">
                                                            <i data-lucide="star" size="14" class="text-stone-300 peer-checked:text-accent peer-checked:fill-accent transition"></i>
                                                        </label>
                                                    <?php endfor; ?>
                                                </div>
                                                <input name="comment" required placeholder="Add a comment..." class="w-full text-[10px] bg-stone-50 border border-stone-100 rounded-lg p-2 outline-none focus:border-accent mb-2">
                                                <button type="submit" class="w-full bg-stone-900 text-white text-[10px] font-bold py-2 rounded-lg hover:bg-stone-800 transition">Post Review</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <script>
                    function toggleReviews(id) {
                        const el = document.getElementById('reviews-' + id);
                        el.classList.toggle('hidden');
                    }
                </script>

            <?php elseif ($page === 'vendor'): ?>
                <div class="max-w-3xl mx-auto fade-in">
                    <div class="mb-8">
                        <h2 class="text-3xl font-bold text-stone-900">Vendor Hub</h2>
                        <p class="text-stone-500">List a creation as <?= htmlspecialchars($user['name']) ?>.</p>
                    </div>
                    
                    <form action="" method="POST" class="bg-white border border-stone-100 rounded-3xl p-8 space-y-6 shadow-sm">
                        <input type="hidden" name="action" value="upload_product">
                        <input type="hidden" name="vendor" value="<?= htmlspecialchars($user['name']) ?>">
                        
                        <div class="relative group h-64 border-2 border-dashed border-stone-200 hover:border-accent rounded-2xl flex flex-col items-center justify-center transition-all bg-stone-50 overflow-hidden">
                            <div class="bg-white p-4 rounded-full shadow-sm text-stone-400 group-hover:scale-110 transition-transform mb-3">
                                <i data-lucide="upload" size="32"></i>
                            </div>
                            <p class="text-stone-600 font-medium text-center">Images are auto-generated for demo purposes<br><span class="text-xs text-stone-400 italic">Realistic upload simulation in progress</span></p>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <input name="name" required placeholder="Product Name" class="px-4 py-3 bg-stone-50 border border-stone-200 rounded-xl outline-none focus:ring-2 focus:ring-accent/20 focus:border-accent transition-all">
                            <input name="price" required type="number" step="1" placeholder="Price (KSh)" class="px-4 py-3 bg-stone-50 border border-stone-200 rounded-xl outline-none focus:ring-2 focus:ring-accent/20 focus:border-accent transition-all">
                        </div>

                        <textarea name="description" required placeholder="Product Story / Description" rows="4" class="w-full px-4 py-3 bg-stone-50 border border-stone-200 rounded-xl outline-none focus:ring-2 focus:ring-accent/20 focus:border-accent transition-all resize-none"></textarea>

                        <button type="submit" class="w-full bg-stone-900 hover:bg-stone-800 text-white font-bold py-4 rounded-xl transition-all shadow-lg active:scale-95">
                            Publish to Marketplace
                        </button>
                    </form>
                </div>

            <?php elseif ($page === 'cart'): ?>
                <div class="fade-in">
                    <h2 class="text-3xl font-bold mb-8">Your Cart</h2>
                    <?php if (empty($_SESSION['cart'])): ?>
                        <div class="bg-white rounded-3xl p-12 text-center border border-stone-100">
                            <i data-lucide="package" size="48" class="mx-auto text-stone-200 mb-4"></i>
                            <p class="text-stone-500 mb-6">Your cart is empty.</p>
                            <a href="?page=marketplace" class="inline-flex items-center gap-2 bg-accent text-white px-8 py-4 rounded-2xl font-bold hover-bg-accent transition shadow-lg shadow-accent/20">
                                Start Shopping <i data-lucide="chevron-right" size="18"></i>
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                            <div class="lg:col-span-2 space-y-4">
                                <?php foreach ($_SESSION['cart'] as $item): ?>
                                    <div class="bg-white p-6 rounded-3xl border border-stone-100 flex gap-6 items-center">
                                        <img src="<?= $item['image'] ?>" class="w-24 h-24 rounded-2xl object-cover">
                                        <div class="flex-grow">
                                            <h3 class="font-bold text-stone-900"><?= $item['name'] ?></h3>
                                            <p class="text-sm text-stone-400">Qty: <?= $item['quantity'] ?></p>
                                        </div>
                                        <div class="text-right flex flex-col items-end gap-2">
                                            <p class="font-bold text-lg"><?= CURRENCY_SYMBOL ?> <?= number_format($item['price'] * $item['quantity'], 0) ?></p>
                                            <form action="" method="POST">
                                                <input type="hidden" name="action" value="remove_from_cart">
                                                <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                                                <button type="submit" class="text-stone-400 hover:text-red-500 transition">
                                                    <i data-lucide="trash-2" size="18"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="bg-stone-900 text-white p-8 rounded-[3rem] h-fit sticky top-24">
                                <h3 class="text-xl font-bold mb-6 text-white">Summary</h3>
                                <div class="flex justify-between mb-4 opacity-60">
                                    <span>Subtotal</span>
                                    <span><?= CURRENCY_SYMBOL ?> <?= number_format($cart_total, 0) ?></span>
                                </div>
                                <div class="flex justify-between mb-8 text-2xl font-bold border-t border-white/10 pt-4 text-white">
                                    <span>Total</span>
                                    <span><?= CURRENCY_SYMBOL ?> <?= number_format($cart_total, 0) ?></span>
                                </div>
                                <form action="" method="POST" class="space-y-4">
                                    <input type="hidden" name="action" value="process_paynecta_checkout">
                                    
                                    <div class="space-y-3">
                                        <label class="block text-sm font-bold mb-2 text-stone-400">Payment Method</label>
                                        <div class="flex items-center gap-3 bg-white/5 p-4 rounded-xl border border-accent/50">
                                            <div class="bg-blue-500 p-2 rounded-lg text-white">
                                                <i data-lucide="shield-check" size="20"></i>
                                            </div>
                                            <div class="flex-grow">
                                                <p class="font-bold text-sm text-white">Paynecta Secure Gateway</p>
                                                <p class="text-[10px] opacity-60">Instant M-Pesa STK Push</p>
                                            </div>
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-bold mb-2 text-stone-400">Safaricom/M-Pesa Number</label>
                                        <div class="relative">
                                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-stone-500 font-bold">+254</span>
                                            <input type="tel" name="phone" required placeholder="712 345 678" 
                                                   class="w-full bg-white/5 border border-white/10 rounded-xl py-4 pl-16 pr-4 outline-none focus:border-accent transition text-white">
                                        </div>
                                    </div>

                                    <button type="submit" class="w-full bg-accent text-white font-bold py-4 rounded-xl hover-bg-accent transition shadow-lg shadow-accent/20 active:scale-95 flex items-center justify-center gap-2">
                                        Secure Checkout <i data-lucide="chevron-right" size="18"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

            <?php elseif ($page === 'settings'): ?>
                <div class="max-w-2xl mx-auto fade-in">
                    <div class="mb-10 flex items-center gap-4">
                        <div class="bg-accent p-3 rounded-2xl text-white">
                            <i data-lucide="palette" size="24"></i>
                        </div>
                        <div>
                            <h2 class="text-3xl font-black text-stone-900">Personalization</h2>
                            <p class="text-stone-500">Tailor ArtisanConnect to your taste</p>
                        </div>
                    </div>

                    <form action="" method="POST" class="space-y-8">
                        <input type="hidden" name="action" value="update_settings">
                        
                        <!-- Theme Mode -->
                        <div class="bg-white p-8 rounded-[2.5rem] border border-stone-100 shadow-sm transition-all hover:shadow-md">
                            <h3 class="text-lg font-bold text-stone-900 mb-6 flex items-center gap-2">
                                <i data-lucide="palette" size="18" class="text-accent"></i> Visual Experience
                            </h3>
                            <div class="flex p-1 bg-stone-100 rounded-2xl w-full max-w-sm">
                                <label class="flex-1 cursor-pointer">
                                    <input type="radio" name="theme" value="light" class="hidden peer" <?= $settings['theme'] === 'light' ? 'checked' : '' ?>>
                                    <div class="flex items-center justify-center gap-2 py-3 rounded-xl transition-all peer-checked:bg-white peer-checked:shadow-sm peer-checked:text-stone-900 text-stone-400 font-bold text-sm">
                                        <i data-lucide="sun" size="16"></i> Light
                                    </div>
                                </label>
                                <label class="flex-1 cursor-pointer">
                                    <input type="radio" name="theme" value="dark" class="hidden peer" <?= $settings['theme'] === 'dark' ? 'checked' : '' ?>>
                                    <div class="flex items-center justify-center gap-2 py-3 rounded-xl transition-all peer-checked:bg-white peer-checked:shadow-sm peer-checked:text-stone-900 text-stone-400 font-bold text-sm">
                                        <i data-lucide="moon" size="16"></i> Dark
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Accent Color -->
                        <div class="bg-white p-8 rounded-[2.5rem] border border-stone-100 shadow-sm transition-all hover:shadow-md">
                            <h3 class="text-lg font-bold text-stone-900 mb-6 flex items-center gap-2">
                                <i data-lucide="swatchbook" size="18" class="text-accent"></i> Accent Color
                            </h3>
                            <div class="flex flex-wrap gap-4">
                                <?php foreach ($accents as $key => $color): ?>
                                    <label class="cursor-pointer">
                                        <input type="radio" name="accent" value="<?= $key ?>" class="hidden peer" <?= $settings['accent'] === $key ? 'checked' : '' ?>>
                                        <div class="w-12 h-12 rounded-full <?= $color['bg'] ?> border-4 border-transparent peer-checked:border-white peer-checked:ring-2 peer-checked:ring-stone-900/10 transition-all transform peer-checked:scale-110 shadow-lg"></div>
                                        <span class="block text-[10px] text-center mt-2 font-bold text-stone-400 uppercase"><?= $key ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Typography -->
                        <div class="bg-white p-8 rounded-[2.5rem] border border-stone-100 shadow-sm transition-all hover:shadow-md">
                            <h3 class="text-lg font-bold text-stone-900 mb-6 flex items-center gap-2">
                                <i data-lucide="type" size="18" class="text-accent"></i> Typography
                            </h3>
                            <div class="space-y-3">
                                <?php
                                $fonts = [
                                    'sans' => ['name' => 'Inter Sans', 'desc' => 'Modern and clean for high readability'],
                                    'serif' => ['name' => 'Playfair Serif', 'desc' => 'Elegant and sophisticated artisan feel'],
                                    'mono' => ['name' => 'JetBrains Mono', 'desc' => 'Distinctive, structural and focused']
                                ];
                                ?>
                                <?php foreach ($fonts as $key => $font): ?>
                                    <label class="cursor-pointer block group">
                                        <input type="radio" name="font" value="<?= $key ?>" class="hidden peer" <?= $settings['font'] === $key ? 'checked' : '' ?>>
                                        <div class="p-4 rounded-xl border border-stone-100 peer-checked:border-accent peer-checked:bg-accent/5 transition-all flex items-center justify-between">
                                            <div>
                                                <p class="font-bold text-stone-800" style="font-family: <?= $key === 'serif' ? 'serif' : ($key === 'mono' ? 'monospace' : 'sans-serif') ?>"><?= $font['name'] ?></p>
                                                <p class="text-xs text-stone-400"><?= $font['desc'] ?></p>
                                            </div>
                                            <div class="w-5 h-5 rounded-full border-2 border-stone-200 flex items-center justify-center peer-checked:border-accent">
                                                <div class="w-2.5 h-2.5 bg-accent rounded-full opacity-0 peer-checked:opacity-100 transition-opacity"></div>
                                            </div>
                                        </div>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <button type="submit" class="w-full bg-stone-900 text-white font-bold py-5 rounded-3xl hover:bg-stone-800 transition-all shadow-xl active:scale-[0.98]">
                            Save Visual Settings
                        </button>
                    </form>
                    
                    <script>
                        // Auto-submit settings form immediately when an option is selected
                        document.querySelectorAll('input[name="theme"], input[name="accent"], input[name="font"]').forEach(input => {
                            input.addEventListener('change', function() {
                                this.closest('form').submit();
                            });
                        });
                    </script>
                </div>

            <?php elseif ($page === 'payment_processing'): ?>
                <div class="max-w-md mx-auto py-24 fade-in text-center">
                    <div class="bg-white p-12 rounded-[3.5rem] border border-stone-100 shadow-sm space-y-8 relative overflow-hidden">
                        
                        <div id="processing-state" class="space-y-6">
                            <div class="relative w-24 h-24 mx-auto">
                                <div class="absolute inset-0 border-4 border-stone-100 rounded-full"></div>
                                <div class="absolute inset-0 border-4 border-accent rounded-full border-t-transparent animate-spin"></div>
                                <div class="absolute inset-0 flex items-center justify-center bg-white rounded-full m-1 border border-stone-100 shadow-sm">
                                    <i data-lucide="smartphone" size="32" class="text-accent animate-pulse"></i>
                                </div>
                            </div>
                            <div>
                                <h2 class="text-2xl font-black text-stone-900 mb-2">Paynecta Gateway</h2>
                                <p class="text-stone-500 text-sm leading-relaxed">Follow the M-Pesa prompt on your phone and enter your PIN to authorize this transaction.</p>
                            </div>
                            <div class="bg-stone-50 p-4 rounded-2xl border border-stone-100 text-xs text-stone-600 font-mono">
                                Request ID: <b><?= htmlspecialchars($_SESSION['transaction_ref'] ?? 'N/A') ?></b>
                            </div>
                        </div>

                        <div class="flex justify-center gap-2">
                            <div class="w-2 h-2 rounded-full bg-stone-300 animate-bounce" style="animation-delay: 0ms"></div>
                            <div class="w-2 h-2 rounded-full bg-stone-300 animate-bounce" style="animation-delay: 150ms"></div>
                            <div class="w-2 h-2 rounded-full bg-stone-300 animate-bounce" style="animation-delay: 300ms"></div>
                        </div>
                    </div>
                </div>
                
                <script>
                    let pollInterval;
                    
                    function checkStatus() {
                        const formData = new FormData();
                        formData.append('action', 'check_payment_status');
                        formData.append('transaction_ref', '<?= $_SESSION['transaction_ref'] ?? '' ?>');

                        fetch('index.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(r => r.json())
                        .then(data => {
                            if (data.status === 'completed') {
                                clearInterval(pollInterval);
                                window.location.href = '?page=home';
                            } else if (data.status === 'failed' || data.status === 'error') {
                                clearInterval(pollInterval);
                                window.location.href = '?page=cart';
                            }
                        })
                        .catch(err => console.error(err));
                    }

                    document.addEventListener('DOMContentLoaded', () => {
                        // Poll every 3 seconds
                        pollInterval = setInterval(checkStatus, 3000);
                    });
                </script>

            <?php elseif ($page === 'messages'): ?>
                <div class="max-w-4xl mx-auto fade-in">
                    <div class="mb-10 flex items-center justify-between">
                        <div>
                            <h2 class="text-3xl font-black text-stone-900">Your Inbox</h2>
                            <p class="text-stone-500">Messaging directly with Artisans</p>
                        </div>
                        <i data-lucide="mail-open" size="32" class="text-accent"></i>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                        <!-- Conversations List -->
                        <div class="bg-white border border-stone-100 rounded-[2.5rem] p-4 h-fit">
                            <?php 
                            $my_msgs = array_filter($_SESSION['messages'], fn($m) => ($m['sender'] ?? '') === $user['email'] || ($m['recipient'] ?? '') === $user['email']);
                            $contacts = [];
                            foreach ($my_msgs as $m) {
                                $other = ($m['sender'] === $user['email']) ? ($m['recipient'] ?? '') : ($m['sender'] ?? '');
                                if (empty($other)) continue; // Skip if no other party
                                if (!isset($contacts[$other])) $contacts[$other] = $m;
                                if ($m['id'] > $contacts[$other]['id']) $contacts[$other] = $m;
                            }
                            ?>
                            
                            <?php if (empty($contacts)): ?>
                                <p class="text-center text-stone-400 py-10 text-sm">No conversations yet.</p>
                            <?php else: ?>
                                <div class="space-y-2">
                                    <?php foreach ($contacts as $email => $last_msg): ?>
                                        <a href="?page=messages&contact=<?= urlencode($email) ?>" class="block p-4 rounded-2xl hover:bg-stone-50 transition <?= (isset($_GET['contact']) && $_GET['contact'] === $email) ? 'bg-accent/5 border border-accent/20' : '' ?>">
                                            <p class="font-bold text-stone-800 text-sm truncate"><?= htmlspecialchars($email) ?></p>
                                            <p class="text-[11px] text-stone-500 truncate"><?= htmlspecialchars($last_msg['content']) ?></p>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Chat Area -->
                        <div class="md:col-span-2 bg-white border border-stone-100 rounded-[2.5rem] p-8 min-h-[500px] flex flex-col">
                            <?php if (isset($_GET['contact'])): 
                                $contact = $_GET['contact'];
                                $thread = array_filter($_SESSION['messages'], fn($m) => 
                                    ($m['sender'] === $user['email'] && $m['recipient'] === $contact) || 
                                    ($m['sender'] === $contact && $m['recipient'] === $user['email'])
                                );
                                // Mark as read
                                foreach ($_SESSION['messages'] as &$m) {
                                    if ($m['recipient'] === $user['email'] && $m['sender'] === $contact) $m['read'] = true;
                                }
                            ?>
                                <div class="flex-grow space-y-4 mb-6">
                                    <?php foreach ($thread as $m): ?>
                                        <div class="flex <?= $m['sender'] === $user['email'] ? 'justify-end' : 'justify-start' ?>">
                                            <div class="max-w-[80%] p-4 rounded-2xl <?= $m['sender'] === $user['email'] ? 'bg-accent text-white' : 'bg-stone-50 text-stone-800 border border-stone-100 shadow-sm' ?>">
                                                <p class="text-sm"><?= htmlspecialchars($m['content']) ?></p>
                                                <p class="text-[10px] mt-1 opacity-60"><?= $m['timestamp'] ?></p>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                                <form action="" method="POST" class="mt-auto">
                                    <input type="hidden" name="action" value="send_message">
                                    <input type="hidden" name="recipient" value="<?= htmlspecialchars($contact) ?>">
                                    <?php if (isset($_GET['product'])): ?>
                                        <input type="hidden" name="product_id" value="<?= (int)$_GET['product'] ?>">
                                    <?php endif; ?>
                                    <input type="hidden" name="redirect" value="?page=messages&contact=<?= urlencode($contact) ?>">
                                    <div class="flex gap-2">
                                        <input name="content" required placeholder="Type a message..." class="flex-grow px-5 py-4 bg-stone-50 border border-stone-100 rounded-2xl outline-none focus:border-accent transition">
                                        <button type="submit" class="bg-stone-900 text-white p-4 rounded-2xl hover:bg-stone-800 transition shadow-lg">
                                            <i data-lucide="send" size="20"></i>
                                        </button>
                                    </div>
                                </form>
                            <?php else: ?>
                                <div class="flex-grow flex flex-col items-center justify-center opacity-30">
                                    <i data-lucide="messages-square" size="64" class="mb-4"></i>
                                    <p class="font-bold">Select a conversation to start chatting</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            <?php elseif ($page === 'admin' && $user['role'] === 'admin'): ?>
                <div class="max-w-6xl mx-auto fade-in">
                    <div class="mb-10 flex items-center justify-between bg-red-50 p-6 rounded-3xl border border-red-100">
                        <div>
                            <h2 class="text-3xl font-black text-red-900">Admin Moderation</h2>
                            <p class="text-red-700 font-medium">Monitoring Platform Communication</p>
                        </div>
                        <i data-lucide="shield-check" size="48" class="text-red-600"></i>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-12">
                        <!-- Messages Moderation -->
                        <div class="bg-white border border-stone-100 rounded-[3rem] overflow-hidden shadow-xl">
                            <div class="p-8 border-b border-stone-50 flex items-center justify-between">
                                <h3 class="font-black text-stone-900 text-lg uppercase tracking-widest">Global Messages</h3>
                                <i data-lucide="message-circle" class="text-accent" size="20"></i>
                            </div>
                            <table class="w-full text-left">
                                <thead class="bg-stone-50 border-b border-stone-100">
                                    <tr>
                                        <th class="px-8 py-4 text-[10px] font-black text-stone-400 uppercase tracking-widest">Participants</th>
                                        <th class="px-8 py-4 text-[10px] font-black text-stone-400 uppercase tracking-widest">Content</th>
                                        <th class="px-8 py-4 text-right"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-stone-50">
                                    <?php if (empty($_SESSION['messages'])): ?>
                                        <tr><td colspan="3" class="px-8 py-10 text-center text-stone-400 text-xs text-sm italic">No messages and complaints log.</td></tr>
                                    <?php else: ?>
                                        <?php foreach (array_reverse($_SESSION['messages']) as $m): ?>
                                            <tr class="hover:bg-stone-50 transition">
                                                <td class="px-8 py-4">
                                                    <div class="text-[10px] font-bold text-stone-800"><?= htmlspecialchars($m['sender'] ?? 'Unknown') ?></div>
                                                    <div class="text-[8px] text-stone-400">to <?= htmlspecialchars($m['recipient'] ?? 'Unknown') ?></div>
                                                </td>
                                                <td class="px-8 py-4 text-[10px] text-stone-600 truncate max-w-[150px]">"<?= htmlspecialchars($m['content']) ?>"</td>
                                                <td class="px-8 py-4 text-right">
                                                    <form action="" method="POST" class="inline">
                                                        <input type="hidden" name="action" value="delete_message">
                                                        <input type="hidden" name="message_id" value="<?= $m['id'] ?>">
                                                        <button type="submit" class="text-red-500 hover:text-red-700 transition"><i data-lucide="trash-2" size="14"></i></button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Complaints Moderation -->
                        <div class="bg-white border border-stone-100 rounded-[3rem] overflow-hidden shadow-xl">
                            <div class="p-8 border-b border-stone-50 flex items-center justify-between">
                                <h3 class="font-black text-stone-900 text-lg uppercase tracking-widest">Dispute Resolution</h3>
                                <i data-lucide="alert-triangle" class="text-red-500" size="20"></i>
                            </div>
                            <table class="w-full text-left">
                                <thead class="bg-stone-50 border-b border-stone-100">
                                    <tr>
                                        <th class="px-8 py-4 text-[10px] font-black text-stone-400 uppercase tracking-widest">User</th>
                                        <th class="px-8 py-4 text-[10px] font-black text-stone-400 uppercase tracking-widest">Issue</th>
                                        <th class="px-8 py-4 text-right"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-stone-50">
                                    <?php if (empty($_SESSION['complaints'])): ?>
                                        <tr><td colspan="3" class="px-8 py-10 text-center text-stone-400 text-xs text-sm italic">No active disputes recorded.</td></tr>
                                    <?php else: ?>
                                        <?php foreach (array_reverse($_SESSION['complaints']) as $c): ?>
                                            <tr class="hover:bg-stone-50 transition <?= $c['status'] === 'Resolved' ? 'opacity-40' : '' ?>">
                                                <td class="px-8 py-4 text-[10px] font-bold text-stone-800"><?= htmlspecialchars($c['user']) ?></td>
                                                <td class="px-8 py-4 text-[10px] text-stone-600">"<?= htmlspecialchars($c['reason']) ?>"</td>
                                                <td class="px-8 py-4 text-right">
                                                    <?php if ($c['status'] !== 'Resolved'): ?>
                                                        <form action="" method="POST" class="inline">
                                                            <input type="hidden" name="action" value="resolve_complaint">
                                                            <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                                            <button type="submit" class="bg-green-600 text-white text-[10px] font-black px-3 py-1 rounded-full uppercase tracking-widest hover:bg-green-700 transition">Resolve</button>
                                                        </form>
                                                    <?php else: ?>
                                                        <span class="text-green-600"><i data-lucide="check-circle" size="16"></i></span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

        <?php else: // Must be logged in to access these ?>
            <div class="text-center py-24 fade-in">
                <div class="bg-stone-100 w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-6">
                    <i data-lucide="lock" size="32" class="text-stone-400"></i>
                </div>
                <h2 class="text-3xl font-bold mb-2">Member Access Required</h2>
                <p class="text-stone-500 mb-8 max-w-sm mx-auto">Please login or create an account to view the marketplace and support local artisans.</p>
                <div class="flex justify-center gap-4">
                    <a href="?page=login" class="bg-accent text-white px-8 py-3 rounded-full font-bold shadow-lg shadow-accent/20 hover-bg-accent transition">Go to Login</a>
                    <a href="?page=register" class="bg-stone-900 text-white px-8 py-3 rounded-full font-bold hover:bg-stone-800 transition">Register</a>
                </div>
            </div>
        <?php endif; ?>

    </main>

    <footer class="mt-auto py-12 border-t border-stone-100 bg-white">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <div class="flex items-center justify-center gap-2 text-stone-800 font-bold mb-4">
                <div class="bg-stone-800 p-1 rounded text-white"><i data-lucide="store" size="14"></i></div>
                ArtisanConnect
            </div>
            <p class="text-stone-400 text-sm">© 2026 ArtisanConnect • Built for Local Creators by Google Deepmind</p>
        </div>
    </footer>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>