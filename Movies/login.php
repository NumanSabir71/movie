<?php
session_start();
require 'db-config.php';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $login_input = $_POST['user_name_email'];
    $password = $_POST['password'];

    $sql = $pdo->prepare("SELECT * FROM user WHERE username = ? OR email_address = ? LIMIT 1");
    $sql->execute([$login_input, $login_input]);
    $userdata = $sql->fetch(PDO::FETCH_ASSOC);

    if($userdata && password_verify($password, $userdata['password'])) {
        $_SESSION['id'] = $userdata['user_id'];
        $_SESSION['user_name_email'] = $userdata['user_name'];
        header("Location: movie.php");
    }
    else {
        $error = "Invalid Username and Password";
    }
}


?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bootstrap demo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <?php include 'templates/header.php'; ?>
  </head>
  
  <body>
<div class="container">
        <form action="" method="post">
            <h2 class="text-center my-4">Login to Website</h2>
            <?php if($error) : ?>
            <p style="color:red;" class="text-center"><?php echo ($error);?>
                <?php endif; ?>

                <?php if($success) :?>
                    <p style = "color:green;" class = "text-center"><?php echo ($success);?>
                    <?php endif; ?>
            <div class="mb-3">
                <label for="exampleFormControlInput1" class="form-label">Username or Email Address</label>
                <input type="text" class="form-control" id="exampleFormControlInput1" name="user_name_email">
            </div>
            <div class="mb-3">
                <label for="exampleFormControlInput1" class="form-label">Password</label>
                <input type="password" class="form-control" id="exampleFormControlInput3" name="password">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary mb-3" name="submit">Login</button>
            </div>
        </form>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
  </body>
  <?php include 'templates/footer.php';?>
</html>