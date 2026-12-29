const $ = (s) => document.querySelector(s);

// Light / Dark mode: show the saved choice, and save a new one when it changes
const theme = $("#theme");
theme.value = document.documentElement.classList.contains("dark") ? "Dark Mode" : "Light Mode";
theme.addEventListener("change", () => {
  const dark = theme.value === "Dark Mode";
  document.documentElement.classList.toggle("dark", dark);
  try { localStorage.setItem("theme", dark ? "dark" : "light"); } catch (e) {}
});

// Connect these to PHP later
$("#export").addEventListener("click", () => console.log("export data"));
$("#backup").addEventListener("click", () => console.log("backup data"));