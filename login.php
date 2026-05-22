<?php
session_start();
include "db.php";

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$error = "";

if (isset($_POST['login'])) {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = "Please enter your email and password.";
    } else {
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['user_name'] = $user['username'];
                header("Location: index.php?notif=login");
                exit();
            } else {
                $error = "Incorrect password.";
            }
        } else {
            $error = "No account found with that email.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Student CRUD</title>
    <link rel="stylesheet" href="auth.css">
</head>
<body>

<div class="auth-wrapper">

    <div class="auth-brand">
        <div class="auth-brand__icon">S</div>
        <h1>StudentBase</h1>
        <p>Student Management System</p>
    </div>

    <div class="auth-card">
        <h2>Welcome back</h2>
        <p class="auth-sub">Log in to your account</p>

        <?php if ($error): ?>
            <div class="notif notif--error">&#9888; <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php" class="auth-form">

            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="you@example.com" required
                    value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
            </div>

            <div class="field">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Your password" required>
            </div>

            <button type="submit" name="login" class="btn-auth">Log In</button>
        </form>

        <p class="auth-switch">Don't have an account? <a href="register.php">Sign up</a></p>
    </div>

</div>

</body>
</html>
