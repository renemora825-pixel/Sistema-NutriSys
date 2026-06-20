// Array global para simular la base de datos de mensajes en el ciente
const baseDeDatosContactos = [];

document.addEventListener("DOMContentLoaded", () => {
  const formContacto = document.getElementById("form-contacto");
  if (!formContacto) return;

  formContacto.addEventListener("submit", function (e) {
    e.preventDefault();
    let valido = true;

    // Validar nombre (mínimo 3 caracteres)
    const nombre = document.getElementById("nombre").value.trim();
    const errorNombre = document.getElementById("error-nombre");
    if (nombre.length < 3) {
      errorNombre.textContent = "El nombre debe tener al menos 3 caracteres.";
      errorNombre.classList.remove("hidden");
      valido = false;
    } else {
      errorNombre.classList.add("hidden");
    }

    // Validar email (formato válido)
    const email = document.getElementById("email").value.trim();
    const errorEmail = document.getElementById("error-email");
    const regexEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!regexEmail.test(email)) {
      errorEmail.textContent = "Ingresa un correo electrónico válido.";
      errorEmail.classList.remove("hidden");
      valido = false;
    } else {
      errorEmail.classList.add("hidden");
    }

    // Validar rol seleccionado
    const rol = document.getElementById("rol").value;
    const errorRol = document.getElementById("error-rol");
    if (!rol) {
      errorRol.textContent = "Selecciona un rol de interés.";
      errorRol.classList.remove("hidden");
      valido = false;
    } else {
      errorRol.classList.add("hidden");
    }

    // Validar mensaje (mínimo 10 caracteres)
    const mensaje = document.getElementById("mensaje").value.trim();
    const errorMensaje = document.getElementById("error-mensaje");
    if (mensaje.length < 10) {
      errorMensaje.textContent = "El mensaje debe tener al menos 10 caracteres.";
      errorMensaje.classList.remove("hidden");
      valido = false;
    } else {
      errorMensaje.classList.add("hidden");
    }

    // 
    if (valido) {
      // 1. Manipulación de array de objetos (Simular inserción a BD)
      const nuevoContacto = {
        id: Date.now(),
        nombre: nombre,
        email: email,
        rol: rol,
        mensaje: mensaje,
        fecha: new Date().toLocaleString()
      };

      baseDeDatosContactos.push(nuevoContacto);
      // Imprime array en consola para demostrar simulacion de bd
      console.log("📦 Datos guardados en Array (Simulación BD):", baseDeDatosContactos);

      // Feedback visual: Estado de 'Cargando' en el botón
      const btnSubmit = formContacto.querySelector("button[type='submit']");
      const textoOriginal = btnSubmit.innerHTML;
      btnSubmit.innerHTML = `<svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-white inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> Enviando...`;
      btnSubmit.disabled = true;
      btnSubmit.classList.add("opacity-70", "cursor-not-allowed");

      // 2. Uso de Fetch API (Simulando una petición POST hacia el servidor)
      // Usamos JSONPlaceholder
      fetch('https://jsonplaceholder.typicode.com/posts', {
        method: 'POST',
        body: JSON.stringify(nuevoContacto),
        headers: {
          'Content-type': 'application/json; charset=UTF-8',
        },
      })
        .then(response => response.json())
        .then(data => {
          // Demostrando recepción exitosa de la API
          console.log("🌐 Respuesta exitosa de Fetch API:", data);

          // Restaurar estado del botón
          btnSubmit.innerHTML = textoOriginal;
          btnSubmit.disabled = false;
          btnSubmit.classList.remove("opacity-70", "cursor-not-allowed");

          // Mostrar mensaje de éxito real del DOM
          formContacto.reset();
          const msjExito = document.getElementById("exito-mensaje");
          msjExito.classList.remove("hidden");

          setTimeout(() => {
            msjExito.classList.add("hidden");
          }, 5000);
        })
        .catch(error => {
          console.error("❌ Error en Fetch API:", error);
          btnSubmit.innerHTML = textoOriginal;
          btnSubmit.disabled = false;
          btnSubmit.classList.remove("opacity-70", "cursor-not-allowed");
          alert("Ocurrió un error de conexión al enviar el formulario.");
        });
    }
  });
});
