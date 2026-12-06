

<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "admin") {
    header("Location: ../login.php");
    exit;
}

$sql = "SELECT id, name, email, role, created_at
        FROM users
        ORDER BY created_at DESC";

$stmt = $pdo->query($sql);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalUsers = count($users);
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Përdoruesit | Admin</title>
    <link rel="stylesheet" href="admin.css">
    <style>
        .users-content {
            padding: 30px;
        }

        .users-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 12px;
            overflow: hidden;
        }

        .users-table th,
        .users-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #edf0f4;
            font-size: 14px;
        }

        .users-table th {
            background: #fff0e6;
            color: #172033;
        }

        .users-table td {
            color: #475569;
        }

        .role-badge {
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .role-admin {
            background: #ede9fe;
            color: #6d28d9;
        }

        .role-klient {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .role-ofrues {
            background: #dcfce7;
            color: #15803d;
        }

        .users-count {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
        }

        .users-count h2 {
            margin: 0 0 8px;
        }

        .users-count strong {
            color: #f97316;
            font-size: 28px;
        }

        .users-table-wrapper {
            overflow-x: auto;
        }
    </style>
</head>

<body>

<div class="users-content">

    <h1>Përdoruesit</h1>
    <p>Lista e të gjithë përdoruesve të regjistruar në GjejShërbim.</p>

    <div class="users-count">
        <h2>Gjithsej përdorues</h2>
        <strong><?= $totalUsers ?></strong>
    </div>

    <div class="users-table-wrapper">
        <table class="users-table">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Emri dhe mbiemri</th>
                    <th>Email</th>
                    <th>Roli</th>
                    <th>Data e regjistrimit</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($users) > 0): ?>

                    <?php foreach ($users as $user): ?>

                        <tr>
                            <td><?= (int)$user["id"] ?></td>

                            <td>
                                <?= htmlspecialchars($user["name"], ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($user["email"], ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <span class="role-badge role-<?= htmlspecialchars($user["role"]) ?>">
                                    <?= htmlspecialchars(ucfirst($user["role"])) ?>
                                </span>
                            </td>

                            <td>
                                <?= date("d.m.Y H:i", strtotime($user["created_at"])) ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5">Nuk ka ende përdorues të regjistruar.</td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>
    </div>

    <p style="margin-top:25px;">
        <a href="dashboard.php">← Kthehu te Dashboard</a>
    </p>

</div>

</body>
</html>
