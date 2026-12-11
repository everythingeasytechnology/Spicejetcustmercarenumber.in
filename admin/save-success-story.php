<?php

session_start();
if (empty($_SESSION['admin_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$token = $_POST['csrf_token'] ?? null;
if (empty($_SESSION['csrf_token']) || !is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
    http_response_code(403);
    exit('Invalid security token.');
}

require_once __DIR__ . '/../includes/success-stories.php';

function redirectToSuccessStories(array $feedback, ?int $editId = null): void
{
    $_SESSION['success_story_feedback'] = $feedback;
    $target = $editId === null ? '#success-stories' : '?edit_story=' . $editId . '#story-editor';
    header('Location: success-stories.php' . $target, true, 303);
    exit;
}

$action = $_POST['action'] ?? '';
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!in_array($action, ['save', 'delete'], true) || $id === false || ($action === 'delete' && $id === null)) {
    http_response_code(400);
    exit('Invalid success story request.');
}

$story = [];
if ($action === 'save') {
    $fields = [
        'reference_code' => ['Reference code', 32, true],
        'candidate_name' => ['Candidate name', 120, true],
        'category' => ['Category', 6, true],
        'job_role' => ['Job role', 120, true],
        'location' => ['Selected location', 150, true],
        'training_date' => ['Training date', 10, true],
        'appointment_status' => ['Appointment status', 80, true],
        'quote' => ['Quote', 1000, false],
        'notice_url' => ['Appointment notice URL', 2048, false],
    ];

    $errors = [];
    foreach ($fields as $field => [$label, $limit, $required]) {
        $value = $_POST[$field] ?? '';
        $story[$field] = is_string($value) ? trim($value) : '';
        if (!is_string($value) || !preg_match('/\A.{0,' . $limit . '}\z/us', $story[$field])) {
            $errors[$field] = $label . ' must be valid text up to ' . $limit . ' characters.';
        } elseif ($required && $story[$field] === '') {
            $errors[$field] = $label . ' is required.';
        }
    }
    $story['is_verified'] = ($_POST['is_verified'] ?? '') === '1' ? 1 : 0;

    if (!isset($errors['category']) && !isset(SUCCESS_STORY_CATEGORIES[$story['category']])) {
        $errors['category'] = 'Select a valid category.';
    }

    if (!isset($errors['training_date'])) {
        $validDate = preg_match('/\A([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})\z/', $story['training_date'], $parts)
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
        if (!$validDate) $errors['training_date'] = 'Enter a valid training date.';
    }

    $noticeUrl = $story['notice_url'];
    if ($noticeUrl !== '' && !isset($errors['notice_url']) && (!filter_var($noticeUrl, FILTER_VALIDATE_URL)
        || !in_array(strtolower(parse_url($noticeUrl, PHP_URL_SCHEME) ?? ''), ['https', 'http'], true))) {
        $errors['notice_url'] = 'Enter an appointment notice URL starting with https:// or http://.';
    }

    if ($errors) {
        redirectToSuccessStories(['errors' => $errors, 'old' => $story], $id);
    }
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    require_once __DIR__ . '/../config.php';

    if ($action === 'delete') {
        $stmt = $conn->prepare('DELETE FROM success_stories WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();

        if ($stmt->affected_rows === 0) {
            redirectToSuccessStories(['errors' => ['This success story has already been removed.']]);
        }

        redirectToSuccessStories(['message' => 'Success story deleted.']);
    }

    $values = [
        $story['reference_code'], $story['candidate_name'], $story['category'], $story['job_role'], $story['location'],
        $story['training_date'], $story['appointment_status'], $story['is_verified'], $story['quote'], $story['notice_url'],
    ];
    if ($id === null) {
        $stmt = $conn->prepare('INSERT INTO success_stories (reference_code, candidate_name, category, job_role,
            location, training_date, appointment_status, is_verified, quote, notice_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('sssssssiss', ...$values);
    } else {
        $stmt = $conn->prepare('UPDATE success_stories SET reference_code = ?, candidate_name = ?, category = ?,
            job_role = ?, location = ?, training_date = ?, appointment_status = ?, is_verified = ?, quote = ?, notice_url = ? WHERE id = ?');
        $values[] = $id;
        $stmt->bind_param('sssssssissi', ...$values);
    }
    $stmt->execute();

    if ($id !== null && $stmt->affected_rows === 0) {
        $check = $conn->prepare('SELECT id FROM success_stories WHERE id = ?');
        $check->bind_param('i', $id);
        $check->execute();
        if (!$check->get_result()->fetch_row()) {
            redirectToSuccessStories(['errors' => ['This success story has already been removed.']]);
        }
    }

    redirectToSuccessStories(['message' => $id === null ? 'Success story added.' : 'Success story updated.']);
} catch (mysqli_sql_exception $error) {
    $message = 'The success story change could not be saved. Please try again.';
    if ($error->getCode() === 1062) {
        $message = 'A success story with this reference code already exists.';
    } else {
        error_log('Unable to change success story (database error ' . $error->getCode() . ').');
    }
    redirectToSuccessStories(['errors' => [$message], 'old' => $story], $action === 'save' ? $id : null);
}
