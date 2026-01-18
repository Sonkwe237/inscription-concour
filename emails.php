<?php
require_once 'database.php';
checkDatabase();

// Vérifier s'il y a des étudiants inscrits
$pdo = getConnection();
$sql = "SELECT COUNT(*) as total FROM etudiants";
$totalInscrits = $pdo->query($sql)->fetchColumn();

// Initialisation des variables du formulaire
$formData = [
    'sujet' => '',
    'message' => '',
    'destinataires' => 'tous'
];

$errors = [];
$success = false;
$stats = [
    'envoyes' => 0,
    'echecs' => 0,
    'total' => 0
];

// Si le formulaire est soumis
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupération des données
    $formData['sujet'] = trim($_POST['sujet'] ?? '');
    $formData['message'] = trim($_POST['message'] ?? '');
    $formData['destinataires'] = $_POST['destinataires'] ?? 'tous';
    
    // Validation
    if (empty($formData['sujet'])) $errors[] = "Le sujet de l'email est obligatoire";
    if (empty($formData['message'])) $errors[] = "Le message est obligatoire";
    
    // Si pas d'erreurs, préparation de l'envoi
    if (empty($errors)) {
        // Construction de la requête SQL en fonction des destinataires
        $sql = "SELECT id, nom, prenom, email, niveau_etude, domaine_etude FROM etudiants WHERE 1=1";
        $params = [];
        
        if ($formData['destinataires'] !== 'tous') {
            $sql .= " AND domaine_etude = ?";
            $params[] = $formData['destinataires'];
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $etudiants = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $stats['total'] = count($etudiants);
        
        if ($stats['total'] > 0) {
            // Préparation de l'envoi en batch
            foreach ($etudiants as $etudiant) {
                $messagePersonnalise = "Bonjour {$etudiant['prenom']},<br><br>" . nl2br($formData['message']);
                
                if (envoyerEmail($etudiant['email'], $etudiant['prenom'], $formData['sujet'], $messagePersonnalise)) {
                    $stats['envoyes']++;
                    
                    // Enregistrer l'envoi dans un log (optionnel)
                    $logSql = "INSERT INTO emails_log (etudiant_id, sujet, date_envoi) VALUES (?, ?, NOW())";
                    $logStmt = $pdo->prepare($logSql);
                    $logStmt->execute([$etudiant['id'], $formData['sujet']]);
                } else {
                    $stats['echecs']++;
                }
            }
            
            $success = true;
        } else {
            $errors[] = "Aucun étudiant trouvé pour les critères sélectionnés";
        }
    }
}

