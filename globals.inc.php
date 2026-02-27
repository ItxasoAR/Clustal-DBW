<?php
// globals.inc.php

// --- Paths (relative to this folder) ---
$BASE_DIR = __DIR__;
$TMP_DIR = $BASE_DIR . "/tmp";
$DL_DIR  = $BASE_DIR . "/downloads";

// Ensure dirs exist
if (!is_dir($TMP_DIR)) { mkdir($TMP_DIR, 0775, true); }
if (!is_dir($DL_DIR))  { mkdir($DL_DIR, 0775, true); }

// --- Clustal Omega executable ---
// Option A: if clustalo is in PATH
$CLUSTALO = "clustalo";

// Option B: absolute path (uncomment and set if needed)
// $CLUSTALO = "/home/youruser/bin/clustalo";

// Allowed output formats (keep simple)
$ALLOWED_OUTFMT = [
  "clu"    => "Clustal",
  "fasta"  => "FASTA",
  "msf"    => "MSF",
  "phylip" => "PHYLIP",
  "vienna" => "Vienna"
];