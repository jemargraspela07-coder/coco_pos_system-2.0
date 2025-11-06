<?php
session_start();
include '../db.php';

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

// =========================
// ADD PRODUCT
// =========================
if (isset($_POST['add_product'])) {
    $name = trim($_POST['name']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);
    $image = trim($_POST['image']);

    if ($stock <= 0) {
        echo "<script>alert('Stock must be greater than 0!');</script>";
    } else {
        $check = $conn->query("SELECT * FROM products WHERE name='$name'");
        if ($check->num_rows > 0) {
            echo "<script>alert('Product name already exists!');</script>";
        } else {
            $conn->query("INSERT INTO products (name, price, stock, image) VALUES ('$name', '$price', '$stock', '$image')");
            echo "<script>alert('Product added successfully!'); window.location='inventory.php';</script>";
        }
    }
}

// =========================
// RESTOCK PRODUCT
// =========================
if (isset($_POST['restock'])) {
    $product_id = intval($_POST['product_id']);
    $quantity = intval($_POST['quantity']);

    if ($quantity <= 0) {
        echo "<script>alert('Invalid quantity! Must be greater than 0.');</script>";
    } else {
        $result = $conn->query("SELECT stock FROM products WHERE id = $product_id");
        $row = $result->fetch_assoc();
        $current_stock = intval($row['stock']);
        $max_stock = 1000;

        if ($current_stock >= $max_stock) {
            echo "<script>alert('Stock limit reached! Cannot add more than 1000 items.');</script>";
        } elseif ($current_stock + $quantity > $max_stock) {
            echo "<script>alert('Adding this quantity will exceed stock limit (max 1000).');</script>";
        } else {
            $conn->query("UPDATE products SET stock = stock + $quantity WHERE id = $product_id");
            $conn->query("INSERT INTO restock_logs (product_id, quantity_added, restocked_at) VALUES ($product_id, $quantity, NOW())");
            echo "<script>alert('Product restocked successfully!'); window.location='inventory.php';</script>";
        }
    }
}

// =========================
// ARCHIVE / UNARCHIVE PRODUCT
// =========================
if (isset($_POST['archive'])) {
    $product_id = intval($_POST['product_id']);
    $conn->query("UPDATE products SET is_archived = TRUE WHERE id = $product_id");
    echo "<script>window.location='inventory.php';</script>";
}

if (isset($_POST['unarchive'])) {
    $product_id = intval($_POST['product_id']);
    $conn->query("UPDATE products SET is_archived = FALSE WHERE id = $product_id");
    echo "<script>window.location='inventory.php?view=archive';</script>";
}

// =========================
// DETERMINE VIEW MODE
// =========================
$view_archive = isset($_GET['view']) && $_GET['view'] === 'archive';

// =========================
// FETCH PRODUCTS
// =========================
$result = $conn->query(
    $view_archive
    ? "SELECT * FROM products WHERE is_archived = TRUE ORDER BY id DESC"
    : "SELECT * FROM products WHERE is_archived = FALSE ORDER BY id DESC"
);

