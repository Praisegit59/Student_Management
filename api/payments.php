<?php
require __DIR__ . '/../config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

$studentId = trim($data['student_id'] ?? '');
$amount    = $data['amount'] ?? null;
$date      = trim($data['date'] ?? '');

if ($studentId === '' || !is_numeric($amount) || $amount <= 0 || $date === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Please provide a valid student_id, amount, and date.']);
    exit;
}

$pdo->beginTransaction();

try {
    // Lock the student row for the duration of this transaction to avoid
    // race conditions if two payments are submitted for the same student
    // at nearly the same time.
    $stmt = $pdo->prepare("SELECT total_fees FROM students WHERE id = ? FOR UPDATE");
    $stmt->execute([$studentId]);
    $student = $stmt->fetch();

    if (!$student) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode(['error' => 'Student not found.']);
        exit;
    }

    $sumStmt = $pdo->prepare(
        "SELECT COALESCE(SUM(amount), 0) AS paid, COUNT(*) AS cnt
         FROM installments WHERE student_id = ?"
    );
    $sumStmt->execute([$studentId]);
    $sums = $sumStmt->fetch();

    $remaining = (float) $student['total_fees'] - (float) $sums['paid'];

    if ((float) $amount > $remaining + 0.001) {
        $pdo->rollBack();
        http_response_code(400);
        echo json_encode(['error' => 'Amount exceeds pending balance of ' . number_format($remaining, 2) . '.']);
        exit;
    }

    $nextInstallment = (int) $sums['cnt'] + 1;

    $insert = $pdo->prepare(
        "INSERT INTO installments (student_id, amount, payment_date, installment_number)
         VALUES (?, ?, ?, ?)"
    );
    $insert->execute([$studentId, $amount, $date, $nextInstallment]);

    $pdo->commit();

    echo json_encode(['success' => true, 'installment_number' => $nextInstallment]);
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['error' => 'Could not record payment: ' . $e->getMessage()]);
}
