
const BACKEND_API_URL = "api/products.php";

const state = {
  cart: []
};

const dom = {
  navToggle: document.getElementById("navToggle"),
  primaryNav: document.getElementById("primaryNav"),
  searchInput: document.getElementById("searchInput"),
  categorySelect: document.getElementById("categorySelect"),
  resetFiltersBtn: document.getElementById("resetFiltersBtn"),
  statusMessage: document.getElementById("statusMessage"),
  productGrid: document.getElementById("productGrid"),
  cartCount: document.getElementById("cartCount"),
  cartList: document.getElementById("cartList"),
  cartTotal: document.getElementById("cartTotal")
};

function setupMobileNav() {
  const navToggle = document.getElementById("navToggle");
  const navigation =
    document.getElementById("primaryNav") ||
    document.getElementById("adminNav");

  if (!navToggle || !navigation) return;

  navToggle.addEventListener("click", () => {
    const isOpen = navigation.classList.toggle("is-open");
    navToggle.setAttribute("aria-expanded", String(isOpen));
  });
}

function buildEndpointUrl(query, category) {
  const params = new URLSearchParams();

  if (query.trim() !== "") {
    params.set("q", query.trim());
  }

  if (category !== "all") {
    params.set("category", category);
  }

  const queryString = params.toString();

  return queryString
    ? `${BACKEND_API_URL}?${queryString}`
    : BACKEND_API_URL;
}

async function fetchJsonFromEndpoint(query, category) {
  const data = await fetchData("products.php", {
    q: query,
    category: category === "all" ? "" : category
  });

  return Array.isArray(data) ? data : data.products || [];
}

function renderProducts(products) {
  dom.productGrid.textContent = "";

  if (products.length === 0) {
    const emptyMsg = document.createElement("p");
    emptyMsg.className = "muted";
    emptyMsg.textContent = "No matching products found.";

    dom.productGrid.appendChild(emptyMsg);
    return;
  }

  const fragment = document.createDocumentFragment();

  products.forEach((product) => {
    const card = document.createElement("article");
    card.className = "product-card";
    card.style.cursor = "pointer";

    card.addEventListener("click", () => {
      window.location.href = `product.html?id=${product.id}`;
    });

    // Product image
    const productImage = document.createElement("img");
    productImage.className = "product-image";
    productImage.src = product.image;
    productImage.alt = product.name;
    productImage.loading = "lazy";

    productImage.addEventListener("error", () => {
      productImage.style.display = "none";
      console.error("Unable to load product image:", product.image);
    });

    // Product information
    const topBlock = document.createElement("div");

    const catEl = document.createElement("p");
    catEl.className = "product-category";
    catEl.textContent = product.category;

    const titleEl = document.createElement("h3");
    titleEl.className = "product-title";
    titleEl.textContent = product.name;

    const partnerEl = document.createElement("p");
    partnerEl.className = "product-partner";
    partnerEl.textContent = `Partner: ${product.partner}`;

    const descEl = document.createElement("p");
    descEl.className = "product-desc";
    descEl.textContent = product.description;

    topBlock.append(
      catEl,
      titleEl,
      partnerEl,
      descEl
    );

    // Product price and cart button
    const footerBlock = document.createElement("div");
    footerBlock.className = "product-footer";

    const priceEl = document.createElement("span");
    priceEl.className = "product-price";
    priceEl.textContent =
      `RM ${Number(product.price).toFixed(2)}`;

    const addBtn = document.createElement("button");
    addBtn.type = "button";
    addBtn.className = "btn btn-primary";
    addBtn.textContent = "Add to Cart";

    addBtn.addEventListener("click", (e) => {
      e.stopPropagation();

      const res = Cart.add(product, 1);

      if (!res.ok) {
        alert(res.message);
      } else {
        const toast = document.createElement("div");
        toast.className = "toast show";
        toast.textContent = res.message;

        document.body.appendChild(toast);

        setTimeout(() => toast.remove(), 2000);
      }
    });

    footerBlock.append(priceEl, addBtn);

    // Add image, information and footer to card
    card.append(
      productImage,
      topBlock,
      footerBlock
    );

    fragment.appendChild(card);
  });

  dom.productGrid.appendChild(fragment);
}


function renderCart() {
  // Update the cart counter in the navigation
  if (!dom.cartCount) return;

  const cart = Cart.get();

  dom.cartCount.textContent = String(Cart.count());

  // The homepage no longer has a cart preview.
  // Stop here if its elements do not exist.
  if (!dom.cartList || !dom.cartTotal) {
    return;
  }

  // The following is retained for pages that still use a cart preview.
  dom.cartList.textContent = "";

  if (cart.length === 0) {
    const li = document.createElement("li");
    li.className = "empty-cart";
    li.textContent = "No items added yet.";

    dom.cartList.appendChild(li);
    dom.cartTotal.textContent = "0.00";
    return;
  }

  cart.forEach((item) => {
    const li = document.createElement("li");

    li.textContent =
      `${item.name} (x${item.quantity}) — ` +
      `${Cart.formatRM(item.price * item.quantity)}`;

    dom.cartList.appendChild(li);
  });

  dom.cartTotal.textContent = Cart.total().toFixed(2);
}


async function loadAndUpdateProducts() {
  const query = dom.searchInput.value;
  const category = dom.categorySelect.value;

  dom.statusMessage.textContent = "Fetching products...";

  try {
    const items = await fetchJsonFromEndpoint(
      query,
      category
    );

    renderProducts(items);

    dom.statusMessage.textContent =
      `Showing ${items.length} item(s).`;

  } catch (err) {
    dom.productGrid.textContent = "";

    dom.statusMessage.textContent =
      `Unable to load products from endpoint (${err.message}).`;

    console.error("Product loading error:", err);
  }
}

function bindEvents() {
  dom.searchInput.addEventListener(
    "input",
    loadAndUpdateProducts
  );

  dom.categorySelect.addEventListener(
    "change",
    loadAndUpdateProducts
  );

  dom.resetFiltersBtn.addEventListener("click", () => {
    dom.searchInput.value = "";
    dom.categorySelect.value = "all";

    loadAndUpdateProducts();
  });
}

document.addEventListener("DOMContentLoaded", () => {
  setupMobileNav();

  if (document.getElementById("productGrid")) {
    bindEvents();
    renderCart();
    loadAndUpdateProducts();
  }

  document.addEventListener(
    "cart:updated",
    renderCart
  );
});
