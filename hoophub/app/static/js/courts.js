// Court search and map functionality
let map = null;
let markers = [];
let allCourts = [];
let currentPage = 1;

document.addEventListener("DOMContentLoaded", function () {
  // Initialize map
  initializeMap();

  // Initialize courts from server data
  if (typeof window.courtsData !== "undefined") {
    allCourts = window.courtsData;
    initializeMarkers();
  }

  // Setup event listeners
  setupEventListeners();
});

function initializeMap() {
  // Initialize Leaflet map centered on Bloomington, IN (default location)
  map = L.map("map").setView([39.1653, -86.5264], 13);

  // Add OpenStreetMap tiles
  L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
    attribution:
      '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
  }).addTo(map);

  // Custom marker icon
  window.customIcon = L.icon({
    iconUrl:
      "https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-red.png",
    shadowUrl:
      "https://cdnjs.cloudflare.com/ajax/libs/leaflet/0.7.7/images/marker-shadow.png",
    iconSize: [25, 41],
    iconAnchor: [12, 41],
    popupAnchor: [1, -34],
    shadowSize: [41, 41],
  });
}

function initializeMarkers() {
  allCourts.forEach(function (court) {
    if (court.needs_geocoding) {
      getCoordinates(court.full_address, function (lat, lon) {
        saveCoordinates(court.courtID, lat, lon);
        addMarker(lat, lon, court);
      });
    } else {
      addMarker(court.latitude, court.longitude, court);
    }
  });
}

function addMarker(lat, lon, court) {
  if (lat === null || lon === null || isNaN(lat) || isNaN(lon)) {
    console.error(`Invalid coordinates for court: ${court.name}`);
    return null;
  }

  const marker = L.marker([lat, lon], {
    icon: window.customIcon,
  })
    .addTo(map)
    .bindPopup(
      `<b>${court.name}</b><br>${court.full_address}<br>
        <a href="/courts/${court.courtID}">View Details</a>`,
      {
        className: "custom-popup",
      }
    );

  markers.push({
    marker,
    court,
  });
  return marker;
}

function setupEventListeners() {
  // Filter form submission
  document
    .getElementById("court-filter-form")
    .addEventListener("submit", function (event) {
      event.preventDefault();

      const searchText = document.getElementById("searchInput").value.trim();
      const courtType = document.getElementById("court-type").value;
      const locationSearch = document
        .getElementById("location-search")
        .value.trim();
      const radius = document.getElementById("radius").value;

      updateCourts(searchText, locationSearch, radius, courtType);
    });

  // Search input enter key
  document
    .getElementById("searchInput")
    .addEventListener("keyup", function (event) {
      if (event.key === "Enter") {
        event.preventDefault();
        const searchText = event.target.value.trim();
        if (searchText === "") {
          updateCourts("");
        } else {
          updateCourts(searchText);
        }
      }
    });

  // Add court button
  document
    .getElementById("addCourtButton")
    .addEventListener("click", function () {
      requireLogin(function () {
        // Redirect to add court page (to be implemented)
        window.location.href = "/admin/add-court";
      });
    });
}

function updateCourts(
  searchText,
  locationSearch,
  radius,
  courtType,
  page = 1,
  isLoadMore = false
) {
  const params = new URLSearchParams({
    searchInput: searchText || "",
    "location-search": locationSearch || "",
    radius: radius || "",
    "court-type": courtType || "",
    page: page.toString(),
  });

  fetch(`/courts/api/search?${params}`)
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        updateScrollWheel(data.courts, page, true, isLoadMore);
        updateMapMarkers(data.courts);
      } else {
        console.error("Error fetching courts:", data.message);
      }
    })
    .catch((error) => {
      console.error("Error:", error);
    });
}

