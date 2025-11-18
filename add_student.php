<?php
// Database connection
$conn = new mysqli("localhost", "root", "", "student_db");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$message = '';
$message_type = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    // Get and trim inputs
    $name = trim($_POST['name'] ?? '');
    $s1 = trim($_POST['s1'] ?? '');
    $s2 = trim($_POST['s2'] ?? '');
    $s3 = trim($_POST['s3'] ?? '');
    
    // Validation
    $errors = [];
    
    if (empty($name)) {
        $errors[] = "Student name is required.";
    }
    
    if (!is_numeric($s1) || $s1 < 0 || $s1 > 100) {
        $errors[] = "Data Structures marks must be a number between 0 and 100.";
    }
    
    if (!is_numeric($s2) || $s2 < 0 || $s2 > 100) {
        $errors[] = "Database Management marks must be a number between 0 and 100.";
    }
    
    if (!is_numeric($s3) || $s3 < 0 || $s3 > 100) {
        $errors[] = "Web Technologies marks must be a number between 0 and 100.";
    }
    
    if (!empty($errors)) {
        $message = implode("<br>", $errors);
        $message_type = 'error';
    } else {
        // Convert to integers
        $s1 = (int)$s1;
        $s2 = (int)$s2;
        $s3 = (int)$s3;
        $total = $s1 + $s2 + $s3;
        $average = round($total / 3, 2);
        
        // Insert into database using prepared statement
        $stmt = $conn->prepare("INSERT INTO students (name, subject1, subject2, subject3, total, average) VALUES (?, ?, ?, ?, ?, ?)");
        
        if ($stmt) {
            $stmt->bind_param("siiiid", $name, $s1, $s2, $s3, $total, $average);
            
            if ($stmt->execute()) {
                $message = "Student '$name' has been successfully added!";
                $message_type = 'success';
                // Clear form fields
                $_POST = [];
            } else {
                $message = "Error adding student: " . $stmt->error;
                $message_type = 'error';
            }
            $stmt->close();
        } else {
            $message = "Error preparing statement: " . $conn->error;
            $message_type = 'error';
        }
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Student Marks</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .container {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            max-width: 500px;
            width: 100%;
        }
        
        h1 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
            font-size: 28px;
        }
        
        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            display: none;
        }
        
        .message.success {
            display: block;
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            display: block;
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            color: #333;
            font-weight: bold;
        }
        
        input[type="text"],
        input[type="number"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        input[type="text"]:focus,
        input[type="number"]:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 5px rgba(102, 126, 234, 0.1);
        }
        
        .button-group {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }
        
        button {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-submit {
            background-color: #667eea;
            color: white;
        }
        
        .btn-submit:hover {
            background-color: #5568d3;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-view {
            background-color: #6c757d;
            color: white;
        }
        
        .btn-view:hover {
            background-color: #5a6268;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr;
            gap: 15px;
        }
        
        .form-row .form-group {
            margin-bottom: 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📚 Add Student Marks</h1>
        
        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label for="name">Student Name *</label>
                <input type="text" id="name" name="name" placeholder="Enter student name" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required>
            </div>
            
            <label>Marks (0-100) *</label>
            <div class="form-row">
                <div class="form-group">
                    <label for="s1">Data Structures</label>
                    <input type="number" id="s1" name="s1" min="0" max="100" placeholder="Marks" value="<?php echo htmlspecialchars($_POST['s1'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label for="s2">Database Management</label>
                    <input type="number" id="s2" name="s2" min="0" max="100" placeholder="Marks" value="<?php echo htmlspecialchars($_POST['s2'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label for="s3">Web Technologies</label>
                    <input type="number" id="s3" name="s3" min="0" max="100" placeholder="Marks" value="<?php echo htmlspecialchars($_POST['s3'] ?? ''); ?>" required>
                </div>
            </div>
            
            <div class="button-group">
                <button type="submit" name="submit" class="btn-submit">Add Student</button>
                <button type="button" class="btn-view" onclick="location.href='progress_card.php'">View Progress Card</button>
            </div>
        </form>
    </div>
</body>
</html>