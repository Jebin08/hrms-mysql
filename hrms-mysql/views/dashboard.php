<?php
require_once '../config/db.php';
if (empty($_SESSION['admin_id'])) { header("Location: login.php"); exit; }

// Get states for dropdown
$states = $pdo->query("SELECT * FROM states ORDER BY name")->fetchAll();

// Get stats from view
$stats = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'active'   THEN 1 ELSE 0 END) AS active,
        SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) AS inactive
    FROM employees
")->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Dashboard - HRMS</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<style>
  body { background: #f0f2f5; font-family: 'Segoe UI', sans-serif; }

  /* Navbar */
  .navbar { background: #1a237e; padding: 12px 24px; }
  .navbar-brand { color: #fff !important; font-weight: 700; font-size: 20px; letter-spacing: 1px; }
  .nav-admin { color: #c5cae9; font-size: 14px; }
  .btn-logout { background: transparent; border: 1px solid #7986cb; color: #c5cae9; font-size: 13px; padding: 4px 14px; border-radius: 6px; }
  .btn-logout:hover { background: #283593; color: #fff; }

  /* Stat Cards */
  .stat-box { border-radius: 10px; padding: 18px 20px; color: #fff; display: flex; align-items: center; gap: 14px; margin-bottom: 16px; }
  .stat-box i { font-size: 32px; opacity: 0.85; }
  .stat-box h3 { font-size: 28px; font-weight: 700; margin: 0; }
  .stat-box p  { font-size: 13px; margin: 0; opacity: 0.9; }
  .blue  { background: linear-gradient(135deg, #1565c0, #42a5f5); }
  .green { background: linear-gradient(135deg, #2e7d32, #66bb6a); }
  .red   { background: linear-gradient(135deg, #b71c1c, #ef5350); }

  /* Card */
  .card { border: none; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.07); }
  .card-header { background: #fff; border-bottom: 2px solid #e8eaf6; font-weight: 600; color: #1a237e; padding: 14px 20px; border-radius: 10px 10px 0 0 !important; }

  /* Employee Form */
  #empFormSection { display: none; background: #f8f9ff; border-bottom: 2px solid #e8eaf6; padding: 20px; }
  .form-label { font-size: 13px; font-weight: 500; margin-bottom: 4px; }
  .form-control, .form-select { font-size: 13px; border-radius: 7px; }
  .err { color: red; font-size: 12px; margin-top: 3px; }
  .msg-box { padding: 10px 14px; border-radius: 7px; font-size: 13px; margin-bottom: 12px; display: none; }
  .msg-box.success { background: #e8f5e9; color: #2e7d32; display: block; }
  .msg-box.error   { background: #ffebee; color: #c62828; display: block; }

  /* Table */
  .table thead { background: #1a237e; color: #fff; }
  .table thead th { font-size: 13px; font-weight: 500; padding: 11px 14px; white-space: nowrap; }
  .table tbody td { font-size: 13px; vertical-align: middle; }
  .table tbody tr:hover { background: #e8eaf6; }
</style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar d-flex justify-content-between align-items-center">
  <span class="navbar-brand"><i class="fas fa-building me-2"></i>HRMS</span>
  <div class="d-flex align-items-center gap-3">
    <span class="nav-admin"><i class="fas fa-user-shield me-1"></i><?= clean($_SESSION['admin_name']) ?></span>
    <button class="btn-logout" id="logoutBtn"><i class="fas fa-sign-out-alt me-1"></i>Logout</button>
  </div>
</nav>

<div class="container-fluid px-4 py-4">

  <!-- Stats -->
  <div class="row mb-3">
    <div class="col-md-4">
      <div class="stat-box blue">
        <i class="fas fa-users"></i>
        <div><h3><?= $stats['total'] ?? 0 ?></h3><p>Total Employees</p></div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="stat-box green">
        <i class="fas fa-user-check"></i>
        <div><h3><?= $stats['active'] ?? 0 ?></h3><p>Active</p></div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="stat-box red">
        <i class="fas fa-user-times"></i>
        <div><h3><?= $stats['inactive'] ?? 0 ?></h3><p>Inactive</p></div>
      </div>
    </div>
  </div>

  <!-- Main Card -->
  <div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
      <span><i class="fas fa-table me-2"></i>Employee List</span>
      <button class="btn btn-primary btn-sm" id="toggleBtn" onclick="showAddForm()">
        <i class="fas fa-plus me-1"></i>Add Employee
      </button>
    </div>

    <!-- Employee Form (hidden by default) -->
    <div id="empFormSection">
      <h6 id="formTitle" class="mb-3" style="color:#1a237e; font-weight:600;">
        <i class="fas fa-user-plus me-2"></i>Add Employee
      </h6>

      <div id="formMsg" class="msg-box"></div>

      <form id="empForm" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="emp_id" id="emp_id" value="">
        <input type="hidden" name="action" id="formAction" value="add">

        <div class="row">
          <div class="col-md-3 mb-3">
            <label class="form-label">Name <span class="text-danger">*</span></label>
            <input type="text" name="name" id="f_name" class="form-control" placeholder="Full name">
            <div class="err" id="err_name"></div>
          </div>
          <div class="col-md-3 mb-3">
            <label class="form-label">Email <span class="text-danger">*</span></label>
            <input type="email" name="email" id="f_email" class="form-control" placeholder="Email">
            <div class="err" id="err_email"></div>
          </div>
          <div class="col-md-3 mb-3">
            <label class="form-label">Phone <span class="text-danger">*</span></label>
            <input type="text" name="phone" id="f_phone" class="form-control" placeholder="10 digits">
            <div class="err" id="err_phone"></div>
          </div>
          <div class="col-md-3 mb-3">
            <label class="form-label">Age <span class="text-danger">*</span></label>
            <input type="number" name="age" id="f_age" class="form-control" placeholder="18-65" min="18" max="65">
            <div class="err" id="err_age"></div>
          </div>

          <!-- Gender Radio -->
          <div class="col-md-3 mb-3">
            <label class="form-label">Gender <span class="text-danger">*</span></label>
            <div class="d-flex gap-3 mt-1">
              <div class="form-check">
                <input class="form-check-input" type="radio" name="gender" value="male" id="r_male">
                <label class="form-check-label" for="r_male">Male</label>
              </div>
              <div class="form-check">
                <input class="form-check-input" type="radio" name="gender" value="female" id="r_female">
                <label class="form-check-label" for="r_female">Female</label>
              </div>
              <div class="form-check">
                <input class="form-check-input" type="radio" name="gender" value="other" id="r_other">
                <label class="form-check-label" for="r_other">Other</label>
              </div>
            </div>
            <div class="err" id="err_gender"></div>
          </div>

          <!-- State (dynamic) -->
          <div class="col-md-3 mb-3">
            <label class="form-label">State <span class="text-danger">*</span></label>
            <select name="state_id" id="f_state" class="form-select" onchange="loadDistricts(this.value)">
              <option value="">-- Select State --</option>
              <?php foreach ($states as $s): ?>
                <option value="<?= $s['id'] ?>"><?= clean($s['name']) ?></option>
              <?php endforeach; ?>
            </select>
            <div class="err" id="err_state_id"></div>
          </div>

          <!-- District (loaded by AJAX) -->
          <div class="col-md-3 mb-3">
            <label class="form-label">District <span class="text-danger">*</span></label>
            <select name="district_id" id="f_district" class="form-select">
              <option value="">-- Select District --</option>
            </select>
            <div class="err" id="err_district_id"></div>
          </div>

          <!-- File Upload -->
          <div class="col-md-3 mb-3">
            <label class="form-label">Photo / Document</label>
            <input type="file" name="emp_file" id="f_file" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
            <small class="text-muted">JPG, PNG, PDF - Max 2MB</small>
            <div class="err" id="err_file"></div>
            <div id="current_file" class="text-primary" style="font-size:12px;"></div>
          </div>

          <!-- Skills Checkboxes -->
          <div class="col-md-6 mb-3">
            <label class="form-label">Skills <span class="text-danger">*</span></label>
            <div class="d-flex flex-wrap gap-3 mt-1">
              <?php
              $skill_list = ['PHP','JavaScript','Python','Java','React','MySQL','PostgreSQL','Laravel'];
              foreach ($skill_list as $sk):
              ?>
              <div class="form-check">
                <input class="form-check-input skill-cb" type="checkbox" name="skills[]" value="<?= $sk ?>" id="sk_<?= $sk ?>">
                <label class="form-check-label" for="sk_<?= $sk ?>"><?= $sk ?></label>
              </div>
              <?php endforeach; ?>
            </div>
            <div class="err" id="err_skills"></div>
          </div>

          <!-- Username -->
          <div class="col-md-3 mb-3">
            <label class="form-label">Username <span class="text-danger">*</span></label>
            <input type="text" name="username" id="f_username" class="form-control" placeholder="Login username">
            <div class="err" id="err_username"></div>
          </div>

          <!-- Password -->
          <div class="col-md-3 mb-3">
            <label class="form-label">Password <span class="text-danger">*</span></label>
            <input type="password" name="password" id="f_password" class="form-control" placeholder="Min 6 chars">
            <div class="err" id="err_password"></div>
          </div>

          <!-- Confirm Password -->
          <div class="col-md-3 mb-3">
            <label class="form-label">Confirm Password</label>
            <input type="password" name="confirm_password" id="f_cpassword" class="form-control" placeholder="Repeat password">
            <div class="err" id="err_confirm_password"></div>
          </div>
        </div><!-- row end -->

        <div class="d-flex gap-2 mt-1">
          <button type="submit" class="btn btn-success btn-sm" id="submitBtn">
            <i class="fas fa-save me-1"></i>Save
          </button>
          <button type="button" class="btn btn-secondary btn-sm" onclick="hideForm()">
            <i class="fas fa-times me-1"></i>Cancel
          </button>
        </div>
      </form>
    </div><!-- form section end -->

    <!-- Table -->
    <div class="card-body">
      <div id="tableMsg" class="msg-box"></div>
      <table id="empTable" class="table table-bordered table-hover">
        <thead>
          <tr>
            <th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>Age</th>
            <th>Gender</th><th>State</th><th>District</th><th>Skills</th><th>File</th><th>Action</th>
          </tr>
        </thead>
        <tbody id="tableBody">
          <tr><td colspan="11" class="text-center text-muted">Loading...</td></tr>
        </tbody>
      </table>
    </div>
  </div>

</div><!-- container end -->

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<script>
var csrf = '<?= csrf_token() ?>';
var dt;

$(document).ready(function() {
  loadTable();

  // Logout
  $('#logoutBtn').on('click', function() {
    $.post('../controllers/admin_controller.php', { action: 'logout', csrf: csrf }, function() {
      window.location = 'login.php';
    });
  });
});

// ── Load Employee Table ─────────────────────────────
function loadTable() {
  if (dt) { dt.destroy(); }

  $.ajax({
    url: '../controllers/employee_controller.php',
    type: 'GET',
    data: { action: 'get_all' },
    dataType: 'json',
    success: function(rows) {
      var html = '';
      if (rows.length == 0) {
        html = '<tr><td colspan="11" class="text-center text-muted">No employees found.</td></tr>';
      } else {
        $.each(rows, function(i, e) {
          var fileBtn = e.file_path
            ? '<a href="../uploads/' + e.file_path + '" target="_blank" class="btn btn-outline-info btn-sm"><i class="fas fa-file"></i></a>'
            : '-';
          html += '<tr id="row_' + e.id + '">';
          html += '<td>' + (i+1) + '</td>';
          html += '<td>' + e.name + '</td>';
          html += '<td>' + e.email + '</td>';
          html += '<td>' + e.phone + '</td>';
          html += '<td>' + e.age + '</td>';
          html += '<td>' + e.gender + '</td>';
          html += '<td>' + (e.state_name || '') + '</td>';
          html += '<td>' + (e.district_name || '') + '</td>';
          html += '<td><small>' + (e.skills || '') + '</small></td>';
          html += '<td>' + fileBtn + '</td>';
          html += '<td>';
          html += '<button class="btn btn-warning btn-sm me-1" onclick="editEmployee(' + e.id + ')"><i class="fas fa-edit"></i></button>';
          html += '<button class="btn btn-danger btn-sm" onclick="deleteEmployee(' + e.id + ', \'' + e.name + '\')"><i class="fas fa-trash"></i></button>';
          html += '</td></tr>';
        });
      }
      $('#tableBody').html(html);
      dt = $('#empTable').DataTable({ pageLength: 10, order: [[0,'asc']] });
    }
  });
}

// ── Show Add Form ───────────────────────────────────
function showAddForm() {
  resetForm();
  $('#formTitle').html('<i class="fas fa-user-plus me-2"></i>Add Employee');
  $('#formAction').val('add');
  $('#submitBtn').html('<i class="fas fa-save me-1"></i>Save');
  $('#empFormSection').slideDown();
  $('#toggleBtn').html('<i class="fas fa-times me-1"></i>Close').removeClass('btn-primary').addClass('btn-secondary');
}

function hideForm() {
  $('#empFormSection').slideUp();
  $('#toggleBtn').html('<i class="fas fa-plus me-1"></i>Add Employee').removeClass('btn-secondary').addClass('btn-primary');
  resetForm();
}

function resetForm() {
  $('#empForm')[0].reset();
  $('#emp_id').val('');
  $('.err').text('');
  $('#formMsg').removeClass('success error').hide().text('');
  $('#f_district').html('<option value="">-- Select District --</option>');
  $('#current_file').text('');
}

// ── Load Districts (AJAX) ───────────────────────────
function loadDistricts(state_id, selected) {
  $('#f_district').html('<option value="">Loading...</option>');
  if (!state_id) { $('#f_district').html('<option value="">-- Select District --</option>'); return; }

  $.ajax({
    url: '../controllers/employee_controller.php',
    type: 'GET',
    data: { action: 'get_districts', state_id: state_id },
    dataType: 'json',
    success: function(data) {
      var html = '<option value="">-- Select District --</option>';
      $.each(data, function(i, d) {
        var sel = (selected && d.id == selected) ? 'selected' : '';
        html += '<option value="' + d.id + '" ' + sel + '>' + d.name + '</option>';
      });
      $('#f_district').html(html);
    }
  });
}

// ── Edit Employee ───────────────────────────────────
function editEmployee(id) {
  $.ajax({
    url: '../controllers/employee_controller.php',
    type: 'GET',
    data: { action: 'get_employee', id: id },
    dataType: 'json',
    success: function(emp) {
      if (!emp || emp.status == 'error') { alert('Employee not found.'); return; }

      // Show form
      $('#empFormSection').slideDown();
      $('#toggleBtn').html('<i class="fas fa-times me-1"></i>Close').removeClass('btn-primary').addClass('btn-secondary');
      $('#formTitle').html('<i class="fas fa-user-edit me-2"></i>Edit Employee');
      $('#formAction').val('edit');
      $('#emp_id').val(emp.id);
      $('#submitBtn').html('<i class="fas fa-save me-1"></i>Update');

      // Fill fields
      $('#f_name').val(emp.name);
      $('#f_email').val(emp.email);
      $('#f_phone').val(emp.phone);
      $('#f_age').val(emp.age);
      $('#f_username').val(emp.username);

      // Gender radio
      $('input[name="gender"][value="' + emp.gender + '"]').prop('checked', true);

      // State and district
      $('#f_state').val(emp.state_id);
      loadDistricts(emp.state_id, emp.district_id);

      // Skills checkboxes
      $('.skill-cb').prop('checked', false);
      if (emp.skills) {
        var skills = emp.skills.split(', ');
        $.each(skills, function(i, s) {
          $('#sk_' + s.trim()).prop('checked', true);
        });
      }

      // Show current file name
      if (emp.file_path) {
        $('#current_file').text('Current: ' + emp.file_path);
      }

      // Scroll to form
      $('html, body').animate({ scrollTop: $('#empFormSection').offset().top - 80 }, 400);
    }
  });
}

// ── Delete Employee ─────────────────────────────────
function deleteEmployee(id, name) {
  if (!confirm('Delete employee "' + name + '"?')) return;

  $.ajax({
    url: '../controllers/employee_controller.php',
    type: 'POST',
    data: { action: 'delete', emp_id: id, csrf: csrf },
    dataType: 'json',
    success: function(res) {
      if (res.status == 'success') {
        showTableMsg(res.msg, 'success');
        loadTable(); // Reload table
      } else {
        showTableMsg(res.msg, 'error');
      }
    }
  });
}

// ── Submit Form (Add / Edit) ────────────────────────
$('#empForm').on('submit', function(e) {
  e.preventDefault();

  $('.err').text('');
  $('#formMsg').removeClass('success error').hide().text('');

  // Client-side validation
  var name     = $('#f_name').val().trim();
  var email    = $('#f_email').val().trim();
  var phone    = $('#f_phone').val().trim();
  var age      = $('#f_age').val();
  var state    = $('#f_state').val();
  var district = $('#f_district').val();
  var gender   = $('input[name="gender"]:checked').val();
  var skills   = $('.skill-cb:checked').length;
  var username = $('#f_username').val().trim();
  var pass     = $('#f_password').val();
  var cpass    = $('#f_cpassword').val();
  var isEdit   = $('#formAction').val() == 'edit';
  var ok = true;

  if (!name)    { $('#err_name').text('Name is required.');     ok = false; }
  if (!email)   { $('#err_email').text('Email is required.');   ok = false; }
  else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { $('#err_email').text('Enter valid email.'); ok = false; }
  if (!/^[0-9]{10}$/.test(phone)) { $('#err_phone').text('Phone must be 10 digits.'); ok = false; }
  if (!age || age < 18 || age > 65) { $('#err_age').text('Age must be 18 to 65.'); ok = false; }
  if (!state)    { $('#err_state_id').text('Select a state.');    ok = false; }
  if (!district) { $('#err_district_id').text('Select a district.'); ok = false; }
  if (!gender)   { $('#err_gender').text('Select gender.');      ok = false; }
  if (skills == 0) { $('#err_skills').text('Select at least one skill.'); ok = false; }
  if (!username) { $('#err_username').text('Username is required.'); ok = false; }

  if (!isEdit) {
    if (pass.length < 6) { $('#err_password').text('Minimum 6 characters.'); ok = false; }
    if (pass !== cpass)  { $('#err_confirm_password').text('Passwords do not match.'); ok = false; }
  } else {
    if (pass && pass.length < 6) { $('#err_password').text('Minimum 6 characters.'); ok = false; }
    if (pass && pass !== cpass)  { $('#err_confirm_password').text('Passwords do not match.'); ok = false; }
  }

  if (!ok) return;

  var formData = new FormData(this);

  $('#submitBtn').prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Saving...');

  $.ajax({
    url: '../controllers/employee_controller.php',
    type: 'POST',
    data: formData,
    processData: false,
    contentType: false,
    dataType: 'json',
    success: function(res) {
      $('#submitBtn').prop('disabled', false).html('<i class="fas fa-save me-1"></i>' + (isEdit ? 'Update' : 'Save'));

      if (res.status == 'success') {
        $('#formMsg').addClass('success').text(res.msg).show();
        setTimeout(function() { hideForm(); loadTable(); }, 1200);
      } else {
        // Show server field error
        if (res.field) {
          $('#err_' + res.field).text(res.msg);
        } else {
          $('#formMsg').addClass('error').text(res.msg).show();
        }
      }
    },
    error: function() {
      $('#submitBtn').prop('disabled', false).html('<i class="fas fa-save me-1"></i>Save');
      $('#formMsg').addClass('error').text('Something went wrong. Try again.').show();
    }
  });
});

// ── Show table message ──────────────────────────────
function showTableMsg(msg, type) {
  $('#tableMsg').removeClass('success error').addClass(type).text(msg).show();
  setTimeout(function() { $('#tableMsg').hide(); }, 3000);
}
</script>
</body>
</html>
