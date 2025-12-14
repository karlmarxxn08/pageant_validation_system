<?php
// Ensure db.php is required and defines the PDO connection object as $pdo
require_once 'db.php'; 
session_start();

// Ensure only logged-in administrators can run this script
if (!isset($_SESSION['admin_id'])) { 
    header('Location: admin/login.php'); 
    exit; 
}

// Clear any previous messages
unset($_SESSION['compute_msg']);
unset($_SESSION['compute_error']);

try {
    // Start a PDO Transaction for atomic database operations
    $pdo->beginTransaction();

    // 1. Clear previous results (TRUNCATE TABLE)
    // NOTE: TRUNCATE is generally safe to use within transactions in InnoDB/MySQL, 
    // but some edge cases might still cause issues.
    $pdo->exec("TRUNCATE TABLE results");

    // 2. Calculate Weighted Scores and insert into results
    $sql_calculate = "
        INSERT INTO results (contestant_id, total_score)
        SELECT 
            s.contestant_id, 
            ROUND(SUM(s.score * (c.percentage / 100)) / COUNT(DISTINCT s.judge_id), 2) AS total
        FROM scores s
        JOIN criteria c ON s.criteria_id = c.criteria_id
        GROUP BY s.contestant_id
        ORDER BY total DESC
    ";
    $pdo->exec($sql_calculate);

    // 3. Assign ranks based on total_score
    // Initialize rank variable (@r)
    // Note: User variable assignments can sometimes cause implicit commits, 
    // but we rely on the inTransaction check for safety here.
    $pdo->exec("SET @r := 0");

    // Update results table with ranks
    $sql_rank = "
        UPDATE results r
        JOIN (
            SELECT 
                result_id, 
                @r := @r + 1 AS newr 
            FROM results 
            ORDER BY total_score DESC
        ) t ON r.result_id = t.result_id 
        SET r.rank = t.newr
    ";
    $pdo->exec($sql_rank);

    // If all steps succeeded, commit the transaction
    $pdo->commit();
    $_SESSION['compute_msg'] = "Final results computed and ranked successfully! 🎉";

} catch (PDOException $e) {
    // ⚠️ FIX: Check if the transaction is still active before attempting to roll back
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    $_SESSION['compute_error'] = "Computation failed due to a database error. Details: " . $e->getMessage();
}

// Redirect to the results page to display the outcome
header('Location: results.php');
exit;