-- =====================================================================
--  Le Fût d'Amphi : données de départ (à importer après 01_base.sql)
--  Aucune commande : on les crée pendant la démo.
--  Remplacer HASH_PHP_A_REMPLACER avant import.
--  (on stocke seulement son empreinte, calculée en PHP avec password_hash)
-- =====================================================================
USE futamphi;

SET @mdp = 'HASH_PHP_A_REMPLACER';

-- Employés (employes.csv) : login = identifiant_suggere
INSERT INTO employe (login, mot_de_passe, nom, prenom, departement, fonction) VALUES
  ('lmasson', @mdp, 'Masson', 'Lina', 'COMPTOIR', 'Responsable'),
  ('mlegrand', @mdp, 'Legrand', 'Milan', 'COMPTOIR', 'Membre du service'),
  ('thulin', @mdp, 'Hulin', 'Tess', 'COMPTOIR', 'Membre du service'),
  ('nrolin', @mdp, 'Rolin', 'Noé', 'COMPTOIR', 'Référent de permanence'),
  ('ldelcourt', @mdp, 'Delcourt', 'Lya', 'COMPTOIR', 'Membre du service'),
  ('bperret', @mdp, 'Perret', 'Bastien', 'COMPTOIR', 'Membre du service'),
  ('ethiry', @mdp, 'Thiry', 'Éva', 'COMPTOIR', 'Référent de permanence'),
  ('ilebrun', @mdp, 'Lebrun', 'Idris', 'COMPTOIR', 'Membre du service'),
  ('clenain', @mdp, 'Lenain', 'Célia', 'RESERVE', 'Responsable'),
  ('rmeunier', @mdp, 'Meunier', 'Romy', 'RESERVE', 'Membre du service'),
  ('ewillems', @mdp, 'Willems', 'Eliott', 'RESERVE', 'Membre du service'),
  ('abailly', @mdp, 'Bailly', 'Axel', 'RESERVE', 'Référent de permanence'),
  ('lroy', @mdp, 'Roy', 'Lila', 'RESERVE', 'Membre du service'),
  ('jpetit', @mdp, 'Petit', 'Jonas', 'RESERVE', 'Membre du service'),
  ('abertrand', @mdp, 'Bertrand', 'Alma', 'COORDINATION', 'Responsable'),
  ('ddumont', @mdp, 'Dumont', 'Diane', 'COORDINATION', 'Membre du service'),
  ('ycarlier', @mdp, 'Carlier', 'Yanis', 'COORDINATION', 'Membre du service'),
  ('ndubois', @mdp, 'Dubois', 'Nora', 'COORDINATION', 'Référent de permanence'),
  ('ilefevre', @mdp, 'Lefèvre', 'Ilyes', 'COORDINATION', 'Membre du service'),
  ('eulens', @mdp, 'Ulens', 'Eva', 'COMPTOIR', 'Permanent au comptoir'),
  ('ixavier', @mdp, 'Xavier', 'Idriss', 'RESERVE', 'Permanent à la réserve'),
  ('iadam', @mdp, 'Adam', 'Iris', 'COORDINATION', 'Membre de la coordination'),
  ('aduflot', @mdp, 'Duflot', 'Alexis', 'COMPTOIR', 'Permanent au comptoir'),
  ('igosselin', @mdp, 'Gosselin', 'Iman', 'RESERVE', 'Permanent à la réserve'),
  ('mbouvier', @mdp, 'Bouvier', 'Milo', 'COORDINATION', 'Membre de la coordination'),
  ('nevrard', @mdp, 'Evrard', 'Noor', 'COMPTOIR', 'Permanent au comptoir'),
  ('ahenrion', @mdp, 'Henrion', 'Amel', 'RESERVE', 'Permanent à la réserve'),
  ('akerckhof', @mdp, 'Kerckhof', 'Armand', 'COORDINATION', 'Membre de la coordination'),
  ('cnoel', @mdp, 'Noël', 'Clémence', 'COMPTOIR', 'Permanent au comptoir'),
  ('uquinet', @mdp, 'Quinet', 'Ugo', 'RESERVE', 'Permanent à la réserve'),
  ('otournay', @mdp, 'Tournay', 'Orianne', 'COORDINATION', 'Membre de la coordination'),
  ('dwauters', @mdp, 'Wauters', 'Dario', 'COMPTOIR', 'Permanent au comptoir'),
  ('mzune', @mdp, 'Zune', 'Myriam', 'RESERVE', 'Permanent à la réserve'),
  ('vcastel', @mdp, 'Castel', 'Victor', 'COORDINATION', 'Membre de la coordination'),
  ('cflament', @mdp, 'Flament', 'Cleo', 'COMPTOIR', 'Permanent au comptoir');

-- Un représentant par cercle (fictifs)
INSERT INTO representant (login, mot_de_passe, nom, prenom, cercle) VALUES
  ('rep.smertens',  @mdp, 'Mertens',  'Sarah',   'Cercle Informatique'),
  ('rep.tpeeters',  @mdp, 'Peeters',  'Thomas',  'Cercle des Ingénieurs'),
  ('rep.ajanssens', @mdp, 'Janssens', 'Amina',   'Cercle Médecine'),
  ('rep.lmaes',     @mdp, 'Maes',     'Louis',   'Cercle Droit'),
  ('rep.cdupont',   @mdp, 'Dupont',   'Camille', 'Cercle Économie'),
  ('rep.hwouters',  @mdp, 'Wouters',  'Hugo',    'Cercle Kiné');

-- Boissons (stock_boissons.csv) ; prix par caisse fictifs ; stock = caisses complètes
INSERT INTO boisson (libelle, unites_par_caisse, prix_caisse, stock) VALUES
  ('Cola', 24, 16.80, 20),
  ('Eau pétillante', 24, 10.50, 18),
  ('Jus de pomme', 12, 14.40, 12),
  ('Thé glacé', 24, 15.60, 15),
  ('Limonade', 24, 14.40, 16),
  ('Cola sans sucre', 24, 16.80, 13),
  ('Eau plate', 24, 9.00, 28),
  ('Jus multifruits', 12, 15.00, 10),
  ('Ginger ale', 24, 18.00, 8),
  ('Soda orange', 24, 15.60, 14),
  ('Tonic', 24, 18.00, 10),
  ('Bière blonde sans alcool', 24, 22.00, 12),
  ('Soda citron vert', 24, 15.60, 8),
  ('Jus de poire', 12, 14.40, 9);
