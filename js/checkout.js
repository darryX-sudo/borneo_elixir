document.addEventListener("DOMContentLoaded", () => {
  const form = document.getElementById("checkoutForm");
  if (!form) return;

  // --- 1. ENFORCE LOGIN (F3 Requirement) ---
  const isLoggedIn = localStorage.getItem("isLoggedIn") === "true";
  if (!isLoggedIn) {
    // Redirect to login, and tell login to send them back to checkout when done
    window.location.href = "login.html?redirect=checkout.html";
    return;
  }

  const status = document.getElementById("formStatus");
  const cart = Cart.get();

  // --- AUTO-FILL DELIVERY DETAILS FROM REGISTRATION ---
  const savedUser = JSON.parse(localStorage.getItem("user"));
  if (savedUser) {
    if (savedUser.name) document.getElementById("fullName").value = savedUser.name;
    if (savedUser.email) document.getElementById("email").value = savedUser.email;
    if (savedUser.phone) document.getElementById("phone").value = savedUser.phone;
    if (savedUser.address) document.getElementById("address").value = savedUser.address;
    if (savedUser.postcode) document.getElementById("postcode").value = savedUser.postcode;
    if (savedUser.city) document.getElementById("city").value = savedUser.city;
    if (savedUser.state) document.getElementById("state").value = savedUser.state;
  }
  // ----------------------------------------------------

  // --- 2. CHECK IF CART IS EMPTY ---
  if (cart.length === 0) {
    status.textContent = "Your cart is empty. Redirecting...";
    setTimeout(() => window.location.href = "index.html", 1500);
    return;
  }

  // --- 3. RENDER ORDER SUMMARY ---
  const summary = document.getElementById("orderSummary");
  let summaryHTML = "<h2>Order Summary</h2>";
  cart.forEach(item => {
    summaryHTML += `
      <div class="line">
        <span>${item.name} (x${item.quantity})</span>
        <span>${Cart.formatRM(item.price * item.quantity)}</span>
      </div>`;
  });
  summaryHTML += `
    <div class="grand">
      <span>Total</span>
      <span>${Cart.formatRM(Cart.total())}</span>
    </div>`;
  summary.innerHTML = summaryHTML;

  // --- 4. SETUP CLIENT-SIDE VALIDATION ---
  const fields = ["fullName", "email", "phone", "address", "postcode", "city", "state"];
  const runners = {};
  
  fields.forEach(id => {
    runners[id] = bindFieldValidation(
      document.getElementById(id), 
      Validators[id], 
      document.getElementById(id + "Error")
    );
  });

  // --- 5. HANDLE FORM SUBMISSION ---
  form.addEventListener("submit", async (e) => {
    e.preventDefault();
    status.textContent = "";

    let valid = true;
    Object.values(runners).forEach(run => { if (!run()) valid = false; });

    if (!valid) {
      status.textContent = "Please fix the errors above before placing the order.";
      status.style.color = "#f87171";
      return;
    }

    const submitBtn = form.querySelector('button[type="submit"]');
    submitBtn.disabled = true;
    submitBtn.textContent = "Processing...";

    const payload = {
      items: cart.map(i => ({ id: i.id, quantity: i.quantity })),
      delivery: {
        name: document.getElementById("fullName").value,
        email: document.getElementById("email").value,
        phone: document.getElementById("phone").value,
        address: document.getElementById("address").value,
        postcode: document.getElementById("postcode").value,
        city: document.getElementById("city").value,
        state: document.getElementById("state").value
      }
    };

    try {
      // This calls api.js -> fetchData("checkout.php")
      const res = await submitCheckout(payload);
      
      // --- 6. SUCCESS SCREEN ---
      const overlay = document.createElement("div");
      overlay.style.position = "fixed";
      overlay.style.top = "0"; overlay.style.left = "0"; 
      overlay.style.width = "100%"; overlay.style.height = "100%";
      overlay.style.background = "rgba(12, 13, 16, 0.95)";
      overlay.style.display = "flex";
      overlay.style.flexDirection = "column";
      overlay.style.alignItems = "center";
      overlay.style.justifyContent = "center";
      overlay.style.zIndex = "1000";
      overlay.innerHTML = `
        <h1 style="color: #4ade80; font-size: 2.5rem; margin-bottom: 0.5rem;">✓ Order Successful</h1>
        <p style="color: #fff; font-size: 1.2rem; margin-bottom: 0.5rem;">Order ID: ${res.order_id}</p>
        <p style="color: #b0b6c2; margin-bottom: 2rem;">A receipt has been sent to your email.</p>
        <a href="index.html" class="btn btn-primary" style="text-decoration: none;">Return to Homepage</a>
      `;
      document.body.appendChild(overlay);
      
      // Clear the cart now that the order is placed
      Cart.clear();

    } catch (err) {
      status.textContent = `Error: ${err.message}`;
      status.style.color = "#f87171";
      submitBtn.disabled = false;
      submitBtn.textContent = "Place Order";
    }
  });
});