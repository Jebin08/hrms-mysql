<?php
require_once '../config/db.php';
if (!empty($_SESSION['admin_id'])) { header("Location: dashboard.php"); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Login - HRMS</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
  body { background: #1a237e; min-height: 100vh; display: flex; align-items: center; justify-content: center; font-family: 'Segoe UI', sans-serif; }
  .box { background: #fff; border-radius: 12px; padding: 40px 36px; width: 100%; max-width: 400px; box-shadow: 0 8px 32px rgba(0,0,0,0.2); }
  .logo { text-align: center; margin-bottom: 20px; }
  .logo i { font-size: 42px; color: #1a237e; }
  .logo h4 { color: #1a237e; font-weight: 700; margin: 6px 0 0; }
  .logo p  { color: #888; font-size: 13px; }
  .btn-main { background: #1a237e; color: #fff; width: 100%; padding: 10px; border-radius: 8px; border: none; font-weight: 600; }
  .btn-main:hover { background: #283593; color: #fff; }
  .err { color: red; font-size: 12px; margin-top: 3px; }
  .msg { padding: 10px; border-radius: 8px; margin-bottom: 12px; font-size: 14px; display: none; }
  .msg.success { background: #e8f5e9; color: #2e7d32; display: block; }
  .msg.error   { background: #ffebee; color: #c62828; display: block; }
</style>
</head>
<body>
<div class="box">
  <div class="logo">
    <i class="fas fa-building"></i>
    <h4>HRMS</h4>
    <p>Admin Login</p>
  </div>

  <div id="msg" class="msg"></div>

  <form id="loginForm">
    <input type="hidden" name="action" value="login">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">

    <div class="mb-3">
      <label class="form-label">Email</label>
      <input type="email" name="email" id="email" class="form-control" placeholder="admin@email.com">
      <div class="err" id="err_email"></div>
    </div>

    <div class="mb-4">
      <label class="form-label">Password</label>
      <div class="input-group">
        <input type="password" name="password" id="password" class="form-control" placeholder="Password">
        <button class="btn btn-outline-secondary" type="button" onclick="togglePass()"><i class="fas fa-eye" id="eyeIcon"></i></button>
      </div>
      <div class="err" id="err_pass"></div>
    </div>

    <button type="submit" class="btn-main">Login</button>
    <p class="text-center mt-3" style="font-size:13px">No account? <a href="register.php">Register</a></p>
  </form>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
function togglePass() {
  var input = document.getElementById('password');
  var icon  = document.getElementById('eyeIcon');
  if (input.type === 'password') {
    input.type = 'text';
    icon.className = 'fas fa-eye-slash';
  } else {
    input.type = 'password';
    icon.className = 'fas fa-eye';
  }
}

$('#loginForm').on('submit', function(e) {
  e.preventDefault();
  $('.err').text('');
  $('#msg').removeClass('success error').hide().text('');

  var email = $('#email').val().trim();
  var pass  = $('#password').val();
  var ok    = true;

  if (!email) { $('#err_email').text('Email is required.'); ok = false; }
  if (!pass)  { $('#err_pass').text('Password is required.'); ok = false; }

  if (!ok) return;

  $.ajax({
    url: '../controllers/admin_controller.php',
    type: 'POST',
    data: $(this).serialize(),
    dataType: 'json',
    success: function(res) {
      if (res.status == 'success') {
        $('#msg').addClass('success').text(res.msg).show();
        setTimeout(function() { window.location = 'dashboard.php'; }, 1000);
      } else {
        if (res.field == 'email') $('#err_email').text(res.msg);
        if (res.field == 'pass')  $('#err_pass').text(res.msg);
        if (!res.field) $('#msg').addClass('error').text(res.msg).show();
      }
    }
  });
});
</script>
</body>
</html>
