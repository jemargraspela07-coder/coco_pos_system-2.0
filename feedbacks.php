<?php
session_start();
include '../db.php';

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

$currentPage = basename($_SERVER['PHP_SELF']);

$sql = "
    SELECT f.*, 
           u.username AS customer_name, 
           p.name AS product_name
    FROM feedback f
    LEFT JOIN users u ON f.user_id = u.id
    LEFT JOIN products p ON f.product_id = p.id
    ORDER BY f.created_at DESC
";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Customer Feedbacks - Coco POS</title>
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
.topbar h2 {color:#0a2342;}
.admin-info {display:flex;align-items:center;gap:10px;background:#1d3557;color:white;padding:8px 14px;border-radius:8px;font-size:14px;}
.admin-info a {color:white;text-decoration:none;display:flex;align-items:center;gap:6px;}
.admin-info a:hover {color:#00b4d8;}
.table-container {background:white;padding:25px;border-radius:12px;box-shadow:0 2px 10px rgba(0,0,0,0.08);}
table {width:100%;border-collapse:collapse;margin-top:10px;}
th, td {padding:12px 15px;text-align:left;border-bottom:1px solid #ddd;}
th {background:#1d3557;color:white;}
tr:hover {background:#f1f1f1;}
.star-rating {color:#FFD700;}
.comment-box {max-width:350px;white-space:normal;word-wrap:break-word;}
@media (max-width:768px){
    .sidebar{width:180px;}
    .main{margin-left:180px;padding:15px;}
    table{font-size:14px;}
}
</style>
</head>
<body>
<div class="sidebar">
    <h2>Admin Panel</h2>
    <a href="dashboard.php" class="<?= ($currentPage=='dashboard.php')?'active':''; ?>"><i class="fa fa-chart-line"></i> Dashboard</a>
    <a href="inventory.php" class="<?= ($currentPage=='inventory.php')?'active':''; ?>"><i class="fa fa-box"></i> Inventory</a>
    <a href="orders.php" class="<?= ($currentPage=='orders.php')?'active':''; ?>"><i class="fa fa-shopping-cart"></i> Orders</a>
    <a href="users.php" class="<?= ($currentPage=='users.php')?'active':''; ?>"><i class="fa fa-users"></i> Users</a>
    <a href="sales.php" class="<?= ($currentPage=='sales.php')?'active':''; ?>"><i class="fa fa-coins"></i> Sales</a>
    <a href="feedbacks.php" class="<?= ($currentPage=='feedbacks.php')?'active':''; ?>"><i class="fa fa-star"></i> Feedbacks</a>
    <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Logout</a>
</div>

<div class="main">
    <div class="topbar">
        <h2>Customer Feedbacks</h2>
        <div class="admin-info">
            <span>Welcome, <?= htmlspecialchars($_SESSION['admin']); ?></span>
            <a href="profile.php"><i class="fa fa-user-circle"></i> Profile</a>
        </div>
    </div>

    <div class="table-container">
        <h3 style="color:#1d3557;margin-bottom:10px;"><i class="fa fa-comments"></i> All Customer Feedback</h3>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Customer</th>
                    <th>Product</th>
                    <th>Order ID</th>
                    <th>Rating</th>
                    <th>Comment</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php $count = 1; while ($fb = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= $count++; ?></td>
                            <td><?= htmlspecialchars($fb['customer_name'] ?? 'Unknown'); ?></td>
                            <td><?= htmlspecialchars($fb['product_name'] ?? 'Unknown'); ?></td>
                            <td><?= htmlspecialchars($fb['order_id']); ?></td>
                            <td>
                                <span class="star-rating">
                                    <?= str_repeat('★', (int)$fb['stars']); ?>
                                    <?= str_repeat('☆', 5 - (int)$fb['stars']); ?>
                                </span>
                            </td>
                            <td class="comment-box"><?= htmlspecialchars($fb['comment']); ?></td>
                            <td><?= date("F d, Y h:i A", strtotime($fb['created_at'])); ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="7" style="text-align:center;">No feedbacks found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
