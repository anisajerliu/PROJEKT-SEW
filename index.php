
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>GjejShërbim | Shërbime Lokale në Kosovë</title>

    <meta name="description" content="GjejShërbim është platformë për të gjetur profesionistë lokalë në Kosovë.">
    <meta name="theme-color" content="#f97316">

    <link rel="stylesheet" href="style.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body>

<a href="#sherbimet" class="skip-link">Kalo te përmbajtja</a>

<!-- HEADER -->
<header class="header" id="header">
    <div class="container navbar">

        <a href="index.php" class="logo">
            <span class="logo-icon">
                <i class="fa-solid fa-location-dot"></i>
            </span>
            Gjej<span>Shërbim</span>
        </a>

        <nav class="nav-links" id="navLinks">
            <a href="#ballina" class="active">Ballina</a>
            <a href="#kategorite">Kategoritë</a>
            <a href="#sherbimet">Shërbimet</a>
            <a href="#rreth-nesh">Rreth Nesh</a>
            <a href="#kontakti">Kontakti</a>
            <a href="login.php">Admin</a>

            <div class="nav-mobile-actions">
                <a href="login.php" class="login-btn">Kyçu</a>
                <a href="register.php" class="register-btn">Regjistrohu</a>
            </div>
        </nav>

        <div class="nav-buttons">
            <button type="button" class="wishlist-toggle" id="wishlistToggle"
                    aria-label="Lista e dëshirave">
                <i class="fa-regular fa-heart"></i>
            </button>

            <a href="login.php" class="login-btn">Kyçu</a>
            <a href="register.php" class="register-btn">Regjistrohu</a>
        </div>

        <button class="menu-toggle" id="menuToggle" type="button"
                aria-label="Hap menunë">
            <i class="fa-solid fa-bars"></i>
        </button>

    </div>
</header>


