<?php
session_start();
$host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "health_db";

$conn = new mysqli($host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check doctor login
if (!isset($_SESSION['doctor_id'])) {
    header("Location: login1.php");
    exit();
}

$doctor_id = $_SESSION['doctor_id'];

// Handle prescription submission
$save_success = false;
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_prescription'])) {
    $patient_name     = trim($_POST['patient_name'] ?? '');
    $patient_age      = intval($_POST['patient_age'] ?? 0);
    $patient_gender   = trim($_POST['patient_gender'] ?? '');
    $diagnosis        = trim($_POST['diagnosis'] ?? '');
    $doctor_notes     = trim($_POST['doctor_notes'] ?? '');
    $prescription_date = $_POST['prescription_date'] ?? date('Y-m-d');

    // Process medications from dynamic rows (sent as JSON string)
    $medications_json = '[]';
    if (isset($_POST['medications']) && is_array($_POST['medications'])) {
        $meds_array = [];
        foreach ($_POST['medications'] as $med) {
            if (!empty($med['name'])) {
                $meds_array[] = [
                    'name'      => $med['name'],
                    'dosage'    => $med['dosage'] ?? '',
                    'frequency' => $med['frequency'] ?? ''
                ];
            }
        }
        $medications_json = json_encode($meds_array, JSON_UNESCAPED_UNICODE);
    }

    // Insert using prepared statement
    $stmt = $conn->prepare("INSERT INTO prescriptions (doctor_id, patient_name, patient_age, patient_gender, diagnosis, medications, doctor_notes, prescription_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isississ", $doctor_id, $patient_name, $patient_age, $patient_gender, $diagnosis, $medications_json, $doctor_notes, $prescription_date);
    
    if ($stmt->execute()) {
        $save_success = true;
    } else {
        $error_message = "Database error: " . $stmt->error;
    }
    $stmt->close();
}

