<?php
session_start();
include 'avi.php'; // database connection

$doctor_id = isset($_SESSION['doctor_id']) ? (int)$_SESSION['doctor_id'] : 1;

$message      = '';
$message_type = '';

// ----- Handle form actions (add/remove availability) -----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action    = $_POST['action']    ?? '';
    $day       = $_POST['day']       ?? '';
    $time_slot = $_POST['time_slot'] ?? '';

    if ($action === 'add' && $day && $time_slot) {
        // Check duplicate
        $stmt = $conn->prepare("SELECT id FROM availability WHERE doctor_id = ? AND day = ? AND time_slot = ?");
        $stmt->bind_param("iss", $doctor_id, $day, $time_slot);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $message      = 'This slot is already added.';
            $message_type = 'error';
        } else {
            $ins = $conn->prepare("INSERT INTO availability (doctor_id, day, time_slot) VALUES (?, ?, ?)");
            $ins->bind_param("iss", $doctor_id, $day, $time_slot);
            if ($ins->execute()) {
                $message      = 'Time slot added successfully.';
                $message_type = 'success';
            } else {
                $message      = 'Error adding slot: ' . $conn->error;
                $message_type = 'error';
            }
        }

    } elseif ($action === 'remove' && $day && $time_slot) {
        $del = $conn->prepare("DELETE FROM availability WHERE doctor_id = ? AND day = ? AND time_slot = ?");
        $del->bind_param("iss", $doctor_id, $day, $time_slot);
        if ($del->execute()) {
            $message      = 'Time slot removed.';
            $message_type = 'success';
        } else {
            $message      = 'Error removing slot: ' . $conn->error;
            $message_type = 'error';
        }
    }
}

// ----- Load current availability -----
$dayOrder = ['monday','tuesday','wednesday','thursday','friday','saturday','sunday'];

$dayLabels = [
    'monday'    => 'Monday',    'tuesday'  => 'Tuesday',
    'wednesday' => 'Wednesday', 'thursday' => 'Thursday',
    'friday'    => 'Friday',    'saturday' => 'Saturday',
    'sunday'    => 'Sunday'
];

$timeSlotLabels = [
    'morning'   => 'Morning (8 AM – 12 PM)',
    'afternoon' => 'Afternoon (12 PM – 4 PM)',
    'evening'   => 'Evening (4 PM – 8 PM)'
];

$stmt = $conn->prepare("SELECT day, time_slot FROM availability WHERE doctor_id = ? ORDER BY FIELD(day,'monday','tuesday','wednesday','thursday','friday','saturday','sunday')");
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();

$availability = [];
while ($row = $result->fetch_assoc()) {
    $availability[$row['day']][] = $row['time_slot'];
}

// ----- Load appointments for this doctor (with patient name) -----
$appointments = [];
$appointments_sql = "
    SELECT a.id, a.appointment_date, a.time_slot, a.status,
           p.full_name AS patient_name
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    WHERE a.doctor_id = ?
    ORDER BY a.appointment_date DESC, a.created_at DESC
