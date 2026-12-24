/* ==========================================================
   GjejShërbim - script.js
   ========================================================== */

const CONFIG = {
    CONTACT_ENDPOINT: "",
    LOGIN_ENDPOINT: "",
    REGISTER_ENDPOINT: "",
    ITEMS_PER_PAGE: 6
};

// Ikona dhe ngjyra të veçanta për secilën kategori të GjejShërbim.
// Emrat normalizohen më poshtë, prandaj funksionojnë edhe me/pa ë dhe ç.
const CATEGORY_STYLES = {
    "teknologji": { icon: "fa-laptop-code", color: "accent-blue" },
    "riparim kompjuteresh": { icon: "fa-laptop", color: "accent-blue" },
    "riparim i kompjuterave": { icon: "fa-laptop", color: "accent-blue" },
    "riparim i kompjuterëve": { icon: "fa-laptop", color: "accent-blue" },
    "elektricist": { icon: "fa-bolt", color: "accent-orange" },
    "pastrim": { icon: "fa-broom", color: "accent-green" },
    "pastrim i shtepive": { icon: "fa-broom", color: "accent-green" },
    "kopshtari": { icon: "fa-seedling", color: "accent-green" },
    "fotografi": { icon: "fa-camera", color: "accent-orange" },
    "fotograf": { icon: "fa-camera", color: "accent-orange" },
    "sallone bukurie": { icon: "fa-spa", color: "accent-pink" },
    "parukeri": { icon: "fa-scissors", color: "accent-pink" },
    "organizim eventesh": { icon: "fa-champagne-glasses", color: "accent-yellow" },
    "dyer dhe dritare": { icon: "fa-door-open", color: "accent-blue" },
    "hidraulik": { icon: "fa-faucet", color: "accent-green" },
    "hidraulike": { icon: "fa-faucet", color: "accent-green" },
    "fitnes dhe trajner personal": { icon: "fa-dumbbell", color: "accent-purple" },
    "fitnes": { icon: "fa-dumbbell", color: "accent-purple" },
    "autoshkolle": { icon: "fa-car", color: "accent-orange" },
    "dentist": { icon: "fa-tooth", color: "accent-green" },
    "veterinar": { icon: "fa-paw", color: "accent-yellow" },
    "mekanik": { icon: "fa-screwdriver-wrench", color: "accent-blue" },
    "sherbime te ndertimit": { icon: "fa-trowel-bricks", color: "accent-orange" }
};

function normalizeCategoryName(name) {
    return String(name || "").toLocaleLowerCase("sq-AL").normalize("NFD").replace(/[\u0300-\u036f]/g, "").trim();
}

function getCategoryStyle(name) {
    const normalizedName = normalizeCategoryName(name);
    return CATEGORY_STYLES[normalizedName] || { icon: "fa-briefcase", color: "accent-blue" };
}

let CATEGORIES = [];

// Shërbimet vijnë vetëm nga databaza (index.php -> window.DB_SERVICES).
let SERVICES = [];

// Shërbimet vijnë nga databaza (index.php -> window.DB_SERVICES);
// kategoritë krijohen vetëm nga shërbimet që ekzistojnë.
(function loadDatabaseServices() {
    const dbServices = Array.isArray(window.DB_SERVICES) ? window.DB_SERVICES : [];
    dbServices.forEach(item => {
        if (!CATEGORIES.some(category => category.name === item.category)) {
            const style = getCategoryStyle(item.category);
            CATEGORIES.push({ name: item.category, desc: "Shërbime nga ofrues të regjistruar", icon: style.icon, color: style.color });
        }
    });
    SERVICES = dbServices;
})();

const priceLabel = item => item.price > 0 ? `${item.price}€` : "Sipas marrëveshjes";

// Shkurtesa për përzgjedhjen e elementeve HTML.
const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];

const header = $("#header");
const menuToggle = $("#menuToggle");
const navLinks = $("#navLinks");
const toast = $("#toast");
const backToTop = $("#backToTop");
const searchForm = $("#serviceSearch");
const searchInput = $("#searchInput");
const locationInput = $("#locationInput");
const categoryGrid = $("#categoryGrid");
const filterWrap = $("#serviceFilters");
const serviceGrid = $("#serviceGrid");
const providerGrid = $("#providerGrid");
const resultsCount = $("#resultsCount");
const sortSelect = $("#sortSelect");
const emptyState = $("#emptyState");
const loadMoreBtn = $("#loadMoreBtn");
const wishlistToggle = $("#wishlistToggle");
const wishlistPanel = $("#wishlistPanel");
const wishlistBackdrop = $("#wishlistBackdrop");
const wishlistItems = $("#wishlistItems");
const wishlistCount = $("#wishlistCount");

function esc(value) {
    return String(value).replace(/[&<>"']/g, char => ({
        "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;"
    })[char]);
}

function normalizeText(value) {
    return String(value).normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
}

