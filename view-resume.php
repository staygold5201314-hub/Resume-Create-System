<?php
session_start();
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'] ?? 'User';
$resume_id = $_GET['id'] ?? 0;

// Fetch resume data
$resume = null;
$work_experiences = [];
$educations = [];
$skills = [];
$languages = [];

if ($db) {
    try {
        // Get resume (verify it belongs to the user)
        if ($resume_id) {
            $resumeQuery = "SELECT * FROM resumes WHERE id = :resume_id AND user_id = :user_id";
            $resumeStmt = $db->prepare($resumeQuery);
            $resumeStmt->bindParam(':resume_id', $resume_id);
            $resumeStmt->bindParam(':user_id', $user_id);
        } else {
            // Get latest resume if no ID specified
            $resumeQuery = "SELECT * FROM resumes WHERE user_id = :user_id ORDER BY created_at DESC LIMIT 1";
            $resumeStmt = $db->prepare($resumeQuery);
            $resumeStmt->bindParam(':user_id', $user_id);
        }
        $resumeStmt->execute();
        
        $resume = $resumeStmt->fetch();
        if ($resume) {
            $resume_id = $resume['id'];
            
            // Get work experiences
            $workQuery = "SELECT * FROM work_experience WHERE resume_id = :resume_id ORDER BY id";
            $workStmt = $db->prepare($workQuery);
            $workStmt->bindParam(':resume_id', $resume_id);
            $workStmt->execute();
            $work_experiences = $workStmt->fetchAll();
            
            // Get educations
            $eduQuery = "SELECT * FROM education WHERE resume_id = :resume_id ORDER BY id";
            $eduStmt = $db->prepare($eduQuery);
            $eduStmt->bindParam(':resume_id', $resume_id);
            $eduStmt->execute();
            $educations = $eduStmt->fetchAll();
            
            // Get skills
            $skillQuery = "SELECT skill FROM resume_skills WHERE resume_id = :resume_id";
            $skillStmt = $db->prepare($skillQuery);
            $skillStmt->bindParam(':resume_id', $resume_id);
            $skillStmt->execute();
            $skills = $skillStmt->fetchAll(PDO::FETCH_COLUMN);
            
            // Get languages
            $langQuery = "SELECT language FROM resume_languages WHERE resume_id = :resume_id";
            $langStmt = $db->prepare($langQuery);
            $langStmt->bindParam(':resume_id', $resume_id);
            $langStmt->execute();
            $languages = $langStmt->fetchAll(PDO::FETCH_COLUMN);
        }
    } catch(PDOException $e) {
        $error = 'Error loading resume: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Resume - Resume Portal</title>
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
            padding: 100px 0 50px;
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
        .resume-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            padding: 40px;
            max-width: 1000px;
            margin: 0 auto;
        }
        .resume-header {
            text-align: center;
            padding-bottom: 30px;
            border-bottom: 3px solid #667eea;
            margin-bottom: 30px;
        }
        .profile-image {
            width: 200px;
            height: 200px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid #667eea;
            margin-bottom: 20px;
        }
        .resume-header h1 {
            color: #333;
            font-weight: 700;
            margin-bottom: 10px;
        }
        .resume-header p {
            color: #666;
            font-size: 1.1rem;
        }
        .section {
            margin-bottom: 40px;
        }
        .section-title {
            color: #667eea;
            font-weight: 600;
            font-size: 1.5rem;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e0e0e0;
        }
        .section-title i {
            margin-right: 10px;
        }
        .info-item {
            margin-bottom: 15px;
        }
        .info-label {
            font-weight: 600;
            color: #555;
            margin-bottom: 5px;
        }
        .info-value {
            color: #333;
        }
        .work-item, .edu-item {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 15px;
            border-left: 4px solid #667eea;
        }
        .work-item h5, .edu-item h5 {
            color: #667eea;
            font-weight: 600;
            margin-bottom: 10px;
        }
        .skills-list, .languages-list {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        .skill-badge, .language-badge {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
        }
        .no-resume {
            text-align: center;
            padding: 60px 20px;
        }
        .no-resume i {
            font-size: 5rem;
            color: #ccc;
            margin-bottom: 20px;
        }
        .no-resume h3 {
            color: #666;
            margin-bottom: 20px;
        }
        .btn-action {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }
        .btn-edit {
            background: #28a745;
            margin-left: 10px;
        }
        .btn-edit:hover {
            background: #218838;
            color: white;
        }
        .contact-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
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
                <a href="index.php?logout=1" class="btn btn-logout">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="resume-container">
            <?php if ($resume): ?>
                <!-- Resume Header -->
                <div class="resume-header">
                    <?php if (!empty($resume['image_path']) && file_exists($resume['image_path'])): ?>
                        <img src="<?php echo htmlspecialchars($resume['image_path']); ?>" alt="Profile" class="profile-image">
                    <?php else: ?>
                        <div class="profile-image" style="background: #667eea; display: flex; align-items: center; justify-content: center; color: white; font-size: 4rem;">
                            <i class="bi bi-person"></i>
                        </div>
                    <?php endif; ?>
                    <h1><?php echo htmlspecialchars($resume['full_name'] ?? 'Not Provided'); ?></h1>
                    <p><i class="bi bi-briefcase"></i> Professional Resume</p>
                </div>

                <!-- Personal Information -->
                <div class="section">
                    <h3 class="section-title"><i class="bi bi-person"></i> Personal Information</h3>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="info-item">
                                <div class="info-label">Full Name</div>
                                <div class="info-value"><?php echo htmlspecialchars($resume['full_name'] ?? 'Not Provided'); ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Age</div>
                                <div class="info-value"><?php echo htmlspecialchars($resume['age'] ?? 'Not Provided'); ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Gender</div>
                                <div class="info-value"><?php echo htmlspecialchars($resume['gender'] ?? 'Not Provided'); ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Date of Birth</div>
                                <div class="info-value"><?php echo $resume['dob'] ? date('F d, Y', strtotime($resume['dob'])) : 'Not Provided'; ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Nationality</div>
                                <div class="info-value"><?php echo htmlspecialchars($resume['nationality'] ?? 'Not Provided'); ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">IC No</div>
                                <div class="info-value"><?php echo htmlspecialchars($resume['ic_no'] ?? 'Not Provided'); ?></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-item">
                                <div class="info-label">Religion</div>
                                <div class="info-value"><?php echo htmlspecialchars($resume['religion'] ?? 'Not Provided'); ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Height</div>
                                <div class="info-value"><?php echo $resume['height'] ? htmlspecialchars($resume['height']) . ' cm' : 'Not Provided'; ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Weight</div>
                                <div class="info-value"><?php echo $resume['weight'] ? htmlspecialchars($resume['weight']) . ' kg' : 'Not Provided'; ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Blood Type</div>
                                <div class="info-value"><?php echo htmlspecialchars($resume['blood'] ?? 'Not Provided'); ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">License</div>
                                <div class="info-value"><?php echo htmlspecialchars($resume['license'] ?? 'Not Provided'); ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Contacts -->
                <div class="section">
                    <h3 class="section-title"><i class="bi bi-telephone"></i> Contacts</h3>
                    <div class="contact-info">
                        <div class="info-item">
                            <div class="info-label"><i class="bi bi-house"></i> Home Address</div>
                            <div class="info-value"><?php echo nl2br(htmlspecialchars($resume['home_address'] ?? 'Not Provided')); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label"><i class="bi bi-envelope"></i> Email Address</div>
                            <div class="info-value"><?php echo htmlspecialchars($resume['email_address'] ?? 'Not Provided'); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label"><i class="bi bi-phone"></i> Phone Number</div>
                            <div class="info-value"><?php echo htmlspecialchars($resume['phone_number'] ?? 'Not Provided'); ?></div>
                        </div>
                    </div>
                </div>

                <!-- Work Experience -->
                <div class="section">
                    <h3 class="section-title"><i class="bi bi-briefcase"></i> Work Experience</h3>
                    <?php if (count($work_experiences) > 0): ?>
                        <?php foreach ($work_experiences as $work): ?>
                            <div class="work-item">
                                <h5><?php echo htmlspecialchars($work['company'] ?? 'Company Name'); ?></h5>
                                <p><strong>Position:</strong> <?php echo htmlspecialchars($work['position'] ?? 'Not Provided'); ?></p>
                                <?php if (!empty($work['years'])): ?>
                                    <p><strong>Years:</strong> <?php echo htmlspecialchars($work['years']); ?></p>
                                <?php endif; ?>
                                <?php if (!empty($work['achievement'])): ?>
                                    <p><strong>Achievement:</strong> <?php echo nl2br(htmlspecialchars($work['achievement'])); ?></p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted">No work experience added yet.</p>
                    <?php endif; ?>
                </div>

                <!-- Education -->
                <div class="section">
                    <h3 class="section-title"><i class="bi bi-mortarboard"></i> Education</h3>
                    <?php if (count($educations) > 0): ?>
                        <?php foreach ($educations as $edu): ?>
                            <div class="edu-item">
                                <h5><?php echo htmlspecialchars($edu['school'] ?? 'School Name'); ?></h5>
                                <?php if (!empty($edu['years'])): ?>
                                    <p><strong>Years:</strong> <?php echo htmlspecialchars($edu['years']); ?></p>
                                <?php endif; ?>
                                <?php if (!empty($edu['start_date']) || !empty($edu['end_date'])): ?>
                                    <p><strong>Duration:</strong> 
                                        <?php 
                                        if ($edu['start_date']) echo date('M Y', strtotime($edu['start_date'])); 
                                        echo ' - ';
                                        if ($edu['end_date']) echo date('M Y', strtotime($edu['end_date'])); 
                                        else echo 'Present';
                                        ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted">No education information added yet.</p>
                    <?php endif; ?>
                </div>

                <!-- Skills -->
                <div class="section">
                    <h3 class="section-title"><i class="bi bi-star"></i> Skills</h3>
                    <?php if (count($skills) > 0): ?>
                        <div class="skills-list">
                            <?php foreach ($skills as $skill): ?>
                                <span class="skill-badge"><?php echo htmlspecialchars($skill); ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">No skills added yet.</p>
                    <?php endif; ?>
                </div>

                <!-- Languages -->
                <div class="section">
                    <h3 class="section-title"><i class="bi bi-translate"></i> Languages</h3>
                    <?php if (count($languages) > 0): ?>
                        <div class="languages-list">
                            <?php foreach ($languages as $language): ?>
                                <span class="language-badge"><?php echo htmlspecialchars($language); ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">No languages added yet.</p>
                    <?php endif; ?>
                </div>

                <!-- Action Buttons -->
                <div class="text-center mt-4">
                    <a href="export-pdf.php?id=<?php echo $resume_id; ?>" class="btn-action" target="_blank" style="background: #dc3545;">
                        <i class="bi bi-file-pdf"></i> Export PDF
                    </a>
                    <a href="create-resume.php" class="btn-action btn-edit">
                        <i class="bi bi-pencil"></i> Edit Resume
                    </a>
                    <a href="index.php" class="btn-action">
                        <i class="bi bi-arrow-left"></i> Back to Dashboard
                    </a>
                </div>

            <?php else: ?>
                <!-- No Resume Found -->
                <div class="no-resume">
                    <i class="bi bi-file-earmark-x"></i>
                    <h3>No Resume Found</h3>
                    <p class="text-muted">You haven't created a resume yet. Create one now to get started!</p>
                    <a href="create-resume.php" class="btn-action">
                        <i class="bi bi-plus-circle"></i> Create Resume
                    </a>
                    <a href="index.php" class="btn-action" style="background: #6c757d;">
                        <i class="bi bi-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

