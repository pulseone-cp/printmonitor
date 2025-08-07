<?php
// First, explicitly load the base Controller class
require_once dirname(__FILE__) . "/Controller.class.php";

// Then load all other controller classes
foreach (glob(dirname(__FILE__) . "/*.class.php") as $file) {
    if (!str_contains($file, "._") && basename($file) !== "Controller.class.php") {
        require_once($file);
    }
}