function initials(name) {
    return name.replace(/^Dr\.\s*/i, "").split(/\s+/).slice(0, 2).map(word => word[0] || "").join("").toUpperCase();
}

let toastTimer;
function showToast(message) {
    if (!toast) return;
    toast.textContent = message;
    toast.classList.add("show");
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove("show"), 3200);
}

// Ruajtje e sigurt e të preferuarave në shfletues.
const store = {
    get(key, fallback) {
        try {
            const value = localStorage.getItem(key);
            return value === null ? fallback : JSON.parse(value);
        } catch {
            return fallback;
        }
    },
    set(key, value) {
        try { localStorage.setItem(key, JSON.stringify(value)); } catch { /* localStorage mund të jetë i çaktivizuar */ }
    }
};

// Animacioni kur elementet shfaqen në ekran.
let revealObserver = null;
if ("IntersectionObserver" in window) {
    revealObserver = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add("visible");
                revealObserver.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12 });
}

function reveal(elements) {
    elements.forEach(element => {
        element.classList.add("reveal");
        if (revealObserver) revealObserver.observe(element);
        else element.classList.add("visible");
    });
}

// Menyja për telefona.
function setMenu(open) {
    if (!navLinks || !menuToggle) return;
    navLinks.classList.toggle("show", open);
    menuToggle.innerHTML = open
        ? '<i class="fa-solid fa-xmark"></i>'
        : '<i class="fa-solid fa-bars"></i>';
    menuToggle.setAttribute("aria-expanded", String(open));
    menuToggle.setAttribute("aria-label", open ? "Mbyll menunë" : "Hap menunë");
}

if (menuToggle && navLinks) {
    menuToggle.addEventListener("click", () => setMenu(!navLinks.classList.contains("show")));
    $$("#navLinks a").forEach(link => link.addEventListener("click", () => setMenu(false)));
}

function haversineKm(lat1, lng1, lat2, lng2) {
    const toRad = deg => deg * Math.PI / 180;
    const dLat = toRad(lat2 - lat1);
    const dLng = toRad(lng2 - lng1);
    const a = Math.sin(dLat / 2) ** 2 + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
    return 6371 * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
}

function cityFromCoords(lat, lng) {
    const places = (window.KOSOVO_PLACES || []).filter(place => !place.precise);
    let best = "Kosovë";
    let bestDist = Infinity;
    places.forEach(place => {
        const distance = haversineKm(lat, lng, place.lat, place.lng);
        if (distance < bestDist) {
            bestDist = distance;
            best = place.city || place.label;
        }
    });
    return best;
}

function formatDistance(km) {
    if (km == null || Number.isNaN(km)) return "";
    if (km < 1) return `${Math.max(1, Math.round(km * 1000))} m`;
    return `${km.toFixed(km < 10 ? 1 : 0)} km`;
}

const geoSession = {
    get() {
        try { return JSON.parse(sessionStorage.getItem("gjejGeo") || "null"); } catch { return null; }
    },
    set(value) {
        try { sessionStorage.setItem("gjejGeo", JSON.stringify(value)); } catch { /* */ }
    }
};

const savedGeo = geoSession.get();

// Gjendja aktuale e filtrave.
const state = {
    category: "all",
    query: "",
    location: "",
    sort: savedGeo?.status === "granted" ? "nearest" : "newest",
    visible: CONFIG.ITEMS_PER_PAGE,
    userGeo: savedGeo?.status === "granted" ? savedGeo : null,
    geoStatus: savedGeo?.status || "idle"
};

const locationBanner = $("#locationBanner");
const useMyLocationBtn = $("#useMyLocationBtn");
let geoPromptResolver = null;

if (sortSelect && state.sort === "nearest") sortSelect.value = "nearest";
if (state.geoStatus === "granted") useMyLocationBtn?.classList.add("active");

const savedFavorites = store.get("favorites", []);
let favorites = new Set(Array.isArray(savedFavorites) ? savedFavorites.map(Number) : []);

function renderWishlist() {
    const items = SERVICES.filter(item => favorites.has(item.id));
    if (wishlistCount) wishlistCount.textContent = String(items.length);
    if (wishlistItems) {
        wishlistItems.innerHTML = items.length ? items.map(item => `
            <article class="wishlist-item" data-id="${item.id}">
                ${item.img ? `<img src="${esc(item.img)}" alt="" loading="lazy">` : ""}
                <div class="wishlist-item-info"><span>${esc(item.category)}</span><h3>${esc(item.title)}</h3><p>${esc(item.location)} · ${esc(priceLabel(item))}</p></div>
                <button type="button" class="wishlist-remove" aria-label="Remove ${esc(item.title)} from wishlist"><i class="fa-solid fa-trash-can"></i></button>
            </article>
        `).join("") : '<div class="wishlist-empty"><i class="fa-regular fa-heart"></i><p>Ende nuk ka të preferuara.</p></div>';
    }
}

