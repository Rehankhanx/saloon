<?php
require_once '../config/db.php';

$settings = getSettings();
$salonName = $settings['salon_name'] ?? 'Smart Salon';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    
    $stmt = $conn->prepare("SELECT * FROM customers WHERE username = ? AND is_active = 1");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $customer = $result->fetch_assoc();
    
    if ($customer && password_verify($password, $customer['password'])) {
        $_SESSION['customer_id'] = $customer['id'];
        $_SESSION['customer_name'] = $customer['name'];
        $_SESSION['role'] = 'customer';
        
        redirect('../index.php');
    } else {
        $error = 'Invalid username or password';
    }
}

// Redirect if already logged in as customer
if (isset($_SESSION['customer_id'])) {
    redirect('../index.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Login - <?php echo $salonName; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
    </style>
</head>
<body class="bg-gradient-to-br from-purple-600 to-indigo-700 min-h-screen flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl p-6 md:p-8 max-w-md w-full">
        <div class="text-center mb-6">
            <a href="../index.php" class="inline-flex items-center space-x-2 text-purple-600 mb-3">
                <i class="fas fa-cut text-2xl"></i>
                <span class="text-xl font-bold"><?php echo $salonName; ?></span>
            </a>
            <h2 class="text-xl md:text-2xl font-bold text-gray-800">Customer Login</h2>
            <p class="text-gray-500 text-sm">Login to book appointments</p>
        </div>
        
        <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-lg mb-4 text-sm">
            <i class="fas fa-exclamation-circle mr-2"></i><?php echo $error; ?>
        </div>
        <?php endif; ?>
        
        <form method="POST" class="space-y-4">
            <div>
                <label class="block text-gray-700 font-medium mb-1 text-sm">Username</label>
                <input type="text" name="username" required
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500"
                    placeholder="Enter your username">
            </div>
            <div>
                <label class="block text-gray-700 font-medium mb-1 text-sm">Password</label>
                <input type="password" name="password" required
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500"
                    placeholder="Enter your password">
            </div>
            <button type="submit" 
                class="w-full bg-gradient-to-r from-purple-600 to-indigo-600 text-white py-3 rounded-lg font-bold hover:opacity-90 transition">
                <i class="fas fa-sign-in-alt mr-2"></i>Login
            </button>
        </form>
        
        <div class="mt-6 text-center text-sm">
            <p class="text-gray-600 mb-3">
                Don't have an account? 
                <a href="register.php" class="text-purple-600 font-medium hover:underline">Register Now</a>
            </p>
            <div class="flex flex-col space-y-2">
                <a href="../index.php" class="text-gray-500 hover:underline">
                    <i class="fas fa-calendar-plus mr-1"></i> Book as Guest
                </a>
                <a href="../login.php" class="text-purple-600 hover:underline">
                    <i class="fas fa-user-tie mr-1"></i> Staff Login
                </a>
            </div>
        </div>
    </div>
</body>
</html>
