<?php

require 'db-config.php';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $name        = trim($_POST['movie_name']);
    $category    = trim($_POST['category']);
    $description = $_POST['movie_desc'];
    $rel_date    = $_POST['rel_date'];
    $movie_image = '';

    if (isset($_FILES['movie_img']) && $_FILES['movie_img']['error'] === 0) {

        $img_name = $_FILES['movie_img']['name'];
        $tmp_name = $_FILES['movie_img']['tmp_name'];

        $img_ex = pathinfo($img_name, PATHINFO_EXTENSION);
        $img_ex_loc = strtolower($img_ex);

        $allowed = ["jpg", "jpeg", "png"];

        if (in_array($img_ex_loc, $allowed)) {

            $new_image_name = uniqid("IMG-", true) . '.' . $img_ex_loc;
            $img_upload_path = 'uploads/' . $new_image_name;

            if (!is_dir('uploads')) {
                mkdir('uploads', 0777, true);
            }

            if (move_uploaded_file($tmp_name, $img_upload_path)) {
                $movie_image = $new_image_name;
            } else {
                $error = "Failed to upload image.";
            }

        } else {
            $error = "You can only upload PNG, JPG, or JPEG files.";
        }

    } else {
        $error = "Please add movie poster.";
    }

    if (empty($error)) {
        try {
            $sql = "INSERT INTO movie_list (movie_name, movie_category, movie_desc, release_date, movie_img) VALUES (?,?,?,?,?)";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([$name, $category, $description, $rel_date, $movie_image]);

            $success = "Movie Added Successfully";

        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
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