function setWishlistOpen(open) {
    if (!wishlistPanel || !wishlistToggle || !wishlistBackdrop) return;
    wishlistPanel.classList.toggle("open", open);
    wishlistPanel.setAttribute("aria-hidden", String(!open));
    wishlistPanel.inert = !open;
    wishlistBackdrop.hidden = !open;
    wishlistToggle.setAttribute("aria-expanded", String(open));
    document.body.classList.toggle("wishlist-open", open);
    if (open) $("#wishlistClose")?.focus();
    else wishlistToggle.focus();
}

wishlistToggle?.addEventListener("click", () => setWishlistOpen(true));
$("#wishlistClose")?.addEventListener("click", () => setWishlistOpen(false));
wishlistBackdrop?.addEventListener("click", () => setWishlistOpen(false));
document.addEventListener("keydown", event => {
    if (event.key === "Escape" && wishlistPanel?.classList.contains("open")) setWishlistOpen(false);
});
wishlistItems?.addEventListener("click", event => {
    const removeButton = event.target.closest(".wishlist-remove");
    if (!removeButton) return;
    const id = Number(removeButton.closest(".wishlist-item")?.dataset.id);
    favorites.delete(id);
    store.set("favorites", [...favorites]);
    renderWishlist();
    renderServices();
});

function withDistance(item) {
    if (!state.userGeo || item.lat == null || item.lng == null) {
        return Object.assign({}, item, { distanceKm: null });
    }
    return Object.assign({}, item, {
        distanceKm: haversineKm(state.userGeo.lat, state.userGeo.lng, Number(item.lat), Number(item.lng))
    });
}

function getFilteredServices() {
    const query = normalizeText(state.query.trim());
    const location = normalizeText(state.location.trim());

    const list = SERVICES.filter(item => {
        const matchesCategory = state.category === "all" || item.category === state.category;
        const searchableText = normalizeText(`${item.title} ${item.provider} ${item.category} ${item.location}`);
        const matchesQuery = !query || searchableText.includes(query);
        const matchesLocation = !location || normalizeText(item.location).includes(location);
        return matchesCategory && matchesQuery && matchesLocation;
    }).map(withDistance);

    if (state.sort === "nearest" && state.userGeo) {
        list.sort((a, b) => {
            if (a.distanceKm == null && b.distanceKm == null) return b.id - a.id;
            if (a.distanceKm == null) return 1;
            if (b.distanceKm == null) return -1;
            return a.distanceKm - b.distanceKm;
        });
    } else {
        switch (state.sort) {
            case "rating": list.sort((a, b) => b.rating - a.rating); break;
            case "price-asc": list.sort((a, b) => a.price - b.price); break;
            case "price-desc": list.sort((a, b) => b.price - a.price); break;
            default: list.sort((a, b) => b.id - a.id);
        }
    }
    return list;
}

function updateLocationBanner(list) {
    if (!locationBanner) return;
    if (!state.userGeo) {
        locationBanner.hidden = true;
        locationBanner.innerHTML = "";
        return;
    }
    const nearest = (list || []).find(item => item.distanceKm != null);
    const city = state.userGeo.city || "vendndodhjen tënde";
    let html = `<i class="fa-solid fa-location-crosshairs"></i> Jeni në <strong>${esc(city)}</strong>.`;
    if (nearest) {
        html += ` Shërbimi më i afërt: <strong>${esc(nearest.title)}</strong> (${esc(formatDistance(nearest.distanceKm))}).`;
    }
    html += ` <button type="button" class="location-banner-clear" id="clearGeoBtn">Hiq lokacionin</button>`;
    locationBanner.innerHTML = html;
    locationBanner.hidden = false;
}

function applyGrantedGeo(coords) {
    const city = cityFromCoords(coords.lat, coords.lng);
    state.userGeo = { lat: coords.lat, lng: coords.lng, city, status: "granted" };
    state.geoStatus = "granted";
    geoSession.set(state.userGeo);
    if (locationInput && !String(locationInput.value || "").trim()) {
        locationInput.value = city;
        state.location = city;
    }
    state.sort = "nearest";
    if (sortSelect) sortSelect.value = "nearest";
    useMyLocationBtn?.classList.add("active");
}

function applyDeniedGeo() {
    state.userGeo = null;
    state.geoStatus = "idle";
    geoSession.set(null);
    useMyLocationBtn?.classList.remove("active");
    if (state.sort === "nearest") {
        state.sort = "newest";
        if (sortSelect) sortSelect.value = "newest";
    }
}

function clearUserGeo() {
    state.userGeo = null;
    state.geoStatus = "idle";
    geoSession.set(null);
    useMyLocationBtn?.classList.remove("active");
    if (state.sort === "nearest") {
        state.sort = "newest";
        if (sortSelect) sortSelect.value = "newest";
    }
    applyFilters();
}

