/*
 * Copyright (c) 2024. Esup - Université de Bordeaux
 *
 * This file is part of the Esup-Oasis project (https://github.com/EsupPortail/esup-oasis).
 * For full copyright and license information please view the LICENSE file distributed with the source code.
 *
 * @author Julien Lemonnier <julien.lemonnier@u-bordeaux.fr>
 */

import React from "react";
import { Button, Flex, Form, List, Space } from "antd";
import { CloseOutlined, EditOutlined, MinusOutlined } from "@ant-design/icons";
import { useAuth } from "@/auth/AuthProvider";
import { QuestionnaireQuestion, useQuestionnaire } from "@context/demande/QuestionnaireProvider";
import { QuestionFile } from "@controls/Questionnaire/Question/QuestionFile";
import { QuestionFileItem } from "@controls/Questionnaire/Question/QuestionFileItem";

export function DossierDemandeTabPiecesJustificatives(): React.ReactElement {
  const { user } = useAuth();
  const { questionnaire, etatDemande, form, mode, setMode, submitting } = useQuestionnaire();

  const questions: QuestionnaireQuestion[] = React.useMemo(() => {
    return (
      questionnaire?.etapes
        ?.map((e) =>
          e.questions
            ?.map((q) => q as QuestionnaireQuestion)
            .filter((q) => q.typeReponse === "file"),
        )
        .flat() || []
    );
  }, [questionnaire]);

  const peutEditerPieces =
    user?.isMedecin &&
    !user.isGestionnaire &&
    etatDemande?.gestionnairePeutModifier &&
    questions.some((question) => question.modifiableParMedecin);
  const edition = peutEditerPieces && mode === "saisie";

  return (
    <div>
      <Flex justify="space-between" align="center" className="mb-2">
        <h2>Pièces justificatives</h2>
        {peutEditerPieces && (
          <Button
            type={edition ? "default" : "primary"}
            icon={edition ? <CloseOutlined aria-hidden /> : <EditOutlined aria-hidden />}
            disabled={submitting}
            onClick={() => setMode(edition ? "preview" : "saisie")}
          >
            {edition ? "Quitter l'édition" : "Modifier les pièces justificatives"}
          </Button>
        )}
      </Flex>

      <Form
        component={edition ? "form" : false}
        form={edition ? form : undefined}
        layout="vertical"
        className="type-demande"
      >
        <List className="ant-list-radius">
          {questions.map((question) => (
            <List.Item key={question["@id"]}>
              {edition && question.modifiableParMedecin ? (
                <QuestionFile question={question} />
              ) : (
                <div className="w-100 d-block">
                  <Space className="question w-100 semi-bold" orientation="horizontal">
                    <MinusOutlined aria-hidden={true} />
                    <div>{question.libelle}</div>
                  </Space>

                  {question.reponse?.piecesJustificatives?.map((pj) => (
                    <QuestionFileItem
                      key={pj}
                      file={{ uid: pj, name: pj, status: "done", url: pj }}
                    />
                  ))}
                  {!question.reponse?.piecesJustificatives?.length && (
                    <div className="text-legende">Aucune pièce justificative</div>
                  )}
                </div>
              )}
            </List.Item>
          ))}
        </List>
      </Form>
    </div>
  );
}
