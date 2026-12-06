import React, { useMemo } from "react";
import { Badge, Tooltip } from "antd";
import { ApiPathMethodQuery } from "@api";
import { useApi } from "@context/api/ApiProvider";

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

export default function MessagesBadge(props: { utilisateurId: string; demandeId?: string }) {
  const uid = useMemo(() => normalizeUid(props.utilisateurId), [props.utilisateurId]);
  const demandeId = useMemo(() => normalizeNumericId(props.demandeId), [props.demandeId]);

  const { data: messages } = useApi().useGetCollectionPaginated({
    path: "/messages",
    query: {
      "beneficiaire.uid": uid,
      ...(demandeId ? { "demande.id": demandeId } : { "exists[demande]": false }),
      nonLu: true,
      format_simple: true,
    } as ApiPathMethodQuery<"/messages", "get"> & { format_simple: boolean },
    page: 1,
    itemsPerPage: 1,
    enabled: !!uid,
  });

  const count = messages?.totalItems ?? messages?.items.length ?? 0;

  return count > 0 ? (
    <Tooltip title="Messages non lus">
      <Badge color="cyan" size="small" count={count} />
    </Tooltip>
  ) : null;
}
