<?php
require_once __DIR__ . '/admin_panel/db.php';
require_once __DIR__ . '/admin_panel/csrf.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF ভেরিফিকেশন
    if (isset($_POST['_csrf']) && !csrf_verify()) {
        echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token']);
        exit;
    }

    $action = $_POST['action'] ?? '';
    $product_id = (int) ($_POST['product_id'] ?? 0);
    $user_id = $_SESSION['user_id'] ?? null;
    $session_id = session_id();

    /* ✅ ADD TO COMPARE */
    if ($action === 'add' && $product_id > 0) {
        // চেক করা প্রোডাক্টটি অলরেডি আছে কিনা
        $checkSql = $user_id
            ? "SELECT id FROM compare_list WHERE user_id = :uid AND product_id = :pid"
            : "SELECT id FROM compare_list WHERE session_id = :sid AND product_id = :pid AND user_id IS NULL";
        $checkParams = $user_id ? [':uid' => $user_id, ':pid' => $product_id] : [':sid' => $session_id, ':pid' => $product_id];

        $stmt = $pdo->prepare($checkSql);
        $stmt->execute($checkParams);

        if ($stmt->rowCount() == 0) {
            // ম্যাক্সিমাম ৪টি লিমিট চেক
            $countQuery = $user_id
                ? "SELECT COUNT(*) FROM compare_list WHERE user_id = :uid"
                : "SELECT COUNT(*) FROM compare_list WHERE session_id = :sid AND user_id IS NULL";
            $params = $user_id ? [':uid' => $user_id] : [':sid' => $session_id];
            $countStmt = $pdo->prepare($countQuery);
            $countStmt->execute($params);
            $count = (int) $countStmt->fetchColumn();

            if ($count >= 4) {
                echo json_encode(['ok' => false, 'error' => 'আপনি সর্বোচ্চ ৪টি পণ্য তুলনা করতে পারবেন।']);
                exit;
            }

            // না থাকলে ইনসার্ট করবো
            try {
                $insertSql = $user_id
                    ? "INSERT INTO compare_list (user_id, session_id, product_id) VALUES (:uid, :sid, :pid)"
                    : "INSERT INTO compare_list (user_id, session_id, product_id) VALUES (NULL, :sid, :pid)";

                $pdo->prepare($insertSql)->execute(array_merge($checkParams, [':sid' => $session_id]));
                echo json_encode(['ok' => true, 'message' => 'তুলনার তালিকায় যোগ করা হয়েছে।']);
            } catch (PDOException $e) {
                echo json_encode(['ok' => false, 'error' => 'Could not add to compare.']);
            }
        } else {
            // অলরেডি আছে
            echo json_encode(['ok' => true, 'message' => 'Already in compare list.']);
        }
        exit;
    }

    /* ✅ REMOVE FROM COMPARE */
    if ($action === 'remove' && $product_id > 0) {
        try {
            $delSql = $user_id
                ? "DELETE FROM compare_list WHERE user_id = :uid AND product_id = :pid"
                : "DELETE FROM compare_list WHERE session_id = :sid AND product_id = :pid AND user_id IS NULL";
            $params = $user_id ? [':uid' => $user_id, ':pid' => $product_id] : [':sid' => $session_id, ':pid' => $product_id];

            $pdo->prepare($delSql)->execute($params);
            echo json_encode(['ok' => true]);
        } catch (PDOException $e) {
            echo json_encode(['ok' => false, 'error' => 'Could not remove from compare.']);
        }
        exit;
    }

    /* ✅ CLEAR ALL COMPARE */
    if ($action === 'clear') {
        try {
            $delSql = $user_id
                ? "DELETE FROM compare_list WHERE user_id = :uid"
                : "DELETE FROM compare_list WHERE session_id = :sid AND user_id IS NULL";
            $params = $user_id ? [':uid' => $user_id] : [':sid' => $session_id];

            $pdo->prepare($delSql)->execute($params);
            echo json_encode(['ok' => true]);
        } catch (PDOException $e) {
            echo json_encode(['ok' => false, 'error' => 'Could not clear compare list.']);
        }
        exit;
    }
}

echo json_encode(['ok' => false, 'error' => 'Invalid request']);