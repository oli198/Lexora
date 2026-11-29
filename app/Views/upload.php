<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    <h1>Importer un fichier CSV</h1>

    <?php if (session()->getFlashdata('success')): ?>
        <div style="color: green; background: #d4edda; padding: 10px; margin-bottom: 15px;">
            ✓ <?= session()->getFlashdata('success') ?>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div style="color: red; background: #f8d7da; padding: 10px; margin-bottom: 15px;">
            ✗ <?= session()->getFlashdata('error') ?>
        </div>
    <?php endif; ?>

    <form action="<?= site_url('import/upload') ?>"
            method="post"
            enctype="multipart/form-data">
        <label>Type d'import :</label><br>
        <select name="type_import" required>
            <option value="personne">Personne</option>
            <option value="etudiant">Etudiant</option>
        </select>
        <br><br>
        
            <label>Fichier CSV :</label><br>
            <input type="file" name="csv_file" accept=".csv" required>
        
        <br><br>
        <button type="submit">
            Importer
        </button>
    </form>

    <hr>
    <p><strong>Formats attendus :</strong></p>
    <pre>personne -> nom;prenom;email
Jean;Rakoto;jean@test.com

etudiant -> matricule;nom;prenom;email;filiere;niveau
ET001;Rakoto;Jean;jean@test.mg;Informatique;L1</pre>
</body>
</html>
