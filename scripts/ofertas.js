 $(document).ready(function() {
    // Función para manejar el clic en el botón "Agregar al carrito"
    $('.cart-button').on('click', function() {
        const productId = $(this).data('product-id');
        const productName = $(this).closest('.product-card').find('.product-name').text();
        
        // Llamada AJAX para agregar al carrito
        $.ajax({
            url: 'agregar_carrito.php',
            type: 'POST',
            data: {
                id_producto: productId
            },
            success: function(response) {
                // Actualizar el contador del carrito
                updateCartCount();
                
                // Mostrar notificación con el nombre del producto
                $('#cartNotification span').text('¡' + productName + ' agregado al carrito!');
                $('#cartNotification').addClass('show');
                
                // Ocultar la notificación después de 3 segundos
                setTimeout(function() {
                    $('#cartNotification').removeClass('show');
                }, 3000);
            },
            error: function() {
                // Notificación de error
                $('#cartNotification span').text('Error al agregar el producto');
                $('#cartNotification i').removeClass('fa-check-circle').addClass('fa-times-circle');
                $('#cartNotification').addClass('show error');
                
                setTimeout(function() {
                    $('#cartNotification').removeClass('show error');
                    $('#cartNotification i').removeClass('fa-times-circle').addClass('fa-check-circle');
                }, 3000);
            }
        });
    });
    
    // Función para actualizar el contador del carrito
    function updateCartCount() {
        $.ajax({
            url: 'obtener_cantidad_carrito.php',
            type: 'GET',
            dataType: 'json',
            success: function(data) {
                // Actualizar el número en el contador
                $('#cartCount').text(data.total_items);
                
                // Añadir clase para la animación
                $('#cartCount').addClass('updated');
                
                // Quitar la clase después de completar la animación
                setTimeout(function() {
                    $('#cartCount').removeClass('updated');
                }, 500);
            }
        });
    }
});