function requestBrowserGeo() {
    return new Promise((resolve, reject) => {
        if (!navigator.geolocation) {
            reject(new Error("unsupported"));
            return;
        }
        navigator.geolocation.getCurrentPosition(
            position => resolve({ lat: position.coords.latitude, lng: position.coords.longitude }),
            error => reject(error),
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 }
        );
    });
}

function hideGeoAsk() {
    const box = $("#geoAsk");
    if (box) box.hidden = true;
}

function showGeoError(message) {
    const box = $("#geoAsk");
    const error = $("#geoAskError");
    if (box) box.hidden = false;
    if (error) {
        error.hidden = false;
        error.textContent = message;
    }
}

function finishGeoPrompt(allowed) {
    const done = geoPromptResolver;
    geoPromptResolver = null;
    hideGeoAsk();
    if (typeof done === "function") done(allowed);
}

function openGeoPrompt() {
    return new Promise(resolve => {
        geoPromptResolver = resolve;
        const box = $("#geoAsk");
        const error = $("#geoAskError");
        if (error) {
            error.hidden = true;
            error.textContent = "";
        }
        if (box) {
            box.hidden = false;
            box.scrollIntoView({ behavior: "smooth", block: "center" });
        }
    });
}

function askLocationThen(onDone) {
    const finish = typeof onDone === "function" ? onDone : () => {};
    if (state.geoStatus === "granted" && state.userGeo) {
        finish();
        return;
    }
    if (!navigator.geolocation) {
        applyDeniedGeo();
        showGeoError("Ky shfletues nuk e jep lokacionin. Po tregohen të gjitha rezultatet.");
        finish();
        return;
    }
    openGeoPrompt().then(allowed => {
        if (!allowed) {
            applyDeniedGeo();
            finish();
            return;
        }
        requestBrowserGeo().then(coords => {
            applyGrantedGeo(coords);
            hideGeoAsk();
            showToast("Lokacioni u lejua. Po tregojmë shërbimin më të afërt.");
            finish();
        }).catch(() => {
            applyDeniedGeo();
            showGeoError("Shfletuesi nuk e dha lokacionin. Lejoje Location për Chrome, pastaj shtyp përsëri Kërko. Deri atëherë po i sheh të gjitha rezultatet.");
            applyFilters({ scroll: false });
        });
    });
}

function renderCategories() {
    if (!categoryGrid) return;
    if (CATEGORIES.length === 0) {
        categoryGrid.innerHTML = '<p style="grid-column:1/-1;color:#64748b">Kategoritë shfaqen sapo të publikohet një shërbim.</p>';
        return;
    }
    categoryGrid.innerHTML = CATEGORIES.map(category => `
        <div class="category-card" data-category="${esc(category.name)}" role="button" tabindex="0">
            <div class="category-icon ${category.color}"><i class="fa-solid ${category.icon}"></i></div>
            <h3>${esc(category.name)}</h3>
        </div>
    `).join("");
    reveal($$(".category-card", categoryGrid));
    setupCategoryToggle();
}

// Shfaq vetëm 6 kategori; butoni poshtë i hap ose i mbyll të tjerat.
function setupCategoryToggle() {
    const button = $("#toggleCategories");
    if (!button) return;
    const cards = $$(".category-card", categoryGrid);
    let expanded = false;
    const update = () => {
        cards.forEach((card, index) => card.style.display = expanded || index < 6 ? "" : "none");
        button.innerHTML = expanded
            ? 'Shiko më pak <i class="fa-solid fa-arrow-up"></i>'
            : 'Shiko të gjitha <i class="fa-solid fa-arrow-down"></i>';
    };
    button.hidden = cards.length <= 6;
    button.onclick = () => { expanded = !expanded; update(); };
    update();
}

function renderFilters() {
    if (!filterWrap) return;
    const buttons = [{ name: "all", label: "Të gjitha" }];

    // Butoni "Të gjitha" shfaqet vetëm kur është zgjedhur një kategori.
    filterWrap.style.display = state.category === "all" ? "none" : "";

    filterWrap.innerHTML = buttons.map(button => `
        <button type="button" class="filter-btn${button.name === state.category ? " active" : ""}"
            data-filter="${esc(button.name)}">${esc(button.label)}</button>
    `).join("");
}

