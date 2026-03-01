<?php
require_once "globals.inc.php";

function redirect_error($msg){
  header("Location: index.php?error=" . urlencode($msg));
  exit;
}

function h($s){ return htmlspecialchars($s, ENT_QUOTES); }

function normalize_tokens($txt){
  $txt = trim($txt);
  if ($txt === "") return [];
  $parts = preg_split('/[\s,;]+/', $txt);
  $out = [];
  foreach ($parts as $p){
    $p = trim($p);
    if ($p !== "") $out[] = $p;
  }
  return $out;
}

function looks_like_fasta($txt){
  $txt = trim($txt);
  if ($txt === "") return false;
  return preg_match('/^>.+/m', $txt) === 1;
}

function count_fasta_headers($txt){
  preg_match_all('/^>.+/m', $txt, $m);
  return count($m[0]);
}

function is_pdb_id($id){
  // PDB: typically 4 chars, first is digit, then alnum
  return preg_match('/^[0-9][A-Za-z0-9]{3}$/', $id) === 1;
}

function is_uniprot_id($id){
  // UniProt: allow common patterns (simplified)
  // Examples: P69905, Q9Y6K9, A0A0B4J2D5
  return preg_match('/^[A-NR-Z][0-9][A-Z0-9]{3}[0-9]$|^[A-Z0-9]{10}$/i', $id) === 1;
}

function detect_input_type($txt){
  if (looks_like_fasta($txt)) return "fasta";
  $ids = normalize_tokens($txt);
  if (count($ids) === 0) return "unknown";

  $pdb_ok = 0; $uni_ok = 0;
  foreach ($ids as $id){
    $id2 = strtoupper($id);
    if (is_pdb_id($id2)) $pdb_ok++;
    if (is_uniprot_id($id2)) $uni_ok++;
  }

  if ($pdb_ok === count($ids)) return "pdb";
  if ($uni_ok === count($ids)) return "uniprot";
  return "unknown";
}

function http_get($url){
  $ctx = stream_context_create([
    "http" => [
      "timeout" => 12,
      "header"  => "User-Agent: DBW-Clustal-Runner\r\n"
    ]
  ]);
  $data = @file_get_contents($url, false, $ctx);
  return $data === false ? "" : $data;
}

function fetch_uniprot_fasta($id){
  $url = "https://www.uniprot.org/uniprot/" . rawurlencode($id) . ".fasta";
  return http_get($url);
}

function fetch_pdb_fasta($id){
  $url = "https://www.rcsb.org/fasta/entry/" . rawurlencode($id);
  return http_get($url);
}

function program_exists($exe){
  // Try "command -v"
  $cmd = "command -v " . escapeshellarg($exe) . " 2>/dev/null";
  $out = [];
  $ret = 0;
  exec($cmd, $out, $ret);
  return ($ret === 0 && !empty($out));
}

function run_clustalo($exe, $infile, $outfile, $outfmt){
  $cmd = escapeshellcmd($exe)
      . " -i " . escapeshellarg($infile)
      . " -o " . escapeshellarg($outfile)
      . " --outfmt=" . escapeshellarg($outfmt)
      . " --force";
  $lines = [];
  $ret = 0;
  exec($cmd . " 2>&1", $lines, $ret);
  return [$ret, implode("\n", $lines)];
}

// ---------------- Read form ----------------
$input_text = isset($_POST["input_text"]) ? trim($_POST["input_text"]) : "";
$outfmt     = isset($_POST["outfmt"]) ? trim($_POST["outfmt"]) : "clu";
$program    = isset($_POST["program"]) ? trim($_POST["program"]) : "clustalo";

$file_ok = isset($_FILES["input_file"]) && $_FILES["input_file"]["error"] === UPLOAD_ERR_OK;

if (!in_array($program, $ALLOWED_PROGRAMS, true)) {
  redirect_error("Unknown program selection.");
}
if (!array_key_exists($outfmt, $ALLOWED_OUTFMT)) {
  redirect_error("Unknown output format.");
}

// Enforce: either text OR file (not both)
if ($file_ok && $input_text !== "") {
  redirect_error("Please use only one input source: either the text box OR file upload.");
}
if (!$file_ok && $input_text === "") {
  redirect_error("No input provided.");
}

// ---------------- Build FASTA ----------------
$warnings = [];
$final_fasta = "";

