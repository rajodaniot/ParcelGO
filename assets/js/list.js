// Click-only dropdown toggle
document.querySelectorAll(".nav-dropdown-toggle").forEach((btn) => {
    btn.addEventListener("click", function (e) {
        e.stopPropagation();
        const parent = this.closest(".nav-dropdown");

        document.querySelectorAll(".nav-dropdown.open").forEach((drop) => {
            if (drop !== parent) {
                drop.classList.remove("open");
                const otherToggle = drop.querySelector(".nav-dropdown-toggle");
                if (otherToggle) otherToggle.setAttribute("aria-expanded", "false");
            }
        });

        const isOpen = parent.classList.toggle("open");
        this.setAttribute("aria-expanded", isOpen ? "true" : "false");
    });
});

document.addEventListener("click", function () {
    document.querySelectorAll(".nav-dropdown.open").forEach((drop) => {
        drop.classList.remove("open");
        const toggle = drop.querySelector(".nav-dropdown-toggle");
        if (toggle) toggle.setAttribute("aria-expanded", "false");
    });
});

document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") {
        document.querySelectorAll(".nav-dropdown.open").forEach((drop) => {
            drop.classList.remove("open");
            const toggle = drop.querySelector(".nav-dropdown-toggle");
            if (toggle) toggle.setAttribute("aria-expanded", "false");
        });
    }
});

// Visit counter
const visitsEl = document.getElementById("visits");
if (visitsEl) {
    const count = (Number(localStorage.getItem("visitCount")) || 0) + 1;
    localStorage.setItem("visitCount", count);
    visitsEl.textContent = "You have opened this page " + count + " time(s) in this browser.";
}

// Load parcels from localStorage (kosong jika belum register apa-apa)
function loadParcels() {
    try {
        const saved = JSON.parse(localStorage.getItem("parcelgo_parcels") || "[]");
        return Array.isArray(saved) ? saved : [];
    } catch {
        return [];
    }
}

const emptyStateCard = document.getElementById("emptyStateCard");
const parcelListContent = document.getElementById("parcelListContent");
const listBody = document.getElementById("parcelListBody");
const searchInput = document.getElementById("parcelSearch");
const sortSelect = document.getElementById("sortParcels");
const countEl = document.getElementById("parcelCount");
const allParcels = loadParcels();

function renderPage() {
    if (!emptyStateCard || !parcelListContent) return;

    // Bila belum ada rekod langsung -> tunjuk kotak kosong
    if (!allParcels.length) {
        emptyStateCard.hidden = false;
        parcelListContent.hidden = true;
        return;
    }

    // Bila dah ada rekod -> tunjuk table penuh
    emptyStateCard.hidden = true;
    parcelListContent.hidden = false;
    renderTable();
}

function renderTable() {
    if (!listBody || !sortSelect || !countEl) return;

    const query = (searchInput ? searchInput.value : "").trim().toLowerCase();
    const sortBy = sortSelect.value;

    let filtered = allParcels.filter((item) => {
        if (!query) return true;
        return (
            String(item.package_no ?? "").toLowerCase().includes(query) ||
            String(item.tracking_no ?? "").toLowerCase().includes(query) ||
            String(item.shelf_no ?? "").toLowerCase().includes(query)
        );
    });

    filtered = [...filtered].sort((a, b) => {
        if (sortBy === "parcel_no") {
            return String(a.package_no ?? "").localeCompare(String(b.package_no ?? ""), undefined, { numeric: true });
        }
        if (sortBy === "rack_no") {
            return Number(a.shelf_no) - Number(b.shelf_no);
        }
        return (b.id || 0) - (a.id || 0);
    });

    listBody.innerHTML = "";

    if (!filtered.length) {
        const tr = document.createElement("tr");
        const td = document.createElement("td");
        td.colSpan = 8;
        td.className = "list-empty-cell";
        td.textContent = "No matching parcel found.";
        tr.appendChild(td);
        listBody.appendChild(tr);
        countEl.textContent = "Showing 0 parcel(s)";
        return;
    }

    filtered.forEach((item) => {
        const tr = document.createElement("tr");

        const cells = [
            item.tracking_no ?? "-",
            item.package_no ?? "-",
            item.shelf_no ?? "-",
            item.layer_no ?? "-",
            item.color ?? "-",
            item.size ?? "-",
            item.arrival_date ?? "-"
        ];

        cells.forEach((val, idx) => {
            const td = document.createElement("td");
            if (idx === 4 && item.swatch) {
                const dot = document.createElement("span");
                dot.className = "swatch";
                dot.style.backgroundColor = item.swatch;
                td.appendChild(dot);
            }
            td.append(val);
            tr.appendChild(td);
        });

        const statusTd = document.createElement("td");
        const badge = document.createElement("span");
        const isCollected = String(item.status).toUpperCase() === "COLLECTED";
        badge.className = "status-pill " + (isCollected ? "is-collected" : "is-pending");
        badge.textContent = isCollected ? "COLLECTED" : "NOT COLLECTED";
        statusTd.appendChild(badge);
        tr.appendChild(statusTd);

        listBody.appendChild(tr);
    });

    countEl.textContent = `Showing ${filtered.length} parcel(s)`;
}

if (searchInput) searchInput.addEventListener("input", renderTable);
if (sortSelect) sortSelect.addEventListener("change", renderTable);
renderPage();