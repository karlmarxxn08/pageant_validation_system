<?php
// Ensure db.php is required and defines the PDO connection object as $pdo
require_once __DIR__ . '/../db.php';
session_start();
if (!isset($_SESSION['judge_id'])) { header('Location: login.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize input
    $judge_id = (int)$_POST['judge_id'];
    
    // Start a transaction for safety and performance
    $pdo->beginTransaction();

    try {
        foreach ($_POST['scores'] as $contestant_id => $criteria_scores) {
            $contestant_id = (int)$contestant_id; // Ensure contestant_id is int
            
            foreach ($criteria_scores as $criteria_id => $score) {
                $criteria_id = (int)$criteria_id; // Ensure criteria_id is int
                $score = floatval($score);
                
                // Use the correct PDO connection variable: $pdo
                // Use standard PDO syntax for prepare and execute
                $stmt = $pdo->prepare("INSERT INTO scores (judge_id, contestant_id, criteria_id, score) 
                                       VALUES (?, ?, ?, ?) 
                                       ON DUPLICATE KEY UPDATE 
                                       score = VALUES(score), 
                                       created_at = CURRENT_TIMESTAMP");
                
                $stmt->execute([$judge_id, $contestant_id, $criteria_id, $score]);
            }
        }

        // Commit the transaction if all updates were successful
        $pdo->commit();
        header('Location: dashboard.php?m=success'); 
        exit;
        
    } catch (PDOException $e) {
        // Rollback the transaction on error
        $pdo->rollBack();
        // Log error and redirect with a failure message
        // error_log("Score submission error: " . $e->getMessage()); 
        header('Location: dashboard.php?m=error'); 
        exit;
    }
}

header('Location: dashboard.php'); 
exit;
?>