function serviceCardHTML(item, { nearest = false } = {}) {
    const isFavorite = favorites.has(item.id);
    const ratingValue = Math.max(0, Math.min(5, Number(item.rating) || 0));
    const filledStars = Math.round(ratingValue);
    const ratingStars = Array.from({ length: 5 }, (_, index) =>
        `<i class="fa-${index < filledStars ? "solid" : "regular"} fa-star" aria-hidden="true"></i>`
    ).join("");
    const ratingLabel = ratingValue > 0
        ? `Vlerësimi mesatar: ${ratingValue.toFixed(1)} nga 5`
        : "Ende pa vlerësime";
    return `
        <article class="service-card${nearest ? " nearest" : ""}" data-id="${item.id}" role="button" tabindex="0">
            ${nearest ? '<span class="nearest-badge"><i class="fa-solid fa-location-arrow"></i> Më i afërti</span>' : ""}
            <button class="favorite-btn${isFavorite ? " active" : ""}" type="button"
                aria-pressed="${isFavorite}" aria-label="${isFavorite ? "Hiq nga të ruajturit" : "Ruaj shërbimin"}">
                <i class="fa-${isFavorite ? "solid" : "regular"} fa-heart"></i>
            </button>
            ${item.img ? `<img src="${esc(item.img)}" alt="${esc(item.title)}" width="600" height="215" loading="lazy">` : ""}
            <div class="service-info">
                <span class="service-category">${esc(item.category)}</span>
                <h3>${esc(item.title)}</h3>
                <div class="service-location"><i class="fa-solid fa-location-dot"></i> ${esc(item.location)}</div>
                ${item.distanceKm != null ? `<div class="service-location service-distance"><i class="fa-solid fa-route"></i> ${esc(formatDistance(item.distanceKm))} larg jush</div>` : ""}
                ${item.experience > 0 ? `<div class="service-location"><i class="fa-solid fa-award"></i> ${item.experience} ${item.experience === 1 ? "vit" : "vite"} përvojë</div>` : ""}
                ${item.availability ? `<div class="service-location"><i class="fa-solid fa-clock"></i> ${esc(item.availability)}</div>` : ""}
                <div class="service-bottom">
                    <span>${item.price > 0 ? `<strong>${item.price}€</strong>` : "<strong>Sipas marrëveshjes</strong>"}</span>
                    <span class="rating rating-stars" title="${ratingLabel}" aria-label="${ratingLabel}">${ratingStars}</span>
                </div>
            </div>
        </article>`;
}

function renderServices() {
    if (!serviceGrid || !emptyState || !loadMoreBtn || !resultsCount) return;
    const list = getFilteredServices();
    const shown = list.slice(0, state.visible);
    const nearestId = state.userGeo && list[0]?.distanceKm != null ? list[0].id : null;

    serviceGrid.innerHTML = shown.map(item => serviceCardHTML(item, { nearest: item.id === nearestId })).join("");
    updateLocationBanner(list);
    reveal($$(".service-card", serviceGrid));

    // Nëse një fotografi nuk ngarkohet, mos e lër ikonën e gabuar të fotos.
    $$(".service-card > img", serviceGrid).forEach(img => {
        img.addEventListener("error", () => img.remove(), { once: true });
    });

    // Butoni "Shfaq të gjitha" del vetëm kur ka kërkim ose filtër aktiv.
    const showAllBtn = $("#showAllBtn");
    if (showAllBtn) showAllBtn.hidden = !(state.query.trim() || state.location.trim() || state.category !== "all");

    emptyState.hidden = list.length > 0;
    serviceGrid.hidden = list.length === 0;
    loadMoreBtn.hidden = list.length <= state.visible;
    resultsCount.textContent = list.length
        ? `${list.length} ${list.length === 1 ? "shërbim u gjet" : "shërbime u gjetën"}`
        : "Asnjë rezultat";
}

function renderProviders() {
    if (!providerGrid) return;
    const topProviders = SERVICES.filter(item => item.rating > 0).sort((a, b) => b.rating - a.rating).slice(0, 3);
    const providerSection = providerGrid.closest("section");
    if (providerSection) providerSection.hidden = topProviders.length === 0;
    providerGrid.innerHTML = topProviders.map(provider => `
        <article class="provider-card">
            <span class="provider-badge"><i class="fa-solid fa-medal"></i> Top</span>
            <div class="provider-avatar" aria-hidden="true">${esc(initials(provider.provider))}</div>
            <h3>${esc(provider.provider)}</h3>
            <p>${esc(provider.category)} · ${esc(provider.location)}</p>
            <span class="rating"><i class="fa-solid fa-star"></i> ${provider.rating.toFixed(1)}</span>
          
        </article>
    `).join("");
    reveal($$(".provider-card", providerGrid));
}

function applyFilters({ scroll = false } = {}) {
    state.visible = CONFIG.ITEMS_PER_PAGE;
    if (filterWrap) filterWrap.style.display = state.category === "all" ? "none" : "";
    $$(".filter-btn", filterWrap || document).forEach(button => {
        button.classList.toggle("active", button.dataset.filter === state.category);
    });
    renderServices();
    if (scroll) $("#sherbimet")?.scrollIntoView({ behavior: "smooth", block: "start" });
}

function resetFilters() {
    state.category = "all";
    state.query = "";
    state.location = "";
    if (searchInput) searchInput.value = "";
    if (locationInput) locationInput.value = "";
    applyFilters();
}

// Kërkimi me tekst dhe qytet; pastaj pyet për lokacionin GPS.
if (searchForm) {
    searchForm.addEventListener("submit", event => {
        event.preventDefault();
        state.query = searchInput?.value || "";
        state.location = locationInput?.value || "";
        state.category = "all";
        askLocationThen(() => applyFilters({ scroll: true }));
    });
}

