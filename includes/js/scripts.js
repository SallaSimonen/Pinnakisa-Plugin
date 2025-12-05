window.showUserObservations = function(userId, kilpailuId) {
    const observationsDiv = document.getElementById("user-observations");
    observationsDiv.innerHTML = "<p>Ladataan havaintoja...</p>";

    // Highlight the clicked row
    const rows = document.querySelectorAll("tr[data-user-id]");
    rows.forEach(row => row.classList.remove("highlighted-row")); // Remove highlight from all rows
    const clickedRow = document.querySelector(`tr[data-user-id="${userId}"]`);
    if (clickedRow) {
        clickedRow.classList.add("highlighted-row"); // Add highlight to the clicked row
    }
    
    fetch(ajaxurl + "?action=get_user_observations&user_id=" + userId + "&kilpailu_id=" + kilpailuId)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                observationsDiv.innerHTML = "<p>" + data.error + "</p>";
            } else {
                observationsDiv.innerHTML = "<h3>" + data.user_name + " - Havainnot</h3>" + data.html;
            }
        })
        .catch(error => {
            observationsDiv.innerHTML = "<p>Virhe havaintojen lataamisessa.</p>";
        });
}

document.addEventListener("DOMContentLoaded", function() {
    const messageBox = document.getElementById("viestikentta");
    if (messageBox) {
        setTimeout(() => {
            messageBox.style.display = "none";
        }, 5000); // 5000ms = 5 seconds
    }
});