<?php

session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] != "admin") {
    header("Location: ../login.php");
    exit;
}

?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | GjejShërbim</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<div class="admin-layout">

  
<aside class="sidebar" id="sidebar">

    <a href="dashboard.php" class="logo">
        GjejShërbim<span>.</span>
    </a>

    <p class="menu-title">MENU KRYESORE</p>

    <nav class="sidebar-menu">

        <a href="dashboard.php" class="menu-link active">
            <i class="fa-solid fa-chart-pie"></i>
            Paneli kryesor
        </a>

        <a href="perdoruesit.php" class="menu-link">
            <i class="fa-solid fa-users"></i>
            Përdoruesit
        </a>

        <a href="aktiviteti.php" class="menu-link">
            <i class="fa-solid fa-clock"></i>
            Aktiviteti i kyçjeve
        </a>

        <a href="sherbimet.php" class="menu-link">
            <i class="fa-solid fa-briefcase"></i>
            Shërbimet
            <span class="menu-number">4</span>
        </a>

        <a href="kategorite.php" class="menu-link">
            <i class="fa-solid fa-layer-group"></i>
            Kategoritë
        </a>

        <a href="statistikat.php" class="menu-link">
            <i class="fa-solid fa-chart-column"></i>
            Statistikat
        </a>

    </nav>

    <p class="menu-title">KOMUNIKIMI</p>

    <nav class="sidebar-menu">

        <a href="njoftimet.php" class="menu-link">
            <i class="fa-solid fa-bell"></i>
            Njoftimet
            <span class="menu-number">3</span>
        </a>

        <a href="mesazhet.php" class="menu-link">
            <i class="fa-solid fa-envelope"></i>
            Mesazhet
        </a>

    </nav>

    <p class="menu-title">LLOGARIA</p>

    <nav class="sidebar-menu">

        <a href="profili.php" class="menu-link">
            <i class="fa-solid fa-user-gear"></i>
            Profili
        </a>

        <a href="../logout.php" class="menu-link">
            <i class="fa-solid fa-right-from-bracket"></i>
            Dil nga paneli
        </a>

    </nav>

    <div class="sidebar-bottom">

        <div class="admin-avatar">A</div>

        <div>
            <strong>Administratori</strong>
            <small>Administrator</small>
        </div>

    </div>

