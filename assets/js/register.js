// Register Parcel: ingat beberapa medan (draft) antara pendaftaran.
// Borang dihantar terus ke PHP (register.php), jadi JavaScript TIDAK menyekat submit.

const formEl = document.getElementById("registerParcelForm");
const recipientNameEl = document.getElementById("recipient_name");
const shelfNoEl = document.getElementById("shelf_no");
const parcelSizeEl = document.getElementById("parcel_size");
const parcelColorEl = document.getElementById("parcel_color");
const colorPickerEl = document.getElementById("color_swatch_picker");
const layerNoEl = document.getElementById("layer_no");
const clearSavedBtn = document.getElementById("clearSaved");
const formResult = document.getElementById("formResult");

const STORAGE_KEYS = {
    name: "parcelgo_saved_name",
    shelf: "parcelgo_saved_shelf",
    size: "parcelgo_saved_size",
    color: "parcelgo_saved_color",
    swatch: "parcelgo_saved_swatch",
    layer: "parcelgo_saved_layer"
};

function restoreDraft() {
    if (!recipientNameEl || !shelfNoEl || !parcelSizeEl || !parcelColorEl || !colorPickerEl || !layerNoEl) return;

    recipientNameEl.value = localStorage.getItem(STORAGE_KEYS.name) || "";
    if (localStorage.getItem(STORAGE_KEYS.shelf)) shelfNoEl.value = localStorage.getItem(STORAGE_KEYS.shelf);
    if (localStorage.getItem(STORAGE_KEYS.size)) parcelSizeEl.value = localStorage.getItem(STORAGE_KEYS.size);
    parcelColorEl.value = localStorage.getItem(STORAGE_KEYS.color) || "";
    colorPickerEl.value = localStorage.getItem(STORAGE_KEYS.swatch) || "#5c527f";
    if (localStorage.getItem(STORAGE_KEYS.layer)) layerNoEl.value = localStorage.getItem(STORAGE_KEYS.layer);
}

restoreDraft();

if (recipientNameEl) {
    recipientNameEl.addEventListener("input", () => localStorage.setItem(STORAGE_KEYS.name, recipientNameEl.value));
}
if (shelfNoEl) {
    shelfNoEl.addEventListener("change", () => localStorage.setItem(STORAGE_KEYS.shelf, shelfNoEl.value));
}
if (parcelSizeEl) {
    parcelSizeEl.addEventListener("change", () => localStorage.setItem(STORAGE_KEYS.size, parcelSizeEl.value));
}
if (parcelColorEl) {
    parcelColorEl.addEventListener("input", () => localStorage.setItem(STORAGE_KEYS.color, parcelColorEl.value));
}
if (layerNoEl) {
    layerNoEl.addEventListener("change", () => localStorage.setItem(STORAGE_KEYS.layer, layerNoEl.value));
}

if (colorPickerEl && parcelColorEl) {
    colorPickerEl.addEventListener("input", () => {
        localStorage.setItem(STORAGE_KEYS.swatch, colorPickerEl.value);
        if (!parcelColorEl.value.trim()) {
            parcelColorEl.value = colorPickerEl.value;
            localStorage.setItem(STORAGE_KEYS.color, parcelColorEl.value);
        }
    });
}

if (clearSavedBtn) {
    clearSavedBtn.addEventListener("click", () => {
        Object.values(STORAGE_KEYS).forEach((key) => localStorage.removeItem(key));
        if (recipientNameEl) recipientNameEl.value = "";
        if (shelfNoEl) shelfNoEl.selectedIndex = 0;
        if (parcelSizeEl) parcelSizeEl.selectedIndex = 0;
        if (parcelColorEl) parcelColorEl.value = "";
        if (colorPickerEl) colorPickerEl.value = "#5c527f";
        if (layerNoEl) layerNoEl.selectedIndex = 0;
    });
}

// "Clear Form" (reset): sorok jadual ringkasan yang PHP paparkan selepas submit
if (formEl) {
    formEl.addEventListener("reset", () => {
        if (formResult) formResult.hidden = true;
    });
}