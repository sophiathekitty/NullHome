<?php

/**
 * SPA shell — outputs the main HTML5 document for the NullHome application.
 *
 * This file is intentionally thin: no application logic lives here.
 * All behaviour is in /public/js/. All styling is in /public/css/.
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>nullhome</title>
    <link rel="stylesheet" href="/public/css/main.css">
</head>
<body>

    <header class="app-header">
        <button class="hamburger" id="hamburgerBtn" aria-label="Open menu" aria-expanded="false">
            <span></span><span></span><span></span>
        </button>
        <h1>nullhome</h1>
    </header>

    <main id="appMain"></main>

    <nav class="drawer" id="drawer" aria-hidden="true">
        <ul>
            <li><a href="/">Home</a></li>
        </ul>
    </nav>

    <div class="drawer-overlay" id="drawerOverlay"></div>

    <template id="placeholder-card">
        <div class="card">
            <span class="card-title"></span>
        </div>
    </template>

    <script src="/public/js/app-events.js"></script>
    <script src="/public/js/models/base-model.js"></script>
    <script src="/public/js/views/base-view.js"></script>
    <script src="/public/js/controllers/base-controller.js"></script>
    <script src="/public/js/app.js"></script>
</body>
</html>
