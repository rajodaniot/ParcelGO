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

const params = new URLSearchParams(window.location.search);
const targetId = params.get("id");

function loadParcels() {
    try {
        const saved = JSON.parse(localStorage.getItem("parcelgo_parcels") || "[]");
        return Array.isArray(saved) ? saved : [];
    } catch {
        return [];
    }
}

const parcels = loadParcels();
const parcelIndex = parcels.findIndex((p, i) => String(p.id ?? i) === String(targetId));
const parcel = parcelIndex >= 0 ? parcels[parcelIndex] : null;

const editBtn = document.getElementById("editBtn");
const saveBtn = document.getElementById("saveBtn");
const noticeEl = document.getElementById("detailsNotice");
const formEl = document.getElementById("detailsForm");

const fields = {
    name: document.getElementById("detailName"),
    collectorId: document.getElementById("detailCollectorId"),
    trackingNo: document.getElementById("detailTracking"),
    status: document.getElementById("detailStatus"),
    parcelNo: document.getElementById("detailParcelNo"),
    rackNo: document.getElementById("detailRackNo"),
    shelf: document.getElementById("detailShelf"),
    color: document.getElementById("detailColor"),
    size: document.getElementById("detailSize"),
    arrivalDate: document.getElementById("detailArrival")
};

function showNotice(msg, isError = false) {
    if (!noticeEl) return;
    noticeEl.hidden = false;
    noticeEl.textContent = msg;
    noticeEl.className = "details-notice " + (isError ? "is-error" : "is-success");
}

if (!parcel) {
    showNotice("Parcel record not found. Please search again from Parcel Collection.", true);
    if (editBtn) editBtn.disabled = true;
} else {
    fields.name.value = parcel.recipient_name || "";
    fields.collectorId.value = parcel.collector_id || "";
    fields.trackingNo.value = parcel.tracking_no || "";
    fields.status.value = String(parcel.status || "NOT COLLECTED").toUpperCase() === "COLLECTED" ? "COLLECTED" : "NOT COLLECTED";
    fields.parcelNo.value = parcel.package_no || "";
    fields.rackNo.value = parcel.shelf_no || "";
    fields.shelf.value = parcel.layer_no || "";
    fields.color.value = parcel.color || "";
    fields.size.value = parcel.size || "M";
    fields.arrivalDate.value = parcel.arrival_date || "";
}

function setEditing(enabled) {
    Object.values(fields).forEach((el) => {
        if (el) el.disabled = !enabled;
    });
    if (saveBtn) saveBtn.disabled = !enabled;
}

if (editBtn) {
    editBtn.addEventListener("click", () => {
        if (!parcel) return;
        setEditing(true);
        showNotice("Editing mode enabled. Update details or status, then click SAVE CHANGES.");
    });
}

if (formEl) {
    formEl.addEventListener("submit", (e) => {
        e.preventDefault();
        if (parcelIndex < 0) return;

        parcels[parcelIndex] = {
            ...parcels[parcelIndex],
            recipient_name: fields.name.value.trim(),
            collector_id: fields.collectorId.value.trim(),
            tracking_no: fields.trackingNo.value.trim(),
            status: fields.status.value,
            package_no: fields.parcelNo.value.trim(),
            shelf_no: fields.rackNo.value.trim(),
            layer_no: fields.shelf.value.trim(),
            color: fields.color.value.trim(),
            size: fields.size.value,
            arrival_date: fields.arrivalDate.value.trim()
        };

        localStorage.setItem("parcelgo_parcels", JSON.stringify(parcels));
        setEditing(false);
        showNotice("Changes saved! Parcel List and Collection status have been updated.");
    });
}