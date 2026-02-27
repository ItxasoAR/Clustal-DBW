<?php
require_once "globals.inc.php";
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Clustal Omega Web</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
  <h1>Clustal Omega — Multiple Sequence Alignment</h1>

  <p class="muted">
    Provide <b>ONE</b> input source: paste FASTA, paste UniProt IDs, paste PDB IDs, or upload a FASTA file.
  </p>

  <?php if (!empty($_GET["error"])): ?>
    <div class="alert error">
      <?= htmlspecialchars($_GET["error"]) ?>
    </div>
  <?php endif; ?>

  <form method="POST" action="runClustal.php" enctype="multipart/form-data">

    <div class="grid">

      <div class="card">
        <h2>1) Paste FASTA</h2>
        <textarea name="input_fasta" placeholder=">seq1&#10;MKT...&#10;>seq2&#10;AAA..."></textarea>
      </div>

      <div class="card">
        <h2>2) Paste UniProt IDs</h2>
        <p class="muted">One per line or separated by spaces. Example: P69905 Q9Y6K9</p>
        <textarea name="input_uniprot" placeholder="P69905&#10;Q9Y6K9"></textarea>
      </div>

      <div class="card">
        <h2>3) Paste PDB IDs</h2>
        <p class="muted">One per line or separated by spaces. Example: 1UBQ 4HHB</p>
        <textarea name="input_pdb" placeholder="1UBQ&#10;4HHB"></textarea>
      </div>

      <div class="card">
        <h2>4) Upload FASTA file</h2>
        <input type="file" name="input_file" accept=".fa,.fasta,.faa,.txt">
        <p class="muted">FASTA format required.</p>
      </div>

    </div>

    <div class="options">
      <label for="outfmt"><b>Output format</b></label>
      <select name="outfmt" id="outfmt">
        <?php foreach ($ALLOWED_OUTFMT as $k => $label): ?>
          <option value="<?= htmlspecialchars($k) ?>"><?= htmlspecialchars($label) ?> (<?= htmlspecialchars($k) ?>)</option>
        <?php endforeach; ?>
      </select>

      <label class="checkbox">
        <input type="checkbox" name="show_ids" value="1" checked>
        Show sequence IDs in result page
      </label>
    </div>

    <div class="actions">
      <button type="submit">Run Clustal Omega</button>
      <button type="reset" class="secondary">Clear</button>
    </div>

  </form>

  <footer>
    <span class="muted">DBW assignment — Clustal Omega web runner</span>
  </footer>
</div>

</body>
</html>