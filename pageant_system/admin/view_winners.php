<?php
// Ensure db.php is required and defines the PDO connection object as $pdo
require_once __DIR__ . '/../db.php';
session_start();

// Check if the user is logged in
if (!isset($_SESSION['admin_id']) && !isset($_SESSION['judge_id'])) { 
    header('Location: login.php'); 
    exit; 
}

$error = '';
$category_winners = []; // Array to store the winner for each criteria/category

try {
    // --- SQL Query to Determine the Winner for Each Criteria (Category) ---
    // This query finds the average score for each contestant on each criterion,
    // then finds the contestant with the highest average score for each criterion.
    $sql_winners = "
        WITH AvgScores AS (
            -- Step 1: Calculate the average score for each contestant on each criterion
            SELECT 
                s.contestant_id,
                s.criteria_id,
                AVG(s.score) AS average_score
            FROM 
                scores s
            GROUP BY 
                s.contestant_id, s.criteria_id
        ),
        RankedScores AS (
            -- Step 2: Rank the contestants based on their average score for each criterion
            SELECT 
                ascores.criteria_id,
                ascores.contestant_id,
                ascores.average_score,
                c.full_name AS contestant_name,
                c.remarks,
                cr.criteria_name,
                ROW_NUMBER() OVER (PARTITION BY ascores.criteria_id ORDER BY ascores.average_score DESC) as rank_by_criteria
            FROM 
                AvgScores ascores
            JOIN 
                contestants c ON ascores.contestant_id = c.contestant_id
            JOIN
                criteria cr ON ascores.criteria_id = cr.criteria_id
        )
        -- Step 3: Select only the top-ranked contestant (rank = 1) for each criterion
        SELECT 
            criteria_id, 
            criteria_name, 
            contestant_id, 
            contestant_name, 
            remarks, 
            average_score
        FROM 
            RankedScores
        WHERE 
            rank_by_criteria = 1
        ORDER BY 
            criteria_id
    ";
    
    $stmt_winners = $pdo->query($sql_winners);
    $winners_data = $stmt_winners->fetchAll(PDO::FETCH_ASSOC);

    // Reformat results into a more usable array (Category Name => Winner Details)
    foreach ($winners_data as $row) {
        $category_name = $row['criteria_name'];
        $category_winners[$category_name] = [
            'id' => $row['contestant_id'],
            'name' => $row['contestant_name'],
            'remarks' => $row['remarks'],
            'score' => number_format($row['average_score'], 2)
        ];
    }

} catch (PDOException $e) {
    $error = 'Error accessing database: ' . $e->getMessage();
    $category_winners = [];
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Category Winners</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .card { border-radius: 12px; }
        .winner-score { font-size: 1.5rem; }
    </style>
</head>
<body class="bg-light">
<div class="container py-5">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="text-success"><i class="bi bi-award-fill me-2"></i> Category Winners</h3>
        <a href="dashboard.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Back to Dashboard</a>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> Database Error: <?= $error ?>
        </div>
    <?php endif; ?>

    <div class="row">
        <?php if (!empty($category_winners)): ?>
            <?php foreach ($category_winners as $category => $winner): ?>
                <div class="col-md-6 mb-4">
                    <div class="card shadow border-success h-100">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0"><i class="bi bi-bookmark-fill me-2"></i> Winner: <?= htmlspecialchars($category) ?></h5>
                        </div>
                        <div class="card-body d-flex flex-column align-items-center text-center">
                            <i class="bi bi-trophy-fill text-warning" style="font-size: 3rem;"></i>
                            <h4 class="mt-2 text-primary"><?= htmlspecialchars($winner['name']) ?></h4>
                            <p class="text-muted mb-1 small">Contestant ID: <?= htmlspecialchars($winner['id']) ?></p>
                            <p class="mb-3 fst-italic">Remarks: <?= htmlspecialchars($winner['remarks']) ?></p>
                            
                            <hr class="w-75">
                            
                            <p class="mb-0 text-success fw-bold">Average Score for this Category:</p>
                            <span class="winner-score fw-bolder text-success"><?= $winner['score'] ?> / 100</span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="alert alert-info text-center">
                    <i class="bi bi-info-circle me-2"></i> No winners found. Please ensure scores have been entered.
                </div>
            </div>
        <?php endif; ?>
    </div>
    
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>