# Prompt Copilot — Modules cliniques (Consultation, Laboratoire, Imagerie, Soins, Hospitalisation)


## 0. Contexte

Schéma de référence déjà en place (ne pas le modifier sauf mention explicite ci-dessous) :

- `order_items` reste l'ancre pivot de tout le flux clinique (`workflow_status`, `performed_by`,
  `performed_at`, `cancelled_at`).
- `consultations` (+ `consultation_constantes`, `consultation_medical_infos`) — dossier de
  consultation médicale, 1:1 avec un `order_item`.
- `constantes` + `constante_ranges` — catalogue de constantes vitales avec normes de référence
  par sexe/âge/période.
- `medical_infos` — catalogue générique d'informations médicales structurées (antécédents,
  allergies, etc.), typées (`text`, `long_text`, `number`, `boolean`, `date`, `select`,
  `multi_select`).
- `laboratory_specimens` (+ `laboratory_specimen_items`) — prélèvements, potentiellement
  partagés entre plusieurs `order_items` d'une même visite (ex. un seul tube de sang pour
  plusieurs analyses).
- `laboratory_results` (+ `laboratory_result_items`) — résultats d'analyses, 1:1 avec un
  `order_item`, validés par un biologiste.
- `imaging_reports` — compte-rendu d'imagerie, 1:1 avec un `order_item`.
- `care_executions` — module générique pour les actes de soins ne rentrant dans aucune autre
  catégorie (pansement, injection, petit acte, etc.), 1:1 avec un `order_item`, avec son propre
  statut (`planned`, `started`, `completed`, `cancelled`).
- `hospitalizations` — séjour d'hospitalisation, rattaché à une visite et optionnellement à
  l'`order_item` qui l'a déclenché.

Objectif : que la création d'un `order_item` déclenche **automatiquement** le bon module clinique
selon le type de prestation, que chaque module ait sa propre file d'attente/écran de travail
adaptée à son métier réel (pas un copier-coller artificiel entre labo et consultation, qui n'ont
pas le même flux), et que **tout soit aligné** backend (services, controllers, requests) et
frontend (types, services, composables, vues) sur cette même logique.

Niveau d'exigence : **simple à utiliser pour le personnel soignant, mais rigoureux dans le
modèle de données et la gestion des statuts** — inspire-toi du fonctionnement réel des modules
LIS (laboratoire), RIS (imagerie) et EMR (dossier de consultation) des grands éditeurs
hospitaliers, sans sur-ingénierie inutile.

---

## 1. Principe d'architecture général

### 1.1 Une seule source de vérité par entité de statut
Ne jamais dupliquer un statut à deux endroits sans règle explicite de synchronisation. Répartition
attendue :

| Entité | Porteuse du statut | Remarque |
|---|---|---|
| `order_items` | `workflow_status` | Vue d'ensemble du cycle de vie de la demande, **toujours** mise à jour en miroir des modules ci-dessous. |
| `laboratory_specimens` | `status` propre | Légitime : un prélèvement a un cycle de vie physique indépendant (peut couvrir plusieurs `order_items`, peut être rejeté et refait). |
| `care_executions` | `status` propre | Déjà présent dans le schéma, à utiliser tel quel. |
| `consultations` | **aucun statut propre** | La complétude est déclarée par une action explicite ("Terminer la consultation"), jamais déduite de la présence de champs remplis. |
| `imaging_reports` | **aucun statut propre** | Idem : complétude déclarée par l'action "Valider le compte-rendu" (`validated_by`/`validated_at`). |
| `laboratory_results` | **aucun statut propre** | Idem : `validated_by`/`validated_at` = résultat validé. |
| `hospitalizations` | `status` propre | Cycle de vie du séjour, indépendant du cycle de vie de l'`order_item` qui l'a déclenché. |

Chaque fois qu'une action métier fait passer un module "à l'étape suivante", elle doit, **dans la
même transaction**, répercuter l'état sur `order_items.workflow_status`. Ne jamais laisser le
frontend faire cette synchronisation lui-même en appelant deux endpoints séparés.

