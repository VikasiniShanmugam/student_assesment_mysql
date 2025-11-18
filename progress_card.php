<?php
// Database connection
$conn = new mysqli("localhost", "root", "", "student_db");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get search parameter safely
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Query with prepared statement to prevent SQL injection
$sql = "SELECT * FROM students ORDER BY total DESC, name ASC";

if (!empty($search)) {
    $sql = "SELECT * FROM students WHERE name LIKE ? ORDER BY total DESC, name ASC";
    $stmt = $conn->prepare($sql);
    $search_param = "%$search%";
    $stmt->bind_param("s", $search_param);
    $stmt->execute();
    $res = $stmt->get_result();
} else {
    $res = $conn->query($sql);
}

// Fetch all results
$students = [];
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $students[] = $row;
    }
}

// Calculate ranks (students with same total get same rank)
$ranked_students = [];
$current_rank = 1;
$prev_total = null;
$position = 1;

foreach ($students as $student) {
    // If total is different from previous, update rank
    if ($prev_total !== null && $student['total'] !== $prev_total) {
        $current_rank = $position;
    }
    
    $student['rank'] = $current_rank;
    $ranked_students[] = $student;
    $prev_total = $student['total'];
    $position++;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Progress Card</title>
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
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            padding: 40px;
        }
        
        h1 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
            font-size: 32px;
        }
        
        .controls {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            flex-wrap: wrap;
            align-items: center;
        }
        
        .search-box {
            display: flex;
            gap: 10px;
            flex: 1;
            min-width: 250px;
        }
        
        input[type="text"] {
            flex: 1;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        input[type="text"]:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 5px rgba(102, 126, 234, 0.1);
        }
        
        button {
            padding: 12px 24px;
            border: none;
            border-radius: 5px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-search {
            background-color: #667eea;
            color: white;
        }
        
        .btn-search:hover {
            background-color: #5568d3;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-add {
            background-color: #28a745;
            color: white;
        }
        
        .btn-add:hover {
            background-color: #218838;
        }
        
        .btn-reset {
            background-color: #6c757d;
            color: white;
        }
        
        .btn-reset:hover {
            background-color: #5a6268;
        }
        
        .info-message {
            padding: 15px;
            background-color: #e7f3ff;
            border-left: 4px solid #2196F3;
            border-radius: 5px;
            margin-bottom: 20px;
            color: #0c5aa0;
        }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        thead {
            background-color: #667eea;
            color: white;
        }
        
        th {
            padding: 15px;
            text-align: left;
            font-weight: bold;
        }
        
        td {
            padding: 12px 15px;
            border-bottom: 1px solid #ddd;
        }
        
        tbody tr:hover {
            background-color: #f5f5f5;
        }
        
        tbody tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        
        .rank-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 12px;
        }
        
        .rank-1 {
            background-color: #ffd700;
            color: #333;
        }
        
        .rank-2 {
            background-color: #c0c0c0;
            color: #333;
        }
        
        .rank-3 {
            background-color: #cd7f32;
            color: white;
        }
        
        .rank-other {
            background-color: #667eea;
            color: white;
        }
        
        .no-data {
            text-align: center;
            padding: 40px;
            color: #666;
            font-size: 16px;
        }
        
        .total-bold {
            font-weight: bold;
            color: #667eea;
        }
        
        .average-bold {
            font-weight: bold;
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 20px;
            }
            
            h1 {
                font-size: 24px;
            }
            
            .controls {
                flex-direction: column;
            }
            
            .search-box {
                width: 100%;
                min-width: auto;
            }
            
            th, td {
                padding: 10px 8px;
                font-size: 14px;
            }
            
            table {
                font-size: 13px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📊 Student Progress Card</h1>
        
        <div class="controls">
            <form method="GET" class="search-box">
                <input type="text" name="search" placeholder="Search by student name..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="btn-search">Search</button>
                <?php if (!empty($search)): ?>
                    <button type="button" class="btn-reset" onclick="location.href='progress_card.php'">Reset</button>
                <?php endif; ?>
            </form>
            <button type="button" class="btn-add" onclick="location.href='add_student.php'">+ Add Student</button>
        </div>
        
        <?php if (!empty($search)): ?>
            <div class="info-message">
                🔍 Showing results for: <strong><?php echo htmlspecialchars($search); ?></strong>
            </div>
        <?php endif; ?>
        
        <div class="table-responsive">
            <?php if (count($ranked_students) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Student Name</th>
                            <th>Subject 1</th>
                            <th>Subject 2</th>
                            <th>Subject 3</th>
                            <th>Total</th>
                            <th>Average</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ranked_students as $student): ?>
                            <?php
                                $rank_class = '';
                                if ($student['rank'] === 1) {
                                    $rank_class = 'rank-1';
                                } elseif ($student['rank'] === 2) {
                                    $rank_class = 'rank-2';
                                } elseif ($student['rank'] === 3) {
                                    $rank_class = 'rank-3';
                                } else {
                                    $rank_class = 'rank-other';
                                }
                            ?>
                            <tr>
                                <td><span class="rank-badge <?php echo $rank_class; ?>">#<?php echo $student['rank']; ?></span></td>
                                <td><?php echo htmlspecialchars($student['name']); ?></td>
                                <td><?php echo $student['subject1']; ?></td>
                                <td><?php echo $student['subject2']; ?></td>
                                <td><?php echo $student['subject3']; ?></td>
                                <td class="total-bold"><?php echo $student['total']; ?></td>
                                <td class="average-bold"><?php echo round($student['average'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">
                    <?php if (!empty($search)): ?>
                        <p>No students found matching "<strong><?php echo htmlspecialchars($search); ?></strong>"</p>
                    <?php else: ?>
                        <p>No students in the database yet.</p>
                    <?php endif; ?>
                    <p><a href="add_student.php" style="color: #667eea; text-decoration: none; font-weight: bold;">Add the first student →</a></p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>