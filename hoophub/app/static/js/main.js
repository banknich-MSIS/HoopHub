// Main JavaScript functionality for HoopHub
document.addEventListener("DOMContentLoaded", function () {
  const hamburger = document.querySelector(".hamburger");
  const navLinks = document.getElementById("nav-links");
  const overlay = document.getElementById("overlay");
  const body = document.body;
  const header = document.querySelector("header");

  // Function to open the navigation menu
  function openNav() {
    navLinks.classList.add("active");
    overlay.style.display = "block"; // Show overlay
    body.classList.add("nav-open"); // Prevent scrolling
    setOverlayTop(); // Ensure overlay is positioned correctly
  }

  // Function to close the navigation menu
  function closeNav() {
    navLinks.classList.remove("active");
    overlay.style.display = "none"; // Hide overlay
    body.classList.remove("nav-open"); // Allow scrolling
  }

  // Function to set the overlay's top position
  function setOverlayTop() {
    const headerHeight = header.offsetHeight; // Get the height of the header
    overlay.style.top = `${headerHeight}px`; // Set the overlay's top value
  }

  // Hamburger menu click event
  hamburger.addEventListener("click", function (event) {
    event.stopPropagation(); // Prevent the click from bubbling up to the overlay
    if (navLinks.classList.contains("active")) {
      closeNav();
    } else {
      openNav();
    }
  });

  // Overlay click event
  overlay.addEventListener("click", closeNav);

  // Close the nav if clicking outside of it
  document.addEventListener("click", function (event) {
    if (!navLinks.contains(event.target) && !hamburger.contains(event.target)) {
      closeNav();
    }
  });

  // Set the initial top value for the overlay
  setOverlayTop();

  // Update the top value on window resize (in case the header height changes)
  window.addEventListener("resize", setOverlayTop);
});

// Global popup management functions
let openPopups = [];

function openPopup(popupElement) {
  if (!popupElement) {
    console.error("Popup element not found!");
    return;
  }
  popupElement.style.display = "block";
  openPopups.push(popupElement);
  toggleOverlay();
}

function closePopup(popupElement) {
  if (!popupElement) {
    console.error("Popup element not found!");
    return;
  }
  popupElement.style.display = "none";
  openPopups = openPopups.filter((popup) => popup !== popupElement);
  toggleOverlay();
}

function toggleOverlay() {
  const overlay = document.getElementById("overlay");
  if (openPopups.length > 0) {
    overlay.style.display = "block";
  } else {
    overlay.style.display = "none";
  }
}

// Login check function
function requireLogin(callback) {
  // This will be set by the template based on user authentication status
  const isLoggedIn = window.isLoggedIn || false;
  if (isLoggedIn) {
    callback();
  } else {
    const loginPopup = document.getElementById("loginPopup");
    if (loginPopup) {
      openPopup(loginPopup);
    }
  }
}
