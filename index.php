<html>
	<head>
		<title>Minecraft Server Status</title>
		<link rel="stylesheet" href="minecraft.css">
	</head>
	<body>
<?php
include_once('MCHandler.php');
echo MCHandler::HandleServers([
	['hostname' => 'play.myriadical.com', 'type' => 'java'],
	['hostname' => 'play.myriadical.com', 'type' => 'bedrock']
]);
?>
	</body>
</html>
