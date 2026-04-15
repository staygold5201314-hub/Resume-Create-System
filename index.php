<?php
session_start();
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    // Clear remember me cookies
    setcookie('remember_user', '', time() - 3600, '/');
    setcookie('remember_token', '', time() - 3600, '/');
    header('Location: login.php');
    exit();
}

$username = $_SESSION['username'] ?? 'User';
$user_id = $_SESSION['user_id'];

$flash_success = '';
$flash_error = '';
if (!empty($_SESSION['flash_success'])) {
    $flash_success = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}
if (!empty($_SESSION['flash_error'])) {
    $flash_error = $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}

// Fetch all resumes for the user
$resumes = [];
$error_message = '';
if ($db) {
    try {
        // Check if resume_title column exists, if not use a default
        $resumeQuery = "SELECT id, 
                       COALESCE(resume_title, 'Resume - ' || strftime('%Y-%m-%d', created_at)) as resume_title, 
                       full_name, 
                       created_at 
                       FROM resumes 
                       WHERE user_id = :user_id 
                       ORDER BY created_at DESC";
        $resumeStmt = $db->prepare($resumeQuery);
        $resumeStmt->bindParam(':user_id', $user_id);
        $resumeStmt->execute();
        $resumes = $resumeStmt->fetchAll();
    } catch(PDOException $e) {
        // Try without resume_title if column doesn't exist
        try {
            $resumeQuery = "SELECT id, 
                           'Resume - ' || strftime('%Y-%m-%d', created_at) as resume_title,
                           full_name, 
                           created_at 
                           FROM resumes 
                           WHERE user_id = :user_id 
                           ORDER BY created_at DESC";
            $resumeStmt = $db->prepare($resumeQuery);
            $resumeStmt->bindParam(':user_id', $user_id);
            $resumeStmt->execute();
            $resumes = $resumeStmt->fetchAll();
        } catch(PDOException $e2) {
            $error_message = 'Error loading resumes: ' . $e2->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Resume Portal</title>
    <link rel="icon" type="image/x-icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📄</text></svg>">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding-top: 80px;
        }
        .navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
            padding: 15px 0;
        }
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            color: #667eea !important;
        }
        .navbar-brand i {
            margin-right: 10px;
        }
        .welcome-text {
            color: #666;
            margin-right: 20px;
        }
        .btn-logout {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 8px 20px;
            border-radius: 8px;
            font-weight: 500;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .btn-logout:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }
        .dashboard-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        .page-title {
            text-align: center;
            color: white;
            margin-bottom: 40px;
        }
        .page-title h1 {
            font-weight: 700;
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        .page-title p {
            font-size: 1.1rem;
            opacity: 0.9;
        }
        .card-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-top: 30px;
        }
        .resume-card {
            background: white;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            transition: transform 0.3s, box-shadow 0.3s;
            cursor: pointer;
            text-align: center;
            border: none;
        }
        .resume-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 50px rgba(0,0,0,0.3);
        }
        .resume-card i {
            font-size: 4rem;
            color: #667eea;
            margin-bottom: 20px;
        }
        .resume-card h3 {
            color: #333;
            font-weight: 600;
            margin-bottom: 15px;
        }
        .resume-card p {
            color: #666;
            margin-bottom: 0;
        }
        .card-icon-view {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .card-icon-create {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-light fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-file-earmark-person"></i>
                Resume Portal
            </a>
            <div class="ms-auto d-flex align-items-center">
                <span class="welcome-text">
                    <i class="bi bi-person-circle"></i> Welcome, <strong><?php echo htmlspecialchars($username); ?></strong>
                </span>
                <a href="?logout=1" class="btn btn-logout">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <!-- Dashboard Content -->
    <div class="dashboard-container">
        <div class="page-title">
            <h1><i class="bi bi-speedometer2"></i> Dashboard</h1>
            <p>Manage your resumes and build your career</p>
        </div>

        <div class="card-container">
            <!-- Create New Resume Card -->
            <div class="resume-card" onclick="window.location.href='create-resume.php'">
                <i class="bi bi-plus-circle-fill card-icon-create"></i>
                <h3>Create New Resume</h3>
                <p>Build a new professional resume from scratch</p>
            </div>
        </div>

        <!-- Resumes List -->
        <div style="background: white; border-radius: 15px; padding: 30px; margin-top: 30px; box-shadow: 0 10px 40px rgba(0,0,0,0.2);">
            <h2 style="color: #667eea; margin-bottom: 25px;"><i class="bi bi-list-ul"></i> My Resumes</h2>
            
            <?php if ($flash_success): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($flash_success); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            <?php if ($flash_error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-circle"></i> <?php echo htmlspecialchars($flash_error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            <?php if ($error_message): ?>
                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-triangle"></i> <?php echo htmlspecialchars($error_message); ?>
                    <br><small>If this persists, check that <code>data/resume.sqlite</code> is writable.</small>
                </div>
            <?php endif; ?>
            
            <?php if (!$db): ?>
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-circle"></i> Database connection failed. Please check your database configuration.
                </div>
            <?php endif; ?>
            
            <?php if (count($resumes) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Name</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($resumes as $resume): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($resume['resume_title'] ?? 'My Resume'); ?></strong></td>
                                    <td><?php echo htmlspecialchars($resume['full_name'] ?? 'N/A'); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($resume['created_at'])); ?></td>
                                    <td>
                                        <a href="view-resume.php?id=<?php echo $resume['id']; ?>" class="btn btn-sm btn-primary">
                                            <i class="bi bi-eye"></i> View
                                        </a>
                                        <a href="export-pdf.php?id=<?php echo (int) $resume['id']; ?>" class="btn btn-sm btn-outline-danger" target="_blank">
                                            <i class="bi bi-file-pdf"></i> Export PDF
                                        </a>
                                        <form method="post" action="delete-resume.php" class="d-inline" onsubmit="return confirm('Delete this resume? This cannot be undone.');">
                                            <input type="hidden" name="resume_id" value="<?php echo (int) $resume['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">
                                                <i class="bi bi-trash"></i> Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="bi bi-file-earmark-x" style="font-size: 4rem; color: #ccc;"></i>
                    <p class="text-muted mt-3">No resumes yet. Create your first resume!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

