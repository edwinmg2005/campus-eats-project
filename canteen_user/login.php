<?php
session_start(); // Start the session at the very beginning

$host = "localhost";
$user = "root";
$pass = "";
$db = "canteen";

$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

$error_message = "";

if (isset($_POST['login'])) {
    $admission_number = mysqli_real_escape_string($conn, $_POST['admission_number']);
    $password = mysqli_real_escape_string($conn, $_POST['password']); // In a real app, hash this password!

    // In a real application, you would hash the input password and compare it
    // with a hashed password stored in the database using password_verify().
    // For this example, we're doing a direct comparison (INSECURE for production).
    $query = "SELECT user_id, name, email, password, role FROM users WHERE email = '$admission_number'";
    $result = mysqli_query($conn, $query);

    if ($result && mysqli_num_rows($result) == 1) {
        $user_data = mysqli_fetch_assoc($result);

        // This is a direct comparison (INSECURE). Replace with password_verify()
        // if your passwords are hashed in the DB.
        if ($password === $user_data['password']) {
            // Login successful
            $_SESSION['user_id'] = $user_data['user_id'];
            $_SESSION['user_name'] = $user_data['name'];
            $_SESSION['user_email'] = $user_data['email'];
            $_SESSION['user_role'] = $user_data['role'];

            // Redirect to the customer homepage
            header("Location: index.php");
            exit();
        } else {
            $error_message = "Invalid Admission Number or Password.";
        }
    } else {
        $error_message = "Invalid Admission Number or Password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Login - Campus Eats</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Specific styles for the login page, extending style.css */
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh; /* Full viewport height */
            background-color: #979bb6ff; /* Match admin theme body bg */
            padding-bottom: 0; /* No fixed footer on login page */
        }
        .login-container {
            background: #c5c7ceff; /* Match admin theme container bg */
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 0 15px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }
        .login-container h2 {
            color: #1D2539; /* Dark blue from your theme */
            margin-bottom: 30px;
        }
        .login-form label {
            display: block;
            text-align: left;
            margin-bottom: 8px;
            color: #333;
            font-weight: bold;
        }
        .login-form input[type="text"],
        .login-form input[type="password"] {
            width: calc(100% - 24px); /* Account for padding and border */
            padding: 12px;
            margin-bottom: 20px;
            border: 1px solid #1D2539; /* Dark blue border */
            border-radius: 8px;
            font-size: 1em;
            background-color: #c1c5dfff; /* Light blue-grey background */
            color: #131617ff; /* Dark text */
        }
        .login-form input[type="submit"] {
            background-color: #FE3B32; /* Red button */
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-size: 1.1em;
            font-weight: bold;
            cursor: pointer;
            width: 100%;
            transition: background-color 0.3s ease;
        }
        .login-form input[type="submit"]:hover {
            background-color: #c82333; /* Darker red on hover */
        }
        .error-message {
            color: #FE3B32; /* Red for error messages */
            margin-top: 15px;
            font-weight: bold;
        }
        .register-link {
            margin-top: 20px;
            font-size: 0.95em;
        }
        .register-link a {
            color: #1D2539; /* Dark blue link */
            text-decoration: none;
            font-weight: bold;
        }
        .register-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<div class="login-container">
    <h2>Customer Login</h2>
    <form class="login-form" method="POST" action="">
        <label for="admission_number">Admission Number (Email):</label>
        <input type="text" id="admission_number" name="admission_number" required>

        <label for="password">Password:</label>
        <input type="password" id="password" name="password" required>

        <input type="submit" name="login" value="Login">
    </form>

    <?php if ($error_message): ?>
        <div class="error-message"><?= $error_message; ?></div>
    <?php endif; ?>

</div>

</body>
</html>