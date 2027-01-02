
const logs = [];

const $ = (s) => document.querySelector(s);

function render() {
  const role = $("#role").value;
  const recent = $("#order").value === "Recently Added";
  const items = logs
    .filter(l => role === "All Users" || l.role === role)
    .sort((a, b) => recent ? b.added - a.added : a.added - b.added);

  $("#logs").innerHTML = items.length
    ? items.map(l => `
      <div class="card log">
        <span class="ico">&#128230;</span>
        <span class="txt">${l.text}</span>
        <span>Date : ${l.date.split("-").reverse().join("-")}</span>
      </div>`).join("")
    : `<div class="card empty">No activity yet.</div>`;
}

$("#role").addEventListener("change", render);
$("#order").addEventListener("change", render);
render();