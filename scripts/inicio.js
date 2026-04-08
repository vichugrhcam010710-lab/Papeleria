// Lógica para el menú hamburguesa
        const menuIcon = document.getElementById('menu-icon');
        const menuCategorias = document.getElementById('menu-categorias');

        menuIcon.addEventListener('click', () => {
            menuCategorias.style.display = (menuCategorias.style.display === 'block') ? 'none' : 'block';
        });

        // Cerrar el menú haciendo clic fuera de él
        document.addEventListener('click', (e) => {
            if (!menuIcon.contains(e.target) && !menuCategorias.contains(e.target)) {
                menuCategorias.style.display = 'none';
            }
        });

        document.addEventListener('DOMContentLoaded', function () {
            // Obtener todos los botones de "Añadir al carrito"
            const addToCartButtons = document.querySelectorAll('.add-to-cart-btn');

            // Contador del carrito en el header
            const cartCounter = document.getElementById('cart-count');

            // Agregar evento de clic a cada botón
            addToCartButtons.forEach(button => {
                button.addEventListener('click', function () {
                    const productId = this.getAttribute('data-id');
                    const productName = this.getAttribute('data-name');

                    // Agregar clase para la animación
                    this.classList.add('adding');

                    // Crear objeto FormData para enviar al servidor
                    const formData = new FormData();
                    formData.append('id_producto', productId);

                    // Realizar petición AJAX
                    fetch('agregar_carrito.php', {
                        method: 'POST',
                        body: formData
                    })
                        .then(response => {
                            if (!response.ok) {
                                throw new Error('Error en la respuesta del servidor');
                            }
                            return response.text();
                        })
                        .then(data => {
                            // Mostrar notificación
                            showNotification(`¡${productName} ha sido añadido al carrito!`);

                            // Actualizar contador del carrito
                            updateCartCounter();

                            // Quitar la clase de animación después de un tiempo
                            setTimeout(() => {
                                this.classList.remove('adding');
                            }, 500);
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            showNotification('Error al añadir el producto al carrito', 'error');
                        });
                });
            });

            // Función para mostrar notificación
            function showNotification(message, type = 'success') {
                const notification = document.getElementById('cartNotification');
                const notificationMessage = document.getElementById('notificationMessage');

                // Configurar el mensaje
                notificationMessage.textContent = message;

                // Cambiar estilo según el tipo de notificación
                if (type === 'error') {
                    notification.style.backgroundColor = '#f44336';
                    notification.querySelector('i').className = 'fas fa-exclamation-circle';
                } else {
                    notification.style.backgroundColor = '#4CAF50';
                    notification.querySelector('i').className = 'fas fa-check-circle';
                }

                // Mostrar la notificación
                notification.classList.add('show');

                // Ocultar después de 3 segundos
                setTimeout(() => {
                    notification.classList.remove('show');
                }, 3000);
            }

            // Función para actualizar el contador del carrito
            function updateCartCounter() {
                fetch('contadorCarrito.php')
                    .then(response => response.json())
                    .then(data => {
                        // Actualizar el contador en la interfaz
                        cartCounter.textContent = data.total || 0;
                    })
                    .catch(error => {
                        console.error('Error al actualizar el contador del carrito:', error);
                    });
            }
        });

        // Lógica mejorada para el carrusel
        const carrusel = document.getElementById('carrusel');
        const imagenes = document.querySelectorAll('#carrusel img');
        const categoriaTitulo = document.getElementById('categoria-titulo');
        const categoriaDescripcion = document.querySelector('.categoria-descripcion');
        const flechaIzquierda = document.querySelector('.flecha.izquierda');
        const flechaDerecha = document.querySelector('.flecha.derecha');
        const indicatorsContainer = document.querySelector('.carousel-indicators');
        let indiceActual = 0;
        let intervalID;

        // Crear indicadores para el carrusel
        imagenes.forEach((_, index) => {
            const indicator = document.createElement('div');
            indicator.classList.add('indicator');
            if (index === 0) indicator.classList.add('active');
            indicator.addEventListener('click', () => {
                indiceActual = index;
                mostrarImagen(indiceActual);
                resetInterval();
            });
            indicatorsContainer.appendChild(indicator);
        });

        // Función para mostrar la imagen actual
        function mostrarImagen(indice) {
            imagenes.forEach((img, i) => {
                img.classList.remove('active');
                document.querySelectorAll('.indicator')[i].classList.remove('active');
            });

            imagenes[indice].classList.add('active');
            document.querySelectorAll('.indicator')[indice].classList.add('active');

            categoriaTitulo.textContent = imagenes[indice].dataset.titulo;
            categoriaDescripcion.textContent = imagenes[indice].dataset.descripcion;

            // Si es una categoría (tiene id), agregar enlace para ver productos
            const categoriaId = imagenes[indice].dataset.id;
            if (categoriaId) {
                // Si no existe el botón, crearlo
                if (!document.querySelector('.categoria-link-btn')) {
                    const linkBtn = document.createElement('a');
                    linkBtn.className = 'categoria-link-btn';
                    linkBtn.innerHTML = '<i class="fas fa-arrow-right"></i> Ver productos';
                    document.querySelector('.categoria-overlay').appendChild(linkBtn);
                }

                const linkBtn = document.querySelector('.categoria-link-btn');
                linkBtn.href = `productos.php?categoria=${categoriaId}`;
                linkBtn.style.display = 'inline-flex';
            } else {
                // Si no es una categoría, ocultar el botón si existe
                const linkBtn = document.querySelector('.categoria-link-btn');
                if (linkBtn) {
                    linkBtn.style.display = 'none';
                }
            }
        }

        // Función para resetear el intervalo del carrusel
        function resetInterval() {
            clearInterval(intervalID);
            intervalID = setInterval(() => {
                indiceActual = (indiceActual + 1) % imagenes.length;
                mostrarImagen(indiceActual);
            }, 5000);
        }

        // Eventos para los botones de navegación
        flechaIzquierda.addEventListener('click', () => {
            indiceActual = (indiceActual - 1 + imagenes.length) % imagenes.length;
            mostrarImagen(indiceActual);
            resetInterval();
        });

        flechaDerecha.addEventListener('click', () => {
            indiceActual = (indiceActual + 1) % imagenes.length;
            mostrarImagen(indiceActual);
            resetInterval();
        });

        // Iniciar el carrusel automático
        resetInterval();

        // Lógica para el buscador
        document.getElementById('boton-busqueda').addEventListener('click', () => {
            const query = document.getElementById('busqueda').value.trim();
            if (query) {
                window.location.href = `buscar.php?query=${encodeURIComponent(query)}`;
            }
        });

        // También permitir búsqueda con Enter
        document.getElementById('busqueda').addEventListener('keyup', (e) => {
            if (e.key === 'Enter') {
                const query = document.getElementById('busqueda').value.trim();
                if (query) {
                    window.location.href = `buscar.php?query=${encodeURIComponent(query)}`;
                }
            }
        });

        // Funcionalidad del modal
        function showModal(imgElement) {
            const modal = document.getElementById('imageModal');
            const modalImg = document.getElementById('modalImg');
            const caption = document.getElementById('caption');

            modal.style.display = 'block';
            modalImg.src = imgElement.src;
            caption.textContent = imgElement.alt;
        }

        // Cerrar el modal
        const modal = document.getElementById('imageModal');
        const closeModal = document.querySelector('.close');
        closeModal.onclick = function () {
            modal.style.display = 'none';
        };

        // Cerrar modal al hacer clic fuera de la imagen
        window.onclick = function (event) {
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        };

        document.addEventListener('DOMContentLoaded', function () {
            const adminLink = document.getElementById('admin-link');
            const modal = document.getElementById('modal');
            const closeModal = document.getElementById('closeModal');
            const validateButton = document.getElementById('validateButton');
            const errorMessage = document.getElementById('error-message');
            const claveAccesoInput = document.getElementById('clave_acceso');

            // Mostrar el modal al hacer clic en "Administradores"
            adminLink.addEventListener('click', function (event) {
                event.preventDefault();
                modal.style.display = 'flex';
            });

            // Cerrar el modal
            closeModal.addEventListener('click', function () {
                modal.style.display = 'none';
                errorMessage.style.display = 'none'; // Ocultar mensaje de error
                claveAccesoInput.value = ""; // Limpiar el campo de entrada
            });

            // Validar el código de acceso al hacer clic en el botón "Validar"
            validateButton.addEventListener('click', async function () {
                const claveAcceso = claveAccesoInput.value;

                if (!claveAcceso) {
                    errorMessage.textContent = "Por favor, ingresa un código de acceso.";
                    errorMessage.style.display = 'block';
                    return;
                }

                try {
                    const response = await fetch('validarCodigo.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `clave_acceso=${encodeURIComponent(claveAcceso)}`
                    });

                    const result = await response.json();

                    if (result.status === "success") {
                        // Redirigir si el código es válido
                        window.location.href = 'admin/login.php';
                    } else {
                        // Mostrar el mensaje de error en el modal
                        errorMessage.textContent = result.message || "Código inválido.";
                        errorMessage.style.display = 'block';
                    }
                } catch (error) {
                    errorMessage.textContent = "Hubo un error al validar el código. Inténtalo de nuevo.";
                    errorMessage.style.display = 'block';
                }
            });
        });

        // Permitir enviar el formulario al presionar Enter
        document.getElementById("clave_acceso").addEventListener("keypress", function (event) {
            if (event.key === "Enter") {
                event.preventDefault(); // Evitar que se recargue la página
                document.getElementById("validateButton").click(); // Simular clic en el botón "Validar"
            }
        });