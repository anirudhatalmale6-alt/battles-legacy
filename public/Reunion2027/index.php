<?php
/* The survey address with a capital letter - phones capitalise the first
   letter of what is typed, and the server's folder names are case-sensitive. */
$q = $_SERVER['QUERY_STRING'] ?? '';
header('Location: ../reunion2027.php' . ($q !== '' ? '?' . $q : ''), true, 302);
