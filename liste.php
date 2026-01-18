<?php
require_once 'database.php';
checkDatabase();

// Récupérer les étudiants inscrits
$pdo = getConnection();
$sql = "SELECT id, nom, prenom, email, telephone, date_naissance, niveau_etude, domaine_etude, ecole, date_inscription 
        FROM etudiants 
        ORDER BY date_inscription DESC";
$stmt = $pdo->query($sql);
$etudiants = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Compter le nombre total d'inscrits
$totalInscrits = count($etudiants);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Concours Étudiant - Liste des inscrits</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <header>
            <h1><i class="fas fa-graduation-cap"></i> Liste des Étudiants Inscrits</h1>
            <p>Découvrez les participants au concours</p>
        </header>
        
        <nav>
            <ul>
                <li><a href="index.php"><i class="fas fa-home"></i> Accueil</a></li>
                <li><a href="inscription.php"><i class="fas fa-user-plus"></i> Inscription</a></li>
                <li><a href="liste.php" class="active"><i class="fas fa-list"></i> Liste des inscrits</a></li>
                <li><a href="emails.php"><i class="fas fa-envelope"></i> Envoyer emails</a></li>
            </ul>
        </nav>
        
        <main>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                <h2>Participants (<?= $totalInscrits ?> inscrits)</h2>
                <a href="inscription.php" class="btn">
                    <i class="fas fa-plus-circle"></i> Nouvelle inscription
                </a>
            </div>
            
            <?php if ($totalInscrits > 0): ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Nom & Prénom</th>
                                <th>Email</th>
                                <th>Téléphone</th>
                                <th>Niveau</th>
                                <th>Domaine</th>
                                <th>École</th>
                                <th>Date d'inscription</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($etudiants as $index => $etudiant): 
                                // Formater la date de naissance pour afficher l'âge
                                $dateNaissance = new DateTime($etudiant['date_naissance']);
                                $today = new DateTime();
                                $age = $today->diff($dateNaissance)->y;
                                
                                // Formater la date d'inscription
                                $dateInscription = new DateTime($etudiant['date_inscription']);
                                $dateFormatted = $dateInscription->format('d/m/Y H:i');
                            ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><strong><?= htmlspecialchars($etudiant['prenom'] . ' ' . $etudiant['nom']) ?></strong><br>
                                        <small><?= $age ?> ans</small>
                                    </td>
                                    <td><?= htmlspecialchars($etudiant['email']) ?></td>
                                    <td><?= htmlspecialchars($etudiant['telephone'] ?: 'Non renseigné') ?></td>
                                    <td><?= htmlspecialchars($etudiant['niveau_etude']) ?></td>
                                    <td><?= htmlspecialchars($etudiant['domaine_etude']) ?></td>
                                    <td><?= htmlspecialchars($etudiant['ecole']) ?></td>
                                    <td><?= $dateFormatted ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div style="margin-top: 2rem; padding: 1rem; background-color: #f8f9fa; border-radius: 5px;">
                    <h3><i class="fas fa-chart-pie"></i> Statistiques</h3>
                    <div style="display: flex; flex-wrap: wrap; gap: 2rem; margin-top: 1rem;">
                        <?php
                        // Calculer les statistiques par domaine
                        $domaines = array_column($etudiants, 'domaine_etude');
                        $countDomaines = array_count_values($domaines);
                        arsort($countDomaines);
                        
                        // Calculer les statistiques par niveau
                        $niveaux = array_column($etudiants, 'niveau_etude');
                        $countNiveaux = array_count_values($niveaux);
                        ?>
                        
                        <div>
                            <h4>Domaines d'étude</h4>
                            <ul>
                                <?php foreach ($countDomaines as $domaine => $count): ?>
                                    <li><?= htmlspecialchars($domaine) ?>: <?= $count ?> (<?= round(($count / $totalInscrits) * 100) ?>%)</li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        
                        <div>
                            <h4>Niveaux d'étude</h4>
                            <ul>
                                <?php foreach ($countNiveaux as $niveau => $count): ?>
                                    <li><?= htmlspecialchars($niveau) ?>: <?= $count ?> étudiants</li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-error">
                    <p><i class="fas fa-exclamation-circle"></i> Aucun étudiant inscrit pour le moment.</p>
                    <p>Soyez le premier à vous inscrire !</p>
                    <a href="inscription.php" class="btn" style="margin-top: 1rem;">S'inscrire maintenant</a>
                </div>
            <?php endif; ?>
        </main>
        
        <footer>
            <p>Concours National des Jeunes Talents 2026 | Tous droits réservés</p>
            <p>Contact : begadesjorel@gmail.com | Tél: +237 676 57 28 32</p>
        </footer>
    </div>
</body>
</html>