(function () {
"use strict";

/* ==========================================================
   DASHBOARD ENGINE v2.0
   Arquitetura modular e escalável
========================================================== */

const Dashboard = {

    /* ==============================
       STATE
    ============================== */
    state: {
        charts: {},
        theme: "light",
        initialized: false,
        resizeTimeout: null,
        refreshInterval: null
    },

    /* ==============================
       INIT
    ============================== */
    init() {
        if (this.state.initialized) return;

        this.cacheDOM();
        this.configureChartDefaults();
        this.detectTheme();
        this.renderAll();
        this.bindEvents();
        this.animateKPIs();

        this.state.initialized = true;
    },

    /* ==============================
       DOM CACHE
    ============================== */
    cacheDOM() {
        this.dom = {
            loja: document.getElementById("graficoLoja"),
            classe: document.getElementById("graficoClasse"),
            setor: document.getElementById("graficoSetor"),
            toggleTheme: document.getElementById("toggleTheme"),
            kpis: document.querySelectorAll(".card p")
        };
    },

    /* ==============================
       CHART GLOBAL CONFIG
    ============================== */
    configureChartDefaults() {
        Chart.defaults.font.family = "'Inter', 'Segoe UI', sans-serif";
        Chart.defaults.plugins.legend.labels.usePointStyle = true;
        Chart.defaults.plugins.tooltip.cornerRadius = 10;
        Chart.defaults.plugins.tooltip.padding = 14;
        Chart.defaults.animation.duration = 900;
        Chart.defaults.animation.easing = "easeOutQuart";
    },

    /* ==============================
       UTILITIES
    ============================== */
    utils: {

        safeArray(arr) {
            return Array.isArray(arr) ? arr : [];
        },

        destroy(chartRef) {
            if (chartRef) chartRef.destroy();
        },

        gradient(ctx, start, end) {
            const g = ctx.createLinearGradient(0, 0, 0, 400);
            g.addColorStop(0, start);
            g.addColorStop(1, end);
            return g;
        },

        debounce(func, delay) {
            return (...args) => {
                clearTimeout(Dashboard.state.resizeTimeout);
                Dashboard.state.resizeTimeout =
                    setTimeout(() => func.apply(this, args), delay);
            };
        },

        numberFormat(num) {
            return new Intl.NumberFormat("pt-BR").format(num);
        }

    },

    /* ==============================
       THEME
    ============================== */
    detectTheme() {
        const saved = localStorage.getItem("theme");
        if (saved === "dark") {
            document.body.classList.add("dark");
            this.state.theme = "dark";
        }
        this.updateThemeButton();
    },

    toggleTheme() {
        document.body.classList.toggle("dark");
        this.state.theme =
            document.body.classList.contains("dark") ? "dark" : "light";

        localStorage.setItem("theme", this.state.theme);
        this.updateThemeButton();
        this.renderAll(); // re-render charts
    },

    updateThemeButton() {
        if (!this.dom.toggleTheme) return;
        this.dom.toggleTheme.textContent =
            this.state.theme === "dark" ? "☀️" : "🌙";
    },

    /* ==============================
       RENDER ALL
    ============================== */
    renderAll() {
        this.renderLoja();
        this.renderClasse();
        this.renderSetor();
    },

    /* ==============================
       LOJA CHART
    ============================== */
    renderLoja() {

        this.utils.destroy(this.state.charts.loja);

        const data = this.utils.safeArray(window.dadosLoja);
        const ctx = this.dom.loja.getContext("2d");

        const bg = this.utils.gradient(
            ctx,
            "#3b82f6",
            this.state.theme === "dark" ? "#1e40af" : "#1d4ed8"
        );

        this.state.charts.loja = new Chart(ctx, {
            type: "bar",
            data: {
                labels: data.map(d => d.nome),
                datasets: [{
                    label: "Produtos",
                    data: data.map(d => d.total),
                    backgroundColor: bg,
                    borderRadius: 10,
                    barThickness: 40
                }]
            },
            options: this.baseBarOptions()
        });
    },

    /* ==============================
       CLASSE CHART
    ============================== */
    renderClasse() {

        this.utils.destroy(this.state.charts.classe);

        const data = this.utils.safeArray(window.dadosClasse);

        this.state.charts.classe = new Chart(this.dom.classe, {
            type: "doughnut",
            data: {
                labels: data.map(d => d.classe),
                datasets: [{
                    data: data.map(d => d.total),
                    backgroundColor: [
                        "#3b82f6",
                        "#16a34a",
                        "#f59e0b",
                        "#ef4444",
                        "#8b5cf6",
                        "#14b8a6"
                    ],
                    borderWidth: 0,
                    hoverOffset: 14
                }]
            },
            options: {
                responsive: true,
                cutout: "65%",
                plugins: { legend: { position: "bottom" } }
            }
        });
    },

    /* ==============================
       SETOR CHART
    ============================== */
    renderSetor() {

        this.utils.destroy(this.state.charts.setor);

        const data = this.utils.safeArray(window.dadosSetor);
        const ctx = this.dom.setor.getContext("2d");

        const bg = this.utils.gradient(
            ctx,
            "#10b981",
            this.state.theme === "dark" ? "#047857" : "#059669"
        );

        this.state.charts.setor = new Chart(ctx, {
            type: "bar",
            data: {
                labels: data.map(d => d.setor),
                datasets: [{
                    label: "Produtos por Setor",
                    data: data.map(d => d.total),
                    backgroundColor: bg,
                    borderRadius: 10,
                    barThickness: 40
                }]
            },
            options: this.baseBarOptions()
        });
    },

    /* ==============================
       BASE BAR OPTIONS
    ============================== */
    baseBarOptions() {
        return {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { display: false } },
                y: {
                    beginAtZero: true,
                    grid: {
                        color:
                            this.state.theme === "dark"
                                ? "rgba(255,255,255,0.05)"
                                : "rgba(0,0,0,0.05)"
                    }
                }
            }
        };
    },

    /* ==============================
       KPI ANIMATION
    ============================== */
    animateKPIs() {

        this.dom.kpis.forEach(el => {
            const finalValue = parseInt(el.textContent.replace(/\D/g, ""));
            let start = 0;
            const duration = 1000;
            const increment = finalValue / (duration / 16);

            const counter = setInterval(() => {
                start += increment;
                if (start >= finalValue) {
                    el.textContent = this.utils.numberFormat(finalValue);
                    clearInterval(counter);
                } else {
                    el.textContent =
                        this.utils.numberFormat(Math.floor(start));
                }
            }, 16);
        });
    },

    /* ==============================
       EVENTS
    ============================== */
    bindEvents() {

        if (this.dom.toggleTheme) {
            this.dom.toggleTheme.addEventListener("click", () =>
                this.toggleTheme()
            );
        }

        window.addEventListener(
            "resize",
            this.utils.debounce(() => this.renderAll(), 400)
        );
    }

};

/* ==========================================================
   START
========================================================== */

document.addEventListener("DOMContentLoaded", () => {
    Dashboard.init();
});

})();