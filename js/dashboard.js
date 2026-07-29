const sidebar = document.getElementById("sidebar");
const menuBtn = document.getElementById("menu-btn");
const temaBtn = document.getElementById("tema-btn");

menuBtn.addEventListener("click", () => {
    sidebar.classList.toggle("oculto");
});

temaBtn.addEventListener("click", () => {
    document.body.classList.toggle("dark");
});