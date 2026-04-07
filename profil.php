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
$result = $conn->query("SELECT * FROM doctors WHERE id = $doctor_id");
$user = $result->fetch_assoc();

// Display success message if set
$success_msg = '';
if (isset($_SESSION['profile_update_success'])) {
    $success_msg = $_SESSION['profile_update_success'];
    unset($_SESSION['profile_update_success']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Profile</title>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        body {
            margin: 0;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f7fb;
        }

        .page {
            padding: 20px;
        }

        .page-title {
            text-align: center;
            margin-bottom: 30px;
            color: #2c3e50;
        }

        .doctor-profile {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
        }

        /* Sidebar */
        .profile-sidebar {
            flex: 1;
            min-width: 250px;
            background: white;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }

        .profile-image {
            font-size: 70px;
            color: #3498db;
            margin-bottom: 15px;
        }

        .profile-info h2 {
            margin: 10px 0;
        }

        .specialty {
            color: gray;
        }

        /* Details */
        .profile-details {
            flex: 3;
            min-width: 300px;
        }

        .profile-section {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }

        .profile-section h3 {
            margin-bottom: 15px;
            color: #34495e;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }

        .info-item {
            background: #f9fbfd;
            padding: 10px;
            border-radius: 8px;
        }

        .info-item strong {
            display: block;
            color: #2c3e50;
        }

        .edit-btn-container {
            margin-top: 20px;
        }

        .btn-edit {
            display: inline-block;
            background: #3498db;
            color: white;
            padding: 10px 20px;
            border-radius: 30px;
            text-decoration: none;
            font-weight: bold;
            transition: 0.3s;
        }

        .btn-edit:hover {
            background: #2980b9;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            border-left: 5px solid #28a745;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .doctor-profile {
                flex-direction: column;
            }
        }
    </style>

</head>
<body>
    <div class="page" id="profile">
        <h1 class="page-title"><i class="fas fa-user-md"></i> Professional Profile</h1>

        <?php if ($success_msg): ?>
            <div class="alert-success"><?php echo htmlspecialchars($success_msg); ?></div>
        <?php endif; ?>

        <div class="doctor-profile">
            <!-- Sidebar -->
            <div class="profile-sidebar">
                <div class="profile-image">
                    <i class="fas fa-user-md"></i>
                </div>
                <div class="profile-info">
                    <h2>Dr. <?php echo htmlspecialchars($user['full_name']); ?></h2>
                    <p class="specialty"><?php echo htmlspecialchars($user['specialty']); ?></p>
                </div>
                <div class="edit-btn-container">
                    <a href="edit_profile.php" class="btn-edit"><i class="fas fa-edit"></i> Edit Profile</a>
                </div>
            </div>

            <!-- Details Section -->
            <div class="profile-details">
                <!-- General Information -->
                <div class="profile-section">
                    <h3><i class="fas fa-info-circle"></i> General Information</h3>
                    <div class="info-grid">
                        <div class="info-item">
                            <strong>Full Name:</strong>
                            <span><?php echo htmlspecialchars($user['full_name']); ?></span>
                        </div>
                        <div class="info-item">
                            <strong>Gender:</strong>
                            <span><?php echo htmlspecialchars($user['gender']); ?></span>
                        </div>
                        <div class="info-item">
                            <strong>Specialty:</strong>
                            <span><?php echo htmlspecialchars($user['specialty']); ?></span>
                        </div>
                        <div class="info-item">
                            <strong>Email:</strong>
                            <span><?php echo htmlspecialchars($user['email']); ?></span>
                        </div>
                        <div class="info-item">
                            <strong>Phone:</strong>
                            <span><?php echo htmlspecialchars($user['phone']); ?></span>
                        </div>
                        <div class="info-item">
                            <strong>Clinic Address:</strong>
                            <span><?php echo htmlspecialchars($user['clinic_address']); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Professional Bio -->
                <div class="profile-section">
                    <h3><i class="fas fa-file-medical"></i> Professional Bio</h3>
                    <p><?php echo nl2br(htmlspecialchars($user['bio'])); ?></p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>