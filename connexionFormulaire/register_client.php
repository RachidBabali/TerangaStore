<?php
session_start();

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once "../baseDonne/db.php";

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // =========================
    // 1. RÉCUPÉRATION SAFE
    // =========================
    $nom_complet = trim($_POST['nom'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $password    = $_POST['password'] ?? '';
    $confirm     = $_POST['confirm_password'] ?? '';
    $telephone   = trim($_POST['tel'] ?? '');

    // ROLE FIXE (client)
    $role = "client";

    // =========================
    // 2. VALIDATION
    // =========================
    if (empty($nom_complet) || empty($email) || empty($password) || empty($telephone)) {
        die("Veuillez remplir tous les champs");
    }

    if ($password !== $confirm) {
        die("Les mots de passe ne correspondent pas");
    }

    // =========================
    // 3. HASH PASSWORD
    // =========================
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    try {
        $pdo->beginTransaction();

        // =========================
        // USERS TABLE
        // =========================
        $stmtUser = $pdo->prepare("
            INSERT INTO users (nom, email, telephone, password, role)
            VALUES (?, ?, ?, ?, ?)
        ");

        $stmtUser->execute([
            $nom_complet,
            $email,
            $telephone,
            $hashed_password,
            $role
        ]);

        $user_id = $pdo->lastInsertId();

        // =========================
        // CLIENTS TABLE
        // =========================
        $stmtClient = $pdo->prepare("
            INSERT INTO clients (nom_complet, email, telephone, password, user_id)
            VALUES (?, ?, ?, ?, ?)
        ");

        $stmtClient->execute([
            $nom_complet,
            $email,
            $telephone,
            $hashed_password,
            $user_id
        ]);

        $pdo->commit();

        // =========================
        // SESSION
        // =========================
        $_SESSION['user_id'] = $user_id;
        $_SESSION['user_nom'] = $nom_complet;
        $_SESSION['role'] = $role;

        header("Location: ../index.php");
        exit();

    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        die("Erreur lors de l'inscription : " . $e->getMessage());
    }
}
?>