### 1.2 Déclenchement à la création de l'`order_item`
Ajouter une colonne `module_type` sur `prestations` (migration à créer) :
```php
$table->enum('module_type', [
    'consultation', 'laboratory', 'imaging', 'care', 'hospitalization', 'none'
])->default('none')->after(/* colonne pertinente */);
```
`'none'` couvre les prestations purement administratives/facturables sans exécution clinique
(ex. frais de dossier).

Réutiliser le mécanisme de gating déjà prévu pour `requires_prepayment` : un `order_item` ne
devient éligible à l'exécution clinique (`workflow_status = ready`) que si le prépaiement requis
est réglé (ou non requis). C'est **au moment de cette transition vers `ready`**, pas à la
création brute de l'`order_item`, qu'il faut déclencher le module clinique. Utiliser un event
Laravel `OrderItemReadyForExecution` + listener `RouteOrderItemToClinicalModule`, qui dispatch
vers le bon handler selon `prestation.module_type` :

```php
interface ClinicalModuleHandler {
    public function initiate(OrderItem $item): void;
}
```
Avec `ConsultationModuleHandler`, `ImagingModuleHandler`, `CareModuleHandler`,
`HospitalizationModuleHandler` qui créent immédiatement la ligne correspondante (`consultations`,
`imaging_reports`, `care_executions`, `hospitalizations`).

**Cas particulier du laboratoire — ne pas généraliser ce module comme les autres :**
`LaboratoryModuleHandler::initiate()` **ne crée rien**. Un `order_item` de type `laboratory` en
statut `ready` apparaît directement dans la file "prélèvements à faire" (cf. §3.2) — le
`laboratory_result` n'est créé qu'au moment de la saisie effective des résultats, jamais avant.
Raison : `laboratory_results.order_item_id` est **unique**, donc créer une ligne vide par avance
empêcherait de gérer proprement un rejet de prélèvement suivi d'un nouveau prélèvement (qui, lui,
n'a pas cette contrainte d'unicité sur `laboratory_specimen_items`, un `order_item` peut être
rattaché à plusieurs `laboratory_specimens` successifs en cas de rejet/refait).

### 1.3 Annulation
Si un `order_item` est annulé (`cancelled_at` renseigné), répercuter en cascade sur le module
associé s'il existe déjà (`consultations` n'a rien à annuler en soi puisqu'elle n'a pas de statut
propre — mais `care_executions.status`, `laboratory_specimens.status` doivent passer à
`cancelled`, et `hospitalizations.status` ne doit **pas** être annulé automatiquement si le
patient est déjà admis physiquement — lever une alerte métier explicite dans ce cas plutôt qu'une
annulation silencieuse).

---

## 2. Backend — détail par module

### 2.1 Consultation
`ConsultationService` :
- `startConsultation(OrderItem $item, User $doctor): Consultation` — appelé au "claim" depuis la
  file d'attente. Renseigne `doctor_id`, passe `order_items.workflow_status = in_progress`,
  `performed_by = $doctor->id`.
- `saveDraft(Consultation $consultation, array $data): Consultation` — sauvegarde partielle
  (motif, antécédents, examen clinique, diagnostic, conduite à tenir) sans changer le statut —
  permet de sauvegarder en cours de consultation sans forcer la complétion.
- `recordConstante(Consultation $consultation, int $constanteId, string $value, ?string $comment): ConsultationConstante`
  — enregistre une valeur de constante. Doit résoudre la plage de référence applicable
  (`ConstanteRangeResolver`, voir §2.1.1) pour déterminer si la valeur est hors norme, et
  retourner cette information au frontend pour affichage visuel (pas besoin de stocker un
  booléen "abnormal" en base ici puisque `constante_ranges` n'a pas cette colonne — le calcul se
  fait à la volée à l'affichage/saisie, contrairement à `laboratory_result_items.is_abnormal` qui
  lui est bien stocké).
