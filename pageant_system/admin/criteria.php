<?php
// Ensure db.php is required and defines the PDO connection object as $pdo
require_once __DIR__ . '/../db.php';
session_start();
if (!isset($_SESSION['admin_id'])) { 
    header('Location: login.php'); 
    exit; 
}

$msg = '';
$error = '';
$total_percentage = 0.0;

// Function to calculate the current total percentage
function calculateTotalPercentage($pdo) {
    try {
        $stmt = $pdo->query("SELECT SUM(percentage) FROM criteria");
        return floatval($stmt->fetchColumn() ?? 0.0);
    } catch (PDOException $e) {
        return 0.0;
    }
}

// Get the current total percentage before any operations
$current_total_percentage = calculateTotalPercentage($pdo);

// --- 1. Add New Criterion (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $name = trim($_POST['name']);
    // Ensure percentage is a positive float between 0 and 100
    $percentage = max(0.01, min(100.0, floatval($_POST['percentage'])));
    
    // Check if the new percentage exceeds the 100% limit
    $remaining_limit = 100.0 - $current_total_percentage;

    if ($percentage > $remaining_limit) {
        $error = "Cannot add criterion. The total percentage would exceed 100%. Remaining capacity: " . number_format($remaining_limit, 2) . "%.";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO criteria (criteria_name, percentage) VALUES (?, ?)"); 
            $stmt->execute([$name, $percentage]);
            $msg = 'Criteria **' . htmlspecialchars($name) . '** (' . number_format($percentage, 2) . '%) added successfully.';
            
            // Recalculate total after successful insert
            $current_total_percentage = calculateTotalPercentage($pdo);
            
        } catch (PDOException $e) {
            $error = 'Database error while adding criteria.';
            // Log $e->getMessage()
        }
    }
}

// --- 2. Edit Criterion (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $id = (int)$_POST['criteria_id'];
    $name = trim($_POST['name']);
    $new_percentage = max(0.01, min(100.0, floatval($_POST['percentage'])));
    
    // 2.1. Get the old percentage for the current criterion
    try {
        $stmt_old = $pdo->prepare("SELECT percentage FROM criteria WHERE criteria_id = ?");
        $stmt_old->execute([$id]);
        $old_percentage = floatval($stmt_old->fetchColumn() ?? 0.0);
    } catch (PDOException $e) {
        $error = 'Database error fetching old percentage.';
        // Log $e->getMessage()
        // Skip update on error
    }

    if (empty($error)) {
        // 2.2. Calculate the total percentage change
        $change = $new_percentage - $old_percentage;
        
        // 2.3. Calculate the new total and check against the 100% limit
        $potential_total = $current_total_percentage + $change;

        if ($potential_total > 100.0) {
            // The new total would exceed 100%. Calculate the max allowed percentage.
            $max_allowed_percentage = $old_percentage + (100.0 - $current_total_percentage);
            $error = "Cannot update criterion. The total percentage would exceed 100%. The new percentage for **" . htmlspecialchars($name) . "** cannot be more than " . number_format($max_allowed_percentage, 2) . "%.";
        } else {
            try {
                // 2.4. Perform the update
                $stmt = $pdo->prepare("UPDATE criteria SET criteria_name = ?, percentage = ? WHERE criteria_id = ?"); 
                $stmt->execute([$name, $new_percentage, $id]);
                $msg = 'Criteria **' . htmlspecialchars($name) . '** updated successfully to ' . number_format($new_percentage, 2) . '%.';
                
                // Recalculate total after successful update
                $current_total_percentage = calculateTotalPercentage($pdo);
                
            } catch (PDOException $e) {
                $error = 'Database error while updating criteria.';
                // Log $e->getMessage()
            }
        }
    }
}


// --- 3. Delete Criterion (GET) ---
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        // Deleting related scores will be handled by the FOREIGN KEY 'ON DELETE CASCADE'
        $stmt = $pdo->prepare("DELETE FROM criteria WHERE criteria_id = ?"); 
        $stmt->execute([$id]);
        $msg = 'Criteria deleted successfully.';
    } catch (PDOException $e) {
        $error = 'Database error while deleting criteria. You may need to delete related scores first.';
    }
    // Clean up the URL and recalculate total
    header('Location: criteria.php'); 
    exit; 
}

