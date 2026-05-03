<?php
include "database.php";

$sql = "CREATE TABLE IF NOT EXISTS `cheating_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `paket` varchar(10) DEFAULT NULL,
  `part` varchar(20) DEFAULT NULL,
  `reason` varchar(255) NOT NULL,
  `exit_count` int(11) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

if ($db->query($sql) === TRUE) {
    echo "Table 'cheating_log' created successfully";
} else {
    echo "Error creating table: " . $db->error;
}
$db->close();
?>
