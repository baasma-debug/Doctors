
<?php
session_start();
$host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "health_db";

$conn = new mysqli($host, $db_user, $db_pass, $db_name);

if (!isset($_SESSION['doctor_id'])) {
    header("Location: login1.php");
    exit();
}

$doctor_id = $_SESSION['doctor_id'];
$error = '';
$success = '';

// Fetch current data
$result = $conn->query("SELECT * FROM doctors WHERE id = $doctor_id");
$user = $result->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name      = trim($_POST['full_name']);
    $email          = trim($_POST['email']);
    $phone          = trim($_POST['phone']);
    $specialty      = trim($_POST['specialty']);
    $clinic_address = trim($_POST['clinic_address']);
    $bio            = trim($_POST['bio']);
    $gender         = trim($_POST['gender']);
    $new_password   = trim($_POST['new_password']);

    // Basic validation
    if (empty($full_name) || empty($email) || empty($phone) || empty($specialty) || empty($clinic_address) || empty($gender)) {
        $error = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        // Check if email already exists for another doctor
        $check_email = $conn->prepare("SELECT id FROM doctors WHERE email = ? AND id != ?");
        $check_email->bind_param("si", $email, $doctor_id);
        $check_email->execute();
        $check_email->store_result();
        if ($check_email->num_rows > 0) {
            $error = "Email is already used by another doctor.";
        } else {
            // Build update query
            if (!empty($new_password)) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $update = $conn->prepare("UPDATE doctors SET full_name=?, email=?, phone=?, specialty=?, clinic_address=?, bio=?, gender=?, password=? WHERE id=?");
                $update->bind_param("ssssssssi", $full_name, $email, $phone, $specialty, $clinic_address, $bio, $gender, $hashed_password, $doctor_id);
            } else {
                $update = $conn->prepare("UPDATE doctors SET full_name=?, email=?, phone=?, specialty=?, clinic_address=?, bio=?, gender=? WHERE id=?");
                $update->bind_param("sssssssi", $full_name, $email, $phone, $specialty, $clinic_address, $bio, $gender, $doctor_id);
            }

            if ($update->execute()) {
                $_SESSION['profile_update_success'] = "Profile updated successfully!";
                header("Location: profil.php");
                exit();
            } else {
                $error = "Database error: " . $conn->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f2f5;
            margin: 0;
            padding: 20px;
        }
        .edit-container {
            max-width: 800px;
            margin: 30px auto;
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        h2 {
            text-align: center;
            color: #2c3e50;
            margin-bottom: 25px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            font-weight: 600;
            margin-bottom: 6px;
            color: #2c3e50;
        }
        input, select, textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 1rem;
            transition: 0.2s;
        }
        input:focus, select:focus, textarea:focus {
            border-color: #3498db;
            outline: none;
            box-shadow: 0 0 0 2px rgba(52,152,219,0.2);
        }
        textarea {
            resize: vertical;
        }
        .btn-save {
            background: #27ae60;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 30px;
            font-size: 1rem;
            font-weight: bold;
            cursor: pointer;
            width: 100%;
            transition: 0.3s;
        }
        .btn-save:hover {
            background: #2ecc71;
        }
        .btn-cancel {
            display: inline-block;
            background: #95a5a6;
            color: white;
            text-align: center;
            padding: 10px 15px;
            border-radius: 30px;
            text-decoration: none;
            margin-top: 15px;
            width: 100%;
            font-weight: bold;
        }
        .btn-cancel:hover {
            background: #7f8c8d;
        }
        .error-msg {
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 5px solid #e74c3c;
        }
        hr {
            margin: 20px 0;
        }
        small {
            color: #7f8c8d;
            font-size: 0.8rem;
        }
    </style>
</head>
<body>
<div class="edit-container">
    <h2><i class="fas fa-edit"></i> Edit Your Profile</h2>

    <?php if ($error): ?>
        <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label>Full Name *</label>
            <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
        </div>

        <div class="form-group">
            <label>Email *</label>
            <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
        </div>

        <div class="form-group">
            <label>Phone *</label>
            <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
        </div>

        <div class="form-group">
            <label>Specialty *</label>
            <input type="text" name="specialty" value="<?php echo htmlspecialchars($user['specialty']); ?>" required>
        </div>

        <div class="form-group">
            <label>Clinic Address *</label>
            <textarea name="clinic_address" rows="2" required><?php echo htmlspecialchars($user['clinic_address']); ?></textarea>
        </div>

        <div class="form-group">
            <label>Gender *</label>
            <select name="gender" required>
                <option value="Male" <?php echo ($user['gender'] == 'Male') ? 'selected' : ''; ?>>Male</option>
                <option value="Female" <?php echo ($user['gender'] == 'Female') ? 'selected' : ''; ?>>Female</option>
                <option value="Other" <?php echo ($user['gender'] == 'Other') ? 'selected' : ''; ?>>Other</option>
            </select>
        </div>

        <div class="form-group">
            <label>Professional Bio</label>
            <textarea name="bio" rows="4"><?php echo htmlspecialchars($user['bio']); ?></textarea>
            <small>Brief introduction, qualifications, experience...</small>
        </div>

        <hr>

        <div class="form-group">
            <label>New Password (leave blank to keep current)</label>
            <input type="password" name="new_password" placeholder="Enter new password">
        </div>

        <button type="submit" class="btn-save"><i class="fas fa-save"></i> Save Changes</button>
        <a href="profil.php" class="btn-cancel"><i class="fas fa-times"></i> Cancel</a>
    </form>
</div>
</body>
</html>