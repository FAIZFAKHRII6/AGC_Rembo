<?php
require 'db.php';
 = ->query('SHOW TABLES');
echo implode(', ', ->fetchAll(PDO::FETCH_COLUMN));
