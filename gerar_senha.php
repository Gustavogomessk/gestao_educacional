<?php
$senha = 'admin123';
$hash = password_hash($senha, PASSWORD_DEFAULT);
echo "Senha original: " . $senha . "\n";
echo "Hash gerado: " . $hash . "\n";
?> 