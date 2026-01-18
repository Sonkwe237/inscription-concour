-- Création de la base de données
CREATE DATABASE IF NOT EXISTS concours_etudiant;
USE concours_etudiant;

-- Table des étudiants inscrits
CREATE TABLE IF NOT EXISTS etudiants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    telephone VARCHAR(20),
    date_naissance DATE NOT NULL,
    niveau_etude VARCHAR(50) NOT NULL,
    domaine_etude VARCHAR(100) NOT NULL,
    ecole VARCHAR(200) NOT NULL,
    motivation TEXT,
    date_inscription TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insertion de données d'exemple (optionnel)
INSERT INTO etudiants (nom, prenom, email, telephone, date_naissance, niveau_etude, domaine_etude, ecole, motivation) VALUES
('Dupont', 'Jean', 'jean.dupont@example.com', '0123456789', '2000-05-15', 'Licence 3', 'Informatique', 'Université Paris-Saclay', 'Passionné par les nouvelles technologies.'),
('Martin', 'Sophie', 'sophie.martin@example.com', '0987654321', '2001-08-22', 'Master 1', 'Marketing', 'HEC Paris', 'Je souhaite développer mes compétences en stratégie marketing.');