<main id="main">

    <!-- HERO -->
    <section class="hero" id="ballina">
        <div class="container hero-content">

            <div class="hero-text">

                <span class="hero-label">
                    Gjithçka që të nevojitet, në një vend
                </span>

                <h1>
                    Gjej profesionistin e duhur
                    <span>për çdo nevojë!</span>
                </h1>

                <p>
                    Kërko shërbime lokale sipas emrit, kategorisë ose qytetit,
                    krahaso profesionistët dhe kontakto ofruesin që të përshtatet.
                </p>

                <form class="search-box" id="serviceSearch" role="search">

                    <div class="search-field">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="search" id="searchInput"
                               placeholder="Emri ose kategoria e shërbimit">
                    </div>

                    <div class="search-field location-field">
                        <i class="fa-solid fa-location-dot"></i>
                        <input type="search" id="locationInput"
                               placeholder="Qyteti ose lokacioni">
                    </div>

                    <button class="search-btn" type="submit" id="searchBtn">
                        Kërko <i class="fa-solid fa-arrow-right"></i>
                    </button>

                </form>

                <div class="hero-stats">
                    <div>
                        <strong>10</strong>
                        <span>Kategori shërbimesh</span>
                    </div>

                    <div>
                        <strong>100%</strong>
                        <span>Falas për klientët</span>
                    </div>

                    <div>
                        <strong>Kosovë</strong>
                        <span>Mbulim në çdo qytet</span>
                    </div>
                </div>

                <div class="popular-searches">
                    <span>Të kërkuara:</span>
                    <button type="button" data-quick-search="Hidraulik">Hidraulik</button>
                    <button type="button" data-quick-search="Elektricist">Elektricist</button>
                    <button type="button" data-quick-search="Pastrim">Pastrim</button>
                </div>

            </div>

            <div class="hero-image">
                <img src="https://images.unsplash.com/photo-1621905251189-08b45d6a269e?w=900"
                     alt="Profesionist duke punuar">
                
                <div class="floating-card">
                    <div class="floating-icon">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>

                    <div>
                        <h4>Profesionistë lokalë</h4>
                        <p>Gjej ndihmën që të duhet</p>
                    </div>
                </div>
            </div>

        </div>
    </section>


    <!-- KATEGORITË -->
    <section class="categories section-padding" id="kategorite">
        <div class="container">

            <div class="section-heading">
                <div>
                    <span class="section-label">KATEGORITË</span>
                    <h2>Çfarë shërbimi të nevojitet?</h2>
                    <p>Zgjidh një kategori dhe gjej profesionistë pranë teje.</p>
                </div>

                <a href="#sherbimet" class="view-all" data-reset-filters>
                    Shiko të gjitha
                    <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>

            <div class="category-grid" id="categoryGrid"></div>

        </div>
    </section>


    <!-- SHËRBIMET -->
    <section class="services section-padding" id="sherbimet">
        <div class="container">

            <div class="section-heading">
                <div>
                    <span class="section-label">SHËRBIMET</span>
                    <h2>Shërbime të publikuara së fundmi</h2>
                    <p>Krahaso çmimet, vendndodhjen dhe vlerësimet e ofruesve.</p>
                </div>
            </div>

            <div class="service-filters" id="serviceFilters"></div>

            <div class="results-bar">
                <p class="results-count" id="resultsCount"></p>

                <label class="sort-box">
                    <span>Rendit sipas:</span>
                    <select id="sortSelect">
                        <option value="newest">Më të rejat</option>
                        <option value="rating">Vlerësimi më i lartë</option>
                        <option value="price-asc">Çmimi: nga më i ulëti</option>
                        <option value="price-desc">Çmimi: nga më i larti</option>
                    </select>
                </label>
            </div>

            <div class="service-grid" id="serviceGrid"></div>

            <div class="empty-state" id="emptyState" hidden>
                <i class="fa-solid fa-face-frown"></i>
                <h3>Nuk u gjetën rezultate</h3>
                <p>Provo me një fjalë tjetër ose pastro filtrat.</p>
                <button type="button" class="register-btn" id="clearFilters">
                    Pastro filtrat
                </button>
            </div>

            <div class="load-more-wrap">
                <button type="button" class="outline-btn" id="loadMoreBtn" hidden>
                    Ngarko më shumë
                </button>
            </div>

        </div>
    </section>


    <!-- OFRUESIT -->
    <section class="featured-providers section-padding">
        <div class="container">

            <div class="section-heading">
                <div>
                    <span class="section-label">PROFESIONISTËT</span>
                    <h2>Ofruesit më të vlerësuar</h2>
                    <p>Profesionistët me vlerësimet më të larta në platformë.</p>
                </div>
            </div>

            <div class="provider-grid" id="providerGrid"></div>

        </div>
    </section>


    <!-- SI FUNKSIONON -->
    <section class="how-it-works section-padding">
        <div class="container">

            <div class="section-heading center">
                <span class="section-label">SI FUNKSIONON?</span>
                <h2>Vetëm tre hapa të thjeshtë</h2>
                <p>Gjetja e shërbimit të duhur nuk ka qenë kurrë më e lehtë.</p>
            </div>

            <div class="steps-grid">

                <div class="step-card">
                    <div class="step-icon">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </div>
                    <span class="step-number">01</span>
                    <h3>Kërko shërbimin</h3>
                    <p>Zgjidh kategorinë dhe kërko shërbimin që të nevojitet.</p>
                </div>

                <div class="step-card">
                    <div class="step-icon">
                        <i class="fa-solid fa-user-check"></i>
                    </div>
                    <span class="step-number">02</span>
                    <h3>Zgjidh ofruesin</h3>
                    <p>Shiko profilet, përshkrimet dhe vlerësimet e ofruesve.</p>
                </div>

                <div class="step-card">
                    <div class="step-icon">
                        <i class="fa-solid fa-handshake"></i>
                    </div>
                    <span class="step-number">03</span>
                    <h3>Kontakto ofruesin</h3>
                    <p>Lidhu me ofruesin dhe realizo shërbimin që kërkon.</p>
                </div>

            </div>
        </div>
    </section>


    <!-- PËR OFRUESIT -->
    <section class="provider-section" id="rreth-nesh">
        <div class="container provider-content">

            <div>
                <span class="section-label">PËR OFRUESIT</span>
                <h2>Ke një aftësi? Ktheje atë në mundësi!</h2>

                <p>
                    Prezanto shërbimet e tua, arrij klientë të rinj
                    dhe zgjero mundësitë e biznesit tënd përmes platformës sonë.
                </p>

                <a href="register.php" class="provider-btn">
                    Bëhu ofrues
                    <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>

            <div class="provider-image">
                <img src="https://images.unsplash.com/photo-1504307651254-35680f356dfd?w=800"
                     alt="Ofrues i shërbimeve" loading="lazy">
            </div>

        </div>
    </section>

</main>


<!-- FOOTER -->
<footer class="footer" id="kontakti">
    <div class="container footer-grid">

        <div class="footer-about">
            <a href="index.php" class="logo footer-logo">
                <span class="logo-icon">
                    <i class="fa-solid fa-location-dot"></i>
                </span>
                Gjej<span>Shërbim</span>
            </a>

            <p>
                Platformë digjitale që lidh klientët me ofruesit
                e shërbimeve lokale, duke e bërë gjetjen e shërbimeve
                më të lehtë dhe më të shpejtë.
            </p>
        </div>

        <div class="footer-links">
            <h3>Lidhje të shpejta</h3>
            <a href="#ballina">Ballina</a>
            <a href="#kategorite">Kategoritë</a>
            <a href="#sherbimet">Shërbimet</a>
            <a href="#rreth-nesh">Rreth nesh</a>
        </div>

        <div class="footer-links">
            <h3>Llogaria</h3>
            <a href="login.php">Kyçu</a>
            <a href="register.php">Regjistrohu</a>
            <a href="login.php">Administratori</a>
        </div>

        <div class="footer-links">
            <h3>Na kontaktoni</h3>
            <p><i class="fa-solid fa-envelope"></i> info@gjejsherbim.com</p>
            <p><i class="fa-solid fa-location-dot"></i> Kosovë</p>

            <div class="social-links">
                <a href="#" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
                <a href="#" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
                <a href="#" aria-label="LinkedIn"><i class="fa-brands fa-linkedin-in"></i></a>
            </div>
        </div>

    </div>

    <div class="footer-bottom">
        <p>2026 GjejShërbim</p>
    </div>
