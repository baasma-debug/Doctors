<?php
// settings.php - returns a settings form snippet as JSON and handles updates
session_start();
header('Content-Type: application/json');

// ensure doctor is authenticated
if (empty($_SESSION['doctor_id'])) {
    echo json_encode(["success" => false, "message" => "Not logged in"]);
    exit;
}

$doctor_id = intval($_SESSION['doctor_id']);

// open database connection
$host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "health_db";
$conn = new mysqli($host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "Database connection failed"]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // handle update request
    $fullName  = $conn->real_escape_string(trim($_POST['FullName'] ?? ''));
    $email     = $conn->real_escape_string(trim($_POST['EmailAddress'] ?? ''));
    $specialty = $conn->real_escape_string(trim($_POST['Medical_Specialty'] ?? ''));
    $phone     = $conn->real_escape_string(trim($_POST['Phone_Number'] ?? ''));
    $gender    = $conn->real_escape_string(trim($_POST['Gender'] ?? ''));
    $password  = trim($_POST['Password'] ?? '');
    $confirm   = trim($_POST['Confirm_Password'] ?? '');

    // validate required
    if (empty($fullName) || empty($email) || empty($specialty) || empty($phone)) {
        echo json_encode(["success" => false, "message" => "Please fill all required fields."]);
        exit;
    }

    // ensure email not used by another doctor
    $checkStmt = $conn->prepare("SELECT id FROM doctors WHERE email = ? AND id != ?");
    $checkStmt->bind_param('si', $email, $doctor_id);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    if ($checkResult && $checkResult->num_rows > 0) {
        echo json_encode(["success" => false, "message" => "This email is already in use by another account."]);
        exit;
    }
    $checkStmt->close();

    // start building update query
    $fields = [];
    $params = [];
    $types  = '';

    $fields[] = "full_name = ?"; $params[] = $fullName; $types .= 's';
    $fields[] = "email = ?";     $params[] = $email;    $types .= 's';
    $fields[] = "specialty = ?"; $params[] = $specialty; $types .= 's';
    $fields[] = "phone = ?";     $params[] = $phone;    $types .= 's';
    $fields[] = "gender = ?";    $params[] = $gender;   $types .= 's';

    if ($password !== '') {
        if ($password !== $confirm) {
            echo json_encode(["success" => false, "message" => "Passwords do not match."]);
            exit;
        }
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $fields[] = "password = ?"; $params[] = $hashed; $types .= 's';
    }

    $params[] = $doctor_id;
    $types .= 'i';

    $sql = "UPDATE doctors SET " . implode(', ', $fields) . " WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Settings saved successfully"]);
    } else {
        echo json_encode(["success" => false, "message" => "Database error: " . $stmt->error]);
    }
    $stmt->close();
    $conn->close();
    exit;
}

