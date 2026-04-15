<?php
session_start();
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$resume_id = $_GET['id'] ?? 0;

// Fetch resume data
$resume = null;
$work_experiences = [];
$educations = [];
$skills = [];
$languages = [];

if ($db && $resume_id) {
    try {
        // Get resume (verify it belongs to the user)
        $resumeQuery = "SELECT * FROM resumes WHERE id = :resume_id AND user_id = :user_id";
        $resumeStmt = $db->prepare($resumeQuery);
        $resumeStmt->bindParam(':resume_id', $resume_id);
        $resumeStmt->bindParam(':user_id', $user_id);
        $resumeStmt->execute();
        
        $resume = $resumeStmt->fetch();
        if ($resume) {
            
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
        die('Error loading resume data');
    }
}

if (!$resume) {
    die('Resume not found');
}

// Simple PDF generation using FPDF-like approach
// Since we don't have external libraries, we'll use a simple HTML to PDF approach with download

// Convert image to base64 for PDF export
$image_base64 = '';
if (!empty($resume['image_path']) && file_exists($resume['image_path'])) {
    $image_info = getimagesize($resume['image_path']);
    if ($image_info !== false) {
        $image_data = file_get_contents($resume['image_path']);
        $image_base64 = 'data:' . $image_info['mime'] . ';base64,' . base64_encode($image_data);
    }
}

// Generate PDF content
ob_start();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 11pt;
            line-height: 1.4;
            color: #333;
        }
        .header {
            text-align: center;
            border-bottom: 3px solid #667eea;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .profile-img {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            object-position: center;
            border: 3px solid #667eea;
            margin: 0 auto 10px;
            display: block;
        }
        .header h1 {
            font-size: 24pt;
            margin: 10px 0 5px;
            color: #333;
        }
        .section {
            margin-bottom: 20px;
            page-break-inside: avoid;
        }
        .section-title {
            font-size: 14pt;
            font-weight: bold;
            color: #667eea;
            border-bottom: 2px solid #667eea;
            padding-bottom: 5px;
            margin-bottom: 10px;
        }
        .info-row {
            margin-bottom: 8px;
        }
        .info-label {
            font-weight: bold;
            display: inline-block;
            width: 100pt;
        }
        .work-item, .edu-item {
            margin-bottom: 12px;
            padding: 8px;
            background: #f5f5f5;
            border-left: 3px solid #667eea;
        }
        .work-item h4, .edu-item h4 {
            font-size: 12pt;
            color: #667eea;
            margin: 0 0 5px 0;
        }
        .badge {
            display: inline-block;
            background: #667eea;
            color: white;
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 9pt;
            margin: 3px;
        }
        .two-column {
            display: table;
            width: 100%;
        }
        .two-column > div {
            display: table-cell;
            width: 50%;
            vertical-align: top;
            padding-right: 15px;
        }
    </style>
</head>
<body>
    <div class="header">
        <?php if (!empty($image_base64)): ?>
            <img src="<?php echo $image_base64; ?>" alt="Profile" class="profile-img">
        <?php endif; ?>
        <h1><?php echo htmlspecialchars($resume['full_name'] ?? 'Not Provided'); ?></h1>
        <p>Professional Resume</p>
    </div>

    <!-- Personal Information -->
    <div class="section">
        <div class="section-title">Personal Information</div>
        <div class="two-column">
            <div>
                <div class="info-row"><span class="info-label">Full Name:</span><?php echo htmlspecialchars($resume['full_name'] ?? 'N/A'); ?></div>
                <div class="info-row"><span class="info-label">Age:</span><?php echo htmlspecialchars($resume['age'] ?? 'N/A'); ?></div>
                <div class="info-row"><span class="info-label">Gender:</span><?php echo htmlspecialchars($resume['gender'] ?? 'N/A'); ?></div>
                <div class="info-row"><span class="info-label">Date of Birth:</span><?php echo $resume['dob'] ? date('F d, Y', strtotime($resume['dob'])) : 'N/A'; ?></div>
                <div class="info-row"><span class="info-label">Nationality:</span><?php echo htmlspecialchars($resume['nationality'] ?? 'N/A'); ?></div>
                <div class="info-row"><span class="info-label">IC No:</span><?php echo htmlspecialchars($resume['ic_no'] ?? 'N/A'); ?></div>
            </div>
            <div>
                <div class="info-row"><span class="info-label">Religion:</span><?php echo htmlspecialchars($resume['religion'] ?? 'N/A'); ?></div>
                <div class="info-row"><span class="info-label">Height:</span><?php echo $resume['height'] ? htmlspecialchars($resume['height']) . ' cm' : 'N/A'; ?></div>
                <div class="info-row"><span class="info-label">Weight:</span><?php echo $resume['weight'] ? htmlspecialchars($resume['weight']) . ' kg' : 'N/A'; ?></div>
                <div class="info-row"><span class="info-label">Blood Type:</span><?php echo htmlspecialchars($resume['blood'] ?? 'N/A'); ?></div>
                <div class="info-row"><span class="info-label">License:</span><?php echo htmlspecialchars($resume['license'] ?? 'N/A'); ?></div>
            </div>
        </div>
    </div>

    <!-- Contacts -->
    <div class="section">
        <div class="section-title">Contact Information</div>
        <div class="info-row"><span class="info-label">Address:</span><?php echo nl2br(htmlspecialchars($resume['home_address'] ?? 'N/A')); ?></div>
        <div class="info-row"><span class="info-label">Email:</span><?php echo htmlspecialchars($resume['email_address'] ?? 'N/A'); ?></div>
        <div class="info-row"><span class="info-label">Phone:</span><?php echo htmlspecialchars($resume['phone_number'] ?? 'N/A'); ?></div>
    </div>

    <!-- Work Experience -->
    <div class="section">
        <div class="section-title">Work Experience</div>
        <?php if (count($work_experiences) > 0): ?>
            <?php foreach ($work_experiences as $work): ?>
                <div class="work-item">
                    <h4><?php echo htmlspecialchars($work['company'] ?? 'Company Name'); ?></h4>
                    <p><strong>Position:</strong> <?php echo htmlspecialchars($work['position'] ?? 'N/A'); ?></p>
                    <?php if (!empty($work['years'])): ?>
                        <p><strong>Years:</strong> <?php echo htmlspecialchars($work['years']); ?></p>
                    <?php endif; ?>
                    <?php if (!empty($work['achievement'])): ?>
                        <p><strong>Achievement:</strong> <?php echo nl2br(htmlspecialchars($work['achievement'])); ?></p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p>No work experience listed.</p>
        <?php endif; ?>
    </div>

    <!-- Education -->
    <div class="section">
        <div class="section-title">Education</div>
        <?php if (count($educations) > 0): ?>
            <?php foreach ($educations as $edu): ?>
                <div class="edu-item">
                    <h4><?php echo htmlspecialchars($edu['school'] ?? 'School Name'); ?></h4>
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
            <p>No education information listed.</p>
        <?php endif; ?>
    </div>

    <!-- Skills -->
    <div class="section">
        <div class="section-title">Skills</div>
        <?php if (count($skills) > 0): ?>
            <?php foreach ($skills as $skill): ?>
                <span class="badge"><?php echo htmlspecialchars($skill); ?></span>
            <?php endforeach; ?>
        <?php else: ?>
            <p>No skills listed.</p>
        <?php endif; ?>
    </div>

    <!-- Languages -->
    <div class="section">
        <div class="section-title">Languages</div>
        <?php if (count($languages) > 0): ?>
            <?php foreach ($languages as $language): ?>
                <span class="badge"><?php echo htmlspecialchars($language); ?></span>
            <?php endforeach; ?>
        <?php else: ?>
            <p>No languages listed.</p>
        <?php endif; ?>
    </div>
