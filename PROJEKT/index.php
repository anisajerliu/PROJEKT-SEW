<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$isLoggedIn = isset($_SESSION["user_id"]);
$userRole   = $_SESSION["role"] ?? "";
$isClient   = $isLoggedIn && $userRole === "klient";
$userName   = $_SESSION["user_name"] ?? "Profili";
$clientProfile = ["name" => "", "phone" => ""];
$profileUrl = $userRole === "admin" ? "admin/dashboard.php"
            : ($userRole === "ofrues" ? "ofrues/profili.php" : "profili.php");

// Shërbimet e aprovuara nga databaza (të ofruesve realë)
require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/locations.php";
$dbServices = [];
$pendingReviews = [];

if ($isClient) {
    try {
        $pst = $pdo->prepare("SELECT name, phone FROM users WHERE id = ?");
        $pst->execute([(int) $_SESSION["user_id"]]);
        $found = $pst->fetch(PDO::FETCH_ASSOC);
        if ($found) {
            $clientProfile = ["name" => (string) $found["name"], "phone" => (string) $found["phone"]];
        }
    } catch (PDOException $e) {
    }
}

if ($isClient) {
    try {
        $reviewStmt = $pdo->prepare("SELECT id, service_title, service_date, service_time, price FROM service_offers WHERE client_id = ? AND status = 'Perfunduar' AND review_state = 'pending' ORDER BY updated_at ASC");
        $reviewStmt->execute([(int) $_SESSION["user_id"]]);
        $pendingReviews = $reviewStmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) { $pendingReviews = []; }
}

try {
    $rows = $pdo->query("
        SELECT services.id, services.name, services.image, services.price,
               services.location AS service_location, services.availability, services.experience,
               services.latitude, services.longitude,
               categories.name AS category,
               users.id AS provider_id, users.name AS provider, users.location, COALESCE(rv.avg_rating, 0) AS avg_rating
        FROM services
        INNER JOIN users ON services.user_id = users.id AND users.role = 'ofrues'
        LEFT JOIN categories ON services.category_id = categories.id
        LEFT JOIN (SELECT provider_id, AVG(stars) AS avg_rating FROM service_offer_reviews GROUP BY provider_id) rv ON rv.provider_id = users.id
        WHERE services.status = 'Aprovuar'
        ORDER BY services.created_at DESC
    ")->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $row) {
        $place = $row["service_location"] ?: ($row["location"] ?: "Kosovë");
        $lat = isset($row["latitude"]) && $row["latitude"] !== null ? (float) $row["latitude"] : null;
        $lng = isset($row["longitude"]) && $row["longitude"] !== null ? (float) $row["longitude"] : null;
        if ($lat === null || $lng === null) {
            [$lat, $lng] = gjej_geocode_location($place, (int) $row["id"]);
        }
        $dbServices[] = [
            "id"         => 1000 + (int) $row["id"],
            "category"   => $row["category"] ?: "Të tjera",
            "title"      => $row["name"],
            "provider"   => $row["provider"],
            "providerId" => (int) $row["provider_id"],
            "location"   => $place,
            "lat"        => $lat,
            "lng"        => $lng,
            "availability" => $row["availability"] ?: "",
            "experience" => (int) ($row["experience"] ?? 0),
            "price"      => (float) ($row["price"] ?? 0),
            "rating"     => (float) ($row["avg_rating"] ?? 0),
            "img"        => $row["image"] ?: ""
        ];
    }
} catch (PDOException $e) {
    $dbServices = [];
    error_log("Gabim gjatë ngarkimit të shërbimeve: " . $e->getMessage());
}
?>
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

