document.addEventListener("DOMContentLoaded", () => {
    const loginForm = document.getElementById("loginForm");
    const formContainer = document.querySelector(".form-container");
    const dataSection = document.getElementById("data-section");

    loginForm.addEventListener("submit", function (e) {
        e.preventDefault();

        // Hide login form, show data section
        formContainer.style.display = "none";
        dataSection.style.display = "block";

        // Fetch and display data from JSON
        fetch("data.json")
            .then(res => res.json())
            .then(data => {
                displayData(data.students, "student-list");
                displayData(data.events, "event-list", true);
            })
            .catch(err => console.error("Error loading JSON:", err));
    });

    // Function to display students/events
    function displayData(items, containerId, isEvent = false) {
        const container = document.getElementById(containerId);
        container.innerHTML = ""; // Clear previous

        items.forEach(item => {
            const div = document.createElement("div");
            div.classList.add("card");

            if (isEvent) {
                div.innerHTML = `<strong>${item.title}</strong> — ${item.date}`;
            } else {
                div.innerHTML = `<strong>${item.name}</strong> | ID: ${item.id} | Branch: ${item.branch}`;
            }

            container.appendChild(div);
        });
    }
});
