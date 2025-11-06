<?php
session_start();
include '../db.php';

if (!isset($_SESSION['customer'])) {
    header("Location: login.php");
    exit;
}

$cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];

$grand_total = 0;
foreach ($cart as $item) {
    $grand_total += isset($item['price'],$item['quantity']) ? $item['price'] * $item['quantity'] : 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Cart</title>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
body{font-family:'Poppins',sans-serif;background:#f5f5f5;margin:0;padding:0;}
.container{max-width:900px;margin:40px auto;background:#fff;padding:20px;border-radius:10px;box-shadow:0 0 15px rgba(0,0,0,0.1);}
.cart-header{display:flex;font-weight:bold;padding-bottom:10px;border-bottom:1px solid #ccc;margin-bottom:15px;}
.cart-header div{flex:1;text-align:center;}
.cart-item{display:flex;align-items:center;margin-bottom:12px;padding:10px 0;border-bottom:1px solid #eee;flex-wrap:wrap;}
.cart-item img{width:80px;height:80px;object-fit:cover;border-radius:6px;margin-right:15px;}
.item-info{flex:2;}
.item-info strong{display:block;margin-bottom:5px;}
.item-info .price{color:#91715A;font-weight:bold;}
.item-qty{flex:1;display:flex;justify-content:center;align-items:center;margin-top:5px;}
.qty-btn{cursor:pointer;padding:4px 10px;margin:0 5px;background:#91715A;color:#fff;border:none;border-radius:4px;}
.qty{min-width:25px;text-align:center;}
.item-subtotal{flex:1;text-align:center;font-weight:bold;margin-top:5px;}
.remove-btn{flex:0.2;cursor:pointer;color:red;font-size:18px;border:none;background:none;margin-top:5px;}
.grand-total{text-align:right;font-size:20px;font-weight:bold;margin-top:20px;}
.empty{text-align:center;margin-top:50px;font-size:18px;}
.empty a{color:#91715A;text-decoration:none;font-weight:bold;}
.cart-footer{display:flex;justify-content:space-between;margin-top:25px;flex-wrap:wrap;gap:10px;}
.cart-footer button{padding:10px 20px; border:none; border-radius:6px; cursor:pointer; font-weight:bold; flex:1;}
.back-btn{background:#ccc; color:#000;}
.place-btn{background:#91715A; color:#fff;}

@media (max-width: 768px) {
    .cart-header {display:none;}
    .cart-item{flex-direction:column;align-items:flex-start;}
    .item-qty,.item-subtotal,.remove-btn{text-align:left;}
    .item-qty,.item-subtotal,.remove-btn{margin-top:5px;}
    .cart-footer button{flex:100%;width:100%;}
}
</style>
</head>
<body>
<div class="container">
<h2>My Cart</h2>

<?php if(count($cart) == 0): ?>
    <p class="empty">Your cart is empty.<br><a href="products_customer.php">Shop Now</a></p>
<?php else: ?>
<div class="cart-header">
    <div>Product</div>
    <div>Quantity</div>
    <div>Subtotal</div>
    <div>Remove</div>
</div>

<?php foreach($cart as $id => $item): ?>
<div class="cart-item" data-id="<?php echo htmlspecialchars($id); ?>">
    <img src="../<?php echo !empty($item['image']) ? $item['image'] : 'images/default.png'; ?>" 
         alt="<?php echo isset($item['name']) ? htmlspecialchars($item['name']) : 'Product'; ?>">
    <div class="item-info">
        <strong><?php echo isset($item['name']) ? htmlspecialchars($item['name']) : 'Unnamed Product'; ?></strong>
        <span class="price">₱<?php echo isset($item['price']) ? number_format($item['price'],2) : '0.00'; ?></span>
    </div>
    <div class="item-qty">
        <button class="qty-btn decrease">-</button>
        <span class="qty"><?php echo isset($item['quantity']) ? $item['quantity'] : 0; ?></span>
        <button class="qty-btn increase">+</button>
    </div>
    <div class="item-subtotal">₱<?php echo isset($item['price'],$item['quantity']) ? number_format($item['price']*$item['quantity'],2) : '0.00'; ?></div>
    <button class="remove-btn">×</button>
</div>
<?php endforeach; ?>

<div class="grand-total">
    Grand Total: ₱<span id="grand_total"><?php echo number_format($grand_total,2); ?></span>
</div>

<div class="cart-footer">
    <button class="back-btn" onclick="window.location.href='products_customer.php'">Back to Products</button>
    <button class="place-btn" id="place_order_btn">Place Order</button>
</div>
<?php endif; ?>
</div>

<script>
document.querySelectorAll('.increase, .decrease').forEach(btn => {
    btn.addEventListener('click', () => {
        const item = btn.closest('.cart-item');
        const id = item.dataset.id;
        const action = btn.classList.contains('increase') ? 'increase' : 'decrease';

        fetch('update_cart_quantity.php', {
            method: 'POST',
            body: new URLSearchParams({ id, action })
        })
        .then(res => res.json())
        .then(data => {
            if(!data.success){
                Swal.fire('⚠️', data.message, 'warning');
                return;
            }

            const qtyElem = item.querySelector('.qty');
            qtyElem.innerText = data.new_quantity;

            const subtotalElem = item.querySelector('.item-subtotal');
            subtotalElem.innerText = '₱' + Number(data.subtotal).toLocaleString(undefined,{minimumFractionDigits:2});

            document.getElementById('grand_total').innerText = Number(data.grand_total).toLocaleString(undefined,{minimumFractionDigits:2});

            if(data.new_quantity === 0){
                item.remove();
                if(document.querySelectorAll('.cart-item').length === 0){
                    document.querySelector('.container').innerHTML = '<p class="empty">Your cart is empty.<br><a href="products_customer.php">Shop Now</a></p>';
                }
            }
        })
        .catch(err => console.error(err));
    });
});

document.querySelectorAll('.remove-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const item = btn.closest('.cart-item');
        const id = item.dataset.id;

        fetch('update_cart_quantity.php', {
            method: 'POST',
            body: new URLSearchParams({ id, action: 'remove' })
        })
        .then(res => res.json())
        .then(data => {
            if(!data.success){
                Swal.fire('⚠️', data.message, 'warning');
                return;
            }

            item.remove();
            document.getElementById('grand_total').innerText = Number(data.grand_total).toLocaleString(undefined,{minimumFractionDigits:2});

            if(document.querySelectorAll('.cart-item').length === 0){
                document.querySelector('.container').innerHTML = '<p class="empty">Your cart is empty.<br><a href="products_customer.php">Shop Now</a></p>';
            }
            Swal.fire('Removed!','Item has been removed from your cart.','success');
        })
        .catch(err => console.error(err));
    });
});

document.getElementById('place_order_btn').addEventListener('click', () => {
    Swal.fire({
        title: 'Confirm Order',
        text: "Proceed to checkout?",
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#91715A',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes'
    }).then((result) => {
        if(result.isConfirmed){
            window.location.href = 'check_out.php';
        }
    });
});
</script>
</body>
</html>