- `recordMedicalInfo(Consultation $consultation, int $medicalInfoId, $value, ?string $comment): ConsultationMedicalInfo`
  — valide `$value` selon `medical_infos.type` (ex. refuser une valeur non booléenne pour un
  champ `boolean`, valider les options pour `select`/`multi_select` contre `medical_infos.options`).
- `complete(Consultation $consultation): Consultation` — action explicite "Terminer la
  consultation". Exige au minimum `diagnosis` renseigné (règle métier à confirmer avec moi si
  d'autres champs doivent être obligatoires). Passe `order_items.workflow_status = completed`,
  `performed_at = now()`.

#### 2.1.1 `ConstanteRangeResolver` (nouveau, petit service dédié)
`resolve(Constante $constante, Patient $patient, ?Carbon $at = null): ?ConstanteRange` — calcule
l'âge du patient en jours à la date de la consultation, résout le `gender` du patient, et
sélectionne la ligne de `constante_ranges` correspondante (`min_age_days`/`max_age_days`,
`gender` en `both` ou correspondant). Le champ `period` (`postnatal`/`fetal`) : **par défaut,
toujours résoudre en `postnatal`** — ne pas tenter de détecter automatiquement un contexte de
grossesse/suivi fœtal sans champ explicite pour ça dans le dossier patient actuel. Si un jour un
suivi prénatal est ajouté au dossier, ce sera un paramètre explicite passé au resolver, pas une
déduction automatique.

### 2.2 Laboratoire
`LaboratorySpecimenService` :
- `collect(array $orderItemIds, User $technician, array $data): LaboratorySpecimen` — regroupe
  un ou plusieurs `order_items` de type `laboratory`, en attente (`ready`, non déjà rattachés à
  un spécimen actif), en un seul prélèvement. Crée `laboratory_specimens` (`status = collected`,
  `collected_by`, `collected_at`) + les lignes `laboratory_specimen_items`. Passe les
  `order_items` concernés en `workflow_status = in_progress`.
- `updateStatus(LaboratorySpecimen $specimen, string $status): LaboratorySpecimen` — transitions
  `collected → received → in_analysis → completed`, ou `→ rejected`/`→ cancelled`. Si `rejected` :
  repasser les `order_items` liés en `workflow_status = ready` (ils redeviennent visibles dans la
  file "prélèvements à faire" pour un nouveau prélèvement), avec une note obligatoire sur le motif
  de rejet (champ `notes` déjà présent sur `laboratory_specimens`).

`LaboratoryResultService` :
- `recordResult(OrderItem $item, array $items, ?string $conclusion): LaboratoryResult` — crée
  `laboratory_results` (une seule fois, contrainte unique sur `order_item_id`) + les
  `laboratory_result_items` (`analyte_name`, `value`, `unit`, `normal_range`, `is_abnormal`,
  `comment`). Ne change **pas** `order_items.workflow_status` à ce stade — un résultat saisi n'est
  pas encore un résultat validé.
- `validate(LaboratoryResult $result, User $biologist): LaboratoryResult` — action distincte,
  réservée à un rôle biologiste (à vérifier/poser comme permission dédiée), renseigne
  `validated_by`/`validated_at`, et **c'est cette action** qui passe
  `order_items.workflow_status = completed`, `performed_at = validated_at`. Séparer saisie et
  validation est une exigence de sécurité classique en biologie médicale (double contrôle), à
  garder même si l'UI reste simple.

### 2.3 Imagerie
`ImagingReportService` :
- `startExam(OrderItem $item, User $technician): ImagingReport` — claim, passe l'`order_item` en
  `in_progress`.
- `attachFiles(ImagingReport $report, array $files): ImagingReport` — alimente `attachments`
  (JSON — stocker chemin/nom/type de chaque fichier, pas les binaires en JSON).
