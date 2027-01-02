(() => {
    const STORAGE_KEY = "parcelgo_parcels"; // same key as list.js
    const DEFAULT_FEE = 1;

    const $ = (id) => document.getElementById(id);
    const form = $("track-form");
    const input = $("tracking-input");

    const normalise = (value) => String(value ?? "").replace(/\s+/g, "").toUpperCase();

    function findParcel(trackingNo) {
        try {
            const records = JSON.parse(localStorage.getItem(STORAGE_KEY)) || [];
            return records.find((record) => normalise(record?.tracking_no) === trackingNo);
        } catch {
            return undefined; // storage blocked or data damaged
        }
    }

    // 2026-10-25 -> 25/10/26, other formats are shown as saved
    function formatDate(value) {
        const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(value ?? "");
        return match ? `${match[3]}/${match[2]}/${match[1].slice(2)}` : value || "-";
    }

    function showResult(heading, note, parcel) {
        $("result-card").hidden = false;
        $("result-title").textContent = heading;
        $("result-message").textContent = note;
        $("result-table").hidden = !parcel;

        if (!parcel) return;
        $("out-number").textContent = parcel.tracking_no;
        $("out-date").textContent = formatDate(parcel.arrival_date);
        $("out-fee").textContent = Number(parcel.service_fee ?? DEFAULT_FEE).toFixed(2);
    }

    function track() {
        const trackingNo = normalise(input.value);
        input.value = trackingNo;

        if (!trackingNo) {
            showResult("Enter a number", "Paste your tracking number, then press Search.");
            return;
        }

        const parcel = findParcel(trackingNo);
        if (parcel) {
            showResult("Parcel found!", "", parcel);
        } else {
            showResult("Parcel not found", "Check the number. A parcel appears once it is registered.");
        }
    }

    form.addEventListener("submit", (event) => {
        event.preventDefault();
        track();
        history.replaceState(null, "", "?tracking_no=" + encodeURIComponent(input.value));
    });

    $("chat-btn").addEventListener("click", () => {
        const bubble = $("chat-bubble");
        bubble.hidden = !bubble.hidden;
        $("chat-btn").setAttribute("aria-expanded", String(!bubble.hidden));
    });

    if (input.value) track(); // value filled in by PHP
})();