function renderGaleria(filtro = "Todos") {
  const contenedor = document.getElementById("galeria-container");
  if (!contenedor) return;
  contenedor.innerHTML = "";

  const datos = filtro === "Todos"
    ? funcionalidades
    : funcionalidades.filter(f => f.categoria === filtro);

  datos.forEach((item, index) => {
    const tarjeta = document.createElement("div");
    tarjeta.classList.add(
      "bg-white", "rounded-2xl", "shadow-lg", "p-6",
      "flex", "flex-col", "gap-3", "transition", "duration-300",
      "hover:shadow-xl", "hover:-translate-y-1", "opacity-0"
    );
    tarjeta.innerHTML = `
      <div class="text-4xl line-height-none mb-2" style="color: ${item.color}">${item.icono}</div>
      <span class="text-xs font-semibold uppercase tracking-wider text-[#4ab78f]">${item.categoria}</span>
      <h3 class="font-[Poppins] font-bold text-lg text-gray-800">${item.titulo}</h3>
      <p class="text-gray-500 text-sm leading-relaxed">${item.descripcion}</p>
    `;

    // Animación de entrada escalonada
    setTimeout(() => {
      tarjeta.classList.remove("opacity-0");
      tarjeta.classList.add("opacity-100", "transition-opacity", "duration-500");
    }, index * 100);

    contenedor.appendChild(tarjeta);
  });
}

// Configuración de los botones de filtro
document.addEventListener("DOMContentLoaded", () => {
  const botones = document.querySelectorAll(".filtro-btn");
  botones.forEach(btn => {
    btn.addEventListener("click", (e) => {
      // Remover estilos activos
      botones.forEach(b => {
        b.classList.remove("bg-[#2f9f77]", "text-white");
        b.classList.add("bg-gray-100", "text-gray-700");
      });
      // Aplicar estilo activo
      const btnClick = e.currentTarget;
      btnClick.classList.remove("bg-gray-100", "text-gray-700");
      btnClick.classList.add("bg-[#2f9f77]", "text-white");

      // Renderizar galeria filtrada
      renderGaleria(btnClick.dataset.categoria);
    });
  });

  // Renderizado inicial
  if (typeof funcionalidades !== 'undefined') {
    renderGaleria("Todos");
  }
});
