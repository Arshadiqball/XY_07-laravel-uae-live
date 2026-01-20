function toast(message) {
  // Create the outer toast container
  const toastContainer = document.createElement("div");
  toastContainer.classList.add(
    "toast-container",
    "position-fixed",
    "top-50",
    "start-50",
    "translate-middle"
  );

  // Create the toast element
  const toastElement = document.createElement("div");
  toastElement.classList.add("toast", "align-items-center");
  toastElement.setAttribute("id", "liveToast");
  toastElement.setAttribute("role", "alert");
  toastElement.setAttribute("aria-live", "assertive");
  toastElement.setAttribute("aria-atomic", "true");

  // Create the inner structure of the toast
  const toastContent = `
    <div class="d-flex" style="flex-direction: column; justify-content: center; align-items: center;">
        <div class="toast-body text-center">
            <i class="bi bi-check-circle-fill display-1" style="color: #292a31 !important;"></i>
            <h4 class="mb-2 mt-2">${message}</h4>
        </div>
        <button type="button" class="btn btn-primary mb-2" data-bs-dismiss="toast" aria-label="Close" style="width: fit-content;"> Close</button>
        
    </div>
`;

  // Set the inner HTML of the toast
  toastElement.innerHTML = toastContent;

  // Append the toast to the container
  toastContainer.appendChild(toastElement);

  // Append the toast container to the body
  document.body.appendChild(toastContainer);

  // Initialize and show the toast
  const toastBootstrap = bootstrap.Toast.getOrCreateInstance(toastElement);
  toastBootstrap.show();
}

function removeCartItem(index) {
  $.ajax({
    url: URL + "/cart/remove",
    type: "DELETE",
    headers: {
      "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
    },
    dataType: "json",
    data: {
      cart_id: index,
    },
    success: function (response) {
      
      console.log(response);
      $(".cart-count").html(response.count);
      if (response.status == "success") {
        if (response.count == 0) {
          $(".cart-count").html(response.count);
          $(".btn-close").click();
          $("#viewCartButton").removeClass("d-flex");
          toast("All foods cleared from cart.");
          
          //location.reload();
        } else {
          $(".subtotal-text").html(response.sub_total);
          $(".vat-text").html(response.vat);
          $(".total-text").text(response.total);
          
          $(".cart-item-" + index).remove();
          $(".cart-count").html(response.count);
         // location.reload();
        }
      } else {
        alert(response.message);
      }
    },
    error: function (xhr, status, error) {
      if (xhr.status == 422 || xhr.status == 500 || xhr.status == 404) {
        const responseObject = JSON.parse(xhr.responseText);
        const message = responseObject.message;
        alert(message);
      } else {
        console.error("Error:", error);
        alert("An error occurred while updating the quantity.");
      }
    },
  });
}
function removeCartItemforminusbutton(index,id) {
  $.ajax({
    url: URL + "/cart/remove",
    type: "DELETE",
    headers: {
      "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
    },
    dataType: "json",
    data: {
      cart_id: index,
    },
    success: function (response) {
      
      console.log(response);
      $(".cart-count").html(response.count);
      if (response.status == "success") {
        if (response.count == 0) {
          $(".cart-count").html(response.count);
          $(".btn-close").click();
          $("#viewCartButton").removeClass("d-flex");
          toast("All foods cleared from cart.");
          $("#hd-" + id).removeClass("card-selected");
          const removeBtn = document.querySelector(`#removeFromCartBtn-${id}`);
          if (removeBtn) removeBtn.style.display = "none";
          
          //location.reload();
        } else {
          $(".subtotal-text").html(response.sub_total);
          $(".vat-text").html(response.vat);
          $(".total-text").text(response.total);
          
          $(".cart-item-" + index).remove();
          $(".cart-count").html(response.count);
          $("#hd-" + id).removeClass("card-selected");
          const removeBtn = document.querySelector(`#removeFromCartBtn-${id}`);
          if (removeBtn) removeBtn.style.display = "none";
         // location.reload();
        }
      } else {
        alert(response.message);
      }
    },
    error: function (xhr, status, error) {
      if (xhr.status == 422 || xhr.status == 500 || xhr.status == 404) {
        const responseObject = JSON.parse(xhr.responseText);
        const message = responseObject.message;
        alert(message);
      } else {
        console.error("Error:", error);
        alert("An error occurred while updating the quantity.");
      }
    },
  });
}
function updateQuantity(index, change, cart_id = "") {
  $.ajax({
    url: URL + "/cart/update",
    type: "POST",
    headers: {
      "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
    },
    dataType: "json",
    data: {
      product_id: index,
      quantity: change,
      cart_id: cart_id,
    },
    success: function (response) {
      console.log(response);
      if (response.status == "success") {
        $(".subtotal-text").html(response.sub_total);
        $(".vat-text").html(response.vat);
        $(".total-text").text(response.total);
      } else {
        alert(response.message);
      }
    },
    error: function (xhr, status, error) {
      if (xhr.status == 422 || xhr.status == 500) {
        const responseObject = JSON.parse(xhr.responseText);
        const message = responseObject.message;
        alert(message);
      } else {
        console.error("Error:", error);
        alert("An error occurred while updating the quantity.");
      }
    },
  });
}

