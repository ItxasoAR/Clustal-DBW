<?php
require_once "globals.inc.php";

// ---------- Helpers ----------
function redirect_error($msg) {
  header("Location: index.php?error=" . urlencode($msg));
  exit;
}

function normalize_ids($txt) {
  $txt = trim($txt);
  if ($txt === "") return [];
  // split by whitespace, commas, semicolons
  $parts = preg_split('/[\s,;]+/', $txt);
  $ids = [];
  foreach ($parts as $p) {
    $p = trim($p);
    if ($p !== "") $ids[] = $p;
  }
  return $ids;
}

function looks_like_fasta($txt) {
  $txt = trim($txt);
  if ($txt === "") return false;
  return (strpos($txt, ">") !== false) && preg_match('/^>.+/m', $txt);
}

function parse_fasta_count_sequences($txt) {
  // count headers starting with >
  preg_match_all('/^>.+/m', $txt, $m);
  return count($m[0]);
}

function http_get($url) {
  // Simple fetch; on course servers allow_url_fopen may be enabled.
  // If not, you can replace with curl.
  $ctx = stream_context_create([
    "http" => [
      "timeout" => 10,
      "header" => "User-Agent: DBW-Clustal-App\r\n"
    ]
  ]);
  $data = @file_get_contents($url, false, $ctx);
  return $data === false ? "" : $data;
}

// ---------- Read inputs ----------
$fasta_text   = isset($_POST["input_fasta"]) ? trim($_POST["input_fasta"]) : "";
$uniprot_text = isset($_POST["input_uniprot"]) ? trim($_POST["input_uniprot"]) : "";
$pdb_text     = isset($_POST["input_pdb"]) ? trim($_POST["input_pdb"]) : "";
$outfmt       = isset($_POST["outfmt"]) ? trim($_POST["outfmt"]) : "clu";

$file_ok = isset($_FILES["input_file"]) && $_FILES["input_file"]["error"] === UPLOAD_ERR_OK;

// Validate outfmt
if (!array_key_exists($outfmt, $ALLOWED_OUTFMT)) {
  redirect_error("Unknown output format.");
}

// Determine which input sources were used
$used = 0;
if ($fasta_text !== "") $used++;
if ($uniprot_text !== "") $used++;
if ($pdb_text !== "") $used++;
if ($file_ok) $used++;

if ($used === 0) {
  redirect_error("No input provided. Paste FASTA, UniProt IDs, PDB IDs, or upload a FASTA file.");
}
if ($used > 1) {
  redirect_error("Please provide only ONE input source (FASTA OR UniProt IDs OR PDB IDs OR file upload).");
}

// Build final FASTA
$final_fasta = "";
$warnings = [];

if ($fasta_text !== "") {
  if (!looks_like_fasta($fasta_text)) {
    redirect_error("Input does not look like FASTA. FASTA must contain lines starting with '>'.");
  }
  $final_fasta = $fasta_text;
}

if ($file_ok) {
  $content = @file_get_contents($_FILES["input_file"]["tmp_name"]);
  $content = $content === false ? "" : trim($content);
  if ($content === "" || !looks_like_fasta($content)) {
    redirect_error("Uploaded file is not valid FASTA (missing '>' headers).");
  }
  $final_fasta = $content;
}

if ($uniprot_text !== "") {
  $ids = normalize_ids($uniprot_text);
  if (count($ids) === 0) redirect_error("No UniProt IDs found.");
  foreach ($ids as $id) {
    $url = "https://www.uniprot.org/uniprot/" . rawurlencode($id) . ".fasta";
    $f = http_get($url);
    if (!looks_like_fasta($f)) {
      $warnings[] = "UniProt ID not found or no FASTA available: $id";
      continue;
    }
    $final_fasta .= "\n" . trim($f) . "\n";
  }
  $final_fasta = trim($final_fasta);
  if (!looks_like_fasta($final_fasta)) {
    redirect_error("No sequences available from the provided UniProt IDs.\n" . implode(" | ", $warnings));
  }
}

if ($pdb_text !== "") {
  $ids = normalize_ids($pdb_text);
  if (count($ids) === 0) redirect_error("No PDB IDs found.");
  foreach ($ids as $id) {
    $id = strtoupper($id);
    $url = "https://www.rcsb.org/fasta/entry/" . rawurlencode($id);
    $f = http_get($url);
    if (!looks_like_fasta($f)) {
      $warnings[] = "PDB ID not found or no FASTA available: $id";
      continue;
    }
    $final_fasta .= "\n" . trim($f) . "\n";
  }
  $final_fasta = trim($final_fasta);
  if (!looks_like_fasta($final_fasta)) {
    redirect_error("No sequences available from the provided PDB IDs.\n" . implode(" | ", $warnings));
  }
}

// Validate: at least 2 sequences
$nseq = parse_fasta_count_sequences($final_fasta);
if ($nseq < 2) {
  redirect_error("Need at least 2 sequences for multiple sequence alignment. Found: $nseq.");
}

// ---------- Prepare temp files ----------
$job = uniqid("clust_", true);
$infile  = $TMP_DIR . "/" . $job . ".fasta";
$outfile = $TMP_DIR . "/" . $job . ".aln";

// Write input
if (@file_put_contents($infile, $final_fasta) === false) {
  redirect_error("Cannot write temporary input file. Check server permissions.");
}

// ---------- Run Clustal Omega ----------
$cmd = escapeshellcmd($CLUSTALO)
  . " -i " . escapeshellarg($infile)
  . " -o " . escapeshellarg($outfile)
  . " --outfmt=" . escapeshellarg($outfmt)
  . " --force";

$output_lines = [];
$return_code = 0;
exec($cmd . " 2>&1", $output_lines, $return_code);

if ($return_code !== 0 || !file_exists($outfile)) {
  @unlink($infile);
  $msg = "Clustal Omega failed (code $return_code). Output: " . implode("\n", $output_lines);
  redirect_error($msg);
}

// Read result
$result_text = @file_get_contents($outfile);
if ($result_text === false) {
  @unlink($infile);
  @unlink($outfile);
  redirect_error("Could not read output file.");
}

// Save a copy for download
$dl_name = $job . "." . $outfmt;
$dl_path = $DL_DIR . "/" . $dl_name;
@file_put_contents($dl_path, $result_text);

// Cleanup tmp input/output (keep download copy)
@unlink($infile);
@unlink($outfile);

// ---------- Render result page ----------
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Clustal Omega Result</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
  <h1>Alignment result</h1>

  <div class="meta">
    <span class="badge">Sequences: <?= htmlspecialchars((string)$nseq) ?></span>
    <span class="badge">Format: <?= htmlspecialchars($outfmt) ?></span>
  </div>

  <?php if (!empty($warnings)): ?>
    <div class="alert warn">
      <b>Warnings:</b><br>
      <?= nl2br(htmlspecialchars(implode("\n", $warnings))) ?>
    </div>
  <?php endif; ?>

  <div class="actions">
    <a class="btn" href="download.php?file=<?= urlencode($dl_name) ?>">Download result</a>
    <a class="btn secondary" href="index.php">New run</a>
  </div>

  <pre class="output"><?= htmlspecialchars($result_text) ?></pre>

</div>

</body>
</html>