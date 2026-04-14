<?php
// =====================
// Database Configuration
// =====================
$host = "localhost";
$dbname = "techpass";
$username = "root"; 
$password = ""; 


try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("❌ Connection failed: " . $e->getMessage());
}

// =====================
// Registration Handling
// =====================
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Collect form data
    $stud_no = trim($_POST['stud_no']);
    $fname = trim($_POST['fname']);
    $lname = trim($_POST['lname']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $year = $_POST['year'];
    $program = $_POST['program'];
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];

    // Check if passwords match
    if ($password !== $confirm) {
        echo "<script>alert('Passwords do not match.'); window.history.back();</script>";
        exit;
    }

    // Check for duplicate student number or email
    $check = $conn->prepare("SELECT * FROM students WHERE stud_no = ? OR email = ?");
    $check->execute([$stud_no, $email]);

    if ($check->rowCount() > 0) {
        echo "<script>alert('Student number or email already exists.'); window.history.back();</script>";
        exit;
    }

    // Hash password
    $hashed = password_hash($password, PASSWORD_DEFAULT);

    // Insert new record
    $insert = $conn->prepare("
        INSERT INTO students (stud_no, fname, lname, email, password, phone, year, program, status)
        VALUES (:stud_no, :fname, :lname, :email, :password, :phone, :year, :program, 'Active')
    ");

    try {
        $insert->execute([
            ':stud_no' => $stud_no,
            ':fname' => $fname,
            ':lname' => $lname,
            ':email' => $email,
            ':password' => $hashed,
            ':phone' => $phone,
            ':year' => $year,
            ':program' => $program
        ]);

        echo "<script>alert('✅ Registration successful!'); window.location.href='login.html';</script>";
    } catch (PDOException $e) {
        echo "<script>alert('❌ Registration failed. Please try again later.'); window.history.back();</script>";
    }
}
?>
