<!DOCTYPE html>
<html>
<head>
<title>KAI Login</title>
<style>
body {
  background-color: #f2f2f2;
  font-family: Arial, sans-serif;
}

.container {
  width: 400px;
  margin: 100px auto;
  background-color: #fff;
  padding: 30px;
  border-radius: 5px;
  box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
}

.header {
  background-color: #007bff;
  color: #fff;
  padding: 20px;
  border-top-left-radius: 5px;
  border-top-right-radius: 5px;
}

.form-group {
  margin-bottom: 20px;
}

label {
  display: block;
  margin-bottom: 5px;
}

input[type="text"],
input[type="password"] {
  width: 100%;
  padding: 10px;
  border: 1px solid #ccc;
  border-radius: 4px;
  box-sizing: border-box;
}

input[type="password"] {
  padding-right: 40px;
}

.show-password {
  position: absolute;
  right: 15px;
  top: 50%;
  transform: translateY(-50%);
  cursor: pointer;
}

.captcha {
  margin-bottom: 20px;
}

.captcha img {
  display: block;
  width: 100%;
  height: auto;
}

input[type="submit"] {
  background-color: #007bff;
  color: #fff;
  padding: 12px 20px;
  border: none;
  border-radius: 4px;
  cursor: pointer;
}

.links {
  margin-top: 20px;
  text-align: center;
 }
.links a {
  color: #007bff;
  text-decoration: none;
}

.links a:hover {
  text-decoration: underline;
}
</style>
</head>
<body>
<div class="container">
  <div class="header">
    <h2>Login</h2>
  </div>
  <form>
    <div class="form-group">
      <label for="username">Username</label>
      <input type="text" id="username" name="username" required>
    </div>
    <div class="form-group">
      <label for="password">Password</label>
      <input type="password" id="password" name="password" required>
      <span class="show-password" onclick="togglePassword()">👁️</span>
    </div>
    <div class="captcha">
      <label for="captcha">Captcha</label>
      <img src="captcha_image_url" alt="Captcha">
      <input type="text" id="captcha" name="captcha" required>
    </div>
    <input type="submit" value="Login">
  </form>
  <div class="links">
    <a href="#">Forgot Password?</a>
    <a href="#">Create an Account</a>
  </div>
</div>
<script>
function togglePassword() {
  const passwordField = document.getElementById('password');
  const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
  passwordField.setAttribute('type', type);
}
</script>
</body>
</html>