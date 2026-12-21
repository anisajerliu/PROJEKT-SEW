document.addEventListener("DOMContentLoaded", function () {
    const dateEl = document.getElementById("todayDate");
    const sidebar = document.getElementById("sidebar");
    const menuToggle = document.getElementById("menuToggle");

    if (dateEl) {
        dateEl.textContent = new Date().toLocaleDateString("sq-AL", {
            weekday: "long",
            day: "numeric",
            month: "long",
            year: "numeric"
        });
    }

    if (menuToggle && sidebar) {
        menuToggle.addEventListener("click", function () {
            sidebar.classList.toggle("show");
        });
    }

    document.addEventListener("input", function (event) {
        if (event.target.id !== "tableSearch") return;

        const query = event.target.value.toLowerCase();
        const rows = document.querySelectorAll("#tableBody tr");
        let visible = 0;

        rows.forEach(function (row) {
            const match = row.textContent.toLowerCase().includes(query);
            row.style.display = match ? "" : "none";
            if (match) visible += 1;
        });

        const empty = document.getElementById("emptyMessage");
        if (empty) empty.hidden = visible !== 0;
    });
});