</body>
</html>
<?php
$html = ob_get_clean();

// Use a simple approach: output as HTML with PDF download headers
// For a proper PDF, you would need TCPDF or mPDF library
// This approach uses browser's built-in PDF generation

// Set headers for PDF download
$filename = ($resume['resume_title'] ?? 'Resume') . '_' . date('Y-m-d') . '.pdf';
$filename = preg_replace('/[^a-zA-Z0-9_-]/', '_', $filename);

// Output HTML that browsers can save as PDF
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($resume['resume_title'] ?? 'Resume'); ?> - PDF</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 11pt;
            line-height: 1.4;
            color: #333;
            padding: 20px;
            max-width: 210mm;
            margin: 0 auto;
            background: white;
        }
        .header {
            text-align: center;
            border-bottom: 3px solid #667eea;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .profile-img {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            object-position: center;
            border: 3px solid #667eea;
            margin: 0 auto 10px;
            display: block;
        }
        .header h1 {
            font-size: 24pt;
            margin: 10px 0 5px;
            color: #333;
        }
        .section {
            margin-bottom: 20px;
            page-break-inside: avoid;
        }
        .section-title {
            font-size: 14pt;
            font-weight: bold;
            color: #667eea;
            border-bottom: 2px solid #667eea;
            padding-bottom: 5px;
            margin-bottom: 10px;
        }
        .info-row {
            margin-bottom: 8px;
        }
        .info-label {
            font-weight: bold;
            display: inline-block;
            width: 100pt;
        }
        .work-item, .edu-item {
            margin-bottom: 12px;
            padding: 8px;
            background: #f5f5f5;
            border-left: 3px solid #667eea;
        }
        .work-item h4, .edu-item h4 {
            font-size: 12pt;
            color: #667eea;
            margin: 0 0 5px 0;
        }
        .badge {
            display: inline-block;
            background: #667eea;
            color: white;
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 9pt;
            margin: 3px;
        }
        .two-column {
            display: table;
            width: 100%;
        }
        .two-column > div {
            display: table-cell;
            width: 50%;
            vertical-align: top;
            padding-right: 15px;
        }
        .loading {
            text-align: center;
            padding: 50px;
            font-size: 18px;
            color: #667eea;
        }
    </style>
</head>
<body>
    <div id="resume-content">
        <?php echo $html; ?>
    </div>
    
    <script>
        // Auto-generate and download PDF
        window.onload = function() {
            const element = document.getElementById('resume-content');
            const opt = {
                margin: [10, 10, 10, 10],
                filename: '<?php echo $filename; ?>',
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2, useCORS: true },
                jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
            };
            
            html2pdf().set(opt).from(element).save().then(function() {
                // PDF downloaded, redirect back after a short delay
                setTimeout(function() {
                    window.location.href = 'index.php';
                }, 1000);
            });
        };
    </script>
</body>
</html>
