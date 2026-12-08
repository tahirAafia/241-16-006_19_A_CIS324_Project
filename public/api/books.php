<?php
/**
 * JSON API Endpoint – Available Books
 * Returns list of books as JSON for front-end consumption (fetch / AJAX)
 * Used for Q6 analysis: Web API vs traditional form submission
 */
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/controllers/Auth.php';
require_once __DIR__ . '/../../app/models/Library.php';

Auth::start();

// Optional: require login for this endpoint
// Auth::requireLogin();

$lib = new Library();

// Query parameters
$q      = trim($_GET['q'] ?? '');
$genre  = (int)($_GET['genre'] ?? 0);
$status = $_GET['status'] ?? 'available'; // available | all

try {
    $books = $lib->searchBooks($q, $genre > 0 ? $genre : null, $status === 'available');

    $payload = [
        'success' => true,
        'count'   => count($books),
        'data'    => array_map(function ($b) {
            return [
                'id'               => (int)$b['id'],
                'isbn'             => $b['isbn'],
                'title'            => $b['title'],
                'author'           => $b['author'],
                'genre'            => $b['genre_name'] ?? null,
                'available_copies' => (int)$b['available_copies'],
                'total_copies'     => (int)$b['total_copies'],
                'status'           => $b['status'],
            ];
        }, $books),
        'meta' => [
            'generated_at' => date('c'),
            'query'        => $q,
        ]
    ];

    echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => 'Server error while fetching books.'
    ]);
}