// Récupérer la liste des domaines d'étude pour le filtre
$domainesStmt = $pdo->query("SELECT DISTINCT domaine_etude FROM etudiants ORDER BY domaine_etude");
$domaines = $domainesStmt->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Concours Étudiant - Envoi d'Emails</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <header>
            <h1><i class="fas fa-envelope"></i> Envoi d'Emails aux Étudiants</h1>
            <p>Communiquez avec les participants du concours</p>
        </header>
        
        <nav>
            <ul>
                <li><a href="index.php"><i class="fas fa-home"></i> Accueil</a></li>
                <li><a href="inscription.php"><i class="fas fa-user-plus"></i> Inscription</a></li>
                <li><a href="liste.php"><i class="fas fa-list"></i> Liste des inscrits</a></li>
                <li><a href="emails.php" class="active"><i class="fas fa-envelope"></i> Envoyer emails</a></li>
            </ul>
        </nav>
        
        <main>
            <h2>Formulaire d'envoi d'emails</h2>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <h3><i class="fas fa-check-circle"></i> Emails envoyés avec succès !</h3>
                    <p><strong>Résultat de l'envoi :</strong></p>
                    <ul>
                        <li>Total d'étudiants concernés : <?= $stats['total'] ?></li>
                        <li>Emails envoyés avec succès : <span style="color: green;"><?= $stats['envoyes'] ?></span></li>
                        <li>Échecs d'envoi : <span style="color: red;"><?= $stats['echecs'] ?></span></li>
                    </ul>
                    
                    <?php if ($stats['echecs'] > 0): ?>
                        <div class="alert alert-error" style="margin-top: 10px;">
                            <p><i class="fas fa-exclamation-triangle"></i> Certains emails n'ont pas pu être envoyés. Vérifiez la configuration du serveur mail.</p>
                        </div>
                    <?php endif; ?>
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
            
            <div class="stats-info" style="background: #f8f9fa; padding: 1rem; border-radius: 5px; margin-bottom: 1.5rem;">
                <p><i class="fas fa-info-circle"></i> <strong><?= $totalInscrits ?></strong> étudiant(s) inscrit(s) au concours.</p>
                <p>Vous pouvez envoyer un email à tous les participants ou filtrer par domaine d'étude.</p>
            </div>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="destinataires">Destinataires</label>
                    <select id="destinataires" name="destinataires" required>
                        <option value="tous" <?= $formData['destinataires'] == 'tous' ? 'selected' : '' ?>>Tous les étudiants (<?= $totalInscrits ?>)</option>
                        <optgroup label="Par domaine d'étude">
                            <?php foreach ($domaines as $domaine): 
                                // Compter le nombre d'étudiants par domaine
                                $countSql = "SELECT COUNT(*) FROM etudiants WHERE domaine_etude = ?";
                                $countStmt = $pdo->prepare($countSql);
                                $countStmt->execute([$domaine]);
                                $count = $countStmt->fetchColumn();
                            ?>
                                <option value="<?= htmlspecialchars($domaine) ?>" <?= $formData['destinataires'] == $domaine ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($domaine) ?> (<?= $count ?> étudiants)
                                </option>
                            <?php endforeach; ?>
                        </optgroup>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="sujet">Sujet de l'email *</label>
                    <input type="text" id="sujet" name="sujet" value="<?= htmlspecialchars($formData['sujet']) ?>" required 
                           placeholder="Ex: Informations importantes concernant le concours">
                </div>
                
                <div class="form-group">
                    <label for="message">Message *</label>
                    <textarea id="message" name="message" rows="10" required 
                              placeholder="Rédigez votre message ici. Utilisez [NOM] pour insérer le prénom de l'étudiant automatiquement."><?= htmlspecialchars($formData['message']) ?></textarea>
                    <small style="color: #666;">Astuce : Le message sera personnalisé avec le prénom de chaque étudiant. Utilisez [NOM] comme espace réservé si nécessaire.</small>
                </div>
                
                <div class="preview" style="background: #f0f8ff; padding: 1rem; border-radius: 5px; margin-bottom: 1.5rem; display: none;" id="previewSection">
                    <h3><i class="fas fa-eye"></i> Aperçu du message</h3>
                    <div id="messagePreview" style="background: white; padding: 1rem; border: 1px solid #ddd; border-radius: 3px; margin-top: 0.5rem;"></div>
                </div>
                
                <div class="form-group">
                    <label for="modele">Modèles prédéfinis</label>
                    <select id="modele" class="modele-select" onchange="chargerModele(this.value)">
                        <option value="">Sélectionnez un modèle</option>
                        <option value="rappel">Rappel date limite</option>
                        <option value="epreuves">Informations épreuves</option>
                        <option value="resultats">Publication résultats</option>
                        <option value="annulation">Annulation/Report</option>
                    </select>
                </div>
                
                <div style="margin-top: 2rem;">
                    <button type="submit" class="btn" onclick="return confirmerEnvoi()">
                        <i class="fas fa-paper-plane"></i> Envoyer les emails
                    </button>
                    <button type="button" class="btn" style="background: #95a5a6; margin-left: 1rem;" onclick="afficherAperçu()">
                        <i class="fas fa-eye"></i> Aperçu
                    </button>
                    <button type="reset" class="btn" style="background: #e74c3c; margin-left: 1rem;">
                        <i class="fas fa-redo"></i> Effacer
                    </button>
                </div>
                
                <div class="warning-box" style="margin-top: 2rem; padding: 1rem; background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 5px;">
                    <h3><i class="fas fa-exclamation-triangle"></i> Important</h3>
                    <ul>
                        <li>Vérifiez bien le contenu de votre message avant envoi</li>
                        <li>Les emails seront envoyés immédiatement après confirmation</li>
                        <li>L'envoi peut prendre quelques minutes selon le nombre de destinataires</li>
                        <li>Vérifiez que la configuration email est correcte dans <code>database.php</code></li>
                    </ul>
                </div>
            </form>
            
            <?php if ($totalInscrits > 0): ?>
                <div style="margin-top: 3rem;">
                    <h3><i class="fas fa-history"></i> Historique récent des emails envoyés</h3>
                    
                    <?php
                    // Récupérer les derniers emails envoyés (depuis la table log si elle existe)
                    try {
                        $logExists = $pdo->query("SHOW TABLES LIKE 'emails_log'")->rowCount() > 0;
                        
                        if ($logExists) {
                            $historiqueSql = "SELECT e.sujet, e.date_envoi, COUNT(*) as nb_destinataires 
                                            FROM emails_log e 
                                            GROUP BY e.sujet, e.date_envoi 
                                            ORDER BY e.date_envoi DESC 
                                            LIMIT 5";
                            $historique = $pdo->query($historiqueSql)->fetchAll();
                            
                            if (!empty($historique)): ?>
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Sujet</th>
                                            <th>Date d'envoi</th>
                                            <th>Destinataires</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($historique as $email): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($email['sujet']) ?></td>
                                                <td><?= date('d/m/Y H:i', strtotime($email['date_envoi'])) ?></td>
                                                <td><?= $email['nb_destinataires'] ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php else: ?>
                                <p>Aucun email envoyé récemment.</p>
                            <?php endif;
                        } else {
                            echo "<p>L'historique des emails n'est pas encore activé.</p>";
                        }
                    } catch (Exception $e) {
                        echo "<p>Impossible de charger l'historique.</p>";
                    }
                    ?>
                </div>
            <?php endif; ?>
        </main>
        
        <footer>
            <p>Concours National des Jeunes Talents 2024 | Tous droits réservés</p>
            <p>Contact : info@concoursjeunestalents.fr | Tél: 01 23 45 67 89</p>
        </footer>
    </div>
    
    <script>
        // Modèles prédéfinis
        const modeles = {
            'rappel': {
                sujet: 'Rappel : Date limite d\'inscription approchant',
                message: 'Ceci est un rappel concernant la date limite d\'inscription au Concours National des Jeunes Talents.\n\nLa date limite est fixée au 15 décembre 2024. Assurez-vous d\'avoir complété toutes les étapes de votre inscription.\n\nPour toute question, n\'hésitez pas à nous contacter.\n\nCordialement,'
            },
            'epreuves': {
                sujet: 'Informations importantes concernant les épreuves',
                message: 'Cher [NOM],\n\nNous vous informons que les épreuves qualificatives du concours se dérouleront du 15 au 20 janvier 2025.\n\nVoici les informations importantes :\n- Lieu : Campus Universitaire Paris-Saclay\n- Horaire : 9h00 - 12h00\n- Matériel requis : Calculatrice, pièce d\'identité\n\nVous recevrez votre convocation personnalisée 15 jours avant la date des épreuves.\n\nBonne préparation !'
            },
            'resultats': {
                sujet: 'Publication des résultats des épreuves qualificatives',
                message: 'Cher [NOM],\n\nLes résultats des épreuves qualificatives du Concours National des Jeunes Talents sont maintenant disponibles.\n\nVous pouvez consulter votre résultat en vous connectant à votre espace personnel sur notre site web.\n\nLes candidats admis à l\'étape suivante recevront des instructions détaillées dans les prochains jours.\n\nNous vous remercions pour votre participation.'
            },
            'annulation': {
                sujet: 'Modification importante concernant le déroulement du concours',
                message: 'Cher [NOM],\n\nEn raison de circonstances exceptionnelles, nous sommes au regret de vous informer que certaines dates du concours doivent être reportées.\n\nLes nouvelles dates vous seront communiquées dans les plus brefs délais.\n\nNous nous excusons pour la gêne occasionnée et vous remercions de votre compréhension.\n\nPour toute question, notre équipe reste à votre disposition.'
            }
        };
        
        function chargerModele(valeur) {
            if (valeur && modeles[valeur]) {
                document.getElementById('sujet').value = modeles[valeur].sujet;
                document.getElementById('message').value = modeles[valeur].message;
                afficherAperçu();
            }
        }
        
        function afficherAperçu() {
            const sujet = document.getElementById('sujet').value;
            const message = document.getElementById('message').value;
            
            if (sujet && message) {
                const previewSection = document.getElementById('previewSection');
                const messagePreview = document.getElementById('messagePreview');
                
                // Remplacer [NOM] par "Jean" pour l'aperçu
                const messageAvecNom = message.replace(/\[NOM\]/g, 'Jean');
                
                messagePreview.innerHTML = `
                    <p><strong>Sujet :</strong> ${sujet}</p>
                    <p><strong>Destinataire :</strong> Jean Dupont (jean.dupont@exemple.com)</p>
                    <hr>
                    <p>${nl2br(messageAvecNom)}</p>
                `;
                
                previewSection.style.display = 'block';
                previewSection.scrollIntoView({ behavior: 'smooth' });
            } else {
                alert('Veuillez d\'abord remplir le sujet et le message');
            }
        }
        
        function nl2br(str) {
            return str.replace(/\n/g, '<br>');
        }
        
        function confirmerEnvoi() {
            const destinataires = document.getElementById('destinataires').value;
            const sujet = document.getElementById('sujet').value;
            const message = document.getElementById('message').value;
            
            if (!sujet || !message) {
                alert('Veuillez remplir tous les champs obligatoires');
                return false;
            }
            
            let confirmationMessage = 'Êtes-vous sûr de vouloir envoyer cet email ?\n\n';
            confirmationMessage += `Sujet : ${sujet}\n`;
            
            if (destinataires === 'tous') {
                confirmationMessage += `Destinataires : Tous les étudiants (${<?= $totalInscrits ?>})\n`;
            } else {
                confirmationMessage += `Destinataires : Étudiants en ${destinataires}\n`;
            }
            
            confirmationMessage += '\nCette action est irréversible.';
            
            return confirm(confirmationMessage);
        }
        
        // Afficher un aperçu en temps réel
        document.getElementById('message').addEventListener('input', function() {
            const previewSection = document.getElementById('previewSection');
            if (previewSection.style.display === 'block') {
                afficherAperçu();
            }
        });
    </script>
</body>
</html>