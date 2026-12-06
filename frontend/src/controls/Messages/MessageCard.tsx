/*
 * Message card component for displaying a single message in card form.
 */
import React from "react";
import { Avatar, Card, Flex, Space, Tag, Typography } from "antd";
import dayjs from "dayjs";
import { IUtilisateur } from "@api";

type MessageUtilisateur = Pick<IUtilisateur, "uid" | "prenom" | "nom">;

type MessageItem = {
  "@id"?: string;
  id?: number | null;
  beneficiaire?: string | IUtilisateur | null;
  expediteur?: string | MessageUtilisateur | null;
  destinataire?: string | MessageUtilisateur | null;
  expediteurUidAffichage?: string | null;
  expediteurPrenom?: string | null;
  expediteurNom?: string | null;
  destinataireUidAffichage?: string | null;
  destinatairePrenom?: string | null;
  destinataireNom?: string | null;
  destinataires?: Array<MessageUtilisateur & { dateLecture?: string | null }>;
  contenu?: string | null;
  dateCreation?: string | null;
  dateLecture?: string | null;
};

type Props = {
  message: MessageItem;
  resolveUtilisateur: (v?: string | MessageUtilisateur | null) => MessageUtilisateur | undefined;
};

export default function MessageCard({ message, resolveUtilisateur }: Props) {
  const expediteur = message.expediteurUidAffichage
    ? {
        uid: message.expediteurUidAffichage,
        prenom: message.expediteurPrenom,
        nom: message.expediteurNom,
      }
    : resolveUtilisateur(message.expediteur);
  const destinataire = message.destinataireUidAffichage
    ? {
        uid: message.destinataireUidAffichage,
        prenom: message.destinatairePrenom,
        nom: message.destinataireNom,
      }
    : resolveUtilisateur(message.destinataire);

  const expediteurNom = expediteur
    ? `${expediteur.prenom || ""} ${expediteur.nom || ""}`.trim()
    : "Inconnu";
  const legacyDestinataireNom = destinataire
    ? `${destinataire.prenom || ""} ${destinataire.nom || ""}`.trim()
    : "Inconnu";
  const recipients: Array<MessageUtilisateur & { dateLecture?: string | null }> = message
    .destinataires?.length
    ? message.destinataires
    : [
        {
          uid: destinataire?.uid || "",
          prenom: destinataire?.prenom ?? undefined,
          nom: destinataire?.nom ?? undefined,
          dateLecture: message.dateLecture,
        },
      ];
  const destinataireNom = recipients
    .map((recipient) => `${recipient.prenom || ""} ${recipient.nom || ""}`.trim() || "Inconnu")
    .join(", ");

  const content = message.contenu || "";
  const TRUNCATE_LEN = 400;
  const [expanded, setExpanded] = React.useState(false);

  const renderedContent =
    expanded || content.length <= TRUNCATE_LEN ? content : `${content.slice(0, TRUNCATE_LEN)}…`;
  const initials = [expediteur?.prenom?.[0], expediteur?.nom?.[0]].filter(Boolean).join("") || "?";

  return (
    <Card className="ant-list-radius" styles={{ body: { padding: 16 } }}>
      <Flex vertical gap={12}>
        <Flex justify="space-between" align="start" gap={12} wrap>
          <Space align="start" size={12}>
            <Avatar aria-hidden>{initials}</Avatar>
            <Flex vertical gap={0}>
              <Typography.Text strong>{expediteurNom}</Typography.Text>
              <Typography.Text type="secondary">vers {destinataireNom}</Typography.Text>
            </Flex>
          </Space>

          <Space size={8} wrap className="justify-end">
            <Tag className="m-0">
              {message.dateCreation ? dayjs(message.dateCreation).format("DD/MM/YYYY HH:mm") : "-"}
            </Tag>
            {recipients.map((recipient) => {
              const name =
                `${recipient.prenom || ""} ${recipient.nom || ""}`.trim() || legacyDestinataireNom;
              return recipient.dateLecture ? (
                <Tag key={recipient.uid || name} color="green" className="m-0">
                  Lu le {dayjs(recipient.dateLecture).format("DD/MM/YYYY HH:mm")} par {name}
                </Tag>
              ) : (
                <Tag key={recipient.uid || name} color="default" className="m-0">
                  Non lu par {name}
                </Tag>
              );
            })}
          </Space>
        </Flex>

        <Typography.Paragraph className="mb-0 text-text" style={{ whiteSpace: "pre-wrap" }}>
          {renderedContent}
          {content.length > TRUNCATE_LEN && (
            <Typography.Link onClick={() => setExpanded((s) => !s)} className="ml-1">
              {expanded ? "Réduire" : "Afficher la suite"}
            </Typography.Link>
          )}
        </Typography.Paragraph>
      </Flex>
    </Card>
  );
}
