<?php

use Workerman\Worker;
use Workerman\Connection\TcpConnection;

require_once __DIR__ . '/vendor/autoload.php';

$ws_worker = new Worker("websocket://0.0.0.0:8282");
$ws_worker->count = 1; // 1 proces
$connectedClients = 0;
$clients = [];
$colors = ["red", "blue", "green"];

$gameState = [
    'direction' => null,
    'player' => null,
    'type' => null
    // Add other game state properties as needed
];


$ws_worker->onConnect = function ($connection) use ($ws_worker, &$connectedClients, &$colors, &$clients) {
    global $gameState;

    $connectedClients++;

    if ($connectedClients > 2) {
        $connectedClients--;
        $connection->send(json_encode(["method" => "fullgame"]));
        $connection->close();
        return;
    }

    $connection->id = uniqid();
    $x = rand(25, 475);
    $y = rand(25, 475);
    // $selectedColor = $colors[$connectedClients - 1];
    $selectedColor = array_shift($colors);

    $playerTerritory = [$x - 25, $y - 25, 50];

    $payload = [
        "id" => $connection->id,
        "color" => $selectedColor,
        "coordinates" => [
            "x" => $x,
            "y" => $y
        ],
        "territory" => $playerTerritory,
        "trail" => [],
        "method" => "connect"
    ];

    $clients[] = $payload;
    $gameState['player'][$connection->id] = $connectedClients - 1;

    if ($connectedClients === 2) {
        foreach ($clients as &$client) {
            $client["method"] = "update";
        }
        foreach ($ws_worker->connections as $conn) {
            $conn->send(json_encode($clients));
        }
    } else if ($connectedClients === 1) {
        //$payload["method"] = "connect";
        $connection->send(json_encode($clients));
    }
};

$ws_worker->onMessage = function (TcpConnection $connection, $data) use ($ws_worker, &$clients, &$direction, &$gameState, &$player) {

    $message = json_decode($data, true);

    if ($message !== null) {
        $type = isset($message['type']) ? $message['type'] : null;
        $direction = isset($message['direction']) ? $message['direction'] : null;
        $player = isset($message['player']) ? $message['player'] : null;

        $gameState['directions'][$connection->id] = $direction;
        $gameState['player'][$connection->id] = $player;
        $gameState['type'][$connection->id] = $type;

        // if ($type !== null && $direction !== null && $player !== null) {

        //     switch ($direction) {
        //         case "up":
        //             $clients[$player]["coordinates"]["y"] -= 1;

        //             break;
        //         case "down":
        //             $clients[$player]["coordinates"]["y"] += 1;

        //             break;
        //         case "left":
        //             $clients[$player]["coordinates"]["x"] -= 1;

        //             break;
        //         case "right":
        //             $clients[$player]["coordinates"]["x"] += 1;

        //             break;
        //         default:
        //             break;
        //     }

        //     $check = checkColision($clients, $player);

        //     if ($check === $player) {
        //         // $player prehral, oponent vyhral
        //         foreach ($clients as &$client) {
        //             if ($client["id"] === $clients[$player]["id"]) {
        //                 $client["method"] = "lostgame";
        //             } else
        //                 $client["method"] = "wongame";
        //         }
        //     } else if ($check === 2) {
        //         // $player vyhral, oponent prehral
        //         foreach ($clients as &$client) {
        //             if ($client["id"] === $clients[$player]["id"]) {
        //                 $client["method"] = "wongame";
        //             } else
        //                 $client["method"] = "lostgame";
        //         }
        //     }

        //     checkTerritory($clients, $player);
        // }

        // if ($type == "restart") {
        //     $x = rand(25, 475);
        //     $y = rand(25, 475);
        //     // $selectedColor = $colors[$connectedClients - 1];

        //     $playerTerritory = [$x - 25, $y - 25, 50];

        //     $targetKey = null;

        //     foreach ($clients as $key => $client) {
        //         if ($client["id"] === $connection->id) {
        //             $selectedColor = $client["color"];
        //             unset($clients[$key]);
        //             $targetKey = $key;
        //         }
        //     }

        //     $payload = [
        //         "id" => $connection->id,
        //         "color" => $selectedColor,
        //         "coordinates" => [
        //             "x" => $x,
        //             "y" => $y
        //         ],
        //         "territory" => $playerTerritory,
        //         "trail" => [],
        //         "method" => "update"
        //     ];

        //     $clients[$targetKey] = $payload;

        //     $x = rand(25, 475);
        //     $y = rand(25, 475);
        //     $playerTerritory = [$x - 25, $y - 25, 50];

        //     // Determine the key of the other client
        //     $otherClientKey = ($targetKey === 0) ? 1 : 0;

        //     // Update the other client's data
        //     $otherClientId = $clients[$otherClientKey]["id"]; // Get the connection->id of the other client
        //     $otherClientColor = $clients[$otherClientKey]["color"];

        //     $clients[$otherClientKey]["id"] = $otherClientId;
        //     $clients[$otherClientKey]["color"] = $otherClientColor;
        //     $clients[$otherClientKey]["coordinates"]["x"] =  $x;
        //     $clients[$otherClientKey]["coordinates"]["y"] =  $y;
        //     $clients[$otherClientKey]["territory"] = $playerTerritory;
        //     $clients[$otherClientKey]["method"] = "update";
        //     $clients[$otherClientKey]["trail"] = [];

        //     // // Send JSON data to WebSocket connections
        //     // foreach ($ws_worker->connections as $conn) {
        //     //     $conn->send($jsonOutput);
        //     // }
        //     // return;
        // }
        // // $clientsArray = array_values($clients);
        // // $jsonOutput = json_encode($clientsArray);
        // foreach ($ws_worker->connections as $conn) {
        //     $conn->send(json_encode($clients));
        // }
    }
};


