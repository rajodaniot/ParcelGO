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
