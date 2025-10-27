<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chatsockets</title>
    <style>
    html {
        background-color: #e3e3e3;
        overflow: hidden;
        font-family: sans-serif;
    }

    body {
        display: flex;
        justify-content: center;
        /* Horizontally center content */
        align-items: center;
        /* Vertically center content */
        height: 100vh;
        /* Use full viewport height */
        margin: 0;
        background-color: #f3f4f6;
        /* Optional: Set background color */
    }

    main {
        text-align: center;
        /* Center text within <main> */
        padding: 20px;
        border-radius: 8px;
        background-color: #ffffff;
        /* Optional: Set background color for <main> */
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        /* Optional: Add shadow */

    }

    button {
        padding: 10px 20px;
        font-size: 16px;
        background-color: #0097a7;
        color: #ffffff;
        border: none;
        border-radius: 4px;
        cursor: pointer;
    }

    button:hover {
        background-color: #007d8a;
        /* Darker color on hover */
    }

    h3 {
        margin: 0;
    }

    p,
    ul,
    ol {
        margin: 0;
        color: #1d1d1d;

    }

    #game {
        border: 1px black solid;
    }

    #restartBtn {
        visibility: hidden;
    }
    </style>

</head>

<body>
    <main>
        <h3>Paper io 2 verzia webte</h3>
        <p>Tvoj alias je <span id="alias"></span></p>
        <div>
            <div class="text-info"></div>
            <div class="tlacitko">
                <button id="restartBtn">Restart</button>
            </div>
        </div>
        <canvas id="game" width="500" height="500"></canvas>
    </main>

    <script src="./main.js"></script>
</body>

</html>