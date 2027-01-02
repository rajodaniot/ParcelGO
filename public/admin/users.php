<?php require_once __DIR__ . '/../../app/config/app.php';
$page = 'users';
$title = 'User List';
$css = ['admin.css'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <?php require_once ROOT . '/views/shared/head.php';?>

</head>

<body>

<?php require_once ROOT . '/views/admin/header.php';?>

<main class="page">
  <div class="head">
    <h1>USER LIST</h1>
    <label class="search">
      <span aria-hidden="true">&#128269;</span>
      <input name="q" type="search" placeholder="Enter User Detail" aria-label="Search users">
    </label>
    <div class="sortbar" style="flex-basis:100%">
      <a class="dir" href="#" title="Toggle order" aria-label="Toggle sort order">&#8645;</a>
      <select id="sort" name="sort" aria-label="Sort by">
        <option value="added">Sort By: Recently Added</option>
        <option value="registered">Sort By: Registration Date</option>
        <option value="login">Sort By: Last Login</option>
        <option value="id">Sort By: User ID</option>
      </select>
    </div>
  </div>

  <div class="wrap">
    <table>
      <thead>
        <tr>
          <th>USER ID</th><th>PHONE NO.</th><th>TOTAL<br>PARCEL</th>
          <th>REGISTERED<br>DATE</th><th>LAST<br>LOGIN</th><th>ROLE</th><th>ACTIONS</th>
        </tr>
      </thead>
      <tbody>
        <tr><td colspan="7" class="empty">No users registered yet.</td></tr>
      </tbody>
    </table>
  </div>
</main>

  <?php require_once ROOT . '/views/admin/footer.php';?>

</body>
</html>