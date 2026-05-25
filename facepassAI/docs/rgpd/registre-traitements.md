# Registre des Traitements de Données Personnelles

**Application** : FacePass AI  
**Responsable du traitement** : École Supérieure Polytechnique de Dakar (ESP)  
**Délégué à la Protection des Données (DPD)** : Dr. Fatou Ngom  
**Date de création** : 2026-05-25  
**Cadre légal** : Loi n° 2008-12 du 25 janvier 2008 sur la Protection des Données à Caractère Personnel (Sénégal) + conformité CDP

---

## Traitement 1 — Gestion des présences par reconnaissance faciale

| Champ | Valeur |
|---|---|
| **Finalité** | Gestion automatisée des présences des employés de l'ESP via reconnaissance faciale |
| **Base légale** | Intérêt légitime de l'employeur (gestion RH) + consentement explicite recueilli à l'enrôlement |
| **Catégories de données** | Données biométriques (embedding facial 128D), nom, prénom, matricule, horaires de présence |
| **Données biométriques ?** | Oui — traitement spécifique : l'image originale n'est JAMAIS stockée (conformité BNF-06). Seul l'embedding mathématique 128D est conservé. |
| **Personnes concernées** | Employés et consultants de l'ESP |
| **Destinataires** | Gestionnaires RH (accès restreint par rôle), Administrateurs système |
| **Durée de conservation** | Données de pointage : 2 ans glissants. Embedding facial : durée du contrat de travail + 1 an |
| **Transfert hors Sénégal** | Non |
| **Mesures de sécurité** | Chiffrement BDD, HTTPS, accès RBAC (spatie/laravel-permission), logs d'activité (spatie/laravel-activitylog), pas de stockage de photo faciale |

---

## Traitement 2 — Gestion des comptes utilisateurs et authentification

| Champ | Valeur |
|---|---|
| **Finalité** | Authentification sécurisée et gestion des droits d'accès |
| **Base légale** | Exécution du contrat de travail |
| **Catégories de données** | Email, nom, mot de passe (hashé bcrypt), rôle, statut du compte |
| **Données sensibles ?** | Non (mot de passe hashé, non réversible) |
| **Personnes concernées** | Tous les utilisateurs de l'application |
| **Destinataires** | Administrateurs système uniquement |
| **Durée de conservation** | Durée du contrat + 1 an |
| **Transfert hors Sénégal** | Non |
| **Mesures de sécurité** | Bcrypt (rounds=12), throttling (5 tentatives/min), déconnexion auto comptes désactivés |

---

## Traitement 3 — Calcul de paie mensuelle

| Champ | Valeur |
|---|---|
| **Finalité** | Calcul automatisé du salaire net mensuel basé sur les présences |
| **Base légale** | Obligation légale (Code du travail sénégalais) |
| **Catégories de données** | Salaire brut, déductions (retards, absences), salaire net calculé |
| **Données sensibles ?** | Oui — données financières personnelles |
| **Personnes concernées** | Employés |
| **Destinataires** | L'employé concerné, gestionnaires RH, administrateurs |
| **Durée de conservation** | 5 ans (obligations légales comptables) |
| **Transfert hors Sénégal** | Non |
| **Mesures de sécurité** | Accès restreint par rôle, vue « Mon Salaire » isolée par employé |

---

## Traitement 4 — Gestion des demandes d'absence

| Champ | Valeur |
|---|---|
| **Finalité** | Traitement administratif des congés et absences |
| **Base légale** | Exécution du contrat de travail |
| **Catégories de données** | Dates d'absence, motif, statut de validation |
| **Données sensibles ?** | Potentiellement (motif médical) |
| **Personnes concernées** | Employés |
| **Destinataires** | Gestionnaires RH, administrateurs |
| **Durée de conservation** | 2 ans |
| **Transfert hors Sénégal** | Non |
| **Mesures de sécurité** | Accès RBAC, notifications email chiffrées |

---

## Droits des personnes concernées

En vertu de la Loi n° 2008-12 (art. 24-30), tout employé peut exercer :

- **Droit d'accès** : consulter ses données via la vue « Mon Profil »
- **Droit de rectification** : signaler une erreur à l'administrateur
- **Droit d'opposition** : s'opposer au traitement biométrique (alternative : pointage manuel)
- **Droit à l'effacement** : demande auprès du DPD après fin de contrat

**Contact DPD** : Dr. Fatou Ngom — ESP Dakar
