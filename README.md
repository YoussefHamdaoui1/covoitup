<div align="center">
   
<img src="assets/img/logo.svg" alt="Logo CovoitUp" width="96">

# CovoitUp

**Application web de covoiturage pour le Maroc**

Partagez la route, divisez les frais, voyagez en confiance.

![PHP](https://img.shields.io/badge/PHP-8-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-MariaDB-4479A1?logo=mysql&logoColor=white)
![HTML5](https://img.shields.io/badge/HTML5-E34F26?logo=html5&logoColor=white)
![CSS3](https://img.shields.io/badge/CSS3-1572B6?logo=css3&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-vanilla-F7DF1E?logo=javascript&logoColor=black)

</div>
---

## Sommaire

1. [Contexte académique](#contexte-académique)
2. [Présentation](#présentation)
3. [Fonctionnalités](#fonctionnalités)
4. [Technologies](#technologies)
5. [Installation](#installation)
6. [Comptes de démonstration](#comptes-de-démonstration)
7. [Scénario de démonstration](#scénario-de-démonstration)
8. [Architecture et arborescence](#architecture-et-arborescence)
9. [Base de données](#base-de-données)
10. [Règles de gestion](#règles-de-gestion)
11. [Sécurité](#sécurité)
12. [Conception UML](#conception-uml)
13. [Équipe](#équipe)

---

## Contexte académique

| | |
| --- | --- |
| **Établissement** | École Nationale des Sciences Appliquées (ENSA) d'El Jadida |
| **Filière** | Cycle ingénieur ISIC |
| **Année universitaire** | 2026 – 2027 |
| **Module** | Développement web |
| **Projet** | Projet 11 : application web de covoiturage |
| **Encadrante** | Pr. Hajar LAZAR |

---

## Présentation

CovoitUp met en relation des **conducteurs** qui publient leurs trajets et des **passagers** qui recherchent et réservent une place. Le prix est affiché par passager et le règlement se fait entre utilisateurs.

L'application propose aussi un **mode Entre Elles** : des trajets réservés aux femmes, avec une conductrice et uniquement des passagères.

Quatre acteurs utilisent le système :

| Acteur | Ce qu'il peut faire |
| --- | --- |
| **Visiteur** | Consulter l'accueil, rechercher un trajet, voir son détail, s'inscrire, se connecter |
| **Passager** | Réserver, annuler, suivre ses réservations, laisser un avis, signaler |
| **Conducteur** | Gérer ses véhicules, publier / modifier / supprimer un trajet, accepter ou refuser les demandes |
| **Administrateur** | Tableau de bord, gestion des utilisateurs et des trajets, traitement des signalements |

Un même compte peut être conducteur et passager : le rôle dépend de l'action.

---

## Fonctionnalités

### Utilisateurs et profil
- Inscription (nom, prénom, email, téléphone, mot de passe, genre), connexion, déconnexion.
- Profil public : photo, description, note moyenne, nombre de trajets réalisés, avis reçus.
- Modification des informations, de la photo et du mot de passe.

### Véhicules
- Ajout, modification et suppression (marque, modèle, couleur, places, immatriculation).

### Trajets et recherche
- Publication d'un trajet : villes, date et heure, places, prix, description, véhicule.
- Recherche par ville de départ, ville d'arrivée et date.
- **Liste déroulante des 27 villes** : on choisit une ville en un clic, ou on tape pour filtrer (accents ignorés).
- Tri (prix, heure) et filtres (prix maximum, heure de départ, places, Entre Elles) sans rechargement.
- Suggestions d'autres dates quand aucun trajet ne correspond.

### Réservations
- Réservation d'une ou plusieurs places, puis acceptation ou refus par le conducteur.
- Annulation par le passager, suivi des statuts : en attente, confirmée, refusée, annulée, terminée.
- Statuts mis à jour automatiquement après la date du trajet.

### Avis et signalements
- Note de 1 à 5 et commentaire du passager sur le conducteur, après un trajet terminé.
- Signalement d'un utilisateur ou d'un trajet.

### Mode Entre Elles
- Une utilisatrice active ou désactive le mode depuis le menu ou son profil.
- Mode activé : seuls les trajets Entre Elles sont affichés, avec un bandeau en haut de page.
- Seule une conductrice peut publier un trajet Entre Elles, et seules des passagères peuvent le réserver.
- Les hommes connectés ne voient pas ces trajets.

### Notifications
- Notification interne à chaque événement : demande reçue, réservation acceptée, refusée ou annulée, trajet annulé, avis reçu.
- Compteur dans l'en-tête et page de notifications.

### Administration
- Tableau de bord avec chiffres clés et graphiques.
- Utilisateurs : suspendre, réactiver, supprimer, corriger le genre.
- Trajets : superviser, filtrer, annuler, supprimer.
- Signalements : traitement, avec suspension de l'utilisateur ou annulation du trajet.

### Interface
- Design responsive (ordinateur, tablette, téléphone) avec menu burger.
- 5 thèmes de couleur et mode clair / sombre, mémorisés dans le navigateur.
- Icônes SVG, messages flottants, animations légères.

---

## Technologies

| Couche | Technologie | Rôle |
| --- | --- | --- |
| Présentation | HTML5, CSS3, JavaScript (sans bibliothèque) | Pages, responsive, thèmes, validation, tri et filtres |
| Traitement | PHP 8 (sans framework) | Logique métier, sessions, contrôle des rôles, règles de gestion |
| Données | MySQL / MariaDB via PDO | Stockage de toutes les données |

Environnement de développement : XAMPP, phpMyAdmin, VS Code, Git, GitHub, Trello.

---

## Installation

### Prérequis
- [XAMPP](https://www.apachefriends.org) (Apache + MySQL + PHP 8), ou WAMP.

### Étapes

1. **Récupérer le projet** dans le dossier `htdocs` de XAMPP :
   ```bash
   cd C:\xampp\htdocs
   git clone https://github.com/YoussefHamdaoui1/covoitup.git
   ```
   Ou télécharger le zip depuis GitHub (bouton **Code → Download ZIP**) et l'extraire dans `C:\xampp\htdocs\covoitup`.

2. **Démarrer** Apache et MySQL dans le panneau XAMPP.

3. **Créer la base** : ouvrir <http://localhost/phpmyadmin>, onglet **Importer**, choisir `sql/covoiturage.sql`, puis **Exécuter**.
   La base `covoitup` est créée avec des données de démonstration.

4. **Ouvrir le site** : <http://localhost/covoitup/>

> **MySQL avec mot de passe ?** Modifier `DB_USER` et `DB_PASS` dans `config/db.php`.
>
> **Trajets de démo :** leurs dates sont calculées à partir du jour de l'import. Réimportez `sql/covoiturage.sql` juste avant une présentation pour avoir des trajets « à venir ».
>
> **Base déjà importée avant le mode Entre Elles ?** Exécuter `sql/migration_entre_elles.sql` dans l'onglet SQL de phpMyAdmin.

---

## Comptes de démonstration

| Rôle | Email | Mot de passe |
| --- | --- | --- |
| Administrateur | `admin@covoitup.ma` | `Admin123!` |
| Conducteur | `youssef@covoitup.ma` | `Test1234` |
| Conductrice (Entre Elles) | `maria@covoitup.ma` | `Test1234` |
| Passager | `adam@covoitup.ma` | `Test1234` |
| Passagère (mode Entre Elles activé) | `hanaa@covoitup.ma` | `Test1234` |

Autres comptes : `karim@`, `salma@` et `omar@covoitup.ma`, mot de passe `Test1234`.

---

## Scénario de démonstration

1. **Visiteur** : accueil, recherche « El Jadida → Casablanca » avec la liste des villes, tri par prix, filtre par heure.
2. **Adam (passager)** : ouvrir un trajet de Youssef, réserver 1 place → statut *En attente*.
3. **Youssef (conducteur)** : la cloche affiche une notification ; menu *Demandes reçues* → **Accepter** → les places disponibles diminuent.
4. **Adam** : notification « réservation confirmée », le numéro du conducteur apparaît ; *Mes réservations* → *Historique* → **Laisser un avis** sur un trajet terminé.
5. **Youssef** : *Mes véhicules* (ajouter, modifier) ; *Publier un trajet* en montrant les contrôles (même ville, date passée, trop de places).
6. **Hanaa** : mode Entre Elles activé → seul le trajet de Maria apparaît. Mode désactivé → le trajet de Youssef réapparaît. **Adam** ouvre le trajet de Maria → « réservé aux passagères ».
7. **Admin** : tableau de bord, suspendre un utilisateur, traiter un signalement, annuler un trajet.
8. **Interface** : bouton palette en haut à droite (5 thèmes, mode sombre) ; réduire la fenêtre pour montrer le responsive.

---

## Architecture et arborescence

Architecture client-serveur en trois couches, organisée par module :

```
covoitup/
├── index.php                  Accueil, recherche rapide, prochains départs
├── config/db.php              Connexion PDO et paramètres MySQL
├── includes/
│   ├── functions.php          Fonctions communes : sécurité, sessions, statuts, notifications, icônes
│   ├── header.php             En-tête, navigation, thème
│   └── footer.php             Pied de page
├── auth/                      Inscription, connexion, déconnexion
├── profil/                    Profil public, modification, mode Entre Elles
├── vehicules/                 Liste, ajout, modification, suppression
├── trajets/                   Publier, modifier, supprimer, mes trajets, rechercher, détail
├── reservations/              Réserver, mes réservations, gérer (accepter / refuser), annuler
├── avis/                      Laisser un avis
├── signalements/              Signaler un profil ou un trajet
├── notifications/             Notifications internes
├── admin/                     Tableau de bord, utilisateurs, trajets, signalements
├── assets/
│   ├── css/style.css          Charte graphique, thèmes, mode sombre, responsive
│   ├── js/main.js             Validation, filtres, liste des villes, onglets, graphiques, thème
│   └── img/logo.svg           Logo
├── uploads/                   Photos de profil (non versionnées)
├── sql/
│   ├── covoiturage.sql        Création de la base & données de démonstration
│   └── migration_entre_elles.sql
├── docs/uml/                  Diagrammes UML (PDF)
├── INSTALLATION.txt           Guide d'installation rapide
└── README.md
```

---

## Base de données

Sept tables MySQL :

| Table | Contenu principal |
| --- | --- |
| `utilisateur` | Identité, email unique, mot de passe haché, photo, genre, mode Entre Elles, rôle, statut |
| `vehicule` | Marque, modèle, couleur, places, immatriculation unique, conducteur |
| `trajet` | Villes, date et heure, places totales et disponibles, prix, Entre Elles, statut |
| `reservation` | Passager, trajet, nombre de places, statut |
| `avis` | Note de 1 à 5, commentaire, auteur, cible ; un seul avis par auteur et par réservation |
| `signalement` | Motif, auteur, utilisateur ou trajet visé, statut |
| `notification` | Message, lien, lu / non lu, destinataire |

La note moyenne et le nombre de trajets réalisés sont calculés à partir des tables `avis` et `reservation`.

---

## Règles de gestion

| Règle | Où elle est appliquée |
| --- | --- |
| RG-01 Email unique | `auth/inscription.php`, `profil/modifier_profil.php`, contrainte `UNIQUE` |
| RG-02 Au moins un véhicule pour publier | `trajets/form.php` |
| RG-03 Places du trajet ≤ places du véhicule − 1 | `trajets/form.php`, `main.js` |
| RG-04 Date de départ dans le futur | `trajets/form.php` |
| RG-05 Villes de départ et d'arrivée différentes | `trajets/form.php`, `main.js` |
| RG-06 Pas de réservation sur son propre trajet | `reservations/reserver.php` |
| RG-07 Places réservées ≤ places disponibles | `reservations/reserver.php`, `reservations/gerer.php` |
| RG-08 Places mises à jour à la confirmation et à l'annulation | `reservations/gerer.php`, `reservations/annuler.php` |
| RG-09 Trajet avec réservations annulé au lieu d'être supprimé | `trajets/supprimer.php` |
| RG-10 Avis seulement sur une réservation terminée, une fois par réservation | `avis/laisser_avis.php`, contrainte `UNIQUE` |
| RG-11 Note moyenne recalculée | `note_moyenne()` dans `includes/functions.php` |
| RG-12 Compte suspendu bloqué | `auth/connexion.php`, `utilisateur()` |
| RG-13 Seule une conductrice publie un trajet Entre Elles | `trajets/form.php` |
| RG-14 Seules des passagères réservent un trajet Entre Elles | `reservations/reserver.php`, `reservations/gerer.php`, `trajets/detail.php` |
| RG-15 Visibilité des trajets Entre Elles selon le mode et le genre | `sql_visibilite_trajets()` dans `includes/functions.php` |
| RG-16 Genre choisi une fois, modifiable ensuite par l'admin seulement | `profil/modifier_profil.php`, `admin/utilisateurs.php` |
| RG-17 Villes choisies dans une liste fixe, saisie normalisée | `ville_officielle()` dans `includes/functions.php`, `trajets/form.php`, `trajets/rechercher.php` |
| RG-18 Véhicule utilisé par un trajet ouvert non supprimable | `vehicules/supprimer.php` |
| RG-19 Statuts mis à jour automatiquement après le départ | `maj_statuts()` dans `includes/functions.php` (au plus une fois par minute) |

---

## Sécurité

- Mots de passe hachés avec `password_hash()` et vérifiés avec `password_verify()`.
- Requêtes préparées PDO partout, contre l'injection SQL.
- Affichage échappé avec `htmlspecialchars()` (fonction `e()`), contre le XSS.
- Jeton CSRF vérifié sur tous les formulaires POST.
- Contrôle du rôle sur chaque page protégée.
- Photo de profil vérifiée (type et taille).
- Acceptation d'une réservation dans une transaction avec `SELECT … FOR UPDATE`, pour ne jamais vendre deux fois la même place.

---

## Conception UML

Les diagrammes sont dans [`docs/uml/UML_CovoitUp_diagrammes.pdf`](docs/uml/UML_CovoitUp_diagrammes.pdf) :

- Diagramme de cas d'utilisation
- Diagramme de classes
- Diagrammes de séquence : inscription / connexion, publication d'un trajet, réservation et confirmation

---

## Équipe

| Membre | GitHub | Rôle principal |
| --- | --- | --- |
| **Hamdaoui Youssef** | [@YoussefHamdaoui1](https://github.com/YoussefHamdaoui1) | Back-end : trajets, recherche, réservations, mode Entre Elles, notifications |
| **Haddouch Maria** | [@haddouchmaria58-lab](https://github.com/haddouchmaria58-lab) | Base de données, utilisateurs, véhicules, administration |
| **Hajouni Hanaa** | [@hajounih062-alt](https://github.com/hajounih062-alt) | Front-end : maquettes, charte graphique, intégration HTML/CSS, responsive |
| **Gharbal Adam** | [@gharbal-adam](https://github.com/gharbal-adam) | Conception UML, JavaScript, profil, avis, signalements, test |

Encadrante : **Pr. Hajar LAZAR**

---

<div align="center">

© 2026 CovoitUp · ENSA El Jadida · Cycle ingénieur ISIC · 2026 – 2027.

</div>
