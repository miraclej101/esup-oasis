/*
 * 2026 Lyon 1 Université.
 *
 * This file is part of the Esup-Oasis project (https://github.com/EsupPortail/esup-oasis).
 *
 *  @author Malasri JANUMPORN <malasri.janumporn@univ-lyon1.fr>
 *
 */

import React, { ReactElement, useEffect, useMemo, useRef } from "react";
import {
  App,
  Button,
  Card,
  Empty,
  Flex,
  Form,
  Input,
  Select,
  Skeleton,
  Space,
  Typography,
} from "antd";
import { CheckOutlined, ReloadOutlined, SendOutlined } from "@ant-design/icons";
import { useApi } from "@context/api/ApiProvider";
import { IUtilisateur } from "@api";
import { useQueryClient } from "@tanstack/react-query";
import { useAuth } from "@/auth/AuthProvider";
import MessageCard from "@controls/Messages/MessageCard";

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

type FormValues = {
  destinataireUids?: string[];
  contenu?: string;
};

const normalizeUid = (id?: string) => {
  if (!id) return "";
  if (!id.startsWith("/")) return id;
  const parts = id.split("/").filter(Boolean);
  return parts[parts.length - 1] || "";
};

const normalizeNumericId = (id?: string) => {
  if (!id) return undefined;
  const value = id.split("/").filter(Boolean).pop();
  return value && /^\d+$/.test(value) ? Number(value) : undefined;
};