$ws_worker->onWorkerStart = function () use ($ws_worker, &$clients, &$gameState) {
    $ws_worker->timerId = \Workerman\Lib\Timer::add(0.05, function () use (&$clients, $ws_worker, &$gameState) {

        $numClients = count($clients);

        if ($numClients != 2) return;

        foreach ($clients as &$client) {
            $clientId = $client["id"];
            $direction = $gameState['directions'][$clientId] ?? "right";
            $player = $gameState['player'][$clientId] ?? 0;
            $type = $gameState['type'][$clientId] ?? null;

            if ($direction !== null && $player !== null && $type !== "restart") {
                // Process game logic based on $direction for this client
                switch ($direction) {
                    case "up":
                        $client["coordinates"]["y"] -= 1;
                        break;
                    case "down":
                        $client["coordinates"]["y"] += 1;
                        break;
                    case "left":
                        $client["coordinates"]["x"] -= 1;
                        break;
                    case "right":
                        $client["coordinates"]["x"] += 1;
                        break;
                    default:
                        break;
                }
                foreach ($ws_worker->connections as $conn) {
                    $conn->send(json_encode(array_values($clients)));
                }
            }

            if ($direction !== null && $player !== null && $type !== "restart") {
                $check = checkColision($clients, $player);

                if ($check === $player) {
                    // $player prehral, oponent vyhral
                    foreach ($clients as &$client) {
                        if ($client["id"] === $clients[$player]["id"]) {
                            $client["method"] = "lostgame";
                        } else
                            $client["method"] = "wongame";
                    }
                } else if ($check === 2) {
                    // $player vyhral, oponent prehral
                    foreach ($clients as &$client) {
                        if ($client["id"] === $clients[$player]["id"]) {
                            $client["method"] = "wongame";
                        } else
                            $client["method"] = "lostgame";
                    }
                }
                checkTerritory($clients, $player);
            }

            if ($type === "restart") {
                echo "RESTARTUJEM HRU\n";
                $x = rand(25, 475);
                $y = rand(25, 475);
                // $selectedColor = $colors[$connectedClients - 1];

                $playerTerritory = [$x - 25, $y - 25, 50];

                $targetKey = null;
                $selectedColor = null;

                foreach ($clients as $key => &$client) {
                    if ($client["id"] === $clientId) {
                        $selectedColor = $client["color"];
                        $client = [
                            "id" => $clientId,
                            "color" => $selectedColor,
                            "coordinates" => [
                                "x" => $x,
                                "y" => $y
                            ],
                            "territory" => $playerTerritory,
                            "trail" => [],
                            "method" => "update"
                        ];
                        $targetKey = $key;
                        break;
                    }
                }


                // nastavenie oponenta -  klienta
                $x = rand(25, 475);
                $y = rand(25, 475);
                $playerTerritory = [$x - 25, $y - 25, 50];

                $otherClientKey = ($targetKey === 0) ? 1 : 0;

                $otherClientId = $clients[$otherClientKey]["id"];
                $otherClientColor = $clients[$otherClientKey]["color"];
                unset($clients[$otherClientId]);

                foreach ($clients as &$client2) {
                    if ($client2["id"] === $clients[$otherClientKey]["id"]) {
                        // Update the other client's data if IDs match
                        $client2["id"] = $otherClientId;
                        $client2["color"] = $otherClientColor;
                        $client2["coordinates"]["x"] = $x;
                        $client2["coordinates"]["y"] = $y;
                        $client2["territory"] = $playerTerritory;
                        $client2["method"] = "update";
                        $client2["trail"] = [];

                        break;
                    }
                }

                $type = null;

                // TODO -> errory a zasa to posiela ako Object...
                $gameState['type'][$clientId] = null;
                foreach ($ws_worker->connections as $conn) {
                    $conn->send(json_encode(array_values($clients)));
                }
            }
        }
    });
};

