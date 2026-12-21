document.addEventListener("DOMContentLoaded", async () => {
  const container = document.getElementById("productDetail");
  if (!container) return;
  const id = new URLSearchParams(window.location.search).get("id");
  if (!id) { document.getElementById("statusMessage").textContent = "No product ID."; return; }

  try {
    const p = await getProduct(id);
    document.getElementById("statusMessage").textContent = "";
    container.innerHTML = `
      <article class="product-detail">
        <img class="product-detail-image" src="${p.image || 'images/placeholder.jpg'}" alt="${p.name}">
        <div>
          <p class="product-category">${p.category}</p>
          <h1>${p.name}</h1>
          <p class="product-partner">By ${p.partner}</p>
          <p class="product-detail-price">RM ${Number(p.price).toFixed(2)}</p>
          <p class="${p.stock > 0 ? 'stock-in' : 'stock-out'}">${p.stock > 0 ? `In stock (${p.stock} available)` : "Out of stock"}</p>
          <p class="product-detail-desc">${p.description}</p>
          <div class="form-group">
            <label>Quantity</label>
            <input type="number" id="qtyInput" value="1" min="1" max="${p.stock}" ${p.stock === 0 ? 'disabled' : ''}>
            <span class="error-message" id="qtyError"></span>
          </div>
          <button type="button" class="btn btn-primary" id="addBtn" ${p.stock === 0 ? 'disabled' : ''}>
            ${p.stock > 0 ? 'Add to Cart' : 'Out of Stock'}
          </button>
        </div>
      </article>
    `;

    document.getElementById("breadcrumb").innerHTML = `<a href="index.html">Home</a> › ${p.category} › ${p.name}`;

    document.getElementById("addBtn").addEventListener("click", () => {
      const qty = document.getElementById("qtyInput").value;
      const err = Validators.quantity(qty, p.stock);
      if (err) { document.getElementById("qtyError").textContent = err; return; }
      const res = Cart.add(p, parseInt(qty));
      if (res.ok) {
        const t = document.createElement("div");
        t.className = "toast show"; t.textContent = res.message;
        document.body.appendChild(t);
        setTimeout(() => t.remove(), 2000);
      }
    });
  } catch (err) {
    document.getElementById("statusMessage").textContent = "Error loading product.";
  }
});