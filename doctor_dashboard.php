
<?php
session_start();
include 'avi.php';

if (!isset($_SESSION['doctor_id'])) {
    header("Location: login1.php");
    exit();
}

$doctor_id = $_SESSION['doctor_id'];

$doctor_sql = "SELECT full_name, specialty FROM doctors WHERE id = ?";
$stmt = $conn->prepare($doctor_sql);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$doctor = $stmt->get_result()->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $appointment_id = (int)$_POST['appointment_id'];
    $new_status = $_POST['status'];
    
    $update_sql = "UPDATE appointments SET status = ? WHERE id = ? AND doctor_id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("sii", $new_status, $appointment_id, $doctor_id);
    
    if ($update_stmt->execute()) {
        $success_message = "Appointment status updated successfully";
        
        $patient_sql = "SELECT p.full_name, p.id FROM appointments a 
                        JOIN patients p ON a.patient_id = p.id 
                        WHERE a.id = ?";
        $p_stmt = $conn->prepare($patient_sql);
        $p_stmt->bind_param("i", $appointment_id);
        $p_stmt->execute();
        $patient = $p_stmt->get_result()->fetch_assoc();
        
        $_SESSION['last_status_update'] = [
            'appointment_id' => $appointment_id,
            'patient_id' => $patient['id'],
            'patient_name' => $patient['full_name'],
            'status' => $new_status
        ];
    } else {
        $error_message = "An error occurred while updating status";
    }
}

$filter = $_GET['filter'] ?? 'upcoming';
$date_condition = ($filter === 'upcoming') ? "AND a.appointment_date >= CURDATE()" : "";
$order = ($filter === 'past') ? "DESC" : "ASC";

$appointments_sql = "
    SELECT a.*, p.full_name as patient_name, p.email, p.phone, p.gender, p.date_of_birth
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    WHERE a.doctor_id = ? $date_condition
    ORDER BY a.appointment_date $order, 
             FIELD(a.time_slot, 'morning', 'afternoon', 'evening')