// GET request: retrieve doctor information to prefill form
$stmt = $conn->prepare("SELECT full_name, email, specialty, phone, gender FROM doctors WHERE id = ?");
$stmt->bind_param('i', $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
$doctor = $result->fetch_assoc();
$stmt->close();
$conn->close();

if (!$doctor) {
    echo json_encode(["success" => false, "message" => "Doctor not found"]);
    exit;
}

// build specialty options with selected state
$specialties = ['Pediatrics', 'Orthopedics', 'General Practitioner'];
$specialtyOptions = '<option value="" disabled' . (empty($doctor['specialty']) ? ' selected' : '') . '>Select your specialty</option>';
foreach ($specialties as $s) {
    $sel = ($doctor['specialty'] === $s) ? ' selected' : '';
    $specialtyOptions .= '<option value="' . $s . '"' . $sel . '>' . $s . '</option>';
}

// build gender options with selected state
$genderOptions  = '<option value="" disabled' . (empty($doctor['gender']) ? ' selected' : '') . '>Select your gender</option>';
$genderOptions .= '<option value="Male"'   . ($doctor['gender'] === 'Male'   ? ' selected' : '') . '>Male</option>';
$genderOptions .= '<option value="Female"' . ($doctor['gender'] === 'Female' ? ' selected' : '') . '>Female</option>';

$mydata = <<<'HTML'
<style>
  .sf-wrap {
    max-width: 660px;
    margin: 24px auto;
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    font-size: 14px;
    color: #1a1a1a;
  }
  .sf-header {
    margin-bottom: 20px;
  }
  .sf-header h2 {
    margin: 0 0 4px;
    font-size: 18px;
    font-weight: 600;
    color: #111;
  }
  .sf-header p {
    margin: 0;
    font-size: 13px;
    color: #6b7280;
  }
  .sf-card {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 24px;
    display: flex;
    flex-direction: column;
    gap: 0;
  }
  .sf-section {
    padding-bottom: 20px;
    margin-bottom: 20px;
    border-bottom: 1px solid #f0f0f0;
  }
  .sf-section:last-of-type {
    border-bottom: none;
    padding-bottom: 0;
    margin-bottom: 0;
  }
  .sf-section-title {
    font-size: 12px;
    font-weight: 600;
    color: #9ca3af;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    margin: 0 0 14px;
  }
  .sf-row {
    display: grid;
    gap: 14px;
  }
  .sf-row.cols-2 { grid-template-columns: 1fr 1fr; }
  .sf-row.cols-3 { grid-template-columns: 1fr 1fr 1fr; }
  .sf-group {
    display: flex;
    flex-direction: column;
    gap: 5px;
  }
  .sf-group label {
    font-size: 12px;
    font-weight: 500;
    color: #374151;
  }
  .sf-group label span.req {
    color: #ef4444;
    margin-left: 2px;
  }
  .sf-group input,
  .sf-group select {
    height: 38px;
    padding: 0 11px;
    border: 1px solid #d1d5db;
    border-radius: 7px;
    background: #f9fafb;
    color: #111;
    font-size: 14px;
    transition: border-color 0.15s, box-shadow 0.15s;
    outline: none;
    width: 100%;
    box-sizing: border-box;
  }
  .sf-group input:focus,
  .sf-group select:focus {
    border-color: #3b82f6;
    background: #fff;
    box-shadow: 0 0 0 3px rgba(59,130,246,0.12);
  }
  .sf-group input::placeholder {
    color: #adb5bd;
  }
  .sf-footer {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 10px;
    padding-top: 20px;
    border-top: 1px solid #f0f0f0;
    margin-top: 4px;
  }
  .sf-btn {
    height: 38px;
    padding: 0 18px;
    border-radius: 7px;
    font-size: 14px;
    font-weight: 500;
    cursor: pointer;
    border: 1px solid transparent;
    transition: background 0.15s, box-shadow 0.15s;
  }
  .sf-btn-cancel {
    background: transparent;
    border-color: #fca5a5;
    color: #dc2626;
  }
  .sf-btn-cancel:hover { background: #fef2f2; }
  .sf-btn-save {
    background: #2563eb;
    color: #fff;
    border-color: #2563eb;
  }
  .sf-btn-save:hover { background: #1d4ed8; box-shadow: 0 1px 4px rgba(37,99,235,0.3); }

  @media (max-width: 520px) {
    .sf-row.cols-2,
    .sf-row.cols-3 { grid-template-columns: 1fr; }
  }
</style>

<div class="sf-wrap">
  <div class="sf-header">
    <h2>Account Settings</h2>
    <p>Manage your profile and login details</p>
  </div>

  <div class="sf-card">
    <form id="doctorSettingsForm" method="post">

      <!-- Basic info -->
      <div class="sf-section">
        <p class="sf-section-title">Basic information</p>
        <div class="sf-row cols-2">
          <div class="sf-group">
            <label for="fullName">Full name <span class="req">*</span></label>
            <input type="text" id="fullName" name="FullName" value="%FULL%" placeholder="Dr. Jane Smith" required>
          </div>
          <div class="sf-group">
            <label for="email">Email address <span class="req">*</span></label>
            <input type="email" id="email" name="EmailAddress" value="%EMAIL%" placeholder="doctor@clinic.com" required>
          </div>
        </div>
      </div>

      <!-- Password -->
      <div class="sf-section">
        <p class="sf-section-title">Change password</p>
        <div class="sf-row cols-2">
          <div class="sf-group">
            <label for="password">New password</label>
            <input type="password" id="password" name="Password" placeholder="Leave blank to keep current">
          </div>
          <div class="sf-group">
            <label for="confirmPassword">Confirm password</label>
            <input type="password" id="confirmPassword" name="Confirm_Password" placeholder="Confirm new password">
          </div>
        </div>
      </div>

      <!-- Profile details -->
      <div class="sf-section">
        <p class="sf-section-title">Profile details</p>
        <div class="sf-row cols-3">
          <div class="sf-group">
            <label for="specialty">Specialty <span class="req">*</span></label>
            <select id="specialty" name="Medical_Specialty" required>
              %SPECIALTY_OPTIONS%
            </select>
          </div>
          <div class="sf-group">
            <label for="gender">Gender</label>
            <select id="gender" name="Gender">
              %GENDER_OPTIONS%
            </select>
          </div>
          <div class="sf-group">
            <label for="phone">Phone number <span class="req">*</span></label>
            <input type="tel" id="phone" name="Phone_Number" value="%PHONE%" placeholder="+1 555 000 0000" required>
          </div>
        </div>
      </div>

      <!-- Footer -->
      <div class="sf-footer">
        <button type="button" class="sf-btn sf-btn-cancel" id="cancelSettings">Cancel</button>
        <button type="submit" class="sf-btn sf-btn-save">Save changes</button>
      </div>

    </form>
  </div>
</div>
HTML;

// substitute values securely
echo json_encode([
    "success"   => true,
    "data_type" => "settings",
    "data"      => str_replace(
        ['%FULL%', '%EMAIL%', '%PHONE%', '%SPECIALTY_OPTIONS%', '%GENDER_OPTIONS%'],
        [
            htmlspecialchars($doctor['full_name'], ENT_QUOTES),
            htmlspecialchars($doctor['email'],     ENT_QUOTES),
            htmlspecialchars($doctor['phone'],     ENT_QUOTES),
            $specialtyOptions,
            $genderOptions,
        ],
        $mydata
    )
]);
exit;