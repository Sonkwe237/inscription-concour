<?php
require_once 'database.php';
checkDatabase();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Concours Étudiant - Accueil</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <header>
            <h1><i class="fas fa-graduation-cap"></i> Concours National des Jeunes Talents</h1>
            <p>Inscrivez-vous et montrez votre potentiel !</p>
        </header>
        
        <nav>
            <ul>
                <li><a href="index.php" class="active"><i class="fas fa-home"></i> Accueil</a></li>
                <li><a href="inscription.php"><i class="fas fa-user-plus"></i> Inscription</a></li>
                <li><a href="liste.php"><i class="fas fa-list"></i> Liste des inscrits</a></li>
                <li><a href="emails.php"><i class="fas fa-envelope"></i> Envoyer emails</a></li>
            </ul>
        </nav>
        
        <main>
            <div class="home-content">
                <h2>Bienvenue au Concours National des Jeunes Talents 2024</h2>
                
                <p>Le Concours National des Jeunes Talents est une compétition prestigieuse qui récompense l'excellence et l'innovation parmi les étudiants de toutes les disciplines. Que vous soyez en sciences, arts, commerce ou technologie, ce concours est pour vous !</p>
                
                <div class="features">
                    <div class="feature">
                        <i class="fas fa-trophy"></i>
                        <h3>Des prix exceptionnels</h3>
                        <p>Bourses d'études, stages dans des entreprises leaders, et accompagnement personnalisé pour les lauréats.</p>
                    </div>
                    
                    <div class="feature">
                        <i class="fas fa-users"></i>
                        <h3>Un réseau professionnel</h3>
                        <p>Rencontrez des professionnels et créez des connexions qui boostent votre carrière.</p>
                    </div>
                    
                    <div class="feature">
                        <i class="fas fa-lightbulb"></i>
                        <h3>Valorisez vos projets</h3>
                        <p>Présentez vos idées innovantes devant un jury d'experts et gagnez en visibilité.</p>
                    </div>
                </div>
                
                <div style="margin-top: 3rem;">
                    <a href="inscription.php" class="btn btn-success" style="font-size: 1.2rem; padding: 1rem 2rem;">
                        <i class="fas fa-rocket"></i> S'inscrire maintenant
                    </a>
                </div>
                
                <div style="margin-top: 2rem; font-size: 1.1rem;">
                    <p><strong>Date limite d'inscription :</strong> 15 Février 2026</p>
                    <p><strong>Épreuves :</strong> Juin - Juillet 2026</p>
                    <p><strong>Cérémonie de remise des prix :</strong> Décembre 2026</p>
                </div>
            </div>
        </main>
        
        <footer>
            <p>Concours National des Jeunes Talents 2026 | Tous droits réservés</p>
            <p>Contact : begadesjorel@gmail.com | Tél: +237 676 57 28 32</p>
        </footer>
    </div>
</body>
</html>