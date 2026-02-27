<?php
require_once "globals.inc.php";

if (!isset($_GET["file"])) {
  http_response_code(400);
  echo "Missing file parameter.";
  exit;
}

$file = basename($_GET["file"]); // prevent path traversal
$path = $DL_DIR . "/" . $file;

if (!file_exists($path)) {
  http_response_code(404);
  echo "File not found.";
  exit;
}

header("Content-Type: application/octet-stream");
header('Content-Disposition: attachment; filename="' . $file . '"');
header("Content-Length: " . filesize($path));
readfile($path);