// Fetch existing prescriptions for this doctor
$prescriptions = [];
$result = $conn->query("SELECT id, patient_name, patient_age, prescription_date, medications, diagnosis FROM prescriptions WHERE doctor_id = $doctor_id ORDER BY prescription_date DESC, created_at DESC LIMIT 20");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $prescriptions[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Electronic Prescription</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', 'Segoe UI', system-ui, sans-serif;
            background: linear-gradient(145deg, #eef2f9 0%, #e2e8f0 100%);
            color: #0f2b3f;
            padding: 32px 24px;
            min-height: 100vh;
        }
        .prescription-container { max-width: 1400px; margin: 0 auto; }
        .page-header {
            margin-bottom: 32px;
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }
        .page-title {
            font-size: 1.9rem;
            font-weight: 700;
            background: linear-gradient(135deg, #1b5e7a, #2c8eb3);
            background-clip: text;
            -webkit-background-clip: text;
            color: transparent;
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .badge-rx {
            background: rgba(44, 142, 179, 0.12);
            padding: 6px 14px;
            border-radius: 40px;
            font-size: 0.8rem;
            font-weight: 500;
            color: #1f6e8c;
        }
        .prescription-wrapper {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 28px;
        }
        .form-card, .preview-card, .history-card {
            background: rgba(255, 255, 255, 0.98);
            border-radius: 32px;
            box-shadow: 0 20px 35px -12px rgba(0, 0, 0, 0.08);
            border: 1px solid #ffffffcc;
            overflow: hidden;
        }
        .form-card { padding: 28px 30px; }
        .rx-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 28px;
            padding-bottom: 16px;
            border-bottom: 2px solid #e9f0f5;
        }
        .form-section { margin-bottom: 28px; }
        .form-section h3 {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 18px;
            color: #1a4c66;
            display: flex;
            align-items: center;
            gap: 10px;
            border-left: 4px solid #2c8eb3;
            padding-left: 14px;
        }
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
        }
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .form-group label {
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #547a94;
        }
        .form-group input, .form-group select, .form-group textarea {
            padding: 12px 16px;
            border-radius: 18px;
            border: 1.5px solid #e2edf5;
            background: #ffffff;
            font-family: 'Inter', monospace;
            font-size: 0.9rem;
            transition: all 0.2s;
            outline: none;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            border-color: #2c8eb3;
            box-shadow: 0 0 0 3px rgba(44, 142, 179, 0.2);
        }
        textarea { resize: vertical; min-height: 90px; }
        #medicationsList { display: flex; flex-direction: column; gap: 20px; margin-bottom: 18px; }
        .medication-row {
            background: #fafdff;
            border-radius: 24px;
            padding: 16px 20px;
            display: grid;
            grid-template-columns: 1fr 1fr 1fr auto;
            gap: 15px;
            align-items: center;
            border: 1px solid #e9f0f5;
        }
        .btn-remove-med {
            background: #ffe8e8;
            border: none;
            width: 38px;
            height: 38px;
            border-radius: 60px;
            color: #c23d3d;
            cursor: pointer;
            transition: 0.2s;
        }
        .btn-add-med {
            background: #eef3fc;
            border: 1px dashed #8bb9d0;
            color: #1f6e8c;
            padding: 12px 20px;
            border-radius: 44px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        .rx-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            margin-top: 30px;
            padding-top: 8px;
            border-top: 1px solid #eef2f7;
        }
        .btn {
            padding: 12px 28px;
            border-radius: 44px;
            font-weight: 600;
            font-size: 0.85rem;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-family: inherit;
        }
        .btn-primary { background: #1f6e8c; color: white; box-shadow: 0 4px 8px rgba(31,110,140,0.2); }
        .btn-primary:hover { background: #0e5975; transform: translateY(-2px); }
        .btn-outline-dark { background: transparent; border: 1px solid #cbdbe0; color: #3f627c; }
        .btn-outline-dark:hover { background: #f4f9fe; }
        .preview-card, .history-card { padding: 20px 28px; }
        .preview-card h2, .history-card h2 {
            font-size: 1.4rem;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
            color: #1a4c66;
        }
        .rx-preview-patient {
            background: #f5faff;
            padding: 16px 20px;
            border-radius: 28px;
            display: flex;
            flex-wrap: wrap;
            gap: 24px;
            margin-bottom: 24px;
        }
        .rx-preview-diagnosis, .rx-preview-notes {
            background: #fefdf8;
            padding: 16px 20px;
            border-radius: 24px;
            margin-bottom: 24px;
            border-left: 4px solid #2c8eb3;
        }
        .rx-med-item {
            background: #ffffff;
            border: 1px solid #eef3fc;
            padding: 14px 18px;
            border-radius: 22px;
            margin-bottom: 12px;
            display: flex;
            gap: 14px;
            align-items: center;
        }
        .history-list { max-height: 300px; overflow-y: auto; }
        .history-item {
            background: #f9fcff;
            border-radius: 20px;
            padding: 14px;
            margin-bottom: 12px;
            border-left: 3px solid #2c8eb3;
        }
        .success-msg {
            background: #dff0e4;
            color: #1f6e43;
            padding: 12px 20px;
            border-radius: 50px;
            margin-bottom: 20px;
        }
        @media (max-width: 920px) {
            .prescription-wrapper { grid-template-columns: 1fr; }
            .medication-row { grid-template-columns: 1fr 1fr; }
            .btn-remove-med { grid-column: span 2; justify-self: end; width: auto; padding: 8px 20px; }
        }
    </style>
</head>
<body>
<div class="prescription-container">
    <div class="page-header">
        <div class="page-title">
            <i class="fas fa-file-prescription"></i> Electronic Prescription
            
        </div>
        <div class="badge-rx">Dr. <?php echo htmlspecialchars($_SESSION['doctor_name'] ?? 'Doctor'); ?> <i class="fas fa-user-md"></i></div>
    </div>

    <?php if ($save_success): ?>
        <div class="success-msg"><i class="fas fa-check-circle"></i> Prescription saved successfully!</div>
    <?php elseif ($error_message): ?>
        <div class="success-msg" style="background:#ffe0e0; color:#b33;"><i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

    <div class="prescription-wrapper">
    
        <div class="form-card">
            <div class="rx-header">
                <div><i class="fas fa-heartbeat"></i> Health without distance</div>
                <i class="fas fa-stethoscope" style="color:#2c8eb3; font-size: 1.4rem;"></i>
            </div>
            <form method="POST" id="prescriptionForm">
                <div class="form-section">
                    <h3><i class="fas fa-user-circle"></i> Patient Information</h3>
                    <div class="form-row">
                        <div class="form-group"><label>Full name</label><input type="text" name="patient_name" id="patientName" required></div>
                        <div class="form-group"><label>Age</label><input type="number" name="patient_age" id="patientAge"></div>
                        <div class="form-group"><label>Gender</label><select name="patient_gender" id="patientGender"><option value="">Select</option><option>Male</option><option>Female</option><option>Other</option></select></div>
                        <div class="form-group"><label>Prescription date</label><input type="date" name="prescription_date" id="rxDate" value="<?php echo date('Y-m-d'); ?>"></div>
                    </div>
                </div>
                <div class="form-section">
                    <h3><i class="fas fa-stethoscope"></i> Diagnosis</h3>
                    <textarea name="diagnosis" id="diagnosisText" rows="3" placeholder="Primary diagnosis..."></textarea>
                </div>
                <div class="form-section">
                    <h3><i class="fas fa-pills"></i> Medications</h3>
                    <div id="medicationsList"></div>
                    <button type="button" class="btn-add-med" onclick="addMedication()"><i class="fas fa-plus-circle"></i> Add medication</button>
                </div>
                <div class="form-section">
                    <h3><i class="fas fa-notes-medical"></i> Doctor's Notes</h3>
                    <textarea name="doctor_notes" id="doctorNotes" rows="3" placeholder="Instructions, warnings..."></textarea>
                </div>
                <div class="rx-actions">
                    <button type="button" class="btn btn-primary" onclick="submitFormWithMeds()"><i class="fas fa-save"></i> Save Prescription</button>
                    <button type="button" class="btn btn-outline-dark" onclick="clearForm()"><i class="fas fa-trash-alt"></i> Clear</button>
                    <button type="button" class="btn btn-outline-dark" onclick="previewCurrent()"><i class="fas fa-eye"></i> Preview</button>
                </div>
                <input type="hidden" name="medications" id="medicationsHidden">
                <input type="hidden" name="save_prescription" value="1">
            </form>
        </div>

        <!-- RIGHT: Preview & History -->
        <div>
            <div class="preview-card" id="previewCard">
                <h2><i class="fas fa-file-alt"></i> Live Preview</h2>
                <div id="rxPreviewContent"><div style="color:#aaa; text-align:center;">Fill the form and click "Preview"</div></div>
            </div>
            <div class="history-card" style="margin-top: 28px;">
                <h2><i class="fas fa-history"></i> Recent Prescriptions</h2>
                <div class="history-list">
                    <?php if (count($prescriptions) === 0): ?>
                        <p style="color:#7f9eb5;">No prescriptions yet. Save your first one.</p>
                    <?php else: ?>
                        <?php foreach ($prescriptions as $rx): ?>
                            <div class="history-item">
                                <strong><?php echo htmlspecialchars($rx['patient_name']); ?></strong> (<?php echo $rx['patient_age']; ?> yrs) <br>
                                <small><?php echo date('d M Y', strtotime($rx['prescription_date'])); ?></small>
                                <div style="font-size:0.8rem; color:#2c8eb3;"><?php echo htmlspecialchars(substr($rx['diagnosis'], 0, 80)); ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    let medCount = 0;
    function addMedication() {
        medCount++;
        const list = document.getElementById('medicationsList');
        const row = document.createElement('div');
        row.className = 'medication-row';
        row.id = 'med-' + medCount;
        row.innerHTML = `
            <div class="form-group"><label>Medication name</label><input type="text" class="med-name" placeholder="e.g. Amoxicillin"></div>
            <div class="form-group"><label>Dosage</label><input type="text" class="med-dosage" placeholder="500mg"></div>
            <div class="form-group"><label>Frequency</label><input type="text" class="med-freq" placeholder="3x/day"></div>
            <button type="button" class="btn-remove-med" onclick="removeMedication('med-${medCount}')"><i class="fas fa-times"></i></button>
        `;
        list.appendChild(row);
    }
    function removeMedication(id) { document.getElementById(id)?.remove(); }
    function collectMedsArray() {
        const meds = [];
        document.querySelectorAll('.medication-row').forEach(row => {
            const name = row.querySelector('.med-name')?.value.trim();
            if (name) {
                meds.push({
                    name: name,
                    dosage: row.querySelector('.med-dosage')?.value.trim() || '',
                    frequency: row.querySelector('.med-freq')?.value.trim() || ''
                });
            }
        });
        return meds;
    }
    function previewCurrent() {
        const patientName = document.getElementById('patientName').value || '—';
        const age = document.getElementById('patientAge').value || '—';
        const gender = document.getElementById('patientGender').value || '—';
        const date = document.getElementById('rxDate').value || new Date().toISOString().split('T')[0];
        const diagnosis = document.getElementById('diagnosisText').value;
        const notes = document.getElementById('doctorNotes').value;
        const meds = collectMedsArray();
        let medsHtml = '';
        if (meds.length === 0) medsHtml = '<div style="padding:20px;text-align:center;">No medications added.</div>';
        else meds.forEach((m, idx) => {
            medsHtml += `<div class="rx-med-item"><div class="rx-med-number">${idx+1}</div><div><strong>${escapeHtml(m.name)}</strong><br><span>${escapeHtml(m.dosage)} ${escapeHtml(m.frequency)}</span></div></div>`;
        });
        document.getElementById('rxPreviewContent').innerHTML = `
            <div class="rx-preview-patient"><span><strong>Patient:</strong> ${escapeHtml(patientName)}</span><span><strong>Age:</strong> ${escapeHtml(age)}</span><span><strong>Gender:</strong> ${escapeHtml(gender)}</span><span><strong>Date:</strong> ${escapeHtml(date)}</span></div>
            ${diagnosis ? `<div class="rx-preview-diagnosis"><h4>Diagnosis</h4><p>${escapeHtml(diagnosis).replace(/\n/g,'<br>')}</p></div>` : ''}
            <h4 style="margin:1rem 0 0.8rem">Medications</h4>${medsHtml}
            ${notes ? `<div class="rx-preview-notes"><h4>Doctor's notes</h4><p>${escapeHtml(notes).replace(/\n/g,'<br>')}</p></div>` : ''}
        `;
    }
    function submitFormWithMeds() {
        const medsArray = collectMedsArray();
        document.getElementById('medicationsHidden').value = JSON.stringify(medsArray);
        document.getElementById('prescriptionForm').submit();
    }
    function clearForm() {
        document.getElementById('patientName').value = '';
        document.getElementById('patientAge').value = '';
        document.getElementById('patientGender').value = '';
        document.getElementById('rxDate').value = new Date().toISOString().split('T')[0];
        document.getElementById('diagnosisText').value = '';
        document.getElementById('doctorNotes').value = '';
        document.getElementById('medicationsList').innerHTML = '';
        medCount = 0;
        document.getElementById('rxPreviewContent').innerHTML = '<div style="color:#aaa; text-align:center;">Form cleared</div>';
    }
    function escapeHtml(str) { if(!str) return ''; return str.replace(/[&<>]/g, function(m){if(m==='&') return '&amp;'; if(m==='<') return '&lt;'; if(m==='>') return '&gt;'; return m;}); }
    window.addEventListener('DOMContentLoaded', () => { addMedication(); }); // optional starter row
</script>
</body>
</html>