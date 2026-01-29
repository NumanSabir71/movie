<?php
require 'db-config.php';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST'){
    $user_name = trim($_POST['user_name']);
    $user_email = trim($_POST['email_address']);
    $password = $_POST['password'];
    $cpassword = $_POST['cpassword'];

    if($password!==$cpassword){
        $error = "Password do not Match";
    } elseif (strlen($password) < 8){
        $error = "Password must be 8 characters long";
    } elseif (empty($user_name) || empty($user_email)){
        $error = "Username and Email cannot be empty";
    } else {
        $hashed_pass = password_hash($password, PASSWORD_DEFAULT);

        try {
            $sql = $pdo->prepare("INSERT INTO user (username, email_address, password) VALUES (?,?,?)");
            $sql->execute([$user_name, $user_email, $hashed_pass]);
            $success = "Created account successfully";
            
        } catch (PDOException $e) {
            if ($e->getCode() == 23000){
                $error = "Username and Email already exists";
            }
            else{
                $error = "An error occurred. Please try again";
            }
        }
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
            <h2 class="text-center my-4">Signup to Website</h2>
            <?php if($error) : ?>
            <p style="color:red;" class="text-center"><?php echo ($error);?>
                <?php endif; ?>

                <?php if($success) :?>
                    <p style = "color:green;" class = "text-center"><?php echo ($success);?>
                    <?php endif; ?>
            <div class="mb-3">
                <label for="exampleFormControlInput1" class="form-label">Username</label>
                <input type="text" class="form-control" id="exampleFormControlInput1" name="user_name">
            </div>
            <div class="mb-3">
                <label for="exampleFormControlInput1" class="form-label">Email Address</label>
                <input type="email" class="form-control" id="exampleFormControlInput2" name="email_address">
            </div>
            <div class="mb-3">
                <label for="exampleFormControlInput1" class="form-label">Password</label>
                <input type="password" class="form-control" id="exampleFormControlInput3" name="password">
            </div>
            <div class="mb-3">
                <label for="exampleFormControlInput1" class="form-label">Confirm Password</label>
                <input type="password" class="form-control" id="exampleFormControlInput4" name="cpassword">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary mb-3" name="submit">Signup</button>
            </div>
        </form>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
  </body>
  <?php include 'templates/footer.php';?>
</html>
