document.addEventListener('DOMContentLoaded', () => {
    const cart = [];
    const categories = ['Cuadernos', 'Plumas', 'Lápices', 'Accesorios'];

    // Renderizar categorías
    const categoriesList = document.getElementById('categories');
    categories.forEach(category => {
        const li = document.createElement('li');
        li.textContent = category;
        li.className = 'list-group-item';
        li.onclick = () => addToCart(category, Math.floor(Math.random() * 100) + 1); // Agregar con precio aleatorio
        categoriesList.appendChild(li);
    });

    // Agregar producto al carrito
    function addToCart(product, price) {
        cart.push({ product, price });
        renderCart();
    }

    // Renderizar carrito
    function renderCart() {
        const cartList = document.getElementById('cart');
        const totalPrice = document.getElementById('total-price');
        cartList.innerHTML = '';
        let total = 0;

        cart.forEach(item => {
            const li = document.createElement('li');
            li.className = 'list-group-item';
            li.textContent = `${item.product} - $${item.price}`;
            cartList.appendChild(li);
            total += item.price;
        });

        totalPrice.textContent = `Total: $${total.toFixed(2)}`;
    }

    // Generar PDF
    document.getElementById('generate-pdf').addEventListener('click', () => {
        const doc = new jspdf.jsPDF();
        doc.text("Recibo de Compras", 10, 10);
        cart.forEach((item, index) => {
            doc.text(`${index + 1}. ${item.product} - $${item.price}`, 10, 20 + index * 10);
        });
        const total = cart.reduce((sum, item) => sum + item.price, 0);
        doc.text(`Total: $${total.toFixed(2)}`, 10, 30 + cart.length * 10);
        doc.save("recibo.pdf");
    });
});
