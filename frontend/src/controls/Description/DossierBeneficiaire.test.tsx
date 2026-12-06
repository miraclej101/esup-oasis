import { render, screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { App } from "antd";
import { MemoryRouter } from "react-router";
import DossierBeneficiaire from "./DossierBeneficiaire";

const { auth } = vi.hoisted(() => ({
  auth: { user: { isMedecin: true, isGestionnaire: false } },
}));

vi.mock("@/auth/AuthProvider", () => ({ useAuth: () => auth }));
vi.mock("@context/api/ApiProvider", () => ({
  useApi: () => ({
    useGetItem: () => ({ data: { "@id": "/utilisateurs/test" } }),
    useGetFullCollection: ({ path }: { path: string }) => ({
      data: {
        items:
          path === "/utilisateurs/{uid}/entretiens"
            ? [{ "@id": "/utilisateurs/test/entretiens/1", date: "2026-01-01" }]
            : path === "/beneficiaires/{uid}/pieces_jointes"
              ? [
                  {
                    "@id": "/beneficiaires/test/pieces_jointes/1",
                    fichier: "/telechargements/1",
                    libelle: "Document de test",
                  },
                ]
              : [],
      },
    }),
    useDelete: () => ({ mutate: vi.fn() }),
  }),
}));
vi.mock("@controls/TabsContent/TabIdentite", () => ({ TabIdentite: () => null }));
vi.mock("@controls/Tags/UtilisateurTags", () => ({ UtilisateurTags: () => null }));
vi.mock("@controls/Badge/EntretiensBadge", () => ({ default: () => null }));
vi.mock("@controls/Badge/MessagesBadge", () => ({ default: () => null }));
vi.mock("@controls/Items/EtudiantItem", () => ({ EtudiantItem: () => null }));
vi.mock("@controls/Fichier/Fichier", () => ({
  Fichier: ({ onRemove }: { onRemove?: () => void }) =>
    onRemove ? <button onClick={onRemove}>Supprimer le document</button> : null,
}));

function renderDossier(isGestionnaire: boolean) {
  auth.user.isGestionnaire = isGestionnaire;
  return render(
    <MemoryRouter>
      <App>
        <DossierBeneficiaire beneficiaireId="/utilisateurs/test" />
      </App>
    </MemoryRouter>,
  );
}

it("masque les synthèses d'entretiens pour un médecin sans droits de gestionnaire", () => {
  renderDossier(false);

  expect(screen.queryByRole("tab", { name: /Synthèses d'entretiens/ })).not.toBeInTheDocument();
  expect(screen.queryByRole("button", { name: /Ajouter un entretien/ })).not.toBeInTheDocument();
});

it("conserve l'accès aux entretiens pour un compte médecin et gestionnaire", async () => {
  const user = userEvent.setup();
  renderDossier(true);

  await user.click(screen.getByRole("tab", { name: /Synthèses d'entretiens/ }));

  expect(screen.getByRole("button", { name: /Ajouter un entretien/ })).toBeVisible();
  expect(screen.getByRole("button", { name: /Éditer/ })).toBeVisible();
  expect(screen.getByRole("button", { name: /Supprimer/ })).toBeVisible();
});

it("affiche les documents en lecture seule pour un médecin sans droits de gestionnaire", async () => {
  const user = userEvent.setup();
  renderDossier(false);

  await user.click(screen.getByRole("tab", { name: /Documents/ }));

  expect(screen.getByText("Document de test")).toBeVisible();
  expect(screen.queryByRole("button", { name: /Ajouter un document/ })).not.toBeInTheDocument();
  expect(screen.queryByRole("button", { name: /Supprimer le document/ })).not.toBeInTheDocument();
});