// --- 4. Fetch All Criteria (SELECT) ---
try {
    $stmt_criteria = $pdo->query("SELECT * FROM criteria ORDER BY percentage DESC");
    $criteria_data = $stmt_criteria->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = 'Error fetching criteria list.';
    $criteria_data = []; // Use an empty array if query fails
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Manage Scoring Criteria</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .card { border-radius: 12px; }
    </style>
</head>
<body class="bg-light">
<div class="container py-5">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="text-info"><i class="bi bi-list-columns-reverse me-2"></i> Manage Scoring Criteria</h3>
        <a href="dashboard.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Back to Dashboard</a>
    </div>

    <?php 
    $total_percent = number_format($current_total_percentage, 2);
    $progress_variant = ($current_total_percentage == 100.0) ? 'bg-success' : (($current_total_percentage > 100.0) ? 'bg-danger' : 'bg-warning');
    ?>
    <div class="alert alert-light border shadow-sm mb-4">
        <h5 class="alert-heading text-dark">Total Percentage: <?= $total_percent ?>%</h5>
        <div class="progress" style="height: 20px;">
            <div class="progress-bar <?= $progress_variant ?>" role="progressbar" 
                 style="width: <?= min(100.0, $current_total_percentage) ?>%;" 
                 aria-valuenow="<?= $current_total_percentage ?>" aria-valuemin="0" aria-valuemax="100">
                <?= $total_percent ?>%
            </div>
        </div>
        <?php if ($current_total_percentage > 100.0): ?>
            <p class="text-danger mt-2 fw-bold"><i class="bi bi-exclamation-octagon-fill"></i> WARNING: Criteria total exceeds 100%! Please delete or edit existing criteria.</p>
        <?php elseif ($current_total_percentage < 100.0): ?>
             <p class="text-secondary mt-2"><i class="bi bi-info-circle-fill"></i> Remaining balance: <?= number_format(100.0 - $current_total_percentage, 2) ?>%</p>
        <?php else: ?>
             <p class="text-success mt-2 fw-bold"><i class="bi bi-check-circle-fill"></i> Perfect 100% allocation!</p>
        <?php endif; ?>
    </div>


    <?php if (!empty($msg)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> <?= $msg ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= $error ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="card mb-4 shadow-sm">
        <div class="card-header bg-info text-white"><i class="bi bi-plus-circle me-1"></i> Add New Criterion</div>
        <div class="card-body">
            <form method="post" class="row g-3">
                <input type="hidden" name="add" value="1">
                <div class="col-md-6">
                    <input name="name" class="form-control" placeholder="Criteria Name (e.g., Evening Gown, Q&A)" required>
                </div>
                <div class="col-md-4">
                    <div class="input-group">
                        <input name="percentage" type="number" step="0.01" max="100" min="0" class="form-control" placeholder="Weight Percentage (e.g., 30)" required>
                        <span class="input-group-text">%</span>
                    </div>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-success w-100"><i class="bi bi-plus-circle me-1"></i> Add</button>
                </div>
            </form>
        </div>
    </div>
    
    <div class="card shadow">
        <div class="card-header bg-dark text-white"><i class="bi bi-list-ol me-1"></i> Current Scoring Criteria</div>
        <div class="card-body p-0">
            <table class="table table-striped table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 5%;">#</th>
                        <th style="width: 55%;">Criteria</th>
                        <th style="width: 15%;">Weight (%)</th>
                        <th style="width: 25%;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i=1;
                    if (!empty($criteria_data)): 
                        foreach ($criteria_data as $r): 
                    ?>
                        <tr>
                            <td><?=$i++ ?></td>
                            <td><?= htmlspecialchars($r['criteria_name']) ?></td>
                            <td class="fw-bold"><?= number_format($r['percentage'], 2) ?>%</td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-primary me-2 edit-btn"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editModal"
                                        data-id="<?= $r['criteria_id'] ?>"
                                        data-name="<?= htmlspecialchars($r['criteria_name']) ?>"
                                        data-percentage="<?= htmlspecialchars($r['percentage']) ?>">
                                    <i class="bi bi-pencil-fill"></i> Edit
                                </button>
                                
                                <a class="btn btn-sm btn-outline-danger" 
                                   href="criteria.php?delete=<?= $r['criteria_id'] ?>" 
                                   onclick="return confirm('WARNING: Deleting this criterion will also delete all associated scores. Are you sure?')">
                                    <i class="bi bi-trash-fill"></i> Delete
                                </a>
                            </td>
                        </tr>
                    <?php 
                        endforeach; 
                    else: 
                    ?>
                        <tr><td colspan="4" class="text-center py-3 text-muted">No scoring criteria have been defined yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="editModalLabel"><i class="bi bi-pencil-square me-2"></i> Edit Criterion</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post">
                <div class="modal-body">
                    <input type="hidden" name="update" value="1">
                    <input type="hidden" name="criteria_id" id="edit-criteria-id">
                    
                    <div class="mb-3">
                        <label for="edit-criteria-name" class="form-label">Criteria Name</label>
                        <input type="text" name="name" id="edit-criteria-name" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label for="edit-percentage" class="form-label">Weight Percentage (%)</label>
                        <div class="input-group">
                            <input type="number" step="0.01" max="100" min="0" name="percentage" id="edit-percentage" class="form-control" required>
                            <span class="input-group-text">%</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const editModal = document.getElementById('editModal');
        editModal.addEventListener('show.bs.modal', function (event) {
            // Button that triggered the modal
            const button = event.relatedTarget;
            // Extract data from data-bs-* attributes
            const id = button.getAttribute('data-id');
            const name = button.getAttribute('data-name');
            const percentage = button.getAttribute('data-percentage');

            // Update the modal's content.
            const modalIdInput = editModal.querySelector('#edit-criteria-id');
            const modalNameInput = editModal.querySelector('#edit-criteria-name');
            const modalPercentageInput = editModal.querySelector('#edit-percentage');

            modalIdInput.value = id;
            modalNameInput.value = name;
            modalPercentageInput.value = percentage;
        });
    });
</script>
</body>
</html>