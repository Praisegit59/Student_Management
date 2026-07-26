<?php
require __DIR__ . '/../config.php';
header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $instStmt = $pdo->prepare(
        "SELECT amount, payment_date AS date, installment_number
         FROM installments
         WHERE student_id = ?
         ORDER BY installment_number ASC"
    );

    if (isset($_GET['id']) && $_GET['id'] !== '') {
        $stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
        $stmt->execute([$_GET['id']]);
        $student = $stmt->fetch();

        if (!$student) {
            http_response_code(404);
            echo json_encode(['error' => 'Student not found.']);
            exit;
        }

        $instStmt->execute([$_GET['id']]);
        $student['total_fees'] = (float) $student['total_fees'];
        $student['installments'] = array_map(function ($row) {
            $row['amount'] = (float) $row['amount'];
            return $row;
        }, $instStmt->fetchAll());

        echo json_encode($student);
        exit;
    }

    $students = $pdo->query("SELECT * FROM students ORDER BY name ASC")->fetchAll();
    foreach ($students as &$s) {
        $s['total_fees'] = (float) $s['total_fees'];
        $instStmt->execute([$s['id']]);
        $s['installments'] = array_map(function ($row) {
            $row['amount'] = (float) $row['amount'];
            return $row;
        }, $instStmt->fetchAll());
    }
    unset($s);

    echo json_encode($students);
    exit;
}

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    $id         = trim($data['id'] ?? '');
    $name       = trim($data['name'] ?? '');
    $department = trim($data['department'] ?? '');
    $totalFees  = $data['total_fees'] ?? null;

    if ($id === '' || $name === '' || $department === '' || !is_numeric($totalFees) || $totalFees < 0) {
        http_response_code(400);
        echo json_encode(['error' => 'Please provide a valid id, name, department, and total_fees.']);
        exit;
    }

    $check = $pdo->prepare("SELECT id FROM students WHERE id = ?");
    $check->execute([$id]);
    if ($check->fetch()) {
        http_response_code(409);
        echo json_encode(['error' => 'A student with this ID already exists.']);
        exit;
    }

    $stmt = $pdo->prepare(
        "INSERT INTO students (id, name, department, total_fees) VALUES (?, ?, ?, ?)"
    );
    $stmt->execute([$id, $name, $department, $totalFees]);

    echo json_encode(['success' => true]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed.']);
