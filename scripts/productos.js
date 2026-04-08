$(document).ready(function () {
            // Manejar el clic en el botón "Agregar al carrito"
            $('.cart-button').click(function () {
                const button = $(this);
                const productId = button.data('product-id');

                // Mostrar estado de carga
                button.addClass('loading');
                button.html('');

                // Enviar solicitud AJAX
                $.ajax({
                    url: 'agregar_carrito.php',
                    type: 'POST',
                    data: {
                        id_producto: productId
                    },
                    success: function (response) {
                        // Quitar estado de carga
                        button.removeClass('loading');

                        // Mostrar estado de éxito
                        button.addClass('success');
                        button.html('<i class="fas fa-check"></i> Agregado');

                        // Mostrar notificación
                        $('#cartNotification').addClass('show');

                        // Actualizar automáticamente el contador del carrito
                        updateCartCount();

                        // Después de 2 segundos, revertir el botón y ocultar la notificación
                        setTimeout(function () {
                            button.removeClass('success');
                            button.html('<i class="fas fa-shopping-cart"></i> Agregar al carrito');
                            $('#cartNotification').removeClass('show');
                        }, 2000);
                    },
                    error: function () {
                        // En caso de error
                        button.removeClass('loading');
                        button.html('<i class="fas fa-exclamation-triangle"></i> Error');

                        setTimeout(function () {
                            button.html('<i class="fas fa-shopping-cart"></i> Agregar al carrito');
                        }, 2000);
                    }
                });
            });

            // Función para actualizar el contador del carrito automáticamente
            function updateCartCount() {
                $.ajax({
                    url: 'obtener_cantidad_carrito.php', // Archivo PHP para obtener la cantidad actual del carrito
                    type: 'GET',
                    dataType: 'json', // Esperar respuesta en formato JSON
                    success: function (data) {
                        // Actualizar el número en el contador del carrito
                        $('#cartCount').text(data.total_items);

                        // Animación sutil al actualizar el contador
                        $('#cartCount').addClass('updated');
                        setTimeout(function () {
                            $('#cartCount').removeClass('updated');
                        }, 500);
                    },
                    error: function () {
                        console.error('Error al actualizar el contador del carrito');
                    }
                });
            }
        });
