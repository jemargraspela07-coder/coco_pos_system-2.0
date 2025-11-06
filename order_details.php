<?php
session_start();
include '../db.php';

if (!isset($_SESSION['customer'])) {
    header("Location: ../login.php");
    exit;
}

if (!isset($_GET['order_id'])) {
    header("Location: order_history.php");
    exit;
}

$order_id = intval($_GET['order_id']);
$user_id = $_SESSION['customer'];

$order_sql = "SELECT * FROM orders WHERE id = $order_id AND user_id = $user_id";
$order_result = $conn->query($order_sql);
if ($order_result->num_rows == 0) {
    echo "Order not found.";
    exit;
}
$order = $order_result->fetch_assoc();

$items_sql = "
    SELECT oi.*, p.name AS product_name, p.image AS product_image 
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = $order_id
";
$items_result = $conn->query($items_sql);

$feedback_submitted = false;
if (isset($_POST['submit_feedback'])) {
    $product_id = intval($_POST['product_id']);
    $rating = intval($_POST['rating']);
    $comment = trim($_POST['comment']);

    $check = $conn->query("SELECT * FROM feedback WHERE user_id=$user_id AND product_id=$product_id AND order_id=$order_id");
    if ($check->num_rows == 0 && $comment != '') {
        $stmt = $conn->prepare("INSERT INTO feedback (user_id, product_id, order_id, rating, comment) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iiiis", $user_id, $product_id, $order_id, $rating, $comment);
        $stmt->execute();
        $feedback_submitted = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Order Details</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
body { font-family: 'Poppins', sans-serif; background-color: #f4f6f8; margin: 0; padding: 0; }
.container { max-width: 1000px; margin: 50px auto; background: #fff; border-radius: 16px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); padding: 30px 40px; }
h1 { text-align: center; font-weight: 600; font-size: 28px; color: #333; margin-bottom: 25px; }
.back-btn { display: inline-block; text-decoration: none; color: white; background: #333; padding: 10px 18px; border-radius: 8px; transition: 0.3s; }
.back-btn:hover { background: #555; }
.order-summary { display: flex; justify-content: space-between; flex-wrap: wrap; background: #f9fafc; border-radius: 12px; padding: 15px 20px; margin: 20px 0 30px 0; }
.order-summary p { margin: 5px 0; font-weight: 500; color: #333; }
.product-list { display: flex; flex-direction: column; gap: 15px; }
.product-item { display: flex; align-items: center; justify-content: space-between; background: #fff; border-radius: 12px; padding: 15px; box-shadow: 0 2px 6px rgba(0,0,0,0.05); flex-wrap: wrap; }
.product-info { display: flex; align-items: center; gap: 15px; flex: 1 1 60%; }
.product-info img { width: 90px; height: 90px; border-radius: 10px; object-fit: cover; border: 1px solid #ddd; }
.product-name { font-weight: 600; color: #222; font-size: 16px; }
.price, .qty, .subtotal { text-align: right; color: #444; min-width: 70px; }
.feedback { width: 100%; margin-top: 10px; }
.feedback form { margin-top: 5px; }
.feedback select, .feedback textarea { width: 100%; border-radius: 8px; border: 1px solid #ccc; padding: 8px; margin-top: 5px; }
.feedback button { background-color: #28a745; color: #fff; border: none; padding: 8px 15px; border-radius: 8px; cursor: pointer; transition: 0.3s; margin-top: 5px; }
.feedback button:hover { background-color: #218838; }
.total { text-align: right; margin-top: 25px; font-weight: bold; font-size: 20px; }

@media (max-width: 768px) {
    .container { width: 95%; padding: 20px; margin: 20px auto; }
    .order-summary { flex-direction: column; gap: 8px; }
    .product-item { flex-direction: column; align-items: flex-start; }
    .product-info { width: 100%; }
    .price, .qty, .subtotal { width: auto; text-align: left; margin-top: 5px; }
    .feedback textarea { resize: vertical; }
}
</style>
</head>
<body>

<div class="container">
    <a href="order_history.php" class="back-btn mb-3">← Back</a>

    <?php
    
    $items_result->data_seek(0);
    $first_item = $items_result->fetch_assoc();
    $title_name = $first_item['product_name'];
    ?>
    <h1><?php echo htmlspecialchars($title_name); ?></h1>

    <div class="order-summary">
        <p><strong>Status:</strong> <?php echo htmlspecialchars($order['status']); ?></p>
        <p><strong>Date:</strong> <?php echo htmlspecialchars($order['created_at']); ?></p>
    </div>

    <div class="product-list">
        <?php 
        $grand_total = 0;
        $items_result->data_seek(0);
        while ($item = $items_result->fetch_assoc()):
            $subtotal = $item['price'] * $item['quantity'];
            $grand_total += $subtotal;

            $img = trim($item['product_image']);
            $possible_paths = ["../uploads/$img", "../images/$img", "../product_images/$img", "../$img"];
            $image_path = "../assets/no-image.png";
            foreach ($possible_paths as $path) {
                if (!empty($img) && file_exists($path)) {
                    $image_path = $path;
                    break;
                }
            }
        ?>
        <div class="product-item">
            <div class="product-info">
                <img src="<?php echo htmlspecialchars($image_path); ?>" alt="Product">
                <div>
                    <div class="product-name"><?php echo htmlspecialchars($item['product_name']); ?></div>
                    <div class="feedback">
                        <?php
                        $pid = $item['product_id'];
                        $fb = $conn->query("SELECT * FROM feedback WHERE user_id=$user_id AND product_id=$pid AND order_id=$order_id");
                        if ($fb->num_rows == 0):
                        ?>
                        <form method="POST">
                            <input type="hidden" name="product_id" value="<?php echo $pid; ?>">
                            <select name="rating" required>
                                <option value="">Rate product</option>
                                <option value="1">⭐</option>
                                <option value="2">⭐⭐</option>
                                <option value="3">⭐⭐⭐</option>
                                <option value="4">⭐⭐⭐⭐</option>
                                <option value="5">⭐⭐⭐⭐⭐</option>
                            </select>
                            <textarea name="comment" rows="3" placeholder="Write your feedback..." required></textarea>
                            <button type="submit" name="submit_feedback">Submit</button>
                        </form>
                        <?php else:
                            $row = $fb->fetch_assoc();
                            echo "<p>⭐ {$row['rating']}<br>" . htmlspecialchars($row['comment']) . "</p>";
                        endif;
                        ?>
                    </div>
                </div>
            </div>
            <div class="price">₱<?php echo number_format($item['price'], 2); ?></div>
            <div class="qty">x<?php echo $item['quantity']; ?></div>
            <div class="subtotal">₱<?php echo number_format($subtotal, 2); ?></div>
        </div>
        <?php endwhile; ?>
    </div>

    <div class="total">Grand Total: ₱<?php echo number_format($grand_total, 2); ?></div>
</div>

<?php if($feedback_submitted): ?>
<script>
Swal.fire({
    icon: 'success',
    title: 'Thank you!',
    text: 'Your feedback has been submitted.',
    timer: 2000,
    showConfirmButton: false
});
</script>
<?php endif; ?>

</body>
</html>
