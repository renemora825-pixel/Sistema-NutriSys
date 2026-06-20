// 1. Mostrar las estadísticas y testimonios en el DOM
document.addEventListener("DOMContentLoaded", () => {
    // Render Estadisticas
    const containerStats = document.getElementById("estadisticas-container");
    if (containerStats && typeof estadisticas !== 'undefined') {
        estadisticas.forEach(stat => {
            containerStats.innerHTML += `
             <div class="flex flex-col items-center justify-center p-6 text-center animate-on-scroll">
                <div class="text-5xl mb-4 bg-white/20 p-4 rounded-full w-24 h-24 flex items-center justify-center">${stat.icono}</div>
                <div class="text-4xl font-[Poppins] font-bold text-white mb-2 counter">${stat.valor}</div>
                <div class="text-green-100 font-medium">${stat.etiqueta}</div>
             </div>
            `;
        });
    }

    // Render Testimonios
    const containerTestimonios = document.getElementById("testimonios-container");
    if (containerTestimonios && typeof testimonios !== 'undefined') {
        testimonios.forEach((testimonio, index) => {
            const iniciales = testimonio.nombre.split(" ").map(n => n[0]).join("").substring(0, 2).toUpperCase();
            // Alternar fondos para variedad visual
            const isMiddle = index === 1;
            const bgClass = isMiddle ? "bg-[#2f9f77] text-white" : "bg-white text-gray-800";
            const textClassSecondary = isMiddle ? "text-green-100" : "text-gray-500";

            containerTestimonios.innerHTML += `
            <div class="${bgClass} rounded-2xl shadow-lg p-8 flex flex-col gap-6 transition duration-300 hover:-translate-y-2 hover:shadow-xl animate-on-scroll">
                <div>
                   <span class="text-4xl text-[#4ab78f] opacity-50 font-serif">"</span>
                   <p class="font-medium italic leading-relaxed z-10 relative px-4">${testimonio.comentario}</p>
                </div>
                <div class="flex items-center gap-4 mt-auto">
                    <div class="w-12 h-12 rounded-full bg-[#4ab78f] text-white flex items-center justify-center font-bold text-lg shadow-sm">
                        ${iniciales}
                    </div>
                    <div>
                        <div class="font-[Poppins] font-bold text-sm ${isMiddle ? 'text-white' : 'text-gray-800'}">${testimonio.nombre}</div>
                        <div class="text-xs ${textClassSecondary} font-medium">${testimonio.rol}</div>
                    </div>
                </div>
            </div>
            `;
        });
    }
});

// 2. Navbar: efecto de fondo al hacer scroll
window.addEventListener("scroll", () => {
    const nav = document.getElementById("navbar");
    if (window.scrollY > 50) {
        nav.classList.add("bg-white", "shadow-md");
        nav.classList.remove("bg-transparent", "py-4");
        nav.classList.add("py-2");
    } else {
        nav.classList.remove("bg-white", "shadow-md", "py-2");
        nav.classList.add("bg-transparent", "py-4");
    }

    // Activar link basado en posición 
    const sections = document.querySelectorAll("section, header");
    const scrollPos = window.scrollY || document.documentElement.scrollTop;

    sections.forEach(sec => {
        const top = sec.offsetTop - 100;
        const bottom = top + sec.offsetHeight;
        if (scrollPos >= top && scrollPos <= bottom) {
            const id = sec.getAttribute("id");
            if (id) {
                document.querySelectorAll('#navbar a.content-link').forEach(link => {
                    link.classList.remove("text-[#2f9f77]");
                    if (link.getAttribute("href") === `#${id}`) {
                        link.classList.add("text-[#2f9f77]");
                    }
                });
            }
        }
    });

});

// 3. Menú hamburger para mobile
const menuBtn = document.getElementById("menu-btn");
const menuMobile = document.getElementById("menu-mobile");
if (menuBtn && menuMobile) {
    menuBtn.addEventListener("click", () => {
        menuMobile.classList.toggle("hidden");
    });
}

// 4. Scroll suave al hacer click en links del nav
document.querySelectorAll('a[href^="#"]').forEach(link => {
    link.addEventListener("click", function (e) {
        e.preventDefault();
        const href = this.getAttribute("href");
        if (href === "#") return;

        const destino = document.querySelector(href);
        if (destino) {
            destino.scrollIntoView({ behavior: "smooth" });
        }
        if (menuMobile && !menuMobile.classList.contains("hidden")) {
            menuMobile.classList.add("hidden"); // cerrar menú mobile
        }
    });
});

// 5. Animación de aparición al hacer scroll 
const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.classList.add("opacity-100", "translate-y-0");
            entry.target.classList.remove("opacity-0", "translate-y-8");

        }
    });
}, { threshold: 0.1, rootMargin: "0px 0px -50px 0px" });

// Inicializar el observer una vez cargado el DOM
document.addEventListener("DOMContentLoaded", () => {
    const elementosParaAnimar = document.querySelectorAll(".animate-on-scroll");
    elementosParaAnimar.forEach(el => {
        el.classList.add("opacity-0", "translate-y-8", "transition", "duration-700");
        observer.observe(el);
    });
});
