const nameSpan = document.getElementById('alias');
const msgBlock = document.getElementById('msg-block');
const msgText = document.getElementById('msg-text');

// canvas
const canvas = document.getElementById('game');
const ctx = canvas.getContext("2d");

username = "UUID";
let playerIndex = null;
let indexSet = false;
let playerId = null;
let setAfterRestart = false;

ws = new WebSocket("wss://node75.webte.fei.stuba.sk/wss");

ws.onopen = function (e) {
    console.log("Connected to the server..");
};

ws.onmessage = function (e) {
    data = JSON.parse(e.data);
    console.log(data);

    if (data[0].method == "connect") {
        playerIndex = 0;
        playerId = data[playerIndex].id;
        nameSpan.innerHTML = `@${data[playerIndex].id}`;
        username = data[playerIndex].id;
    } 
    
    // else if (data[0].method == "update" && playerIndex == null)
    //     playerIndex = 1;

    if(!playerId) playerIndex = 1;
    
    // if (data.length == 2 && playerIndex == null && indexSet == false) {
    //     indexSet = true;
    //     playerIndex = 1;
    //     playerId = data[playerIndex].id;
    // }  

    // if(data[0].method == "wongame" || data[0].method == "lostgame"){
    //     for(let i = 0; i<data.length; i++){
    //         if(data[i].id == playerId){
    //             playerIndex = i;
    //             break;
    //         }   
    //     }
    // }

    if (data[playerIndex].method === "connect") {
        // pripojenie hraca, pripadne cakanie na druheho hraca
        displayMessage("Waiting for the other player to connect...");
        drawCanvas(data); // toto samozrejme len testujem, toto sa bude vykonavat pri update
    } else if (data[playerIndex].method === "update") {
        displayMessage("Game on!");
        document.getElementById("restartBtn").style.visibility = "hidden";
        nameSpan.innerHTML = `@${data[playerIndex].id}`;
        username = data[playerIndex].id;
        // updatovanie hry
        //console.log("update");
        drawCanvas(data);
    } else if (data.method === "fullgame") {
        // plna hra..
        console.log("plna hra");
    } else if (data[playerIndex].method === "wongame") {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        displayMessage("Vyhral si!");
        document.getElementById("restartBtn").style.visibility = "visible";
    } else if (data[playerIndex].method === "lostgame") {
        displayMessage("Prehral si...");
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        document.getElementById("restartBtn").style.visibility = "visible";
    }


};

ws.onerror = function (error) {
    console.error('WebSocket encountered error:', error);
    displayMessage("The server is full at the moment, try coming back later");
};

document.addEventListener('keydown', function (event) {
    const action = { type: 'move' };
    action.player = playerIndex;
    switch (event.key) {
        case 'ArrowUp':
            action.direction = 'up';
            break;
        case 'ArrowDown':
            action.direction = 'down';
            break;
        case 'ArrowLeft':
            action.direction = 'left';
            break;
        case 'ArrowRight':
            action.direction = 'right';
            break;
        default: return;
    }
    ws.send(JSON.stringify(action));
});

function displayMessage(text) {
    const textInfoDiv = document.querySelector('.text-info');
    textInfoDiv.innerHTML = text;
}

// tu budeme este pridavat dalsi atribut a to trail, cize cestu hracov a to kreslit
function drawCanvas(data) {
    ctx.clearRect(0, 0, canvas.width, canvas.height);

    for (let i = 0; i < data.length; i++) {
        ctx.fillStyle = data[i].color;

        // Draw the player's square
        const blockSize = 15; // Size of each block in the territory
        const playerX = data[i].coordinates.x; // Player's x-coordinate
        const playerY = data[i].coordinates.y; // Player's y-coordinate
        ctx.fillRect(data[i].territory[0], data[i].territory[1], data[i].territory[2], data[i].territory[2]);
        ctx.fillRect(playerX, playerY, blockSize, blockSize);

        // nove teritorium
        const trailCoordinates = data[i].territory.slice(3);
        for (let x = 0; x < trailCoordinates.length; x++) {
            const trailPoint = trailCoordinates[x];
            ctx.fillRect(trailPoint.x, trailPoint.y, blockSize, blockSize);
            // console.log(`Trail Point ${i + 1}: x = ${trailPoint.x}, y = ${trailPoint.y}`);
        }

        ctx.font = "12px Arial";
        ctx.textAlign = "center";

        let text;
        text = (i == playerIndex) ? text = "Ja" : text = "Oponent";


        ctx.fillText(text, playerX, playerY - 30);


        if (data[i].trail.length != 0) {
            for (let j = 0; j < data[i].trail.length; j++) {
                // console.log("x:" + data[i].trail[j].x + " y:" + data[i].trail[j].y);
                ctx.fillRect(data[i].trail[j].x, data[i].trail[j].y, blockSize, blockSize);
            }
        }
        ctx.strokeStyle = 'black';
        ctx.strokeRect(data[i].coordinates.x, data[i].coordinates.y, blockSize, blockSize);
    }
}

const restart = document.getElementById("restartBtn");

restart.addEventListener("click", function () {
    document.getElementById("restartBtn").style.visibility = "hidden";
    displayMessage("");
    const action = { type: 'restart' };
    ws.send(JSON.stringify(action));
});

