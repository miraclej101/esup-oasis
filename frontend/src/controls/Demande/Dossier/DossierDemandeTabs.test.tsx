import { render, screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { useContext, useState } from "react";
import type { IDemande, ITypeDemande } from "@api";
import type { QuestionnaireContextType } from "@context/demande/QuestionnaireTypes";
import { DossierDemandeTabs } from "./DossierDemandeTabs";

const { TestQuestionnaireContext } = await vi.hoisted(async () => {
  const { createContext } = await import("react");
  return { TestQuestionnaireContext: createContext<QuestionnaireContextType>(null!) };
});

let isGestionnaire: boolean;
let gestionnairePeutModifier: boolean;

vi.mock("@/auth/AuthProvider", () => ({
  useAuth: () => ({ user: { isMedecin: true, isGestionnaire } }),
}));

vi.mock("@context/demande/QuestionnaireProvider", async () => {
  const { FONCTIONNALITES } = await import("@context/demande/QuestionnaireTypes");
  return {
    FONCTIONNALITES,
    useQuestionnaire: () => useContext(TestQuestionnaireContext),
  };
});

vi.mock("@controls/TabsContent/TabIdentite", () => ({ TabIdentite: () => null }));
vi.mock("@controls/TabsContent/TabMessages", () => ({ TabMessages: () => null }));
vi.mock("@controls/Badge/MessagesBadge", () => ({ default: () => null }));
vi.mock("./DossierDemandeTabHistorique", () => ({ DossierDemandeTabHistorique: () => null }));
vi.mock("@controls/Questionnaire/EtapeDemande", () => ({ EtapeDemande: () => null }));
vi.mock("@controls/Questionnaire/Question/QuestionFileItem", () => ({
  QuestionFileItem: () => null,
}));
vi.mock("@controls/Questionnaire/Question/QuestionFile", () => ({
  QuestionFile: ({ question }: { question: { libelle: string } }) => (
    <input type="file" aria-label={question.libelle} />
  ),
}));

const demande = { "@id": "/demandes/1" } as IDemande;
const etapes = [
  { "@id": "/etapes_demandes/1", libelle: "Introduction" },
  { "@id": "/etapes_demandes/2", libelle: "Questionnaire" },
  { "@id": "/etapes_demandes/3", libelle: "Confirmation" },
];
const typeDemande = { etapes } as ITypeDemande;
const question = {
  "@id": "/questions/1",
  libelle: "Avis ESE",
  typeReponse: "file",
  obligatoire: false,
  choixMultiple: false,
  modifiableParMedecin: true,
};

function Dossier() {
  const [mode, setMode] = useState<"preview" | "saisie">("preview");
  const context: QuestionnaireContextType = {
    mode,
    setMode,
    setSubmitting: vi.fn(),
    setBlocage: vi.fn(),
    etatDemande: { gestionnairePeutModifier } as QuestionnaireContextType["etatDemande"],
    questUtils: {
      isGrantedQuestionnaire: () => isGestionnaire,
      envoyerReponse: vi.fn(),
      getFormInitialValues: () => undefined,
    },
    questionnaire: {
      "@id": "/demandes/1",
      typeDemandeId: "/types_demandes/1",
      complete: false,
      etapes: [
        {
          ...etapes[1],
          questions: [
            question,
            {
              ...question,
              "@id": "/questions/2",
              libelle: "Autre pièce",
              modifiableParMedecin: false,
            },
          ],
        },
      ],
    },
  };
  return (
    <TestQuestionnaireContext.Provider value={context}>
      <DossierDemandeTabs demande={demande} typeDemande={typeDemande} />
    </TestQuestionnaireContext.Provider>
  );
}

beforeEach(() => {
  isGestionnaire = false;
  gestionnairePeutModifier = true;
});

it("réserve le dépôt médecin aux champs configurés dans l'onglet Pièces justificatives", async () => {
  const user = userEvent.setup();
  render(<Dossier />);
  await user.click(screen.getByRole("tab", { name: "Questionnaire" }));
  expect(screen.queryByRole("button", { name: "Éditer le questionnaire" })).not.toBeInTheDocument();

  await user.click(screen.getByRole("tab", { name: "Pièces justificatives" }));
  await user.click(screen.getByRole("button", { name: "Modifier les pièces justificatives" }));
  expect(screen.getByLabelText("Avis ESE")).toBeInTheDocument();
  expect(screen.queryByLabelText("Autre pièce")).not.toBeInTheDocument();

  await user.click(screen.getByRole("tab", { name: "Questionnaire" }));
  await user.click(screen.getByRole("tab", { name: "Pièces justificatives" }));
  expect(screen.queryByLabelText("Avis ESE")).not.toBeInTheDocument();
});

it("affiche les pièces en lecture seule lorsque la demande est verrouillée", async () => {
  gestionnairePeutModifier = false;
  render(<Dossier />);
  await userEvent.click(screen.getByRole("tab", { name: "Pièces justificatives" }));
  expect(screen.getByText("Avis ESE")).toBeVisible();
  expect(
    screen.queryByRole("button", { name: "Modifier les pièces justificatives" }),
  ).not.toBeInTheDocument();
});

it("conserve l'édition du questionnaire pour un compte médecin et gestionnaire", async () => {
  isGestionnaire = true;
  render(<Dossier />);
  await userEvent.click(screen.getByRole("tab", { name: "Questionnaire" }));
  expect(screen.getByRole("button", { name: "Éditer le questionnaire" })).toBeVisible();
});
