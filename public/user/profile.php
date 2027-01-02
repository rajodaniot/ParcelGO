<!-- <!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>My Profile</title>
    </head>
    <body>

    </body>
</html>
 -->

<?php
// profile.php : write your code here (Lab 12 tutorial)
// require_once "auth.php";
// require_once "db.php";
require_once __DIR__ . '/../app/config/db.php';

$username = $_SESSION["user"];

$stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc();

$pageTitle = "My Profile";
include "../views/user/header.php";
?>
<h2>My Profile</h2>

<?php
if (isset($_GET["msg"]) && $_GET["msg"] == "saved") {
    echo "<div class='info'>Your profile is saved.</div>";
}
?>

<?php if (!$profile || $profile["name"] == "") { ?>
    <p>Your profile is not complete yet.</p>
    <p><a class="btn" href="profile_edit.php">Complete my profile</a></p>
<?php } else { ?>
    <div class="card">
        <div class="card-photo">
            <?php if ($profile["photo"] != "") { ?>
                <img class="photo" src="uploads/<?php echo htmlspecialchars($profile["photo"]); ?>?
<?php echo time(); ?>" alt="Photo">
        <?php } else { ?>
            <div class="photo nophoto"><?php echo strtoupper(substr($profile["name"], 0, 1)); 
?></div>
       <?php } ?>
    </div>
    <div class="card-info">
        <h3><?php echo htmlspecialchars($profile["name"]); ?></h3>
        <p class="member">Member: <?php echo htmlspecialchars($username); ?></p>
        <table class="details">
            <tr><td>Email</td><td><?php echo htmlspecialchars($profile["email"]); ?></td></tr>
            <tr><td>Phone</td><td><?php echo htmlspecialchars($profile["phone"]); ?></td></tr>
            <tr><td>Address</td><td><?php echo nl2br(htmlspecialchars($profile["address"])); ?> </td></tr>
        </table>
        <p><a class="btn" href="profile_edit.php">Edit profile</a></p>
    </div>
</div>
<?php } ?>
<?php include "footer.php"; ?>