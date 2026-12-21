const Validators = {
  fullName: (v) => /^[A-Za-z\s'\-\.@\/]{3,100}$/.test(v) ? null : "Name must be 3-100 characters.",
  email: (v) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) ? null : "Enter a valid email.",
  phone: (v) => /^(01\d{7,9}|\+601\d{7,9})$/.test(v.replace(/[\s-]/g, '')) ? null : "Enter a valid Malaysian mobile number.",
  address: (v) => (v.trim().length >= 5 && v.trim().length <= 200) ? null : "Address must be 5-200 characters.",
  postcode: (v) => /^\d{5}$/.test(v) ? null : "Postcode must be 5 digits.",
  city: (v) => v.trim() ? null : "Please enter your city.",
  state: (v) => v ? null : "Please select a state.",
  password: (v) => {
    if (v.length < 10 || v.length > 64) return "Password must be 10-64 characters.";
    if (!/[A-Z]/.test(v)) return "Needs an uppercase letter.";
    if (!/[a-z]/.test(v)) return "Needs a lowercase letter.";
    if (!/[0-9]/.test(v)) return "Needs a number.";
    if (!/[^A-Za-z0-9]/.test(v)) return "Needs a special character.";
    return null;
  },
  confirmPassword: (pw, confirm) => pw === confirm ? null : "Passwords do not match.",
  quantity: (v, stock) => {
    const n = parseInt(v, 10);
    if (isNaN(n) || n < 1) return "Minimum quantity is 1.";
    if (n > stock) return `Only ${stock} in stock.`;
    return null;
  }
};

function bindFieldValidation(input, validatorFn, errorEl, getValue) {
  const run = () => {
    const val = getValue ? getValue() : input.value;
    const msg = validatorFn(val);
    errorEl.textContent = msg || "";
    input.style.borderColor = msg ? "#f87171" : "var(--border)";
    return !msg;
  };
  // Validate when clicking away (blur) AND when typing (input)
  input.addEventListener("blur", run);
  input.addEventListener("input", () => { if (errorEl.textContent) run(); });
  return run;
}