useMyLocationBtn?.addEventListener("click", () => {
    state.query = searchInput?.value || "";
    state.location = locationInput?.value || "";
    askLocationThen(() => applyFilters({ scroll: true }));
});

locationBanner?.addEventListener("click", event => {
    if (event.target.closest("#clearGeoBtn")) clearUserGeo();
});

$("#geoAllowBtn")?.addEventListener("click", () => finishGeoPrompt(true));
$("#geoDenyBtn")?.addEventListener("click", () => finishGeoPrompt(false));

// Filtrimi sipas butonave të kategorive.
if (filterWrap) {
    filterWrap.addEventListener("click", event => {
        const button = event.target.closest(".filter-btn");
        if (!button) return;
        state.category = button.dataset.filter;
        applyFilters();
    });
}

if (categoryGrid) {
    categoryGrid.addEventListener("click", event => {
        const card = event.target.closest(".category-card");
        if (!card) return;
        state.category = card.dataset.category;
        applyFilters({ scroll: true });
    });

    categoryGrid.addEventListener("keydown", event => {
        if (event.key !== "Enter" && event.key !== " ") return;
        const card = event.target.closest(".category-card");
        if (!card) return;
        event.preventDefault();
        state.category = card.dataset.category;
        applyFilters({ scroll: true });
    });
}

$$('[data-quick-search]').forEach(button => {
    button.addEventListener("click", () => {
        if (searchInput) searchInput.value = button.dataset.quickSearch;
        state.query = button.dataset.quickSearch;
        state.location = locationInput?.value || "";
        state.category = "all";
        askLocationThen(() => applyFilters({ scroll: true }));
    });
});

$$('[data-reset-filters]').forEach(element => element.addEventListener("click", resetFilters));
$("#clearFilters")?.addEventListener("click", resetFilters);
$("#showAllBtn")?.addEventListener("click", resetFilters);

if (sortSelect) {
    sortSelect.addEventListener("change", () => {
        state.sort = sortSelect.value;
        if (state.sort === "nearest" && !state.userGeo) {
            askLocationThen(() => renderServices());
            return;
        }
        renderServices();
    });
}

if (loadMoreBtn) {
    loadMoreBtn.addEventListener("click", () => {
        state.visible += CONFIG.ITEMS_PER_PAGE;
        renderServices();
    });
}

// Hap formularin e kontaktit me të dhënat e shërbimit të zgjedhur.
let selectedService = null;

function contactProvider(serviceId) {
    const item = SERVICES.find(service => service.id === Number(serviceId));
    if (!item) return;
    const contactService = $("#contactService");
    const contactSub = $("#contactSub");
    selectedService = item;
    const contactFormEl = $("#contactForm");
    if (contactFormEl && window.PROFILE) {
        if (!contactFormEl.name.value) contactFormEl.name.value = window.PROFILE.name || "";
        if (!contactFormEl.phone.value) contactFormEl.phone.value = window.PROFILE.phone || "";
    }
    if (contactService) contactService.value = `${item.title} (${item.provider}, ${item.location})`;
    const contactError = $("#contactForm .form-error");
    if (contactError) {
        contactError.textContent = window.IS_CLIENT
            ? ""
            : "Vetëm klientët e kyçur mund t'i dërgojnë mesazh ofruesit. Kyçu ose regjistrohu si klient.";
    }
    if (contactSub) contactSub.textContent = `${item.title} · ${item.provider}`;
    openModal("contactModal");
}

if (providerGrid) {
    providerGrid.addEventListener("click", event => {
        const button = event.target.closest("[data-contact]");
        if (button) contactProvider(button.dataset.contact);
    });
}

// Të preferuarit dhe butoni Kontakto në kartelat e shërbimeve.
if (serviceGrid) {
    serviceGrid.addEventListener("click", event => {
        const favoriteButton = event.target.closest(".favorite-btn");
        if (favoriteButton) {
            const card = favoriteButton.closest(".service-card");
            const id = Number(card?.dataset.id);
            if (!id) return;
            const active = !favorites.has(id);
            if (active) favorites.add(id);
            else favorites.delete(id);
            store.set("favorites", [...favorites]);
            favoriteButton.classList.toggle("active", active);
            favoriteButton.setAttribute("aria-pressed", String(active));
            favoriteButton.setAttribute("aria-label", active ? "Hiq nga të ruajturit" : "Ruaj shërbimin");
            favoriteButton.innerHTML = `<i class="fa-${active ? "solid" : "regular"} fa-heart"></i>`;
            renderWishlist();
            showToast(active ? "U shtua te të ruajturit" : "U hoq nga të ruajturit");
            return;
        }

        const contactButton = event.target.closest("[data-contact]");
        if (contactButton) {
            contactProvider(contactButton.dataset.contact);
            return;
        }

        // Klikimi kudo në kartelë hap dritaren e kontaktit për atë shërbim.
        const card = event.target.closest(".service-card");
        if (card) contactProvider(Number(card.dataset.id));
    });

    // Qasje me tastierë: Enter ose Space mbi kartelë.
    serviceGrid.addEventListener("keydown", event => {
        if (event.key !== "Enter" && event.key !== " ") return;
        const card = event.target.closest(".service-card");
        if (!card || event.target !== card) return;
        event.preventDefault();
        contactProvider(Number(card.dataset.id));
    });
}

