// js/view_products.js

document.addEventListener("DOMContentLoaded", () => {
  // Handle delete button confirmations
  const deleteButtons = document.querySelectorAll(".delete-btn");
  
  deleteButtons.forEach((btn) => {
    btn.addEventListener("click", (e) => {
      // The onclick="return confirm()" in the HTML should handle this,
      // but we'll add an extra layer of confirmation here
      const confirmDelete = confirm("Are you sure you want to delete this product? This action cannot be undone.");
      if (!confirmDelete) {
        e.preventDefault();
        return false;
      }
    });
  });
  
  // Handle search functionality if search elements exist
  const searchInput = document.getElementById("searchInput");
  const searchBtn = document.getElementById("searchBtn");
  
  if (searchInput && searchBtn) {
    const tableRows = document.querySelectorAll("#productTable tr");
    
    function filterTable() {
      const filter = searchInput.value.toLowerCase();
      tableRows.forEach((row) => {
        const rowText = row.textContent.toLowerCase();
        row.style.display = rowText.includes(filter) ? "" : "none";
      });
    }
    
    searchInput.addEventListener("keyup", filterTable);
    searchBtn.addEventListener("click", filterTable);
  }
  
  // Handle form toggle if toggle button exists
  const toggleAddForm = document.getElementById("toggleAddForm");
  if (toggleAddForm) {
    toggleAddForm.addEventListener("click", () => {
      const form = document.getElementById("addProductForm");
      if (form) {
        form.style.display = form.style.display === "none" ? "block" : "none";
      }
    });
  }
  
  // Handle add product form if it exists
  const addProductForm = document.getElementById("addProductForm");
  if (addProductForm) {
    addProductForm.addEventListener("submit", function (e) {
      e.preventDefault();
      
      const name = document.getElementById("newName")?.value;
      const category = document.getElementById("newCategory")?.value;
      const price = document.getElementById("newPrice")?.value;
      const quantity = document.getElementById("newQuantity")?.value;
      const desc = document.getElementById("newDescription")?.value;
      
      if (name && category && price && quantity && desc) {
        const table = document.getElementById("productTable");
        if (table) {
          const newRow = document.createElement("tr");
          const newIndex = table.rows.length + 1;
          
          newRow.innerHTML = `
            <td>${newIndex}</td>
            <td>${name}</td>
            <td>${category}</td>
            <td>${price}</td>
            <td>${quantity}</td>
            <td>${desc}</td>
            <td>
              <button class="edit-btn">Edit</button>
              <button class="delete-btn">Delete</button>
            </td>
          `;
          
          table.appendChild(newRow);
          this.reset();
          
          const addMessage = document.getElementById("addMessage");
          if (addMessage) {
            addMessage.textContent = "✅ Product added!";
          }
        }
      }
    });
  }
});
