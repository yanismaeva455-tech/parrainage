<?php require __DIR__.'/bootstrap.php';
 use App\Shared\Kernel\Csrf; 
 use App\Shared\Kernel\Session; 
 if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);
 exit('Méthode non autorisée.');
 } Csrf::verify(); Session::destroy(); 
 header('Location: connexion.php'); 
 exit;