";
$stmt = $conn->prepare($appointments_sql);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$appointments = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard | Health Without Distance</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --teal-900: #0d3340;
            --teal-800: #164e63;
            --teal-700: #1d6b89;
            --teal-600: #2189ac;
            --teal-500: #26a6ce;
            --teal-400: #56c1e2;
            --teal-100: #e0f5fc;
            --teal-50:  #f0fafd;
            --accent:   #f59e0b;
            --accent-light: #fef3c7;
            --success:  #10b981;
            --success-light: #d1fae5;
            --danger:   #ef4444;
            --danger-light: #fee2e2;
            --info:     #3b82f6;
            --info-light: #dbeafe;
            --neutral-900: #0f172a;
            --neutral-700: #334155;
            --neutral-500: #64748b;
            --neutral-300: #cbd5e1;
            --neutral-100: #f1f5f9;
            --neutral-50:  #f8fafc;
            --white: #ffffff;
            --shadow-sm: 0 1px 3px rgba(0,0,0,.07), 0 1px 2px rgba(0,0,0,.05);
            --shadow-md: 0 4px 16px rgba(0,0,0,.09);
            --shadow-lg: 0 12px 40px rgba(0,0,0,.12);
            --radius-sm: 10px;
            --radius-md: 16px;
            --radius-lg: 24px;
            --radius-xl: 32px;
        }

        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }

        body {
            font-family: 'Tajawal', sans-serif;
            background: #eef4f7;
            color: var(--neutral-900);
            min-height: 100vh;
            background-image:
                radial-gradient(ellipse 80% 50% at 0% 0%, rgba(33,137,172,.12) 0%, transparent 60%),
                radial-gradient(ellipse 60% 40% at 100% 100%, rgba(13,51,64,.1) 0%, transparent 60%);
        }

        /* ── SIDEBAR ── */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            width: 260px;
            background: linear-gradient(180deg, var(--teal-900) 0%, var(--teal-800) 100%);
            display: flex;
            flex-direction: column;
            padding: 0;
            z-index: 100;
            box-shadow: 4px 0 30px rgba(0,0,0,.25);
        }

        .sidebar-brand {
            padding: 2rem 1.5rem 1.5rem;
            border-bottom: 1px solid rgba(255,255,255,.08);
        }

        .sidebar-brand .logo-row {
            display: flex;
            align-items: center;
            gap: .75rem;
            margin-bottom: .5rem;
        }

        .sidebar-brand .logo-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--teal-500), var(--teal-700));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: white;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(38,166,206,.4);
        }

        .sidebar-brand .brand-name {
            font-size: .95rem;
            font-weight: 800;
            color: white;
            line-height: 1.2;
        }

        .sidebar-brand .brand-sub {
            font-size: .72rem;
            color: rgba(255,255,255,.5);
        }

        /* Doctor card in sidebar */
        .doctor-card-sidebar {
            margin: 1.25rem 1rem;
            background: rgba(255,255,255,.07);
            border-radius: var(--radius-md);
            padding: 1rem;
            border: 1px solid rgba(255,255,255,.1);
        }

        .doctor-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--teal-500), var(--teal-400));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            color: white;
            margin-bottom: .75rem;
            box-shadow: 0 4px 12px rgba(38,166,206,.3);
        }

        .doctor-card-sidebar .doc-name {
            font-size: .95rem;
            font-weight: 700;
            color: white;
            margin-bottom: .2rem;
        }

        .doctor-card-sidebar .doc-spec {
            font-size: .78rem;
            color: var(--teal-400);
            display: flex;
            align-items: center;
            gap: .35rem;
        }

        /* Nav links */
        .sidebar-nav {
            flex: 1;
            padding: .75rem .75rem;
            display: flex;
            flex-direction: column;
            gap: .25rem;
            overflow-y: auto;
        }

        .nav-label {
            font-size: .65rem;
            font-weight: 700;
            color: rgba(255,255,255,.3);
            text-transform: uppercase;
            letter-spacing: .08em;
            padding: .5rem .75rem .25rem;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: .75rem;
            padding: .7rem 1rem;
            border-radius: var(--radius-sm);
            text-decoration: none;
            color: rgba(255,255,255,.65);
            font-size: .875rem;
            font-weight: 500;
            transition: all .2s;
        }

        .nav-link i {
            width: 18px;
            text-align: center;
            font-size: .9rem;
        }

        .nav-link:hover {
            background: rgba(255,255,255,.08);
            color: white;
        }

        .nav-link.active {
            background: linear-gradient(135deg, var(--teal-600), var(--teal-700));
            color: white;
            box-shadow: 0 4px 12px rgba(33,137,172,.35);
        }

        .nav-link .badge {
            margin-left: auto;
            background: var(--accent);
            color: var(--neutral-900);
            font-size: .65rem;
            font-weight: 800;
            padding: .15rem .5rem;
            border-radius: 20px;
        }

        .sidebar-footer {
            padding: 1rem;
            border-top: 1px solid rgba(255,255,255,.08);
        }

        .logout-link {
            display: flex;
            align-items: center;
            gap: .75rem;
            padding: .7rem 1rem;
            border-radius: var(--radius-sm);
            text-decoration: none;
            color: rgba(255,100,100,.75);
            font-size: .875rem;
            font-weight: 500;
            transition: all .2s;
        }

        .logout-link:hover {
            background: rgba(239,68,68,.1);
            color: #f87171;
        }

        /* ── MAIN LAYOUT ── */
        .main {
            margin-left: 260px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* ── TOP BAR ── */
        .topbar {
            background: white;
            padding: 1rem 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid var(--neutral-100);
            box-shadow: var(--shadow-sm);
            position: sticky;
            top: 0;
            z-index: 50;
        }

        .topbar-title {
            font-size: 1.15rem;
            font-weight: 800;
            color: var(--neutral-900);
        }

        .topbar-title span {
            color: var(--teal-600);
        }

        .topbar-actions {
            display: flex;
            align-items: center;
            gap: .75rem;
        }

        .topbar-btn {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            border: 1.5px solid var(--neutral-100);
            background: var(--neutral-50);
            color: var(--neutral-500);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all .2s;
            font-size: .9rem;
        }

        .topbar-btn:hover {
            border-color: var(--teal-400);
            color: var(--teal-600);
            background: var(--teal-50);
        }

        .topbar-date {
            font-size: .8rem;
            color: var(--neutral-500);
            background: var(--neutral-50);
            border: 1px solid var(--neutral-100);
            padding: .4rem .9rem;
            border-radius: 8px;
        }

        /* ── PAGE CONTENT ── */
        .page-content {
            flex: 1;
            padding: 2rem;
            max-width: 1200px;
            width: 100%;
        }

        /* ── ALERTS ── */
        .alert {
            display: flex;
            align-items: center;
            gap: .75rem;
            padding: .9rem 1.25rem;
            border-radius: var(--radius-sm);
            font-size: .9rem;
            font-weight: 500;
            margin-bottom: 1.5rem;
            animation: slideDown .3s ease;
        }

        @keyframes slideDown {
            from { opacity:0; transform: translateY(-10px); }
            to   { opacity:1; transform: translateY(0); }
        }

        .alert-success { background: var(--success-light); color: #065f46; border: 1px solid #6ee7b7; }
        .alert-error   { background: var(--danger-light);  color: #7f1d1d;  border: 1px solid #fca5a5; }

        /* ── STATS ROW ── */
        .stats-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.25rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: var(--radius-md);
            padding: 1.4rem 1.5rem;
            box-shadow: var(--shadow-sm);
            display: flex;
            align-items: center;
            gap: 1rem;
            border: 1px solid var(--neutral-100);
            transition: box-shadow .2s, transform .2s;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            border-radius: var(--radius-md) 0 0 var(--radius-md);
        }

        .stat-card.blue::before   { background: var(--info); }
        .stat-card.teal::before   { background: var(--teal-500); }
        .stat-card.green::before  { background: var(--success); }
        .stat-card.amber::before  { background: var(--accent); }

        .stat-card:hover {
            box-shadow: var(--shadow-md);
            transform: translateY(-3px);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        .stat-icon.blue  { background: var(--info-light);    color: var(--info); }
        .stat-icon.teal  { background: var(--teal-100);      color: var(--teal-600); }
        .stat-icon.green { background: var(--success-light); color: var(--success); }
        .stat-icon.amber { background: var(--accent-light);  color: #b45309; }

        .stat-info .stat-num {
            font-size: 1.6rem;
            font-weight: 900;
            color: var(--neutral-900);
            line-height: 1;
            margin-bottom: .2rem;
        }

        .stat-info .stat-label {
            font-size: .78rem;
            color: var(--neutral-500);
            font-weight: 500;
        }

        /* ── MAIN CARD ── */
        .main-card {
            background: white;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--neutral-100);
            overflow: hidden;
        }

        .card-top {
            padding: 1.25rem 1.75rem;
            border-bottom: 1px solid var(--neutral-100);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
            background: var(--neutral-50);
        }

        .card-top-left {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            flex-wrap: wrap;
        }

        .card-title {
            font-size: 1rem;
            font-weight: 800;
            color: var(--neutral-900);
            display: flex;
            align-items: center;
            gap: .5rem;
        }

        .card-title i { color: var(--teal-600); }

        /* Filter Pills */
        .filter-pills {
            display: flex;
            gap: .4rem;
            background: var(--neutral-100);
            border-radius: 30px;
            padding: 4px;
        }

        .filter-pill {
            padding: .35rem 1rem;
            border-radius: 24px;
            text-decoration: none;
            font-size: .8rem;
            font-weight: 600;
            color: var(--neutral-500);
            transition: all .2s;
            display: flex;
            align-items: center;
            gap: .35rem;
        }

        .filter-pill:hover { color: var(--neutral-900); }

        .filter-pill.active {
            background: var(--teal-700);
            color: white;
            box-shadow: 0 2px 8px rgba(29,107,137,.3);
        }

        /* Search */
        .search-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        .search-wrap i {
            position: absolute;
            left: .9rem;
            color: var(--neutral-300);
            font-size: .85rem;
            pointer-events: none;
        }

        .search-wrap input {
            padding: .5rem 1rem .5rem 2.4rem;
            border: 1.5px solid var(--neutral-100);
            border-radius: 10px;
            font-family: 'Tajawal', sans-serif;
            font-size: .85rem;
            color: var(--neutral-900);
            background: white;
            width: 220px;
            transition: all .2s;
            outline: none;
        }

        .search-wrap input:focus {
            border-color: var(--teal-400);
            box-shadow: 0 0 0 3px rgba(38,166,206,.1);
            width: 260px;
        }

        /* ── TABLE ── */
        .table-wrap { overflow-x: auto; }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead tr {
            background: var(--neutral-50);
        }

        th {
            padding: .85rem 1.25rem;
            text-align: left;
            font-size: .78rem;
            font-weight: 700;
            color: var(--neutral-500);
            text-transform: uppercase;
            letter-spacing: .04em;
            border-bottom: 2px solid var(--neutral-100);
            white-space: nowrap;
        }

        td {
            padding: 1rem 1.25rem;
            border-bottom: 1px solid var(--neutral-100);
            font-size: .875rem;
            color: var(--neutral-700);
            vertical-align: middle;
        }

        tbody tr {
            transition: background .15s;
        }

        tbody tr:hover { background: var(--teal-50); }
        tbody tr:last-child td { border-bottom: none; }

        /* Patient cell */
        .patient-cell {
            display: flex;
            align-items: center;
            gap: .75rem;
        }

        .patient-initials {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--teal-500), var(--teal-700));
            color: white;
            font-size: .8rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .patient-name-text {
            font-weight: 700;
            color: var(--teal-800);
            font-size: .9rem;
        }

        /* Date cell */
        .date-cell {
            display: flex;
            flex-direction: column;
            gap: .1rem;
        }

        .date-main { font-weight: 600; color: var(--neutral-900); }
        .date-sub  { font-size: .75rem; color: var(--neutral-500); }

        /* Time slot */
        .time-slot {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            font-size: .8rem;
            font-weight: 600;
            padding: .3rem .8rem;
            border-radius: 20px;
        }

        .time-morning   { background: #fff7ed; color: #c2410c; }
        .time-afternoon { background: #fefce8; color: #a16207; }
        .time-evening   { background: #eef2ff; color: #4338ca; }

        /* Status badges */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            padding: .3rem .9rem;
            border-radius: 20px;
            font-size: .78rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .status-badge::before {
            content: '';
            width: 6px;
            height: 6px;
            border-radius: 50%;
            display: inline-block;
        }

        .status-pending   { background: #fff7ed; color: #c2410c; }
        .status-pending::before   { background: #f97316; }
        .status-confirmed { background: var(--info-light); color: #1e40af; }
        .status-confirmed::before { background: var(--info); }
        .status-completed { background: var(--success-light); color: #065f46; }
        .status-completed::before { background: var(--success); }
        .status-cancelled { background: var(--danger-light); color: #991b1b; }
        .status-cancelled::before { background: var(--danger); }

        /* Action buttons */
        .actions-cell {
            display: flex;
            gap: .5rem;
            align-items: center;
        }

        .btn-sm {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            padding: .35rem .85rem;
            border-radius: 8px;
            font-size: .78rem;
            font-weight: 600;
            cursor: pointer;
            border: none;
            font-family: 'Tajawal', sans-serif;
            transition: all .2s;
        }

        .btn-view {
            background: var(--teal-100);
            color: var(--teal-700);
        }

        .btn-view:hover {
            background: var(--teal-500);
            color: white;
            box-shadow: 0 3px 8px rgba(38,166,206,.3);
        }

        .btn-edit {
            background: var(--success-light);
            color: #065f46;
        }

        .btn-edit:hover {
            background: var(--success);
            color: white;
            box-shadow: 0 3px 8px rgba(16,185,129,.3);
        }

        /* Empty state */
        .empty-state {
            padding: 4rem 2rem;
            text-align: center;
        }

        .empty-state .empty-icon {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            background: var(--neutral-100);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            color: var(--neutral-300);
            margin: 0 auto 1rem;
        }

        .empty-state p {
            color: var(--neutral-500);
            font-size: .95rem;
        }

        /* ── MODALS ── */
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15,23,42,.55);
            backdrop-filter: blur(4px);
            z-index: 500;
            justify-content: center;
            align-items: center;
            padding: 1rem;
        }

        .modal-overlay.open { display: flex; }

        .modal-box {
            background: white;
            border-radius: var(--radius-lg);
            width: 100%;
            max-width: 460px;
            box-shadow: var(--shadow-lg);
            animation: modalIn .25s cubic-bezier(.34,1.56,.64,1);
        }

        @keyframes modalIn {
            from { opacity:0; transform: scale(.92) translateY(20px); }
            to   { opacity:1; transform: scale(1) translateY(0); }
        }

        .modal-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid var(--neutral-100);
        }

        .modal-head h3 {
            font-size: 1rem;
            font-weight: 800;
            color: var(--neutral-900);
            display: flex;
            align-items: center;
            gap: .5rem;
        }

        .modal-head h3 i { color: var(--teal-600); }

        .modal-close {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            border: none;
            background: var(--neutral-100);
            color: var(--neutral-500);
            cursor: pointer;
            font-size: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all .2s;
        }

        .modal-close:hover { background: var(--danger-light); color: var(--danger); }

        .modal-body {
            padding: 1.5rem;
        }

        .detail-row {
            display: flex;
            align-items: flex-start;
            gap: .75rem;
            padding: .8rem;
            border-radius: var(--radius-sm);
            background: var(--neutral-50);
            margin-bottom: .6rem;
            border: 1px solid var(--neutral-100);
        }

        .detail-row:last-child { margin-bottom: 0; }

        .detail-icon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: var(--teal-100);
            color: var(--teal-600);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: .85rem;
            flex-shrink: 0;
        }

        .detail-label {
            font-size: .72rem;
            color: var(--neutral-500);
            font-weight: 600;
            margin-bottom: .1rem;
        }

        .detail-value {
            font-size: .9rem;
            font-weight: 700;
            color: var(--neutral-900);
        }

        /* Status select in modal */
        .status-select-wrap {
            margin-bottom: 1rem;
        }

        .status-select-wrap label {
            display: block;
            font-size: .82rem;
            font-weight: 700;
            color: var(--neutral-700);
            margin-bottom: .5rem;
        }

        .status-select-wrap select {
            width: 100%;
            padding: .75rem 1rem;
            border: 2px solid var(--neutral-100);
            border-radius: 12px;
            font-family: 'Tajawal', sans-serif;
            font-size: .9rem;
            color: var(--neutral-900);
            background: var(--neutral-50);
            appearance: none;
            outline: none;
            transition: border-color .2s;
            cursor: pointer;
        }

        .status-select-wrap select:focus {
            border-color: var(--teal-400);
            box-shadow: 0 0 0 3px rgba(38,166,206,.1);
            background: white;
        }

        .btn-save {
            width: 100%;
            padding: .85rem;
            background: linear-gradient(135deg, var(--teal-600), var(--teal-700));
            color: white;
            font-family: 'Tajawal', sans-serif;
            font-size: .95rem;
            font-weight: 700;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            transition: all .2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: .5rem;
            box-shadow: 0 4px 14px rgba(33,137,172,.35);
        }

        .btn-save:hover {
            background: linear-gradient(135deg, var(--teal-700), var(--teal-800));
            box-shadow: 0 6px 20px rgba(33,137,172,.45);
            transform: translateY(-1px);
        }

        /* ── RESPONSIVE ── */
        @media (max-width: 1024px) {
            .stats-row { grid-template-columns: repeat(2, 1fr); }
        }

        @media (max-width: 768px) {
            .sidebar { display: none; }
            .main { margin-left: 0; }
            .page-content { padding: 1rem; }
            .stats-row { grid-template-columns: repeat(2, 1fr); gap: .75rem; }
            .card-top { flex-direction: column; align-items: flex-start; }
            th, td { padding: .7rem .9rem; }
        }

        @media (max-width: 480px) {
            .stats-row { grid-template-columns: 1fr 1fr; }
        }

        /* Scroll bar */
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: var(--neutral-300); border-radius: 3px; }
    </style>
</head>
<body>

<!-- ── SIDEBAR ── -->
<aside class="sidebar">
    <div class="sidebar-brand">
        <div class="logo-row">
            <div class="logo-icon"><i class="fas fa-heartbeat"></i></div>
            <div>
                <div class="brand-name">Health Without Distance</div>
            </div>
        </div>
    </div>

    <div class="doctor-card-sidebar">
        <div class="doctor-avatar"><i class="fas fa-user-md"></i></div>
        <div class="doc-name">Dr. <?= htmlspecialchars($doctor['full_name']) ?></div>
        <div class="doc-spec"><i class="fas fa-stethoscope"></i> <?= htmlspecialchars($doctor['specialty']) ?></div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-label">Main Menu</div>
        <a href="#" class="nav-link active">
            <i class="fas fa-calendar-check"></i>
            Appointments
            <span class="badge" id="sidebarBadge">—</span>
        </a>
        <a href="avai.php" class="nav-link">
            <i class="fas fa-clock"></i>
            My Available Slots
        </a>
        <a href="consultation/filesdoctor/index.php
        " class="nav-link">
            <i class="fas fa-comments"></i>
            consultation
        </a>
        <a href="prsepction.php" class="nav-link">
            <i class="fas fa-prescription"></i>
            create prescription
        </a>
        

        <div class="nav-label" style="margin-top:.5rem;">Settings</div>
        <a href="profil.php" class="nav-link">
            <i class="fas fa-user-cog"></i>
            Profile
        </a>
        
        <a href="#" class="nav-link">
            <i class="fas fa-bell"></i>
            Notifications
        </a>
    </nav>

    <div class="sidebar-footer">
        <a href="logut.php" class="logout-link">
            <i class="fas fa-sign-out-alt"></i>
            Logout
        </a>
    </div>
</aside>

<!-- ── MAIN ── -->
<div class="main">

    <!-- Top Bar -->
    <header class="topbar">
        <div class="topbar-title">Doctor <span>Dashboard</span></div>
        <div class="topbar-actions">
            <div class="topbar-date" id="currentDate"></div>
            <button class="topbar-btn" title="Notifications"><i class="fas fa-bell"></i></button>
            
        </div>
    </header>

    <!-- Page Content -->
    <div class="page-content">

        <?php if (isset($success_message)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?= htmlspecialchars($success_message) ?>
        </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?= htmlspecialchars($error_message) ?>
        </div>
        <?php endif; ?>

        <!-- Stats Row -->
        <div class="stats-row" id="statsRow">
            <div class="stat-card teal">
                <div class="stat-icon teal"><i class="fas fa-calendar-alt"></i></div>
                <div class="stat-info">
                    <div class="stat-num" id="statTotal">—</div>
                    <div class="stat-label">Total Appointments</div>
                </div>
            </div>
            <div class="stat-card blue">
                <div class="stat-icon blue"><i class="fas fa-hourglass-half"></i></div>
                <div class="stat-info">
                    <div class="stat-num" id="statPending">—</div>
                    <div class="stat-label">Pending</div>
                </div>
            </div>
            <div class="stat-card green">
                <div class="stat-icon green"><i class="fas fa-check-double"></i></div>
                <div class="stat-info">
                    <div class="stat-num" id="statConfirmed">—</div>
                    <div class="stat-label">Confirmed & Completed</div>
                </div>
            </div>
            <div class="stat-card amber">
                <div class="stat-icon amber"><i class="fas fa-calendar-day"></i></div>
                <div class="stat-info">
                    <div class="stat-num" id="statToday">—</div>
                    <div class="stat-label">Today's Appointments</div>
                </div>
            </div>
        </div>

        <!-- Appointments Card -->
        <div class="main-card">
            <div class="card-top">
                <div class="card-top-left">
                    <div class="card-title">
                        <i class="fas fa-calendar-check"></i>
                        Appointments List
                    </div>
                    <div class="filter-pills">
                        <a href="?filter=upcoming" class="filter-pill <?= $filter==='upcoming'?'active':'' ?>">
                            <i class="fas fa-calendar-day"></i> Upcoming
                        </a>
                        <a href="?filter=past" class="filter-pill <?= $filter==='past'?'active':'' ?>">
                            <i class="fas fa-history"></i> Past
                        </a>
                        <a href="?filter=all" class="filter-pill <?= $filter==='all'?'active':'' ?>">
                            <i class="fas fa-list"></i> All
                        </a>
                    </div>
                </div>
                <div class="search-wrap">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" placeholder="Search by patient name...">
                </div>
            </div>

            <div class="table-wrap">
                <table id="appointmentsTable">
                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Status</th>
                            <th>Booking Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($appointments->num_rows > 0): ?>
                        <?php while ($app = $appointments->fetch_assoc()):
                            $initials = mb_substr($app['patient_name'], 0, 1);
                            $time_map = [
                                'morning'   => ['label'=>'Morning (8-12)',  'class'=>'time-morning',   'icon'=>'☀️'],
                                'afternoon' => ['label'=>'Afternoon (12-4)', 'class'=>'time-afternoon',  'icon'=>'🌤'],
                                'evening'   => ['label'=>'Evening (4-8)',   'class'=>'time-evening',    'icon'=>'🌙'],
                            ];
                            $t = $time_map[$app['time_slot']] ?? ['label'=>$app['time_slot'],'class'=>'','icon'=>'🕐'];
                            $status_map = [
                                'pending'   => 'Pending',
                                'confirmed' => 'Confirmed',
                                'completed' => 'Completed',
                                'cancelled' => 'Cancelled',
                            ];
                        ?>
                        <tr data-patient-name="<?= htmlspecialchars($app['patient_name']) ?>">
                            <td>
                                <div class="patient-cell">
                                    <div class="patient-initials"><?= $initials ?></div>
                                    <span class="patient-name-text"><?= htmlspecialchars($app['patient_name']) ?></span>
                                </div>
                            </td>
                            <td>
                                <div class="date-cell">
                                    <span class="date-main"><?= date('Y/m/d', strtotime($app['appointment_date'])) ?></span>
                                    <span class="date-sub"><?= date('l', strtotime($app['appointment_date'])) ?></span>
                                </div>
                            </td>
                            <td>
                                <span class="time-slot <?= $t['class'] ?>">
                                    <?= $t['icon'] ?> <?= $t['label'] ?>
                                </span>
                            </td>
                            <td>
                                <span class="status-badge status-<?= $app['status'] ?>">
                                    <?= $status_map[$app['status']] ?? $app['status'] ?>
                                </span>
                            </td>
                            <td><?= date('Y/m/d', strtotime($app['created_at'])) ?></td>
                            <td>
                                <div class="actions-cell">
                                    <button class="btn-sm btn-view"
                                        onclick="viewPatient(<?= $app['patient_id'] ?>, '<?= htmlspecialchars($app['patient_name'], ENT_QUOTES) ?>', '<?= htmlspecialchars($app['email'], ENT_QUOTES) ?>', '<?= htmlspecialchars($app['phone'], ENT_QUOTES) ?>', '<?= $app['gender'] ?>', '<?= $app['date_of_birth'] ?>')">
                                        <i class="fas fa-eye"></i> View
                                    </button>
                                    <button class="btn-sm btn-edit"
                                        onclick="updateStatus(<?= $app['id'] ?>, '<?= $app['status'] ?>')">
                                        <i class="fas fa-pen"></i> Update
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6">
                                <div class="empty-state">
                                    <div class="empty-icon"><i class="fas fa-calendar-times"></i></div>
                                    <p>There are no appointments to display in this section</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div><!-- /page-content -->
</div><!-- /main -->

<!-- ── PATIENT MODAL ── -->
<div id="patientModal" class="modal-overlay">
    <div class="modal-box">
        <div class="modal-head">
            <h3><i class="fas fa-user-circle"></i> Patient Information</h3>
            <button class="modal-close" onclick="closeModal('patientModal')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body" id="patientDetails"></div>
    </div>
</div>

<!-- ── STATUS MODAL ── -->
<div id="statusModal" class="modal-overlay">
    <div class="modal-box">
        <div class="modal-head">
            <h3><i class="fas fa-exchange-alt"></i> Update Appointment Status</h3>
            <button class="modal-close" onclick="closeModal('statusModal')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <form method="POST" action="">
                <input type="hidden" name="appointment_id" id="update_appointment_id">
                <input type="hidden" name="update_status" value="1">
                <div class="status-select-wrap">
                    <label>Select new status:</label>
                    <select name="status" id="update_status" required>
                        <option value="pending">⏳ Pending</option>
                        <option value="confirmed">✅ Confirmed</option>
                        <option value="completed">✔️ Completed</option>
                        <option value="cancelled">❌ Cancelled</option>
                    </select>
                </div>
                <button type="submit" class="btn-save">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    // Current date
    (function(){
        const d = new Date();
        const opts = { weekday:'long', year:'numeric', month:'long', day:'numeric' };
        document.getElementById('currentDate').textContent = d.toLocaleDateString('en-US', opts);
    })();

    // Compute stats from table
    (function(){
        const rows = document.querySelectorAll('#appointmentsTable tbody tr[data-patient-name]');
        let total=0, pending=0, confirmed=0, today=0;
        const todayStr = new Date().toISOString().slice(0,10).replace(/-/g,'/');

        rows.forEach(r => {
            total++;
            const statusEl = r.querySelector('.status-badge');
            if(!statusEl) return;
            const cls = [...statusEl.classList].find(c => c.startsWith('status-') && c !== 'status-badge');
            const s = cls ? cls.replace('status-','') : '';
            if(s === 'pending') pending++;
            if(s === 'confirmed' || s === 'completed') confirmed++;
            const dateTd = r.cells[1]?.querySelector('.date-main')?.textContent || '';
            if(dateTd === todayStr) today++;
        });

        document.getElementById('statTotal').textContent     = total;
        document.getElementById('statPending').textContent   = pending;
        document.getElementById('statConfirmed').textContent = confirmed;
        document.getElementById('statToday').textContent     = today;
        const badge = document.getElementById('sidebarBadge');
        if(badge) badge.textContent = total;
    })();

    // Search
    document.getElementById('searchInput').addEventListener('input', function(){
        const q = this.value.toLowerCase();
        document.querySelectorAll('#appointmentsTable tbody tr[data-patient-name]').forEach(r => {
            r.style.display = r.getAttribute('data-patient-name').toLowerCase().includes(q) ? '' : 'none';
        });
    });

    // Modal helpers
    function openModal(id)  { document.getElementById(id).classList.add('open'); }
    function closeModal(id) { document.getElementById(id).classList.remove('open'); }

    window.addEventListener('click', function(e){
        ['patientModal','statusModal'].forEach(id => {
            if(e.target === document.getElementById(id)) closeModal(id);
        });
    });

    // Patient modal
    function viewPatient(id, name, email, phone, gender, dob){
        const genderLabel = gender === 'Male' ? 'Male' : 'Female';
        document.getElementById('patientDetails').innerHTML = `
            <div class="detail-row">
                <div class="detail-icon"><i class="fas fa-user"></i></div>
                <div><div class="detail-label">Full Name</div><div class="detail-value">${name}</div></div>
            </div>
            <div class="detail-row">
                <div class="detail-icon"><i class="fas fa-envelope"></i></div>
                <div><div class="detail-label">Email</div><div class="detail-value">${email || '—'}</div></div>
            </div>
            <div class="detail-row">
                <div class="detail-icon"><i class="fas fa-phone"></i></div>
                <div><div class="detail-label">Phone Number</div><div class="detail-value">${phone || '—'}</div></div>
            </div>
            <div class="detail-row">
                <div class="detail-icon"><i class="fas fa-venus-mars"></i></div>
                <div><div class="detail-label">Gender</div><div class="detail-value">${genderLabel}</div></div>
            </div>
            <div class="detail-row">
                <div class="detail-icon"><i class="fas fa-birthday-cake"></i></div>
                <div><div class="detail-label">Date of Birth</div><div class="detail-value">${dob || 'Not provided'}</div></div>
            </div>
        `;
        openModal('patientModal');
    }

    // Status modal
    function updateStatus(appointmentId, currentStatus){
        document.getElementById('update_appointment_id').value = appointmentId;
        document.getElementById('update_status').value = currentStatus || 'pending';
        openModal('statusModal');
    }
</script>

<!-- Firebase Integration for real-time notifications -->
<script type="module">
    import { initializeApp } from "https://www.gstatic.com/firebasejs/10.7.0/firebase-app.js";
    import { getDatabase, ref, onChildAdded, push, set } from "https://www.gstatic.com/firebasejs/10.7.0/firebase-database.js";

    const firebaseConfig = {
        apiKey: "AIzaSyCZW3ow06GQyVQ3GBAgWYV8dl6mhMsRarc",
        authDomain: "health-without-distance.firebaseapp.com",
        databaseURL: "https://health-without-distance-default-rtdb.firebaseio.com",
        projectId: "health-without-distance"
    };

    const app = initializeApp(firebaseConfig);
    const rtdb = getDatabase(app);
    const doctorId = <?= $doctor_id ?>;
    const notificationsRef = ref(rtdb, `notifications/doctor_${doctorId}`);

    onChildAdded(notificationsRef, (snapshot) => {
        const notification = snapshot.val();
        if (notification.type === 'new_booking') {
            if (Notification.permission === 'granted') {
                new Notification('📅 New Booking!', {
                    body: `New booking from ${notification.patientName} on ${notification.date}`,
                    icon: '/favicon.ico'
                });
            }
            const alertDiv = document.createElement('div');
            alertDiv.className = 'alert alert-success';
            alertDiv.innerHTML = `<i class="fas fa-bell"></i> New booking from ${notification.patientName} on ${notification.date}`;
            document.querySelector('.page-content').prepend(alertDiv);
            setTimeout(() => alertDiv.remove(), 5000);
            setTimeout(() => location.reload(), 3000);
        }
    });

    if (Notification.permission === 'default') Notification.requestPermission();

    <?php if (isset($_SESSION['last_status_update'])): ?>
    (async function() {
        const update = <?= json_encode($_SESSION['last_status_update']) ?>;
        const statusEnglish = { pending:'Pending', confirmed:'Confirmed', completed:'Completed', cancelled:'Cancelled' };
        const patientNotificationRef = ref(rtdb, `notifications/patient_${update.patient_id}`);
        const newNotification = push(patientNotificationRef);
        await set(newNotification, {
            type: 'status_update',
            appointmentId: update.appointment_id,
            status: statusEnglish[update.status],
            timestamp: Date.now(),
            read: false
        });
    })();
    <?php unset($_SESSION['last_status_update']); ?>
    <?php endif; ?>
</script>

</body>
</html>