document.getElementById("salesForm").addEventListener("submit", function (e) {
  e.preventDefault();

  const product = document.getElementById("productName").value;
  const quantity = document.getElementById("quantitySold").value;
  const price = document.getElementById("sellingPrice").value;

  if (product && quantity && price) {
    document.getElementById("saleMessage").textContent = "✅ Sale recorded successfully!";
    this.reset();
  } else {
    document.getElementById("saleMessage").textContent = "⚠️ Please fill in all required fields.";
  }
});
