<?php
require 'db-config.php';

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    try {

        $stmt = $pdo->prepare("SELECT movie_img FROM movie_list WHERE id = ?");
        $stmt->execute([$id]);
        $movie = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($movie) {


            $image_path = "uploads/" . $movie['movie_img'];
            if (!empty($movie['movie_img']) && file_exists($image_path)) {
                unlink($image_path);
            }


            $delete_stmt = $pdo->prepare("DELETE FROM movie_list WHERE id = ?");
            $delete_stmt->execute([$id]);
        }

        header("Location: movie.php?message=deleted_successfully");
        exit();

    } catch (PDOException $e) {
        die("Error deleting movie: " . $e->getMessage());
    }

} else {
    header("Location: movie.php");
    exit();
}
