 $(document).ready(function () {
        $(".quantity-input").on("change", function () {
            let id_carrito = $(this).data("id");
            let cantidad = $(this).val();

            $.ajax({
                url: "actualizar_carrito.php",
                type: "POST",
                data: { id_carrito: id_carrito, cantidad: cantidad },
                success: function (response) {
                    location.reload(); // Puedes optimizar esto para actualizar solo los elementos necesarios
                },
                error: function () {
                    alert("Error al actualizar el carrito");
                }
            });
        });
    });