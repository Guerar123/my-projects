
CREATE DATABASE IF NOT EXISTS keyce_inscriptions CHARACTER SET utf8 COLLATE utf8_general_ci;
USE keyce_inscriptions;


CREATE TABLE IF NOT EXISTS inscriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    matricule VARCHAR(12) UNIQUE NOT NULL,
    nom VARCHAR(60) NOT NULL,
    prenom VARCHAR(60) NOT NULL,
    date_naissance DATE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    telephone VARCHAR(20) NULL,
    filiere VARCHAR(50) NOT NULL,
    niveau VARCHAR(10) NOT NULL,
    annee_scolaire DATE NOT NULL,
    statut VARCHAR(20) DEFAULT 'en_attente'
) ENGINE=InnoDB;


INSERT INTO inscriptions (matricule, nom, prenom, date_naissance, email, telephone, filiere, niveau, annee_scolaire, statut) 
VALUES 
('K-2024-0001', 'KAMGA', 'Jean', '2002-05-15', 'jean.kamga@email.com', '699001122', 'Génie Logiciel', 'L3', CURDATE(), 'validee'),
('K-2024-0002', 'MBARGA', 'Marie', '2004-10-20', 'marie.mbarga@email.com', '677445566', 'IABD', 'L1', CURDATE(), 'en_attente'),
('K-2024-0003', 'TCHOUA', 'Paul', '2001-02-10', 'paul.tchoua@email.com', '655889900', 'RSI', 'M2', CURDATE(), 'validee'),
('K-2024-0004', 'NGAH', 'Alice', '2003-12-01', 'alice.ngah@email.com', '622334455', 'Génie Logiciel', 'L2', CURDATE(), 'refusee'),
('K-2024-0005', 'FOTSO', 'Kevin', '2000-08-25', 'kevin.fotso@email.com', '688112233', 'ISRIMC', 'M1', CURDATE(), 'en_attente'),
('K-2024-0006', 'DIALLO', 'Fatima', '2005-03-12', 'fatima.diallo@email.com', '644778899', 'IABD', 'L1', CURDATE(), 'en_attente');