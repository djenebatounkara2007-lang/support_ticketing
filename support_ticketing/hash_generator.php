<?php
$password = 'admin123';
$hash = password_hash($password, PASSWORD_DEFAULT);
echo "Mot de passe : " . $password . "<br>";
echo "Hash à copier : <strong>" . $hash . "</strong>";
?>