

<?php
$BASE_DIR = __DIR__;   // folder where globals.inc.php is

$TMP_DIR = $BASE_DIR . "/tmp";
$DL_DIR  = $BASE_DIR . "/downloads";

$CLUSTALO = "/home/u321539/miniconda3/envs/clustal/bin/clustalo";

// Allowed values 
$ALLOWED_PROGRAMS = ["clustalo"];
$ALLOWED_OUTFMT = [
  "fasta" => "FASTA",
  "clu"   => "Clustal",
  "msf"   => "MSF",
  "phy"   => "PHYLIP",
  "st"    => "Stockholm",
  "a2m"   => "A2M",
  "selex" => "Selex",
  "vie"   => "Vienna",
];

// Ensure folders exist
if (!is_dir($TMP_DIR)) mkdir($TMP_DIR, 0777, true);
if (!is_dir($DL_DIR))  mkdir($DL_DIR, 0777, true);