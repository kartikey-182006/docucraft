<?php
// logout.php
require 'config.php';
session_start();
session_unset();
session_destroy();
json_exit(['status'=>'success','message'=>'Logged out']);
