# Checklist de Conformité CDP Sénégal — FacePass AI

**Cadre** : Loi n° 2008-12 du 25 janvier 2008 + délibérations CDP  
**Date** : 2026-05-25

---

## A. Formalités préalables

| # | Exigence | Statut | Justification |
|---|---|---|---|
| A1 | Déclaration du traitement biométrique à la CDP | ⚠️ À FAIRE | Les traitements biométriques nécessitent une déclaration préalable (art. 70 loi 2008-12) |
| A2 | Obtention d'autorisation pour les données biométriques | ⚠️ À FAIRE | Données sensibles = autorisation CDP obligatoire |
| A3 | Désignation d'un DPD interne | ✅ FAIT | Dr. Fatou Ngom désignée |
| A4 | Registre des traitements tenu à jour | ✅ FAIT | `docs/rgpd/registre-traitements.md` |

---

## B. Principes fondamentaux

| # | Principe | Statut | Justification |
|---|---|---|---|
| B1 | Finalité déterminée, explicite et légitime | ✅ CONFORME | Gestion des présences uniquement |
| B2 | Proportionnalité des données collectées | ✅ CONFORME | Seul l'embedding 128D est stocké (pas la photo) |
| B3 | Durée de conservation définie | ✅ CONFORME | Voir registre des traitements |
| B4 | Sécurité et confidentialité | ✅ CONFORME | HTTPS, bcrypt, RBAC, logs, pas de stockage photo |
| B5 | Pas de transfert hors Sénégal sans garanties | ✅ CONFORME | Déploiement local ESP uniquement |

---

## C. Information et consentement

| # | Exigence | Statut | Justification |
|---|---|---|---|
| C1 | Information des employés avant enrôlement | ⚠️ À FAIRE | Créer un formulaire de consentement signé |
| C2 | Consentement explicite pour les données biométriques | ⚠️ À FAIRE | Formulaire à faire signer avant l'enrôlement |
| C3 | Politique de confidentialité accessible | ✅ FAIT | `docs/rgpd/politique-confidentialite.md` |
| C4 | Droit d'opposition effectif (alternative manuelle) | ✅ CONFORME | Pointage manuel disponible comme alternative |
| C5 | Droit d'accès aux données personnelles | ✅ CONFORME | Vue « Mon Profil » + « Mes Pointages » + « Mon Salaire » |

---

## D. Sécurité technique

| # | Mesure | Statut | Détail |
|---|---|---|---|
| D1 | Pas de stockage de photo biométrique | ✅ CONFORME | BNF-06 : embedding uniquement |
| D2 | Chiffrement des communications (HTTPS) | ⚠️ Sprint 8 | À déployer avec mkcert |
| D3 | Contrôle d'accès par rôle | ✅ CONFORME | spatie/laravel-permission, 4 rôles hiérarchiques |
| D4 | Journalisation des accès | ✅ CONFORME | spatie/laravel-activitylog |
| D5 | Hashage irréversible des mots de passe | ✅ CONFORME | bcrypt, 12 rounds |
| D6 | Limitation des tentatives d'authentification | ✅ CONFORME | 5 tentatives/min login, 3 tentatives kiosque |
| D7 | Sauvegardes régulières | ⚠️ À PLANIFIER | Procédure de backup à formaliser |

---

## E. Actions à réaliser avant mise en production

1. **Déclaration CDP** : déposer le dossier de déclaration/autorisation pour le traitement biométrique
2. **Formulaire de consentement** : créer et faire signer un formulaire d'information et consentement à chaque employé enrôlé
3. **HTTPS** : activer le certificat SSL (Sprint 8)
4. **Procédure de backup** : documenter et planifier les sauvegardes BDD
5. **Test de suppression** : vérifier que la suppression d'un compte efface bien l'embedding facial
