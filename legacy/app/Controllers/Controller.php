<?php
// app/Controllers/Controller.php
namespace App\Controllers;

class Controller {
    protected $pdo;
    protected $currentUser;
    protected $isOwner;

    public function __construct($pdo, $currentUser) {
        $this->pdo = $pdo;
        $this->currentUser = $currentUser;
        $this->isOwner = ($currentUser['role'] ?? '') === 'owner';
    }

    protected function render($viewPath, $data = []) {
        extract($data);
        $currentUser = $this->currentUser;
        $isOwner = $this->isOwner;
        $pdo = $this->pdo;
        require __DIR__ . '/../../views/' . $viewPath . '.php';
    }

    protected function redirect($url, $successMessage = null, $errorMessage = null) {
        if ($successMessage) $_SESSION['pesan_sukses'] = $successMessage;
        if ($errorMessage) $_SESSION['pesan_error'] = $errorMessage;
        header('Location: ' . $url);
        exit;
    }
}
