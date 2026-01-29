 <?php 
 
 session_start();
 require 'db-config.php';
 if(!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit();
 }
 else {


    try {
        $stmt = $pdo->prepare("SELECT * FROM movie_list ORDER BY id DESC");
        $stmt->execute();
        $movies = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        die("Could not fetch movies" . $e->getMessage());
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
    <div class = "container mt-4">
        <?php 
        if(isset($_SESSION['id'])){
            echo "Welcome " . $_SESSION['user_name_email'] . " you can view the movies";
        }
        ?>
    </div>
    <div class = "container mt-4">
        <a href = "/Projects/Movies/insert.php"><button type="button" class="btn btn-primary">Add Movie</button></a>
    </div>
     <div class="container mt-4">
         <div class="row g-4">

             <?php if (!empty($movies)) : ?>
             <?php foreach ($movies as $movie) : ?>
             <div class="col-md-3">
                 <div class="card h-100">
                     <img src="uploads/<?php echo htmlspecialchars($movie['movie_img']); ?>" class="card-img-top"
                         alt="<?php echo htmlspecialchars($movie['movie_name']); ?>">

                     <div class="card-body">
                         <h5 class="card-title">
                             <?php echo htmlspecialchars($movie['movie_name']); ?>
                         </h5>

                         <p class="card-text">
                             <?php echo htmlspecialchars($movie['movie_desc']); ?>
                         </p>

                         <p class="text-muted small">
                             Release: <?php echo htmlspecialchars($movie['release_date']); ?>
                         </p>

                         <span class="badge bg-primary">
                             <?php echo htmlspecialchars($movie['movie_category']); ?>
                         </span>
                         <a href="delete.php?id=<?php echo $movie['id']; ?>"
                             onclick="return confirm('Are you sure you want to delete this movie?');"
                             style="color: red; text-decoration: none; font-weight: bold;">
                             Delete
                         </a>
                         <a href="edit.php?id=<?php echo $movie['id']; ?>" style="color: blue; text-decoration: none; font-weight: bold;">Edit</a>
                     </div>
                 </div>
             </div>
             <?php endforeach; ?>
             <?php else : ?>
             <p>No movies found.</p>
             <?php endif; ?>

         </div>
     </div>
     <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
         integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous">
     </script>
 </body>
 <?php include 'templates/footer.php';?>

 </html>