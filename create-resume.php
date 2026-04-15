<?php
session_start();
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$messageType = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        // Note: Unique constraint removal should be done via SQL script
        // See fix_unique_constraint.sql or simple_fix.sql
        
        // Start transaction
        $db->beginTransaction();
        
        // Handle image upload
        $image_path = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $upload_dir = 'uploads/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (in_array(strtolower($file_extension), $allowed_extensions)) {
                $new_filename = 'resume_' . $user_id . '_' . time() . '.' . $file_extension;
                $upload_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                    $image_path = $upload_path;
                }
            }
        }
        
        // Get form data
        $resume_title = $_POST['resume_title'] ?? 'My Resume';
        $full_name = $_POST['full_name'] ?? '';
        $age = $_POST['age'] ?? null;
        $gender = $_POST['gender'] ?? '';
        $dob = $_POST['dob'] ?? null;
        $nationality = $_POST['nationality'] ?? '';
        $ic_no = $_POST['ic_no'] ?? '';
        $religion = $_POST['religion'] ?? '';
        $height = $_POST['height'] ?? null;
        $weight = $_POST['weight'] ?? null;
        $blood = $_POST['blood'] ?? '';
        $license = $_POST['license'] ?? '';
        $home_address = $_POST['home_address'] ?? '';
        $email_address = $_POST['email_address'] ?? '';
        $phone_number = $_POST['phone_number'] ?? '';
        
        // Check if resume_title column exists (SQLite: PRAGMA table_info)
        $has_resume_title = false;
        try {
            $checkStmt = $db->query('PRAGMA table_info(resumes)');
            while ($row = $checkStmt->fetch(PDO::FETCH_ASSOC)) {
                if (($row['name'] ?? '') === 'resume_title') {
                    $has_resume_title = true;
                    break;
                }
            }
        } catch(PDOException $e) {
            $has_resume_title = false;
        }
        
        // Always create new resume (allow multiple resumes per user)
        if ($has_resume_title) {
            $insertQuery = "INSERT INTO resumes (user_id, resume_title, full_name, age, gender, dob, nationality, 
                           ic_no, religion, height, weight, blood, license, image_path, 
                           home_address, email_address, phone_number) 
                           VALUES (:user_id, :resume_title, :full_name, :age, :gender, :dob, :nationality, 
                           :ic_no, :religion, :height, :weight, :blood, :license, :image_path,
                           :home_address, :email_address, :phone_number)";
        } else {
            $insertQuery = "INSERT INTO resumes (user_id, full_name, age, gender, dob, nationality, 
                           ic_no, religion, height, weight, blood, license, image_path, 
                           home_address, email_address, phone_number) 
                           VALUES (:user_id, :full_name, :age, :gender, :dob, :nationality, 
                           :ic_no, :religion, :height, :weight, :blood, :license, :image_path,
                           :home_address, :email_address, :phone_number)";
        }
        
        $insertStmt = $db->prepare($insertQuery);
        $insertStmt->bindParam(':user_id', $user_id);
        if ($has_resume_title) {
            $insertStmt->bindParam(':resume_title', $resume_title);
        }
        $insertStmt->bindParam(':full_name', $full_name);
        $insertStmt->bindParam(':age', $age);
        $insertStmt->bindParam(':gender', $gender);
        $insertStmt->bindParam(':dob', $dob);
        $insertStmt->bindParam(':nationality', $nationality);
        $insertStmt->bindParam(':ic_no', $ic_no);
        $insertStmt->bindParam(':religion', $religion);
        $insertStmt->bindParam(':height', $height);
        $insertStmt->bindParam(':weight', $weight);
        $insertStmt->bindParam(':blood', $blood);
        $insertStmt->bindParam(':license', $license);
        $insertStmt->bindParam(':image_path', $image_path);
        $insertStmt->bindParam(':home_address', $home_address);
        $insertStmt->bindParam(':email_address', $email_address);
        $insertStmt->bindParam(':phone_number', $phone_number);
        $insertStmt->execute();
        
        $resume_id = $db->lastInsertId();
        
        // Insert work experience
        if (isset($_POST['work_company']) && is_array($_POST['work_company'])) {
            $workQuery = "INSERT INTO work_experience (resume_id, company, position, achievement, years) 
                         VALUES (:resume_id, :company, :position, :achievement, :years)";
            $workStmt = $db->prepare($workQuery);
            
            for ($i = 0; $i < count($_POST['work_company']); $i++) {
                if (!empty($_POST['work_company'][$i])) {
                    $company = $_POST['work_company'][$i];
                    $position = $_POST['work_position'][$i] ?? '';
                    $achievement = $_POST['work_achievement'][$i] ?? '';
                    $years = $_POST['work_years'][$i] ?? '';
                    
                    $workStmt->bindParam(':resume_id', $resume_id);
                    $workStmt->bindParam(':company', $company);
                    $workStmt->bindParam(':position', $position);
                    $workStmt->bindParam(':achievement', $achievement);
                    $workStmt->bindParam(':years', $years);
                    $workStmt->execute();
                }
            }
        }
        
        // Insert education
        if (isset($_POST['edu_school']) && is_array($_POST['edu_school'])) {
            $eduQuery = "INSERT INTO education (resume_id, school, years, start_date, end_date) 
                        VALUES (:resume_id, :school, :years, :start_date, :end_date)";
            $eduStmt = $db->prepare($eduQuery);
            
            for ($i = 0; $i < count($_POST['edu_school']); $i++) {
                if (!empty($_POST['edu_school'][$i])) {
                    $school = $_POST['edu_school'][$i];
                    $years = $_POST['edu_years'][$i] ?? '';
                    $start_date = !empty($_POST['edu_start_date'][$i]) ? $_POST['edu_start_date'][$i] : null;
                    $end_date = !empty($_POST['edu_end_date'][$i]) ? $_POST['edu_end_date'][$i] : null;
                    
                    $eduStmt->bindParam(':resume_id', $resume_id);
                    $eduStmt->bindParam(':school', $school);
                    $eduStmt->bindParam(':years', $years);
                    $eduStmt->bindParam(':start_date', $start_date);
                    $eduStmt->bindParam(':end_date', $end_date);
                    $eduStmt->execute();
                }
            }
        }
        
        // Insert skills
        if (isset($_POST['skills']) && !empty($_POST['skills'])) {
            $skills = array_filter(array_map('trim', explode(',', $_POST['skills'])));
            $skillQuery = "INSERT INTO resume_skills (resume_id, skill) VALUES (:resume_id, :skill)";
            $skillStmt = $db->prepare($skillQuery);
            
            foreach ($skills as $skill) {
                if (!empty($skill)) {
                    $skillStmt->bindParam(':resume_id', $resume_id);
                    $skillStmt->bindParam(':skill', $skill);
                    $skillStmt->execute();
                }
            }
        }
        
        // Insert languages
        if (isset($_POST['languages']) && !empty($_POST['languages'])) {
            $languages = array_filter(array_map('trim', explode(',', $_POST['languages'])));
            $langQuery = "INSERT INTO resume_languages (resume_id, language) VALUES (:resume_id, :language)";
            $langStmt = $db->prepare($langQuery);
            
            foreach ($languages as $language) {
                if (!empty($language)) {
                    $langStmt->bindParam(':resume_id', $resume_id);
                    $langStmt->bindParam(':language', $language);
                    $langStmt->execute();
                }
            }
        }
        
        $db->commit();
        $message = 'Resume saved successfully!';
        $messageType = 'success';
        
    } catch(PDOException $e) {
        $db->rollBack();
        $message = 'Error saving resume: ' . $e->getMessage();
        $messageType = 'danger';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Resume - Resume Portal</title>
    <link rel="icon" type="image/x-icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📝</text></svg>">
    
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
        .form-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            padding: 40px;
            max-width: 900px;
            margin: 0 auto;
        }
        .section-title {
            color: #667eea;
            font-weight: 600;
            margin: 30px 0 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #667eea;
        }
        .section-title:first-of-type {
            margin-top: 0;
        }
        .form-label {
            font-weight: 500;
            color: #555;
            margin-bottom: 8px;
        }
        .form-control, .form-select {
            border-radius: 8px;
            border: 2px solid #e0e0e0;
            padding: 10px 15px;
            transition: all 0.3s;
        }
        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .btn-add {
            background: #28a745;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 8px 20px;
            margin-top: 10px;
        }
        .btn-add:hover {
            background: #218838;
            color: white;
        }
        .btn-remove {
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 5px 15px;
        }
        .btn-remove:hover {
            background: #c82333;
            color: white;
        }
        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 8px;
            padding: 12px 40px;
            font-weight: 600;
            color: white;
            margin-top: 30px;
        }
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }
        .image-preview {
            max-width: 200px;
            max-height: 200px;
            border-radius: 10px;
            margin-top: 10px;
            display: none;
        }
        .dynamic-item {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 15px;
            border-left: 4px solid #667eea;
        }
        .page-header {
            text-align: center;
            color: white;
            margin-bottom: 30px;
        }
        .page-header h1 {
            font-weight: 700;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="page-header">
            <h1><i class="bi bi-file-earmark-plus"></i> Create Resume</h1>
            <p>Fill in your information to create a professional resume</p>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                <i class="bi bi-<?php echo $messageType == 'success' ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="form-container">
            <form method="POST" action="" enctype="multipart/form-data" id="resumeForm">
                
                <!-- Resume Title -->
                <div class="mb-4">
                    <label class="form-label"><i class="bi bi-card-heading"></i> Resume Title</label>
                    <input type="text" class="form-control" name="resume_title" placeholder="e.g., Software Engineer Resume, Marketing Manager Resume" value="My Resume" required>
                    <small class="text-muted">Give your resume a descriptive title to easily identify it later</small>
                </div>
                
                <!-- Personal Information Section -->
                <h3 class="section-title"><i class="bi bi-person"></i> Personal Information</h3>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Image</label>
                        <input type="file" class="form-control" name="image" id="image" accept="image/*">
                        <img id="imagePreview" class="image-preview" alt="Preview">
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Full Name</label>
                        <input type="text" class="form-control" name="full_name" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Age</label>
                        <input type="number" class="form-control" name="age" min="1" max="120">
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Gender</label>
                        <select class="form-select" name="gender">
                            <option value="">Select Gender</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Date of Birth</label>
                        <input type="date" class="form-control" name="dob">
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Nationality</label>
                        <input type="text" class="form-control" name="nationality">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">IC No</label>
                        <input type="text" class="form-control" name="ic_no">
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Religion</label>
                        <input type="text" class="form-control" name="religion">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Height (cm)</label>
                        <input type="number" class="form-control" name="height" min="1">
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Weight (kg)</label>
                        <input type="number" class="form-control" name="weight" min="1">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Blood Type</label>
                        <select class="form-select" name="blood">
                            <option value="">Select Blood Type</option>
                            <option value="A+">A+</option>
                            <option value="A-">A-</option>
                            <option value="B+">B+</option>
                            <option value="B-">B-</option>
                            <option value="AB+">AB+</option>
                            <option value="AB-">AB-</option>
                            <option value="O+">O+</option>
                            <option value="O-">O-</option>
                        </select>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-12">
                        <label class="form-label">License</label>
                        <input type="text" class="form-control" name="license" placeholder="e.g., Driving License, Professional License">
                    </div>
                </div>

                <!-- Contacts Section -->
                <h3 class="section-title"><i class="bi bi-telephone"></i> Contacts</h3>

                <div class="row mb-3">
                    <div class="col-md-12">
                        <label class="form-label">Home Address</label>
                        <textarea class="form-control" name="home_address" rows="3"></textarea>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Email Address</label>
                        <input type="email" class="form-control" name="email_address">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Phone Number</label>
                        <input type="tel" class="form-control" name="phone_number">
                    </div>
                </div>

                <!-- Work Experience Section -->
                <h3 class="section-title"><i class="bi bi-briefcase"></i> Work Experience</h3>
                <div id="workExperienceContainer">
                    <div class="dynamic-item work-item">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Company</label>
                                <input type="text" class="form-control" name="work_company[]">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Position</label>
                                <input type="text" class="form-control" name="work_position[]">
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Achievement</label>
                                <textarea class="form-control" name="work_achievement[]" rows="2"></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Years</label>
                                <input type="text" class="form-control" name="work_years[]" placeholder="e.g., 2020-2023">
                            </div>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn btn-add" onclick="addWorkExperience()">
                    <i class="bi bi-plus-circle"></i> Add Work Experience
                </button>

                <!-- Education Section -->
                <h3 class="section-title"><i class="bi bi-mortarboard"></i> Education</h3>
                <div id="educationContainer">
                    <div class="dynamic-item edu-item">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">School</label>
                                <input type="text" class="form-control" name="edu_school[]">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Years</label>
                                <input type="text" class="form-control" name="edu_years[]" placeholder="e.g., 2016-2020">
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Start Date</label>
                                <input type="date" class="form-control" name="edu_start_date[]">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">End Date</label>
                                <input type="date" class="form-control" name="edu_end_date[]">
                            </div>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn btn-add" onclick="addEducation()">
                    <i class="bi bi-plus-circle"></i> Add Education
                </button>

                <!-- Skills Section -->
                <h3 class="section-title"><i class="bi bi-star"></i> Skills</h3>
                <div class="mb-3">
                    <label class="form-label">Skills (comma-separated)</label>
                    <input type="text" class="form-control" name="skills" placeholder="e.g., PHP, JavaScript, MySQL, HTML, CSS">
                </div>

                <!-- Languages Section -->
                <h3 class="section-title"><i class="bi bi-translate"></i> Languages</h3>
                <div class="mb-3">
                    <label class="form-label">Languages (comma-separated)</label>
                    <input type="text" class="form-control" name="languages" placeholder="e.g., English, Malay, Chinese, Tamil">
                </div>

                <!-- Submit Button -->
                <div class="text-center">
                    <button type="submit" class="btn btn-submit">
                        <i class="bi bi-save"></i> Save Resume
                    </button>
                    <a href="index.php" class="btn btn-secondary ms-2">
                        <i class="bi bi-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Image preview
        document.getElementById('image').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('imagePreview');
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                }
                reader.readAsDataURL(file);
            }
        });

        // Add work experience
        function addWorkExperience() {
            const container = document.getElementById('workExperienceContainer');
            const newItem = document.createElement('div');
            newItem.className = 'dynamic-item work-item';
            newItem.innerHTML = `
                <button type="button" class="btn btn-remove btn-sm float-end" onclick="removeItem(this)">
                    <i class="bi bi-trash"></i> Remove
                </button>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Company</label>
                        <input type="text" class="form-control" name="work_company[]">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Position</label>
                        <input type="text" class="form-control" name="work_position[]">
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Achievement</label>
                        <textarea class="form-control" name="work_achievement[]" rows="2"></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Years</label>
                        <input type="text" class="form-control" name="work_years[]" placeholder="e.g., 2020-2023">
                    </div>
                </div>
            `;
            container.appendChild(newItem);
        }

        // Add education
        function addEducation() {
            const container = document.getElementById('educationContainer');
            const newItem = document.createElement('div');
            newItem.className = 'dynamic-item edu-item';
            newItem.innerHTML = `
                <button type="button" class="btn btn-remove btn-sm float-end" onclick="removeItem(this)">
                    <i class="bi bi-trash"></i> Remove
                </button>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">School</label>
                        <input type="text" class="form-control" name="edu_school[]">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Years</label>
                        <input type="text" class="form-control" name="edu_years[]" placeholder="e.g., 2016-2020">
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Start Date</label>
                        <input type="date" class="form-control" name="edu_start_date[]">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">End Date</label>
                        <input type="date" class="form-control" name="edu_end_date[]">
                    </div>
                </div>
            `;
            container.appendChild(newItem);
        }

        // Remove item
        function removeItem(button) {
            button.closest('.dynamic-item').remove();
        }
    </script>
</body>
</html>