function updateScrollWheel(
  courts,
  currentPage,
  isFiltered = false,
  isLoadMore = false
) {
  const scrollWheelSection = document.querySelector(".court-window-display");
  const defaultImage = "/static/images/Courts/basketballBackground.jpg";

  // Clear existing cards only if not loading more
  if (!isLoadMore) {
    scrollWheelSection.innerHTML = "";
  }

  // Calculate which courts to show (10 per page)
  const courtsPerPage = 10;
  const startIdx = 0;
  const endIdx = currentPage * courtsPerPage;
  const courtsToShow = courts.slice(startIdx, endIdx);

  // Create court cards
  if (!isLoadMore || currentPage === 1) {
    courtsToShow.forEach((court) => {
      const fullAddress = court.full_address || "Address not available";
      const courtImage = court.profilePicture || defaultImage;
      const courtID = court.courtID;

      // Create court card link
      const courtCardLink = document.createElement("a");
      courtCardLink.href = `/courts/${courtID}`;
      courtCardLink.className = "court-card-link";

      // Create court card
      const courtCard = document.createElement("div");
      courtCard.className = "court-card";
      courtCard.innerHTML = `
                <img src="${courtImage}" alt="Court Image" class="court-card-image">
                <div class="court-banner">
                    <h2>${court.name}</h2>
                    <p>${fullAddress}</p>
                    <p><strong>Players:</strong> ${court.playerCount}</p>
                </div>
            `;

      courtCardLink.appendChild(courtCard);
      scrollWheelSection.appendChild(courtCardLink);
    });
  }

  // Load More button logic
  const loadMoreButton = document.getElementById("load-more-button");
  if (courts.length > courtsToShow.length) {
    if (!loadMoreButton) {
      const button = document.createElement("button");
      button.id = "load-more-button";
      button.className = "load-more";
      button.textContent = "Load More";
      button.onclick = () => {
        const searchText = document.getElementById("searchInput").value.trim();
        const zipCode = document.getElementById("location-search").value.trim();
        const radius = document.getElementById("radius").value;
        const courtType = document.getElementById("court-type").value;

        updateCourts(
          searchText,
          zipCode,
          radius,
          courtType,
          currentPage + 1,
          true
        );
      };
      scrollWheelSection.appendChild(button);
    }
  } else if (loadMoreButton) {
    loadMoreButton.remove();
  }
}

function updateMapMarkers(courts) {
  // Clear existing markers
  markers.forEach((markerObj) => {
    map.removeLayer(markerObj.marker);
  });
  markers = [];

  // Add new markers
  courts.forEach((court) => {
    if (court.needs_geocoding) {
      getCoordinates(court.full_address, function (lat, lon) {
        saveCoordinates(court.courtID, lat, lon);
        addMarker(lat, lon, court);
      });
    } else {
      addMarker(court.latitude, court.longitude, court);
    }
  });
}

function getCoordinates(address, callback) {
  // Use a geocoding service (placeholder - would need real geocoding API)
  // For now, return placeholder coordinates
  console.log(`Geocoding address: ${address}`);

  // Placeholder geocoding - in production, integrate with Google Maps API or similar
  fetch(`/courts/api/geocode/${encodeURIComponent(address)}`)
    .then((response) => response.json())
    .then((data) => {
      callback(data.latitude, data.longitude);
    })
    .catch((error) => {
      console.error("Geocoding error:", error);
      callback(null, null);
    });
}

function saveCoordinates(courtID, lat, lon) {
  if (lat && lon) {
    fetch(`/courts/api/coordinates/${courtID}`, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify({
        latitude: lat,
        longitude: lon,
      }),
    })
      .then((response) => response.json())
      .then((data) => {
        if (data.success) {
          console.log("Coordinates saved successfully");
        }
      })
      .catch((error) => {
        console.error("Error saving coordinates:", error);
      });
  }
}

function focusMapOnZip(zipCode) {
  // Placeholder for ZIP code geocoding
  console.log(`Focusing map on ZIP: ${zipCode}`);
  // Would integrate with geocoding service
}

// Filter Dropdown Toggle for Mobile
function toggleFilterDropdown() {
  const filterBar = document.getElementById("filterBar");
  filterBar.classList.toggle("show");
}
