<?php
/**
 * Search.php - Trang tìm kiếm sản phẩm
 */

if (!defined('ROOT_PATH')) {
    header("Location: index.php?page=search");
    exit;
}

$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';

// Tìm kiếm sản phẩm
$products = [];
if (!empty($search_query)) {
    $sql = "SELECT * FROM products WHERE name LIKE :query ORDER BY name ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['query' => '%' . $search_query . '%']);
    $products = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search: <?php echo htmlspecialchars($search_query); ?> - S.Sport</title>
    <!-- Tailwind injected by header -->
</head>
<body class="bg-gray-50 font-sans text-slate-800 antialiased selection:bg-brand-500 selection:text-white">

    <?php include_once INC_PATH . '/header.php' ?>

    <!-- Page Header -->
    <section class="bg-slate-900 py-16 mt-20">
        <div class="container mx-auto px-4 text-center">
             <p class="text-brand-400 font-bold uppercase tracking-wide mb-2">Search Results</p>
            <h1 class="text-3xl md:text-4xl font-extrabold text-white">"<?php echo htmlspecialchars($search_query); ?>"</h1>
        </div>
    </section>

    <!-- Search Results Grid -->
    <section class="py-16 bg-white">
        <div class="container mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between mb-8 pb-4 border-b border-slate-100">
                <p class="text-slate-500 font-medium">Found <span class="text-slate-900 font-bold"><?php echo count($products); ?></span> items</p>
            </div>

            <?php if (count($products) > 0): ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-8">
                    <?php foreach ($products as $product) { ?>
                        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden hover:shadow-xl hover:border-brand-200 transition-all duration-300 group">
                            <div class="relative aspect-[4/5] bg-slate-100 overflow-hidden">
                                <a href="index.php?page=product&id=<?php echo $product['id']; ?>">
                                    <img src="<?php echo $product['image']; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                                </a>
                                <!-- Quick Actions -->
                                <button type="button" class="absolute bottom-3 right-3 w-10 h-10 rounded-full bg-brand-600 text-white shadow-lg hover:bg-brand-500 flex items-center justify-center transition-all translate-y-10 opacity-0 group-hover:translate-y-0 group-hover:opacity-100 duration-300 delay-75 z-10 btn-add-cart" data-product-id="<?php echo $product['id']; ?>">
                                    <i class="fa-solid fa-cart-shopping"></i>
                                </button>
                            </div>
                            <div class="p-4">
                                <span class="text-xs text-slate-400 font-bold uppercase mb-1 block">S.Sport</span>
                                <h5 class="text-base font-bold text-slate-800 truncate mb-1">
                                    <a href="index.php?page=product&id=<?php echo $product['id']; ?>" class="hover:text-brand-600 transition-colors">
                                        <?php echo htmlspecialchars($product['name']); ?>
                                    </a>
                                </h5>
                                <div class="flex items-center justify-between mt-2">
                                    <h4 class="text-lg font-bold text-brand-600">$<?php echo $product['price']; ?></h4>
                                    <div class="flex text-yellow-400 text-xs">
                                        <i class="fas fa-star"></i>
                                        <i class="fas fa-star"></i>
                                        <i class="fas fa-star"></i>
                                        <i class="fas fa-star"></i>
                                        <i class="fas fa-star text-slate-200"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php } ?>
                </div>
            <?php else: ?>
                <div class="text-center py-20 bg-slate-50 rounded-2xl border border-slate-100 border-dashed">
                    <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-slate-100 text-slate-300 mb-6">
                        <i class="fas fa-search text-4xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-slate-700 mb-2">No results found</h3>
                    <p class="text-slate-500 mb-6">We couldn't find any products matching "<?php echo htmlspecialchars($search_query); ?>".</p>
                    <a href="index.php" class="inline-flex items-center gap-2 text-brand-600 font-bold hover:text-brand-500">
                        <i class="fas fa-arrow-left"></i> Go back home
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <?php include_once INC_PATH . '/footer.php' ?>
    
    <script src="./assets/javascript/cart.js"></script>
</body>
</html>