- `saveReport(ImagingReport $report, string $reportText): ImagingReport` — sauvegarde du
  compte-rendu, statut inchangé.
- `validate(ImagingReport $report, User $radiologist): ImagingReport` — `validated_by`/
  `validated_at`, passe `order_items.workflow_status = completed`.

### 2.4 Soins (`care_executions`)
`CareExecutionService` — le plus simple, `care_executions.status` fait foi :
- `claim(OrderItem $item, User $provider): CareExecution` → `status = started` (le schéma n'a
  pas de statut "claimed" séparé de "started" contrairement à ce que j'avais proposé dans le
  prompt précédent — s'aligner sur l'enum réel `planned/started/completed/cancelled`), renseigne
  `provider_id`, `started_at`. Répercute `order_items.workflow_status = in_progress`.
- `complete(CareExecution $execution, ?string $details): CareExecution` → `status = completed`,
  `completed_at`. Répercute `order_items.workflow_status = completed`.

### 2.5 Hospitalisation
Module à part, pas un "claim d'attente" mais un tableau de lits :
`HospitalizationService` :
- `admit(OrderItem $item, array $data): Hospitalization` — déclenché automatiquement par le
  handler générique à la création de l'`order_item` de type `hospitalization` (chambre/lit
  peuvent être assignés immédiatement si connus, sinon laissés `null` et complétés depuis le
  tableau des lits).
- `assignBed(Hospitalization $hospitalization, string $room, string $bed): Hospitalization`
- `discharge(Hospitalization $hospitalization, ?string $notes): Hospitalization` — `status =
  discharged`, `discharged_at`, et complète l'`order_item` lié s'il existe.

Périmètre volontairement limité pour cette itération (pas de gestion de transfert de chambre, pas
de suivi jour par jour) — à enrichir plus tard si besoin.

---

## 3. Backend — files d'attente / tableaux de travail

Un seul `Controller` par module (`ConsultationController`, `LaboratoryController`,
`ImagingController`, `CareExecutionController`, `HospitalizationController`), avec des
`FormRequest` dédiées par action (ex. `RecordLaboratoryResultRequest`,
`CompleteConsultationRequest`) — pas de validation inline dans les contrôleurs.

