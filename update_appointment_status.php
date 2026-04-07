
<?php
session_start();
include 'avi.php';

header('Content-Type: application/json');

if (!isset($_SESSION['doctor_id'])) {
    echo json_encode(['success' => false, 'message' => 'غير مصرح']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $appointment_id = (int)$data['appointment_id'];
    $new_status = $data['status'];
    $doctor_id = $_SESSION['doctor_id'];
    
    $sql = "UPDATE appointments SET status = ? WHERE id = ? AND doctor_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sii", $new_status, $appointment_id, $doctor_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'تم التحديث']);
    } else {
        echo json_encode(['success' => false, 'message' => 'خطأ في التحديث']);
    }
}
?>