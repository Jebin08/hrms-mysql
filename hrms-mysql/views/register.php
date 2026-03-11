<?php
require_once '../config/db.php';
if (!empty($_SESSION['admin_id'])) { header("Location: dashboard.php"); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Register - HRMS</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
  body { background: #1a237e; min-height: 100vh; display: flex; align-items: center; justify-content: center; font-family: 'Segoe UI', sans-serif; }
  .box { background: #fff; border-radius: 12px; padding: 40px 36px; width: 100%; max-width: 420px; box-shadow: 0 8px 32px rgba(0,0,0,0.2); }
  .logo { text-align: center; margin-bottom: 20px; }
  .logo i { font-size: 42px; color: #1a237e; }
  .logo h4 { color: #1a237e; font-weight: 700; margin: 6px 0 0; }
  .logo p { color: #888; font-size: 13px; }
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
    <p>Admin Registration</p>
  </div>

  <div id="msg" class="msg"></div>

  <form id="registerForm">
    <input type="hidden" name="action" value="register">
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">

    <div class="mb-3">
      <label class="form-label">Full Name</label>
      <input type="text" name="name" id="name" class="form-control" placeholder="Your name">
      <div class="err" id="err_name"></div>
    </div>

    <div class="mb-3">
      <label class="form-label">Email</label>
      <input type="email" name="email" id="email" class="form-control" placeholder="admin@email.com">
      <div class="err" id="err_email"></div>
    </div>

    <div class="mb-3">
      <label class="form-label">Password</label>
      <input type="password" name="password" id="password" class="form-control" placeholder="Min 6 characters">
      <div class="err" id="err_pass"></div>
    </div>

    <div class="mb-4">
      <label class="form-label">Confirm Password</label>
      <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Repeat password">
      <div class="err" id="err_cpass"></div>
    </div>

    <button type="submit" class="btn-main">Register</button>
    <p class="text-center mt-3" style="font-size:13px">Already have account? <a href="login.php">Login</a></p>
  </form>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
$('#registerForm').on('submit', function(e) {
  e.preventDefault();

  // Clear errors
  $('.err').text('');
  $('#msg').removeClass('success error').hide().text('');

  // Client validation
  var name  = $('#name').val().trim();
  var email = $('#email').val().trim();
  var pass  = $('#password').val();
  var cpass = $('#confirm_password').val();
  var ok    = true;

  if (!name)  { $('#err_name').text('Name is required.');  ok = false; }
  if (!email) { $('#err_email').text('Email is required.'); ok = false; }
  else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { $('#err_email').text('Enter valid email.'); ok = false; }
  if (pass.length < 6) { $('#err_pass').text('Minimum 6 characters.'); ok = false; }
  if (pass !== cpass)  { $('#err_cpass').text('Passwords do not match.'); ok = false; }

  if (!ok) return;

  $.ajax({
    url: '../controllers/admin_controller.php',
    type: 'POST',
    data: $(this).serialize(),
    dataType: 'json',
    success: function(res) {
      if (res.status == 'success') {
        $('#msg').addClass('success').text(res.msg).show();
        setTimeout(function() { window.location = 'login.php'; }, 1500);
      } else {
        if (res.field == 'name')  $('#err_name').text(res.msg);
        if (res.field == 'email') $('#err_email').text(res.msg);
        if (res.field == 'pass')  $('#err_pass').text(res.msg);
        if (res.field == 'cpass') $('#err_cpass').text(res.msg);
        if (!res.field) $('#msg').addClass('error').text(res.msg).show();
      }
    }
  });
});
</script>
</body>
</html>
