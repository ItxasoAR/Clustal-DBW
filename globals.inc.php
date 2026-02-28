<?php
// globals.inc.php

$BASE_DIR = __DIR__;
$TMP_DIR  = $BASE_DIR . "/tmp";
$DL_DIR   = $BASE_DIR . "/downloads";

if (!is_dir($TMP_DIR)) { mkdir($TMP_DIR, 0775, true); }
if (!is_dir($DL_DIR))  { mkdir($DL_DIR, 0775, true); }

// Executables (change to absolute paths if needed)
$CLUSTALO = "clustalo";   // e.g. "/usr/bin/clustalo"

$ALLOWED_PROGRAMS = ["clustalo"];

// Output formats for Clustal Omega
$ALLOWED_OUTFMT = [
  "clu"    => "Clustal",
  "fasta"  => "FASTA",
  "msf"    => "MSF",
  "phylip" => "PHYLIP",
  "vienna" => "Vienna"
];

