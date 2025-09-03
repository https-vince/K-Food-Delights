document.addEventListener("DOMContentLoaded", function () {
  // Get modal elements
  const modal = document.getElementById("orderModal");
  const closeBtn = document.getElementsByClassName("close")[0];
  const orderForm = document.getElementById("orderForm");

  // Set minimum date for delivery date picker (tomorrow)
  const tomorrow = new Date();
  tomorrow.setDate(tomorrow.getDate() + 1);
  document.getElementById("deliveryDate").min = tomorrow
    .toISOString()
    .split("T")[0];

  // Store the current product price
  let currentProductPrice = 0;

  // Function to open modal
  window.openOrderModal = function (productName, price) {
    modal.style.display = "block";
    document.getElementById("product").value = productName;
    currentProductPrice = price;
    updateTotal(price);
  };

  // Close modal when clicking (x)
  closeBtn.onclick = function () {
    modal.style.display = "none";
  };

  // Close modal when clicking outside
  window.onclick = function (event) {
    if (event.target == modal) {
      modal.style.display = "none";
    }
  };

  // Update total price when quantity changes
  document.getElementById("quantity").addEventListener("change", function () {
    updateTotal(currentProductPrice);
  });

  function updateTotal(unitPrice) {
    const quantity = document.getElementById("quantity").value;
    const total = (unitPrice * quantity).toFixed(2);
    document.getElementById("totalPrice").value = "₱" + total;
  }

  // Handle form submission
  orderForm.addEventListener("submit", function (e) {
    e.preventDefault();

    const formData = new FormData(orderForm);
    const orderData = {
      customerName: formData.get("customerName"),
      email: formData.get("email"),
      phone: formData.get("phone"),
      address: formData.get("address"),
      product: formData.get("product"),
      quantity: parseInt(formData.get("quantity")),
      totalPrice: formData.get("totalPrice"),
      deliveryDate: formData.get("deliveryDate"),
      order_date: new Date().toISOString().slice(0, 19).replace("T", " "),
    };

    // Send order to server
    fetch("process_order.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify(orderData),
    })
      .then((response) => {
        if (!response.ok) {
          throw new Error("Network response was not ok");
        }
        return response.json();
      })
      .then((data) => {
        if (data.success) {
          alert("Order placed successfully!");
          modal.style.display = "none";
          orderForm.reset();
        } else {
          alert(data.message || "Error placing order. Please try again.");
        }
      })
      .catch((error) => {
        console.error("Error:", error);
        alert("Error placing order. Please try again.");
      });
  });
});