// =========================
// FETCH GRAPH DATA
// =========================
$graphQuery = $conn->query("
    SELECT p.name, 
        SUM(r.quantity_added) AS total_restocked,
        (SELECT COALESCE(SUM(quantity),0) FROM order_items oi 
         JOIN orders o ON o.id = oi.order_id 
         WHERE oi.product_id = p.id AND o.status='Completed') AS total_sold
    FROM products p
    LEFT JOIN restock_logs r ON p.id = r.product_id
    GROUP BY p.id
");
$graphLabels = [];
$graphRestocked = [];
$graphSold = [];
while ($row = $graphQuery->fetch_assoc()) {
    $graphLabels[] = $row['name'];
    $graphRestocked[] = intval($row['total_restocked']);
    $graphSold[] = intval($row['total_sold']);
}

// =========================
// CURRENT INVENTORY SUMMARY
// =========================
$totalProducts = $conn->query("SELECT COUNT(*) AS total FROM products WHERE is_archived=FALSE")->fetch_assoc()['total'];
$lowStock = $conn->query("SELECT COUNT(*) AS total FROM products WHERE stock <= 10 AND is_archived=FALSE")->fetch_assoc()['total'];
$outOfStock = $conn->query("SELECT COUNT(*) AS total FROM products WHERE stock = 0 AND is_archived=FALSE")->fetch_assoc()['total'];
$totalStockQty = $conn->query("SELECT COALESCE(SUM(stock),0) AS total_qty FROM products WHERE is_archived=FALSE")->fetch_assoc()['total_qty'];
$totalInventoryValue = $conn->query("SELECT COALESCE(SUM(stock*price),0) AS total_value FROM products WHERE is_archived=FALSE")->fetch_assoc()['total_value'];

// =========================
// TOP SELLING PRODUCTS
// =========================
$topProductsQuery = $conn->query("
    SELECT p.name, COALESCE(SUM(oi.quantity),0) AS total_sold
    FROM products p
    LEFT JOIN order_items oi ON p.id = oi.product_id
    LEFT JOIN orders o ON o.id = oi.order_id AND o.status='Completed'
    GROUP BY p.id
    ORDER BY total_sold DESC
    LIMIT 5
");
$topLabels = [];
$topData = [];
while($row = $topProductsQuery->fetch_assoc()){
    $topLabels[] = $row['name'];
    $topData[] = intval($row['total_sold']);
}

// =========================
// FETCH RESTOCK HISTORY (ACTIVE PRODUCTS ONLY)
if (!$view_archive) {
    $restocks = $conn->query("
        SELECT r.id, p.name AS product_name, r.quantity_added, r.restocked_at
        FROM restock_logs r
        JOIN products p ON r.product_id = p.id
        WHERE p.is_archived=FALSE
        ORDER BY r.restocked_at DESC
    ");
}

// =========================
// SALES VELOCITY & PROJECTED DEPLETION (LAST 30 DAYS)
// =========================
$thirtyDaysAgo = date('Y-m-d H:i:s', strtotime('-30 days'));

$salesVelocityQuery = $conn->query("
    SELECT p.id, p.name, p.stock,
        COALESCE(SUM(oi.quantity),0) AS total_sold_last30
    FROM products p
    LEFT JOIN order_items oi ON p.id = oi.product_id
    LEFT JOIN orders o ON o.id = oi.order_id AND o.status='Completed' AND o.created_at >= '$thirtyDaysAgo'
    GROUP BY p.id
");

$salesVelocityLabels = [];
$salesVelocityData = [];
$projectedDepletionData = [];
$projectedDepletionColors = [];

while($row = $salesVelocityQuery->fetch_assoc()) {
    $productName = $row['name'];
    $totalSold = intval($row['total_sold_last30']);
    $currentStock = intval($row['stock']);
    $daysForSales = 30;

    $salesPerDay = $totalSold / $daysForSales;

    if($salesPerDay > 0) {
        $depletionDays = round($currentStock / $salesPerDay, 1);
        // Determine color
        if ($depletionDays <= 3) $color = 'rgba(255,99,132,0.7)'; // Red
        elseif ($depletionDays <= 7) $color = 'rgba(255,206,86,0.7)'; // Yellow
        else $color = 'rgba(54,162,235,0.7)'; // Green
    } else {
        $depletionDays = null;
        $color = 'rgba(200,200,200,0.7)'; // Gray
    }

    $salesVelocityLabels[] = $productName;
    $salesVelocityData[] = round($salesPerDay,2);
    $projectedDepletionData[] = $depletionDays;
    $projectedDepletionColors[] = $color;
}

// =========================
// CURRENT PAGE
// =========================
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Inventory - Coco POS</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
* {margin:0;padding:0;box-sizing:border-box;font-family:"Poppins",sans-serif;}
body {display:flex;background:#f8f9fb;color:#333;}
.sidebar {width:240px;background:#0a2342;color:white;height:100vh;position:fixed;top:0;left:0;padding-top:20px;}
.sidebar h2 {text-align:center;margin-bottom:30px;font-size:22px;}
.sidebar a {display:block;color:white;text-decoration:none;padding:15px 20px;margin:5px 0;font-size:16px;transition:0.3s;}
.sidebar a:hover, .sidebar a.active {background:#1d3557;border-left:5px solid #00b4d8;}
.main {margin-left:240px;width:calc(100% - 240px);padding:20px 40px;}
.topbar {display:flex;justify-content:space-between;align-items:center;margin-bottom:25px;}
.topbar h2 {color:#0a2342;font-size:24px;}
.summary-cards {display:flex;gap:20px;margin-bottom:25px;flex-wrap:wrap;}
.card {flex:1;background:white;border-radius:12px;box-shadow:0 2px 10px rgba(0,0,0,0.1);padding:20px;text-align:center;}
.card h3 {font-size:16px;color:#666;margin-bottom:8px;}
.card p {font-size:22px;font-weight:600;color:#0a2342;}
.low {background:#fff3cd;}
.out {background:#f8d7da;}
.chart-container {background:white;padding:20px;border-radius:12px;margin-bottom:25px;box-shadow:0 2px 10px rgba(0,0,0,0.08);}
.add-product-form {background:white;border-radius:12px;padding:20px;box-shadow:0 2px 10px rgba(0,0,0,0.08);margin-bottom:25px;}
.add-product-form input {padding:8px 10px;border-radius:6px;border:1px solid #ccc;margin-right:8px;font-size:14px;}
.add-product-form button {background:#00b4d8;color:white;border:none;padding:8px 14px;border-radius:6px;cursor:pointer;transition:0.3s;}
.add-product-form button:hover {background:#0077b6;}
table {width:100%;border-collapse:collapse;background:white;border-radius:12px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,0.08);}
th,td {padding:14px 18px;text-align:center;border-bottom:1px solid #f1f1f1;}
th {background:#1d3557;color:white;text-transform:uppercase;font-size:14px;letter-spacing:0.5px;}
tr:hover {background:#f0f8ff;}
.low-stock {background:#fff3cd !important;}
.out-stock {background:#f8d7da !important;}
.archive-btn,.unarchive-btn {background:#dc3545;color:white;border:none;padding:6px 12px;border-radius:6px;cursor:pointer;}
.unarchive-btn {background:#198754;}
.restock-history {margin-top:40px;}
.restock-history h3 {margin-bottom:15px;}
.no-data {text-align:center; padding:40px 0; background:white; border-radius:12px; box-shadow:0 2px 8px rgba(0,0,0,0.05); color:#777; font-size:16px;}
</style>
</head>
<body>

<div class="sidebar">
    <h2>Admin Panel</h2>
    <a href="dashboard.php" class="<?= ($currentPage=='dashboard.php') ? 'active':''; ?>"><i class="fa fa-chart-line"></i> Dashboard</a>
    <a href="inventory.php" class="<?= ($currentPage=='inventory.php') ? 'active':''; ?>"><i class="fa fa-box"></i> Inventory</a>
    <a href="orders.php" class="<?= ($currentPage=='orders.php') ? 'active':''; ?>"><i class="fa fa-shopping-cart"></i> Orders</a>
    <a href="users.php" class="<?= ($currentPage=='users.php') ? 'active':''; ?>"><i class="fa fa-users"></i> Users</a>
    <a href="sales.php" class="<?= ($currentPage=='sales.php') ? 'active':''; ?>"><i class="fa fa-coins"></i> Sales</a>
    <a href="feedbacks.php" class="<?= ($currentPage=='feedbacks.php') ? 'active' : ''; ?>"><i class="fa fa-comments"></i> Feedbacks</a>
    <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
</div>

<div class="main">
    <div class="topbar">
        <h2><?= $view_archive ? 'Archived Products' : 'Inventory Management'; ?></h2>
        <a href="inventory.php<?= $view_archive ? '' : '?view=archive'; ?>" class="toggle-btn">
            <i class="fa <?= $view_archive ? 'fa-box' : 'fa-archive'; ?>"></i>
            <?= $view_archive ? 'Back to Active Products' : 'View Archive'; ?>
        </a>
    </div>

<?php if (!$view_archive): ?>

    
    <div class="add-product-form">
        <h3>Add New Product</h3>
        <form method="POST">
            <input type="text" name="name" placeholder="Product Name" required>
            <input type="number" name="price" placeholder="Price" min="1" step="0.01" required>
            <input type="number" name="stock" placeholder="Stock" min="1" required>
            <input type="text" name="image" placeholder="Image Path" required>
            <button type="submit" name="add_product"><i class="fa fa-plus"></i> Add Product</button>
        </form>
    </div>

    
    <div class="summary-cards">
        <div class="card"><h3>Total Products</h3><p><?= $totalProducts; ?></p></div>
        <div class="card"><h3>Total Stock Qty</h3><p><?= $totalStockQty; ?></p></div>
        <div class="card"><h3>Total Inventory Value</h3><p>₱<?= number_format($totalInventoryValue,2); ?></p></div>
        <div class="card low"><h3>Low Stock (≤10)</h3><p><?= $lowStock; ?></p></div>
        <div class="card out"><h3>Out of Stock</h3><p><?= $outOfStock; ?></p></div>
    </div>

    
    <div class="chart-container" style="height:300px; max-width:600px; margin-bottom:25px;">
        <h3>Top Selling Products</h3>
        <canvas id="topDonutChart"></canvas>
    </div>

    <div class="chart-container">
        <h3>Stock Usage & Movement Trends</h3>
        <canvas id="stockChart" height="100"></canvas>
    </div>

    <div class="chart-container" style="height:300px;">
        <h3>Sales Velocity (Units Sold per Day - Last 30 Days)</h3>
        <canvas id="salesVelocityChart"></canvas>
    </div>

    <div class="chart-container" style="height:300px;">
        <h3>Projected Stock Depletion (Days Remaining)</h3>
        <canvas id="projectedDepletionChart"></canvas>
    </div>

<?php endif; ?>

<table>
    <tr>
        <th>NAME</th>
        <th>PRICE</th>
        <th>STOCK</th>
        <th>ACTIONS</th>
    </tr>

    <?php while($row = $result->fetch_assoc()): 
        $stockClass = ($row['stock'] == 0) ? 'out-stock' : (($row['stock'] <= 10) ? 'low-stock' : '');
    ?>
    <tr class="<?= $stockClass; ?>">
        <td><?= htmlspecialchars($row['name']); ?></td>
        <td>₱<?= number_format($row['price'],2); ?></td>
        <td><?= intval($row['stock']); ?></td>
        <td>
            <?php if ($view_archive): ?>
                <form method="POST" onsubmit="return confirm('Unarchive this product?');" style="display:inline-block;">
                    <input type="hidden" name="product_id" value="<?= $row['id']; ?>">
                    <button type="submit" name="unarchive" class="unarchive-btn"><i class="fa fa-undo"></i> Unarchive</button>
                </form>
            <?php else: ?>
                <form method="POST" class="restock-form" style="display:inline-flex; align-items:center;">
                    <input type="hidden" name="product_id" value="<?= $row['id']; ?>">
                    <input type="number" name="quantity" min="1" step="1" placeholder="Qty" required>
                    <button type="submit" name="restock" class="add-btn"><i class="fa fa-plus"></i> Add</button>
                </form>
                <form method="POST" onsubmit="return confirm('Archive this product?');" style="display:inline-block;">
                    <input type="hidden" name="product_id" value="<?= $row['id']; ?>">
                    <button type="submit" name="archive" class="archive-btn"><i class="fa fa-archive"></i> Archive</button>
                </form>
            <?php endif; ?>
        </td>
    </tr>
    <?php endwhile; ?>
</table>

<?php if (!$view_archive): ?>
<div class="restock-history">
    <h3><i class="fa fa-history"></i> Restock History</h3>
    <?php if ($restocks && $restocks->num_rows > 0): ?>
    <table>
        <tr>
            <th>ID</th>
            <th>Product Name</th>
            <th>Quantity Added</th>
            <th>Date</th>
        </tr>
        <?php while($row = $restocks->fetch_assoc()): ?>
        <tr>
            <td><?= $row['id'] ?></td>
            <td><?= htmlspecialchars($row['product_name']) ?></td>
            <td><?= $row['quantity_added'] ?></td>
            <td><?= date('M d, Y h:i A', strtotime($row['restocked_at'])) ?></td>
        </tr>
        <?php endwhile; ?>
    </table>
    <?php else: ?>
    <div class="no-data">
        <i class="fa fa-box-open" style="font-size:30px; margin-bottom:10px; display:block;"></i>
        No restock records found.
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<script>
const stockCtx = document.getElementById('stockChart');
new Chart(stockCtx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($graphLabels); ?>,
        datasets: [
            {label: 'Total Restocked', data: <?= json_encode($graphRestocked); ?>, backgroundColor: 'rgba(54, 162, 235, 0.6)'},
            {label: 'Total Sold', data: <?= json_encode($graphSold); ?>, backgroundColor: 'rgba(255, 99, 132, 0.6)'}
        ]
    },
    options: {responsive:true, scales: { y: { beginAtZero: true } }}
});

const donutCtx = document.getElementById('topDonutChart');
new Chart(donutCtx, {
    type: 'doughnut',
    data: {
        labels: <?= json_encode($topLabels); ?>,
        datasets: [{
            data: <?= json_encode($topData); ?>,
            backgroundColor: ['#FF6384','#36A2EB','#FFCE56','#4BC0C0','#9966FF']
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { position: 'bottom' } },
        cutout: '60%'
    }
});

const velocityCtx = document.getElementById('salesVelocityChart');
new Chart(velocityCtx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($salesVelocityLabels); ?>,
        datasets: [{
            label: 'Units Sold per Day',
            data: <?= json_encode($salesVelocityData); ?>,
            backgroundColor: 'rgba(75, 192, 192, 0.7)'
        }]
    },
    options: { responsive:true, scales: { y: { beginAtZero: true } } }
});

const depletionCtx = document.getElementById('projectedDepletionChart');
new Chart(depletionCtx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($salesVelocityLabels); ?>,
        datasets: [{
            label: 'Days Until Stock Runs Out',
            data: <?= json_encode($projectedDepletionData); ?>,
            backgroundColor: <?= json_encode($projectedDepletionColors); ?>,
        }]
    },
    options: {
        responsive:true,
        plugins: {
            tooltip: {
                callbacks: {
                    label: function(context) {
                        let val = context.raw;
                        return val !== null ? val + ' days remaining' : 'No sales';
                    }
                }
            }
        },
        scales: { y: { beginAtZero: true } }
    }
});
</script>
</body>
</html>
