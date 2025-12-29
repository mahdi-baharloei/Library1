<?php

require_once 'includes/config.php';
require_once 'includes/validate.php';

header('Content-Type: application/json');

$query = isset($_GET['q']) ? validate_input($_GET['q']) : '';
$results = [];

if (strlen($query) >= 2) {
    $stmt = $conn->prepare("SELECT title as text, id as value, 'book' as type FROM books WHERE title LIKE ? LIMIT 5");
    $search = "%$query%";
    $stmt->bind_param("s", $search);
    $stmt->execute();
    $books = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    $stmt = $conn->prepare("SELECT DISTINCT author as text, author as value, 'author' as type FROM books WHERE author LIKE ? LIMIT 5");
    $stmt->bind_param("s", $search);
    $stmt->execute();
    $authors = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    $results = array_merge($books, $authors);
    
    foreach ($results as &$result) {
        $result['icon'] = $result['type'] === 'book' ? 'book' : 'user';
    }
}

echo json_encode($results);
$conn->close();
?>