export function TabMessages(props: {
  utilisateurId: string;
  demandeId?: string;
  readOnly?: boolean;
}): ReactElement {
  const { message } = App.useApp();
  const auth = useAuth();
  const queryClient = useQueryClient();
  const isAdmin = !!auth.user?.isAdmin;
  const canWrite =
    !props.readOnly && !!(isAdmin || auth.user?.isGestionnaire || auth.user?.isMedecin);
  const [form] = Form.useForm<FormValues>();

  const beneficiaireUid = useMemo(() => normalizeUid(props.utilisateurId), [props.utilisateurId]);
  const demandeNumericId = useMemo(() => normalizeNumericId(props.demandeId), [props.demandeId]);

  const messagesQuery = useApi().useGetFullCollection({
    path: "/messages",
    query: {
      "beneficiaire.uid": beneficiaireUid,
      ...(demandeNumericId ? { "demande.id": demandeNumericId } : { "exists[demande]": false }),
      "order[dateCreation]": "asc",
    },
    enabled: !!beneficiaireUid,
  });

  const destinatairesQuery = useApi().useGetCollection({
    path: "/messages/destinataires",
    enabled: canWrite,
  });

  const mutationPost = useApi().usePost({
    path: "/messages",
    invalidationQueryKeys: ["/messages"],
    onSuccess: () => {
      form.resetFields();
      message.success("Message envoyé").then();
    },
    onError: () => {
      message.error("Erreur lors de l'envoi du message").then();
    },
  });

  const mutationMarkRead = useApi().usePost({
    path: "/messages/read",
    invalidationQueryKeys: ["/messages"],
    onSuccess: () => {
      message.success("Messages marqués comme lus").then();
    },
    onError: () => {
      message.error("Erreur lors du marquage des messages").then();
    },
  });

  const autoMarkedRef = useRef<Set<number>>(new Set());

  const destinataires = useMemo(() => {
    const map = new Map<string, MessageUtilisateur>();
    (destinatairesQuery.data?.items || []).forEach((user) => {
      if (!user?.uid) return;
      map.set(user.uid, user);
    });
    return Array.from(map.values()).sort((a, b) => {
      const nomA = `${a.nom || ""} ${a.prenom || ""}`.trim().toLocaleLowerCase();
      const nomB = `${b.nom || ""} ${b.prenom || ""}`.trim().toLocaleLowerCase();
      return nomA.localeCompare(nomB);
    });
  }, [destinatairesQuery.data?.items]);

  const utilisateursByUid = React.useMemo(() => {
    const map = new Map<string, MessageUtilisateur>();
    destinataires.forEach((u) => {
      if (u.uid) map.set(u.uid, u);
    });
    if (auth.user?.uid) {
      map.set(auth.user.uid, auth.user);
    }
    return map;
  }, [destinataires, auth.user]);

  const resolveUtilisateur = React.useCallback(
    (value?: string | MessageUtilisateur | null): MessageUtilisateur | undefined => {
      if (!value) return undefined;
      if (typeof value !== "string") return value;
      const parts = value.split("/").filter(Boolean);
      const uid = parts[parts.length - 1];
      if (!uid) return undefined;
      return utilisateursByUid.get(uid);
    },
    [utilisateursByUid],
  );

  useEffect(() => {
    if (!canWrite || !auth.user?.uid) return;
    if (!messagesQuery.data || messagesQuery.isFetching) return;
    const ids = (messagesQuery.data?.items || [])
      .filter((m: MessageItem) => {
        if (m.destinataires?.length) {
          return m.destinataires.some(
            (recipient) => recipient.uid === auth.user?.uid && !recipient.dateLecture,
          );
        }
        const dest = resolveUtilisateur(m.destinataire);
        return !m.dateLecture && dest?.uid === auth.user?.uid;
      })
      .map((m: MessageItem) => m.id)
      .filter(Boolean) as number[];
    const newIds = ids.filter((id) => !autoMarkedRef.current.has(id));
    if (!newIds.length) return;
    newIds.forEach((id) => autoMarkedRef.current.add(id));
    mutationMarkRead.mutate({ data: { ids: newIds } as never });
  }, [
    messagesQuery.data,
    messagesQuery.isFetching,
    auth.user?.uid,
    mutationMarkRead,
    resolveUtilisateur,
    canWrite,
  ]);

  const onSubmit = (values: FormValues) => {
    if (!canWrite || !values.destinataireUids?.length || !values.contenu?.trim()) return;

    const beneficiaireIri = props.utilisateurId
      ? props.utilisateurId.startsWith("/")
        ? props.utilisateurId
        : `/utilisateurs/${props.utilisateurId}`
      : null;

    mutationPost.mutate({
      data: {
        beneficiaire: beneficiaireIri,
        demande: props.demandeId ?? null,
        destinataireUids: values.destinataireUids,
        contenu: values.contenu.trim(),
      },
    });
  };

  if (messagesQuery.isLoading) {
    return <Skeleton active paragraph={{ rows: 5 }} />;
  }

  return (
    <Flex vertical gap={16} className="w-100">
      <Flex justify="space-between" align="center" wrap gap={12}>
        <Typography.Title level={3} className="mt-0 mb-0">
          Messages
        </Typography.Title>
        <Space wrap>
          <Button
            icon={<ReloadOutlined />}
            onClick={() => queryClient.invalidateQueries({ queryKey: ["/messages"] })}
            loading={messagesQuery.isFetching}
          >
            Rafraîchir les messages
          </Button>
          {canWrite && (
            <Button
              icon={<CheckOutlined />}
              onClick={() => {
                if (!auth.user?.uid) return;
                const ids = (messagesQuery.data?.items || [])
                  .filter((m: MessageItem) => {
                    if (m.dateLecture) return false;
                    if (isAdmin) return true;
                    if (m.destinataires?.length) {
                      return m.destinataires.some(
                        (recipient) => recipient.uid === auth.user?.uid && !recipient.dateLecture,
                      );
                    }
                    const dest = resolveUtilisateur(m.destinataire);
                    return dest?.uid === auth.user?.uid;
                  })
                  .map((m: MessageItem) => m.id)
                  .filter(Boolean) as number[];
                if (!ids.length) {
                  message.info("Aucun message non lu destiné à vous").then();
                  return;
                }
                mutationMarkRead.mutate({ data: { ids } as never });
              }}
              loading={mutationMarkRead.isPending}
            >
              Marquer comme lu
            </Button>
          )}
        </Space>
      </Flex>

      <Card className="ant-list-radius" styles={{ body: { maxHeight: 500, overflowY: "auto" } }}>
        {!(messagesQuery.data?.items || []).length ? (
          <Empty
            description={
              props.demandeId
                ? "Aucun message pour cette demande"
                : "Aucun message pour ce bénéficiaire"
            }
            image={Empty.PRESENTED_IMAGE_SIMPLE}
          />
        ) : (
          <Flex vertical gap={12}>
            {(messagesQuery.data?.items || []).map((item: MessageItem) => (
              <div key={item["@id"] || item.id} className="w-100">
                <MessageCard message={item} resolveUtilisateur={resolveUtilisateur} />
              </div>
            ))}
          </Flex>
        )}
      </Card>

      {canWrite && (
        <Card className="ant-list-radius" title="Nouveau message">
          <Form layout="vertical" form={form} onFinish={onSubmit}>
            <Form.Item
              name="destinataireUids"
              label="Destinataires"
              rules={[{ required: true, message: "Sélectionnez un destinataire" }]}
            >
              <Select
                mode="multiple"
                showSearch={{ optionFilterProp: "label" }}
                placeholder="Sélectionner un destinataire"
                disabled={destinataires.length === 0}
                options={destinataires.map((user) => ({
                  value: user.uid,
                  label: `${user.prenom || ""} ${user.nom || ""}`.trim(),
                }))}
              />
            </Form.Item>

            <Form.Item
              name="contenu"
              label="Message"
              rules={[{ required: true, message: "Saisissez un message" }]}
            >
              <Input.TextArea rows={5} placeholder="Écrire un message..." maxLength={8000} />
            </Form.Item>

            <Flex justify="end">
              <Button
                type="primary"
                htmlType="submit"
                icon={<SendOutlined />}
                loading={mutationPost.isPending}
              >
                Envoyer
              </Button>
            </Flex>
          </Form>
        </Card>
      )}
    </Flex>
  );
}
