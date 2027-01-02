// Dropdown click-only
document.querySelectorAll(".nav-dropdown-toggle").forEach((btn) => {
    btn.addEventListener("click", function (e) {
        e.stopPropagation();
        const parent = this.closest(".nav-dropdown");
        document.querySelectorAll(".nav-dropdown.open").forEach((drop) => {
            if (drop !== parent) {
                drop.classList.remove("open");
                const t = drop.querySelector(".nav-dropdown-toggle");
                if (t) t.setAttribute("aria-expanded", "false");
            }
        });
        const isOpen = parent.classList.toggle("open");
        this.setAttribute("aria-expanded", isOpen ? "true" : "false");
    });
});

document.addEventListener("click", () => {
    document.querySelectorAll(".nav-dropdown.open").forEach((drop) => {
        drop.classList.remove("open");
        const t = drop.querySelector(".nav-dropdown-toggle");
        if (t) t.setAttribute("aria-expanded", "false");
    });
});

// Visit counter
const visitsEl = document.getElementById("visits");
if (visitsEl) {
    const count = (Number(localStorage.getItem("visitCount")) || 0) + 1;
    localStorage.setItem("visitCount", count);
    visitsEl.textContent = "You have opened this page " + count + " time(s) in this browser.";
}

function loadParcels() {
    try {
        const saved = JSON.parse(localStorage.getItem("parcelgo_parcels") || "[]");
        return Array.isArray(saved) ? saved : [];
    } catch {
        return [];
    }
}

const form = document.getElementById("findParcelForm");
const input = document.getElementById("collectionSearchInput");
const resultsSection = document.getElementById("searchResultsSection");
const resultsList = document.getElementById("searchResultsList");

function formatParcelCode(pkgNo, fallbackIdx) {
    const raw = String(pkgNo ?? "").trim();
    if (!raw) return `P${fallbackIdx + 1}`;
    return raw.toUpperCase().startsWith("P") ? raw.toUpperCase() : `P${raw}`;
}

function renderResults(query) {
    const q = query.trim().toLowerCase();
    const parcels = loadParcels();

    resultsSection.hidden = false;
    resultsList.innerHTML = "";

    if (!q) {
        const msg = document.createElement("p");
        msg.className = "search-empty-msg";
        msg.textContent = "Please enter a Tracking No. or Parcel No. to search.";
        resultsList.appendChild(msg);
        return;
    }

    const matches = parcels
        .map((p, idx) => ({ parcel: p, idx }))
        .filter(({ parcel: p }) => {
            const pkgNo = String(p.package_no ?? "").toLowerCase();
            const pCode = `p${pkgNo}`;
            const track = String(p.tracking_no ?? "").toLowerCase();
            const name = String(p.recipient_name ?? "").toLowerCase();
            return pkgNo.includes(q) || pCode.includes(q) || track.includes(q) || name.includes(q);
        });

    if (!matches.length) {
        const empty = document.createElement("p");
        empty.className = "search-empty-msg";
        empty.textContent = "No matching parcel found.";
        resultsList.appendChild(empty);
        return;
    }

    matches.forEach(({ parcel: p, idx }) => {
        const itemId = p.id ?? idx;
        const link = document.createElement("a");
        link.href = `details.html?id=${encodeURIComponent(itemId)}`;
        link.className = "search-result-row";

        const leftGroup = document.createElement("div");
        leftGroup.className = "result-main-group";

        const parcelCode = document.createElement("strong");
        parcelCode.className = "result-parcel-no";
        parcelCode.textContent = formatParcelCode(p.package_no, idx);

        const tracking = document.createElement("span");
        tracking.className = "result-tracking-no";
        tracking.textContent = p.tracking_no || "-";

        leftGroup.append(parcelCode, tracking);

        const status = document.createElement("span");
        const isCollected = String(p.status || "").toUpperCase() === "COLLECTED";
        status.className = "status-pill " + (isCollected ? "is-collected" : "is-pending");
        status.textContent = isCollected ? "COLLECTED" : "NOT COLLECTED";

        link.append(leftGroup, status);
        resultsList.appendChild(link);
    });
}

if (form && input && resultsSection && resultsList) {
    form.addEventListener("submit", (e) => {
        e.preventDefault();
        renderResults(input.value);
    });

    input.addEventListener("input", () => {
        if (!input.value.trim()) {
            resultsSection.hidden = true;
            resultsList.innerHTML = "";
        }
    });
}