if ($file_ok) {
  $content = @file_get_contents($_FILES["input_file"]["tmp_name"]);
  $content = $content === false ? "" : trim($content);
  if ($content === "" || !looks_like_fasta($content)) {
    redirect_error("Uploaded file is not valid FASTA (missing '>' headers).");
  }
  $final_fasta = $content;
} else {
  $type = detect_input_type($input_text);

  if ($type === "unknown") {
    redirect_error("Unknown input format. Paste FASTA OR only UniProt IDs OR only PDB IDs (do not mix).");
  }

  if ($type === "fasta") {
    $final_fasta = $input_text;
  }

  if ($type === "uniprot") {
    $ids = normalize_tokens($input_text);
    foreach ($ids as $id){
      $id = strtoupper($id);
      $f = fetch_uniprot_fasta($id);
      if (!looks_like_fasta($f)) {
        $warnings[] = "UniProt ID not found / no FASTA: $id";
        continue;
      }
      $final_fasta .= "\n" . trim($f) . "\n";
    }
    $final_fasta = trim($final_fasta);
    if (!looks_like_fasta($final_fasta)) {
      redirect_error("No sequences available from UniProt IDs. " . implode(" | ", $warnings));
    }
  }

  if ($type === "pdb") {
    $ids = normalize_tokens($input_text);
    foreach ($ids as $id){
      $id = strtoupper($id);
      $f = fetch_pdb_fasta($id);
      if (!looks_like_fasta($f)) {
        $warnings[] = "PDB ID not found / no FASTA: $id";
        continue;
      }
      $final_fasta .= "\n" . trim($f) . "\n";
    }
    $final_fasta = trim($final_fasta);
    if (!looks_like_fasta($final_fasta)) {
      redirect_error("No sequences available from PDB IDs. " . implode(" | ", $warnings));
    }
  }
}

// Validate min sequences
$nseq = count_fasta_headers($final_fasta);
if ($nseq < 2) {
  redirect_error("Need at least 2 sequences for alignment. Found: $nseq.");
}

// ---------------- Prepare temp files ----------------
$job = uniqid("msa_", true);
$infile  = $TMP_DIR . "/" . $job . ".fasta";
$outfile = $TMP_DIR . "/" . $job . ".out";

if (@file_put_contents($infile, $final_fasta) === false) {
  redirect_error("Cannot write temporary input file. Check permissions for tmp/.");
}

// ---------------- Execute program ----------------
if ($program === "clustalo") {
  // Check clustalo exists
  if (!program_exists($CLUSTALO)) {
    @unlink($infile);
    redirect_error("Clustal Omega not found on server (clustalo). Install it or set absolute path in globals.inc.php.");
  }
  [$ret, $log] = run_clustalo($CLUSTALO, $infile, $outfile, $outfmt);
} 

if ($ret !== 0 || !file_exists($outfile)) {
  @unlink($infile);
  @unlink($outfile);
  redirect_error("Alignment failed (code $ret). Details:\n$log");
}

// Read output
$result_text = @file_get_contents($outfile);
if ($result_text === false) {
  @unlink($infile);
  @unlink($outfile);
  redirect_error("Could not read output file.");
}

// Save for download
$dl_name = $job . "." . $outfmt;
$dl_path = $DL_DIR . "/" . $dl_name;
@file_put_contents($dl_path, $result_text);

// Cleanup temp
@unlink($infile);
@unlink($outfile);

// ---------------- Render result ----------------
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Alignment result</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
  <div class="side side-left" aria-hidden="true"></div>
  <div class="side side-right" aria-hidden="true"></div>

  <h1>Result</h1>

  <div class="meta">
    <span class="badge">Sequences: <?= h((string)$nseq) ?></span>
    <span class="badge">Format: <?= h($outfmt) ?></span>
  </div>

  <?php if (!empty($warnings)): ?>
    <div class="alert warn">
      <b>Warnings:</b><br>
      <?= nl2br(h(implode("\n", $warnings))) ?>
    </div>
  <?php endif; ?>

  <div class="actions">
    <a class="btn" href="download.php?file=<?= urlencode($dl_name) ?>">Download</a>
    <a class="btn secondary" href="index.php?note=New+run">New run</a>
  </div>

  <pre class="output"><?= h($result_text) ?></pre>

</div>
</body>
</html>