// Cart functionality
let cart = {
  items: [],
  total: 0,

  init: function () {
    this.updateCartDisplay();
    this.bindEvents();
    this.loadCartItems();
  },

  bindEvents: function () {
    // Add to cart button click
    document.querySelectorAll(".add-to-cart-btn").forEach((btn) => {
      btn.addEventListener("click", (e) => {
        e.preventDefault();
        const productId = btn.dataset.productId;
        const quantity = 1; // Default quantity
        this.addItem(productId, quantity);
      });
    });

    // Cart icon click - show cart modal
    document.getElementById("cart-icon").addEventListener("click", () => {
      this.showCartModal();
    });
  },

  addItem: function (productId, quantity) {
    if (!isLoggedIn()) {
      showLoginPrompt();
      return;
    }

    fetch("cart_handler.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded",
      },
      body: `action=add&product_id=${productId}&quantity=${quantity}`,
    })
      .then((response) => response.json())
      .then((data) => {
        if (data.success) {
          this.updateCartDisplay();
          showNotification("Item added to cart");
        } else {
          showNotification("Error adding item to cart", "error");
        }
      })
      .catch((error) => {
        console.error("Error:", error);
        showNotification("Error adding item to cart", "error");
      });
  },

  updateQuantity: function (cartId, quantity) {
    fetch("cart_handler.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded",
      },
      body: `action=update&cart_id=${cartId}&quantity=${quantity}`,
    })
      .then((response) => response.json())
      .then((data) => {
        if (data.success) {
          this.updateCartDisplay();
        }
      });
  },

  removeItem: function (cartId) {
    fetch("cart_handler.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded",
      },
      body: `action=remove&cart_id=${cartId}`,
    })
      .then((response) => response.json())
      .then((data) => {
        if (data.success) {
          this.updateCartDisplay();
          showNotification("Item removed from cart");
        }
      });
  },

  loadCartItems: function () {
    if (!isLoggedIn()) return;

    fetch("cart_handler.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded",
      },
      body: "action=get",
    })
      .then((response) => response.json())
      .then((data) => {
        if (data.success) {
          this.items = data.items;
          this.total = data.cartTotal;
          this.updateCartDisplay();
        }
      });
  },

  updateCartDisplay: function () {
    const cartCount = document.getElementById("cart-count");
    const cartTotal = document.getElementById("cart-total");

    if (cartCount) {
      cartCount.textContent = this.items.length;
    }
    if (cartTotal) {
      cartTotal.textContent = "₱" + this.total.toFixed(2);
    }

    // Update cart modal if it's open
    this.updateCartModal();
  },

  showCartModal: function () {
    const modal = document.getElementById("cart-modal");
    modal.style.display = "block";
    this.updateCartModal();
  },

  updateCartModal: function () {
    const cartContent = document.getElementById("cart-items");
    if (!cartContent) return;

    let html = "";
    this.items.forEach((item) => {
      html += `
                <div class="cart-item" data-id="${item.cart_id}">
                    <img src="${item.image_url}" alt="${item.name}">
                    <div class="item-details">
                        <h3>${item.name}</h3>
                        <p>₱${item.price}</p>
                        <div class="quantity-controls">
                            <button onclick="cart.updateQuantity(${
                              item.cart_id
                            }, ${item.quantity - 1})">-</button>
                            <span>${item.quantity}</span>
                            <button onclick="cart.updateQuantity(${
                              item.cart_id
                            }, ${item.quantity + 1})">+</button>
                        </div>
                    </div>
                    <button class="remove-item" onclick="cart.removeItem(${
                      item.cart_id
                    })">×</button>
                </div>
            `;
    });

    cartContent.innerHTML = html;
  },
};

// Initialize cart when document is ready
document.addEventListener("DOMContentLoaded", () => {
  cart.init();
});

function isLoggedIn() {
  return document.body.classList.contains("logged-in");
}

function showLoginPrompt() {
  const modal = document.getElementById("loginModal");
  if (modal) {
    modal.style.display = "block";
  }
}

function showNotification(message, type = "success") {
  const notification = document.createElement("div");
  notification.className = `notification ${type}`;
  notification.textContent = message;
  document.body.appendChild(notification);

  setTimeout(() => {
    notification.remove();
  }, 3000);
}