### 3.1 File Consultation / Imagerie / Soins
Même forme de requête pour ces trois modules (c'est le seul endroit où la mutualisation a du
sens, parce que le flux est réellement identique : claim → travail → terminer) :
`GET /units/{unit}/queue?module=consultation|imaging|care` → liste des `order_items` en
`workflow_status = ready`, du type demandé, rattachés à l'unité, triés **priorité `urgent`
d'abord, puis FIFO par `created_at`** à l'intérieur de chaque priorité (à confirmer si ça ne
correspond pas à l'usage réel).

### 3.2 File Laboratoire — deux tableaux distincts
- `GET /units/{unit}/laboratory/pending-specimens` — `order_items` de type `laboratory`, `ready`,
  non rattachés à un spécimen actif (non `rejected`/`cancelled`). Regroupés par visite pour
  faciliter le prélèvement groupé.
- `GET /units/{unit}/laboratory/pending-results` — `laboratory_specimens` en statut `received` ou
  `in_analysis`, avec leurs `order_items` associés n'ayant pas encore de `laboratory_result`.
- `GET /units/{unit}/laboratory/pending-validation` — `laboratory_results` non validés
  (`validated_at IS NULL`), réservé au rôle biologiste.

### 3.3 Accès par unité
Toutes les files respectent la même règle déjà posée dans le module facturation : accès restreint
aux utilisateurs rattachés à l'unité (policy), sauf rôle admin.

---

## 4. Frontend — Types

Un fichier de types par module, cohérent avec les conventions déjà en place (`OrderItem`,
`Visits`, `BillingRecord`) :
- `types/consultation.ts` : `Consultation`, `ConsultationConstante`, `ConsultationMedicalInfo`,
  `Constante`, `ConstanteRange`, `MedicalInfo`.
- `types/laboratory.ts` : `LaboratorySpecimen`, `LaboratorySpecimenItem`, `LaboratoryResult`,
  `LaboratoryResultItem`.
- `types/imaging.ts` : `ImagingReport`.
- `types/care.ts` : `CareExecution`.
- `types/hospitalization.ts` : `Hospitalization`.

Chaque type de "file d'attente" doit exposer un DTO léger commun réutilisable par le composant de
liste partagé (§6) :
```ts
interface QueueEntry {
  order_item_id: number
  visit_id: number
  patient_name: string
  patient_initials: string
  prestation_name: string
  priority: 'routine' | 'urgent'
  waiting_since: string // ISO
}
```

---

## 5. Frontend — Services (classes statiques, même convention que `BillingService`)

- `ConsultationService` : `getQueue(unitId)`, `getById(id)`, `start(orderItemId)`,
  `saveDraft(id, data)`, `recordConstante(id, payload)`, `recordMedicalInfo(id, payload)`,
  `complete(id)`.
- `LaboratoryService` : `getPendingSpecimens(unitId)`, `collectSpecimen(payload)`,
  `updateSpecimenStatus(id, status, notes?)`, `getPendingResults(unitId)`,
  `recordResult(orderItemId, payload)`, `getPendingValidations(unitId)`, `validateResult(id)`.
- `ImagingService` : `getQueue(unitId)`, `start(orderItemId)`, `attachFiles(id, files)`,
  `saveReport(id, text)`, `validate(id)`.
- `CareExecutionService` : `getQueue(unitId)`, `claim(orderItemId)`, `complete(id, details?)`.
- `HospitalizationService` : `getBoard()`, `assignBed(id, room, bed)`, `discharge(id, notes?)`.
- `ClinicalCatalogService` (nouveau, transverse) : `searchConstantes(query)`,
  `searchMedicalInfos(query, group?)` — pattern de recherche avec `AbortController` déjà en place
  côté `PatientForm`/prestations, à reproduire ici à l'identique pour rester cohérent.

---

## 6. Frontend — Composables

- `useConsultationQueue(unitId)`, `useImagingQueue(unitId)`, `useCareQueue(unitId)` — même
  structure interne, polling léger (15–20s), retour `{ entries, loading, refresh, claim }`.
- `useLaboratorySpecimenQueue(unitId)`, `useLaboratoryResultQueue(unitId)`,
  `useLaboratoryValidationQueue(unitId)`.
- `useHospitalizationBoard()`.
- `useConstantes()` / `useMedicalInfos()` — recherche catalogue, isolée par `AbortController`
  comme `usePrestationUnits`.

Pour éviter la duplication à trois endroits (consultation/imagerie/soins), créer un composable
factorisé `useExecutionQueue(unitId, moduleType)` générique utilisé par les trois wrappers
ci-dessus, puisque leur logique est réellement identique (contrairement au labo, volontairement
laissé à part).

---

## 7. Frontend — Vues

### 7.1 Composant partagé `ExecutionQueueList.vue`
Liste réutilisable (patient, prestation, badge priorité, temps d'attente en direct, bouton
"Prendre en charge") consommée par `ConsultationQueue.vue`, `ImagingQueue.vue`, `CareQueue.vue`
avec juste une prop `moduleType` et un `@claim` qui redirige vers l'écran de travail adapté. Ne
pas dupliquer ce composant trois fois.

### 7.2 Écrans de travail
- `ConsultationExecute.vue` : motif de consultation, section constantes (recherche + saisie
  dynamique + alerte visuelle si valeur hors des bornes de `ConstanteRangeResolver`), section
  informations médicales (rendu dynamique selon `medical_infos.type` : champ texte, nombre, case
  à cocher, date, select simple/multiple selon `options`), examen clinique, diagnostic, conduite
  à tenir, bouton "Terminer la consultation" (désactivé tant que le diagnostic n'est pas rempli).
- `LaboratorySpecimenCollection.vue` : sélection multi-`order_items` d'une visite → un seul
  prélèvement.
- `LaboratorySpecimenTracking.vue` : mise à jour du statut du prélèvement (reçu/en analyse/
  terminé/rejeté).
- `LaboratoryResultEntry.vue` : saisie des `laboratory_result_items` (tableau éditable
  analyte/valeur/unité/norme), flag visuel rouge sur les valeurs hors norme.
- `LaboratoryResultValidation.vue` : écran de validation biologiste (lecture seule des résultats
  + conclusion + bouton "Valider").
- `ImagingReportEditor.vue` : upload de pièces jointes, zone de compte-rendu, bouton "Valider le
  compte-rendu".
- `CareExecutionPanel.vue` : le plus simple — zone `details` texte libre, boutons
  "Démarrer"/"Terminer".
- `HospitalizationBoard.vue` : tableau des lits occupés, filtrable par unité/chambre, actions
  "Assigner un lit" et "Sortie".

### 7.3 Sur `Admission.vue`
Ajouter, en plus du statut déjà affiché, un lien contextuel vers le module clinique concerné
quand il existe déjà (ex. "Voir la consultation" si `consultations` existe pour cet
`order_item`), pour la traçabilité côté personnel administratif — sans dupliquer l'écran de
travail clinique dans cette page.

---

## 8. UX — principes de simplicité

- Un seul geste pour "prendre en charge" un patient, partout, avec le même vocabulaire et le
  même style de bouton d'un module à l'autre.
- Codage couleur cohérent pour "valeur/résultat anormal" (rouge/ambre) réutilisé à l'identique
  entre les constantes de consultation et les résultats de laboratoire — un soignant qui connaît
  un module doit reconnaître l'autre instantanément.
- Aucun écran ne doit demander à l'utilisateur de deviner où en est un dossier : le statut
  affiché doit toujours venir de `order_items.workflow_status` (source de vérité unique côté
  affichage), jamais recalculé indépendamment dans chaque vue.
- Formulaires longs (consultation) : sauvegarde automatique/discrète en brouillon
  (`saveDraft`) pour ne jamais perdre la saisie en cas de fermeture accidentelle de l'onglet.

---

## 9. Contraintes de compatibilité

- Ne modifie aucune table existante autrement que par l'ajout ciblé et documenté ci-dessus
  (`prestations.module_type`).
- Respecte l'attachement unité/utilisateur déjà en place pour les permissions, aucun nouveau
  système parallèle.
- Le module Facturation (déjà traité dans un prompt séparé) reste indépendant :
  `billing_status` et `workflow_status` continuent d'évoluer chacun selon leur propre logique,
  reliés uniquement par la règle de prépaiement déjà posée.

---

## 10. Livrables attendus

1. Migration `prestations.module_type` (+ valeurs à renseigner sur les prestations existantes —
   proposer un mapping par défaut basé sur le nom/catégorie actuelle des prestations, à valider
   avec moi avant application en production).
2. Events/listeners : `OrderItemReadyForExecution`, `RouteOrderItemToClinicalModule`, cascade
   d'annulation.
3. Services : `ConsultationService`, `ConstanteRangeResolver`, `LaboratorySpecimenService`,
   `LaboratoryResultService`, `ImagingReportService`, `CareExecutionService`,
   `HospitalizationService`.
4. Controllers + FormRequests correspondants, policies d'accès par unité.
5. Endpoints de files listés en §3.
6. Frontend : types, services, composables et vues listés en §4 à §7, avec le composant partagé
   `ExecutionQueueList.vue` et le composable factorisé `useExecutionQueue`.
7. Tests couvrant a minima : non-création prématurée de `laboratory_result`, transition de
   validation labo/imagerie qui complète bien l'`order_item`, rejet de prélèvement qui repasse
   l'`order_item` en `ready`, alerte hors-norme des constantes basée sur `ConstanteRangeResolver`.