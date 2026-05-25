# Politique de Confidentialité — FacePass AI

**Version** : 1.0  
**Date** : 2026-05-25  
**Responsable** : École Supérieure Polytechnique de Dakar

---

## 1. Qui sommes-nous ?

FacePass AI est une plateforme de gestion des présences par reconnaissance faciale développée par l'ESP Dakar dans le cadre d'un projet de fin d'études. Elle est utilisée exclusivement dans l'enceinte de l'établissement.

**Responsable du traitement** : ESP Dakar — Route de Ouakam, Dakar, Sénégal  
**Contact** : Dr. Fatou Ngom (encadrante du projet)

---

## 2. Quelles données collectons-nous ?

### 2.1 Données biométriques

Lors de votre enrôlement, FacePass AI capture votre visage pour en extraire un **vecteur mathématique de 128 nombres** (appelé « embedding »). **L'image originale de votre visage n'est jamais conservée** — seul ce vecteur anonymisé est stocké dans la base de données.

> Cette approche est conforme à la recommandation BNF-06 de la Commission des Données Personnelles (CDP) du Sénégal.

### 2.2 Données d'identification

- Nom, prénom, adresse email, matricule
- Département, poste, salaire brut

### 2.3 Données de présence

- Horodatage de chaque pointage (arrivée, pause, départ)
- Type de pointage (biométrique ou manuel)
- Motif en cas de pointage manuel

### 2.4 Données d'absence

- Dates de début et fin des demandes d'absence
- Motif de la demande
- Statut de validation

---

## 3. Pourquoi collectons-nous ces données ?

| Finalité | Base légale |
|---|---|
| Gestion automatisée des présences | Intérêt légitime + consentement |
| Calcul de la paie mensuelle | Obligation légale (Code du travail) |
| Gestion des congés et absences | Exécution du contrat de travail |
| Sécurité des accès (authentification) | Exécution du contrat |
| Audit et logs système | Intérêt légitime (sécurité informatique) |

---

## 4. Qui a accès à vos données ?

| Rôle | Données accessibles |
|---|---|
| **Vous-même (Employé)** | Vos pointages, vos absences, votre salaire net |
| **Consultant** | Pointages et retards de tous les employés (lecture seule) |
| **Gestionnaire RH** | Gestion complète des employés, validation absences |
| **Administrateur** | Toutes les données + logs système |

Aucune donnée n'est transmise à des tiers extérieurs à l'ESP.

---

## 5. Combien de temps gardons-nous vos données ?

| Type de données | Durée |
|---|---|
| Embedding facial | Durée du contrat + 1 an |
| Pointages | 2 ans glissants |
| Données de paie | 5 ans (obligations légales) |
| Demandes d'absence | 2 ans |
| Compte utilisateur | Durée du contrat + 1 an |

---

## 6. Comment protégeons-nous vos données ?

- **Chiffrement** : communications en HTTPS, mots de passe hashés bcrypt
- **Contrôle d'accès** : chaque rôle n'accède qu'aux données nécessaires
- **Pas de stockage de photos** : conformité BNF-06
- **Journalisation** : toutes les actions sensibles sont tracées
- **Limitation des tentatives** : 3 essais max pour la reconnaissance faciale, 5 max pour la connexion

---

## 7. Vos droits

Conformément à la Loi n° 2008-12 du 25 janvier 2008 sur la Protection des Données à Caractère Personnel :

- **Droit d'accès** : demandez une copie de vos données
- **Droit de rectification** : signalez une erreur
- **Droit d'opposition** : vous pouvez refuser le traitement biométrique (pointage manuel disponible)
- **Droit à l'effacement** : après la fin de votre contrat

**Pour exercer vos droits** : contactez le DPD (Dr. Fatou Ngom) ou l'administrateur système.

Vous pouvez également saisir la **Commission des Données Personnelles (CDP)** du Sénégal : [www.cdp.sn](https://www.cdp.sn)

---

## 8. Cookies

FacePass AI utilise uniquement des cookies de session nécessaires au fonctionnement de l'application (authentification). Aucun cookie publicitaire ou de suivi tiers.