// Menaxhimi i dritareve (modal).
let lastFocused = null;

function openModal(id) {
    const modal = document.getElementById(id);
    if (!modal) return;
    $$(".modal-backdrop.open").forEach(openModalElement => openModalElement.classList.remove("open"));
    lastFocused = document.activeElement;
    modal.classList.add("open");
    document.body.classList.add("modal-open");
    setMenu(false);
    const firstInput = $("input:not([type=hidden]), textarea, select, button", modal);
    if (firstInput) setTimeout(() => firstInput.focus(), 50);
}

function closeModals() {
    $$(".modal-backdrop.open").forEach(modal => modal.classList.remove("open"));
    document.body.classList.remove("modal-open");
    if (lastFocused && typeof lastFocused.focus === "function") lastFocused.focus();
}

document.addEventListener("click", event => {
    const opener = event.target.closest("[data-open-modal]");
    if (opener) {
        if (opener.dataset.role && $("#registerRole")) {
            $("#registerRole").value = opener.dataset.role;
        }
        if (opener.dataset.openModal === "contactModal") {
            if ($("#contactService")) $("#contactService").value = "";
            if ($("#contactSub")) $("#contactSub").textContent = "";
        }
        openModal(opener.dataset.openModal);
        return;
    }

    const switcher = event.target.closest("[data-switch-modal]");
    if (switcher) {
        openModal(switcher.dataset.switchModal);
        return;
    }

    if (event.target.closest(".modal-close") || event.target.classList.contains("modal-backdrop")) {
        closeModals();
    }
});

document.addEventListener("keydown", event => {
    const modal = $(".modal-backdrop.open");
    if (!modal) return;
    if (event.key === "Escape") {
        closeModals();
        return;
    }
    if (event.key === "Tab") {
        const focusable = $$("a[href], button:not([disabled]), input:not([type=hidden]), textarea, select", modal);
        if (!focusable.length) return;
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    }
});

// Validimi dhe dërgimi i formularëve.
function setupForm(formId, endpointGetter, options = {}) {
    const form = document.getElementById(formId);
    if (!form) return;
    const errorBox = $(".form-error", form);
    const submitButton = $("button[type=submit]", form);

    form.addEventListener("submit", async event => {
        event.preventDefault();
        if (errorBox) errorBox.textContent = "";

        const fields = $$("input:not([type=hidden]), textarea, select", form);
        fields.forEach(field => field.classList.remove("invalid"));
        const invalidField = fields.find(field => !field.checkValidity());
        if (invalidField) {
            invalidField.classList.add("invalid");
            if (errorBox) {
                errorBox.textContent = invalidField.validity.valueMissing
                    ? "Ju lutem plotësoni të gjitha fushat."
                    : "Kontrolloni të dhënat e futura (format ose gjatësi e pavlefshme).";
            }
            invalidField.focus();
            return;
        }

        const data = Object.fromEntries(new FormData(form).entries());
        // Fjalëkalimi nevojitet për kyçje/regjistrim; nuk hiqet nga këto dy forma.
        const endpoint = endpointGetter();
        if (!endpoint) {
            closeModals();
            form.reset();
            if (options.onDemo) options.onDemo();
            showToast(options.demoMessage || "hala nuk eshte lidh ");
            return;
        }

        if (submitButton) submitButton.disabled = true;
        try {
            const response = await fetch(endpoint, {
                method: "POST",
                headers: { "Content-Type": "application/json", "Accept": "application/json" },
                body: JSON.stringify(data)
            });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            closeModals();
            form.reset();
            showToast(options.success || "Veprimi u krye me sukses.");
            if (typeof options.onSuccess === "function") options.onSuccess(data);
        } catch (error) {
            if (errorBox) errorBox.textContent = "prvo prseri ";
            console.error(`Gabim në ${formId}:`, error);
        } finally {
            if (submitButton) submitButton.disabled = false;
        }
    });

    form.addEventListener("input", event => {
        if (event.target.matches("input, textarea, select")) event.target.classList.remove("invalid");
        if (errorBox) errorBox.textContent = "";
    });
}

