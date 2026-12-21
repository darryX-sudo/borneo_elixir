document.addEventListener("DOMContentLoaded", () => {
  const container = document.getElementById("cartItems");
  const summary = document.getElementById("cartSummary");
  if (!container) return;

  function render() {
    const cart = Cart.get();
    container.innerHTML = "";
    
    if (cart.length === 0) {
      container.innerHTML = "<p>Your cart is empty. <a href='index.php' style='color: var(--accent)'>Go shopping</a></p>";
      if (summary) summary.innerHTML = ""; 
      return;
    }

    cart.forEach(item => {
      const row = document.createElement("div");
      row.className = "cart-item";

      const img = document.createElement("img");
      img.className = "cart-item-image";
      img.src = item.image || "images/placeholder.jpg";
      img.alt = item.name;

      const info = document.createElement("div");
      info.className = "cart-item-info";

      const name = document.createElement("h3");
      name.textContent = item.name;

      const price = document.createElement("p");
      price.className = "muted";
      price.textContent = `${Cart.formatRM(item.price)} each`;

      const qtyControls = document.createElement("div");
      qtyControls.className = "cart-qty";

      const btnMinus = document.createElement("button");
      btnMinus.textContent = "−";
      btnMinus.addEventListener("click", () => {
        if (item.quantity > 1) {
          Cart.updateQuantity(item.id, item.quantity - 1);
        } else {
          Cart.remove(item.id);
        }
      });

      const qtySpan = document.createElement("span");
      qtySpan.textContent = item.quantity;

      const btnPlus = document.createElement("button");
      btnPlus.textContent = "+";
      btnPlus.addEventListener("click", () => {
        const res = Cart.updateQuantity(item.id, item.quantity + 1);
        if (!res.ok) alert("Cannot add more. Max stock reached.");
      });

      qtyControls.append(btnMinus, qtySpan, btnPlus);
      info.append(name, price, qtyControls);

      const lineTotal = document.createElement("p");
      lineTotal.className = "cart-line-total";
      lineTotal.textContent = Cart.formatRM(item.price * item.quantity);

      const btnRemove = document.createElement("button");
      btnRemove.className = "btn btn-secondary";
      btnRemove.textContent = "Remove";
      btnRemove.addEventListener("click", () => {
        Cart.remove(item.id);
      });

      row.append(img, info, lineTotal, btnRemove);
      container.appendChild(row);
    });

    if (summary) {
      summary.innerHTML = `
        <p class="cart-total">Estimated Total: <strong>${Cart.formatRM(Cart.total())}</strong></p>
        <a href="checkout.php" class="btn btn-primary" style="text-align: center; text-decoration: none;">Proceed to Checkout</a>
      `;
    }
  }

  render();
  document.addEventListener("cart:updated", render);
});