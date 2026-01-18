<?php
require_once 'database.php';
checkDatabase();

// Initialisation des variables
$formData = [
    'nom' => '',
    'prenom' => '',
    'email' => '',
    'telephone' => '',
    'date_naissance' => '',
    'niveau_etude' => '',
    'domaine_etude' => '',
    'ecole' => '',
    'motivation' => ''
];

$errors = [];
$success = false;

// Si le formulaire est soumis
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupération et validation des données
    $formData['nom'] = trim($_POST['nom'] ?? '');
    $formData['prenom'] = trim($_POST['prenom'] ?? '');
    $formData['email'] = trim($_POST['email'] ?? '');
    $formData['telephone'] = trim($_POST['telephone'] ?? '');
    $formData['date_naissance'] = $_POST['date_naissance'] ?? '';
    $formData['niveau_etude'] = $_POST['niveau_etude'] ?? '';
    $formData['domaine_etude'] = $_POST['domaine_etude'] ?? '';
    $formData['ecole'] = trim($_POST['ecole'] ?? '');
    $formData['motivation'] = trim($_POST['motivation'] ?? '');
    
    // Validation
    if (empty($formData['nom'])) $errors[] = "Le nom est obligatoire";
    if (empty($formData['prenom'])) $errors[] = "Le prénom est obligatoire";
    if (empty($formData['email'])) {
        $errors[] = "L'email est obligatoire";
    } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "L'email n'est pas valide";
    }
    
    if (empty($formData['date_naissance'])) {
        $errors[] = "La date de naissance est obligatoire";
    } else {
        // Vérifier que l'étudiant a au moins 16 ans
        $birthDate = new DateTime($formData['date_naissance']);
        $today = new DateTime();
        $age = $today->diff($birthDate)->y;
        if ($age < 16) {
            $errors[] = "Vous devez avoir au moins 16 ans pour participer";
        }
    }
    
    if (empty($formData['niveau_etude'])) $errors[] = "Le niveau d'étude est obligatoire";
    if (empty($formData['domaine_etude'])) $errors[] = "Le domaine d'étude est obligatoire";
    if (empty($formData['ecole'])) $errors[] = "L'école/université est obligatoire";
    if (empty($formData['motivation'])) $errors[] = "La lettre de motivation est obligatoire";
    
    
    // Si pas d'erreurs, insertion en base
if (empty($errors)) {
    try {
        $pdo = getConnection();
        
        // Vérifier si l'email existe déjà
        $stmt = $pdo->prepare("SELECT id FROM etudiants WHERE email = ?");
        $stmt->execute([$formData['email']]);
        
        if ($stmt->rowCount() > 0) {
            $errors[] = "Cet email est déjà inscrit au concours";
        } else {
            // Insertion
            $sql = "INSERT INTO etudiants (nom, prenom, email, telephone, date_naissance, niveau_etude, domaine_etude, ecole, motivation) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $formData['nom'],
                $formData['prenom'],
                $formData['email'],
                $formData['telephone'],
                $formData['date_naissance'],
                $formData['niveau_etude'],
                $formData['domaine_etude'],
                $formData['ecole'],
                $formData['motivation']
            ]);
            
            $lastId = $pdo->lastInsertId();
            
            // Envoyer l'email de confirmation
            $etudiant = [
                'id' => $lastId,
                'nom' => $formData['nom'],
                'prenom' => $formData['prenom'],
                'email' => $formData['email'],
                'niveau_etude' => $formData['niveau_etude'],
                'domaine_etude' => $formData['domaine_etude'],
                'ecole' => $formData['ecole']
            ];
            
            $emailEnvoye = envoyerEmailConfirmation($etudiant);
            
            $success = true;
            $emailStatus = $emailEnvoye ? 'success' : 'warning';
            
            // Réinitialiser les données du formulaire après succès
            $formData = array_fill_keys(array_keys($formData), '');
        }
    } catch (PDOException $e) {
        $errors[] = "Erreur technique : " . $e->getMessage();
    }
}
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Concours Étudiant - Inscription</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <header>
            <h1><i class="fas fa-graduation-cap"></i> Inscription au Concours</h1>
            <p>Remplissez le formulaire pour participer</p>
        </header>
        
        <nav>
            <ul>
                <li><a href="index.php"><i class="fas fa-home"></i> Accueil</a></li>
                <li><a href="inscription.php" class="active"><i class="fas fa-user-plus"></i> Inscription</a></li>
                <li><a href="liste.php"><i class="fas fa-list"></i> Liste des inscrits</a></li>
                <li><a href="emails.php"><i class="fas fa-envelope"></i> Envoyer emails</a></li>
            </ul>
        </nav>
        
        <main>
            <h2>Formulaire d'inscription</h2>
            
            <?php if ($success): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i> Félicitations ! Votre inscription a été enregistrée avec succès.
        
        <?php if (isset($emailStatus) && $emailStatus == 'success'): ?>
            <p><i class="fas fa-envelope"></i> Un email de confirmation vous a été envoyé à <?= htmlspecialchars($formData['email']) ?>.</p>
        <?php elseif (isset($emailStatus) && $emailStatus == 'warning'): ?>
            <div class="alert alert-error" style="margin-top: 10px;">
                <p><i class="fas fa-exclamation-triangle"></i> Votre inscription a été enregistrée, mais l'email de confirmation n'a pas pu être envoyé. Veuillez noter votre numéro d'inscription : <strong><?= $lastId ?? 'N/A' ?></strong></p>
            </div>
        <?php else: ?>
            <p>Vous recevrez un email de confirmation dans les prochaines heures.</p>
        <?php endif; ?>
        
        <p>Votre numéro d'inscription est : <strong><?= $lastId ?? 'N/A' ?></strong></p>
    </div>
