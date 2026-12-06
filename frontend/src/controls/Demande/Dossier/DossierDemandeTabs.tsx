/*
 * Copyright (c) 2024. Esup - Université de Bordeaux
 *
 * This file is part of the Esup-Oasis project (https://github.com/EsupPortail/esup-oasis).
 * For full copyright and license information please view the LICENSE file distributed with the source code.
 *
 * @author Julien Lemonnier <julien.lemonnier@u-bordeaux.fr>
 */

import { IDemande, ITypeDemande } from "@api";
import { Button, Form, FormInstance, Tabs, TabsProps } from "antd";
import { RefsTourDemande } from "@routes/gestionnaire/demandeurs/Demande";
import React from "react";
import { useAuth } from "@/auth/AuthProvider";
import { TabMessages } from "@controls/TabsContent/TabMessages";
import MessagesBadge from "@controls/Badge/MessagesBadge";
import { FONCTIONNALITES, useQuestionnaire } from "@context/demande/QuestionnaireProvider";
import { TabIdentite } from "@controls/TabsContent/TabIdentite";
import {
  CloseOutlined,
  EditOutlined,
  FileOutlined,
  FileTextOutlined,
  HistoryOutlined,
  UserOutlined,
} from "@ant-design/icons";
import { EtapeDemande } from "@controls/Questionnaire/EtapeDemande";
import { DossierDemandeTabPiecesJustificatives } from "@controls/Demande/Dossier/DossierDemandeTabPiecesJustificatives";
import { DossierDemandeTabHistorique } from "@controls/Demande/Dossier/DossierDemandeTabHistorique";

export function DossierDemandeTabs(props: {
  demande: IDemande;
  typeDemande: ITypeDemande;
  form?: FormInstance<ITypeDemande>;
  refs?: RefsTourDemande;
}): React.ReactElement {
  const { user } = useAuth();
  const { questUtils, mode, setMode, etatDemande } = useQuestionnaire();
  const medecinSansGestionnaire = user?.isMedecin && !user.isGestionnaire;
  const peutEditerQuestionnaire =
    !medecinSansGestionnaire &&
    questUtils?.isGrantedQuestionnaire(FONCTIONNALITES.DECLARER_RECEPTIONNEE) &&
    etatDemande?.gestionnairePeutModifier;
  const tabsItems: TabsProps["items"] = [
    {
      key: "identite",
      label: "Identité",
      children: (
        <TabIdentite
          utilisateurId={props.demande.demandeur?.["@id"] as string}
          demandeId={props.demande["@id"]}
        />
      ),
      icon: <UserOutlined />,
    },
    ...(props.typeDemande?.etapes || [])
      // on retire la 1ère étape d'intro + la dernière étape qui est la page de confirmation
      .slice(1, (props.typeDemande?.etapes || []).length - 1)
      .map((e, index) => ({
        key: e["@id"] as string,
        label: e.libelle,
        icon: <FileOutlined aria-hidden />,
        destroyOnHidden: medecinSansGestionnaire,
        children: (
          <Form<ITypeDemande>
            className="type-demande"
            form={props.form}
            layout="vertical"
            initialValues={questUtils?.getFormInitialValues()}
            disabled={mode === "preview" || medecinSansGestionnaire}
          >
            {peutEditerQuestionnaire && (
              <Button
                type={mode === "saisie" ? undefined : "primary"}
                icon={
                  mode === "saisie" ? <CloseOutlined aria-hidden /> : <EditOutlined aria-hidden />
                }
                className="float-right"
                disabled={false}
                onClick={() => setMode(mode === "saisie" ? "preview" : "saisie")}
              >
                {mode === "saisie" ? "Quitter l'édition" : "Éditer le questionnaire"}
              </Button>
            )}
            {/* +1 pour le décallage dû au retrait de l'étape initiale */}
            <EtapeDemande etapeIndex={index + 1} />
          </Form>
        ),
      })),
    {
      key: "pj",
      label: "Pièces justificatives",
      children: <DossierDemandeTabPiecesJustificatives />,
      icon: <FileTextOutlined aria-hidden />,
    },
    ...(user?.isGestionnaire || user?.isMedecin
      ? [
          {
            key: "messages",
            label: (
              <>
                Messages{" "}
                <MessagesBadge
                  utilisateurId={props.demande.demandeur?.["@id"] ?? ""}
                  demandeId={props.demande["@id"]}
                />
              </>
            ),
            children: (
              <TabMessages
                utilisateurId={props.demande.demandeur?.["@id"] as string}
                demandeId={props.demande["@id"]}
              />
            ),
          },
        ]
      : []),
    {
      key: "historique",
      label: "Historique des actions",
      children: <DossierDemandeTabHistorique />,
      icon: <HistoryOutlined />,
    },
  ];

  return (
    <div ref={props.refs?.dossier}>
      <Tabs
        className="mb-2 pl-2 pr-2"
        defaultActiveKey="1"
        items={tabsItems}
        onChange={() => setMode("preview")}
      />
    </div>
  );
}