<style>
.review-bell{position:relative;display:inline-flex;align-items:center;justify-content:center;width:42px;height:42px;border-radius:50%;color:#f97316;background:#fff7ed;text-decoration:none;font-size:19px;margin:0 8px}
.review-bell span{position:absolute;top:-3px;right:-3px;background:#dc2626;color:#fff;border-radius:50%;min-width:19px;height:19px;font-size:11px;display:flex;align-items:center;justify-content:center;font-weight:700}
.review-notifications{padding:18px 0 4px;background:#fffaf5}
.review-notification{display:flex;gap:16px;align-items:flex-start;padding:20px;margin:0 0 14px;border:1px solid #fed7aa;border-left:5px solid #f97316;border-radius:14px;background:#fff7ed;box-shadow:0 5px 18px rgba(15,23,42,.06)}
.review-notification-icon{width:42px;height:42px;flex:0 0 42px;border-radius:50%;display:grid;place-items:center;background:#ffedd5;color:#ea580c;font-size:18px}
.review-notification-content{flex:1;min-width:0}
.review-notification-content>strong{font-size:17px;color:#7c2d12}
.review-notification-content p{margin:6px 0 12px;color:#44403c}
.review-notification-form{display:flex;flex-wrap:wrap;align-items:center;gap:9px}
.review-notification-form label{font-weight:600}
.review-notification-form select,.review-notification-form input{min-height:40px;padding:8px 10px;border:1px solid #fdba74;border-radius:8px;background:white;max-width:100%}
.review-submit,.review-later{min-height:40px;padding:9px 15px;border:0;border-radius:8px;cursor:pointer;font-weight:700}
.review-submit{background:#f97316;color:white}.review-later{background:#fff;color:#7c2d12;border:1px solid #fdba74}
@media(max-width:650px){.review-notification{padding:14px}.review-notification-form{align-items:stretch;flex-direction:column}.review-notification-form select,.review-notification-form input,.review-submit,.review-later{width:100%}}
</style>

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

            <div class="nav-mobile-actions">
                <?php if ($isLoggedIn): ?>
                    <?php if ($isClient || $userRole === "ofrues"): ?>
                        <a href="chat.php" class="login-btn nav-icon-only" aria-label="Mesazhet" title="Mesazhet"><i class="fa-regular fa-comments" aria-hidden="true"></i></a>
                    <?php endif; ?>
                    <a href="<?= $profileUrl ?>" class="login-btn nav-icon-only" aria-label="Profili" title="Profili"><i class="fa-regular fa-user" aria-hidden="true"></i></a>
                    <a href="logout.php" class="register-btn">Çkyçu</a>
                <?php else: ?>
                    <a href="login.php" class="login-btn">Kyçu</a>
                    <a href="register.php" class="register-btn">Regjistrohu</a>
                <?php endif; ?>
            </div>
        </nav>

        <div class="nav-buttons">
            <button type="button" class="wishlist-toggle" id="wishlistToggle"
                    aria-label="Lista e dëshirave">
                <i class="fa-regular fa-heart"></i>
            </button>
            <?php if ($isClient && !empty($pendingReviews)): ?>
                <a href="#main" class="review-bell" aria-label="Njoftime për vlerësim" title="Ke shërbime për të vlerësuar">
                    <i class="fa-regular fa-bell"></i><span><?= count($pendingReviews) ?></span>
                </a>
            <?php endif; ?>

            <?php if ($isLoggedIn): ?>
                <?php if ($isClient || $userRole === "ofrues"): ?>
                    <a href="chat.php" class="login-btn nav-icon-only" aria-label="Mesazhet" title="Mesazhet"><i class="fa-regular fa-comments" aria-hidden="true"></i></a>
                <?php endif; ?>
                <a href="<?= $profileUrl ?>" class="login-btn nav-icon-only" aria-label="Profili" title="Profili"><i class="fa-regular fa-user" aria-hidden="true"></i></a>
                <a href="logout.php" class="register-btn">Çkyçu</a>
            <?php else: ?>
                <a href="login.php" class="login-btn">Kyçu</a>
                <a href="register.php" class="register-btn">Regjistrohu</a>
            <?php endif; ?>
        </div>

        <button class="menu-toggle" id="menuToggle" type="button"
                aria-label="Hap menunë">
            <i class="fa-solid fa-bars"></i>
        </button>

    </div>
</header>


<main id="main">

<?php if ($isClient && !empty($pendingReviews)): ?>
<section class="review-notifications" aria-label="Njoftimet për vlerësim">
  <div class="container">
    <?php foreach ($pendingReviews as $review): ?>
      <article class="review-notification">
        <div class="review-notification-icon"><i class="fa-solid fa-bell"></i></div>
        <div class="review-notification-content">
          <strong>Shërbimi juaj është përfunduar!</strong>
          <p>Ofruesi e ka përfunduar shërbimin <b><?= htmlspecialchars($review["service_title"], ENT_QUOTES, "UTF-8") ?></b>.
          Si ishte përvoja juaj?</p>
          <form action="review-offer.php" method="POST" class="review-notification-form">
            <input type="hidden" name="offer_id" value="<?= (int)$review["id"] ?>">
            <label for="stars-<?= (int)$review["id"] ?>">Vlerësimi juaj</label>
            <select id="stars-<?= (int)$review["id"] ?>" name="stars" required>
              <option value="">Zgjidh yjet</option>
              <option value="5">★★★★★ – Shkëlqyeshëm</option>
              <option value="4">★★★★☆ – Shumë mirë</option>
              <option value="3">★★★☆☆ – Mirë</option>
              <option value="2">★★☆☆☆ – Dobët</option>
              <option value="1">★☆☆☆☆ – Shumë dobët</option>
            </select>
            <input type="text" name="comment" maxlength="1000" placeholder="Koment (opsional)">
            <button type="submit" class="review-submit">Dërgo vlerësimin</button>
            <button type="submit" name="skip" value="1" class="review-later">Më vonë / Anashkalo</button>
          </form>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>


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
                        <button type="button" class="geo-locate-btn" id="useMyLocationBtn"
                                title="Përdor lokacionin tim" aria-label="Përdor lokacionin tim">
                            <i class="fa-solid fa-crosshairs"></i>
                        </button>
                    </div>

                    <button class="search-btn" type="submit" id="searchBtn">
                        Kërko <i class="fa-solid fa-arrow-right"></i>
                    </button>

                </form>

                <div class="geo-ask" id="geoAsk" hidden>
                    <strong>Të lejohet lokacioni?</strong>
                    <p>Nëse e lejon, të tregojmë ku je dhe shërbimin më të afërt nga kjo faqe. Nëse jo, i sheh të gjitha rezultatet e kërkimit, si zakonisht.</p>
                    <div class="geo-ask-actions">
                        <button type="button" class="register-btn" id="geoAllowBtn">
                            <i class="fa-solid fa-location-dot"></i> Lejo lokacionin
                        </button>
                        <button type="button" class="login-btn" id="geoDenyBtn">Jo, trego të gjitha</button>
                    </div>
                    <p class="geo-ask-error" id="geoAskError" hidden></p>
                </div>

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
            </div>

            <div class="category-grid" id="categoryGrid"></div>

            <div style="text-align:center;margin-top:28px">
                <button type="button" class="view-all" id="toggleCategories" style="background:none;border:0;cursor:pointer;font:inherit;font-weight:700">
                    Shiko të gjitha <i class="fa-solid fa-arrow-down"></i>
                </button>
            </div>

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

            <div class="location-banner" id="locationBanner" hidden></div>

            <div class="results-bar">
                <div class="results-left">
                    <p class="results-count" id="resultsCount"></p>
                    <button type="button" class="show-all-btn" id="showAllBtn" hidden>
                        <i class="fa-solid fa-rotate-left"></i> Shfaq të gjitha
                    </button>
                </div>

                <label class="sort-box">
                    <span>Rendit sipas:</span>
                    <select id="sortSelect">
                        <option value="newest">Më të rejat</option>
                        <option value="nearest">Më i afërti</option>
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

    <!-- KONTAKTI ME ADMININ -->
    <section class="contact-section" id="kontakti">
        <div class="container contact-wrap">

            <div class="contact-intro">
                <span class="section-label">KONTAKTI</span>
                <h2>Na shkruani</h2>
                <p>Keni pyetje ose nevojë për ndihmë? Dërgojini mesazh administratorit të platformës.</p>
            </div>

            <div class="contact-box">
            <?php if ($isClient): ?>
                <form id="adminContactForm" novalidate>
                    <input type="hidden" name="to" value="admin">

                    <label>Mesazhi (maksimumi 100 fjalë)
                        <textarea name="message" rows="5" required
                                  placeholder="Shkruani mesazhin tuaj për administratorin..."></textarea>
                    </label>

                    <p class="contact-counter"><span id="adminWordCount">0</span> / 100 fjalë</p>
                    <p class="form-error" id="adminContactError" role="alert"></p>

                    <button class="register-btn modal-submit" type="submit">
                        Dërgo mesazhin <i class="fa-solid fa-paper-plane"></i>
                    </button>
                </form>
            <?php elseif ($isLoggedIn): ?>
                <div class="contact-locked">
                    <i class="fa-solid fa-lock"></i>
                    <h3>Vetëm për klientët</h3>
                    <p>Ky formular është i hapur vetëm për llogaritë e klientëve.</p>
                </div>
            <?php else: ?>
                <div class="contact-locked">
                    <i class="fa-solid fa-lock"></i>
                    <h3>Duhet të kyçeni</h3>
                    <p>Vetëm klientët e kyçur mund t'i dërgojnë mesazh administratorit.</p>
                    <div class="contact-locked-actions">
                        <a href="login.php" class="login-btn">Kyçu</a>
                        <a href="register.php" class="register-btn">Regjistrohu</a>
                    </div>
                </div>
            <?php endif; ?>
            </div>

        </div>
    </section>

</main>


<?php if ($isClient && !empty($pendingReviews)): ?>
<div class="modal-backdrop review-backdrop" id="serviceReviewModal" role="dialog" aria-modal="true" style="display:flex;z-index:9999">
  <div class="modal-card review-card">
    <span class="section-label">SHËRBIM I PËRFUNDUAR</span>
    <h2>Si ishte përvoja jote?</h2>
    <p class="modal-sub">Ofruesi e ka shënuar këtë shërbim si të përfunduar. Vlerësimi yt është opsional.</p>
    <p><strong><?= htmlspecialchars($pendingReviews[0]['service_title'], ENT_QUOTES, 'UTF-8') ?></strong></p>
    <form method="post" action="review-offer.php" id="serviceReviewForm">
      <input type="hidden" name="offer_id" value="<?= (int)$pendingReviews[0]['id'] ?>">
      <div class="review-stars" role="radiogroup" aria-label="Vlerësimi me yje">
        <?php for ($star=5; $star>=1; $star--): ?>
          <input type="radio" id="review-star-<?= $star ?>" name="stars" value="<?= $star ?>" required>
          <label for="review-star-<?= $star ?>" title="<?= $star ?> yje">★</label>
        <?php endfor; ?>
      </div>
      <label>Komenti (opsional)<textarea name="comment" rows="3" maxlength="1000" placeholder="Shkruaj përvojën tënde..."></textarea></label>
      <button class="register-btn modal-submit" type="submit">Dërgo vlerësimin</button>
    </form>
    <form method="post" action="review-offer.php" style="margin-top:10px">
      <input type="hidden" name="offer_id" value="<?= (int)$pendingReviews[0]['id'] ?>">
      <input type="hidden" name="skip" value="1">
      <button type="submit" class="outline-btn" style="width:100%">Anashkalo për momentin</button>
    </form>
  </div>
</div>
<style>
.review-card{text-align:center}.review-card .modal-sub{color:#64748b}.review-stars{display:flex;flex-direction:row-reverse;justify-content:center;gap:7px;margin:18px 0}.review-stars input{position:absolute;opacity:0}.review-stars label{font-size:2.3rem;color:#cbd5e1;cursor:pointer;line-height:1}.review-stars label:hover,.review-stars label:hover~label,.review-stars input:checked~label{color:#e5a526}.review-card textarea{width:100%;margin:8px 0 14px;padding:12px;border:1px solid #ddd;border-radius:10px;font:inherit}
</style>
<?php endif; ?>


<!-- FOOTER -->
<footer class="footer" id="footer">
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
<script>
    window.DB_SERVICES = <?= json_encode($dbServices, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?: "[]" ?>;
    window.PROFILE = <?= json_encode($clientProfile, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?: "{}" ?>;
    window.IS_CLIENT = <?= $isClient ? "true" : "false" ?>;
    window.IS_LOGGED_IN = <?= $isLoggedIn ? "true" : "false" ?>;
    window.KOSOVO_PLACES = <?= json_encode(array_map(static function ($p) {
        return ["label" => $p["label"], "city" => $p["city"], "lat" => $p["lat"], "lng" => $p["lng"], "precise" => !empty($p["precise"])];
    }, gjej_kosovo_places()), JSON_UNESCAPED_UNICODE) ?: "[]" ?>;
</script>
<script src="script.js?v=shfaq1"></script>

</body>
</html>
