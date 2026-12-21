async function getProducts({ q = "", category = "all", sort = "" } = {}) {
  const data = await fetchData("products.php", { q, category, sort });
  return data.products || [];
}

async function getProduct(id) {
  const data = await fetchData("product.php", { id });
  return data.product || data;
}

async function submitCheckout(payload) {
  const data = await fetchData("checkout.php", payload);
  if (!data.success) throw new Error(data.message || "Checkout failed");
  return data;
}