function cartItemQuantityChange() {
  document.querySelectorAll(".cart-item").forEach((item) => {
    
    const minusButton = item.querySelector(".minus");
    const plusButton = item.querySelector(".plus");
    const quantityInput = item.querySelector(".quantity");
    
    const productId = quantityInput.getAttribute("data-id"); // Get the data-id attribute
    let cart_id = quantityInput.getAttribute("data-cart-id");
    // Handle the minus button click
    minusButton.addEventListener("click", () => {
      
      const currentValue = parseInt(quantityInput.value, 10);
      if (currentValue > parseInt(quantityInput.min, 10)) {
        quantityInput.value = currentValue - 1;
        if (productId) {
          updateQuantity(productId, quantityInput.value, cart_id);
        }
      }
    });

    // Handle the plus button click
    plusButton.addEventListener("click", () => {
      
      const currentValue = parseInt(quantityInput.value, 10);
      quantityInput.value = currentValue + 1;
      if (productId) {
        updateQuantity(productId, quantityInput.value, cart_id);
      }
    });

    // Ensure input value is valid
    quantityInput.addEventListener("input", () => {
      const value = parseInt(quantityInput.value, 10);
      if (isNaN(value) || value < parseInt(quantityInput.min, 10)) {
        quantityInput.value = quantityInput.min;
      }
    });
  });
}

document.addEventListener("DOMContentLoaded", () => {
  // Select all cards
  const cards = document.querySelectorAll(
    ".card[data-bs-target='#offcanvasBottom']"
  );

  // Add click event listener to each card
  cards.forEach((card) => {
    card.addEventListener("click", () => {
      // Get data attributes from the clicked card
      const id = parseInt(card.getAttribute("data-id"));
      const title = card.getAttribute("data-title");
      const description = card.getAttribute("data-description");
      const image = card.getAttribute("data-image");
      const price = parseFloat(card.getAttribute("data-price")); // Convert to number
      const category = card.getAttribute("data-category");

      // Populate the offcanvas content
      document.querySelector("#offcanvasBottom .offcanvas-title").textContent =
        title;
      document.querySelector("#offcanvasBottom .card-img-top").src = image;
      document.querySelector(
        "#offcanvasBottom .card-body h3.pro-title"
      ).textContent = title;
      document.querySelector(
        "#offcanvasBottom .card-body .smll-rec"
      ).textContent = category;
      document.querySelector(
        "#offcanvasBottom .card-body .smll-descrp"
      ).textContent = description;
      document.querySelector(
        "#offcanvasBottom .offcanvas-header .price"
      ).textContent = `AED ${price.toFixed(2)}`;

      // Attach event to "Add to Cart" button
      const addToCartBtn = document.querySelector("#addToCartButton");
      addToCartBtn.onclick = () => {
        const quantity =
          parseInt(document.getElementById("quantity").value) || 1; // Default to 1
        const note = document.getElementById("note").value || ""; // Default to empty string

        const item = { id, title, category, image, price, quantity, note };
        console.log("Item data prepared for cart:", item); // Debugging
        addToCart(item);
      };
    });
  });
});
//document.addEventListener("DOMContentLoaded", renderCart);

function addToCart(item) {
  $.ajax({
    url: URL + "/cart/add",
    type: "POST",
    headers: {
      "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
    },
    dataType: "json",
    data: item,
    success: function (response) {
      if (response.status == "success") {
        toast("Added to Cart!");
        $(".view-cart-btn").html(response.cart_text);
        $(".view-cart-btn").addClass("d-flex");
        $(".view-cart-btn").show();
        const removeBtn = document.querySelector(`#removeFromCartBtn-${item.id}`);
        if (removeBtn) removeBtn.style.display = "block";
      } else {
        alert(response.message);
      }
    },
    error: function (xhr, status, error) {
      if (xhr.status == 422 || xhr.status == 500) {
        const responseObject = JSON.parse(xhr.responseText);
        const message = responseObject.message;
        alert(message);
      } else {
        console.error("Error:", error);
        alert("An error occurred while adding the item to the cart.");
      }
    },
  });
}