";
$stmt_app = $conn->prepare($appointments_sql);
$stmt_app->bind_param("i", $doctor_id);
$stmt_app->execute();
$app_result = $stmt_app->get_result();
while ($row = $app_result->fetch_assoc()) {
    $appointments[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set Your Availability · Health Without Distance</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        :root {
            --primary:        #2b5f70;
            --primary-light:  #3f7d91;
            --primary-dark:   #1d4552;
            --secondary:      #50a4c0;
            --secondary-dark: #3b8aa3;
            --dark:           #1e293b;
            --gray:           #64748b;
            --light:          #f0f7fc;
            --white:          #ffffff;
            --danger:         #ef4444;
            --danger-dark:    #b91c1c;
            --success-bg:     #f0fdf9;
            --success-text:   #0b5e42;
            --shadow-sm:      0 4px 10px rgba(0,0,0,0.06);
            --shadow-md:      0 8px 24px rgba(0,0,0,0.10);
            --shadow-lg:      0 20px 40px rgba(0,0,0,0.13);
            --radius:         20px;
            --transition:     all 0.22s ease;
        }

        body {
            font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(145deg, #c8dfe9 0%, #e8f4f9 100%);
            min-height: 100vh;
            padding: 3rem 1.5rem;
            color: var(--dark);
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            width: 100%;
            margin: 0 auto;
        }

        .page-title {
            font-size: 2rem;
            font-weight: 700;
            color: white;
            margin-bottom: 1.8rem;
            display: flex;
            align-items: center;
            gap: 0.9rem;
            text-shadow: 0 2px 8px rgba(0,40,50,0.35);
            letter-spacing: -0.02em;
        }

        .page-title i {
            background: rgba(255,255,255,0.22);
            padding: 0.75rem;
            border-radius: 50%;
            font-size: 1.5rem;
        }

        .availability-container {
            background: var(--white);
            padding: 2.5rem 2.8rem;
            border-radius: 28px;
            box-shadow: var(--shadow-lg);
            border: 1px solid rgba(255,255,255,0.7);
        }

        .notification {
            display: flex;
            align-items: center;
            gap: 0.9rem;
            padding: 0.9rem 1.4rem;
            border-radius: 14px;
            margin-bottom: 1.8rem;
            font-weight: 500;
            font-size: 0.97rem;
            border-left: 5px solid transparent;
        }

        .notification.success {
            background: var(--success-bg);
            border-left-color: var(--success-text);
            color: var(--success-text);
        }

        .notification.error {
            background: #fef2f2;
            border-left-color: var(--danger);
            color: var(--danger-dark);
        }

        .notification i { font-size: 1.2rem; }

        .availability-header {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            padding: 1.3rem 1.6rem;
            margin-bottom: 2rem;
            background: linear-gradient(115deg, rgba(43,95,112,0.07) 0%, rgba(80,164,192,0.07) 100%);
            border-radius: var(--radius);
            border-left: 5px solid var(--primary);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.6rem;
            margin-bottom: 1.6rem;
        }

        .form-col {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .form-col label {
            font-weight: 600;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        select, input, textarea {
            width: 100%;
            padding: 0.85rem 1rem;
            border: 2px solid #dde8f0;
            border-radius: 14px;
            font-size: 0.97rem;
            background-color: var(--white);
            transition: var(--transition);
        }

        .btn {
            padding: 0.85rem 2rem;
            border: none;
            border-radius: 50px;
            font-size: 0.97rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            cursor: pointer;
            transition: var(--transition);
        }

        .btn-primary {
            background: var(--primary);
            color: white;
            box-shadow: 0 4px 14px rgba(43,95,112,0.3);
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .section-divider {
            border: none;
            border-top: 2px solid var(--light);
            margin: 2rem 0;
        }

        .slots-section, .appointments-section {
            margin-top: 0.5rem;
        }

        .slots-label, .appointments-label {
            font-weight: 600;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 0.6rem;
            font-size: 1rem;
            margin-bottom: 1rem;
        }

        .selected-slots {
            min-height: 140px;
            padding: 1.6rem;
            background: var(--light);
            border-radius: var(--radius);
            border: 2px dashed var(--primary-light);
        }

        .day-slot-group {
            margin-bottom: 1.2rem;
            padding: 1rem 1.3rem;
            background: var(--white);
            border-radius: 16px;
            box-shadow: var(--shadow-sm);
        }

        .time-slots {
            display: flex;
            flex-wrap: wrap;
            gap: 0.6rem;
        }

        .slot-badge {
            background: linear-gradient(135deg, #eaf4f8 0%, #f4f9fc 100%);
            padding: 0.5rem 1rem 0.5rem 1.1rem;
            border-radius: 50px;
            border: 1.5px solid var(--primary-light);
            color: var(--primary-dark);
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 600;
            font-size: 0.88rem;
        }

        .remove-slot-btn {
            background: #fee2e2;
            color: var(--danger);
            border: none;
            border-radius: 50%;
            width: 22px;
            height: 22px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }

        /* Appointments table style */
        .appointments-table-wrapper {
            background: var(--light);
            border-radius: var(--radius);
            padding: 1rem;
            overflow-x: auto;
        }

        .appointments-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }

        .appointments-table th {
            text-align: left;
            padding: 1rem 0.8rem;
            background: var(--primary-dark);
            color: white;
            font-weight: 600;
        }

        .appointments-table td {
            padding: 0.9rem 0.8rem;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            background: white;
        }

        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.8rem;
            border-radius: 30px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .status-pending { background: #ffedd5; color: #b45309; }
        .status-confirmed { background: #dbeafe; color: #1e40af; }
        .status-completed { background: #d1fae5; color: #065f46; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }

        .btn-details {
            background: transparent;
            border: 1px solid var(--primary);
            color: var(--primary);
            padding: 0.3rem 0.8rem;
            border-radius: 30px;
            font-size: 0.75rem;
            cursor: pointer;
            transition: 0.2s;
        }
        .btn-details:hover {
            background: var(--primary);
            color: white;
        }

        @media (max-width: 640px) {
            .availability-container { padding: 1.8rem 1.5rem; }
            .form-row { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<div class="container">

    <h1 class="page-title">
        <i class="fas fa-calendar-check"></i> Set Your Availability
    </h1>

    <div class="availability-container">

        <?php if ($message): ?>
        <div class="notification <?= htmlspecialchars($message_type) ?>">
            <i class="fas <?= $message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle' ?>"></i>
            <?= htmlspecialchars($message) ?>
        </div>
        <?php endif; ?>

        <div class="availability-header">
            <i class="fas fa-hourglass-half header-icon"></i>
            <p>Choose a day and a time block, then click <strong>Add time slot</strong>. Click <strong>×</strong> on any badge to remove it.</p>
        </div>

        <!-- ADD SLOT FORM -->
        <form method="POST" action="">
            <input type="hidden" name="action" value="add">
            <div class="form-row">
                <div class="form-col">
                    <label for="day"><i class="fas fa-calendar-day"></i> Weekday</label>
                    <select name="day" id="day">
                        <?php foreach ($dayLabels as $val => $label): ?>
                        <option value="<?= $val ?>"><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-col">
                    <label for="time_slot"><i class="fas fa-clock"></i> Time block</label>
                    <select name="time_slot" id="time_slot">
                        <?php foreach ($timeSlotLabels as $val => $label): ?>
                        <option value="<?= $val ?>"><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="add-btn-row">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-plus-circle"></i> Add time slot
                </button>
            </div>
        </form>

        <hr class="section-divider">

        <!-- CURRENT SLOTS -->
        <div class="slots-section">
            <div class="slots-label">
                <i class="fas fa-list-ul"></i> Your current weekly slots
            </div>
            <div class="selected-slots">
                <?php if (empty($availability)): ?>
                    <p class="empty-msg">✨ No time slots added yet</p>
                <?php else: ?>
                    <?php foreach ($dayOrder as $day): ?>
                        <?php if (!empty($availability[$day])): ?>
                        <div class="day-slot-group">
                            <h4><i class="fas fa-calendar-alt"></i> <?= $dayLabels[$day] ?></h4>
                            <div class="time-slots">
                                <?php foreach ($availability[$day] as $slot): ?>
                                <div class="slot-badge">
                                    <i class="fas fa-clock"></i>
                                    <?= htmlspecialchars($timeSlotLabels[$slot] ?? $slot) ?>
                                    <form method="POST" action="" style="display:contents;">
                                        <input type="hidden" name="action"    value="remove">
                                        <input type="hidden" name="day"       value="<?= htmlspecialchars($day) ?>">
                                        <input type="hidden" name="time_slot" value="<?= htmlspecialchars($slot) ?>">
                                        <button type="submit" class="remove-slot-btn" title="Remove">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </form>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <hr class="section-divider">

        <!-- APPOINTMENTS TABLE -->
        <div class="appointments-section">
            <div class="appointments-label">
                <i class="fas fa-calendar-week"></i> Patient Appointments
            </div>
            <div class="appointments-table-wrapper">
                <?php if (empty($appointments)): ?>
                    <p class="empty-msg" style="text-align:center; padding:2rem;">📅 No appointments booked yet.</p>
                <?php else: ?>
                    <table class="appointments-table">
                        <thead>
                            <tr>
                                <th>Patient Name</th>
                                <th>Date</th>
                                <th>Time Slot</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($appointments as $app): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($app['patient_name']) ?></strong></td>
                                <td><?= htmlspecialchars(date('d M Y', strtotime($app['appointment_date']))) ?></td>
                                <td><?= htmlspecialchars($timeSlotLabels[$app['time_slot']] ?? $app['time_slot']) ?></td>
                                <td>
                                    <span class="status-badge status-<?= $app['status'] ?>">
                                        <?= ucfirst($app['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <button class="btn-details" onclick="viewAppointment(<?= $app['id'] ?>)">
                                        <i class="fas fa-eye"></i> Details
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

    </div><!-- /.availability-container -->
</div>

<script>
    function viewAppointment(appId) {
        alert('Appointment details feature coming soon.\nID: ' + appId);
        // You can redirect to a detailed page:
        // window.location.href = 'appointment_details.php?id=' + appId;
    }
</script>

</body>
</html>