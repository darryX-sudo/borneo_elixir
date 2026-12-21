const Cart = (() => {
  const CART_KEY = "borneo_elixir_cart";
  
  function load() {
    try { 
      return JSON.parse(localStorage.getItem(CART_KEY)) || []; 
    } catch { 
      return []; 
    }
  }
  
  function save(cart) {
    localStorage.setItem(CART_KEY, JSON.stringify(cart));
    const el = document.getElementById("cartCount");
    if (el) el.textContent = String(count());
    document.dispatchEvent(new CustomEvent("cart:updated", { detail: { cart } }));
  }
  
  function count() {
    return load().reduce((s, i) => s + i.quantity, 0);
  }
  
  return {
    get: () => load(),
    add: (product, qty = 1) => {
      const cart = load();
      const existing = cart.find(i => i.id === product.id);
      if (existing) {
        if (existing.quantity + qty > product.stock) return { ok: false, message: "Not enough stock." };
        existing.quantity += qty;
      } else {
        if (qty > product.stock) return { ok: false, message: "Not enough stock." };
        cart.push({ 
          id: product.id, 
          name: product.name, 
          price: Number(product.price), 
          image: product.image, 
          stock: Number(product.stock), 
          quantity: qty 
        });
      }
      save(cart);
      return { ok: true, message: `${product.name} added.` };
    },
    updateQuantity: (id, qty) => {
      const cart = load();
      const item = cart.find(i => i.id === id);
      if (!item || qty < 1 || qty > item.stock) return { ok: false };
      item.quantity = qty;
      save(cart);
      return { ok: true };
    },
    remove: (id) => {
      const newCart = load().filter(i => i.id !== id);
      save(newCart);
      return { ok: true };
    },
    clear: () => save([]),
    total: () => load().reduce((s, i) => s + i.price * i.quantity, 0),
    count: () => count(),
    formatRM: (n) => "RM " + Number(n).toFixed(2)
  };
})();

document.addEventListener("DOMContentLoaded", () => {
  const el = document.getElementById("cartCount");
  if (el) el.textContent = String(Cart.count());
});