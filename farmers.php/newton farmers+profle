<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
require_once 'includes/lang.php';

$farmer_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$farmer_id) {
    redirect('market.php');
}

// Fetch farmer details
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'farmer'");
$stmt->execute([$farmer_id]);
$farmer = $stmt->fetch();

if (!$farmer) {
    redirect('market.php');
}

// Fetch farmer products
$stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.id WHERE p.user_id = ? AND p.status = 'available' ORDER BY p.created_at DESC");
$stmt->execute([$farmer_id]);
$products = $stmt->fetchAll();

// Fetch reviews
$stmt = $pdo->prepare("SELECT r.*, u.username as reviewer_name FROM reviews r JOIN users u ON r.reviewer_id = u.id WHERE r.target_user_id = ? ORDER BY r.created_at DESC");
$stmt->execute([$farmer_id]);
$reviews = $stmt->fetchAll();

// Calculate average rating
$stmt = $pdo->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as review_count FROM reviews WHERE target_user_id = ?");
$stmt->execute([$farmer_id]);
$stats = $stmt->fetch();
$avg_rating = round($stats['avg_rating'], 1);
$review_count = $stats['review_count'];

include 'includes/header.php';
?>

<div class="bg-emerald-600 pt-16 pb-32">
    <div class="container mx-auto px-4">
        <div class="flex flex-col md:flex-row items-center gap-8 text-white">
            <div class="w-32 h-32 bg-white/20 backdrop-blur rounded-full flex items-center justify-center text-5xl font-black border-4 border-white/30">
                <?php echo strtoupper(substr($farmer['username'], 0, 1)); ?>
            </div>
            <div class="text-center md:text-left">
                <h1 class="text-4xl font-black mb-2"><?php echo htmlspecialchars($farmer['username']); ?></h1>
                <div class="flex flex-wrap justify-center md:justify-start gap-4">
                    <span class="flex items-center gap-2 bg-emerald-700/50 px-4 py-1 rounded-full text-sm font-bold">
                        <i class="fas fa-star text-orange-300"></i> <?php echo $avg_rating ?: 'No ratings'; ?> (<?php echo $review_count; ?>)
                    </span>
                    <span class="flex items-center gap-2 bg-emerald-700/50 px-4 py-1 rounded-full text-sm font-bold">
                        <i class="fas fa-calendar-alt"></i> Joined <?php echo date('M Y', strtotime($farmer['created_at'])); ?>
                    </span>
                    <?php if ($farmer['phone']): ?>
                        <span class="flex items-center gap-2 bg-emerald-700/50 px-4 py-1 rounded-full text-sm font-bold">
                            <i class="fas fa-phone"></i> <?php echo htmlspecialchars($farmer['phone']); ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container mx-auto px-4 -mt-16 pb-20">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Products -->
        <div class="lg:col-span-2 space-y-8">
            <div class="bg-white rounded-3xl shadow-xl shadow-slate-200/50 p-8 border border-white">
                <h2 class="text-2xl font-black text-slate-800 mb-8 flex items-center gap-3">
                    <i class="fas fa-box-open text-emerald-500"></i>
                    <?php echo htmlspecialchars($farmer['username']); ?>'s Produce
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <?php foreach ($products as $product): ?>
                        <div class="flex gap-4 p-4 rounded-2xl hover:bg-slate-50 transition border border-slate-50">
                            <div class="w-24 h-24 bg-slate-100 rounded-xl overflow-hidden flex-shrink-0">
                                <?php if ($product['image_path']): ?>
                                    <img src="<?php echo $product['image_path']; ?>" alt="" class="w-full h-full object-cover">
                                <?php else: ?>
                                    <div class="w-full h-full flex items-center justify-center text-slate-300">
                                        <i class="fas fa-leaf"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="flex-grow">
                                <h3 class="font-bold text-slate-800 mb-1"><?php echo $product['title']; ?></h3>
                                <p class="text-sm text-emerald-600 font-black mb-2"><?php echo formatPrice($product['price']); ?> / <?php echo $product['unit']; ?></p>
                                <a href="product.php?id=<?php echo $product['id']; ?>" class="text-xs font-bold text-slate-400 hover:text-emerald-600 flex items-center gap-1 group">
                                    View details <i class="fas fa-arrow-right group-hover:translate-x-1 transition-transform"></i>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if (empty($products)): ?>
                    <p class="text-slate-400 font-medium text-center py-10">This farmer currently has no active products.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Reviews -->
        <div class="space-y-8">
            <div class="bg-white rounded-3xl shadow-xl shadow-slate-200/50 p-8 border border-white">
                <h2 class="text-2xl font-black text-slate-800 mb-8 flex items-center gap-3">
                    <i class="fas fa-comment-alt text-emerald-500"></i>
                    Reviews
                </h2>

                <div class="space-y-6">
                    <?php foreach ($reviews as $review): ?>
                        <div class="border-b border-slate-50 pb-6 last:border-0 last:pb-0">
                            <div class="flex justify-between items-center mb-2">
                                <span class="font-bold text-slate-800"><?php echo htmlspecialchars($review['reviewer_name']); ?></span>
                                <div class="flex text-orange-400 text-xs gap-0.5">
                                    <?php for ($i = 0; $i < 5; $i++): ?>
                                        <i class="<?php echo $i < $review['rating'] ? 'fas' : 'far'; ?> fa-star"></i>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <p class="text-sm text-slate-500 font-medium italic"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                            <span class="text-[10px] text-slate-300 font-bold uppercase block mt-2"><?php echo date('M d, Y', strtotime($review['created_at'])); ?></span>
                        </div>
                    <?php endforeach; ?>

                    <?php if (empty($reviews)): ?>
                        <p class="text-slate-400 font-medium text-center py-10">No reviews yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>