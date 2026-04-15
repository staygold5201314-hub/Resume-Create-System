<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}

$user_id = (int) $_SESSION['user_id'];
$resume_id = isset($_POST['resume_id']) ? (int) $_POST['resume_id'] : 0;

if ($resume_id < 1 || !$db) {
    $_SESSION['flash_error'] = 'Invalid request.';
    header('Location: index.php');
    exit();
}

try {
    $sel = $db->prepare('SELECT id, image_path FROM resumes WHERE id = :id AND user_id = :user_id');
    $sel->execute([':id' => $resume_id, ':user_id' => $user_id]);
    $row = $sel->fetch();

    if (!$row) {
        $_SESSION['flash_error'] = 'Resume not found or access denied.';
        header('Location: index.php');
        exit();
    }

    if (!empty($row['image_path']) && is_string($row['image_path'])) {
        $path = $row['image_path'];
        if ($path !== '' && !preg_match('#\.\.#', $path) && strncmp($path, 'uploads/', 8) === 0 && file_exists($path)) {
            @unlink($path);
        }
    }

    $del = $db->prepare('DELETE FROM resumes WHERE id = :id AND user_id = :user_id');
    $del->execute([':id' => $resume_id, ':user_id' => $user_id]);

    $_SESSION['flash_success'] = 'Resume deleted.';
} catch (PDOException $e) {
    error_log('Delete resume: ' . $e->getMessage());
    $_SESSION['flash_error'] = 'Could not delete resume. Please try again.';
}

header('Location: index.php');
exit();
