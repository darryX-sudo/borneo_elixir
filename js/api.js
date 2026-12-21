async function fetchData(endpoint, params = {}) {
  await new Promise(r => setTimeout(r, 150));

  if (endpoint === "products.php") {
    let products = [...MOCK_PRODUCTS];
    if (params.q) {
      const q = params.q.toLowerCase();
      products = products.filter(p => p.name.toLowerCase().includes(q) || p.description.toLowerCase().includes(q));
    }
    if (params.category && params.category !== "all") {
      products = products.filter(p => p.category === params.category);
    }
    if (params.sort === "price_asc") products.sort((a, b) => a.price - b.price);
    if (params.sort === "price_desc") products.sort((a, b) => b.price - a.price);
    
    return { products, total: products.length };
  }

  if (endpoint === "product.php") {
    const product = MOCK_PRODUCTS.find(p => p.id === Number(params.id));
    if (!product) throw new Error("Product not found");
    return { product };
  }

  if (endpoint === "checkout.php") {
    return { success: true, order_id: "BE-" + Date.now(), status: "Pending" };
  }

if (endpoint === "dashboard.php") {
  const queryParams = new URLSearchParams();

  if (params.start_date) {
    queryParams.append("start_date", params.start_date);
  }

  if (params.end_date) {
    queryParams.append("end_date", params.end_date);
  }

  if (params.category_id && params.category_id !== "all") {
    queryParams.append("category_id", params.category_id);
  }

  const queryString = queryParams.toString();

  const dashboardUrl = queryString
    ? `admin.php?action=dashboard&${queryString}`
    : "admin.php?action=dashboard";

  const response = await fetch(dashboardUrl, {
    method: "GET",
    headers: {
      "Accept": "application/json"
    }
  });

  if (!response.ok) {
    throw new Error(
      `Dashboard request failed. HTTP ${response.status}`
    );
  }

  return await response.json();
}

  return { success: true, products: [] };
}