// Dërgimi i mesazhit te ofruesi (vetëm klienti i kyçur).
(function () {
    const form = document.getElementById("contactForm");
    if (!form) return;
    const errorBox = $(".form-error", form);
    const button = $("button[type=submit]", form);
    const countWords = text => text.trim().split(/\s+/).filter(Boolean).length;

    form.addEventListener("submit", async event => {
        event.preventDefault();
        errorBox.textContent = "";

        if (!window.IS_CLIENT) {
            errorBox.textContent = "Vetëm klientët e kyçur mund t'i dërgojnë mesazh ofruesit. Kyçu ose regjistrohu si klient.";
            return;
        }
        if (!selectedService) {
            errorBox.textContent = "Zgjidh një shërbim nga lista.";
            return;
        }
        if (!form.checkValidity()) {
            errorBox.textContent = "Plotësoni të gjitha fushat saktë (mesazhi të paktën 10 shkronja).";
            return;
        }
        if (countWords(form.message.value) > 100) {
            errorBox.textContent = "Mesazhi mund të ketë më së shumti 100 fjalë.";
            return;
        }

        const body = new FormData();
        body.append("to", "ofrues");
        body.append("message", form.message.value);
        body.append("sender_name", form.name.value);
        body.append("sender_phone", form.phone.value);
        body.append("service_title", selectedService.title);
        body.append("provider_name", selectedService.provider);
        if (selectedService.providerId) body.append("provider_id", selectedService.providerId);

        button.disabled = true;
        try {
            const response = await fetch("send-message.php", { method: "POST", body, credentials: "same-origin" });
            const result = await response.json();
            if (!result.ok) {
                errorBox.textContent = result.message;
                return;
            }
            closeModals();
            form.reset();
            showToast("Mesazhi u dërgua. Vazhdoje bisedën te \"Mesazhet\" lart.");
        } catch (error) {
            errorBox.textContent = "Mesazhi nuk u dërgua. Provoni përsëri.";
            console.error(error);
        } finally {
            button.disabled = false;
        }
    });
})();

setupForm("loginForm", () => CONFIG.LOGIN_ENDPOINT, {
    success: "U kyçet me sukses",
    demoMessage: ""
});

setupForm("registerForm", () => CONFIG.REGISTER_ENDPOINT, {
    success: "Llogaria u krijua me sukses",
    demoMessage: ""
});


// Formulari i kontaktit me administratorin (vetëm për klientin e kyçur).
(function () {
    const form = document.getElementById("adminContactForm");
    if (!form) return;
    const textarea = $("textarea", form);
    const counter = $("#adminWordCount");
    const errorBox = $("#adminContactError");
    const button = $("button[type=submit]", form);
    const countWords = text => text.trim().split(/\s+/).filter(Boolean).length;

    textarea.addEventListener("input", () => {
        const words = countWords(textarea.value);
        counter.textContent = words;
        counter.parentElement.classList.toggle("over", words > 100);
    });

    form.addEventListener("submit", async event => {
        event.preventDefault();
        errorBox.textContent = "";
        const text = textarea.value.trim();
        if (!text) {
            errorBox.textContent = "Shkruani mesazhin.";
            return;
        }
        if (countWords(text) > 100) {
            errorBox.textContent = "Mesazhi mund të ketë më së shumti 100 fjalë.";
            return;
        }
        button.disabled = true;
        try {
            const response = await fetch("send-message.php", {
                method: "POST",
                body: new FormData(form),
                credentials: "same-origin"
            });
            const result = await response.json();
            if (!result.ok) {
                errorBox.textContent = result.message;
                return;
            }
            form.reset();
            counter.textContent = "0";
            showToast("Mesazhi u dërgua te administratori");
        } catch (error) {
            errorBox.textContent = "Mesazhi nuk u dërgua. Provoni përsëri.";
            console.error(error);
        } finally {
            button.disabled = false;
        }
    });
})();

// Header, butoni për t'u kthyer lart dhe lidhja aktive në navigim.
const sectionElements = $$("section[id], footer[id]");
let scrollTicking = false;

function onScroll() {
    const y = window.scrollY;
    if (header) header.classList.toggle("scrolled", y > 10);
    if (backToTop) backToTop.classList.toggle("show", y > 700);

    let current = sectionElements[0] ? sectionElements[0].id : "";
    sectionElements.forEach(section => {
        if (y >= section.offsetTop - 140) current = section.id;
    });
    if (window.innerHeight + y >= document.body.offsetHeight - 4) current = "kontakti";

    $$("#navLinks > a").forEach(link => {
        link.classList.toggle("active", link.getAttribute("href") === `#${current}`);
    });
    scrollTicking = false;
}

window.addEventListener("scroll", () => {
    if (!scrollTicking) {
        requestAnimationFrame(onScroll);
        scrollTicking = true;
    }
}, { passive: true });

if (backToTop) {
    backToTop.addEventListener("click", () => window.scrollTo({ top: 0, behavior: "smooth" }));
}

// Inicializimi i faqes.
reveal($$(".step-card, .provider-content"));
renderCategories();
renderFilters();
renderServices();
renderProviders();
renderWishlist();
onScroll();