$ws_worker->onClose = function ($connection) use (&$clients, &$connectedClients, &$colors) {

    foreach ($clients as $key => $client) {
        if ($client["id"] === $connection->id) {
            $selectedColor = $client["color"];
            array_unshift($colors, $selectedColor);
            unset($clients[$key]);
            $connectedClients--;
            $clients = array_values($clients);
            break;
        }
    }
};


function checkTerritory(&$clients, $player)
{

    // Extract the territory (trail coordinates) from the array starting from index 3
    $territory = array_slice($clients[$player]["territory"], 3);

    // Check if the player's new coordinates match any existing trail point
    $newX = $clients[$player]["coordinates"]["x"];
    $newY = $clients[$player]["coordinates"]["y"];

    foreach ($territory as $trailPoint) {
        // Check if the player's coordinates match the trail point's coordinates
        if ($newX == $trailPoint["x"] && $newY == $trailPoint["y"]) {
            // Player's coordinates match an existing trail point
            // Perform actions here (e.g., addTrailToTerritory($clients, $player))
            addTrailToTerritory($clients, $player);

            // Optionally, remove the matched trail point from the territory array
            // Note: This removes the first occurrence of the matched trail point
            $index = array_search($trailPoint, $clients[$player]["territory"]);
            if ($index !== false) {
                array_splice($clients[$player]["territory"], $index, 1);
            }

            // Break the loop since we found a match
            break;
        }
    }


    if ($clients[$player]["coordinates"]["x"] > $clients[$player]["territory"][0] + 35) {
        addTrail($clients, $player);
    } else if ($clients[$player]["coordinates"]["x"] < $clients[$player]["territory"][0] - 5) {

        addTrail($clients, $player);
    } else if ($clients[$player]["coordinates"]["y"] > $clients[$player]["territory"][1] + 35) {

        addTrail($clients, $player);
    } else if ($clients[$player]["coordinates"]["y"] < $clients[$player]["territory"][1] - 5) {

        addTrail($clients, $player);
    } else if (
        $clients[$player]["coordinates"]["x"] < $clients[$player]["territory"][0] + 35 &&
        $clients[$player]["coordinates"]["x"] > $clients[$player]["territory"][0] - 5 &&
        $clients[$player]["coordinates"]["y"] < $clients[$player]["territory"][1] + 35 &&
        $clients[$player]["coordinates"]["y"] > $clients[$player]["territory"][1] - 5
    ) {
        addTrailToTerritory($clients, $player);
    }
}

function addTrail(&$clients, $player)
{
    $trailArray = [
        "x" => $clients[$player]["coordinates"]["x"],
        "y" => $clients[$player]["coordinates"]["y"]
    ];
    $clients[$player]["trail"][] = $trailArray;
}

function addTrailToTerritory(&$clients, $player)
{
    $trail = $clients[$player]["trail"];
    $clients[$player]["territory"] = array_merge($clients[$player]["territory"], $trail);
    $clients[$player]["trail"] = [];
}

function checkColision(&$clients, $player)
{
    $currentX = $clients[$player]["coordinates"]["x"];
    $currentY = $clients[$player]["coordinates"]["y"];


    for ($i = 0; $i < 2; $i++) {


        if (isset($clients[$i]["trail"]))
            $trail = $clients[$i]["trail"];
        else return;

        if ($trail === null) return;

        foreach ($trail as $point) {
            if (
                $point["x"] <= $currentX && $currentX <= ($point["x"] + 15) &&
                $point["y"] <= $currentY && $currentY <= ($point["y"] + 15) &&
                $i != $player
            ) {

                return 2;
            } else if ($point["x"] === $currentX && $point["y"] === $currentY) {

                return $player;
            } else if ($currentX > 485 || $currentY > 485 || $currentX < 0 || $currentY < 0) {
                return $player;
            }
        }
    }

    return -1;
}

// Run the worker
Worker::runAll();