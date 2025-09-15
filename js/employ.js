// Set today's date
    document.getElementById("today-date").textContent = new Date().toDateString();

const ctx = document.getElementById('productChart').getContext('2d');
const productChart = new Chart(ctx, {
    type: 'bar',
    data: {
        labels: productLabels,
        datasets: [{
            label: 'Available Stock',
            data: productQuantities,
            backgroundColor: 'rgba(54, 162, 235, 0.7)'
        }]
    }
});
