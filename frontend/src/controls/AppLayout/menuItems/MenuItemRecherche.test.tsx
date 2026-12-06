import { fireEvent, render, screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { RoleValues, Utilisateur } from "@lib";
import { menuItemRecherche } from "./MenuItemRecherche";

const { useGetCollection } = vi.hoisted(() => ({
  useGetCollection: vi.fn(({ path }: { path: string }) => ({
    data: {
      items:
        {
          "/beneficiaires": [{ uid: "beneficiaire-1", prenom: "Bénéficiaire trouvé" }],
          "/intervenants": [{ uid: "intervenant-1", prenom: "Intervenant trouvé" }],
          "/roles/{roleId}/utilisateurs": [{ uid: "demandeur-1", prenom: "Demandeur trouvé" }],
        }[path] ?? [],
    },
    isFetching: false,
  })),
}));

vi.mock("@context/api/ApiProvider", () => ({ useApi: () => ({ useGetCollection }) }));
vi.mock("@controls/Items/EtudiantItem", () => ({
  EtudiantItem: ({ utilisateur }: { utilisateur: { prenom: string } }) => utilisateur.prenom,
}));
vi.mock("@/env", async () => {
  const { makeTestEnv } = await import("@/test/env");
  return { env: makeTestEnv({ REACT_APP_GERER_DEMANDES: true }) };
});

async function searchAs(role: RoleValues.ROLE_MEDECIN | RoleValues.ROLE_GESTIONNAIRE) {
  const user = userEvent.setup();
  const navigate = vi.fn();
  const utilisateur = new Utilisateur({
    "@id": "/utilisateurs/test",
    "@type": "Utilisateur",
    uid: "test",
    roles: [role],
  });
  const item = menuItemRecherche(vi.fn(), true, vi.fn(), utilisateur, navigate)?.[0];
  if (!item || !("label" in item)) throw new Error("Recherche manquante");

  render(<>{item.label}</>);
  await user.type(screen.getByRole("combobox"), "nom");
  await user.keyboard("{Enter}");

  return navigate;
}

it("ouvre le dossier d'un demandeur sans rechercher ni afficher d'intervenants pour un médecin", async () => {
  const navigate = await searchAs(RoleValues.ROLE_MEDECIN);

  const demandeur = await screen.findByText("Demandeur trouvé");
  expect(screen.getByText("Bénéficiaire trouvé")).toBeInTheDocument();
  expect(screen.queryByText("Intervenant trouvé")).not.toBeInTheDocument();
  expect(useGetCollection).not.toHaveBeenCalledWith(
    expect.objectContaining({ path: "/intervenants", enabled: true }),
  );

  fireEvent.click(demandeur);
  expect(navigate).toHaveBeenCalledWith("/demandeurs/demandeur-1");
});

it("conserve les intervenants dans les résultats d'un gestionnaire", async () => {
  await searchAs(RoleValues.ROLE_GESTIONNAIRE);

  expect(await screen.findByText("Intervenant trouvé")).toBeInTheDocument();
  expect(useGetCollection).toHaveBeenCalledWith(
    expect.objectContaining({ path: "/intervenants", enabled: true }),
  );
});
