<?php
/* TheBattlesFamily.com/reunion2027 - the short address printed on the Facebook
   pictures - lands on the survey. */
$q = $_SERVER['QUERY_STRING'] ?? '';
header('Location: ../reunion2027.php' . ($q !== '' ? '?' . $q : ''), true, 302);
