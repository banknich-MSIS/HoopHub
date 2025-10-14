// Popup and form handling functionality
document.addEventListener("DOMContentLoaded", function () {
  // Handle form submissions
  function handleFormSubmission(formId, endpoint, successCallback) {
    const form = document.getElementById(formId);
    if (!form) return;

    form.addEventListener("submit", function (event) {
      event.preventDefault();

      const formData = new FormData(form);
      const data = {};
      for (let [key, value] of formData.entries()) {
        data[key] = value;
      }

      fetch(endpoint, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify(data),
      })
        .then((response) => response.json())
        .then((data) => {
          if (data.success) {
            if (successCallback) {
              successCallback();
            }
          } else {
            alert(data.message || "An error occurred");
          }
        })
        .catch((error) => {
          console.error("Error:", error);
          alert("An error occurred during submission");
        });
    });
  }

  // Handle login form submission
  handleFormSubmission("loginForm", "/auth/login", function () {
    closePopup(document.getElementById("loginPopup"));
    location.reload();
  });

  // Handle signup form submission
  handleFormSubmission("signupForm", "/auth/signup", function () {
    closePopup(document.getElementById("signupPopup"));
    openPopup(document.getElementById("loginPopup"));
  });

  // Event delegation for popup close buttons
  document.addEventListener("click", function (event) {
    if (event.target.classList.contains("close")) {
      const popup = event.target.closest(".popup");
      if (popup) {
        closePopup(popup);
      }
    }
  });

  // Event delegation for buttons that open popups
  document.addEventListener("click", function (event) {
    if (event.target.id === "signupButton") {
      openPopup(document.getElementById("signupPopup"));
    }
    if (event.target.id === "loginButton") {
      openPopup(document.getElementById("loginPopup"));
    }
  });
});
