// Ocultar la pantalla de carga cuando la página termine de cargar
window.addEventListener('load', function() {
    const pageTransition = document.querySelector('.page-transition');
    setTimeout(function() {
        pageTransition.style.opacity = '0';
        setTimeout(function() {
            pageTransition.style.display = 'none';
        }, 500);
    }, 400);
});

// Mostrar la pantalla de carga cuando se haga clic en un enlace
document.querySelectorAll('a, form').forEach(element => {
    element.addEventListener('click', function() {
        const pageTransition = document.querySelector('.page-transition');
        const loader = document.querySelector('.loader');
        
        if (!this.classList.contains('no-loader')) {
            pageTransition.style.display = 'flex';
            loader.style.display = 'block';
            setTimeout(function() {
                pageTransition.style.opacity = '1';
            }, 10);
        }
    });
});

document.addEventListener('DOMContentLoaded', function() {
    // Seleccionar todos los botones de añadir al carrito
    const cartButtons = document.querySelectorAll('.cart-button');
    
    // Añadir evento click a cada botón
    cartButtons.forEach(button => {
        button.addEventListener('click', function() {
            const productId = this.getAttribute('data-id');
            const productName = this.getAttribute('data-name');
            
            // Aplicar animación al botón
            this.classList.add('adding');
            
            // Preparar datos para enviar
            const formData = new FormData();
            formData.append('id_producto', productId);
            
            // Petición AJAX para agregar al carrito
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
                // Mostrar notificación de éxito
                showNotification(`¡${productName} ha sido añadido al carrito!`);
                
                // Actualizar el contador del carrito
                updateCartCount();

                // Quitar la animación del botón después de un tiempo
                setTimeout(() => {
                    this.classList.remove('adding');
                }, 500);
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error al añadir el producto', 'error');
            });
        });
    });
    
    // Función para mostrar la notificación
    function showNotification(message, type = 'success') {
        const notification = document.getElementById('cartNotification');
        const notificationMessage = document.getElementById('notificationMessage');
        
        // Configurar el mensaje
        notificationMessage.textContent = message;
        
        // Configurar el tipo de notificación (éxito o error)
        if (type === 'error') {
            notification.style.backgroundColor = '#f44336';
            notification.querySelector('i').className = 'fas fa-exclamation-circle';
        } else {
            notification.style.backgroundColor = '#4CAF50';
            notification.querySelector('i').className = 'fas fa-check-circle';
        }
        
        // Mostrar la notificación
        notification.classList.add('show');
        
        // Ocultar la notificación después de 3 segundos
        setTimeout(() => {
            notification.classList.remove('show');
        }, 3000);
    }

    // Función para actualizar el contador del carrito
    function updateCartCount() {
        fetch('obtener_cantidad_carrito.php', {
            method: 'GET',
        })
        .then(response => response.json())
        .then(data => {
            // Actualizar el número en el contador
            document.getElementById('cartCount').textContent = data.total_items;

            // Añadir clase para la animación
            const cartCount = document.getElementById('cartCount');
            cartCount.classList.add('updated');

            // Quitar la clase después de completar la animación
            setTimeout(() => {
                cartCount.classList.remove('updated');
            }, 500);
        })
        .catch(error => {
            console.error('Error al actualizar el contador del carrito:', error);
        });
    }
});