</aside>


    <main class="main-content">

        <header class="topbar">
            <div class="topbar-left">
                <button class="menu-toggle" id="menuToggle">
                    <i class="fa-solid fa-bars"></i>
                </button>

                <div>
                    <h2>Paneli kryesor</h2>
                    <p>Mirë se erdhe në GjejShërbim!</p>
                </div>
            </div>

            <div class="topbar-right">
                <span class="today-date" id="todayDate"></span>

                <a href="njoftimet.html" class="notification-button">
                    <i class="fa-regular fa-bell"></i>
                    <span></span>
                </a>
            </div>
        </header>

        <section class="welcome-card">
            <div>
                <span class="welcome-label">PANELI ADMINISTRATIV</span>
                <h1>Përshëndetje, Administrator!</h1>
                <p>Menaxho platformën dhe aktivitetet e GjejShërbim nga një vend i vetëm.</p>
            </div>

            <div class="welcome-icon">
                <i class="fa-solid fa-user-shield"></i>
            </div>
        </section>

        <section class="stats-grid">

            <div class="stat-card">
                <div class="stat-icon orange">
                    <i class="fa-solid fa-users"></i>
                </div>
                <p>Gjithsej përdorues</p>
                <h2 id="totalUsers">125</h2>
                <small><i class="fa-solid fa-arrow-up"></i> +12 këtë muaj</small>
            </div>

            <div class="stat-card">
                <div class="stat-icon blue">
                    <i class="fa-solid fa-user"></i>
                </div>
                <p>Klientë</p>
                <h2 id="totalClients">82</h2>
                <small>Klientë të regjistruar</small>
            </div>

            <div class="stat-card">
                <div class="stat-icon purple">
                    <i class="fa-solid fa-user-tie"></i>
                </div>
                <p>Ofrues shërbimesh</p>
                <h2 id="totalProviders">43</h2>
                <small>Ofrues të regjistruar</small>
            </div>

            <div class="stat-card">
                <div class="stat-icon green">
                    <i class="fa-solid fa-briefcase"></i>
                </div>
                <p>Gjithsej shërbime</p>
                <h2 id="totalServices">68</h2>
                <small>Shërbime në platformë</small>
            </div>

            <div class="stat-card">
                <div class="stat-icon yellow">
                    <i class="fa-solid fa-clock"></i>
                </div>
                <p>Në pritje</p>
                <h2 id="pendingServices">4</h2>
                <small>Kërkojnë aprovimin tënd</small>
            </div>

            <div class="stat-card">
                <div class="stat-icon pink">
                    <i class="fa-solid fa-layer-group"></i>
                </div>
                <p>Kategori</p>
                <h2 id="totalCategories">8</h2>
                <small>Kategori aktive</small>
            </div>

        </section>

        <section class="content-grid">

            <div class="panel-card">
                <div class="panel-heading">
                    <div>
                        <h3>Aktiviteti i platformës</h3>
                        <p>Statistikat e regjistrimeve mujore</p>
                    </div>
                    <span class="demo-badge">DEMO</span>
                </div>

                <div class="chart">
                    <div class="chart-y">
                        <span>100</span>
                        <span>75</span>
                        <span>50</span>
                        <span>25</span>
                        <span>0</span>
                    </div>

                    <div class="chart-bars">
                        <div class="bar-column"><div class="bar" style="height:35%"></div><span>Jan</span></div>
                        <div class="bar-column"><div class="bar" style="height:48%"></div><span>Shk</span></div>
                        <div class="bar-column"><div class="bar" style="height:40%"></div><span>Mar</span></div>
                        <div class="bar-column"><div class="bar" style="height:65%"></div><span>Pri</span></div>
                        <div class="bar-column"><div class="bar" style="height:55%"></div><span>Maj</span></div>
                        <div class="bar-column"><div class="bar" style="height:82%"></div><span>Qer</span></div>
                        <div class="bar-column"><div class="bar" style="height:70%"></div><span>Kor</span></div>
                        <div class="bar-column"><div class="bar" style="height:95%"></div><span>Gus</span></div>
                    </div>
                </div>
            </div>

            <div class="panel-card">
                <div class="panel-heading">
                    <div>
                        <h3>Njoftimet e fundit</h3>
                        <p>Aktivitetet që kërkojnë vëmendje</p>
                    </div>
                    <a href="njoftimet.html">Shiko të gjitha</a>
                </div>

                <div class="notification-list">
                    <div class="notification-item">
                        <div class="notice-icon orange">
                            <i class="fa-solid fa-briefcase"></i>
                        </div>
                        <div>
                            <strong>Shërbim i ri</strong>
                            <p>a.a shtoi një shërbim të ri.</p>
                            <small>Para 10 minutash</small>
                        </div>
                    </div>

                    <div class="notification-item">
                        <div class="notice-icon blue">
                            <i class="fa-solid fa-user-plus"></i>
                        </div>
                        <div>
                            <strong>Përdorues i ri</strong>
                            <p>Një klient u regjistrua në platformë.</p>
                            <small>Para 1 ore</small>
                        </div>
                    </div>

                    <div class="notification-item">
                        <div class="notice-icon green">
                            <i class="fa-solid fa-envelope"></i>
                        </div>
                        <div>
                            <strong>Mesazh i ri</strong>
                            <p>Ke pranuar një mesazh të ri.</p>
                            <small>Para 2 orësh</small>
                        </div>
                    </div>
                </div>
            </div>

        </section>

        <section class="panel-card activity-card">
            <div class="panel-heading">
                <div>
                    <h3>Aktivitetet e fundit</h3>
                    <p>Pasqyra e veprimeve në platformë</p>
                </div>

                <a href="historiku.html">Shiko historikun</a>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Emri</th>
                            <th>Aktiviteti</th>
                            <th>Data</th>
                            <th>Statusi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr>
                            <td> a.a</td>
                            <td>Shtoi shërbim</td>
                            <td>06.12.2026</td>
                            <td><span class="status pending">Në pritje</span></td>
                        </tr>

                        <tr>
                            <td>d.s</td>
                            <td>U regjistrua</td>
                            <td>05.12.2026</td>
                            <td><span class="status approved">Aktiv</span></td>
                        </tr>

                        <tr>
                            <td>e.j</td>
                            <td>Shtoi shërbim</td>
                            <td>04.12.2026</td>
                            <td><span class="status approved">Aprovuar</span></td>
                        </tr>

                        <tr>
                            <td>l.h</td>
                            <td>Dërgoi mesazh</td>
                            <td>03.12.2026</td>
                            <td><span class="status new">I ri</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <footer class="footer">
            © 2026 GjejShërbim. Të gjitha të drejtat e rezervuara.
            <span>Panel demonstrues administrativ</span>
        </footer>

    </main>
</div>

<script src="admin.js"></script>
</body>
</html>
