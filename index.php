<?php
require_once "globals.inc.php";

function h($s){ return htmlspecialchars($s, ENT_QUOTES); }
$error = isset($_GET["error"]) ? $_GET["error"] : "";
$note  = isset($_GET["note"]) ? $_GET["note"] : "";
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <title>Clustal - DBW</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="style.css">
  </head>
  <body>
    <div class="side side-left" aria-hidden="true"></div>
    <div class="side side-right" aria-hidden="true"></div>

    <div class="container">
      <h1>Multiple Sequence Alignment — Clustal</h1>
      <p class="muted">
        Paste <b>FASTA</b> OR a list of <b>UniProt IDs</b> OR a list of <b>PDB IDs</b> in the box.
        Alternatively, upload a FASTA file.
      </p>

      <?php if ($error): ?>
        <div class="alert error"><?= h($error) ?></div>
      <?php endif; ?>

      <?php if ($note): ?>
        <div class="alert note"><?= h($note) ?></div>
      <?php endif; ?>

      <form method="POST" action="runClustal.php" enctype="multipart/form-data">

        <div class="card">
          <h2>Input: follow the suggested formats.</h2>
          <textarea name="input_text" placeholder="Option A: FASTA&#10;>seq1&#10;MKT...&#10;>seq2&#10;AAA...&#10;&#10;Option B: UniProt IDs&#10;P69905&#10;Q9Y6K9&#10;&#10;Option C: PDB IDs&#10;1UBQ&#10;4HHB"></textarea>
          <p class="muted small">
            Warning: do not mix formats. IDs can be separated by spaces, commas, or new lines.
          </p>
        </div>

        <div class="card">
          <h2>OR upload FASTA file</h2>
          <input type="file" name="input_file" accept=".fa,.fasta,.faa,.txt">
          <p class="muted small">Warning: do not mix text input and file input, not supported.</p>
        </div>

          <div class="opt">
            <label for="outfmt"><b>Output format</b></label>
            <select name="outfmt" id="outfmt">
              <?php foreach ($ALLOWED_OUTFMT as $k => $label): ?>
                <option value="<?= h($k) ?>"><?= h($label) ?> (<?= h($k) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="actions">
          <button type="submit">Run alignment</button>
          <button type="reset" class="secondary">Clear</button>
        </div>

      </form>

      <footer class="muted">DBW Clustal - Itxaso Alonso</footer>
    </div>

  </body>
</html>