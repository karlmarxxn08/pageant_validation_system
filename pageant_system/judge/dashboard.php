<?php
// Note: Changed path from '/../db.php' to '../db.php' assuming this file is inside the 'judge/' folder
require_once __DIR__ . '/../db.php';
session_start();

// Redirect if not logged in as a judge
if (!isset($_SESSION['judge_id'])) { 
    header('Location: login.php'); 
    exit; 
}

$judge_id = $_SESSION['judge_id'];

// --- PDO Conversion and Data Fetching ---
try {
    // 1. Fetch Contestants
    $stmt_contestants = $pdo->query("SELECT contestant_id, full_name FROM contestants ORDER BY full_name");
    $contestants_list = $stmt_contestants->fetchAll(PDO::FETCH_ASSOC);

    // 2. Fetch Criteria
    $stmt_criteria = $pdo->query("SELECT criteria_id, criteria_name, percentage FROM criteria ORDER BY criteria_id");
    $criteria_list = $stmt_criteria->fetchAll(PDO::FETCH_ASSOC);

    // 3. Fetch Existing Scores for this Judge
    // This allows pre-filling the form if the judge has partially or fully scored before.
    $stmt_scores = $pdo->prepare("
        SELECT contestant_id, criteria_id, score 
        FROM scores 
        WHERE judge_id = ?
    ");
    $stmt_scores->execute([$judge_id]);
    $existing_scores = [];
    
    // Convert scores into an easily accessible array: $existing_scores[contestant_id][criteria_id] = score
    while ($r = $stmt_scores->fetch(PDO::FETCH_ASSOC)) {
        $existing_scores[$r['contestant_id']][$r['criteria_id']] = $r['score'];
    }

} catch (PDOException $e) {
    // Handle database errors gracefully
    $error = 'Database error fetching data: ' . $e->getMessage();
    $contestants_list = [];
    $criteria_list = [];
    $existing_scores = [];
}

// Check for success message in the session (set by submit_score.php)
$message = '';
if (isset($_SESSION['score_msg'])) {
    $message = $_SESSION['score_msg'];
    unset($_SESSION['score_msg']); // Display once
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Judge Scoring</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        /* Optional: Makes the input cells a little tighter */
        .score-input { width: 80px; }
        .table-responsive { overflow-x: auto; }
    </style>
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-success shadow-sm">
    <div class="container-fluid">
        <span class="navbar-brand"><i class="bi bi-person-check-fill me-2"></i> Judge Panel</span>
        <div class="d-flex align-items-center">
            <span class="text-white me-3 d-none d-sm-inline">Hello, <?=htmlspecialchars($_SESSION['judge_name'] ?? 'Judge')?></span>
            <a href="../logout.php" class="btn btn-outline-light btn-sm"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </div>
    </div>
</nav>

<div class="container py-5">
    <h2 class="mb-4 text-success">Enter Scores</h2>
    
    <?php if ($message): ?>
        <div class="alert alert-success text-center">
            <i class="bi bi-check-circle-fill me-2"></i> <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger text-center">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($contestants_list)): ?>
        <div class="alert alert-warning text-center">
            <i class="bi bi-info-circle-fill me-2"></i> No contestants or criteria have been set up by the admin yet.
        </div>
    <?php else: ?>
        <form method="post" action="submit_score.php">
            <input type="hidden" name="judge_id" value="<?=htmlspecialchars($judge_id)?>">
            
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover align-middle">
                    <thead class="table-dark sticky-top">
                        <tr>
                            <th style="min-width: 200px;">Contestant</th>
                            <?php foreach($criteria_list as $c): ?>
                                <th class="text-center" style="min-width: 120px;">
                                    <?=htmlspecialchars($c['criteria_name'])?>
                                    <br><small class="fw-normal text-warning"><?=htmlspecialchars($c['percentage'])?>%</small>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($contestants_list as $cont): ?>
                            <tr>
                                <td class="fw-bold"><?=htmlspecialchars($cont['full_name'])?></td>
                                <?php foreach ($criteria_list as $c): ?>
                                    <?php
                                        // Preload existing score if available
                                        $score_value = $existing_scores[$cont['contestant_id']][$c['criteria_id']] ?? '';
                                    ?>
                                    <td class="text-center">
                                        <input name="scores[<?=$cont['contestant_id']?>][<?=$c['criteria_id']?>]" 
                                               type="number" step="0.01" min="0" max="100" 
                                               value="<?= htmlspecialchars($score_value) ?>"
                                               class="form-control score-input mx-auto" 
                                               required placeholder="0-100">
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="d-grid gap-2 mt-4">
                <button class="btn btn-success btn-lg shadow-sm"><i class="bi bi-save-fill me-2"></i> Submit All Scores</button>
            </div>
        </form>
    <?php endif; ?>
    
    <div class="d-grid gap-2 mt-3">
        <a href="../results.php" class="btn btn-outline-secondary"><i class="bi bi-eye-fill me-2"></i> View Public Final Results</a>
    </div>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>