</footer>


<!-- MODAL KONTAKTI -->
<div class="modal-backdrop" id="contactModal" role="dialog" aria-modal="true">
    <div class="modal-card">

        <button class="modal-close" type="button">
            <i class="fa-solid fa-xmark"></i>
        </button>

        <h2>Kontaktoni ofruesin</h2>
        <p class="modal-sub" id="contactSub"></p>

        <form id="contactForm">
            <input type="hidden" name="service" id="contactService">

            <label>Emri dhe mbiemri
                <input type="text" name="name" placeholder="Emri juaj" required minlength="3">
            </label>

            <label>Telefoni
                <input type="tel" name="phone" placeholder="+38340000000" required>
            </label>

            <label>Çfarë shërbimi ju nevojitet?
                <textarea name="message" rows="4" required minlength="10"></textarea>
            </label>

            <p class="form-error" role="alert"></p>

            <button class="register-btn modal-submit" type="submit">
                Dërgo kërkesën
            </button>
        </form>
    </div>
</div>


<!-- KYÇU -->
<div class="modal-backdrop" id="loginModal" role="dialog" aria-modal="true">
    <div class="modal-card">

        <button class="modal-close" type="button">
            <i class="fa-solid fa-xmark"></i>
        </button>

        <span class="section-label">MIRËSEVJEN PËRSËRI</span>
        <h2>Kyçu në llogarinë tënde</h2>

        <form action="login.php" method="POST" id="loginForm">

            <label>Email
                <input type="email" name="email"
                       placeholder="emri@email.com" required>
            </label>

            <label>Fjalëkalimi
                <input type="password" name="password"
                       placeholder="Fjalëkalimi" required>
            </label>

            <p class="form-error" role="alert"></p>

            <button class="register-btn modal-submit" type="submit">
                Kyçu
            </button>

            <p class="modal-switch">
                Nuk ke llogari?
                <a href="register.php">Regjistrohu</a>
            </p>

        </form>
    </div>
</div>


<!-- REGJISTROHU -->
<div class="modal-backdrop" id="registerModal" role="dialog" aria-modal="true">
    <div class="modal-card">

        <button class="modal-close" type="button">
            <i class="fa-solid fa-xmark"></i>
        </button>

        <span class="section-label">LLOGARI E RE</span>
        <h2>Krijo llogarinë tënde</h2>

        <form action="register.php" method="POST" id="registerForm">

            <label>Emri dhe mbiemri
                <input type="text" name="name"
                       placeholder="Emri juaj" required minlength="3">
            </label>

            <label>Email
                <input type="email" name="email"
                       placeholder="emri@email.com" required>
            </label>

            <label>Fjalëkalimi
                <input type="password" name="password"
                       placeholder="Të paktën 6 karaktere" required minlength="6">
            </label>

            <label>Dua të regjistrohem si
                <select name="role" id="registerRole">
                    <option value="klient">Klient (kërkoj shërbime)</option>
                    <option value="ofrues">Ofrues (ofroj shërbime)</option>
                </select>
            </label>

            <p class="form-error" role="alert"></p>

            <button class="register-btn modal-submit" type="submit">
                Regjistrohu
            </button>

            <p class="modal-switch">
                Ke llogari?
                <a href="login.php">Kyçu</a>
            </p>

        </form>
    </div>
</div>


<!-- ELEMENTET TJERA -->
<button class="back-to-top" id="backToTop" type="button"
        aria-label="Kthehu lart">
    <i class="fa-solid fa-arrow-up"></i>
</button>

<div class="toast" id="toast" role="status" aria-live="polite"></div>

<div class="wishlist-backdrop" id="wishlistBackdrop" hidden></div>

<aside class="wishlist-panel" id="wishlistPanel">
    <div class="wishlist-header">
        <h2>Lista e dëshirave</h2>
        <button type="button" class="wishlist-close" id="wishlistClose">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>

    <div class="wishlist-items" id="wishlistItems"></div>
</aside>


<!-- JAVASCRIPT -->
<script src="script.js"></script>

</body>
</html>
