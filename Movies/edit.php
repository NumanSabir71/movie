<?php
require 'db-config.php';

$error = '';
$success = '';
$movie = null;

if (isset($_GET['id'])) {
    $id = (int) $_GET['id'];

    $sql = $pdo->prepare("SELECT * FROM movie_list WHERE id = ?");
    $sql->execute([$id]);
    $movie = $sql->fetch(PDO::FETCH_ASSOC);

    if (!$movie) {
        die("Movie not found!");
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id        = (int) $_POST['id'];
    $name      = trim($_POST['movie_name']);
    $category  = trim($_POST['category']);
    $desc      = trim($_POST['movie_desc']);
    $rel_date  = $_POST['rel_date'];

    $new_image = $movie['movie_img']; 


    if (!empty($_FILES['movie_img']['name']) && $_FILES['movie_img']['error'] === 0) {

        $img_ex = strtolower(pathinfo($_FILES['movie_img']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','webp'];

        if (!in_array($img_ex, $allowed)) {
            $error = "Invalid image format!";
        } else {
            $new_img_name = uniqid("MOVIE-", true) . '.' . $img_ex;

            if (move_uploaded_file($_FILES['movie_img']['tmp_name'], 'uploads/' . $new_img_name)) {

  
                if (!empty($movie['movie_img']) && file_exists('uploads/' . $movie['movie_img'])) {
                    unlink('uploads/' . $movie['movie_img']);
                }

                $new_image = $new_img_name;
            }
        }
    }

    if (!$error) {
        $sql = $pdo->prepare("
            UPDATE movie_list 
            SET movie_name=?, movie_category=?, movie_desc=?, release_date=?, movie_img=? 
            WHERE id=?
        ");

        if ($sql->execute([$name, $category, $desc, $rel_date, $new_image, $id])) {
            header("Location: edit.php?msg=UpdatedSuccessfully");
            exit;
        } else {
            $error = "Update failed!";
        }
    }
}
?>

<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Insert Data</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <?php include 'templates/header.php'; ?>
</head>

<body>
    <div class="container">
        <form action="" method="post" enctype="multipart/form-data">
            <h2 class="text-center my-4">Add Movie</h2>
            <?php if($error) : ?>
            <p style="color:red;" class="text-center"><?php echo ($error);?>
                <?php endif; ?>

                <?php if($success) :?>
                    <p style = "color:green;" class = "text-center"><?php echo ($success);?>
                    <?php endif; ?>
            <div class = "mb-3">
                <input type="hidden" name="id" value="<?php echo $movie['id']; ?>">
                </div>
            <div class="mb-3">
                <label for="exampleFormControlInput1" class="form-label">Movie Name</label>
                <input type="text" class="form-control" id="exampleFormControlInput1" name="movie_name">
            </div>
            <div class="mb-3">
                <label for="exampleFormControlInput1" class="form-label">Movie Category</label>
                <input type="text" class="form-control" id="exampleFormControlInput2" name="category">
            </div>
            <div class="mb-3">
                <label for="exampleFormControlInput1" class="form-label">Movie Description</label>
                <input type="text" class="form-control" id="exampleFormControlInput3" name="movie_desc">
            </div>
            <div class="mb-3">
                <label for="exampleFormControlInput1" class="form-label">Release Date</label>
                <input type="date" class="form-control" id="exampleFormControlInput4" name="rel_date">
            </div>
            <div class="mb-3">
                <label for="formFile" class="form-label">Choose File</label>
                <input class="form-control" type="file" id="formFile" name="movie_img">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary mb-3" name="submit">Submit</button>
            </div>
        </form>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous">
    </script>
</body>
<?php include 'templates/footer.php';?>

</html>