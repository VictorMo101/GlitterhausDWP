<?php

// Sends an HTTP redirect and stops the current request.
function redirect_to($location) {
    header("Location: " . $location);
    exit;
}