<?php endif; ?>
            
            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <h3><i class="fas fa-exclamation-triangle"></i> Erreurs à corriger :</h3>
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label for="nom">Nom *</label>
                        <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($formData['nom']) ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="prenom">Prénom *</label>
                        <input type="text" id="prenom" name="prenom" value="<?= htmlspecialchars($formData['prenom']) ?>" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" value="<?= htmlspecialchars($formData['email']) ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="telephone">Téléphone</label>
                        <input type="tel" id="telephone" name="telephone" value="<?= htmlspecialchars($formData['telephone']) ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="date_naissance">Date de naissance *</label>
                        <input type="date" id="date_naissance" name="date_naissance" value="<?= htmlspecialchars($formData['date_naissance']) ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="niveau_etude">Niveau d'étude *</label>
                        <select id="niveau_etude" name="niveau_etude" required>
                            <option value="">Sélectionnez</option>
                            <option value="Licence 1" <?= $formData['niveau_etude'] == 'Licence 1' ? 'selected' : '' ?>>Licence 1</option>
                            <option value="Licence 2" <?= $formData['niveau_etude'] == 'Licence 2' ? 'selected' : '' ?>>Licence 2</option>
                            <option value="Licence 3" <?= $formData['niveau_etude'] == 'Licence 3' ? 'selected' : '' ?>>Licence 3</option>
                            <option value="Master 1" <?= $formData['niveau_etude'] == 'Master 1' ? 'selected' : '' ?>>Master 1</option>
                            <option value="Master 2" <?= $formData['niveau_etude'] == 'Master 2' ? 'selected' : '' ?>>Master 2</option>
                            <option value="Doctorat" <?= $formData['niveau_etude'] == 'Doctorat' ? 'selected' : '' ?>>Doctorat</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="domaine_etude">Domaine d'étude *</label>
                        <select id="domaine_etude" name="domaine_etude" required>
                            <option value="">Sélectionnez</option>
                            <option value="Informatique" <?= $formData['domaine_etude'] == 'Informatique' ? 'selected' : '' ?>>Informatique</option>
                            <option value="Mathématiques" <?= $formData['domaine_etude'] == 'Mathématiques' ? 'selected' : '' ?>>Mathématiques</option>
                            <option value="Physique" <?= $formData['domaine_etude'] == 'Physique' ? 'selected' : '' ?>>Physique</option>
                            <option value="Chimie" <?= $formData['domaine_etude'] == 'Chimie' ? 'selected' : '' ?>>Chimie</option>
                            <option value="Biologie" <?= $formData['domaine_etude'] == 'Biologie' ? 'selected' : '' ?>>Biologie</option>
                            <option value="Économie" <?= $formData['domaine_etude'] == 'Économie' ? 'selected' : '' ?>>Économie</option>
                            <option value="Droit" <?= $formData['domaine_etude'] == 'Droit' ? 'selected' : '' ?>>Droit</option>
                            <option value="Lettres" <?= $formData['domaine_etude'] == 'Lettres' ? 'selected' : '' ?>>Lettres</option>
                            <option value="Arts" <?= $formData['domaine_etude'] == 'Arts' ? 'selected' : '' ?>>Arts</option>
                            <option value="Autre" <?= $formData['domaine_etude'] == 'Autre' ? 'selected' : '' ?>>Autre</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="ecole">École/Université *</label>
                        <input type="text" id="ecole" name="ecole" value="<?= htmlspecialchars($formData['ecole']) ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="motivation">Lettre de motivation *</label>
                    <textarea id="motivation" name="motivation" placeholder="Expliquez en quelques lignes pourquoi vous souhaitez participer à ce concours..." required><?= htmlspecialchars($formData['motivation']) ?></textarea>
                </div>
                
                <div style="margin-top: 2rem;">
                    <button type="submit" class="btn">
                        <i class="fas fa-paper-plane"></i> Soumettre l'inscription
                    </button>
                    <button type="reset" class="btn" style="background: #95a5a6; margin-left: 1rem;">
                        <i class="fas fa-redo"></i> Réinitialiser
                    </button>
                </div>
                
                <p style="margin-top: 1rem; font-size: 0.9rem; color: #7f8c8d;">
                    <i class="fas fa-info-circle"></i> Les champs marqués d'un * sont obligatoires.
                </p>
            </form>
        </main>
        
        <footer>
            <p>Concours National des Jeunes Talents 2024 | Tous droits réservés</p>
            <p>Contact : begadesjorel@gmail.com | Tél: +237 676 57 28 32</p>
        </footer>
    </div>
    
    <script>
        // Définir la date max pour la date de naissance (16 ans minimum)
        document.addEventListener('DOMContentLoaded', function() {
            const dateInput = document.getElementById('date_naissance');
            const today = new Date();
            const minDate = new Date(today.getFullYear() - 100, today.getMonth(), today.getDate());
            const maxDate = new Date(today.getFullYear() - 16, today.getMonth(), today.getDate());
            
            dateInput.min = minDate.toISOString().split('T')[0];
            dateInput.max = maxDate.toISOString().split('T')[0];
            
            // Si le formulaire a été soumis avec succès, faire défiler vers le haut
            <?php if ($success): ?>
                window.scrollTo(0, 0);
            <?php endif; ?>
        });
    </script>
</body>
</html>