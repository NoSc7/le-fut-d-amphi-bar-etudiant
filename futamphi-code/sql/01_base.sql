-- =====================================================================
--  Le Fût d'Amphi : création de la base (6 tables)
--  À importer en premier. ATTENTION : supprime la base si elle existe.
-- =====================================================================
DROP DATABASE IF EXISTS futamphi;
CREATE DATABASE futamphi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE futamphi;

-- Employés du bar (repris de employes.csv).
-- departement : COMPTOIR, RESERVE ou COORDINATION
-- fonction    : texte du CSV ; « Responsable » donne le droit de valider les retours
CREATE TABLE employe (
    id_employe   INT AUTO_INCREMENT PRIMARY KEY,
    login        VARCHAR(50)  NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,          -- empreinte password_hash(), jamais le mot de passe en clair
    nom          VARCHAR(50)  NOT NULL,
    prenom       VARCHAR(50)  NOT NULL,
    departement  VARCHAR(20)  NOT NULL,
    fonction     VARCHAR(50)  NOT NULL,
    CHECK (departement IN ('COMPTOIR', 'RESERVE', 'COORDINATION'))
);

-- Représentants des cercles : le cercle est un simple attribut
CREATE TABLE representant (
    id_representant INT AUTO_INCREMENT PRIMARY KEY,
    login           VARCHAR(50)  NOT NULL UNIQUE,
    mot_de_passe    VARCHAR(255) NOT NULL,
    nom             VARCHAR(50)  NOT NULL,
    prenom          VARCHAR(50)  NOT NULL,
    cercle          VARCHAR(100) NOT NULL UNIQUE  -- un seul représentant par cercle
);

-- Boissons et stock de caisses complètes en réserve
CREATE TABLE boisson (
    id_boisson        INT AUTO_INCREMENT PRIMARY KEY,
    libelle           VARCHAR(100)  NOT NULL,
    unites_par_caisse INT           NOT NULL,
    prix_caisse       DECIMAL(6, 2) NOT NULL,
    stock             INT           NOT NULL DEFAULT 0,
    CHECK (stock >= 0)
);

-- Commande d'un cercle. Le statut avance dans cet ordre :
-- EN_ATTENTE > CONFIRMEE > EN_PREPARATION > PRETE > RETIREE > RETOUR_A_VALIDER > RETOUR_VALIDE > CLOTUREE
-- Autres fins possibles : ANNULEE (par le cercle), NON_RETIREE puis LIBEREE (cercle pas venu)
CREATE TABLE commande (
    id_commande     INT AUTO_INCREMENT PRIMARY KEY,
    activite        VARCHAR(150) NOT NULL,
    date_commande   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_retrait    DATETIME     NOT NULL,
    date_retour     DATETIME     NOT NULL,
    statut          VARCHAR(20)  NOT NULL DEFAULT 'EN_ATTENTE',
    id_representant INT          NOT NULL,
    FOREIGN KEY (id_representant) REFERENCES representant (id_representant),
    CHECK (date_retour >= date_retrait)
);

-- Une ligne par boisson commandée : on y suit les caisses de bout en bout
CREATE TABLE ligne_commande (
    id_commande         INT           NOT NULL,
    id_boisson          INT           NOT NULL,
    qte_demandee        INT           NOT NULL,          -- par le cercle
    qte_confirmee       INT           NULL,              -- par la coordination
    qte_retiree         INT           NOT NULL DEFAULT 0, -- au comptoir
    qte_rendue_complete INT           NOT NULL DEFAULT 0, -- à la réserve : remboursées
    qte_rendue_ouverte  INT           NOT NULL DEFAULT 0, -- à la réserve : pas remboursées
    prix_caisse         DECIMAL(6, 2) NOT NULL,          -- prix au moment de la commande
    PRIMARY KEY (id_commande, id_boisson),
    FOREIGN KEY (id_commande) REFERENCES commande (id_commande),
    FOREIGN KEY (id_boisson) REFERENCES boisson (id_boisson),
    CHECK (qte_demandee > 0)
);

-- Documents rangés sur le partage du Windows Server
-- categorie : BON (comptoir), RETOUR (réserve), GESTION (coordination, interne)
CREATE TABLE document (
    id_document INT AUTO_INCREMENT PRIMARY KEY,
    titre       VARCHAR(150) NOT NULL,
    categorie   VARCHAR(10)  NOT NULL,
    fichier     VARCHAR(255) NOT NULL,              -- chemin relatif dans le partage
    date_depot  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_employe  INT          NOT NULL,              -- qui l'a créé ou déposé
    id_commande INT          NULL,                  -- commande concernée (bons et fiches de retour)
    FOREIGN KEY (id_employe) REFERENCES employe (id_employe),
    FOREIGN KEY (id_commande) REFERENCES commande (id_commande),
    CHECK (categorie IN ('BON', 'RETOUR', 'GESTION'))
);
