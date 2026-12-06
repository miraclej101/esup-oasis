import React from "react";
import { fireEvent, render, screen, waitFor } from "@testing-library/react";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { TabMessages } from "./TabMessages";

const mocks = vi.hoisted(() => ({
  user: { uid: "manager", isAdmin: false, isGestionnaire: true, isMedecin: false },
  queries: vi.fn(),
  post: vi.fn(),
  items: [] as unknown[],
  recipients: [] as unknown[],
}));

vi.mock("@/auth/AuthProvider", () => ({ useAuth: () => ({ user: mocks.user }) }));
vi.mock("@tanstack/react-query", () => ({
  useQueryClient: () => ({ invalidateQueries: vi.fn() }),
}));
vi.mock("@context/api/ApiProvider", () => ({
  useApi: () => ({
    useGetFullCollection: (options: { path: string; enabled?: boolean }) => {
      mocks.queries(options);
      return {
        data: { items: mocks.items },
        isFetched: true,
        isFetching: false,
        refetch: vi.fn(),
        dataUpdatedAt: 0,
      };
    },
    useGetCollection: (options: { path: string; enabled?: boolean }) => {
      mocks.queries(options);
      return { data: { items: mocks.recipients }, isFetching: false };
    },
    usePost: () => ({ mutate: mocks.post }),
  }),
}));

vi.mock("antd", async () => {
  const actual = await vi.importActual<typeof import("antd")>("antd");
  return { ...actual, App: { useApp: () => ({ message: { success: vi.fn(), error: vi.fn() } }) } };
});

describe("TabMessages", () => {
  beforeEach(() => {
    vi.clearAllMocks();
    mocks.user.isGestionnaire = true;
    mocks.items = [];
    mocks.recipients = [];
  });

  it("limits beneficiary conversations to messages without a request", () => {
    render(<TabMessages utilisateurId="/utilisateurs/student" />);
    expect(mocks.queries).toHaveBeenCalledWith(
      expect.objectContaining({
        path: "/messages",
        query: expect.objectContaining({
          "beneficiaire.uid": "student",
          "exists[demande]": false,
        }),
      }),
    );
    expect(screen.getByText("Nouveau message")).toBeInTheDocument();
  });

  it("limits request conversations to the current request", () => {
    render(<TabMessages utilisateurId="student" demandeId="/demandes/12" />);
    expect(mocks.queries).toHaveBeenCalledWith(
      expect.objectContaining({
        path: "/messages",
        query: expect.objectContaining({ "demande.id": 12 }),
      }),
    );
    expect(screen.getByText("Aucun message pour cette demande")).toBeInTheDocument();
  });

  it("does not compose or mark messages read for a read-only planner", async () => {
    mocks.user.isGestionnaire = false;
    mocks.items = [
      { id: 1, contenu: "Staff message", destinataire: { uid: "manager" }, dateLecture: null },
    ];
    render(<TabMessages utilisateurId="student" />);
    expect(screen.queryByText("Nouveau message")).not.toBeInTheDocument();
    expect(screen.queryByRole("button", { name: /Marquer comme lu/ })).not.toBeInTheDocument();
    await waitFor(() => expect(mocks.post).not.toHaveBeenCalled());
  });

  it("shows sender and recipient names for a read-only viewer without loading recipients", () => {
    mocks.user.isGestionnaire = false;
    mocks.items = [
      {
        id: 2,
        expediteur: "/utilisateurs/doctor",
        destinataire: "/utilisateurs/manager",
        expediteurUidAffichage: "doctor",
        expediteurPrenom: "Sophie",
        expediteurNom: "Médecin",
        destinataireUidAffichage: "manager",
        destinatairePrenom: "Alex",
        destinataireNom: "Gestionnaire",
        contenu: "Avis SSE déposé",
      },
    ];

    render(<TabMessages utilisateurId="student" readOnly />);

    expect(screen.getByText("Sophie Médecin")).toBeInTheDocument();
    expect(screen.getByText("vers Alex Gestionnaire")).toBeInTheDocument();
    expect(screen.queryByText("vers Inconnu")).not.toBeInTheDocument();
    expect(mocks.queries).toHaveBeenCalledWith(
      expect.objectContaining({ path: "/messages/destinataires", enabled: false }),
    );
  });

  it("marks received messages read for a gestionnaire", async () => {
    mocks.items = [
      { id: 1, contenu: "Staff message", destinataire: { uid: "manager" }, dateLecture: null },
    ];
    render(<TabMessages utilisateurId="student" />);
    await waitFor(() => expect(mocks.post).toHaveBeenCalledWith({ data: { ids: [1] } }));
  });

  it("loads one dedicated recipient directory and can send to an administrator", async () => {
    mocks.recipients = [
      {
        uid: "admin-messages",
        prenom: "Marie",
        nom: "Admin",
        roles: ["ROLE_ADMIN"],
      },
    ];

    render(<TabMessages utilisateurId="student" />);

    expect(mocks.queries).toHaveBeenCalledWith(
      expect.objectContaining({
        path: "/messages/destinataires",
        enabled: true,
      }),
    );
    expect(mocks.queries).not.toHaveBeenCalledWith(
      expect.objectContaining({
        path: "/roles/{roleId}/utilisateurs",
      }),
    );

    fireEvent.mouseDown(screen.getByRole("combobox"));
    fireEvent.click(await screen.findByText("Marie Admin"));
    fireEvent.change(screen.getByPlaceholderText("Écrire un message..."), {
      target: { value: "Réponse à l'administratrice" },
    });
    fireEvent.click(screen.getByRole("button", { name: /Envoyer/ }));

    await waitFor(() =>
      expect(mocks.post).toHaveBeenCalledWith({
        data: {
          beneficiaire: "/utilisateurs/student",
          demande: null,
          destinataireUids: ["admin-messages"],
          contenu: "Réponse à l'administratrice",
        },
      }),
    );
  });

  it("does not fetch recipients in read-only mode", () => {
    mocks.user.isGestionnaire = false;
    render(<TabMessages utilisateurId="student" readOnly />);

    expect(mocks.queries).toHaveBeenCalledWith(
      expect.objectContaining({
        path: "/messages/destinataires",
        enabled: false,
      }),
    );
    expect(screen.queryByText("Nouveau message")).not.toBeInTheDocument();
  });
});
