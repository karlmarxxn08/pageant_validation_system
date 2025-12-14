<?php
// Ensure db.php is required and defines the PDO connection object as $pdo
require_once __DIR__ . '/../db.php';
session_start();
// Check if the user is logged in (admin or judge, depending on who should see this)
if (!isset($_SESSION['admin_id']) && !isset($_SESSION['judge_id'])) { 
    header('Location: login.php'); 
    exit; 
}

$error = '';
$results = [];
$breakdown_data = [];
$criteria_names = []; // To store criteria names for table headers

try {
    // --- 1. Fetch Ranking Results (Total Weighted Score) ---
    // SQL Query to calculate the total weighted score for each contestant.
    // Uses a subquery to calculate the average score per criteria/contestant pair first.
    $sql_ranking = "
        SELECT 
            c.contestant_id, 
            c.full_name,
            c.remarks,
            SUM(weighted_score.weighted_component) AS total_weighted_score
        FROM 
            contestants c
        JOIN (
            -- Subquery to calculate the average score per criteria/contestant pair 
            -- and apply the weight.
            SELECT 
                s.contestant_id, 
                s.criteria_id,
                (AVG(s.score) / 100) * cr.percentage AS weighted_component
            FROM 
                scores s
            JOIN 
                criteria cr ON s.criteria_id = cr.criteria_id
            GROUP BY 
                s.contestant_id, s.criteria_id, cr.percentage
        ) AS weighted_score ON c.contestant_id = weighted_score.contestant_id
        GROUP BY 
            c.contestant_id, c.full_name, c.remarks
        ORDER BY 
            total_weighted_score DESC
    ";
    
    $stmt_ranking = $pdo->query($sql_ranking);
    $results = $stmt_ranking->fetchAll(PDO::FETCH_ASSOC);

    // --- 2. Fetch Detailed Breakdown Data (Individual Judge Scores) ---
    $sql_breakdown = "
        SELECT 
            s.contestant_id,
            s.criteria_id,
            j.full_name AS judge_name, -- CORRECTED: Using j.full_name as per schema
            cr.criteria_name,
            s.score
        FROM 
            scores s
        JOIN 
            judges j ON s.judge_id = j.judge_id
        JOIN
            criteria cr ON s.criteria_id = cr.criteria_id
        ORDER BY
            s.contestant_id, s.criteria_id, j.judge_id
    ";
    
    $stmt_breakdown = $pdo->query($sql_breakdown);
    $raw_breakdown = $stmt_breakdown->fetchAll(PDO::FETCH_ASSOC);

    // Reformat raw data for easier display
    foreach ($raw_breakdown as $row) {
        $cid = $row['contestant_id'];
        $cname = $row['criteria_name'];
        $jname = $row['judge_name'];
        $score = $row['score'];

        // Store criteria names for table headers
        if (!isset($criteria_names[$row['criteria_id']])) {
            $criteria_names[$row['criteria_id']] = $cname;
        }

        if (!isset($breakdown_data[$cid]['criteria'][$cname]['judges'])) {
             $breakdown_data[$cid]['criteria'][$cname]['judges'] = [];
        }
        $breakdown_data[$cid]['criteria'][$cname]['judges'][$jname] = $score;
        
        // Find the contestant's full name from the results array
        $contestant_index = array_search($cid, array_column($results, 'contestant_id'));
        $breakdown_data[$cid]['name'] = ($contestant_index !== false) ? $results[$contestant_index]['full_name'] : 'N/A';
    }

} catch (PDOException $e) {
    $error = 'Error accessing database: ' . $e->getMessage();
    $results = [];
    $breakdown_data = [];
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Contest Results and Rankings</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .card { border-radius: 12px; }
        .rank-1 { color: #FFD700; } /* Gold */
        .rank-2 { color: #C0C0C0; } /* Silver */
        .rank-3 { color: #CD7F32; } /* Bronze */
        .table-breakdown th, .table-breakdown td { white-space: nowrap; padding: 0.5rem; }
    </style>
</head>
<body class="bg-light">
<div class="container py-5">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="text-primary"><i class="bi bi-trophy-fill me-2"></i> Current Contest Rankings</h3>
        <a href="dashboard.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Back to Dashboard</a>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> **Database Error:** <?= $error ?>
        </div>
    <?php endif; ?>

    <div class="card shadow mb-5">
    <div class="card-header bg-primary text-white"><i class="bi bi-list-ol me-1"></i> Final Scoreboard</div>
    <div class="card-body p-0">
        <table class="table table-striped table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 5%;" class="text-center">Rank</th>
                    <th style="width: 40%;" class="text-center">Contestant Name</th>
                    <th style="width: 30%;" class="text-center">Remarks / Title</th>
                    <th style="width: 20%;" class="text-center">Total Weighted Score (%)</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $rank = 0;
                $last_score = -1.0;
                
                if (!empty($results)): 
                    foreach ($results as $r): 
                        // Handle tie rankings
                        if ($r['total_weighted_score'] < $last_score) {
                            $rank++;
                        } elseif ($last_score == -1.0) {
                            $rank = 1;
                        }
                        $last_score = $r['total_weighted_score'];
                        
                        $rank_class = '';
                        $rank_display = $rank;
                        if ($rank == 1) { $rank_class = 'rank-1 fw-bold'; $rank_display = '<i class="bi bi-star-fill"></i> 1'; }
                        if ($rank == 2) { $rank_class = 'rank-2 fw-bold'; $rank_display = '<i class="bi bi-star-fill"></i> 2'; }
                        if ($rank == 3) { $rank_class = 'rank-3 fw-bold'; $rank_display = '<i class="bi bi-star-fill"></i> 3'; }
                ?>
                        <tr>
                            <td class="<?= $rank_class ?> text-center"><?= $rank_display ?></td>
                            
                            <td class="fw-bold text-center"><?= htmlspecialchars($r['full_name']) ?></td>
                            
                            <td class="text-center"><?= htmlspecialchars($r['remarks']) ?></td>
                            
                            <td class="fw-bolder text-center"><?= number_format($r['total_weighted_score'], 2) ?>%</td>
                        </tr>
                <?php 
                        endforeach; 
                    else: 
                ?>
                        <tr><td colspan="5" class="text-center py-3 text-muted">No weighted scores available (check criteria and judge scores).</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
    
    <hr>
    
    <div class="card shadow">
        <div class="card-header bg-dark text-white"><i class="bi bi-table me-1"></i> Individual Judge Score Breakdown</div>
        <div class="card-body p-0 overflow-auto">
            <table class="table table-bordered table-breakdown table-sm mb-0">
                <thead class="table-info">
                    <tr>
                        <th rowspan="2" class="align-middle bg-info text-white">Contestant</th>
                        <th colspan="<?= count($criteria_names) ?>" class="text-center">Criteria Scores (Raw Score out of 100)</th>
                    </tr>
                    <tr>
                        <?php foreach ($criteria_names as $c_name): ?>
                            <th class="text-center small"><?= htmlspecialchars($c_name) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($breakdown_data)): ?>
                        <?php foreach ($breakdown_data as $cid => $contestant_data): ?>
                            <?php 
                                // Get all unique judge names who scored this contestant
                                $judge_names = [];
                                foreach ($contestant_data['criteria'] as $cname => $scores) {
                                    $judge_names = array_merge($judge_names, array_keys($scores['judges']));
                                }
                                $judge_names = array_unique($judge_names);
                                
                                // Display contestant name row only once (using rowspan)
                                $first_judge = true;
                                
                                foreach ($judge_names as $jname):
                            ?>
                                <tr>
                                    <?php if ($first_judge): ?>
                                        <td rowspan="<?= count($judge_names) ?>" class="align-middle fw-bold bg-light text-center">
                                            <?= htmlspecialchars($contestant_data['name']) ?> 
                                        </td>
                                    <?php endif; ?>
                                    
                                    <?php 
                                    // Loop through criteria columns in the correct order
                                    foreach ($criteria_names as $c_id => $c_name): 
                                        // Retrieve the score, default to N/A if judge didn't score this criterion
                                        $score = $contestant_data['criteria'][$c_name]['judges'][$jname] ?? 'N/A';
                                        $score_class = (is_numeric($score) && $score < 70) ? 'text-danger' : '';
                                    ?>
                                        <td class="text-center <?= $score_class ?>">
                                            <span class="small fw-bold text-muted"><?= htmlspecialchars($jname) ?>:</span> <?= $score ?>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php 
                                    $first_judge = false;
                                endforeach; 
                            ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="<?= count($criteria_names) + 1 ?>" class="text-center py-3 text-muted">No individual judge scores available.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <div class="alert alert-info mt-4">
        <p class="mb-0 small"><i class="bi bi-info-circle me-1"></i> The Total Weighted Score is calculated by taking the average score for each criterion from all judges, multiplying it by the weight of the criterion, and adding it up for all criteria.  The highest score that may be obtained is 100%.</p>
    </div>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>