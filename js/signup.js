// signup.js
function validateSignupForm(event) {
  const username = document.forms["signupForm"]["username"].value.trim();
  const email = document.forms["signupForm"]["email"].value.trim();
  const password = document.forms["signupForm"]["password"].value;

  let errors = [];

  if (username.length < 3) {
    errors.push("Username must be at least 3 characters.");
  }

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

