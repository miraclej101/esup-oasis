# Rôle médecin, avis ESE et messagerie

Ce guide décrit les droits du rôle **Médecin**, la configuration des questions et le traitement des dépôts de pièces. Dans l'interface, le sigle du service de santé dépend de la [configuration de l'établissement](../frontend/configuration.md).

## Attribuer le rôle Médecin

Dans **Administration → Référentiels → Utilisateurs**, un administrateur peut attribuer ou retirer le rôle **Médecin** (`ROLE_MEDECIN`). Ce rôle donne accès aux dossiers des bénéficiaires et des demandeurs concernés, ainsi qu'aux fonctions décrites ci-dessous.

## Droits sur les avis ESE

| Action | Gestionnaire ou administrateur | Médecin disposant de l'accès au dossier |
| --- | --- | --- |
| Consulter un avis | Oui, quel que soit l'auteur | Oui, quel que soit l'auteur |
| Créer un avis | Oui | Oui |
| Modifier un avis dont l'auteur est inconnu | Oui | Réservé au rôle Gestionnaire |
| Modifier un avis dont l'auteur est connu | Oui | Oui, si le médecin en est l'auteur |
| Supprimer un avis | Oui, sous réserve des contrôles existants | Réservé au rôle Gestionnaire |

L'application enregistre l'auteur à la création d'un avis. Lorsqu'un avis existant est sans auteur, les gestionnaires et administrateurs assurent sa gestion et le champ auteur reste vide. Un médecin autorisé à accéder au dossier peut consulter cet avis et créer un nouvel avis à son nom. Les contrôles existants, notamment les verrouillages liés à une décision, continuent de s'appliquer.

## Consulter les dossiers

Un médecin sans droits de gestionnaire peut consulter l'identité, les profils, les aménagements, les documents et les demandes du bénéficiaire, ainsi que l'historique des demandes. La synthèse des aménagements de la décision est accessible. L'édition et le téléchargement de la décision restent soumis aux droits de gestionnaire. L'onglet **Synthèses d'entretiens** est réservé aux utilisateurs qui disposent des droits nécessaires.

La recherche du menu principal permet aux médecins de retrouver les demandeurs et les bénéficiaires et d'ouvrir leur dossier. Les résultats de recherche des médecins excluent les intervenants.

## Configurer une question de demande

Les deux réglages suivants sont désactivés par défaut pour chaque question.

| Réglage | Effet |
| --- | --- |
| `modifiableParMedecin` | Autorise le dépôt ou la modification d'une pièce par un médecin pour une question de type fichier. |
| `receptionAutomatiqueApresDepotMedecin` | Avec le premier réglage activé sur une question de type fichier, déclenche la réception automatique d'une demande admissible lorsqu'un médecin ajoute une nouvelle pièce. |

Un administrateur peut modifier ces réglages via l'[API](api.md). Remplacer `{id}` par l'identifiant de la question à configurer.

```http
PATCH /questions/{id}
Content-Type: application/merge-patch+json

{
  "modifiableParMedecin": true,
  "receptionAutomatiqueApresDepotMedecin": true
}
```

Si la demande est **En cours** ou **Incomplète**, le dépôt déclenche le passage à **Réceptionnée**. La réception réutilise le traitement existant de la demande, notamment l'enregistrement de la date de dépôt. Pour permettre la modification sans déclencher cette transition ni le courriel de dépôt du questionnaire, activer uniquement `modifiableParMedecin`.

## Déposer une pièce dans une demande

Le médecin sans droits de gestionnaire ouvre le dossier de la demande, sélectionne l'onglet **Pièces justificatives**, puis clique sur **Modifier les pièces justificatives**. Lorsque l'état de la demande permet sa modification, les champs de type fichier configurés avec `modifiableParMedecin` proposent une zone de dépôt.

Les gestionnaires, y compris les comptes qui cumulent les rôles Médecin et Gestionnaire, consultent les pièces dans cet onglet. Pour les modifier, ils ouvrent l'étape concernée et cliquent sur **Éditer le questionnaire**.

Le dépôt d'un avis ESE dans le dossier du bénéficiaire s'effectue depuis la rubrique des avis du bénéficiaire.

## Échanger dans le dossier

L'onglet **Messages** permet aux gestionnaires, administrateurs et médecins autorisés d'échanger des messages internes. L'onglet du dossier bénéficiaire affiche les messages généraux. L'onglet d'une demande affiche les messages rattachés à cette demande.

Un message peut avoir plusieurs destinataires. L'état de lecture est enregistré pour chacun. Le compteur affiche les messages non lus par le compte connecté. Les actions de lecture peuvent s'appliquer à un message ou à une sélection. Un médecin qui n'a pas également le rôle de gestionnaire voit les conversations auxquelles il participe en tant qu'expéditeur ou destinataire.

## Courriels envoyés après un dépôt

| Dépôt réalisé par un médecin | Résultat |
| --- | --- |
| Ajout ou remplacement de la pièce d'un avis ESE dans le dossier du bénéficiaire | Un courriel contenant la pièce jointe est envoyé à l'étudiant. Un message interne informe les gestionnaires des profils bénéficiaires actifs ou, à défaut, un administrateur non technique disponible. |
| Ajout d'une pièce à une question configurée, avec passage de la demande à **Réceptionnée** | Le courriel de confirmation de réception contient les nouvelles pièces. |
| Ajout d'une pièce à une question configurée, sans changement d'état de la demande | Un courriel de dépôt contenant les nouvelles pièces est envoyé à l'étudiant. |

Le courriel avec pièce jointe est activé dans ces parcours. La pièce est envoyée uniquement à l'étudiant et le message interne d'information ne contient pas la pièce. Une modification de commentaire, un fichier inchangé ou un retrait seul ne déclenche pas de courriel de dépôt. Si l'étudiant n'a pas d'adresse électronique, l'avis ou la réponse reste enregistré. L'envoi utilise le [traitement asynchrone](traitements_asynchrones.md) et vérifie que les pièces sont toujours rattachées à l'avis ou à la réponse avant de les joindre.

L'objet du courriel d'avis utilise `ESE` par défaut. Pour utiliser un autre sigle, définir la valeur de `REACT_APP_ESPACE_SANTE_ABV` dans l'environnement du service qui traite la file d'attente.
