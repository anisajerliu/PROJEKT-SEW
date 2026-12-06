
<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "admin") {
    header("Location: ../login.php");
    exit;
}

$sql = "SELECT login_activity.id,
               login_activity.email,
               login_activity.login_time,
               users.name,
               users.role
        FROM login_activity
        INNER JOIN users ON login_activity.user_id = users.id
        ORDER BY login_activity.login_time DESC";

$stmt = $pdo->query($sql);
$activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalLogins = count($activities);
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aktiviteti i kyçjeve | Admin</title>
    <link rel="stylesheet" href="admin.css">

    <style>
        .activity-content {
            padding: 30px;
        }

        .activity-count {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin: 25px 0;
        }

        .activity-count strong {
            display: block;
            color: #f97316;
            font-size: 28px;
            margin-top: 8px;
        }

        .activity-table-wrapper {
            overflow-x: auto;
        }

        .activity-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 12px;
            overflow: hidden;
        }

        .activity-table th,
        .activity-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #edf0f4;
            font-size: 14px;
        }

        .activity-table th {
            background: #fff0e6;
            color: #172033;
        }

        .activity-table td {
            color: #475569;
        }
    </style>
</head>

<body>

<div class="activity-content">

    <h1>Aktiviteti i kyçjeve</h1>

    <p>Këtu shfaqen kyçjet e përdoruesve në platformë.</p>

    <div class="activity-count">
        <h3>Gjithsej kyçje</h3>
        <strong><?= $totalLogins ?></strong>
    </div>

    <div class="activity-table-wrapper">

        <table class="activity-table">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Përdoruesi</th>
                    <th>Email</th>
                    <th>Roli</th>
                    <th>Data dhe ora e kyçjes</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($totalLogins > 0): ?>

                    <?php foreach ($activities as $activity): ?>

                        <tr>
                            <td><?= (int)$activity["id"] ?></td>

                            <td>
                                <?= htmlspecialchars($activity["name"], ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($activity["email"], ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(ucfirst($activity["role"])) ?>
                            </td>

                            <td>
                                <?= date("d.m.Y H:i:s", strtotime($activity["login_time"])) ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5">Nuk ka ende aktivitete të kyçjes.</td>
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