$(document).ready(function () {
  $("body").on("keypress", ".phone", function (e) {
    var currentValue = $(this).val();

    // Allow numbers and + symbol only
    var isNumberOrPlus = (e.which >= 48 && e.which <= 57) || e.which === 43; // 43 is the code for '+'

    if (!isNumberOrPlus) {
      e.preventDefault(); // Prevent any other key input
      return;
    }

    // If "+" is pressed, it should only be allowed at the start
    if (e.which === 43) {
      if (currentValue.startsWith("+")) {
        e.preventDefault(); // Already starts with "+", don't allow another "+"
      }
    }

    // If there is already a "+", it should be the first character
    if (currentValue.includes("+") && currentValue.indexOf("+") !== 0) {
      e.preventDefault(); // If "+" is not the first character, prevent input
    }
  });

  $("body").on("click", "#viewCartButton", function () {
    const modalElement = document.createElement("div");
    // Add classes
    modalElement.classList.add("offcanvas", "offcanvas-bottom");

    // Set attributes
    modalElement.setAttribute("tabindex", "-1");
    modalElement.setAttribute("id", "offcanvasBottomCart");
    modalElement.setAttribute("aria-labelledby", "offcanvasBottomCartLabel");
    $.ajax({
      url: URL + "/cart/" + tableID,
      type: "GET",
      contentType: "application/json",
      headers: {
        "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
      },
      success: function (response) {
        if (response.status == "success") {
          // Show the modal on success
          modalElement.innerHTML = response.cartData;
          document.body.appendChild(modalElement);
          const myOffcanvas = new bootstrap.Offcanvas(modalElement);
          myOffcanvas.show();
          cartItemQuantityChange();
          setUpFormValidationCart();
        } else {
          alert("Failed to load cart. Please try again.");
        }
      },
      error: function (xhr, status, error) {
        console.error("Error:", error);
        alert("An error occurred while confirming the order.");
      },
    });
  });

  $(document).on("keydown", ".decimal-only", function (event) {
    if (event.shiftKey) {
      event.preventDefault();
      return;
    }

    const keyCode = event.keyCode;

    // Allow: Backspace, Tab, Left Arrow, Right Arrow, Delete, and Decimal Point
    if (
      keyCode === 8 || // Backspace
      keyCode === 9 || // Tab
      keyCode === 37 || // Left Arrow
      keyCode === 39 || // Right Arrow
      keyCode === 46 || // Delete
      keyCode === 190 || // Decimal Point
      (keyCode >= 48 && keyCode <= 57) || // Numbers 0-9 (Top row)
      (keyCode >= 96 && keyCode <= 105) // Numbers 0-9 (Numpad)
    ) {
      const currentValue = $(this).val();
      const caretPosition = this.selectionStart;

      // Prevent multiple decimal points
      if (currentValue.includes(".") && keyCode === 190) {
        event.preventDefault();
        return;
      }

      // Restrict to two decimal places
      if (
        currentValue.includes(".") &&
        caretPosition > currentValue.indexOf(".") + 2
      ) {
        event.preventDefault();
      }
    } else {
      // Prevent all other keys
      event.preventDefault();
    }
  });
});

cartItemQuantityChange();

function setUpFormValidationCart() {
  $("#cartForm").on("input change", ".is-invalid", function () {
    // Remove the error class and error message
    $(this).removeClass("is-invalid");
    $(this).next(".invalid-feedback").remove();
  });

  $("#cartForm").validate({
    rules: {
      customer_name: {
        required: true,
      },
      customer_phone: {
        required: true,
        regex: /^\+?[0-9]+$/, // Custom regex validation for phone numbers
        minlength: 10,
        maxlength: 15,
      },
    },
    messages: {
      customer_phone: {
        required: "Please enter your phone number.",
        regex:
          "Phone number can only contain numbers and an optional leading '+'.",
        minlength: "Phone number must be at least 10 digits.",
        maxlength: "Phone number cannot exceed 15 digits.",
      },
      customer_name: {
        required: "Customer Name is required.",
      },
    },
    submitHandler: function (form) {
      const formData = {
        customer_name: $("#customer_name").val(),
        customer_phone: $("#customer_phone").val(),
        special_request: $("#special_request").val(),
      };
      $.ajax({
        url: URL + "/place-order/" + tableID, // Replace with your server endpoint
        type: "POST",
        contentType: "application/json",
        dataType: "json",
        data: JSON.stringify(formData),
        headers: {
          "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
        },
        success: function (response) {
          if (response.status == "success") {

            /*if(response.order_type =='table'){
              $("#checkoutModal").modal("show");
              $("#checkoutModal").on("hidden.bs.modal", function () {
                window.location.href = response.redirectURL;
              });
            } else {
              window.location.href = response.redirectURL;
            }*/
            // Show the modal on success

            window.location.href = response.redirectURL;
          } else {
            alert("Failed to confirm order. Please try again.");
          }
        },
        error: function (xhr, status, error) {
          if (xhr.status === 422) {
            $("#cartForm").find(".is-invalid").removeClass("is-invalid");
            $("#cartForm").find(".invalid-feedback").remove();

            // Loop through server-side errors
            const errors = xhr.responseJSON.errors;
            for (const field in errors) {
              const input = $(`[name="${field}"]`); // Find the input by name
              input.addClass("is-invalid"); // Add Bootstrap error class
              input.after(
                `<div class="invalid-feedback">${errors[field][0]}</div>`
              ); // Add error message
            }
          } else {
            alert("An error occurred. Please try again.");
          }
        },
      });

      return false; // Prevent the default form submission
    },
  });

  $.validator.addMethod(
    "regex",
    function (value, element, regex) {
      return this.optional(element) || regex.test(value);
    },
    "Invalid format."
  );

  $("body").on("click", "#confirmButton", function () {
    const submitCartButton = $("#submitCart");
    if (submitCartButton.length) {
      submitCartButton.click();
    }
  });
}

