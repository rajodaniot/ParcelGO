// Load this in the <head> of EVERY page so the saved theme applies before the page shows
try {
  if (localStorage.getItem("theme") === "dark") document.documentElement.classList.add("dark");
} catch (e) {}
