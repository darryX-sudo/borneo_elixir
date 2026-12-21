document.addEventListener("DOMContentLoaded", () => {
  const regForm = document.getElementById("registerForm");
  const logForm = document.getElementById("loginForm");

  // --- SHOW PASSWORD TOGGLE ---
  const showPasswordToggle = document.getElementById("showPasswordToggle");
  if (showPasswordToggle) {
    showPasswordToggle.addEventListener("change", (e) => {
      const type = e.target.checked ? "text" : "password";
      const pwInput = document.getElementById("password");
      const confirmInput = document.getElementById("confirmPassword");
      
      if (pwInput) pwInput.type = type;
      if (confirmInput) confirmInput.type = type;
    });
  }

  // --- REGISTRATION LOGIC ---
  if (regForm) {
    const fields = ["fullName", "email", "phone", "address", "postcode", "city", "state", "password"];
    const runners = {};
    
    fields.forEach(id => {
      runners[id] = bindFieldValidation(
        document.getElementById(id), Validators[id], document.getElementById(id + "Error")
      );
    });

    // Special validation for confirm password
    const confirmInput = document.getElementById("confirmPassword");
    const confirmError = document.getElementById("confirmPasswordError");
    const confirmRunner = bindFieldValidation(
      confirmInput, 
      (val) => Validators.confirmPassword(document.getElementById("password").value, val), 
      confirmError
    );

    regForm.addEventListener("submit", (e) => {
      e.preventDefault();
      let valid = true;
      
      Object.values(runners).forEach(run => { if (!run()) valid = false; });
      if (!confirmRunner()) valid = false;

      if (!valid) {
        document.getElementById("statusMessage").textContent = "Please fix the errors above.";
        document.getElementById("statusMessage").style.color = "#f87171";
        return;
      }

      // Save ALL user details to localStorage so checkout can auto-fill
      const user = {
        name: document.getElementById("fullName").value,
        email: document.getElementById("email").value,
        phone: document.getElementById("phone").value,
        address: document.getElementById("address").value,
        postcode: document.getElementById("postcode").value,
        city: document.getElementById("city").value,
        state: document.getElementById("state").value
      };
      localStorage.setItem("isLoggedIn", "true");
      localStorage.setItem("user", JSON.stringify(user));

      document.getElementById("statusMessage").textContent = "Registration successful! Redirecting...";
      document.getElementById("statusMessage").style.color = "#4ade80";
      setTimeout(() => window.location.href = "index.html", 1500);
    });
  }

  // --- LOGIN LOGIC ---
  if (logForm) {
    const emailInput = document.getElementById("loginEmail");
    const pwInput = document.getElementById("loginPassword");
    const emailErr = document.getElementById("loginEmailError");
    const pwErr = document.getElementById("loginPasswordError");

    const checkEmail = bindFieldValidation(emailInput, Validators.email, emailErr);

    logForm.addEventListener("submit", (e) => {
      e.preventDefault();
      let valid = true;

      if (!checkEmail()) valid = false;
      if (!pwInput.value) {
        pwErr.textContent = "Password is required.";
        pwInput.style.borderColor = "#f87171";
        valid = false;
      } else {
        pwErr.textContent = "";
        pwInput.style.borderColor = "var(--border)";
      }

      if (!valid) return;

      // Mock Login Success
      localStorage.setItem("isLoggedIn", "true");
      localStorage.setItem("user", JSON.stringify({ email: emailInput.value }));

      document.getElementById("statusMessage").textContent = "Login successful! Redirecting...";
      document.getElementById("statusMessage").style.color = "#4ade80";

      const urlParams = new URLSearchParams(window.location.search);
      const redirect = urlParams.get("redirect");
      
      setTimeout(() => {
        window.location.href = redirect ? redirect : "index.html";
      }, 1000);
    });
  }
});