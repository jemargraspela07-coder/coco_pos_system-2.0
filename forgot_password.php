<?php
session_start();
include '../db.php';

$message = "";
$reset_success = false;

if (isset($_POST['reset'])) {
    $email = trim($_POST['email']);

    $stmt = $conn->prepare("SELECT * FROM users WHERE email=? AND role='customer'");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $temp_pass = substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 8);

        $update = $conn->prepare("UPDATE users SET password=? WHERE email=?");
        $update->bind_param("ss", $temp_pass, $email);
        $update->execute();
        
        $message = "Temporary password generated successfully!<br><b>$temp_pass</b><br><br>Use this to log in and change your password immediately.";
        $reset_success = true;
    } else {
        $message = "No account found with that email.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forgot Password | Coco POS</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
body {
    font-family: 'Poppins', sans-serif;
    background: rgba(0,0,0,0.6) url('../images/Cococoir.jpg') no-repeat center center/cover;
    background-blend-mode: darken;
    height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    margin: 0;
}
.container {
    background: #fff;
    padding: 35px 30px;
    border-radius: 12px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.2);
    width: 360px;
    max-width: 90%;
    text-align: center;
}
h2 {
    font-size: 24px;
    color: #222;
    margin-bottom: 20px;
}
input[type="email"] {
    width: 100%;
    padding: 10px 12px;
    margin: 8px 0;
    border: 1px solid #ccc;
    border-radius: 6px;
    font-size: 14px;
}
button {
    width: 100%;
    background: #007bff;
    color: white;
    padding: 12px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 600;
    transition: 0.3s;
}
button:hover {
    background: #0056b3;
}
a {
    display: inline-block;
    margin-top: 10px;
    text-decoration: none;
    color: #007bff;
    font-size: 14px;
}
a:hover {
    text-decoration: underline;
}
</style>
</head>
<body>

<div class="container">
    <h2>Forgot Password</h2>
    <form method="POST">
        <input type="email" name="email" placeholder="Enter your registered email" required>
        <button type="submit" name="reset">Generate Temporary Password</button>
    </form>
    <a href="login.php">← Back to Login</a>
</div>

<script>
<?php if (!empty($message)) : ?>
Swal.fire({
    icon: '<?php echo $reset_success ? "success" : "error"; ?>',
    title: '<?php echo $reset_success ? "Password Reset Successful" : "Password Reset Failed"; ?>',
    html: `<?php echo $message; ?>`,
    confirmButtonText: '<?php echo $reset_success ? "Go to Login" : "OK"; ?>',
    confirmButtonColor: '<?php echo $reset_success ? "#007bff" : "#d33"; ?>'
}).then(() => {
    <?php if ($reset_success): ?>
    window.location.href = "login.php";
    <?php endif; ?>
});
<?php endif; ?>
</script>

</body>
</html>
