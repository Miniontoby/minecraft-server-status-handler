<?php
require 'vendor/autoload.php';

use MCServerStatus\MCPing;
use MCServerStatus\MCQuery;

$debug = false; // set to true to see errors

class MCHandler {
	public function HandleServers($servers) {
		$output = "<div id='server-stats'>\n";
		foreach ($servers as $server) {
			$output .= MCHandler::HandleServer($server);
		}
		return $output . "</div>\n";
	}

	public function HandleServer($options) {
		global $debug;
		$defaultOptions = array("hostname" => "", "type" => "java", "port" => 25565, "method" => "ping");
		$server = array_merge($defaultOptions, $options);

		if ($server['type'] == 'bedrock') {
			$server['method'] = 'query';
			if (!isset($options['port'])) $server['port'] = 19132;
		} elseif ($server['type'] != 'java') return "<h3>Unknown Type '{$server['type']}'</h3>";

		if ($server['method'] == "ping") $response = MCPing::check($server['hostname'], $server['port']);
		elseif ($server['method'] == "query") $response = MCQuery::check($server['hostname'], $server['port']);
		else return "<h3>Unknown Method '{$server['method']}'!</h3>";

		$template = array("favicon" => "./pack.png", "address" => "", "version" => "", "stats" => "", "players" => "", "playerlist" => "", "motd" => "", "mods" => "", 'online' => $response->online);
		if ($server['method'] == "ping") $template = MCHandler::generatePingDataLayout($response, $template);
		else $template = MCHandler::generateQueryDataLayout($response, $template);

		if (!$response->online) {
			$template["address"] = MCHandler::createTextValue("Server", $server['hostname'] . ":" . $server['port']);
			$template["stats"] = MCHandler::createTextValue("Error:", $response->error);
			$template["players"] = "";
		}
		return MCHandler::generateFinalLayout($template);
	}

	private function createTextValue($text, $value) {
		return "<small><b>{$text}</b></small> <code>{$value}</code> ";
	}

	private function createTextBadge($text, $data) {
		$out = "<small><b>{$text}:</b></small> ";
		foreach ($data as $badges) {
			$out .= "<span class='status-badge'>";
			foreach ($badges as $badge) {
				$out .= "<small><b>{$badge[0]}</b></small> {$badge[1]}" . (isset($badge[2]) ? $badge[2] : "");
			}
			$out .= "</span> ";
		}
		return $out;
	}

	private function generatePingDataLayout($response, $template) {
		if ($response->favicon != "") $template["favicon"] = $response->favicon;
		$template["motd"] = $response->getMotdToHtml();
		$template["address"] = MCHandler::createTextValue("Server", $response->hostname . ":" . $response->port);
		$template["version"] = MCHandler::createTextValue("Minecraft", $response->version);
		$template["stats"] = MCHandler::createTextBadge("Stats", [ [ [ "Ping:", $response->ping, "ms" ] ] ] );
		$template["players"] = MCHandler::createTextBadge("Players", [ [ [ "Online:", $response->players, " /" ], [ "", $response->max_players ] ] ] );
		if ($response->sample_player_list != NULL) $template["playerlist"] = MCHandler::createTextValue("Players", implode(', ', $response->sample_player_list));
		if ($response->mods != NULL) $template["mods"] = MCHandler::createTextBadge("Mods", [ [ [ "Modloader:", $response->mods['type'] ] ], [ [ "Mod List:", implode(', ', $response->mods['modList']) ] ] ]);
		return $template;
	}

	private function generateQueryDataLayout($response, $template) {
		$template["motd"] =$response->getMotdToHtml();
		$template["address"] = MCHandler::createTextValue("Server", $response->hostname . ":" . $response->port);
		$template["version"] = MCHandler::createTextValue($response->game_name, $response->version);
		$template["stats"] = MCHandler::createTextBadge("Info", [ [ [ "Map:", $response->map ] ], [ [ "Type:", $response->game_name, "" ], [ "", $response->game_type ] ], [ [ "Software:", $response->software ] ] ] );
		$template["players"] = MCHandler::createTextBadge("Players", [ [ [ "Online:", $response->players, " /" ], [ "", $response->max_players ] ] ] );
		if (count($response->player_list) != 0) $template["playerlist"] = MCHandler::createTextValue("Players", implode(', ', $response->player_list));
		if (count($response->plugins) !== 0) $template["mods"] = MCHandler::createTextValue("Plugins", implode(', ', $response->plugins));
		return $template;
	}

	private function generateFinalLayout($template) {
		$output = "\t<div class='server'>\n\t\t<div class='server-data'>\n\t\t\t<img src='" . $template["favicon"] . "' class='server-logo'>\n";
		$output .= "\t\t\t<div class='server-data-body'>\n\t\t\t\t<p class='server-motd'>{$template['motd']}</p>\n\t\t\t\t<p class='server-details'>";
		$output .= $template["address"] . (($template['online']) ? "running " . $template["version"] : "offline");
		$output .= "</p>\n\t\t\t\t<p class='server-stats'>{$template['stats']}</p>\n\t\t\t\t<p class='server-players'>";
		$output .= $template["players"] . " " . $template["playerlist"] . "</p>\n\t\t\t\t<p class='server-mods'>{$template['mods']}</p>\n";
		return $output . "\t\t\t</div>\n\t\t</div>\n\t</div>\n";
	}
}
?>
