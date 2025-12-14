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

// --- 1. Add New Contestant (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $name = trim($_POST['name']);
    $age = intval($_POST['age']);
    $remarks = trim($_POST['remarks']);
    
    // Basic validation
    if (empty($name)) {
        $error = 'Contestant name cannot be empty.';
    } else {
        try {
            // Using PDO prepare and execute
            $stmt = $pdo->prepare("INSERT INTO contestants (full_name, age, remarks) VALUES (?, ?, ?)"); 
            $stmt->execute([$name, $age, $remarks]);
            $msg = 'Contestant **' . htmlspecialchars($name) . '** added successfully.';
        } catch (PDOException $e) {
             $error = 'Database error while adding contestant.';
             // Log $e->getMessage() for debugging
        }
    }
}

// --- 2. Edit Contestant (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $id = (int)$_POST['contestant_id'];
    $name = trim($_POST['name']);
    $age = intval($_POST['age']);
    $remarks = trim($_POST['remarks']);
    
    // Basic validation
    if (empty($name) || $id <= 0) {
        $error = 'Invalid contestant data provided for update.';
    } else {
        try {
            // Using PDO prepare and execute for update
            $stmt = $pdo->prepare("UPDATE contestants SET full_name = ?, age = ?, remarks = ? WHERE contestant_id = ?"); 
            $stmt->execute([$name, $age, $remarks, $id]);
            $msg = 'Contestant **' . htmlspecialchars($name) . '** updated successfully.';
        } catch (PDOException $e) {
             $error = 'Database error while updating contestant.';
             // Log $e->getMessage() for debugging
        }
    }
}


// --- 3. Delete Contestant (GET) ---
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        // Deleting related scores will be handled by the FOREIGN KEY 'ON DELETE CASCADE'
        $stmt = $pdo->prepare("DELETE FROM contestants WHERE contestant_id = ?"); 
        $stmt->execute([$id]);
        $msg = 'Contestant deleted successfully.';
    } catch (PDOException $e) {
        $error = 'Database error while deleting contestant.';
    }
    // Clean up the URL to prevent re-deleting on refresh
    header('Location: contestants.php'); 
    exit; 
}

// --- 4. Fetch All Contestants (SELECT) ---
try {
    $stmt_contestants = $pdo->query("SELECT * FROM contestants ORDER BY contestant_id ASC");
    $contestant_data = $stmt_contestants->fetchAll(PDO::FETCH_ASSOC); // Fetch all data into an array
} catch (PDOException $e) {
    $error = 'Error fetching contestant list.';
    $contestant_data = []; // Use an empty array if query fails
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Manage Contestants</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .card { border-radius: 12px; }
    </style>
</head>
<body class="bg-light">
<div class="container py-5">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="text-success"><i class="bi bi-people-fill me-2"></i> Manage Contestants</h3>
        <a href="dashboard.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Back to Dashboard</a>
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
        <div class="card-header bg-success text-white"><i class="bi bi-person-plus-fill me-1"></i> Add New Contestant</div>
        <div class="card-body">
            <form method="post" class="row g-3">
                <input type="hidden" name="add" value="1">
                <div class="col-md-5">
                    <input name="name" class="form-control" placeholder="Full Name" required>
                </div>
                <div class="col-md-2">
                    <input name="age" type="number" class="form-control" placeholder="Age" min="15" max="60">
                </div>
                <div class="col-md-3">
                    <input name="remarks" class="form-control" placeholder="Remarks (e.g., Province/Title)">
                </div>
                <div class="col-md-2">
                    <button class="btn btn-success w-100"><i class="bi bi-plus-circle me-1"></i> Add</button>
                </div>
            </form>
        </div>
    </div>
    
    <div class="card shadow">
        <div class="card-header bg-dark text-white"><i class="bi bi-list-check me-1"></i> Registered Contestants</div>
        <div class="card-body p-0">
            <table class="table table-striped table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 5%;">#</th>
                        <th style="width: 35%;">Name</th>
                        <th style="width: 10%;">Age</th>
                        <th style="width: 30%;">Remarks</th>
                        <th style="width: 15%;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i=1;
                    if (!empty($contestant_data)): // Iterate over the fetched array
                        foreach ($contestant_data as $r): 
                    ?>
                        <tr>
                            <td><?= $i++?></td>
                            <td><?= htmlspecialchars($r['full_name']) ?></td>
                            <td><?= htmlspecialchars($r['age']) ?></td>
                            <td><?= htmlspecialchars($r['remarks']) ?></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-primary me-2 edit-btn"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editModal"
                                        data-id="<?= $r['contestant_id'] ?>"
                                        data-name="<?= htmlspecialchars($r['full_name']) ?>"
                                        data-age="<?= htmlspecialchars($r['age']) ?>"
                                        data-remarks="<?= htmlspecialchars($r['remarks']) ?>">
                                    <i class="bi bi-pencil-fill"></i> Edit
                                </button>
                                
                                <a class="btn btn-sm btn-outline-danger" 
                                   href="contestants.php?delete=<?= $r['contestant_id'] ?>" 
                                   onclick="return confirm('WARNING: Deleting this contestant will also delete all associated scores. Are you sure?')">
                                    <i class="bi bi-trash-fill"></i> Delete
                                </a>
                            </td>
                        </tr>
                    <?php 
                        endforeach; 
                    else: 
                    ?>
                        <tr><td colspan="5" class="text-center py-3 text-muted">No contestants have been registered yet.</td></tr>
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
                <h5 class="modal-title" id="editModalLabel"><i class="bi bi-pencil-square me-2"></i> Edit Contestant</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post">
                <div class="modal-body">
                    <input type="hidden" name="update" value="1">
                    <input type="hidden" name="contestant_id" id="edit-contestant-id">
                    
                    <div class="mb-3">
                        <label for="edit-name" class="form-label">Full Name</label>
                        <input type="text" name="name" id="edit-name" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label for="edit-age" class="form-label">Age</label>
                        <input type="number" name="age" id="edit-age" class="form-control" min="15" max="60">
                    </div>

                    <div class="mb-3">
                        <label for="edit-remarks" class="form-label">Remarks (Province/Title)</label>
                        <input type="text" name="remarks" id="edit-remarks" class="form-control">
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
            const age = button.getAttribute('data-age');
            const remarks = button.getAttribute('data-remarks');

            // Update the modal's content.
            const modalIdInput = editModal.querySelector('#edit-contestant-id');
            const modalNameInput = editModal.querySelector('#edit-name');
            const modalAgeInput = editModal.querySelector('#edit-age');
            const modalRemarksInput = editModal.querySelector('#edit-remarks');

            modalIdInput.value = id;
            modalNameInput.value = name;
            modalAgeInput.value = age;
            modalRemarksInput.value = remarks;
        });
    });
</script>
</body>
</html>