// Court details page functionality
document.addEventListener("DOMContentLoaded", function () {
  initializeMap();
  setupEventListeners();
});

function initializeMap() {
  const courtData = window.courtData;

  if (courtData.latitude && courtData.longitude) {
    // Initialize map centered on court location
    const map = L.map("map").setView(
      [courtData.latitude, courtData.longitude],
      16
    );

    // Add OpenStreetMap tiles
    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
      attribution:
        '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);

    // Add marker for court
    L.marker([courtData.latitude, courtData.longitude])
      .addTo(map)
      .bindPopup(`<b>${courtData.name}</b><br>${courtData.address}`)
      .openPopup();
  }
}

function setupEventListeners() {
  // Check-in/Check-out button
  const checkinButtons = document.querySelectorAll('[id^="checkinButton-"]');
  checkinButtons.forEach((button) => {
    button.addEventListener("click", function () {
      const courtID = this.getAttribute("data-court-id");
      const action = this.getAttribute("data-action");
      handleCheckInOut(courtID, action);
    });
  });

  // View players button
  const viewPlayersButtons = document.querySelectorAll('[id^="viewPlayers-"]');
  viewPlayersButtons.forEach((button) => {
    button.addEventListener("click", function () {
      const courtID = this.getAttribute("data-court-id");
      showPlayersPopup(courtID);
    });
  });

  // Add review button
  document.getElementById("addReview")?.addEventListener("click", function () {
    requireLogin(function () {
      // Check if user has already reviewed
      checkIfReviewed();
    });
  });

  // See all reviews button
  document
    .getElementById("seeAllReviews")
    ?.addEventListener("click", function () {
      loadAllReviews();
    });

  // Review form submission
  document
    .getElementById("reviewForm")
    ?.addEventListener("submit", function (event) {
      event.preventDefault();
      submitReview();
    });

  // Edit photo button (admin only)
  document
    .querySelector(".edit-photo-btn")
    ?.addEventListener("click", function () {
      toggleEditPhotoForm();
    });
}

function handleCheckInOut(courtID, action) {
  requireLogin(function () {
    fetch(`/api/courts/${courtID}/checkin`, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify({ action: action }),
    })
      .then((response) => response.json())
      .then((data) => {
        if (data.success) {
          location.reload(); // Refresh to update UI
        } else {
          alert(data.message || "An error occurred");
        }
      })
      .catch((error) => {
        console.error("Error:", error);
        alert("An error occurred during check-in/out");
      });
  });
}

function showPlayersPopup(courtID) {
  // This would show a popup with current players at the court
  // For now, just show an alert
  alert(`Viewing players at court ${courtID}`);
}

function checkIfReviewed() {
  const courtID = document.getElementById("courtID").value;

  fetch(`/courts/api/check-review/${courtID}`)
    .then((response) => response.json())
    .then((data) => {
      if (data.exists) {
        openPopup(document.getElementById("alreadyReviewedPopup"));
      } else {
        openPopup(document.getElementById("reviewPopup"));
      }
    })
    .catch((error) => {
      console.error("Error checking review status:", error);
    });
}

function submitReview() {
  const courtID = document.getElementById("courtID").value;
  const rating = document.getElementById("rating").value;
  const description = document.getElementById("reviewDescription").value;

  fetch(`/courts/api/${courtID}/reviews`, {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
    },
    body: JSON.stringify({
      rating: rating,
      description: description,
    }),
  })
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        closePopup(document.getElementById("reviewPopup"));
        location.reload(); // Refresh to show new review
      } else {
        alert(data.message || "An error occurred while submitting review");
      }
    })
    .catch((error) => {
      console.error("Error submitting review:", error);
      alert("An error occurred while submitting review");
    });
}

function loadAllReviews() {
  const courtID = window.courtData.courtID;

  fetch(`/courts/api/${courtID}/reviews`)
    .then((response) => response.json())
    .then((data) => {
      const container = document.getElementById("reviewsContainer");
      container.innerHTML = "";

      if (data.reviews && data.reviews.length > 0) {
        data.reviews.forEach((review) => {
          const reviewBox = document.createElement("div");
          reviewBox.className = "review-box";
          reviewBox.innerHTML = `
                        <p><strong>${review.firstName} ${review.lastName}</strong> - ${review.rating}/5</p>
                        <p class="review-text">${review.description}</p>
                    `;
          container.appendChild(reviewBox);
        });
      } else {
        container.innerHTML =
          '<h2 class="no-reviews">No reviews currently</h2>';
      }

      openPopup(document.getElementById("seeAllReviewsPopup"));
    })
    .catch((error) => {
      console.error("Error loading reviews:", error);
    });
}

function toggleEditPhotoForm() {
  // This would open the edit photo popup for admins
  // Implementation would depend on the admin photo upload functionality
  alert("Edit photo functionality for admins");
}
