// login.js
function validateLoginForm(event) {
  const email = document.forms["loginForm"]["email"].value.trim();
  const password = document.forms["loginForm"]["password"].value;

  let errors = [];

  if (!email.includes("@") || !email.includes(".")) {
    errors.push("Enter a valid email.");
  }

  if (password.length < 6) {
    errors.push("Password must be at least 6 characters.");
  }

  if (errors.length > 0) {
    event.preventDefault(); // stop form from submitting
    document.getElementById("errorBox").innerHTML = errors.join("<br>");
  }
}