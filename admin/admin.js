
document.addEventListener("DOMContentLoaded", function () {

    const main = document.querySelector(".main-content");
    const sidebar = document.getElementById("sidebar");
    const menuToggle = document.getElementById("menuToggle");

    // Të dhënat fillestare DEMO
    const initialData = {
        users: [
    { id: 1, name: "Anisa Jerliu", email: "anisa@gmail.com", role: "Klient", status: "Aktiv" },
    { id: 2, name: "Dineta Sylejmani", email: "dineta@gmail.com", role: "Ofrues", status: "Aktiv" },
    { id: 3, name: "Erona Jerliu", email: "erona@gmail.com", role: "Klient", status: "Aktiv" },
    { id: 4, name: "Liza Hasani", email: "liza@gmail.com", role: "Ofrues", status: "Aktiv" },
    { id: 5, name: "Erma Ramizi", email: "erma@gmail.com", role: "Klient", status: "Aktiv" },
    { id: 6, name: "Lejla Ahmeti", email: "lejla@gmail.com", role: "Ofrues", status: "Aktiv" }
],

        
       services: [
    { id: 1, name: "Riparim kompjuterësh", provider: "Anisa Jerliu", category: "Teknologji", status: "Në pritje" },
    { id: 2, name: "Instalime elektrike", provider: "Liza Hasani", category: "Elektricist", status: "Aprovuar" },
    { id: 3, name: "Pastrim shtëpie", provider: "Lejla Ahmeti", category: "Pastrim", status: "Në pritje" },
    { id: 4, name: "Kujdes për kopshtin", provider: "Dineta Sylejmani", category: "Kopshtari", status: "Aprovuar" }
],
        categories: [
            { id: 1, name: "Teknologji", icon: "fa-laptop" },
            { id: 2, name: "Elektricist", icon: "fa-bolt" },
            { id: 3, name: "Pastrim", icon: "fa-broom" },
            { id: 4, name: "Kopshtari", icon: "fa-leaf" },
            { id: 5, name: "Hidraulik", icon: "fa-wrench" }
        ],
        notifications: [
            { id: 1, title: "Shërbim i ri", message: "Dineta Sylejmani shtoi një shërbim të ri.", read: false },
            { id: 2, title: "Përdorues i ri", message: "Anisa Jerliu u regjistrua në platformë.", read: false },
            { id: 3, title: "Mesazh i ri", message: "Ke pranuar një mesazh të ri.", read: false }
        ],
        messages: [
            { id: 1, name: "Anisa Anisa", email: "anisa@gmail.com", message: "Përshëndetje, kam një pyetje për platformën.", status: "I palexuar" },
            { id: 2, name: "Dineta Dineta", email: "dineta@gmail.com", message: "Si mund ta ndryshoj shërbimin tim?", status: "Lexuar" }
        ],
        history: [
            { action: "U krijua paneli ", date: new Date().toLocaleString("sq-AL") }
        ],
        profile: {
            name: "Administratori",
            email: "admin@gjejshërbim.com"
        }
    };

    function loadData(key) {
        const saved = localStorage.getItem("gjej_" + key);

        if (saved) {
            return JSON.parse(saved);
        }

        localStorage.setItem("gjej_" + key, JSON.stringify(initialData[key]));
        return initialData[key];
    }

    let data = {
        users: loadData("users"),
        services: loadData("services"),
        categories: loadData("categories"),
        notifications: loadData("notifications"),
        messages: loadData("messages"),
        history: loadData("history"),
        profile: JSON.parse(localStorage.getItem("gjej_profile")) || initialData.profile
    };

    function save(key) {
        localStorage.setItem("gjej_" + key, JSON.stringify(data[key]));
    }

    function escapeHTML(value) {
        return String(value).replace(/[&<>"']/g, function (char) {
            return {
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#039;"
            }[char];
        });
    }

    function record(action) {
        data.history.unshift({
            action: action,
            date: new Date().toLocaleString("sq-AL")
        });

        save("history");
    }

    function notify(message) {
        alert(message);
    }

    function statusClass(status) {
        if (status === "Aktiv" || status === "Aprovuar" || status === "Lexuar") return "approved";
        if (status === "Në pritje" || status === "I palexuar") return "pending";
        if (status === "Bllokuar" || status === "Refuzuar") return "rejected";
        return "new";
    }

    function tablePage(title, description, headers, rows, addButton = "") {
        return `
            <div class="page-heading">
                <div>
                    <h1>${title}</h1>
                    <p>${description}</p>
                </div>
                ${addButton}
            </div>
            <div class="panel-card">
                <div class="table-tools">
                    <input type="search" id="tableSearch" placeholder="Kërko...">
                    
                </div>
                <div class="table-wrapper">
                    <table>
                        <thead><tr>${headers.map(h => `<th>${h}</th>`).join("")}</tr></thead>
                        <tbody id="tableBody">${rows}</tbody>
                    </table>
                </div>
                <p class="empty-message" id="emptyMessage" hidden>Nuk u gjet asnjë rezultat.</p>
            </div>
        `;
    }

    function renderDashboard() {
        main.innerHTML = `
            <header class="topbar">
                <div class="topbar-left">
                    <button class="menu-toggle" id="menuToggle"><i class="fa-solid fa-bars"></i></button>
                    <div><h2>Paneli kryesor</h2><p>Mirë se erdhe në GjejShërbim!</p></div>
                </div>
                <div class="topbar-right">
                    <span class="today-date">${new Date().toLocaleDateString("sq-AL")}</span>
                    <button class="action-button" data-page="njoftimet"><i class="fa-regular fa-bell"></i></button>
                </div>
            </header>

            <section class="welcome-card">
                <div>
                    <span class="welcome-label">PANELI ADMINISTRATIV</span>
                    <h1>Përshëndetje, ${escapeHTML(data.profile.name)}!</h1>
                    <p>Menaxho platformën dhe aktivitetet e GjejShërbim.</p>
                </div>
                <div class="welcome-icon"><i class="fa-solid fa-user-shield"></i></div>
            </section>

            <section class="stats-grid">
                ${statCard("fa-users", "Gjithsej përdorues", data.users.length, "orange")}
                ${statCard("fa-user", "Klientë", data.users.filter(u => u.role === "Klient").length, "blue")}
                ${statCard("fa-user-tie", "Ofrues", data.users.filter(u => u.role === "Ofrues").length, "purple")}
                ${statCard("fa-briefcase", "Shërbime", data.services.length, "green")}
                ${statCard("fa-clock", "Në pritje", data.services.filter(s => s.status === "Në pritje").length, "yellow")}
                ${statCard("fa-layer-group", "Kategori", data.categories.length, "pink")}
            </section>

            <section class="content-grid">
                <div class="panel-card">
                    <div class="panel-heading"><div><h3>Aktiviteti i platformës</h3><p>Shërbimet sipas statusit</p></div><span class="demo-badge">DEMO</span></div>
                    <div class="simple-bars">
                        <div><span>Të aprovuara</span><div class="progress"><i style="width:${percentage(data.services.filter(s => s.status === "Aprovuar").length)}%"></i></div></div>
                        <div><span>Në pritje</span><div class="progress"><i style="width:${percentage(data.services.filter(s => s.status === "Në pritje").length)}%"></i></div></div>
                        <div><span>Të refuzuara</span><div class="progress"><i style="width:${percentage(data.services.filter(s => s.status === "Refuzuar").length)}%"></i></div></div>
                    </div>
                </div>
                <div class="panel-card">
                    <div class="panel-heading"><div><h3>Njoftimet e fundit</h3><p>Aktivitetet e fundit</p></div><button class="text-button" data-page="njoftimet">Shiko të gjitha</button></div>
                    ${data.notifications.slice(0, 3).map(n => `<div class="notification-item"><div class="notice-icon orange"><i class="fa-solid fa-bell"></i></div><div><strong>${escapeHTML(n.title)}</strong><p>${escapeHTML(n.message)}</p><small>${n.read ? "Lexuar" : "E palexuar"}</small></div></div>`).join("")}
                </div>
            </section>

            <div class="panel-card">
                <div class="panel-heading"><div><h3>Aktivitetet e fundit</h3><p>Historiku i veprimeve</p></div><button class="text-button" data-page="historiku">Shiko historikun</button></div>
                ${data.history.slice(0, 5).map(h => `<div class="history-row"><span>${escapeHTML(h.action)}</span><small>${escapeHTML(h.date)}</small></div>`).join("")}
            </div>
        `;
    }

    function statCard(icon, title, value, color) {
        return `<div class="stat-card"><div class="stat-icon ${color}"><i class="fa-solid ${icon}"></i></div><p>${title}</p><h2>${value}</h2><small>Statistikë demonstrimi</small></div>`;
    }

    function percentage(value) {
        if (data.services.length === 0) return 0;
        return Math.round(value / data.services.length * 100);
    }

    function renderUsers() {
        const rows = data.users.map(u => `
            <tr>
                <td>${escapeHTML(u.name)}</td>
                <td>${escapeHTML(u.email)}</td>
                <td>${escapeHTML(u.role)}</td>
                <td><span class="status ${statusClass(u.status)}">${escapeHTML(u.status)}</span></td>
                <td class="actions">
                    <button class="small-action edit" data-action="edit-user" data-id="${u.id}" title="Ndrysho"><i class="fa-solid fa-pen"></i></button>
                    <button class="small-action" data-action="toggle-user" data-id="${u.id}" title="Blloko/Aktivizo"><i class="fa-solid fa-lock"></i></button>
                    <button class="small-action delete" data-action="delete-user" data-id="${u.id}" title="Fshij"><i class="fa-solid fa-trash"></i></button>
                </td>
            </tr>`).join("");

        main.innerHTML = tablePage("Menaxhimi i përdoruesve", "Shiko dhe menaxho klientët dhe ofruesit.", ["Emri", "Email", "Roli", "Statusi", "Veprimet"], rows,
            `<button class="primary-action" data-action="add-user"><i class="fa-solid fa-plus"></i> Shto përdorues</button>`);
    }

    function renderServices() {
        const rows = data.services.map(s => `
            <tr>
                <td>${escapeHTML(s.name)}</td>
                <td>${escapeHTML(s.provider)}</td>
                <td>${escapeHTML(s.category)}</td>
                <td><span class="status ${statusClass(s.status)}">${escapeHTML(s.status)}</span></td>
                <td class="actions">
                    <button class="small-action edit" data-action="approve-service" data-id="${s.id}" title="Aprovo"><i class="fa-solid fa-check"></i></button>
                    <button class="small-action" data-action="reject-service" data-id="${s.id}" title="Refuzo"><i class="fa-solid fa-xmark"></i></button>
                    <button class="small-action delete" data-action="delete-service" data-id="${s.id}" title="Fshij"><i class="fa-solid fa-trash"></i></button>
                </td>
            </tr>`).join("");

        main.innerHTML = tablePage("Menaxhimi i shërbimeve", "Aprovo, refuzo ose fshij shërbimet.", ["Shërbimi", "Ofruesi", "Kategoria", "Statusi", "Veprimet"], rows,
            `<button class="primary-action" data-action="add-service"><i class="fa-solid fa-plus"></i> Shto shërbim</button>`);
    }

    function renderCategories() {
        const rows = data.categories.map(c => `
            <tr>
                <td><i class="fa-solid ${escapeHTML(c.icon)}"></i> ${escapeHTML(c.name)}</td>
                <td>${c.id}</td>
                <td class="actions">
                    <button class="small-action edit" data-action="edit-category" data-id="${c.id}"><i class="fa-solid fa-pen"></i></button>
                    <button class="small-action delete" data-action="delete-category" data-id="${c.id}"><i class="fa-solid fa-trash"></i></button>
                </td>
            </tr>`).join("");

        main.innerHTML = tablePage("Menaxhimi i kategorive", "Shto, ndrysho dhe fshij kategoritë.", ["Kategoria", "ID", "Veprimet"], rows,
            `<button class="primary-action" data-action="add-category"><i class="fa-solid fa-plus"></i> Shto kategori</button>`);
    }

    function renderNotifications() {
        main.innerHTML = `
            <div class="page-heading"><div><h1>Njoftimet</h1><p>Menaxho njoftimet e platformës.</p></div><button class="primary-action" data-action="read-all">Lexo të gjitha</button></div>
            <div class="panel-card">
                ${data.notifications.length ? data.notifications.map(n => `
                    <div class="notification-item">
                        <div class="notice-icon orange"><i class="fa-solid fa-bell"></i></div>
                        <div class="notice-content"><strong>${escapeHTML(n.title)}</strong><p>${escapeHTML(n.message)}</p><small>${n.read ? "Lexuar" : "E palexuar"}</small></div>
                        <button class="small-action delete" data-action="delete-notification" data-id="${n.id}"><i class="fa-solid fa-trash"></i></button>
                    </div>`).join("") : "<p>Nuk ka njoftime.</p>"}
            </div>`;
    }

    function renderMessages() {
        main.innerHTML = `
            <div class="page-heading"><div><h1>Mesazhet</h1><p>Mesazhet e pranuara nga përdoruesit.</p></div></div>
            <div class="panel-card">
                ${data.messages.map(m => `
                    <div class="message-card">
                        <div><strong>${escapeHTML(m.name)}</strong><small>${escapeHTML(m.email)}</small><p>${escapeHTML(m.message)}</p><span class="status ${statusClass(m.status)}">${escapeHTML(m.status)}</span></div>
                        <div class="message-actions">
                            <button class="small-action edit" data-action="reply-message" data-id="${m.id}" title="Përgjigju"><i class="fa-solid fa-reply"></i></button>
                            <button class="small-action delete" data-action="delete-message" data-id="${m.id}" title="Fshij"><i class="fa-solid fa-trash"></i></button>
                        </div>
                    </div>`).join("")}
            </div>`;
    }

    function renderProfile() {
        main.innerHTML = `
            <div class="page-heading"><div><h1>Profili i administratorit</h1><p>Menaxho të dhënat e profilit DEMO.</p></div></div>
            <div class="panel-card profile-card">
                <div class="profile-avatar"><i class="fa-solid fa-user-shield"></i></div>
                <label>Emri</label>
                <input id="profileName" value="${escapeHTML(data.profile.name)}">
                <label>Email</label>
                <input id="profileEmail" type="email" value="${escapeHTML(data.profile.email)}">
                <button class="primary-action" data-action="save-profile">Ruaj ndryshimet</button>
                <p class="demo-note">Ky profil është demonstrues dhe nuk lidhet me llogari reale.</p>
            </div>`;
    }

    function renderHistory() {
        const rows = data.history.map(h => `<tr><td>${escapeHTML(h.action)}</td><td>${escapeHTML(h.date)}</td></tr>`).join("");
        main.innerHTML = tablePage("Historiku i aktiviteteve", "Veprimet e kryera gjatë demonstrimit.", ["Aktiviteti", "Data dhe ora"], rows,
            `<button class="primary-action" data-action="export-history"><i class="fa-solid fa-download"></i> Eksporto CSV</button>`);
    }

    function renderStats() {
        main.innerHTML = `
            <div class="page-heading"><div><h1>Statistikat</h1><p>Përmbledhja e të dhënave të demonstrimit.</p></div><button class="primary-action" data-action="export-stats">Eksporto CSV</button></div>
            <div class="stats-grid">
                ${statCard("fa-users", "Përdorues", data.users.length, "orange")}
                ${statCard("fa-briefcase", "Shërbime", data.services.length, "blue")}
                ${statCard("fa-layer-group", "Kategori", data.categories.length, "purple")}
            </div>
            <div class="panel-card">
                <h3>Shërbimet sipas statusit</h3>
                ${["Aprovuar", "Në pritje", "Refuzuar"].map(status => {
                    const count = data.services.filter(s => s.status === status).length;
                    return `<div class="simple-bars"><span>${status}: ${count}</span><div class="progress"><i style="width:${percentage(count)}%"></i></div></div>`;
                }).join("")}
            </div>`;
    }

    function renderPage(page) {
        document.querySelectorAll(".menu-link").forEach(link => link.classList.remove("active"));

        const activeLink = document.querySelector(`.menu-link[data-page="${page}"]`);
        if (activeLink) activeLink.classList.add("active");

        if (page === "dashboard") renderDashboard();
        else if (page === "perdoruesit") renderUsers();
        else if (page === "sherbimet") renderServices();
        else if (page === "kategorite") renderCategories();
        else if (page === "statistikat") renderStats();
        else if (page === "njoftimet") renderNotifications();
        else if (page === "mesazhet") renderMessages();
        else if (page === "profili") renderProfile();
        else if (page === "historiku") renderHistory();

        if (sidebar) sidebar.classList.remove("show");
    }

    // Navigimi
    document.querySelectorAll(".menu-link").forEach(link => {
        const href = link.getAttribute("href") || "";
        const file = href.split("/").pop().replace(".html", "");
        const pages = ["dashboard", "perdoruesit", "sherbimet", "kategorite", "statistikat", "njoftimet", "mesazhet", "profili", "historiku"];

        if (pages.includes(file)) {
            link.dataset.page = file;
            link.addEventListener("click", function (event) {
                event.preventDefault();
                renderPage(file);
            });
        }
    });

    document.addEventListener("click", function (event) {
        const pageButton = event.target.closest("[data-page]");

        if (pageButton) {
            event.preventDefault();
            renderPage(pageButton.dataset.page);
            return;
        }

        const button = event.target.closest("[data-action]");
        if (!button) return;

        const action = button.dataset.action;
        const id = Number(button.dataset.id);

        if (action === "add-user") {
            const name = prompt("Shkruaj emrin e përdoruesit:");
            if (!name) return;
            const email = prompt("Shkruaj emailin:");
            if (!email) return;
            const role = prompt("Shkruaj rolin: Klient ose Ofrues", "Klient");
            if (!["Klient", "Ofrues"].includes(role)) return notify("Roli duhet të jetë Klient ose Ofrues.");
            data.users.push({ id: Date.now(), name, email, role, status: "Aktiv" });
            save("users"); record("U shtua përdoruesi " + name); renderUsers();
            notify("Përdoruesi u shtua me sukses!");
        }

        if (action === "edit-user") {
            const user = data.users.find(u => u.id === id);
            if (!user) return;
            const name = prompt("Ndrysho emrin:", user.name);
            if (!name) return;
            const email = prompt("Ndrysho emailin:", user.email);
            if (!email) return;
            user.name = name;
            user.email = email;
            save("users"); record("U ndryshua përdoruesi " + name); renderUsers();
        }

        if (action === "toggle-user") {
            const user = data.users.find(u => u.id === id);
            if (!user) return;
            user.status = user.status === "Aktiv" ? "Bllokuar" : "Aktiv";
            save("users"); record("Statusi i përdoruesit " + user.name + " u ndryshua"); renderUsers();
        }

        if (action === "delete-user") {
            if (!confirm("A dëshiron ta fshish këtë përdorues?")) return;
            data.users = data.users.filter(u => u.id !== id);
            save("users"); record("U fshi një përdorues"); renderUsers();
        }

        if (action === "add-service") {
            const name = prompt("Emri i shërbimit:");
            if (!name) return;
            const provider = prompt("Emri i ofruesit:");
            if (!provider) return;
            const category = prompt("Kategoria:");
            if (!category) return;
            data.services.push({ id: Date.now(), name, provider, category, status: "Në pritje" });
            save("services"); record("U shtua shërbimi " + name); renderServices();
        }

        if (action === "approve-service" || action === "reject-service") {
            const service = data.services.find(s => s.id === id);
            if (!service) return;
            service.status = action === "approve-service" ? "Aprovuar" : "Refuzuar";
            save("services"); record("Shërbimi " + service.name + " u " + (action === "approve-service" ? "aprovua" : "refuzua"));
            renderServices();
        }

        if (action === "delete-service") {
            if (!confirm("A dëshiron ta fshish këtë shërbim?")) return;
            data.services = data.services.filter(s => s.id !== id);
            save("services"); record("U fshi një shërbim"); renderServices();
        }

        if (action === "add-category") {
            const name = prompt("Emri i kategorisë:");
            if (!name) return;
            data.categories.push({ id: Date.now(), name, icon: "fa-folder" });
            save("categories"); record("U shtua kategoria " + name); renderCategories();
        }

        if (action === "edit-category") {
            const category = data.categories.find(c => c.id === id);
            if (!category) return;
            const name = prompt("Ndrysho emrin:", category.name);
            if (!name) return;
            category.name = name;
            save("categories"); record("U ndryshua kategoria " + name); renderCategories();
        }

        if (action === "delete-category") {
            if (!confirm("A dëshiron ta fshish këtë kategori?")) return;
            data.categories = data.categories.filter(c => c.id !== id);
            save("categories"); record("U fshi një kategori"); renderCategories();
        }

        if (action === "read-all") {
            data.notifications.forEach(n => n.read = true);
            save("notifications"); renderNotifications();
        }

        if (action === "delete-notification") {
            data.notifications = data.notifications.filter(n => n.id !== id);
            save("notifications"); renderNotifications();
        }

        if (action === "reply-message") {
            const message = data.messages.find(m => m.id === id);
            if (!message) return;
            const reply = prompt("Shkruaj përgjigjen për " + message.name + ":");
            if (reply) {
                message.status = "Lexuar";
                save("messages");
                record("U përgatit përgjigje për " + message.name);
                notify("Përgjigjja u regjistrua në DEMO. Nuk u dërgua email real.");
                renderMessages();
            }
        }

        if (action === "delete-message") {
            if (!confirm("A dëshiron ta fshish këtë mesazh?")) return;
            data.messages = data.messages.filter(m => m.id !== id);
            save("messages"); record("U fshi një mesazh"); renderMessages();
        }

        if (action === "save-profile") {
            const name = document.getElementById("profileName").value.trim();
            const email = document.getElementById("profileEmail").value.trim();

            if (!name || !email) return notify("Plotëso të gjitha fushat.");
            data.profile = { name, email };
            localStorage.setItem("gjej_profile", JSON.stringify(data.profile));
            record("U ndryshua profili i administratorit");
            notify("Profili u ruajt!");
            renderProfile();
        }

        if (action === "export-history") {
            downloadCSV("historiku.csv", ["Aktiviteti", "Data"], data.history.map(h => [h.action, h.date]));
        }

        if (action === "export-stats") {
            downloadCSV("statistikat.csv", ["Lloji", "Numri"], [
                ["Përdorues", data.users.length],
                ["Shërbime", data.services.length],
                ["Kategori", data.categories.length]
            ]);
        }
    });

    // Kërkimi në tabela
    document.addEventListener("input", function (event) {
        if (event.target.id !== "tableSearch") return;

        const query = event.target.value.toLowerCase();
        const rows = document.querySelectorAll("#tableBody tr");
        let visible = 0;

        rows.forEach(row => {
            const match = row.textContent.toLowerCase().includes(query);
            row.style.display = match ? "" : "none";
            if (match) visible++;
        });

        const empty = document.getElementById("emptyMessage");
        if (empty) empty.hidden = visible !== 0;
    });

    function downloadCSV(filename, headers, rows) {
        const content = [headers, ...rows]
            .map(row => row.map(value => '"' + String(value).replace(/"/g, '""') + '"').join(","))
            .join("\n");

        const blob = new Blob(["\uFEFF" + content], { type: "text/csv;charset=utf-8;" });
        const url = URL.createObjectURL(blob);
        const link = document.createElement("a");
        link.href = url;
        link.download = filename;
        link.click();
        URL.revokeObjectURL(url);
    }

    // Menuja responsive
    document.addEventListener("click", function (event) {
        if (event.target.closest("#menuToggle") && sidebar) {
            sidebar.classList.toggle("show");
        }
    });

    renderDashboard();
});
